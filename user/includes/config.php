<?php
// Nepal Tourism Management System - Database Configuration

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
// Secondary currency constants for user pages (mirror of project includes)
define('SECONDARY_CURRENCY', 'NPR');
define('SECONDARY_CURRENCY_SYMBOL', 'रू');
define('USD_TO_NPR_RATE', 132.50);

// Weather API (Open-Meteo)
define('WEATHER_CITY_NAME', 'Kathmandu');
define('WEATHER_LATITUDE', 27.7172);
define('WEATHER_LONGITUDE', 85.3240);

// Google OAuth Login
define('GOOGLE_CLIENT_ID', 'YOUR_GOOGLE_CLIENT_ID');
define('GOOGLE_CLIENT_SECRET', 'YOUR_GOOGLE_CLIENT_SECRET');
define('GOOGLE_REDIRECT_URI', 'http://localhost/project/nepal-tour-system/user/google-callback.php');
define('GOOGLE_OAUTH_SCOPE', 'openid email profile');

// Stripe payment gateway (test mode keys)
define('STRIPE_PUBLISHABLE_KEY', 'YOUR_STRIPE_PUBLISHABLE_KEY');
define('STRIPE_SECRET_KEY', 'YOUR_STRIPE_SECRET_KEY');
define('STRIPE_CURRENCY', 'usd');

// eSewa payment gateway (Nepal)
// Test credentials: eSewa ID 9806800001, password Nepal@123, token 123456
define('ESEWA_MERCHANT_CODE', 'EPAYTEST');          // Replace with live merchant code for production
define('ESEWA_SECRET_KEY',    '8gBm/:&EnhH.1/q');  // Replace with live secret key for production
define('ESEWA_TEST_MODE',     true);                // Set to false for production

// Base URL for eSewa callbacks — update if your server path differs
define('SITE_URL', 'http://localhost/project/nepal-tour-system/user');

// Keep PHP errors logged, but do not expose them in browser output.
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

// Load shared helpers (i18n + CSRF) from project includes
require_once realpath(__DIR__ . '/../../includes/lang.php');
require_once realpath(__DIR__ . '/../../includes/csrf.php');

function http_json_request(string $url, string $method = 'GET', array $data = [], array $headers = []): ?array
{
    $defaultHeaders = ['Accept: application/json'];
    $requestBody = null;

    if (strtoupper($method) !== 'GET') {
        $defaultHeaders[] = 'Content-Type: application/x-www-form-urlencoded';
        $requestBody = http_build_query($data);
    } elseif (!empty($data)) {
        $query = http_build_query($data);
        $url .= (strpos($url, '?') === false ? '?' : '&') . $query;
    }

    $finalHeaders = array_merge($defaultHeaders, $headers);

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, strtoupper($method));
        curl_setopt($ch, CURLOPT_HTTPHEADER, $finalHeaders);
        curl_setopt($ch, CURLOPT_TIMEOUT, 12);
        if ($requestBody !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $requestBody);
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false || $httpCode >= 400) {
            return null;
        }

        $decoded = json_decode($response, true);
        return is_array($decoded) ? $decoded : null;
    }

    $context = stream_context_create([
        'http' => [
            'method' => strtoupper($method),
            'header' => implode("\r\n", $finalHeaders),
            'content' => $requestBody,
            'timeout' => 12,
            'ignore_errors' => true,
        ],
    ]);

    $response = @file_get_contents($url, false, $context);
    if ($response === false) {
        return null;
    }

    $decoded = json_decode($response, true);
    return is_array($decoded) ? $decoded : null;
}

