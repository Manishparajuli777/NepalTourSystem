<?php
session_start();
include('includes/config.php');

if (empty($_SESSION['login'])) {
    header('Location: login.php');
    exit;
}

$email = $_SESSION['login'];
$bid = isset($_GET['bid']) ? intval($_GET['bid']) : 0;

if ($bid < 1) {
    header('Location: my-bookings.php');
    exit;
}

$sql = "SELECT BookingId, amts, status, PaymentStatus FROM tblbooking WHERE BookingId = :bid AND UserEmail = :email LIMIT 1";
$q = $dbh->prepare($sql);
$q->bindParam(':bid', $bid, PDO::PARAM_INT);
$q->bindParam(':email', $email, PDO::PARAM_STR);
$q->execute();
$booking = $q->fetch(PDO::FETCH_OBJ);

if (!$booking || intval($booking->status) === 2) {
    header('Location: my-bookings.php');
    exit;
}

// eSewa amount in NPR (eSewa only supports NPR)
$amount_usd = floatval($booking->amts);
$amount_npr = round($amount_usd * USD_TO_NPR_RATE, 2);
$amount_str = number_format($amount_npr, 2, '.', '');  // e.g. "13250.00"

$error = '';

// ────────────────────────────────────────────
// Handle eSewa redirect
// ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pay_esewa'])) {
    if (empty($_POST['_csrf']) || !verify_csrf_token($_POST['_csrf'])) {
        $error = 'Invalid form submission.';
    } else {
        $transaction_uuid = 'BK' . $bid . '-' . uniqid();

        // Store pending transaction in session for verification on callback
        $_SESSION['esewa_pending'] = [
            'bid'              => $bid,
            'email'            => $email,
            'amount_npr'       => $amount_str,
            'transaction_uuid' => $transaction_uuid,
        ];

        $signature = esewa_sign($amount_str, $transaction_uuid, ESEWA_MERCHANT_CODE);
        $payment_url = esewa_payment_url();
        $success_url = SITE_URL . '/esewa-success.php';
        $failure_url = SITE_URL . '/esewa-failure.php';
        ?>
<!doctype html>
<html lang="<?php echo $currentLang; ?>">
<head>
<meta charset="utf-8">
<title>Redirecting to eSewa…</title>
</head>
<body>
<p style="font-family:sans-serif; text-align:center; margin-top:60px;">
    Redirecting to eSewa Payment Gateway&hellip;
</p>
<form id="esewaForm" method="POST" action="<?php echo htmlspecialchars($payment_url); ?>">
    <input type="hidden" name="amount"                   value="<?php echo htmlspecialchars($amount_str); ?>">
    <input type="hidden" name="tax_amount"               value="0">
    <input type="hidden" name="total_amount"             value="<?php echo htmlspecialchars($amount_str); ?>">
    <input type="hidden" name="transaction_uuid"         value="<?php echo htmlspecialchars($transaction_uuid); ?>">
    <input type="hidden" name="product_code"             value="<?php echo htmlspecialchars(ESEWA_MERCHANT_CODE); ?>">
    <input type="hidden" name="product_service_charge"   value="0">
    <input type="hidden" name="product_delivery_charge"  value="0">
    <input type="hidden" name="success_url"              value="<?php echo htmlspecialchars($success_url); ?>">
    <input type="hidden" name="failure_url"              value="<?php echo htmlspecialchars($failure_url); ?>">
    <input type="hidden" name="signed_field_names"       value="total_amount,transaction_uuid,product_code">
    <input type="hidden" name="signature"                value="<?php echo htmlspecialchars($signature); ?>">
</form>
<script>document.getElementById('esewaForm').submit();</script>
</body>
</html>
        <?php
        exit;
    }
}

