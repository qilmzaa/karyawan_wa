<?php
/**
 * karyawan-wa - Layout halaman (header, navigasi, footer)
 */
require_once __DIR__ . '/database.php';

/**
 * Buka tag HTML + navigasi.
 * @param string $title   Judul halaman
 * @param string $active  Kunci menu aktif: dashboard|karyawan|absensi|laporan|login
 */
function page_header(string $title, string $active = ''): void
{
    $user = current_user();
    $items = [];
    if ($user && $user['role'] === 'admin') {
        $items = [
            'dashboard' => ['admin/index.php', 'Dashboard'],
            'karyawan'  => ['karyawan/index.php', 'Karyawan'],
            'absensi'   => ['admin/absensi.php', 'Absensi'],
            'laporan'   => ['admin/laporan.php', 'Laporan'],
        ];
    } elseif ($user) {
        $items = [
            'absensi' => ['absensi/index.php', 'Absensi Saya'],
        ];
    }

    echo '<!DOCTYPE html>' . "\n";
    echo '<html lang="id">' . "\n<head>\n";
    echo '<meta charset="utf-8">' . "\n";
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">' . "\n";
    echo '<title>' . e($title) . ' &middot; ' . e(APP_NAME) . '</title>' . "\n";
    echo '<link rel="stylesheet" href="' . e(url('assets/style.css')) . '">' . "\n";
    echo "</head>\n<body>\n";

    echo '<header class="topbar">' . "\n";
    echo '<div class="container topbar-inner">' . "\n";
    echo '<a class="brand" href="' . e(url('index.php')) . '">&#128188; ' . e(APP_NAME) . '</a>' . "\n";
    echo '<nav class="nav">' . "\n";
    foreach ($items as $key => $item) {
        $cls = $key === $active ? ' class="active"' : '';
        echo '<a href="' . e(url($item[0])) . '"' . $cls . '>' . e($item[1]) . '</a>' . "\n";
    }
    if ($user) {
        echo '<span class="nav-user">' . e($user['nama']) . ' <span class="badge badge-role">' . e($user['role']) . '</span></span>' . "\n";
        echo '<form method="post" action="' . e(url('auth/logout.php')) . '" class="nav-logout" data-confirm="Keluar dari aplikasi?">' . "\n";
        echo csrf_field();
        echo '<button type="submit" class="btn btn-ghost btn-sm">Logout</button>' . "\n";
        echo "</form>\n";
    } else {
        echo '<a href="' . e(url('auth/login.php')) . '">Login</a>' . "\n";
        echo '<a href="' . e(url('auth/register.php')) . '">Register</a>' . "\n";
    }
    echo '</nav>' . "\n</div>\n</header>\n";

    echo '<main class="container">' . "\n";
    render_flash();
}

/** Tutup tag HTML. */
function page_footer(): void
{
    echo '</main>' . "\n";
    echo '<footer class="footer"><div class="container">' . e(APP_NAME) . ' &copy; ' . date('Y') . ' &middot; Zona waktu ' . e(APP_TIMEZONE) . '</div></footer>' . "\n";
    echo <<<'JS'
<script>
document.addEventListener('submit', function (e) {
    var f = e.target;
    if (f.dataset.confirm && !window.confirm(f.dataset.confirm)) {
        e.preventDefault();
    }
});
</script>
</body>
</html>
JS;
    echo "\n";
}
