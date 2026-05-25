<?php
session_start();
include('includes/config.php');
?>
<!DOCTYPE HTML>
<html lang="<?php echo $currentLang; ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Help Center - <?php echo SITE_NAME; ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link href="css/style.css" rel="stylesheet" type="text/css">
<style>
.page-wrap{max-width:1100px;margin:30px auto;padding:0 24px 60px;}
.faq-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px;}
.faq-card{background:var(--bg-primary);border-radius:16px;box-shadow:var(--shadow);padding:22px;}
.faq-card h3{font-size:18px;margin-bottom:8px;}
@media (max-width:900px){.faq-grid{grid-template-columns:1fr;}}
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

<section class="hero-section" style="min-height:300px;padding:80px 24px 50px;">
    <div class="hero-content">
        <h1>Help Center</h1>
        <p>Find answers to common questions about booking, payments, and cancellations.</p>
    </div>
</section>

<div class="page-wrap">
    <div class="faq-grid">
        <div class="faq-card"><h3>How do I book a package?</h3><p>Create an account, open package details, select your travel date, and submit your booking request.</p></div>
        <div class="faq-card"><h3>Can I cancel a booking?</h3><p>Yes. Logged in users can manage or review status from the My Bookings page.</p></div>
        <div class="faq-card"><h3>How can I contact support?</h3><p>Use the enquiry form on <a href="contact.php">Contact Us</a>. Admin can respond from the enquiry panel.</p></div>
        <div class="faq-card"><h3>Do I need an account to book?</h3><p>Yes. Booking requires login to keep your trip records and request status secure.</p></div>
        <div class="faq-card"><h3>Where can I read your policies?</h3><p>See our <a href="privacy-policy.php">Privacy Policy</a> and <a href="terms.php">Terms of Service</a>.</p></div>
        <div class="faq-card"><h3>Can I request a custom itinerary?</h3><p>Yes. Submit your travel preferences via Contact Us and our team can suggest a custom route.</p></div>
    </div>
</div>

<script>
function toggleMobileMenu(){const navLinks=document.getElementById('navLinks');if(navLinks){navLinks.classList.toggle('active');}}
</script>
</body>
</html>
