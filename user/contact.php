<?php
session_start();
include('includes/config.php');

$success = '';
$error = '';
$fullName = '';
$email = '';
$mobile = '';
$subject = '';
$description = '';

if (!empty($_SESSION['login'])) {
    try {
        $uSql = "SELECT FullName, EmailId, MobileNumber FROM tblusers WHERE EmailId = :email LIMIT 1";
        $uQuery = $dbh->prepare($uSql);
        $uQuery->bindParam(':email', $_SESSION['login'], PDO::PARAM_STR);
        $uQuery->execute();
        $u = $uQuery->fetch(PDO::FETCH_OBJ);
        if ($u) {
            $fullName = $u->FullName;
            $email = $u->EmailId;
            $mobile = $u->MobileNumber;
        }
    } catch (Exception $e) {
    }
}

if (isset($_POST['submit_enquiry'])) {
    if (empty($_POST['_csrf']) || !verify_csrf_token($_POST['_csrf'])) {
        $error = 'Invalid form submission. Please refresh and try again.';
    } else {
        $fullName = trim($_POST['fullname']);
        $email = trim($_POST['email']);
        $mobile = trim($_POST['mobile']);
        $subject = trim($_POST['subject']);
        $description = trim($_POST['description']);

        if ($fullName === '' || $email === '' || $mobile === '' || $subject === '' || $description === '') {
            $error = 'Please fill in all required fields.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif (!preg_match('/^[0-9+\-\s]{7,20}$/', $mobile)) {
            $error = 'Please enter a valid mobile number.';
        } else {
            try {
                $sql = "INSERT INTO tblenquiry (FullName, EmailId, MobileNumber, Subject, Description, Status) VALUES (:fullname, :email, :mobile, :subject, :description, 0)";
                $query = $dbh->prepare($sql);
                $query->bindParam(':fullname', $fullName, PDO::PARAM_STR);
                $query->bindParam(':email', $email, PDO::PARAM_STR);
                $query->bindParam(':mobile', $mobile, PDO::PARAM_STR);
                $query->bindParam(':subject', $subject, PDO::PARAM_STR);
                $query->bindParam(':description', $description, PDO::PARAM_STR);
                $query->execute();

                $success = 'Your enquiry has been submitted. Our team will contact you soon.';
                $subject = '';
                $description = '';
            } catch (Exception $e) {
                $error = 'Could not submit your enquiry right now. Please try again later.';
            }
        }
    }
}
?>
<!DOCTYPE HTML>
<html lang="<?php echo $currentLang; ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Contact Us - <?php echo SITE_NAME; ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link href="css/style.css" rel="stylesheet" type="text/css">
<style>
.page-wrap{max-width:1100px;margin:30px auto;padding:0 24px 60px;}
.contact-grid{display:grid;grid-template-columns:1fr 1fr;gap:20px;}
.card{background:var(--bg-primary);border-radius:18px;box-shadow:var(--shadow-lg);padding:28px;}
.card h2{font-family:'Poppins',sans-serif;font-size:28px;margin-bottom:8px;}
.contact-item{margin-bottom:12px;color:var(--text-secondary);}
@media (max-width:900px){.contact-grid{grid-template-columns:1fr;}}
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
        <h1>Contact Us</h1>
        <p>Questions about packages, bookings, or custom tours? Send us an enquiry.</p>
    </div>
</section>

<div class="page-wrap">
    <div class="contact-grid">
        <div class="card">
            <h2>Send Enquiry</h2>
            <?php if (!empty($success)) { ?><div class="success-msg"><?php echo htmlentities($success); ?></div><?php } ?>
            <?php if (!empty($error)) { ?><div class="error-msg"><?php echo htmlentities($error); ?></div><?php } ?>
            <form method="post">
                <?php echo csrf_input(); ?>
                <div class="form-group"><label class="form-label">Full Name</label><input type="text" name="fullname" class="form-control" required value="<?php echo htmlentities($fullName); ?>"></div>
                <div class="form-group"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required value="<?php echo htmlentities($email); ?>"></div>
                <div class="form-group"><label class="form-label">Mobile</label><input type="text" name="mobile" class="form-control" required value="<?php echo htmlentities($mobile); ?>"></div>
                <div class="form-group"><label class="form-label">Subject</label><input type="text" name="subject" class="form-control" required value="<?php echo htmlentities($subject); ?>"></div>
                <div class="form-group"><label class="form-label">Message</label><textarea name="description" rows="5" class="form-control" required><?php echo htmlentities($description); ?></textarea></div>
                <button type="submit" name="submit_enquiry" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Submit Enquiry</button>
            </form>
        </div>
        <div class="card">
            <h2>Travel Support</h2>
            <p class="contact-item"><i class="fas fa-envelope"></i> info@yatra.com</p>
            <p class="contact-item"><i class="fas fa-phone"></i> +977-1-4234567</p>
            <p class="contact-item"><i class="fas fa-location-dot"></i> Kathmandu, Nepal</p>
            <p class="contact-item"><i class="fas fa-clock"></i> Mon-Sat: 9:00 AM - 6:00 PM</p>
            <p style="margin-top:12px;color:var(--text-secondary);">Need quick answers? Visit our <a href="help-center.php">Help Center</a>.</p>
        </div>
    </div>
</div>

<script>
function toggleMobileMenu(){const navLinks=document.getElementById('navLinks');if(navLinks){navLinks.classList.toggle('active');}}
</script>
</body>
</html>
