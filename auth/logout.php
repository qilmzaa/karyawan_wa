<?php
/**
 * Logout — hancurkan session lalu kembali ke halaman login.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/helpers.php';

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(), '', time() - 42000,
        $params['path'], $params['domain'], $params['secure'], $params['httponly']
    );
}

session_destroy();

flash('Anda telah logout. Silakan login kembali.', 'info');
redirect(url('auth/login.php'));
