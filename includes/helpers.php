<?php
/**
 * Fungsi bantu bersama: session, CSRF, escape output, flash message,
 * validasi nomor WhatsApp, dan proteksi halaman.
 * File ini diasumsikan sudah memuat config/config.php sebelumnya.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (defined('APP_TIMEZONE')) {
    date_default_timezone_set(APP_TIMEZONE);
}

/** Escape output (cegah XSS). */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Bangun URL absolut berdasarkan APP_URL. */
function url(string $path = ''): string
{
    return rtrim(APP_URL, '/') . '/' . ltrim($path, '/');
}

/** Token CSRF (disimpan di session). */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Hidden input token CSRF untuk form POST. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Verifikasi token CSRF; hentikan request jika tidak valid. */
function csrf_verify(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || $token === '' || !hash_equals(csrf_token(), $token)) {
        http_response_code(403);
        exit('Token CSRF tidak valid. Silakan kembali ke halaman sebelumnya lalu coba lagi.');
    }
}

/** Data user yang sedang login (atau null). */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

/** Wajib login untuk mengakses halaman. */
function require_login(): void
{
    if (!current_user()) {
        flash('Silakan login terlebih dahulu.', 'error');
        redirect(url('auth/login.php'));
    }
}

/** Wajib login sebagai admin. */
function require_admin(): void
{
    require_login();
    if ((current_user()['role'] ?? '') !== 'admin') {
        http_response_code(403);
        exit('Akses ditolak. Halaman ini hanya untuk admin.');
    }
}

/** Redirect lalu hentikan eksekusi. */
function redirect(string $location): void
{
    header('Location: ' . $location);
    exit;
}

/** Simpan pesan flash (sekali tampilkan). */
function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

/** Ambil lalu hapus pesan flash. */
function get_flash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

/**
 * Normalisasi & validasi nomor WhatsApp Indonesia.
 * 08xx -> 628xx, 8xx -> 628xx, +62 8xx -> 628xx.
 * @return string|null nomor format 628xx, atau null jika tidak valid.
 */
function normalize_wa(string $nomor): ?string
{
    $digits = preg_replace('/\D+/', '', trim($nomor));
    if ($digits === '') {
        return null;
    }
    if (substr($digits, 0, 1) === '0') {
        $digits = '62' . substr($digits, 1);
    } elseif (substr($digits, 0, 1) === '8') {
        $digits = '62' . $digits;
    }
    // Format wajib: 628xxxxxxxxx (8 sampai 15 digit setelah 62)
    if (!preg_match('/^628[0-9]{7,12}$/', $digits)) {
        return null;
    }
    return $digits;
}

/**
 * Status absensi berdasarkan jam masuk:
 * sebelum 07:00 = Tepat Waktu, 07:01 dst = Terlambat.
 */
function status_absensi(string $jamMasuk): string
{
    $batas = defined('JAM_BATAS_TERLAMBAT') ? JAM_BATAS_TERLAMBAT : '07:00';
    return ($jamMasuk <= $batas) ? 'Tepat Waktu' : 'Terlambat';
}
