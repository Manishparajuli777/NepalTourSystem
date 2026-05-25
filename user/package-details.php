<?php
session_start();
include('includes/config.php');

if(!isset($_SESSION['login']))
{
    header("location:login.php");
    exit;
}

$email = $_SESSION['login'];
$pkgid = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['wishlist_action'])) {
    if (empty($_POST['_csrf']) || !verify_csrf_token($_POST['_csrf'])) {
        $error = "Invalid form submission.";
    } else {
        $wishPkg = intval($_POST['pkgid']);
        if ($wishPkg > 0) {
            if ($_POST['wishlist_action'] === 'add') {
                $wSql = "INSERT IGNORE INTO tblwishlist (UserEmail, PackageId) VALUES (:email, :pkgid)";
                $wQuery = $dbh->prepare($wSql);
                $wQuery->bindParam(':email', $email, PDO::PARAM_STR);
                $wQuery->bindParam(':pkgid', $wishPkg, PDO::PARAM_INT);
                $wQuery->execute();
                $msg = "Added to your wishlist.";
            }

            if ($_POST['wishlist_action'] === 'remove') {
                $wSql = "DELETE FROM tblwishlist WHERE UserEmail = :email AND PackageId = :pkgid";
                $wQuery = $dbh->prepare($wSql);
                $wQuery->bindParam(':email', $email, PDO::PARAM_STR);
                $wQuery->bindParam(':pkgid', $wishPkg, PDO::PARAM_INT);
                $wQuery->execute();
                $msg = "Removed from your wishlist.";
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if (empty($_POST['_csrf']) || !verify_csrf_token($_POST['_csrf'])) {
        $error = "Invalid form submission.";
    } else {
        $reviewPkg = intval($_POST['pkgid']);
        $rating = isset($_POST['rating']) ? intval($_POST['rating']) : 0;
        $reviewText = isset($_POST['review_text']) ? trim($_POST['review_text']) : '';

        if ($reviewPkg < 1 || $rating < 1 || $rating > 5) {
            $error = "Please select a valid rating from 1 to 5.";
        } else {
            $rSql = "INSERT INTO tblreviews (PackageId, UserEmail, Rating, ReviewText)
                     VALUES (:pkgid, :email, :rating, :review)
                     ON DUPLICATE KEY UPDATE Rating = VALUES(Rating), ReviewText = VALUES(ReviewText), CreatedAt = CURRENT_TIMESTAMP";
            $rQuery = $dbh->prepare($rSql);
            $rQuery->bindParam(':pkgid', $reviewPkg, PDO::PARAM_INT);
            $rQuery->bindParam(':email', $email, PDO::PARAM_STR);
            $rQuery->bindParam(':rating', $rating, PDO::PARAM_INT);
            $rQuery->bindParam(':review', $reviewText, PDO::PARAM_STR);
            $rQuery->execute();
            $msg = "Your review has been saved.";
        }
    }
}

// authenticated users continue (guard clause applied)

    $error = '';
    if(isset($_POST['book'])) {
        // CSRF protection
        if (empty($_POST['_csrf']) || !verify_csrf_token($_POST['_csrf'])) {
            $error = "Invalid form submission.";
        } else {
            $pkgid = intval($_POST['pkgid']);
            // single-day booking: only a start date is required — set ToDate = FromDate
            $fromdate = trim($_POST['fromdate']);
            $todate = $fromdate; // single-day booking
            $totalPeople = isset($_POST['totalpeople']) ? intval($_POST['totalpeople']) : 0;
            $comment = trim($_POST['comment']);
            $fromObj = DateTime::createFromFormat('Y-m-d', $fromdate);
            $todayObj = new DateTime('today');

            if (!$fromObj || $fromObj->format('Y-m-d') !== $fromdate) {
                $error = "Please select a valid date using the calendar.";
            } elseif ($fromObj < $todayObj) {
                $error = "Start date cannot be in the past.";
            } elseif ($totalPeople < 1) {
                $error = "Please enter at least 1 person.";
            } else {
                $pkgSql = "SELECT PackagePrice, MaxPeople FROM tbltourpackages WHERE PackageId = :pkgid LIMIT 1";
                $pkgQuery = $dbh->prepare($pkgSql);
                $pkgQuery->bindParam(':pkgid', $pkgid, PDO::PARAM_INT);
                $pkgQuery->execute();
                $pkgData = $pkgQuery->fetch(PDO::FETCH_OBJ);

                if (!$pkgData) {
                    $error = "Selected package was not found.";
                } else {
                    $overlapSql = "SELECT COUNT(*) AS overlap_count FROM tblbooking WHERE PackageId = :pkgid AND UserEmail = :email AND status IN (0,1) AND (:fromdate <= ToDate AND :todate >= FromDate)";
                    $overlapQuery = $dbh->prepare($overlapSql);
                    $overlapQuery->bindParam(':pkgid', $pkgid, PDO::PARAM_INT);
                    $overlapQuery->bindParam(':email', $email, PDO::PARAM_STR);
                    $overlapQuery->bindParam(':fromdate', $fromdate, PDO::PARAM_STR);
                    $overlapQuery->bindParam(':todate', $todate, PDO::PARAM_STR);
                    $overlapQuery->execute();
                    $overlap = $overlapQuery->fetch(PDO::FETCH_OBJ);

                    if ($overlap && intval($overlap->overlap_count) > 0) {
                        $error = "You already have a pending or confirmed booking for this package in the selected date range.";
                    } else {
                        $capacitySql = "SELECT COALESCE(SUM(TotalPeople), 0) AS booked_people FROM tblbooking WHERE PackageId = :pkgid AND status IN (0,1) AND (:fromdate <= ToDate AND :todate >= FromDate)";
                        $capacityQuery = $dbh->prepare($capacitySql);
                        $capacityQuery->bindParam(':pkgid', $pkgid, PDO::PARAM_INT);
                        $capacityQuery->bindParam(':fromdate', $fromdate, PDO::PARAM_STR);
                        $capacityQuery->bindParam(':todate', $todate, PDO::PARAM_STR);
                        $capacityQuery->execute();
                        $capacity = $capacityQuery->fetch(PDO::FETCH_OBJ);

                        $alreadyBooked = $capacity ? intval($capacity->booked_people) : 0;
                        $maxPeople = max(1, intval($pkgData->MaxPeople));
                        $remainingSeats = $maxPeople - $alreadyBooked;

                        if ($totalPeople > $remainingSeats) {
                            $error = "Only " . max(0, $remainingSeats) . " seat(s) are available on this date.";
                        } else {
                        // single-day booking — charge for the start date only
                        $tripDays = 1;
                        $totalAmount = $totalPeople * floatval($pkgData->PackagePrice);
                        $status = 0;

                        $sql = "INSERT INTO tblbooking (PackageId, UserEmail, FromDate, ToDate, TotalPeople, Comment, status, amts) VALUES (:pkgid, :email, :fromdate, :todate, :totalpeople, :comment, :status, :amts)";
                        $ins = $dbh->prepare($sql);
                        $ins->bindParam(':pkgid', $pkgid, PDO::PARAM_INT);
                        $ins->bindParam(':email', $email, PDO::PARAM_STR);
                        $ins->bindParam(':fromdate', $fromdate, PDO::PARAM_STR);
                        $ins->bindParam(':todate', $todate, PDO::PARAM_STR);
                        $ins->bindParam(':totalpeople', $totalPeople, PDO::PARAM_INT);
                        $ins->bindParam(':comment', $comment, PDO::PARAM_STR);
                        $ins->bindParam(':status', $status, PDO::PARAM_INT);
                        $ins->bindParam(':amts', $totalAmount);
                        $ins->execute();

                        $msg = "Booking request submitted for " . htmlentities($fromdate) . " for " . intval($totalPeople) . " person(s). Estimated total: " . format_currency_local($totalAmount);
                        }
                    }
                }
            }
        }
    }

    $sql = "SELECT * FROM tbltourpackages WHERE PackageId = :pkgid";
    $query = $dbh->prepare($sql);
    $query->bindParam(':pkgid', $pkgid, PDO::PARAM_STR);
    $query->execute();
    $result = $query->fetch(PDO::FETCH_OBJ);

    // Fetch related packages (same PackageType), exclude current package
    $relatedPackages = [];
    if ($result && !empty($result->PackageType)) {
        $sqlRel = "SELECT * FROM tbltourpackages WHERE PackageType = :ptype AND PackageId != :pid ORDER BY PackageId DESC LIMIT 4";
        $qRel = $dbh->prepare($sqlRel);
        $qRel->bindParam(':ptype', $result->PackageType, PDO::PARAM_STR);
        $qRel->bindParam(':pid', $pkgid, PDO::PARAM_INT);
        $qRel->execute();
        $relatedPackages = $qRel->fetchAll(PDO::FETCH_OBJ);
    }

    $isWishlisted = false;
    $wishlistSql = "SELECT 1 FROM tblwishlist WHERE UserEmail = :email AND PackageId = :pkgid LIMIT 1";
    $wishlistQuery = $dbh->prepare($wishlistSql);
    $wishlistQuery->bindParam(':email', $email, PDO::PARAM_STR);
    $wishlistQuery->bindParam(':pkgid', $pkgid, PDO::PARAM_INT);
    $wishlistQuery->execute();
    $isWishlisted = $wishlistQuery->fetch() ? true : false;

    $reviewSummarySql = "SELECT COUNT(*) AS total_reviews, COALESCE(AVG(Rating), 0) AS avg_rating FROM tblreviews WHERE PackageId = :pkgid";
    $reviewSummaryQuery = $dbh->prepare($reviewSummarySql);
    $reviewSummaryQuery->bindParam(':pkgid', $pkgid, PDO::PARAM_INT);
    $reviewSummaryQuery->execute();
    $reviewSummary = $reviewSummaryQuery->fetch(PDO::FETCH_OBJ);

    $userReviewSql = "SELECT Rating, ReviewText FROM tblreviews WHERE PackageId = :pkgid AND UserEmail = :email LIMIT 1";
    $userReviewQuery = $dbh->prepare($userReviewSql);
    $userReviewQuery->bindParam(':pkgid', $pkgid, PDO::PARAM_INT);
    $userReviewQuery->bindParam(':email', $email, PDO::PARAM_STR);
    $userReviewQuery->execute();
    $userReview = $userReviewQuery->fetch(PDO::FETCH_OBJ);

    $reviewsSql = "SELECT r.Rating, r.ReviewText, r.CreatedAt, u.FullName
                   FROM tblreviews r
                   LEFT JOIN tblusers u ON r.UserEmail = u.EmailId
                   WHERE r.PackageId = :pkgid
                   ORDER BY r.CreatedAt DESC
                   LIMIT 8";
    $reviewsQuery = $dbh->prepare($reviewsSql);
    $reviewsQuery->bindParam(':pkgid', $pkgid, PDO::PARAM_INT);
    $reviewsQuery->execute();
    $reviews = $reviewsQuery->fetchAll(PDO::FETCH_OBJ);
?>
<!DOCTYPE HTML>
<html lang="<?php echo $currentLang; ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="alternate" hreflang="en" href="<?php echo strtok($_SERVER['REQUEST_URI'], '?') . '?lang=en'; ?>" />
    <link rel="alternate" hreflang="es" href="<?php echo strtok($_SERVER['REQUEST_URI'], '?') . '?lang=es'; ?>" />
<title><?php echo htmlentities($result->PackageName); ?> - <?php echo SITE_NAME; ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link href="css/style.css" rel="stylesheet" type="text/css">
<style>
.package-detail-section {
    max-width: 1200px;
    margin: 40px auto;
    padding: 0 24px;
}

.detail-grid {
    display: grid;
    grid-template-columns: 1fr 400px;
    gap: 40px;
    margin-bottom: 40px;
}

.detail-main {
    background: var(--bg-primary);
    padding: 40px;
    border-radius: 20px;
    box-shadow: var(--shadow-lg);
}

.detail-sidebar {
    position: sticky;
    top: 90px;
    align-self: start;
}

.booking-card {
    background: var(--bg-primary);
    padding: 32px;
    border-radius: 20px;
    box-shadow: var(--shadow-xl);
    border: 2px solid var(--primary);
}

.detail-image {
    width: 100%;
    height: 400px;
    object-fit: cover;
    border-radius: 16px;
    margin-bottom: 32px;
}

.detail-type {
    color: var(--primary);
    font-size: 14px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 12px;
}

.detail-title {
    font-family: 'Poppins', sans-serif;
    font-size: 38px;
    font-weight: 800;
    color: var(--text-primary);
    margin-bottom: 20px;
    line-height: 1.2;
}

.detail-location {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 18px;
    color: var(--text-secondary);
    margin-bottom: 32px;
}

.detail-location i {
    color: var(--primary);
    font-size: 20px;
}

.detail-section {
    margin-bottom: 32px;
}

.detail-section h3 {
    font-family: 'Poppins', sans-serif;
    font-size: 24px;
    color: var(--text-primary);
    margin-bottom: 16px;
}

.detail-section p {
    color: var(--text-secondary);
    font-size: 16px;
    line-height: 1.8;
}

.features-list {
    list-style: none;
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
    gap: 16px;
}

.features-list li {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 14px;
    background: var(--bg-secondary);
    border-radius: 10px;
    font-size: 15px;
}

.features-list li i {
    color: var(--primary);
    font-size: 18px;
}

.price-display {
    background: linear-gradient(135deg, #FFF7ED, #FFEDD5);
    padding: 24px;
    border-radius: 16px;
    text-align: center;
    margin-bottom: 24px;
    border: 2px solid var(--primary-light);
}

.price-label {
    font-size: 14px;
    color: var(--text-secondary);
    margin-bottom: 8px;
}

.price-value {
    font-family: 'Poppins', sans-serif;
    font-size: 48px;
    font-weight: 800;
    color: var(--primary);
    line-height: 1;
}

.price-per {
    font-size: 16px;
    color: var(--text-secondary);
    margin-top: 8px;
}

.trip-summary {
    background: var(--bg-secondary);
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 14px;
    margin: 16px 0 20px;
}

.trip-summary-item {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 8px;
    font-size: 14px;
}

.trip-summary-item:last-child {
    margin-bottom: 0;
}

.trip-summary-item strong {
    color: var(--text-primary);
}

.calendar-widget {
    margin-top: 14px;
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 12px;
    background: #fff;
}

.calendar-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 10px;
}

.calendar-title {
    font-weight: 700;
    font-size: 14px;
}

.calendar-nav-btn {
    border: 1px solid var(--border);
    background: var(--bg-primary);
    border-radius: 8px;
    width: 30px;
    height: 30px;
    cursor: pointer;
}

.calendar-grid {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 4px;
}

.calendar-day-name,
.calendar-day-cell {
    text-align: center;
    padding: 6px 0;
    font-size: 12px;
    border-radius: 6px;
}

.calendar-day-name {
    font-weight: 700;
    color: var(--text-secondary);
}

.calendar-day-cell.is-muted {
    color: var(--text-muted);
}

.calendar-day-cell.is-range {
    background: #ffedd5;
}

.calendar-day-cell.is-start,
.calendar-day-cell.is-end {
    background: var(--primary);
    color: #fff;
    font-weight: 700;
}

@media (max-width: 968px) {
    .detail-grid {
        grid-template-columns: 1fr;
    }
    
    .detail-sidebar {
        position: static;
    }
}
</style>
</head>
<body>

<!-- Navigation -->
<nav class="main-nav">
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

<!-- Package Details -->
<div class="package-detail-section">
    <?php if(!empty($msg)) { ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <?php echo $msg; ?>
        </div>
    <?php } ?>
    <?php if(!empty($error)) { ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo htmlentities($error); ?>
        </div>
    <?php } ?>
    
    <div class="detail-grid">
        <div class="detail-main">
            <?php
                $filename = trim($result->PackageImage);
                $fsPath = __DIR__ . '/../photo/' . $filename;
                $urlPath = '../photo/' . $filename;
                if (empty($filename) || !file_exists($fsPath)) {
                    $urlPath = '../photo/1.jpg';
                }
            ?>
            <img src="<?php echo $urlPath; ?>" alt="<?php echo htmlentities($result->PackageName); ?>" class="detail-image" loading="lazy">
            
            <div class="detail-type"><?php echo htmlentities($result->PackageType); ?></div>
            <h1 class="detail-title"><?php echo htmlentities($result->PackageName); ?></h1>
            <div class="detail-location">
                <i class="fas fa-map-marker-alt"></i>
                <?php echo htmlentities($result->PackageLocation); ?>
            </div>

            <div style="margin-bottom: 18px; display:flex; gap:12px; align-items:center; flex-wrap:wrap;">
                <span style="background: var(--bg-secondary); border: 1px solid var(--border); border-radius: 999px; padding: 8px 14px; font-size: 13px; color: var(--text-secondary);">
                    <i class="fas fa-clock"></i> <?php echo max(1, intval($result->DurationDays)); ?> day(s)
                </span>
                <form method="post" style="margin:0;">
                    <?php echo csrf_input(); ?>
                    <input type="hidden" name="pkgid" value="<?php echo intval($pkgid); ?>">
                    <input type="hidden" name="wishlist_action" value="<?php echo $isWishlisted ? 'remove' : 'add'; ?>">
                    <button type="submit" class="btn" style="padding:8px 14px; border-radius:999px; border:1px solid var(--border); background: <?php echo $isWishlisted ? '#FEE2E2' : '#fff'; ?>; color: <?php echo $isWishlisted ? '#B91C1C' : 'var(--text-primary)'; ?>;">
                        <i class="fas fa-heart"></i> <?php echo $isWishlisted ? 'Remove from Wishlist' : 'Add to Wishlist'; ?>
                    </button>
                </form>
            </div>
            
            <div class="detail-section">
                <h3>About This Experience</h3>
                <p><?php echo nl2br(htmlentities($result->PackageDetails)); ?></p>
            </div>
            
            <div class="detail-section">
                <h3>What's Included</h3>
                <ul class="features-list">
                    <?php 
                    $features = explode(',', $result->PackageFetures);
                    foreach($features as $feature) {
                        if(trim($feature)) {
                    ?>
                        <li>
                            <i class="fas fa-check-circle"></i>
                            <?php echo htmlentities(trim($feature)); ?>
                        </li>
                    <?php 
                        }
                    } 
                    ?>
                </ul>
            </div>

            <?php if (!empty($result->VideoUrl)) { ?>
            <div class="detail-section">
                <h3>Photo & Video Gallery</h3>
                <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap:14px;">
                    <img src="<?php echo $urlPath; ?>" alt="<?php echo htmlentities($result->PackageName); ?>" style="width:100%; height:180px; object-fit:cover; border-radius:12px; border:1px solid var(--border);">
                    <a href="<?php echo htmlentities($result->VideoUrl); ?>" target="_blank" rel="noopener noreferrer" style="display:flex; align-items:center; justify-content:center; border-radius:12px; border:1px solid var(--border); background: var(--bg-secondary); text-decoration:none; color:var(--text-primary); min-height:180px; font-weight:700;">
                        <i class="fas fa-play-circle" style="margin-right:8px; color:var(--primary);"></i> Watch Tour Video
                    </a>
                </div>
            </div>
            <?php } ?>

            <div class="detail-section">
                <h3>Map</h3>
                <iframe
                    title="Package location map"
                    src="https://www.google.com/maps?q=<?php echo rawurlencode($result->PackageLocation . ', Nepal'); ?>&output=embed"
                    style="width:100%; height:320px; border:0; border-radius:14px;"
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade"></iframe>
            </div>

            <div class="detail-section">
                <h3>Reviews & Ratings</h3>
                <div style="margin-bottom:14px; color:var(--text-secondary);">
                    <strong style="color:var(--text-primary);"><?php echo number_format(floatval($reviewSummary->avg_rating), 1); ?>/5</strong>
                    from <?php echo intval($reviewSummary->total_reviews); ?> review(s)
                </div>

                <form method="post" style="background: var(--bg-secondary); border:1px solid var(--border); padding:14px; border-radius:12px; margin-bottom:14px;">
                    <?php echo csrf_input(); ?>
                    <input type="hidden" name="pkgid" value="<?php echo intval($pkgid); ?>">
                    <input type="hidden" name="submit_review" value="1">
                    <div style="display:flex; gap:10px; align-items:center; margin-bottom:10px; flex-wrap:wrap;">
                        <label style="font-weight:600;">Your rating</label>
                        <select name="rating" class="form-control" style="max-width:120px;" required>
                            <option value="">Select</option>
                            <?php for ($r = 5; $r >= 1; $r--) { ?>
                                <option value="<?php echo $r; ?>" <?php echo ($userReview && intval($userReview->Rating) === $r) ? 'selected' : ''; ?>><?php echo $r; ?> star</option>
                            <?php } ?>
                        </select>
                    </div>
                    <textarea name="review_text" class="form-control" rows="3" placeholder="Share your travel experience"><?php echo $userReview ? htmlentities($userReview->ReviewText) : ''; ?></textarea>
                    <button type="submit" class="btn btn-primary" style="margin-top:10px;"><i class="fas fa-star"></i> Save Review</button>
                </form>

                <?php if (!empty($reviews)) { ?>
                    <?php foreach ($reviews as $rv) { ?>
                        <div style="border:1px solid var(--border); border-radius:12px; padding:12px; margin-bottom:10px; background:#fff;">
                            <div style="display:flex; justify-content:space-between; gap:10px; margin-bottom:6px; flex-wrap:wrap;">
                                <strong><?php echo htmlentities($rv->FullName ? $rv->FullName : 'Traveler'); ?></strong>
                                <span style="color:#D97706;"><?php echo str_repeat('★', max(1, intval($rv->Rating))); ?></span>
                            </div>
                            <div style="color:var(--text-secondary);"><?php echo nl2br(htmlentities($rv->ReviewText)); ?></div>
                        </div>
                    <?php } ?>
                <?php } else { ?>
                    <p style="color:var(--text-muted);">No reviews yet. Be the first to review this trip.</p>
                <?php } ?>
            </div>
        </div>

        <?php if (!empty($relatedPackages)) { ?>
        <div class="related-packages" style="margin-top:28px; grid-column: 1 / -1;">
            <div class="section-header" style="margin-bottom:14px;">
                <span class="section-tag">Similar</span>
                <h3 class="section-title" style="font-size:20px;"><?php echo __("related.title"); ?></h3>
                <p class="section-subtitle" style="margin-top:6px;">Other packages in the same category</p>
            </div>
            <div class="package-grid" style="grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap:16px;">
                <?php foreach ($relatedPackages as $pkg) {
                    $rfile = trim($pkg->PackageImage);
                    $rfs = __DIR__ . '/../photo/' . $rfile;
                    $rurl = '../photo/' . $rfile;
                    if (empty($rfile) || !file_exists($rfs)) { $rurl = '../photo/1.jpg'; }
                ?>
                <div class="package-card">
                    <div class="package-image-container">
                        <img src="<?php echo $rurl; ?>" alt="<?php echo htmlentities($pkg->PackageName); ?>" class="package-image" loading="lazy" onerror="this.onerror=null;this.src='../photo/1.jpg';">
                        <div class="package-badge"><?php echo htmlentities($pkg->PackageType); ?></div>
                    </div>
                    <div class="package-content">
                        <div class="package-type"><?php echo htmlentities($pkg->PackageType); ?></div>
                        <h4 class="package-title"><?php echo htmlentities($pkg->PackageName); ?></h4>
                        <div class="package-location"><i class="fas fa-map-marker-alt"></i> <?php echo htmlentities($pkg->PackageLocation); ?></div>
                        <div class="package-footer">
                            <div class="package-price">
                                <span class="price-amount"><?php echo format_currency_local($pkg->PackagePrice); ?></span>
                                <span class="price-label">/ person</span>
                            </div>
                            <div class="card-actions">
                                <a href="package-details.php?id=<?php echo $pkg->PackageId; ?>" class="package-cta">View Details <i class="fas fa-arrow-right"></i></a>
                                <form method="post" action="cart.php" style="flex:1;display:flex;">
                                    <?php echo csrf_input(); ?>
                                    <input type="hidden" name="action" value="add">
                                    <input type="hidden" name="pkgid" value="<?php echo $pkg->PackageId; ?>">
                                    <button type="submit" class="package-addcart">Book Now</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                <?php } ?>
            </div>
        </div>
        <?php } ?>
        
        <div class="detail-sidebar">
            <div class="booking-card">
                <div class="price-display">
                    <div class="price-label"><?php echo __("starting_from"); ?></div>
                    <div class="price-value"><?php echo format_currency_local($result->PackagePrice); ?></div>
                    <div class="price-secondary">≈ <?php echo format_currency_usd($result->PackagePrice); ?> <small style="color:var(--text-muted);">(USD)</small></div>
                    <div class="price-per"><?php echo __("per_person"); ?></div>
                    <div style="margin-top:8px; font-size:13px; color:var(--text-secondary);"><i class="fas fa-users"></i> Max <?php echo intval($result->MaxPeople); ?> people per date</div>
                </div>
                
                <h3 style="margin-bottom: 20px; font-size: 20px;"><?php echo __("book_now"); ?></h3>
                
                <form method="post">
                    <?php echo csrf_input(); ?>
                    <input type="hidden" name="pkgid" value="<?php echo $pkgid; ?>">
                    <input type="hidden" id="packagePrice" value="<?php echo floatval($result->PackagePrice); ?>">
                    <input type="hidden" id="packageLimit" value="<?php echo max(1, intval($result->MaxPeople)); ?>">

                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-users"></i> People
                        </label>
                        <input type="number" id="totalpeople" name="totalpeople" class="form-control" min="1" max="<?php echo max(1, intval($result->MaxPeople)); ?>" step="1" required value="<?php echo isset($_POST['totalpeople']) ? max(1, intval($_POST['totalpeople'])) : 1; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-calendar-alt"></i> Start Date
                        </label>
                        <input type="date" id="fromdate" name="fromdate" class="form-control" required min="<?php echo date('Y-m-d'); ?>" value="<?php echo isset($_POST['fromdate']) ? htmlentities($_POST['fromdate']) : ''; ?>">
                    </div>
                    
                    <!-- single-day booking: keep a hidden ToDate that mirrors FromDate -->
                    <input type="hidden" id="todate" name="todate" value="<?php echo isset($_POST['fromdate']) ? htmlentities($_POST['fromdate']) : ''; ?>">

                    <div class="trip-summary" id="tripSummary">
                        <div class="trip-summary-item">
                            <span>People</span>
                            <strong id="tripPeople">1</strong>
                        </div>
                        <div class="trip-summary-item">
                            <span>Travel date</span>
                            <strong id="tripDate">-</strong>
                        </div>
                        <div class="trip-summary-item">
                            <span><?php echo __("estimated_total"); ?></span>
                            <strong id="tripAmount"><?php echo format_currency_local(0); ?></strong>
                        </div>
                    </div>

                    <div class="calendar-widget">
                        <div class="calendar-header">
                            <button type="button" class="calendar-nav-btn" id="calendarPrev" aria-label="Previous month">
                                <i class="fas fa-chevron-left"></i>
                            </button>
                            <div class="calendar-title" id="calendarTitle"></div>
                            <button type="button" class="calendar-nav-btn" id="calendarNext" aria-label="Next month">
                                <i class="fas fa-chevron-right"></i>
                            </button>
                        </div>
                        <div class="calendar-grid" id="calendarGrid"></div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-comment"></i> <?php echo __("special_requests"); ?>
                        </label>
                        <textarea name="comment" class="form-control" rows="4" placeholder="Any special requirements or preferences?"><?php echo isset($_POST['comment']) ? htmlentities($_POST['comment']) : ''; ?></textarea>
                    </div>
                    
                    <button type="submit" name="book" class="btn btn-primary" style="width: 100%; padding: 16px; font-size: 16px; justify-content: center;">
                        <i class="fas fa-calendar-check"></i> <?php echo __("book_now"); ?>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Footer -->
<footer class="site-footer">
    <div class="footer-content">
        <div class="footer-grid">
            <div class="footer-section">
                <div class="footer-brand"><?php echo SITE_NAME; ?></div>
                <p class="footer-description">
                    <?php echo SITE_DESCRIPTION; ?>. Start your journey with us today.
                </p>
                <div class="social-links">
                    <a href="#" class="social-link"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" class="social-link"><i class="fab fa-instagram"></i></a>
                    <a href="#" class="social-link"><i class="fab fa-twitter"></i></a>
                    <a href="#" class="social-link"><i class="fab fa-youtube"></i></a>
                </div>
            </div>
            
            <div class="footer-section">
                <h3>Quick Links</h3>
                <ul class="footer-links">
                    <li><a href="index.php">Home</a></li>
                    <li><a href="packages.php">All Packages</a></li>
                    <li><a href="about.php">About Us</a></li>
                    <li><a href="packages.php?type=Adventure">Adventures</a></li>
                    <li><a href="packages.php?type=Cultural">Cultural Tours</a></li>
                </ul>
            </div>
            
            <div class="footer-section">
                <h3>Support</h3>
                <ul class="footer-links">
                    <li><a href="help-center.php">Help Center</a></li>
                    <li><a href="contact.php">Contact Us</a></li>
                    <li><a href="privacy-policy.php">Privacy Policy</a></li>
                    <li><a href="terms.php">Terms of Service</a></li>
                </ul>
            </div>
            
            <div class="footer-section">
                <h3>Contact</h3>
                <ul class="footer-links">
                    <li><i class="fas fa-envelope"></i> info@yatra.com</li>
                    <li><i class="fas fa-phone"></i> +1 (555) 123-4567</li>
                    <li><i class="fas fa-map-marker-alt"></i> 123 Travel Street, City</li>
                </ul>
            </div>
        </div>
        
        <div class="footer-bottom">
            <p>&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All rights reserved. | Crafted with <i class="fas fa-heart" style="color: var(--primary);"></i> for travelers</p>
        </div>
    </div>
</footer>

<script>
// Navbar scroll effect
window.addEventListener('scroll', function() {
    const nav = document.querySelector('.main-nav');
    if (window.scrollY > 50) {
        nav.classList.add('scrolled');
    } else {
        nav.classList.remove('scrolled');
    }
});

// Mobile menu toggle
function toggleMobileMenu() {
    const navLinks = document.getElementById('navLinks');
    navLinks.classList.toggle('active');
}

// Close mobile menu when clicking outside
document.addEventListener('click', function(event) {
    const nav = document.querySelector('.main-nav');
    const toggle = document.querySelector('.mobile-menu-toggle');
    const navLinks = document.getElementById('navLinks');
    
    if (!nav.contains(event.target) && navLinks.classList.contains('active')) {
        navLinks.classList.remove('active');
    }
});

// Image zoom effect
const detailImage = document.querySelector('.detail-image');
if (detailImage) {
    detailImage.addEventListener('mouseenter', function() {
        this.style.transform = 'scale(1.05)';
        this.style.transition = 'transform 0.5s ease';
    });
    detailImage.addEventListener('mouseleave', function() {
        this.style.transform = 'scale(1)';
    });
}

// Animate booking card on scroll
const bookingCard = document.querySelector('.booking-card');
if (bookingCard) {
    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.animation = 'fadeInUp 0.8s ease-out';
            }
        });
    }, { threshold: 0.1 });
    
    observer.observe(bookingCard);
}

