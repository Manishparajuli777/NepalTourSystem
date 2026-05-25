<?php
session_start();
include('includes/config.php');

if (empty($_SESSION['login'])) {
    header('Location: login.php');
    exit;
}

$email = $_SESSION['login'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_wishlist'])) {
    if (!empty($_POST['_csrf']) && verify_csrf_token($_POST['_csrf'])) {
        $pkgid = intval($_POST['pkgid']);
        if ($pkgid > 0) {
            $del = $dbh->prepare('DELETE FROM tblwishlist WHERE UserEmail = :email AND PackageId = :pkgid');
            $del->bindParam(':email', $email, PDO::PARAM_STR);
            $del->bindParam(':pkgid', $pkgid, PDO::PARAM_INT);
            $del->execute();
        }
    }
}

$sql = "SELECT w.PackageId, w.CreatedAt, p.PackageName, p.PackageType, p.PackageLocation, p.PackagePrice, p.DurationDays, p.PackageImage
        FROM tblwishlist w
        JOIN tbltourpackages p ON p.PackageId = w.PackageId
        WHERE w.UserEmail = :email
        ORDER BY w.CreatedAt DESC";
$q = $dbh->prepare($sql);
$q->bindParam(':email', $email, PDO::PARAM_STR);
$q->execute();
$items = $q->fetchAll(PDO::FETCH_OBJ);
?>
<!doctype html>
<html lang="<?php echo $currentLang; ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Wishlist - <?php echo SITE_NAME; ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link href="css/style.css" rel="stylesheet" type="text/css">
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

<div class="container" style="padding: 34px 24px;">
    <div class="section-header" style="margin-bottom:20px;">
        <span class="section-tag">Favorites</span>
        <h2 class="section-title">Your Wishlist</h2>
        <p class="section-subtitle">Save tours and book them when you're ready.</p>
    </div>

    <?php if (empty($items)) { ?>
        <p style="color:var(--text-secondary);">No wishlist items yet. <a href="packages.php">Browse packages</a>.</p>
    <?php } else { ?>
        <div class="package-grid">
            <?php foreach ($items as $it) {
                $img = (!empty($it->PackageImage) && file_exists(__DIR__ . '/../photo/' . $it->PackageImage)) ? '../photo/' . $it->PackageImage : '../photo/1.jpg';
            ?>
                <div class="package-card">
                    <div class="package-image-container">
                        <img src="<?php echo $img; ?>" alt="<?php echo htmlentities($it->PackageName); ?>" class="package-image" loading="lazy" onerror="this.onerror=null;this.src='../photo/1.jpg';">
                        <div class="package-badge"><?php echo htmlentities($it->PackageType); ?></div>
                    </div>
                    <div class="package-content">
                        <div class="package-type"><?php echo htmlentities($it->PackageType); ?></div>
                        <h3 class="package-title"><?php echo htmlentities($it->PackageName); ?></h3>
                        <div class="package-location"><i class="fas fa-map-marker-alt"></i> <?php echo htmlentities($it->PackageLocation); ?>&nbsp;&middot;&nbsp;<i class="fas fa-clock"></i>&nbsp;<?php echo max(1, intval($it->DurationDays)); ?> days</div>
                        <div class="package-footer">
                            <div class="package-price">
                                <span class="price-amount"><?php echo format_currency_local($it->PackagePrice); ?></span>
                                <span class="price-label">/ person</span>
                            </div>
                            <div class="card-actions">
                                <a href="package-details.php?id=<?php echo intval($it->PackageId); ?>" class="package-cta">View Details <i class="fas fa-arrow-right"></i></a>
                                <form method="post" style="flex:1;display:flex;">
                                    <?php echo csrf_input(); ?>
                                    <input type="hidden" name="pkgid" value="<?php echo intval($it->PackageId); ?>">
                                    <button type="submit" name="remove_wishlist" class="package-addcart">Remove</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            <?php } ?>
        </div>
    <?php } ?>
</div>
</body>
</html>
