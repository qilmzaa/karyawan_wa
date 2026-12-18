<?php
/**
 * Dashboard admin: jumlah karyawan, sudah absen, belum absen, sudah pulang
 * + rekap absensi hari ini.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

require_admin();

$tanggal = date('Y-m-d');

$totalKaryawan = (int) db()->query('SELECT COUNT(*) FROM karyawan')->fetchColumn();

$stmt = db()->prepare('SELECT COUNT(*) FROM absensi WHERE tanggal = ?');
$stmt->execute([$tanggal]);
$sudahAbsen = (int) $stmt->fetchColumn();

$stmt = db()->prepare('SELECT COUNT(*) FROM absensi WHERE tanggal = ? AND jam_pulang IS NOT NULL');
$stmt->execute([$tanggal]);
$sudahPulang = (int) $stmt->fetchColumn();

$belumAbsen = max(0, $totalKaryawan - $sudahAbsen);

// Rekap hari ini
$stmt = db()->prepare(
    'SELECT k.nama, k.nik, k.jabatan, a.jam_masuk, a.jam_pulang, a.status
       FROM karyawan k
       LEFT JOIN absensi a ON a.id_karyawan = k.id AND a.tanggal = ?
      ORDER BY k.nama ASC'
);
$stmt->execute([$tanggal]);
$rekap = $stmt->fetchAll();

$pageTitle  = 'Dashboard Admin';
$activePage = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <h1>Dashboard Admin</h1>
    <span class="badge badge-blue">Hari ini: <?= e(date('d-m-Y', strtotime($tanggal))) ?></span>
</div>

<div class="grid">
    <div class="stat blue">
        <div class="label">Jumlah Karyawan</div>
        <div class="value"><?= (int) $totalKaryawan ?></div>
    </div>
    <div class="stat green">
        <div class="label">Sudah Absen</div>
        <div class="value"><?= (int) $sudahAbsen ?></div>
    </div>
    <div class="stat orange">
        <div class="label">Belum Absen</div>
        <div class="value"><?= (int) $belumAbsen ?></div>
    </div>
    <div class="stat red">
        <div class="label">Sudah Pulang</div>
        <div class="value"><?= (int) $sudahPulang ?></div>
    </div>
</div>

<div class="card">
    <div class="page-head" style="margin-bottom:10px;">
        <h2 style="margin:0;">Rekap Kehadiran Hari Ini</h2>
        <div>
            <a class="btn btn-sm btn-secondary" href="<?= e(url('karyawan/index.php')) ?>">Kelola Karyawan</a>
            <a class="btn btn-sm btn-primary" href="<?= e(url('admin/laporan.php')) ?>">Laporan Lengkap</a>
        </div>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th class="center" style="width:50px;">No</th>
                    <th>Nama</th>
                    <th>NIK</th>
                    <th>Jabatan</th>
                    <th>Masuk</th>
                    <th>Pulang</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$rekap): ?>
                    <tr><td colspan="7" class="center muted">Belum ada data karyawan.</td></tr>
                <?php else: ?>
                    <?php $no = 1; foreach ($rekap as $row): ?>
                    <tr>
                        <td class="center"><?= $no++ ?></td>
                        <td><?= e($row['nama']) ?></td>
                        <td><?= e($row['nik']) ?></td>
                        <td><?= e($row['jabatan']) ?></td>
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
<?php require __DIR__ . '/../includes/footer.php'; ?>
