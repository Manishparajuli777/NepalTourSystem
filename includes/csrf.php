<?php
// Simple CSRF helpers
if (!isset($_SESSION)) { session_start(); }

function generate_csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf_token'];
}

function csrf_input()
{
    $token = generate_csrf_token();
    return '<input type="hidden" name="_csrf" value="' . htmlentities($token) . '">';
}

function verify_csrf_token($token)
{
    if (empty($_SESSION['csrf_token']) || empty($token)) return false;
    return hash_equals($_SESSION['csrf_token'], $token);
}
?>