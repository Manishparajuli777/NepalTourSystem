<?php
session_start();
include('includes/config.php');

$termsContent = 'By using this website, you agree to provide accurate booking details, respect cancellation rules, and comply with applicable travel and local regulations.';
try {
    $sql = "SELECT detail FROM tblpages WHERE type = :type LIMIT 1";
    $query = $dbh->prepare($sql);
    $type = 'terms';
    $query->bindParam(':type', $type, PDO::PARAM_STR);
    $query->execute();
    $row = $query->fetch(PDO::FETCH_OBJ);
    if ($row && !empty($row->detail)) {
        $termsContent = $row->detail;
    }
} catch (Exception $e) {
}
?>
<!DOCTYPE HTML>
<html lang="<?php echo $currentLang; ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Terms of Service - <?php echo SITE_NAME; ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link href="css/style.css" rel="stylesheet" type="text/css">
<style>
.terms-wrap{max-width:1000px;margin:30px auto;padding:0 24px 60px;}
.terms-card{background:var(--bg-primary);border-radius:18px;box-shadow:var(--shadow-lg);padding:30px;}
.terms-card h2{font-family:'Poppins',sans-serif;font-size:32px;margin-bottom:12px;}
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

<section class="hero-section" style="min-height:280px;padding:70px 24px 40px;">
    <div class="hero-content"><h1>Terms of Service</h1><p>Rules and conditions for using <?php echo SITE_NAME; ?>.</p></div>
</section>

<div class="terms-wrap">
    <div class="terms-card">
        <h2>Website Terms</h2>
        <p><?php echo nl2br(htmlentities($termsContent)); ?></p>
        <p style="margin-top:16px;">If you have questions about these terms, please <a href="contact.php">contact our support team</a>.</p>
    </div>
</div>

<script>
function toggleMobileMenu(){const navLinks=document.getElementById('navLinks');if(navLinks){navLinks.classList.toggle('active');}}
</script>
</body>
</html>
