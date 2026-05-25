<?php
session_start();
include('includes/config.php');

$aboutContent = 'Yatra is your trusted travel partner for discovering Nepal. We design memorable trips, provide transparent pricing, and support travelers from booking to return.';
try {
    $sql = "SELECT detail FROM tblpages WHERE type = :type LIMIT 1";
    $query = $dbh->prepare($sql);
    $type = 'aboutus';
    $query->bindParam(':type', $type, PDO::PARAM_STR);
    $query->execute();
    $row = $query->fetch(PDO::FETCH_OBJ);
    if ($row && !empty($row->detail)) {
        $aboutContent = $row->detail;
    }
} catch (Exception $e) {
}

?>
<!DOCTYPE HTML>
<html lang="<?php echo $currentLang; ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>About Us - <?php echo SITE_NAME; ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link href="css/style.css" rel="stylesheet" type="text/css">
<style>
.content-wrap{max-width:1100px;margin:30px auto;padding:0 24px 60px;}
.info-card{background:var(--bg-primary);border-radius:18px;box-shadow:var(--shadow-lg);padding:30px;}
.info-title{font-size:34px;font-weight:800;font-family:'Poppins',sans-serif;margin-bottom:14px;}
.info-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;margin-top:22px;}
.info-box{background:var(--bg-primary);padding:18px;border-radius:14px;border:1px solid var(--border);}
.info-box h3{font-size:18px;margin-bottom:8px;}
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

<section class="hero-section" style="min-height:320px;padding:80px 24px 60px;">
    <div class="hero-content">
        <h1>About <?php echo SITE_NAME; ?></h1>
        <p>Your complete travel website for planning, booking, and support.</p>
    </div>
</section>

<div class="content-wrap">
    <div class="info-card">
        <h2 class="info-title">Who We Are</h2>
        <p><?php echo nl2br(htmlentities($aboutContent)); ?></p>
    </div>

    <div class="info-grid">
        <div class="info-box">
            <h3><i class="fas fa-route"></i> Curated Packages</h3>
            <p>Adventure, trekking, wildlife, and cultural trips designed for all traveler types.</p>
        </div>
        <div class="info-box">
            <h3><i class="fas fa-shield-halved"></i> Trusted Booking</h3>
            <p>Simple booking flow with account management, trip history, and secure sessions.</p>
        </div>
        <div class="info-box">
            <h3><i class="fas fa-headset"></i> Responsive Support</h3>
            <p>Enquiry system and help center pages so users can quickly reach your team.</p>
        </div>
    </div>

</div>

<footer class="site-footer">
    <div class="footer-content">
        <div class="footer-grid">
            <div class="footer-section"><div class="footer-brand"><?php echo SITE_NAME; ?></div><p class="footer-description"><?php echo SITE_DESCRIPTION; ?></p></div>
            <div class="footer-section"><h3>Quick Links</h3><ul class="footer-links"><li><a href="index.php">Home</a></li><li><a href="packages.php">All Packages</a></li><li><a href="about.php">About Us</a></li><li><a href="help-center.php">Help Center</a></li></ul></div>
            <div class="footer-section"><h3>Support</h3><ul class="footer-links"><li><a href="contact.php">Contact Us</a></li><li><a href="privacy-policy.php">Privacy Policy</a></li><li><a href="terms.php">Terms of Service</a></li></ul></div>
            <div class="footer-section"><h3>Contact</h3><ul class="footer-links"><li><i class="fas fa-envelope"></i> info@yatra.com</li><li><i class="fas fa-phone"></i> +977-1-4234567</li><li><i class="fas fa-map-marker-alt"></i> Kathmandu, Nepal</li></ul></div>
        </div>
        <div class="footer-bottom"><p>&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All rights reserved.</p></div>
    </div>
</footer>

<script>
function toggleMobileMenu(){const navLinks=document.getElementById('navLinks');if(navLinks){navLinks.classList.toggle('active');}}
</script>
</body>
</html>
