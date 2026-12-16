<?php
require_once __DIR__ . '/config/config.php';

$uid = $_SESSION['user_id'] ?? null;
if ($uid) {
    log_action((int) $uid, 'logout', 'Investigator signed out');
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], (bool) $p['secure'], (bool) $p['httponly']);
}
session_destroy();

session_start();
flash('success', 'You have been signed out.');
redirect('login.php');
