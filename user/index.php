<?php
session_start();
error_reporting(0);
include('includes/config.php');

$weatherData = fetch_current_weather();
?>
<!DOCTYPE HTML>
<html lang="<?php echo $currentLang; ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#1A2B4A">
<link rel="icon" href="../photo/1.jpg" type="image/jpeg">
<link rel="alternate" hreflang="en" href="<?php echo strtok($_SERVER['REQUEST_URI'], '?') . '?lang=en'; ?>" />
<link rel="alternate" hreflang="es" href="<?php echo strtok($_SERVER['REQUEST_URI'], '?') . '?lang=es'; ?>" />
<title><?php echo SITE_NAME; ?> - <?php echo SITE_TAGLINE; ?></title>
<meta name="description" content="<?php echo SITE_DESCRIPTION; ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500;1,600;1,700;1,800&display=swap" rel="stylesheet">
<link href="css/style.css" rel="stylesheet" type="text/css">
</head>
<body>

<a class="skip-link" href="#main-content" style="position:absolute;left:-9999px;top:auto; width:1px; height:1px; overflow:hidden;">Skip to content</a>

<!-- Navigation -->
<nav class="main-nav">
    <div class="nav-container">
        <a href="index.php" class="nav-brand">
            <?php echo SITE_NAME; ?>.
        </a>
        
        <button class="mobile-menu-toggle" onclick="toggleMobileMenu()">
            <i class="fas fa-bars"></i>
        </button>
        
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

<!-- Hero Section - Premium Design -->
<section class="hero-section premium-hero" id="main-content">
    <div class="hero-background" style="background-image: url('../photo/mountain.jpg'); background-size: cover; background-position: center;"></div>
    <div class="hero-overlay"></div>
    
    <div class="hero-content premium-hero-content">
        <span class="hero-subtitle-top">LET US PLAN YOU A PERFECT</span>
        <h1 class="hero-title">
            Nepal Adventure<br>Trip
        </h1>
        <a href="packages.php" class="travel-details-link">
            <span>TRAVEL DETAILS</span>
            <i class="fas fa-chevron-down"></i>
        </a>
    </div>
</section>

<!-- Activities & Experiences Section -->
<section class="activities-section" id="activities">
    <div class="activities-container">
        <h2 class="activities-title">We Have Everything<br>You Need.</h2>
        
        <div class="activities-tabs">
            <button class="activity-tab active" data-filter="all">All Activities</button>
            <button class="activity-tab" data-filter="adventure">Adventure</button>
            <button class="activity-tab" data-filter="cultural">Cultural</button>
            <button class="activity-tab" data-filter="trekking">Trekking</button>
            <button class="activity-tab" data-filter="wildlife">Wildlife</button>
        </div>
    </div>
    
    <!-- Activities Grid -->
    <div class="activities-grid">
        <?php
        $sql = "SELECT DISTINCT PackageType, PackageImage FROM tbltourpackages ORDER BY PackageType LIMIT 6";
        $query = $dbh->prepare($sql);
        $query->execute();
        $activities = $query->fetchAll(PDO::FETCH_OBJ);
        
        $activityLabels = [
            'Adventure' => 'Mountain Adventures',
            'Cultural' => 'Cultural Heritage',
            'Wildlife' => 'Wildlife Safari',
            'Trekking' => 'Epic Treks',
            'Religious' => 'Sacred Journeys'
        ];
        
        if (!empty($activities)):
            foreach ($activities as $activity):
                $filename = trim($activity->PackageImage);
                $fsPath = __DIR__ . '/../photo/' . $filename;
                $urlPath = (!empty($filename) && file_exists($fsPath)) ? '../photo/' . $filename : '../photo/1.jpg';
        ?>
        <div class="activity-card" data-category="<?php echo strtolower($activity->PackageType); ?>" style="background-image: url('<?php echo $urlPath; ?>');">
            <div class="activity-card-overlay"></div>
            <div class="activity-card-content">
                <span class="activity-category"><?php echo htmlentities($activity->PackageType); ?></span>
                <h3><?php echo isset($activityLabels[$activity->PackageType]) ? $activityLabels[$activity->PackageType] : htmlentities($activity->PackageType); ?></h3>
                <a href="packages.php?type=<?php echo urlencode($activity->PackageType); ?>" class="activity-link">Explore <i class="fas fa-arrow-right"></i></a>
            </div>
        </div>
        <?php
            endforeach;
        endif;
        ?>
    </div>
