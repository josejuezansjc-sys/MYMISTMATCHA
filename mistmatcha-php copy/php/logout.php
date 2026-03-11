<?php
// php/logout.php
require_once __DIR__ . '/../php/config.php';

// Destroy session
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $p['path'], $p['domain'], $p['secure'], $p['httponly']
    );
}
session_destroy();

setFlash('success', 'You have been logged out.');
header('Location: ' . BASE_URL . '/php/index.php');
exit;