function weather_code_label($code): string
{
    $map = [
        0 => 'Clear sky',
        1 => 'Mainly clear',
        2 => 'Partly cloudy',
        3 => 'Overcast',
        45 => 'Fog',
        48 => 'Depositing rime fog',
        51 => 'Light drizzle',
        53 => 'Moderate drizzle',
        55 => 'Dense drizzle',
        61 => 'Slight rain',
        63 => 'Moderate rain',
        65 => 'Heavy rain',
        71 => 'Slight snow',
        73 => 'Moderate snow',
        75 => 'Heavy snow',
        80 => 'Rain showers',
        81 => 'Rain showers',
        82 => 'Violent rain showers',
        95 => 'Thunderstorm',
    ];

    return isset($map[$code]) ? $map[$code] : 'Weather update';
}

function fetch_current_weather(): ?array
{
    $response = http_json_request('https://api.open-meteo.com/v1/forecast', 'GET', [
        'latitude' => WEATHER_LATITUDE,
        'longitude' => WEATHER_LONGITUDE,
        'current' => 'temperature_2m,weather_code,wind_speed_10m',
        'timezone' => 'auto',
    ]);

    if (empty($response['current'])) {
        return null;
    }

    $current = $response['current'];
    $weatherCode = isset($current['weather_code']) ? (int)$current['weather_code'] : -1;

    return [
        'city' => WEATHER_CITY_NAME,
        'temperature' => isset($current['temperature_2m']) ? (float)$current['temperature_2m'] : null,
        'condition' => weather_code_label($weatherCode),
        'wind' => isset($current['wind_speed_10m']) ? (float)$current['wind_speed_10m'] : null,
        'time' => isset($current['time']) ? $current['time'] : '',
    ];
}

function google_login_enabled(): bool
{
    return GOOGLE_CLIENT_ID !== 'YOUR_GOOGLE_CLIENT_ID'
        && GOOGLE_CLIENT_SECRET !== 'YOUR_GOOGLE_CLIENT_SECRET'
        && strpos(GOOGLE_REDIRECT_URI, 'google-callback.php') !== false;
}

function stripe_enabled(): bool
{
    return STRIPE_PUBLISHABLE_KEY !== 'YOUR_STRIPE_PUBLISHABLE_KEY'
        && STRIPE_SECRET_KEY !== 'YOUR_STRIPE_SECRET_KEY';
}

function esewa_enabled(): bool
{
    return ESEWA_MERCHANT_CODE !== '' && ESEWA_SECRET_KEY !== '';
}

function esewa_payment_url(): string
{
    return ESEWA_TEST_MODE
        ? 'https://rc-epay.esewa.com.np/api/epay/main/v2/form'
        : 'https://epay.esewa.com.np/api/epay/main/v2/form';
}

function esewa_verify_url(): string
{
    return ESEWA_TEST_MODE
        ? 'https://rc-epay.esewa.com.np/api/epay/transaction/statuscheck/v1/'
        : 'https://epay.esewa.com.np/api/epay/transaction/statuscheck/v1/';
}

/**
 * Generate HMAC-SHA256 base64 signature for eSewa v2.
 * Message format: "total_amount=X,transaction_uuid=Y,product_code=Z"
 */
function esewa_sign(string $total_amount, string $transaction_uuid, string $product_code): string
{
    $message = "total_amount={$total_amount},transaction_uuid={$transaction_uuid},product_code={$product_code}";
    return base64_encode(hash_hmac('sha256', $message, ESEWA_SECRET_KEY, true));
}

/**
 * Verify eSewa signature from success callback data.
 */
function esewa_verify_signature(array $data): bool
{
    if (empty($data['signed_field_names']) || empty($data['signature'])) {
        return false;
    }
    $fields = explode(',', $data['signed_field_names']);
    $parts = [];
    foreach ($fields as $field) {
        $field = trim($field);
        if (!isset($data[$field])) {
            return false;
        }
        $parts[] = $field . '=' . $data[$field];
    }
    $message  = implode(',', $parts);
    $expected = base64_encode(hash_hmac('sha256', $message, ESEWA_SECRET_KEY, true));
    return hash_equals($expected, $data['signature']);
}
?>