// Loading animation
window.addEventListener('load', function() {
    document.body.style.opacity = '0';
    setTimeout(function() {
        document.body.style.transition = 'opacity 0.5s ease';
        document.body.style.opacity = '1';
    }, 100);
});

// Smooth scroll to booking form
const bookNowBtn = document.querySelector('button[name="book"]');
if (bookNowBtn) {
    bookNowBtn.addEventListener('click', function() {
        this.style.animation = 'pulse 0.5s ease';
        setTimeout(() => {
            this.style.animation = '';
        }, 500);
    });
}

const fromDateInput = document.getElementById('fromdate');
const toDateInput = document.getElementById('todate');
const packagePriceInput = document.getElementById('packagePrice');
const totalPeopleInput = document.getElementById('totalpeople');
const packageLimitInput = document.getElementById('packageLimit');
const tripPeopleEl = document.getElementById('tripPeople');
const tripDateEl = document.getElementById('tripDate');
const tripAmountEl = document.getElementById('tripAmount');
const calendarGrid = document.getElementById('calendarGrid');
const calendarTitle = document.getElementById('calendarTitle');
const calendarPrev = document.getElementById('calendarPrev');
const calendarNext = document.getElementById('calendarNext');
let viewDate = new Date();

function parseYmd(ymd) {
    if (!ymd) return null;
    const parts = ymd.split('-');
    if (parts.length !== 3) return null;
    return new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
}

