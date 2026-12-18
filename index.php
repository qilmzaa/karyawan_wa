<?php
/**
 * Halaman utama — arahkan pengunjung ke login / dashboard sesuai role.
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/helpers.php';

$user = current_user();

if ($user) {
    redirect($user['role'] === 'admin' ? url('admin/index.php') : url('absensi/index.php'));
}

redirect(url('auth/login.php'));
