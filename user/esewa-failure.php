<?php
/**
 * eSewa Payment Gateway — Failure / Cancel Callback
 *
 * eSewa redirects here when the user cancels or the payment fails.
 */
session_start();
include('includes/config.php');

// Retrieve the booking ID from the pending session (if available)
$bid = 0;
if (!empty($_SESSION['esewa_pending']['bid'])) {
    $bid = intval($_SESSION['esewa_pending']['bid']);
}

// Clear pending transaction
unset($_SESSION['esewa_pending']);

// Retrieve any error detail eSewa may pass
$rawData = isset($_GET['data']) ? trim($_GET['data']) : '';
$status  = 'Payment was cancelled or failed.';

if ($rawData !== '') {
    $decoded = base64_decode($rawData, true);
    if ($decoded !== false) {
        $payload = json_decode($decoded, true);
        if (is_array($payload) && !empty($payload['status'])) {
            $status = 'eSewa status: ' . htmlspecialchars($payload['status']);
        }
    }
}

$retryLink = ($bid > 0) ? 'pay-booking.php?bid=' . $bid : 'my-bookings.php';
?>
<!doctype html>
<html lang="<?php echo $currentLang; ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Payment Failed - <?php echo SITE_NAME; ?></title>
<link href="css/style.css" rel="stylesheet" type="text/css">
<style>
.fail-card {
    max-width: 480px;
    margin: 60px auto;
    background: #fff;
    border: 1px solid #fca5a5;
    border-radius: 14px;
    padding: 36px 30px;
    text-align: center;
    box-shadow: 0 4px 20px rgba(0,0,0,.07);
}
.fail-icon {
    font-size: 56px;
    line-height: 1;
    margin-bottom: 16px;
}
.fail-title {
    font-size: 22px;
    font-weight: 700;
    color: #dc2626;
    margin-bottom: 10px;
}
.fail-msg {
    color: #666;
    margin-bottom: 24px;
    font-size: 15px;
}
.btn-retry {
    background: #60BB46;
    color: #fff;
    border: none;
    border-radius: 8px;
    padding: 11px 26px;
    font-size: 15px;
    font-weight: 700;
    text-decoration: none;
    display: inline-block;
    margin-right: 8px;
}
.btn-retry:hover { background: #3a9e3a; color:#fff; }
.btn-back {
    color: #888;
    font-size: 14px;
    text-decoration: none;
    display: inline-block;
    margin-top: 12px;
}
</style>
</head>
<body>
<div class="fail-card">
    <div class="fail-icon">&#10060;</div>
    <div class="fail-title">Payment Failed</div>
    <p class="fail-msg"><?php echo $status; ?></p>
    <a href="<?php echo htmlspecialchars($retryLink); ?>" class="btn-retry">Try Again</a>
    <br>
    <a href="my-bookings.php" class="btn-back">&larr; Back to my bookings</a>
</div>
</body>
</html>
