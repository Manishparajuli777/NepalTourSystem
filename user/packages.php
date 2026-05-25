<?php
session_start();
include('includes/config.php');

// Get search and filter parameters
$search = isset($_GET['search']) ? $_GET['search'] : '';
$type = isset($_GET['type']) ? $_GET['type'] : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : '';
$location = isset($_GET['location']) ? trim($_GET['location']) : '';
$minPrice = isset($_GET['min_price']) ? floatval($_GET['min_price']) : 0;
$maxPrice = isset($_GET['max_price']) ? floatval($_GET['max_price']) : 0;
$duration = isset($_GET['duration']) ? intval($_GET['duration']) : 0;

// Whitelist allowed sort values to prevent SQL injection
$allowedSorts = ['relevance','price_asc','price_desc','newest','name_asc','name_desc','most_popular'];
if (!in_array($sort, $allowedSorts)) { $sort = ''; }

// Build SQL query with optional relevance scoring when search is present
$select = "SELECT *, (SELECT COUNT(1) FROM tblbooking b WHERE b.PackageId = tbltourpackages.PackageId) AS bookings_count";
if (!empty($search)) {
    // compute a simple weighted relevance score (no schema change) and include bookings_count
    $select = "SELECT *, ((PackageName LIKE :search)*5 + (PackageFetures LIKE :search)*3 + (PackageDetails LIKE :search)*2 + (PackageLocation LIKE :search)*2) AS relevance_score, (SELECT COUNT(1) FROM tblbooking b WHERE b.PackageId = tbltourpackages.PackageId) AS bookings_count";
}

$sql = $select . " FROM tbltourpackages WHERE 1=1";
$params = array();