</section>

<!-- Trending Right Now Section -->
<section class="trending-section">
    <div class="container">
        <div class="section-header">
            <span class="section-tag">🔥 TRENDING</span>
            <h2 class="section-title">Trending Right Now</h2>
            <p class="section-subtitle">Most booked tours this season</p>
        </div>
        <div class="trending-grid">
            <?php
            $sqlTrending = "SELECT tp.*, 
                                  COUNT(b.BookingId) as booking_count,
                                  ROUND(COUNT(b.BookingId)/30, 2) as daily_rate
                           FROM tbltourpackages tp 
                           LEFT JOIN tblbooking b ON tp.PackageId = b.PackageId 
                           WHERE b.BookingDate >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                           GROUP BY tp.PackageId 
                           ORDER BY booking_count DESC 
                           LIMIT 3";
            
            try {
                $qTrending = $dbh->prepare($sqlTrending);
                $qTrending->execute();
                $trendingPackages = $qTrending->fetchAll(PDO::FETCH_OBJ);
                
                if (!empty($trendingPackages)) {
                    foreach ($trendingPackages as $pkg):
                        $filename = trim($pkg->PackageImage);
                        $fsPath = __DIR__ . '/../photo/' . $filename;
                        $urlPath = (!empty($filename) && file_exists($fsPath)) ? '../photo/' . $filename : '../photo/1.jpg';
                        $bookingCount = isset($pkg->booking_count) ? intval($pkg->booking_count) : 0;
                ?>
                <div class="trending-card">
                    <div class="trending-badge">#<?php echo isset($pkg->daily_rate) ? round($pkg->daily_rate, 1) : 0; ?>/day</div>
                    <img src="<?php echo $urlPath; ?>" alt="<?php echo htmlentities($pkg->PackageName); ?>">
                    <div class="trending-content">
                        <span class="trending-tag"><?php echo htmlentities($pkg->PackageType); ?></span>
                        <h3><?php echo htmlentities($pkg->PackageName); ?></h3>
                        <p><i class="fas fa-map-marker-alt"></i> <?php echo htmlentities($pkg->PackageLocation); ?></p>
                        <div class="trending-footer">
                            <span class="trending-price"><?php echo format_currency_local($pkg->PackagePrice); ?></span>
                            <a href="package-details.php?id=<?php echo $pkg->PackageId; ?>" class="trending-btn">Explore</a>
                        </div>
                    </div>
                </div>
                <?php endforeach;
                }
            } catch (Exception $e) {
                // Silent fail for trending section
            }
            ?>
        </div>
    </div>
</section>

<?php if (!empty($weatherData)) { ?>
<div class="container" style="margin-top:24px;">
    <div style="background: var(--bg-primary); border:1px solid var(--border); border-radius:16px; padding:18px 20px; box-shadow:var(--shadow); display:flex; flex-wrap:wrap; gap:18px; align-items:center; justify-content:space-between;">
        <div style="display:flex; align-items:center; gap:14px;">
            <i class="fas fa-cloud-sun" style="font-size:32px; color:var(--primary);"></i>
            <div>
                <div style="font-weight:700; font-size:17px;"><?php echo htmlentities($weatherData['city']); ?></div>
                <div style="color:var(--text-secondary); font-size:14px;"><?php echo htmlentities($weatherData['condition']); ?></div>
            </div>
        </div>
        <div style="display:flex; gap:24px; flex-wrap:wrap;">
            <div style="text-align:center;">
                <div style="font-size:22px; font-weight:700; color:var(--primary);"><?php echo isset($weatherData['temperature']) ? round($weatherData['temperature']).'&deg;C' : '--'; ?></div>
                <div style="font-size:12px; color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.5px;">Temperature</div>
            </div>
            <div style="text-align:center;">
                <div style="font-size:22px; font-weight:700; color:var(--primary);"><?php echo isset($weatherData['wind']) ? round($weatherData['wind']).' km/h' : '--'; ?></div>
                <div style="font-size:12px; color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.5px;">Wind</div>
            </div>
            <div style="text-align:center;">
                <div style="font-size:14px; font-weight:600; color:var(--primary);"><?php echo !empty($weatherData['time']) ? htmlentities(substr(str_replace('T',' ',$weatherData['time']),0,16)) : '--'; ?></div>
                <div style="font-size:12px; color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.5px;">Updated</div>
            </div>
        </div>
    </div>
</div>
<?php } ?>

