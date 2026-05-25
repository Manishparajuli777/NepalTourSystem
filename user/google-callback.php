<?php
session_start();
include('includes/config.php');

function redirect_with_error(string $message): void
{
    header('Location: login.php?error=' . urlencode($message));
    exit;
}

if (!google_login_enabled()) {
    redirect_with_error('Google login is not configured.');
}

if (isset($_GET['error'])) {
    redirect_with_error('Google sign-in was cancelled.');
}

$state = isset($_GET['state']) ? $_GET['state'] : '';
if (empty($_SESSION['google_oauth_state']) || !hash_equals($_SESSION['google_oauth_state'], $state)) {
    redirect_with_error('Invalid Google sign-in state.');
}
unset($_SESSION['google_oauth_state']);

$code = isset($_GET['code']) ? $_GET['code'] : '';
if ($code === '') {
    redirect_with_error('Google authorization code missing.');
}

$tokenResponse = http_json_request('https://oauth2.googleapis.com/token', 'POST', [
    'code' => $code,
    'client_id' => GOOGLE_CLIENT_ID,
    'client_secret' => GOOGLE_CLIENT_SECRET,
    'redirect_uri' => GOOGLE_REDIRECT_URI,
    'grant_type' => 'authorization_code',
]);

if (empty($tokenResponse['access_token'])) {
    redirect_with_error('Unable to verify Google login.');
}

$userInfo = http_json_request(
    'https://www.googleapis.com/oauth2/v3/userinfo',
    'GET',
    [],
    ['Authorization: Bearer ' . $tokenResponse['access_token']]
);

if (empty($userInfo['email'])) {
    redirect_with_error('Google account email is unavailable.');
}

$email = trim(strtolower($userInfo['email']));
$fullName = !empty($userInfo['name']) ? trim($userInfo['name']) : 'Google User';

if (isset($userInfo['email_verified']) && !$userInfo['email_verified']) {
    redirect_with_error('Google email is not verified.');
}

try {
    $sql = 'SELECT EmailId FROM tblusers WHERE EmailId = :email LIMIT 1';
    $query = $dbh->prepare($sql);
    $query->bindParam(':email', $email, PDO::PARAM_STR);
    $query->execute();

    if ($query->rowCount() === 0) {
        $mobile = 'N/A';
        $randomPassword = md5(bin2hex(random_bytes(16)));

        $insertSql = 'INSERT INTO tblusers (FullName, EmailId, MobileNumber, Password) VALUES (:fullname, :email, :mobile, :password)';
        $insertQuery = $dbh->prepare($insertSql);
        $insertQuery->bindParam(':fullname', $fullName, PDO::PARAM_STR);
        $insertQuery->bindParam(':email', $email, PDO::PARAM_STR);
        $insertQuery->bindParam(':mobile', $mobile, PDO::PARAM_STR);
        $insertQuery->bindParam(':password', $randomPassword, PDO::PARAM_STR);
        $insertQuery->execute();
    }

    $_SESSION['login'] = $email;
    header('Location: index.php');
    exit;
} catch (Exception $e) {
    redirect_with_error('Google login failed. Please try again.');
}
?>
