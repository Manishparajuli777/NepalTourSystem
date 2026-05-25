<?php
session_start();
include('includes/config.php');

// initialize cart in session
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Helper: redirect back
function back($url = 'cart.php') {
    header('Location: ' . $url);
    exit;
}

// Actions: add (POST), remove (GET), checkout (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    // CSRF
    if (empty($_POST['_csrf']) || !verify_csrf_token($_POST['_csrf'])) {
        $error = 'Invalid form submission.';
    } else {
        if ($action === 'add') {
            $pkgid = intval($_POST['pkgid']);
            if ($pkgid > 0 && !in_array($pkgid, $_SESSION['cart'])) {
                $_SESSION['cart'][] = $pkgid;
            }
            back($_SERVER['HTTP_REFERER'] ?? 'packages.php');
        }

        if ($action === 'checkout') {
            if (empty($_SESSION['login'])) {
                $error = 'Please login to complete booking.';
            } else {
                $email = $_SESSION['login'];
                $bookings = [];
                $hasError = false;
                // Expect arrays of pkgid/fromdate/todate named with index
                if (empty($_POST['items']) || !is_array($_POST['items'])) {
                    $error = 'No items to checkout.';
                    $hasError = true;
                } else {
                    foreach ($_POST['items'] as $idx => $it) {
                        $pkgid = intval($it['pkgid']);
                        $fromdate = trim($it['fromdate']);
                        $totalpeople = isset($it['totalpeople']) ? intval($it['totalpeople']) : 0;
                        // single-day booking: set todate = fromdate
                        $todate = $fromdate;

                        $fromObj = DateTime::createFromFormat('Y-m-d', $fromdate);
                        $today = new DateTime('today');

                        if (!$fromObj || $fromObj->format('Y-m-d') !== $fromdate || $fromObj < $today) {
                            $error = 'Please provide valid start dates (today or later) for all items.';
                            $hasError = true;
                            break;
                        }

                        if ($totalpeople < 1) {
                            $error = 'People count must be at least 1 for each package.';
                            $hasError = true;
                            break;
                        }

                        $bookings[] = ['pkgid' => $pkgid, 'from' => $fromdate, 'to' => $todate, 'totalpeople' => $totalpeople];
                    }
                }

                if (!$hasError) {
                    try {
                        $dbh->beginTransaction();
                        $stmt = $dbh->prepare("SELECT PackagePrice, MaxPeople FROM tbltourpackages WHERE PackageId = :pkgid LIMIT 1");
                        $capStmt = $dbh->prepare("SELECT COALESCE(SUM(TotalPeople), 0) AS booked_people FROM tblbooking WHERE PackageId = :pkgid AND status IN (0,1) AND (:fromdate <= ToDate AND :todate >= FromDate)");
                        $ins = $dbh->prepare("INSERT INTO tblbooking (PackageId, UserEmail, FromDate, ToDate, TotalPeople, Comment, status, amts) VALUES (:pkgid, :email, :fromdate, :todate, :totalpeople, :comment, :status, :amts)");

                        foreach ($bookings as $b) {
                            $stmt->execute([':pkgid' => $b['pkgid']]);
                            $row = $stmt->fetch(PDO::FETCH_OBJ);
                            if (!$row) throw new Exception('Package not found');

                            $capStmt->execute([
                                ':pkgid' => $b['pkgid'],
                                ':fromdate' => $b['from'],
                                ':todate' => $b['to']
                            ]);
                            $capRow = $capStmt->fetch(PDO::FETCH_OBJ);
                            $alreadyBooked = $capRow ? intval($capRow->booked_people) : 0;
                            $maxPeople = max(1, intval($row->MaxPeople));
                            $remainingSeats = $maxPeople - $alreadyBooked;

                            if ($b['totalpeople'] > $remainingSeats) {
                                throw new Exception('Only ' . max(0, $remainingSeats) . ' seat(s) are available for one of your selected dates.');
                            }

                            $fromObj = new DateTime($b['from']);
                            $toObj = new DateTime($b['to']);
                            $days = $fromObj->diff($toObj)->days + 1;
                            $total = $days * floatval($row->PackagePrice) * intval($b['totalpeople']);

                            $ins->execute([
                                ':pkgid' => $b['pkgid'],
                                ':email' => $email,
                                ':fromdate' => $b['from'],
                                ':todate' => $b['to'],
                                ':totalpeople' => intval($b['totalpeople']),
                                ':comment' => 'Cart checkout',
                                ':status' => 0,
                                ':amts' => $total
                            ]);
                        }

                        $dbh->commit();
                        // clear cart
                        $_SESSION['cart'] = [];
                        $_SESSION['cart_msg'] = 'Booking(s) submitted successfully.';
                        header('Location: my-bookings.php');
                        exit;
                    } catch (Exception $e) {
                        $dbh->rollBack();
                        $error = 'Could not complete booking: ' . $e->getMessage();
                    }
                }
            }
        }
    }
}

// Remove via GET
if (isset($_GET['action']) && $_GET['action'] === 'remove' && isset($_GET['pkgid'])) {
    $pkgid = intval($_GET['pkgid']);
    $_SESSION['cart'] = array_values(array_filter($_SESSION['cart'], function($v) use ($pkgid) { return $v !== $pkgid; }));
    back('cart.php');
}

