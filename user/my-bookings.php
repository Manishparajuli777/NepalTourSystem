<?php
session_start();
include('includes/config.php');

if(!isset($_SESSION['login']))
{
    header("location:login.php");
}
else
{
    $email = $_SESSION['login'];

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_booking'])) {
        if (!empty($_POST['_csrf']) && verify_csrf_token($_POST['_csrf'])) {
            $bookingId = intval($_POST['booking_id']);
            $refundReason = isset($_POST['refund_reason']) ? trim($_POST['refund_reason']) : '';
            if ($bookingId > 0) {
                $cancelSql = "UPDATE tblbooking
                              SET status = 2, CancelledBy = 'user', RefundStatus = 'requested', RefundReason = :reason
                              WHERE BookingId = :bid AND UserEmail = :email AND status IN (0,1)";
                $cancelQuery = $dbh->prepare($cancelSql);
                $cancelQuery->bindParam(':reason', $refundReason, PDO::PARAM_STR);
                $cancelQuery->bindParam(':bid', $bookingId, PDO::PARAM_INT);
                $cancelQuery->bindParam(':email', $email, PDO::PARAM_STR);
                $cancelQuery->execute();
                if ($cancelQuery->rowCount() > 0) {
                    $_SESSION['cart_msg'] = 'Cancellation submitted. Refund status: requested.';
                    header('Location: my-bookings.php');
                    exit;
                }
            }
        }
    }

    $sql = "SELECT tb.BookingId, tb.FromDate, tb.ToDate, tb.TotalPeople, tb.amts, tb.status, tb.Mode, tb.PaymentStatus, tb.RefundStatus, tb.RefundReason, tp.PackageName, tp.PackagePrice 
            FROM tblbooking tb 
            JOIN tbltourpackages tp ON tb.PackageId = tp.PackageId 
            WHERE tb.UserEmail = :email 
            ORDER BY tb.BookingId DESC";
    
    $query = $dbh->prepare($sql);
    $query->bindParam(':email', $email, PDO::PARAM_STR);
    $query->execute();
    $results = $query->fetchAll(PDO::FETCH_OBJ);
?>
<!DOCTYPE HTML>
<html lang="<?php echo $currentLang; ?>">
<head>
<title><?php echo __("nav.mytrips"); ?> - <?php echo SITE_NAME; ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet" crossorigin="anonymous" referrerpolicy="no-referrer">
<link href="css/style.css" rel="stylesheet" type="text/css" />
<style>
.bookings-container {
    max-width: 900px;
    margin: 26px auto;
    padding: 0 16px;
}
.booking-card {
    background: var(--panel);
    border: 1px solid rgba(255, 255, 255, 0.38);
    padding: 20px;
    border-radius: 14px;
    margin-bottom: 15px;
    box-shadow: 0 16px 42px rgba(2, 6, 23, 0.25);
}
.status-pending,
.status-confirmed,
.status-cancelled {
    padding: 5px 10px;
    border-radius: 999px;
    display: inline-block;
    font-size: 0.9rem;
    font-weight: 700;
}
.status-pending { background: #fff3cd; color: #8a6d3b; }
.status-confirmed { background: #d4edda; color: #155724; }
.status-cancelled { background: #f8d7da; color: #8b1d1d; }
</style>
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

<div class="bookings-container">
    <h2><?php echo __("nav.mytrips"); ?></h2>

    <?php if(!empty($_SESSION['cart_msg'])) { echo '<div class="success-msg">'.htmlentities($_SESSION['cart_msg']).'</div>'; unset($_SESSION['cart_msg']); } ?>

    <?php
    if($query->rowCount() > 0)
    {
        foreach($results as $result)
        {
            if($result->status == 0) {
                $status = '<span class="status-pending">Pending</span>';
            } elseif($result->status == 1) {
                $status = '<span class="status-confirmed">Confirmed</span>';
            } else {
                $status = '<span class="status-cancelled">Cancelled</span>';
            }
    ?>
        <div class="booking-card">
            <h3><i class="fa-solid fa-receipt"></i> #BK<?php echo htmlentities($result->BookingId); ?></h3>
            <p><strong>Package:</strong> <?php echo htmlentities($result->PackageName); ?></p>
            <p><strong>Price:</strong> <?php echo format_currency_local($result->PackagePrice); ?></p>
            <p><strong>People:</strong> <?php echo intval($result->TotalPeople); ?></p>
            <p><strong>Total:</strong> <?php echo format_currency_local($result->amts); ?></p>
            <p><strong>Travel Period:</strong> <?php echo htmlentities($result->FromDate); ?> to <?php echo htmlentities($result->ToDate); ?></p>
            <p><strong>Status:</strong> <?php echo $status; ?></p>
            <p><strong>Payment:</strong> <?php echo htmlentities(ucfirst($result->PaymentStatus)); ?> (<?php echo htmlentities($result->Mode); ?>)</p>
            <p><strong>Refund:</strong> <?php echo htmlentities(ucfirst($result->RefundStatus)); ?><?php if(!empty($result->RefundReason)) { echo ' - ' . htmlentities($result->RefundReason); } ?></p>

            <div style="display:flex; gap:8px; flex-wrap:wrap; margin-top:10px;">
                <?php if($result->status != 2 && strtolower($result->PaymentStatus) !== 'paid') { ?>
                    <a href="pay-booking.php?bid=<?php echo intval($result->BookingId); ?>" class="btn btn-primary btn-sm">Pay Securely</a>
                <?php } ?>

                <?php if($result->status != 2) { ?>
                    <form method="post" style="display:flex; gap:6px; align-items:center; flex-wrap:wrap;">
                        <?php echo csrf_input(); ?>
                        <input type="hidden" name="booking_id" value="<?php echo intval($result->BookingId); ?>">
                        <input type="text" name="refund_reason" placeholder="Cancellation reason" style="padding:6px 8px; border:1px solid #ddd; border-radius:6px;" maxlength="220">
                        <button type="submit" name="cancel_booking" class="btn btn-danger btn-sm" onclick="return confirm('Cancel this booking and request refund?');">Cancel & Request Refund</button>
                    </form>
                <?php } ?>
            </div>
        </div>
    <?php
        }
    }
    else
    {
        echo "<p>You have no bookings yet. <a href='packages.php'>Browse packages</a></p>";
    }
    ?>
</div>

<footer class="site-footer">
    <div class="footer-inner">
        <div>
            <div class="footer-brand"><i class="fa-solid fa-mountain-sun"></i> Nepal Tourism Management System</div>
            <small>Track booking confirmations and travel dates in one place.</small>
        </div>
        <div class="footer-links">
            <a href="index.php">Home</a>
            <a href="packages.php">Packages</a>
            <a href="profile.php">Profile</a>
        </div>
    </div>
</footer>
</body>
</html>
<?php
}
?>
