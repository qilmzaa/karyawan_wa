<?php
/**
 * Header bersama: topbar + menu navigasi + flash message.
 * Variabel yang didukung: $pageTitle (string), $activePage (string opsional).
 */
$pageTitle  = $pageTitle ?? APP_NAME;
$activePage = $activePage ?? '';
$user       = current_user();
$flash      = get_flash();
$self       = $_SERVER['PHP_SELF'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> &mdash; <?= e(APP_NAME) ?></title>
<link rel="stylesheet" href="<?= e(url('assets/style.css')) ?>">
</head>
<body>
<header class="topbar">
    <div class="container topbar-inner">
        <a class="brand" href="<?= e(url('index.php')) ?>">&#128172; <?= e(APP_NAME) ?></a>
        <nav class="nav">
            <?php if ($user && $user['role'] === 'admin'): ?>
                <a href="<?= e(url('admin/index.php')) ?>" class="<?= $activePage === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
                <a href="<?= e(url('karyawan/index.php')) ?>" class="<?= $activePage === 'karyawan' ? 'active' : '' ?>">Karyawan</a>
                <a href="<?= e(url('admin/absensi.php')) ?>" class="<?= $activePage === 'absensi' ? 'active' : '' ?>">Absensi</a>
                <a href="<?= e(url('admin/laporan.php')) ?>" class="<?= $activePage === 'laporan' ? 'active' : '' ?>">Laporan</a>
            <?php elseif ($user): ?>
                <a href="<?= e(url('absensi/index.php')) ?>" class="<?= $activePage === 'absensi' ? 'active' : '' ?>">Absensi</a>
            <?php endif; ?>

            <?php if ($user): ?>
                <span class="user-info"><?= e($user['nama']) ?> <span class="badge badge-blue"><?= e($user['role']) ?></span></span>
                <a href="<?= e(url('auth/logout.php')) ?>">Logout</a>
            <?php else: ?>
                <a href="<?= e(url('auth/login.php')) ?>" class="<?= $activePage === 'login' ? 'active' : '' ?>">Login</a>
                <a href="<?= e(url('auth/register.php')) ?>" class="<?= $activePage === 'register' ? 'active' : '' ?>">Register</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main>
    <div class="container">
        <?php if ($flash): ?>
            <div class="alert alert-<?= $flash['type'] === 'error' ? 'error' : ($flash['type'] === 'info' ? 'info' : 'success') ?>">
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>
