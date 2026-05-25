<?php
/**
 * eSewa Payment Gateway — Success Callback
 *
 * eSewa v2 redirects here after a successful payment with a base64-encoded
 * JSON payload in the `data` GET parameter.
 */
session_start();
include('includes/config.php');

// ── Helpers ──────────────────────────────────────────────────────────────────

function esewa_abort(string $msg): void
{
    $_SESSION['cart_msg'] = 'eSewa payment failed: ' . $msg;
    header('Location: my-bookings.php');
    exit;
}

// ── 1. Decode the callback data ───────────────────────────────────────────────

$rawData = isset($_GET['data']) ? trim($_GET['data']) : '';

if ($rawData === '') {
    esewa_abort('No payment data received.');
}

$decoded = base64_decode($rawData, true);
if ($decoded === false) {
    esewa_abort('Invalid payment data encoding.');
}

$payload = json_decode($decoded, true);
if (!is_array($payload)) {
    esewa_abort('Malformed payment data.');
}

// ── 2. Verify eSewa signature ─────────────────────────────────────────────────

if (!esewa_verify_signature($payload)) {
    esewa_abort('Signature verification failed.');
}

// ── 3. Check payment status ───────────────────────────────────────────────────

if (empty($payload['status']) || strtoupper($payload['status']) !== 'COMPLETE') {
    esewa_abort('Payment status is not COMPLETE (got: ' . htmlspecialchars($payload['status'] ?? 'unknown') . ').');
}

// ── 4. Retrieve pending transaction from session ───────────────────────────────

if (empty($_SESSION['esewa_pending'])) {
    esewa_abort('Session expired. Please try again.');
}

$pending          = $_SESSION['esewa_pending'];
$bid              = intval($pending['bid']);
$email            = $pending['email'];
$expected_uuid    = $pending['transaction_uuid'];
$expected_amount  = $pending['amount_npr'];

// ── 5. Cross-check transaction UUID and amount ─────────────────────────────────

$received_uuid   = $payload['transaction_uuid']  ?? '';
$received_amount = $payload['total_amount']       ?? '';

// eSewa sometimes formats amount with commas (e.g. "1,000.00"), normalise it
$received_amount_normalised = str_replace(',', '', $received_amount);
$expected_amount_normalised = str_replace(',', '', $expected_amount);

if ($received_uuid !== $expected_uuid) {
    esewa_abort('Transaction UUID mismatch.');
}

// Numeric comparison to avoid minor formatting differences
if (abs(floatval($received_amount_normalised) - floatval($expected_amount_normalised)) > 0.01) {
    esewa_abort('Amount mismatch (expected ' . $expected_amount . ', got ' . $received_amount . ').');
}

// ── 6. Double-verify with eSewa status-check API ───────────────────────────────

$verifyUrl = esewa_verify_url();
$verifyParams = http_build_query([
    'product_code'     => ESEWA_MERCHANT_CODE,
    'transaction_uuid' => $received_uuid,
    'total_amount'     => $expected_amount,
]);

$verified = false;

if (function_exists('curl_init')) {
    $ch = curl_init($verifyUrl . '?' . $verifyParams);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/json']);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    $resp    = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($resp !== false && $httpCode === 200) {
        $apiData = json_decode($resp, true);
        if (is_array($apiData) && strtoupper($apiData['status'] ?? '') === 'COMPLETE') {
            $verified = true;
        }
    }
} else {
    // Fallback: trust signature verification alone (cURL not available)
    $verified = true;
}

if (!$verified) {
    esewa_abort('Could not verify payment with eSewa. Please contact support with transaction code: ' . htmlspecialchars($payload['transaction_code'] ?? 'N/A'));
}

// ── 7. Mark booking as paid ───────────────────────────────────────────────────

// Ensure this booking belongs to the logged-in user
$chkQ = $dbh->prepare("SELECT BookingId FROM tblbooking WHERE BookingId = :bid AND UserEmail = :email LIMIT 1");
$chkQ->bindParam(':bid',   $bid,   PDO::PARAM_INT);
$chkQ->bindParam(':email', $email, PDO::PARAM_STR);
$chkQ->execute();
if (!$chkQ->fetch()) {
    unset($_SESSION['esewa_pending']);
    esewa_abort('Booking not found.');
}

$txnCode = htmlspecialchars($payload['transaction_code'] ?? 'ESEWA');

$upQ = $dbh->prepare(
    "UPDATE tblbooking
        SET PaymentStatus = 'paid',
            Mode          = 'eSewa'
      WHERE BookingId  = :bid
        AND UserEmail  = :email"
);
$upQ->bindParam(':bid',   $bid,     PDO::PARAM_INT);
$upQ->bindParam(':email', $email,   PDO::PARAM_STR);
$upQ->execute();

// Clear pending transaction
unset($_SESSION['esewa_pending']);

$_SESSION['cart_msg'] = "Payment successful via eSewa! Transaction code: {$txnCode}";
header('Location: my-bookings.php');
exit;