<?php
// ====== ADVANCED RECOMMENDATION ALGORITHM ======
$recommendedResults = [];
if (!empty($_SESSION['login'])) {
    try {
        $email = $_SESSION['login'];
        
        $sqlHistory = "SELECT tp.PackageType, tp.PackagePrice, b.BookingDate FROM tblbooking b 
                      JOIN tbltourpackages tp ON b.PackageId = tp.PackageId 
                      WHERE b.UserEmail = :email ORDER BY b.BookingDate DESC LIMIT 10";
        $qHistory = $dbh->prepare($sqlHistory);
        $qHistory->bindParam(':email', $email, PDO::PARAM_STR);
        $qHistory->execute();
        $userHistory = $qHistory->fetchAll(PDO::FETCH_OBJ);
        
        $preferredTypes = [];
        $avgPrice = 0;
        $totalBookings = 0;
        
        if (!empty($userHistory)) {
            foreach ($userHistory as $booking) {
                $preferredTypes[$booking->PackageType] = ($preferredTypes[$booking->PackageType] ?? 0) + 1;
                $avgPrice += $booking->PackagePrice;
                $totalBookings++;
            }
            if ($totalBookings > 0) {
                $avgPrice = $avgPrice / $totalBookings;
            }
            arsort($preferredTypes);
        }
        
        $sqlBooked = "SELECT GROUP_CONCAT(DISTINCT PackageId) as booked_ids FROM tblbooking WHERE UserEmail = :email";
        $qBooked = $dbh->prepare($sqlBooked);
        $qBooked->bindParam(':email', $email, PDO::PARAM_STR);
        $qBooked->execute();
        $bookedData = $qBooked->fetch(PDO::FETCH_OBJ);
        $bookedIds = !empty($bookedData->booked_ids) ? explode(',', $bookedData->booked_ids) : [];
        
        if (!empty($preferredTypes)) {
            $topType = array_key_first($preferredTypes);
            $priceMin = max(0, $avgPrice * 0.7);
            $priceMax = $avgPrice * 1.3;
            
            $sqlRec = "SELECT tp.*, 
                              COUNT(DISTINCT b.BookingId) as popularity_score
                       FROM tbltourpackages tp 
                       LEFT JOIN tblbooking b ON tp.PackageId = b.PackageId 
                       WHERE tp.PackageType IN ('" . implode("','", array_keys($preferredTypes)) . "')
                       " . (!empty($bookedIds) ? "AND tp.PackageId NOT IN (" . implode(',', $bookedIds) . ")" : "") . "
                       GROUP BY tp.PackageId 
                       ORDER BY popularity_score DESC, tp.PackagePrice ASC
                       LIMIT 4";
            
            $qRec = $dbh->prepare($sqlRec);
            $qRec->execute();
            $recommendedResults = $qRec->fetchAll(PDO::FETCH_OBJ);
        }
        
        if (empty($recommendedResults)) {
            $sqlTrending2 = "SELECT tp.*, COUNT(DISTINCT b.BookingId) as booking_count 
                           FROM tbltourpackages tp 
                           LEFT JOIN tblbooking b ON tp.PackageId = b.PackageId 
                           " . (!empty($bookedIds) ? "WHERE tp.PackageId NOT IN (" . implode(',', $bookedIds) . ")" : "") . "
                           GROUP BY tp.PackageId 
                           ORDER BY booking_count DESC, tp.PackageId DESC 
                           LIMIT 4";
            
            $qTrending2 = $dbh->prepare($sqlTrending2);
            $qTrending2->execute();
            $recommendedResults = $qTrending2->fetchAll(PDO::FETCH_OBJ);
        }
    } catch (Exception $e) {
        $recommendedResults = [];
    }
}
?>

