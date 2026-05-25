<?php
session_start();
include('includes/config.php');

$sql = "SELECT id, Title, Slug, Excerpt, Content, CoverImage, CreatedAt FROM tblblog WHERE Status = 1 ORDER BY CreatedAt DESC";
$q = $dbh->prepare($sql);
$q->execute();
$posts = $q->fetchAll(PDO::FETCH_OBJ);
?>
<!doctype html>
<html lang="<?php echo $currentLang; ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Travel Guide - <?php echo SITE_NAME; ?></title>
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
        <span class="section-tag">Blog</span>
        <h2 class="section-title">Travel Guide</h2>
        <p class="section-subtitle">Tips, routes, and destination insights for Nepal adventures.</p>
    </div>

    <?php if (empty($posts)) { ?>
        <p style="color:var(--text-secondary);">No blog posts available yet.</p>
    <?php } else { ?>
        <div style="display:grid; gap:16px;">
            <?php foreach ($posts as $post) { ?>
                <article style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:18px; box-shadow:var(--shadow);">
                    <h3 style="margin:0 0 8px; color:var(--text-primary);"><?php echo htmlentities($post->Title); ?></h3>
                    <div style="font-size:13px; color:var(--text-muted); margin-bottom:10px;"><i class="fas fa-calendar-alt"></i> <?php echo date('M d, Y', strtotime($post->CreatedAt)); ?></div>
                    <p style="color:var(--text-secondary); margin-bottom:8px;"><?php echo htmlentities($post->Excerpt); ?></p>
                    <div style="color:var(--text-primary); line-height:1.7;"><?php echo nl2br(htmlentities($post->Content)); ?></div>
                </article>
            <?php } ?>
        </div>
    <?php } ?>
</div>
</body>
</html>
