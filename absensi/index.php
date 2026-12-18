<?php
/**
 * Halaman absensi karyawan: info nama, NIK, tanggal, status, jam masuk/pulang,
 * tombol ABSEN MASUK & ABSEN PULANG.
 * Untuk admin, ditampilkan pula daftar absensi seluruh karyawan hari ini.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

require_login();

$user = current_user();

$stmt = db()->prepare('SELECT id, nik, nama, jabatan, no_hp FROM karyawan WHERE id = ?');
$stmt->execute([$user['id']]);
$karyawan = $stmt->fetch();

if (!$karyawan) {
    session_destroy();
    flash('Akun Anda tidak ditemukan. Silakan login kembali.', 'error');
    redirect(url('auth/login.php'));
}

$tanggal = date('Y-m-d'); // Asia/Jakarta

$stmt = db()->prepare('SELECT * FROM absensi WHERE id_karyawan = ? AND tanggal = ?');
$stmt->execute([$karyawan['id'], $tanggal]);
$absen = $stmt->fetch();

$sudahMasuk  = $absen && $absen['jam_masuk'] !== null;
$sudahPulang = $absen && $absen['jam_pulang'] !== null;

// Data tambahan untuk admin
$semuaAbsen = [];
$totalKaryawan = 0;
if ($user['role'] === 'admin') {
    $totalKaryawan = (int) db()->query('SELECT COUNT(*) FROM karyawan')->fetchColumn();
    $semuaAbsen = db()->prepare(
        'SELECT k.nama, k.nik, a.jam_masuk, a.jam_pulang, a.status
           FROM karyawan k
           LEFT JOIN absensi a ON a.id_karyawan = k.id AND a.tanggal = ?
          ORDER BY k.nama ASC'
    );
    $semuaAbsen->execute([$tanggal]);
    $semuaAbsen = $semuaAbsen->fetchAll();
}

$pageTitle  = 'Absensi';
$activePage = 'absensi';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <h1>Absensi Hari Ini</h1>
    <span class="badge badge-blue"><?= e(date('d-m-Y', strtotime($tanggal))) ?></span>
</div>

<div class="card">
    <h2>Detail Kehadiran</h2>
    <div class="info-grid">
        <div class="info-item"><div class="k">Nama</div><div class="v"><?= e($karyawan['nama']) ?></div></div>
        <div class="info-item"><div class="k">NIK</div><div class="v"><?= e($karyawan['nik']) ?></div></div>
        <div class="info-item"><div class="k">Jabatan</div><div class="v"><?= e($karyawan['jabatan']) ?></div></div>
        <div class="info-item"><div class="k">Tanggal</div><div class="v"><?= e(date('d-m-Y', strtotime($tanggal))) ?></div></div>
        <div class="info-item">
            <div class="k">Status</div>
            <div class="v">
                <?php if ($absen): ?>
                    <span class="badge <?= $absen['status'] === 'Terlambat' ? 'badge-orange' : 'badge-green' ?>">
                        <?= e($absen['status']) ?>
                    </span>
                <?php else: ?>
                    <span class="badge badge-gray">Belum Absen</span>
                <?php endif; ?>
            </div>
        </div>
        <div class="info-item">
            <div class="k">Jam Masuk</div>
            <div class="v"><?= $sudahMasuk ? e(substr($absen['jam_masuk'], 0, 5)) : '-' ?></div>
        </div>
        <div class="info-item">
            <div class="k">Jam Pulang</div>
            <div class="v"><?= $sudahPulang ? e(substr($absen['jam_pulang'], 0, 5)) : '-' ?></div>
        </div>
    </div>

    <div class="absen-actions">
        <form method="post" action="<?= e(url('absensi/masuk.php')) ?>">
            <?= csrf_field() ?>
            <button class="btn btn-success btn-lg" type="submit"
                <?= $sudahMasuk ? 'disabled' : '' ?>>
                ABSEN MASUK
            </button>
        </form>

        <form method="post" action="<?= e(url('absensi/pulang.php')) ?>">
            <?= csrf_field() ?>
            <button class="btn btn-danger btn-lg" type="submit"
                <?= (!$sudahMasuk || $sudahPulang) ? 'disabled' : '' ?>>
                ABSEN PULANG
            </button>
        </form>
    </div>

    <p class="muted" style="margin-top:14px;">
        <?php if (!$sudahMasuk): ?>
            Anda belum absen masuk hari ini. Klik <strong>ABSEN MASUK</strong> untuk mencatat jam datang.
        <?php elseif (!$sudahPulang): ?>
            Jam masuk tercatat pukul <?= e(substr($absen['jam_masuk'], 0, 5)) ?>. Klik <strong>ABSEN PULANG</strong> saat akan pulang.
        <?php else: ?>
            Absensi hari ini sudah lengkap (masuk <?= e(substr($absen['jam_masuk'], 0, 5)) ?>, pulang <?= e(substr($absen['jam_pulang'], 0, 5)) ?>).
        <?php endif; ?>
    </p>
</div>

<?php if ($user['role'] === 'admin'): ?>
<div class="card">
    <h2>Absensi Seluruh Karyawan Hari Ini</h2>
    <p class="muted">Total karyawan: <?= (int) $totalKaryawan ?></p>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th class="center">No</th>
                    <th>Nama</th>
                    <th>NIK</th>
                    <th>Masuk</th>
                    <th>Pulang</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$semuaAbsen): ?>
                    <tr><td colspan="6" class="center muted">Belum ada data karyawan.</td></tr>
                <?php else: ?>
                    <?php $no = 1; foreach ($semuaAbsen as $row): ?>
                    <tr>
                        <td class="center"><?= $no++ ?></td>
                        <td><?= e($row['nama']) ?></td>
                        <td><?= e($row['nik']) ?></td>
                        <td><?= $row['jam_masuk'] ? e(substr($row['jam_masuk'], 0, 5)) : '<span class="badge badge-gray">Belum</span>' ?></td>
                        <td><?= $row['jam_pulang'] ? e(substr($row['jam_pulang'], 0, 5)) : '<span class="badge badge-gray">-</span>' ?></td>
                        <td>
                            <?php if ($row['status']): ?>
                                <span class="badge <?= $row['status'] === 'Terlambat' ? 'badge-orange' : 'badge-green' ?>"><?= e($row['status']) ?></span>
                            <?php else: ?>
                                <span class="badge badge-red">Belum Absen</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