<!-- Recommended Packages (logged-in users) -->
<?php if (!empty($recommendedResults)) { ?>
<div class="container" style="margin-top:24px;">
    <div class="section-header">
        <span class="section-tag">Recommended</span>
        <h2 class="section-title">Packages For You</h2>
        <p class="section-subtitle">Based on your travel history</p>
    </div>
    <div class="package-grid">
    <?php foreach ($recommendedResults as $result):
        $filename = trim($result->PackageImage);
        $fsPath   = __DIR__ . '/../photo/' . $filename;
        $urlPath  = (!empty($filename) && file_exists($fsPath)) ? '../photo/' . $filename : '../photo/1.jpg';
    ?>
    <div class="package-card">
        <div class="package-image-container">
            <img src="<?php echo $urlPath; ?>" alt="<?php echo htmlentities($result->PackageName); ?>" class="package-image" loading="lazy" onerror="this.onerror=null;this.src='../photo/1.jpg';">
            <div class="package-badge"><?php echo htmlentities($result->PackageType); ?></div>
        </div>
        <div class="package-content">
            <div class="package-type"><?php echo htmlentities($result->PackageType); ?></div>
            <h3 class="package-title"><?php echo htmlentities($result->PackageName); ?></h3>
            <div class="package-location"><i class="fas fa-map-marker-alt"></i> <?php echo htmlentities($result->PackageLocation); ?>&nbsp;&middot;&nbsp;<i class="fas fa-clock"></i>&nbsp;<?php echo max(1, intval($result->DurationDays)); ?> days</div>
            <p class="package-description"><?php echo htmlentities(substr($result->PackageFetures, 0, 100)); ?>...</p>
            <div class="package-footer">
                <div class="package-price">
                    <span class="price-amount"><?php echo format_currency_local($result->PackagePrice); ?></span>
                    <span class="price-label">/ person</span>
                </div>
                <div class="card-actions">
                    <a href="package-details.php?id=<?php echo $result->PackageId; ?>" class="package-cta">View Details <i class="fas fa-arrow-right"></i></a>
                    <form method="post" action="cart.php" style="flex:1;display:flex;">
                        <?php echo csrf_input(); ?>
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="pkgid" value="<?php echo $result->PackageId; ?>">
                        <button type="submit" class="package-addcart">Book Now</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    </div>
</div>
<?php } ?>

<!-- Featured Packages -->
<div class="container">
    <div class="section-header">
        <span class="section-tag"><?php echo __("section.featured"); ?></span>
        <h2 class="section-title"><?php echo __("section.popular"); ?></h2>
        <p class="section-subtitle"><?php echo __("section.subtitle"); ?></p>
        <p class="section-subtitle" style="margin-top:6px;"><i class="fas fa-coins"></i> Prices shown in Nepali Rupees (NPR)</p>
    </div>
    <div class="package-grid">
    <?php
    $sql   = "SELECT * FROM tbltourpackages ORDER BY PackageId DESC LIMIT 3";
    $query = $dbh->prepare($sql);
    $query->execute();
    $results = $query->fetchAll(PDO::FETCH_OBJ);
    if ($query->rowCount() > 0):
        foreach ($results as $result):
            $filename = trim($result->PackageImage);
            $fsPath   = __DIR__ . '/../photo/' . $filename;
            $urlPath  = (!empty($filename) && file_exists($fsPath)) ? '../photo/' . $filename : '../photo/1.jpg';
    ?>
    <div class="package-card">
        <div class="package-image-container">
            <img src="<?php echo $urlPath; ?>" alt="<?php echo htmlentities($result->PackageName); ?>" class="package-image" loading="lazy" onerror="this.onerror=null;this.src='../photo/1.jpg';">
            <div class="package-badge"><?php echo htmlentities($result->PackageType); ?></div>
        </div>
        <div class="package-content">
            <div class="package-type"><?php echo htmlentities($result->PackageType); ?></div>
            <h3 class="package-title"><?php echo htmlentities($result->PackageName); ?></h3>
            <div class="package-location"><i class="fas fa-map-marker-alt"></i> <?php echo htmlentities($result->PackageLocation); ?>&nbsp;&middot;&nbsp;<i class="fas fa-clock"></i>&nbsp;<?php echo max(1, intval($result->DurationDays)); ?> days</div>
            <p class="package-description"><?php echo htmlentities(substr($result->PackageFetures, 0, 100)); ?>...</p>
            <div class="package-footer">
                <div class="package-price">
                    <span class="price-amount"><?php echo format_currency_local($result->PackagePrice); ?></span>
                    <span class="price-label">/ person</span>
                </div>
                <div class="card-actions">
                    <a href="package-details.php?id=<?php echo $result->PackageId; ?>" class="package-cta">View Details <i class="fas fa-arrow-right"></i></a>
                    <form method="post" action="cart.php" style="flex:1;display:flex;">
                        <?php echo csrf_input(); ?>
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="pkgid" value="<?php echo $result->PackageId; ?>">
                        <button type="submit" class="package-addcart">Book Now</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php
        endforeach;
    else:
    ?>
        <p><?php echo __("no_packages_found"); ?></p>
    <?php endif; ?>
    </div>
    <div class="text-center mt-5">
        <a href="packages.php" class="btn btn-primary btn-lg"><i class="fas fa-th-large"></i> View All Packages</a>
    </div>