function updateTripEstimate() {
    const fromDate = parseYmd(fromDateInput.value);
    const pricePerDay = parseFloat(packagePriceInput.value || '0');
    const nprRate = <?php echo json_encode(defined('USD_TO_NPR_RATE') ? (float)USD_TO_NPR_RATE : 130.00); ?>;
    const maxPeople = parseInt(packageLimitInput ? packageLimitInput.value : '1', 10) || 1;
    let totalPeople = parseInt(totalPeopleInput ? totalPeopleInput.value : '1', 10) || 1;

    if (totalPeople < 1) totalPeople = 1;
    if (totalPeople > maxPeople) totalPeople = maxPeople;
    if (totalPeopleInput) totalPeopleInput.value = totalPeople;
    if (tripPeopleEl) tripPeopleEl.textContent = String(totalPeople);

    // mirror fromDate into hidden toDate (single-day booking)
    if (fromDateInput.value) {
        toDateInput.value = fromDateInput.value;
        toDateInput.min = fromDateInput.value;
    } else {
        toDateInput.value = '';
    }

    if (!fromDate) {
        tripDateEl.textContent = '-';
        tripAmountEl.textContent = '<?php echo SECONDARY_CURRENCY_SYMBOL; ?>0.00';
        renderCalendar();
        return;
    }

    // single-day booking: trip date shown and amount = pricePerDay
    tripDateEl.textContent = fromDateInput.value;
    const amountNpr = pricePerDay * totalPeople * nprRate;
    tripAmountEl.textContent = '<?php echo SECONDARY_CURRENCY_SYMBOL; ?>' + amountNpr.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    renderCalendar();
}