// Load cart items
$cartItems = [];
if (!empty($_SESSION['cart'])) {
    $in = implode(',', array_map('intval', $_SESSION['cart']));
    $sql = "SELECT * FROM tbltourpackages WHERE PackageId IN ($in)";
    $q = $dbh->prepare($sql);
    $q->execute();
    $cartItems = $q->fetchAll(PDO::FETCH_OBJ);
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Cart - <?php echo SITE_NAME; ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link href="css/style.css" rel="stylesheet">
</head>
<body>
<!-- Navigation -->
<nav class="main-nav nav-solid">
    <div class="nav-container">
        <a href="index.php" class="nav-brand"><?php echo SITE_NAME; ?>.</a>
        <button class="mobile-menu-toggle" onclick="toggleMobileMenu()"><i class="fas fa-bars"></i></button>
        <div class="nav-links" id="navLinks">
            <a href="about.php" class="nav-link">INFO</a>
            <a href="packages.php" class="nav-link">TOURS</a>
            <a href="blog.php" class="nav-link">GALLERY</a>
            <a href="about.php" class="nav-link">ABOUT US</a>
            <a href="contact.php" class="nav-link">CONTACTS</a>
        </div>
        <div class="nav-actions">
            <a href="tel:+977-1234567" class="nav-icon"><i class="fas fa-phone"></i></a>
            <a href="contact.php" class="nav-icon"><i class="fas fa-comment"></i></a>
            <?php if(!empty($_SESSION['login'])) { ?>
                <a href="my-bookings.php" class="nav-icon"><i class="fas fa-user"></i></a>
            <?php } else { ?>
                <a href="login.php" class="nav-icon"><i class="fas fa-paper-plane"></i></a>
            <?php } ?>
        </div>
    </div>
</nav>
<div class="container" style="padding:40px 24px; max-width:1100px;">
    <h2>Your Cart</h2>
    <?php if(!empty($error)) { echo '<div class="error-msg">'.htmlentities($error).'</div>'; } ?>
    <?php if(empty($cartItems)) { ?>
        <p>Your cart is empty. <a href="packages.php">Browse packages</a></p>
    <?php } else { ?>
        <form method="post">
            <?php echo csrf_input(); ?>
            <input type="hidden" name="action" value="checkout">
            <div style="display:grid; gap:18px;">
                <?php foreach($cartItems as $idx => $it) { ?>
                    <div style="display:flex; gap:18px; align-items:center; padding:18px; border:1px solid var(--border); border-radius:12px; background:#fff;">
                        <?php $img = (!empty($it->PackageImage) && file_exists(__DIR__ . '/../photo/' . $it->PackageImage)) ? '../photo/' . $it->PackageImage : '../photo/1.jpg'; ?>
                        <img src="<?php echo $img; ?>" alt="<?php echo htmlentities($it->PackageName); ?>" style="width:140px; height:96px; object-fit:cover; border-radius:8px;">
                        <div style="flex:1;">
                            <div style="font-weight:700; font-size:18px; margin-bottom:6px;"><?php echo htmlentities($it->PackageName); ?></div>
                            <div style="color:var(--text-secondary); margin-bottom:8px;"><?php echo htmlentities($it->PackageLocation); ?></div>
                            <div style="display:flex; gap:12px; align-items:center;">
                                <label style="font-size:13px; color:var(--text-secondary);">Date <input type="date" name="items[<?php echo $idx; ?>][fromdate]" required min="<?php echo date('Y-m-d'); ?>"></label>
                                <label style="font-size:13px; color:var(--text-secondary);">People <input type="number" name="items[<?php echo $idx; ?>][totalpeople]" min="1" max="<?php echo max(1, intval($it->MaxPeople)); ?>" step="1" value="1" required style="width:78px;"></label>
                                <input type="hidden" name="items[<?php echo $idx; ?>][todate]" value="">
                                <input type="hidden" name="items[<?php echo $idx; ?>][pkgid]" value="<?php echo intval($it->PackageId); ?>">
                                <a href="cart.php?action=remove&pkgid=<?php echo intval($it->PackageId); ?>" class="btn" style="background:transparent;border:1px solid #eee;color:#666;">Remove</a>
                            </div>
                        </div>
                        <div style="text-align:right; min-width:140px;">
                            <div style="font-weight:800; font-size:18px; margin-bottom:8px;"><?php echo format_currency_local($it->PackagePrice); ?></div>
                            <div style="font-size:13px; color:var(--text-muted);">per person</div>
                            <div style="font-size:12px; color:var(--text-secondary); margin-top:4px;">Limit: <?php echo max(1, intval($it->MaxPeople)); ?></div>
                        </div>
                    </div>
                <?php } ?>
            </div>

            <div style="margin-top:18px; text-align:right;">
                <button type="submit" class="btn btn-primary">Proceed to Book (submit requests)</button>
            </div>
        </form>
    <?php } ?>
</div>
<script>
function toggleMobileMenu(){const n=document.getElementById('navLinks');if(n)n.classList.toggle('active');}
</script>
</body>
</html>