</div>

<!-- Footer -->
<footer class="site-footer">
    <div class="footer-content">
        <div class="footer-grid">
            <div class="footer-section">
                <h3><i class="fas fa-globe-americas"></i> <?php echo SITE_NAME; ?></h3>
                <p><?php echo SITE_DESCRIPTION; ?></p>
                <div class="social-links">
                    <a href="#" class="social-link" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" class="social-link" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                    <a href="#" class="social-link" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                    <a href="#" class="social-link" aria-label="YouTube"><i class="fab fa-youtube"></i></a>
                </div>
            </div>
            <div class="footer-section">
                <h4>Quick Links</h4>
                <ul class="footer-links">
                    <li><a href="index.php">Home</a></li>
                    <li><a href="packages.php">Packages</a></li>
                    <li><a href="about.php">About Us</a></li>
                    <li><a href="contact.php">Contact</a></li>
                    <li><a href="blog.php">Travel Guide</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h4>Support</h4>
                <ul class="footer-links">
                    <li><a href="help-center.php">Help Center</a></li>
                    <li><a href="privacy-policy.php">Privacy Policy</a></li>
                    <li><a href="terms.php">Terms of Service</a></li>
                    <li><a href="my-bookings.php">My Bookings</a></li>
                    <li><a href="wishlist.php">Wishlist</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h4>Contact</h4>
                <ul class="footer-links">
                    <li><i class="fas fa-envelope"></i> info@nepaltours.com</li>
                    <li><i class="fas fa-phone"></i> +977-1-4234567</li>
                    <li><i class="fas fa-map-marker-alt"></i> Hetauda, Makwanpur</li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All rights reserved.</p>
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

function toggleMobileMenu() {
    document.getElementById('navLinks').classList.toggle('active');
}

document.addEventListener('click', function(event) {
    const navLinks = document.getElementById('navLinks');
    const toggleBtn = document.querySelector('.mobile-menu-toggle');
    if (navLinks && toggleBtn && !navLinks.contains(event.target) && !toggleBtn.contains(event.target)) {
        navLinks.classList.remove('active');
    }
});

// Parallax effect on hero background
window.addEventListener('scroll', function() {
    const heroBackground = document.querySelector('.hero-background');
    if (heroBackground) {
        const scrollPosition = window.scrollY;
        heroBackground.style.transform = 'translateY(' + scrollPosition * 0.5 + 'px)';
    }
});

// Fade-in animations for package cards on scroll
const observerOptions = {
    threshold: 0.1,
    rootMargin: '0px 0px -50px 0px'
};

const observer = new IntersectionObserver(function(entries) {
    entries.forEach(function(entry) {
        if (entry.isIntersecting) {
            entry.target.style.opacity = '1';
            entry.target.style.transform = 'translateY(0)';
            observer.unobserve(entry.target);
        }
    });
}, observerOptions);

document.querySelectorAll('.package-card, .activity-card, .section-header, .trending-card').forEach(function(element) {
    element.style.opacity = '0';
    element.style.transform = 'translateY(30px)';
    element.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
    observer.observe(element);
});

// Smooth scroll for anchor links
document.querySelectorAll('a[href^="#"]').forEach(function(anchor) {
    anchor.addEventListener('click', function(e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    });
});

// Hero content fade in on load
window.addEventListener('load', function() {
    document.querySelectorAll('.hero-title, .hero-subtitle, .booking-form-container').forEach(function(el, index) {
        el.style.opacity = '1';
        el.style.animation = 'fadeInDown 1s ease-out ' + (index * 0.2) + 's both';
    });
});

// Activity Tab Filtering
document.querySelectorAll('.activity-tab').forEach(function(tab) {
    tab.addEventListener('click', function() {
        document.querySelectorAll('.activity-tab').forEach(function(t) {
            t.classList.remove('active');
        });
        this.classList.add('active');
        
        var filter = this.getAttribute('data-filter');
        var cards = document.querySelectorAll('.activity-card');
        
        cards.forEach(function(card) {
            if (filter === 'all' || card.getAttribute('data-category') === filter) {
                card.style.display = 'block';
                card.style.animation = 'fadeIn 0.5s ease-out';
            } else {
                card.style.display = 'none';
            }
        });
    });
});
</script>

</body>
</html>
