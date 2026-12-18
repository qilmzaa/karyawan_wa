<?php
/**
 * Rekap absensi semua karyawan hari ini (khusus admin).
 * Diakses dari menu "Absensi" pada topbar admin.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

require_admin();

$hariIni = date('Y-m-d');

$stmt = db()->prepare(
    'SELECT k.id, k.nik, k.nama, k.jabatan, a.jam_masuk, a.jam_pulang, a.status
       FROM karyawan k
       LEFT JOIN absensi a ON a.id_karyawan = k.id AND a.tanggal = ?
      ORDER BY k.nama ASC'
);
$stmt->execute([$hariIni]);
$daftar = $stmt->fetchAll();

$sudahAbsen = 0;
$pulang = 0;
foreach ($daftar as $row) {
    if ($row['jam_masuk'] !== null) {
        $sudahAbsen++;
    }
    if ($row['jam_pulang'] !== null) {
        $pulang++;
    }
}

$pageTitle  = 'Rekap Absensi';
$activePage = 'absensi';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Rekap Absensi</h1>
        <p class="muted">
            Hari ini, <?= e(date('d-m-Y', strtotime($hariIni))) ?> &middot;
            Sudah absen <strong><?= $sudahAbsen ?></strong> &middot;
            Sudah pulang <strong><?= $pulang ?></strong> &middot;
            Belum absen <strong><?= count($daftar) - $sudahAbsen ?></strong>
        </p>
    </div>
    <div>
        <a class="btn btn-secondary" href="<?= e(url('admin/laporan.php')) ?>">Buka Laporan</a>
        <a class="btn btn-primary" href="<?= e(url('admin/index.php')) ?>">Dashboard</a>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th class="center" style="width:50px;">No</th>
                    <th>NIK</th>
                    <th>Nama</th>
                    <th>Jabatan</th>
                    <th>Masuk</th>
                    <th>Pulang</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$daftar): ?>
                    <tr><td colspan="7" class="center muted">Belum ada data karyawan.</td></tr>
                <?php else: ?>
                    <?php $no = 1; foreach ($daftar as $row): ?>
                    <tr>
                        <td class="center"><?= $no++ ?></td>
                        <td><?= e($row['nik']) ?></td>
                        <td><?= e($row['nama']) ?></td>
                        <td><?= e($row['jabatan']) ?></td>
                        <td><?= $row['jam_masuk'] ? e(substr($row['jam_masuk'], 0, 5)) : '<span class="badge badge-gray">Belum</span>' ?></td>
                        <td><?= $row['jam_pulang'] ? e(substr($row['jam_pulang'], 0, 5)) : '<span class="badge badge-gray">-</span>' ?></td>
                        <td>
                            <?php if ($row['jam_masuk'] === null): ?>
                                <span class="badge badge-red">Belum absen</span>
                            <?php else: ?>
                                <span class="badge <?= $row['status'] === 'Terlambat' ? 'badge-orange' : 'badge-green' ?>">
                                    <?= e($row['status']) ?>
                                </span>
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