if(!empty($search)) {
    $sql .= " AND (PackageName LIKE :search OR PackageLocation LIKE :search OR PackageFetures LIKE :search OR PackageDetails LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}

if(!empty($type)) {
    $sql .= " AND PackageType LIKE :type";
    $params[':type'] = '%' . $type . '%';
}

if (!empty($location)) {
    $sql .= " AND PackageLocation LIKE :location";
    $params[':location'] = '%' . $location . '%';
}

if ($minPrice > 0) {
    $sql .= " AND PackagePrice >= :min_price";
    $params[':min_price'] = $minPrice;
}

if ($maxPrice > 0) {
    $sql .= " AND PackagePrice <= :max_price";
    $params[':max_price'] = $maxPrice;
}

if ($duration > 0) {
    $sql .= " AND DurationDays = :duration";
    $params[':duration'] = $duration;
}

// ORDER BY based on whitelisted sort param
if ($sort === 'relevance' && !empty($search)) {
    $sql .= " ORDER BY relevance_score DESC, PackageId DESC";
} elseif ($sort === 'name_asc') {
    $sql .= " ORDER BY PackageName ASC";
} elseif ($sort === 'name_desc') {
    $sql .= " ORDER BY PackageName DESC";
} elseif ($sort === 'price_asc') {
    $sql .= " ORDER BY PackagePrice ASC";
} elseif ($sort === 'price_desc') {
    $sql .= " ORDER BY PackagePrice DESC";
} elseif ($sort === 'most_popular') {
    // uses bookings_count subquery included in select
    $sql .= " ORDER BY bookings_count DESC, PackageId DESC";
} else {
    // default / newest
    $sql .= " ORDER BY PackageId DESC";
}

$query = $dbh->prepare($sql);
foreach($params as $key => $value) {
    $query->bindValue($key, $value);
}
$query->execute();
$results = $query->fetchAll(PDO::FETCH_OBJ);
$count = $query->rowCount();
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
<title>Explore Packages - <?php echo SITE_NAME; ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link href="css/style.css" rel="stylesheet" type="text/css">
</head>
<body>

<a class="skip-link" href="#main-content" style="position:absolute;left:-9999px;top:auto; width:1px; height:1px; overflow:hidden;">Skip to content</a>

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

<!-- Search Section -->
<section class="explore-hero">
    <div class="explore-hero-content">
        <p class="explore-subtitle">Find your perfect adventure from our curated collection of experiences</p>
        
        <div class="search-container">
            <form action="packages.php" method="GET" class="search-wrapper">
                <?php if(!empty($type)) { ?><input type="hidden" name="type" value="<?php echo htmlentities($type); ?>"><?php } ?>
                
                <input type="text" 
                       name="search" 
                       class="search-input" 
                       aria-label="Search packages"
                       placeholder="<?php echo __("search.placeholder"); ?>"
                       value="<?php echo htmlentities($search); ?>">
                <button type="submit" class="search-btn">
                    <i class="fas fa-search"></i>
                    <?php echo __("nav.explore"); ?>
                </button>
            </form>
            
            <div class="search-filters">
                <a href="packages.php" class="filter-chip <?php echo empty($type) ? 'active' : ''; ?>">
                    <i class="fas fa-th"></i> <?php echo __("filter.all"); ?>
                </a>
                <a href="packages.php?type=Adventure" class="filter-chip <?php echo $type == 'Adventure' ? 'active' : ''; ?>">
                    <i class="fas fa-mountain"></i> <?php echo __("type.Adventure"); ?>
                </a>
                <a href="packages.php?type=Cultural" class="filter-chip <?php echo $type == 'Cultural' ? 'active' : ''; ?>">
                    <i class="fas fa-landmark"></i> <?php echo __("type.Cultural"); ?>
                </a>
                <a href="packages.php?type=Wildlife" class="filter-chip <?php echo $type == 'Wildlife' ? 'active' : ''; ?>">
                    <i class="fas fa-paw"></i> <?php echo __("type.Wildlife"); ?>
                </a>
                <a href="packages.php?type=Trekking" class="filter-chip <?php echo $type == 'Trekking' ? 'active' : ''; ?>">
                    <i class="fas fa-hiking"></i> <?php echo __("type.Trekking"); ?>
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Packages Section -->
<div class="container">
    <div class="section-header">
        <?php if(!empty($search) || !empty($type)) { ?>
            <span class="section-tag">Search Results</span>
            <h2 class="section-title">
                <?php 
                if(!empty($search)) {
                    echo 'Results for "' . htmlentities($search) . '"';
                } else {
                    echo htmlentities($type) . ' Packages';
                }
                ?>
            </h2>
            <p class="section-subtitle">Found <?php echo $count; ?> package<?php echo $count != 1 ? 's' : ''; ?> matching your search</p>
            <p class="section-subtitle" style="margin-top:6px;"><i class="fas fa-coins"></i> Prices shown in Nepali Rupees (NPR)</p>
        <?php } else { ?>
            <span class="section-tag"><?php echo __("section.featured"); ?></span>
            <h2 class="section-title"><?php echo __("section.popular"); ?></h2>
            <p class="section-subtitle"><?php echo __("section.subtitle"); ?></p>
            <p class="section-subtitle" style="margin-top:6px;"><i class="fas fa-coins"></i> Prices shown in Nepali Rupees (NPR)</p>
        <?php } ?>
    </div>
    
    <div class="package-grid">
    <?php
    if($count > 0)
    {
        foreach($results as $result)
        {
            $filename = trim($result->PackageImage);
            $fsPath = __DIR__ . '/../photo/' . $filename;
            $urlPath = '../photo/' . $filename;
            if (empty($filename) || !file_exists($fsPath)) {
                $urlPath = '../photo/1.jpg';
            }
    ?>
        <div class="package-card">
            <div class="package-image-container">
                <img src="<?php echo $urlPath; ?>" alt="<?php echo htmlentities($result->PackageName); ?>" class="package-image" loading="lazy" onerror="this.onerror=null;this.src='../photo/1.jpg';">
                <div class="package-badge"><?php echo htmlentities($result->PackageType); ?></div>
            </div>
            <div class="package-content">
                <div class="package-type"><?php echo htmlentities($result->PackageType); ?></div>
                <h3 class="package-title"><?php echo htmlentities($result->PackageName); ?></h3>
                <div class="package-location">
                    <i class="fas fa-map-marker-alt"></i>
                    <?php echo htmlentities($result->PackageLocation); ?>
                    &nbsp;&middot;&nbsp;<i class="fas fa-clock"></i>&nbsp;<?php echo max(1, intval($result->DurationDays)); ?> days
                </div>
                <p class="package-description">
                    <?php echo htmlentities(substr($result->PackageFetures, 0, 100)); ?>...
                </p>
                <div class="package-footer">
                    <div class="package-price">
                        <span class="price-amount"><?php echo format_currency_local($result->PackagePrice); ?></span>
                        <span class="price-label">/ person</span>
                    </div>
                    <div class="card-actions">
                        <a href="package-details.php?id=<?php echo $result->PackageId; ?>" class="package-cta" aria-label="View <?php echo htmlentities($result->PackageName); ?> details">
                            View Details <i class="fas fa-arrow-right"></i>
                        </a>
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
        }
    } else {
    ?>
        <div class="package-empty-state">
            <i class="fas fa-search package-empty-icon"></i>
            <h3 class="package-empty-title">No packages found</h3>
            <p class="package-empty-text">
                <?php 
                if(!empty($search)) {
                    echo __("search_try");
                } else {
                    echo __("no_packages_found");
                }
                ?>
            </p>
            <a href="packages.php" class="btn btn-primary">
                <i class="fas fa-th-large"></i> View All Packages
            </a>
        </div>
    <?php
    }
    ?>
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
                    <li><a href="blog.php">Travel Guide</a></li>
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

// Animate package cards on scroll
const observerOptions = {
    threshold: 0.1,
    rootMargin: '0px 0px -50px 0px'
};

const observer = new IntersectionObserver(function(entries) {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.style.opacity = '1';
            entry.target.style.transform = 'translateY(0)';
        }
    });
}, observerOptions);

document.querySelectorAll('.package-card').forEach(card => {
    observer.observe(card);
});

// Loading animation
window.addEventListener('load', function() {
    document.body.style.opacity = '0';
    setTimeout(function() {
        document.body.style.transition = 'opacity 0.5s ease';
        document.body.style.opacity = '1';
    }, 100);
});
</script>

</body>
</html>