// ────────────────────────────────────────────
// Handle demo / Stripe pay
// ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pay_now'])) {
    if (empty($_POST['_csrf']) || !verify_csrf_token($_POST['_csrf'])) {
        $error = 'Invalid form submission.';
    } else {
        if (stripe_enabled()) {
            $_SESSION['cart_msg'] = 'Stripe is configured. Connect webhook/checkout session for full live payments. Booking marked paid for current demo flow.';
        } else {
            $_SESSION['cart_msg'] = 'Stripe keys are not configured. Booking marked paid in demo mode.';
        }

        $up = $dbh->prepare("UPDATE tblbooking SET PaymentStatus = 'paid', Mode = 'Online' WHERE BookingId = :bid AND UserEmail = :email");
        $up->bindParam(':bid', $bid, PDO::PARAM_INT);
        $up->bindParam(':email', $email, PDO::PARAM_STR);
        $up->execute();

        header('Location: my-bookings.php');
        exit;
    }
}
?>
<!doctype html>
<html lang="<?php echo $currentLang; ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Secure Payment - <?php echo SITE_NAME; ?></title>
<link href="css/style.css" rel="stylesheet" type="text/css">
<style>
.payment-option {
    border: 2px solid var(--border, #e5e7eb);
    border-radius: 10px;
    padding: 16px 20px;
    margin-bottom: 14px;
    display: flex;
    align-items: center;
    gap: 14px;
    cursor: pointer;
    transition: border-color .2s, box-shadow .2s;
}
.payment-option:hover { border-color: #60c;  box-shadow: 0 0 0 3px rgba(96,0,204,.08); }
.payment-option.esewa  { border-color: #5cb85c; }
.payment-option.esewa:hover { border-color: #3a9e3a; box-shadow: 0 0 0 3px rgba(60,157,60,.10); }
.esewa-logo {
    background: #60BB46;
    color: #fff;
    font-weight: 800;
    font-size: 15px;
    padding: 6px 12px;
    border-radius: 6px;
    letter-spacing: .5px;
    flex-shrink: 0;
}
.btn-esewa {
    background: #60BB46;
    color: #fff;
    border: none;
    border-radius: 8px;
    padding: 11px 26px;
    font-size: 15px;
    font-weight: 700;
    cursor: pointer;
    transition: background .2s;
    width: 100%;
}
.btn-esewa:hover { background: #3a9e3a; }
.divider-or {
    text-align: center;
    color: #aaa;
    font-size: 12px;
    margin: 10px 0;
    position: relative;
}
.divider-or::before, .divider-or::after {
    content: '';
    display: inline-block;
    width: 38%;
    height: 1px;
    background: #e2e2e2;
    vertical-align: middle;
    margin: 0 8px;
}
.amount-badge {
    background: #f0fdf4;
    border: 1px solid #bbf7d0;
    border-radius: 8px;
    padding: 10px 14px;
    margin-bottom: 16px;
    font-size: 15px;
}
</style>
</head>
<body>
<div class="container" style="max-width:560px; margin:40px auto;">
    <div style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:28px; box-shadow:var(--shadow);">
        <h2 style="margin-bottom:4px;">Secure Payment</h2>
        <p style="color:var(--text-secondary); margin-bottom:18px;">Booking #BK<?php echo intval($booking->BookingId); ?></p>

        <?php if ($error) { ?><div class="error-msg"><?php echo htmlentities($error); ?></div><?php } ?>

        <div class="amount-badge">
            <strong>Total:</strong>
            <?php echo format_currency_local($booking->amts); ?>
            &nbsp;<span style="color:#888; font-size:13px;">(रू <?php echo number_format($amount_npr, 2); ?> NPR)</span>
        </div>

        <!-- eSewa Payment -->
        <?php if (esewa_enabled()): ?>
        <div class="payment-option esewa">
            <span class="esewa-logo">eSewa</span>
            <div>
                <strong>Pay with eSewa</strong><br>
                <small style="color:#666;">Digital wallet — NPR रू <?php echo number_format($amount_npr, 2); ?></small>
            </div>
        </div>
        <form method="post" style="margin-bottom:8px;">
            <?php echo csrf_input(); ?>
            <button type="submit" name="pay_esewa" class="btn-esewa">
                Pay रू <?php echo number_format($amount_npr, 2); ?> with eSewa
            </button>
        </form>

        <?php if (ESEWA_TEST_MODE): ?>
        <details style="margin-bottom:12px;">
            <summary style="font-size:12px; color:#888; cursor:pointer;">eSewa test credentials</summary>
            <div style="font-size:12px; color:#555; padding:8px; background:#f9f9f9; border-radius:6px; margin-top:4px;">
                eSewa ID: <strong>9806800001</strong> &nbsp;|&nbsp;
                Password: <strong>Nepal@123</strong> &nbsp;|&nbsp;
                Token: <strong>123456</strong>
            </div>
        </details>
        <?php endif; ?>

        <div class="divider-or">or pay another way</div>
        <?php endif; ?>

        <!-- Stripe / Demo Payment -->
        <form method="post" style="margin-top:6px;">
            <?php echo csrf_input(); ?>
            <div style="margin-bottom:10px; font-size:14px; color:#555;">
                <strong>Gateway:</strong> <?php echo stripe_enabled() ? 'Stripe (configured)' : 'Demo secure mode'; ?>
            </div>
            <button type="submit" name="pay_now" class="btn btn-primary" style="width:100%;">
                <?php echo stripe_enabled() ? 'Pay with Stripe' : 'Pay Now (Demo)'; ?>
            </button>
        </form>

        <a href="my-bookings.php" style="display:block; text-align:center; margin-top:14px; font-size:13px; color:#888;">
            &larr; Back to my bookings
        </a>
    </div>
</div>
</body>
</html>