function sameDate(a, b) {
    return a && b && a.getFullYear() === b.getFullYear() && a.getMonth() === b.getMonth() && a.getDate() === b.getDate();
}

function renderCalendar() {
    if (!calendarGrid || !calendarTitle) return;
    const fromDate = parseYmd(fromDateInput.value);
    const toDate = parseYmd(toDateInput.value);
    const month = viewDate.getMonth();
    const year = viewDate.getFullYear();
    const monthLabel = viewDate.toLocaleDateString(undefined, { month: 'long', year: 'numeric' });
    calendarTitle.textContent = monthLabel;

    const dayNames = ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'];
    calendarGrid.innerHTML = dayNames.map(name => `<div class="calendar-day-name">${name}</div>`).join('');

    const firstDay = new Date(year, month, 1);
    const startWeekDay = firstDay.getDay();
    const daysInMonth = new Date(year, month + 1, 0).getDate();

    for (let i = 0; i < startWeekDay; i++) {
        calendarGrid.insertAdjacentHTML('beforeend', '<div class="calendar-day-cell is-muted"></div>');
    }

    for (let day = 1; day <= daysInMonth; day++) {
        const current = new Date(year, month, day);
        let cls = 'calendar-day-cell';

        if (fromDate && toDate && current >= fromDate && current <= toDate) {
            cls += ' is-range';
        }
        if (sameDate(current, fromDate)) {
            cls += ' is-start';
        }
        if (sameDate(current, toDate)) {
            cls += ' is-end';
        }

        calendarGrid.insertAdjacentHTML('beforeend', `<div class="${cls}">${day}</div>`);
    }
}

if (calendarPrev && calendarNext) {
    calendarPrev.addEventListener('click', function() {
        viewDate.setMonth(viewDate.getMonth() - 1);
        renderCalendar();
    });
    calendarNext.addEventListener('click', function() {
        viewDate.setMonth(viewDate.getMonth() + 1);
        renderCalendar();
    });
}

if (fromDateInput && toDateInput) {
    fromDateInput.addEventListener('change', updateTripEstimate);
    toDateInput.addEventListener('change', updateTripEstimate);
    if (totalPeopleInput) {
        totalPeopleInput.addEventListener('input', updateTripEstimate);
        totalPeopleInput.addEventListener('change', updateTripEstimate);
    }
    updateTripEstimate();
}
</script>

</body>
</html>
