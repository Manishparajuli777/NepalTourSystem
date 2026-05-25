<?php
// Nepal Tourism Management System - Database Configuration

// Keep PHP errors logged, but do not expose them in browser output.
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'nepal_tourism_db');

try {
    $dbh = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        array(
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ,
            PDO::ATTR_EMULATE_PREPARES => false
        )
    );
} catch (PDOException $e) {
    exit("Error: " . $e->getMessage());
}

function ensure_capacity_schema(PDO $dbh): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    try {
        $hasMaxPeople = false;
        $colQ = $dbh->query("SHOW COLUMNS FROM tbltourpackages LIKE 'MaxPeople'");
        if ($colQ && $colQ->fetch()) {
            $hasMaxPeople = true;
        }
        if (!$hasMaxPeople) {
            $dbh->exec("ALTER TABLE tbltourpackages ADD COLUMN MaxPeople INT UNSIGNED NOT NULL DEFAULT 20 AFTER PackagePrice");
        }

        $hasTotalPeople = false;
        $colB = $dbh->query("SHOW COLUMNS FROM tblbooking LIKE 'TotalPeople'");
        if ($colB && $colB->fetch()) {
            $hasTotalPeople = true;
        }
        if (!$hasTotalPeople) {
            $dbh->exec("ALTER TABLE tblbooking ADD COLUMN TotalPeople INT UNSIGNED NOT NULL DEFAULT 1 AFTER ToDate");
        }

        $hasDurationDays = false;
        $colD = $dbh->query("SHOW COLUMNS FROM tbltourpackages LIKE 'DurationDays'");
        if ($colD && $colD->fetch()) {
            $hasDurationDays = true;
        }
        if (!$hasDurationDays) {
            $dbh->exec("ALTER TABLE tbltourpackages ADD COLUMN DurationDays INT UNSIGNED NOT NULL DEFAULT 1 AFTER PackagePrice");
        }

        $hasVideoUrl = false;
        $colV = $dbh->query("SHOW COLUMNS FROM tbltourpackages LIKE 'VideoUrl'");
        if ($colV && $colV->fetch()) {
            $hasVideoUrl = true;
        }
        if (!$hasVideoUrl) {
            $dbh->exec("ALTER TABLE tbltourpackages ADD COLUMN VideoUrl VARCHAR(255) NULL AFTER PackageImage");
        }

        $hasPaymentStatus = false;
        $colP = $dbh->query("SHOW COLUMNS FROM tblbooking LIKE 'PaymentStatus'");
        if ($colP && $colP->fetch()) {
            $hasPaymentStatus = true;
        }
        if (!$hasPaymentStatus) {
            $dbh->exec("ALTER TABLE tblbooking ADD COLUMN PaymentStatus VARCHAR(20) NOT NULL DEFAULT 'unpaid' AFTER Mode");
        }

        $hasRefundStatus = false;
        $colR = $dbh->query("SHOW COLUMNS FROM tblbooking LIKE 'RefundStatus'");
        if ($colR && $colR->fetch()) {
            $hasRefundStatus = true;
        }
        if (!$hasRefundStatus) {
            $dbh->exec("ALTER TABLE tblbooking ADD COLUMN RefundStatus VARCHAR(20) NOT NULL DEFAULT 'none' AFTER PaymentStatus");
        }

        $hasRefundReason = false;
        $colRR = $dbh->query("SHOW COLUMNS FROM tblbooking LIKE 'RefundReason'");
        if ($colRR && $colRR->fetch()) {
            $hasRefundReason = true;
        }
        if (!$hasRefundReason) {
            $dbh->exec("ALTER TABLE tblbooking ADD COLUMN RefundReason VARCHAR(255) NULL AFTER RefundStatus");
        }

        $dbh->exec("CREATE TABLE IF NOT EXISTS tblwishlist (
            id INT NOT NULL AUTO_INCREMENT,
            UserEmail VARCHAR(100) NOT NULL,
            PackageId INT NOT NULL,
            CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_wishlist_user_package (UserEmail, PackageId),
            INDEX idx_wishlist_user (UserEmail),
            INDEX idx_wishlist_package (PackageId)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $dbh->exec("CREATE TABLE IF NOT EXISTS tblreviews (
            id INT NOT NULL AUTO_INCREMENT,
            PackageId INT NOT NULL,
            UserEmail VARCHAR(100) NOT NULL,
            Rating TINYINT UNSIGNED NOT NULL,
            ReviewText TEXT,
            CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_review_user_package (UserEmail, PackageId),
            INDEX idx_review_package (PackageId)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $dbh->exec("CREATE TABLE IF NOT EXISTS tblblog (
            id INT NOT NULL AUTO_INCREMENT,
            Title VARCHAR(180) NOT NULL,
            Slug VARCHAR(180) NOT NULL,
            Excerpt TEXT,
            Content LONGTEXT,
            CoverImage VARCHAR(255) NULL,
            Status TINYINT UNSIGNED NOT NULL DEFAULT 1,
            CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_blog_slug (Slug)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $dbh->exec("INSERT IGNORE INTO tblblog (Title, Slug, Excerpt, Content, CoverImage, Status) VALUES
            ('Ultimate Everest Base Camp Preparation Guide', 'everest-base-camp-preparation-guide', 'Training tips, altitude planning, and packing essentials before your EBC trek.', 'Prepare for Everest Base Camp with gradual fitness training, proper acclimatization, and a reliable layered clothing plan. Start endurance work 8-12 weeks before travel and include day hikes with elevation gain.', NULL, 1),
            ('Top 7 Adventure Activities in Nepal', 'top-7-adventure-activities-nepal', 'From trekking to paragliding, discover adrenaline-filled activities in Nepal.', 'Nepal offers world-class trekking, white-water rafting, paragliding in Pokhara, jungle safaris, mountain biking, zip-lining, and bungee jumping. Choose activities by season and your experience level.', NULL, 1),
            ('Best Time to Visit Nepal by Region', 'best-time-to-visit-nepal-by-region', 'A seasonal breakdown for Himalayas, valleys, and jungle routes.', 'Autumn (Sep-Nov) is excellent for clear mountain views. Spring (Mar-May) is ideal for rhododendron blooms and moderate weather. Winter suits lower-altitude cultural tours, while monsoon is best for lush landscapes in rain-shadow regions.', NULL, 1)");
    } catch (Exception $e) {
        // Keep app running even if schema auto-upgrade fails.
    }
}

ensure_capacity_schema($dbh);

// System Constants
define('SITE_NAME', 'Yatra');
define('SITE_TAGLINE', 'Discover Your Next Adventure');
define('SITE_DESCRIPTION', 'Explore breathtaking destinations and create unforgettable memories');
define('CURRENCY', 'USD');
define('CURRENCY_SYMBOL', '$');
// Secondary currency (display only) and conversion rate (USD -> NPR)
define('SECONDARY_CURRENCY', 'NPR');
define('SECONDARY_CURRENCY_SYMBOL', 'रू');
define('USD_TO_NPR_RATE', 132.50);

// Load internationalization and CSRF helpers
require_once __DIR__ . '/lang.php';
require_once __DIR__ . '/csrf.php';
?>
