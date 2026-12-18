<?php
/**
 * Laporan absensi (khusus admin) dengan filter tanggal + export CSV.
 * Kolom: No, Nama, NIK, Tanggal, Masuk, Pulang, Status.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

require_admin();

$jenis  = $_GET['jenis']  ?? 'tanggal';   // tanggal | semua
$tanggal = $_GET['tanggal'] ?? date('Y-m-d');
$export = ($_GET['export'] ?? '') === 'csv';

if ($jenis !== 'semua') {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) || !strtotime($tanggal)) {
        $tanggal = date('Y-m-d');
    }
    $sql = 'SELECT k.nama, k.nik, a.tanggal, a.jam_masuk, a.jam_pulang, a.status
              FROM absensi a
              JOIN karyawan k ON k.id = a.id_karyawan
             WHERE a.tanggal = ?
             ORDER BY k.nama ASC';
    $stmt = db()->prepare($sql);
    $stmt->execute([$tanggal]);
} else {
    $sql = 'SELECT k.nama, k.nik, a.tanggal, a.jam_masuk, a.jam_pulang, a.status
              FROM absensi a
              JOIN karyawan k ON k.id = a.id_karyawan
             ORDER BY a.tanggal DESC, k.nama ASC';
    $stmt = db()->query($sql);
}

$data = $stmt->fetchAll();

// ===== Export CSV (bisa dibuka di Excel) =====
if ($export) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan_absensi_' . date('Ymd_His') . '.csv"');
    $out = fopen('php://output', 'w');
    // BOM agar Excel membaca UTF-8 dengan benar
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['No', 'Nama', 'NIK', 'Tanggal', 'Masuk', 'Pulang', 'Status']);
    $no = 1;
    foreach ($data as $row) {
        fputcsv($out, [
            $no++,
            $row['nama'],
            $row['nik'],
            date('d-m-Y', strtotime($row['tanggal'])),
            $row['jam_masuk'] ? substr($row['jam_masuk'], 0, 5) : '-',
            $row['jam_pulang'] ? substr($row['jam_pulang'], 0, 5) : '-',
            $row['status'],
        ]);
    }
    fclose($out);
    exit;
}

$pageTitle  = 'Laporan Absensi';
$activePage = 'laporan';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <h1>Laporan Absensi</h1>
    <a class="btn btn-secondary" href="<?= e(url('admin/index.php')) ?>">Kembali ke Dashboard</a>
</div>

<div class="card">
    <form method="get" action="<?= e(url('admin/laporan.php')) ?>" class="filter-bar">
        <div class="form-group">
            <label for="tanggal">Tanggal</label>
            <input class="input" type="date" id="tanggal" name="tanggal" value="<?= e($tanggal) ?>"
                <?= $jenis === 'semua' ? 'disabled' : '' ?>>
        </div>
        <div class="form-group">
            <label for="jenis">Rentang</label>
            <select class="input" id="jenis" name="jenis">
                <option value="tanggal" <?= $jenis === 'tanggal' ? 'selected' : '' ?>>Satu tanggal</option>
                <option value="semua" <?= $jenis === 'semua' ? 'selected' : '' ?>>Semua tanggal</option>
            </select>
        </div>
        <div class="form-group">
            <button class="btn btn-primary" type="submit">Tampilkan</button>
        </div>
        <div class="form-group">
            <a class="btn btn-success"
               href="<?= e(url('admin/laporan.php?jenis=' . urlencode($jenis) . '&tanggal=' . urlencode($tanggal) . '&export=csv')) ?>">
                Export CSV (Excel)
            </a>
        </div>
    </form>

    <p class="muted">
        Menampilkan <strong><?= count($data) ?></strong> data
        <?php if ($jenis === 'tanggal'): ?>untuk tanggal <strong><?= e(date('d-m-Y', strtotime($tanggal))) ?></strong>
        <?php else: ?>semua tanggal<?php endif; ?>.
    </p>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th class="center" style="width:50px;">No</th>
                    <th>Nama</th>
                    <th>NIK</th>
                    <th>Tanggal</th>
                    <th>Masuk</th>
                    <th>Pulang</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$data): ?>
                    <tr><td colspan="7" class="center muted">Tidak ada data absensi untuk filter tersebut.</td></tr>
                <?php else: ?>
                    <?php $no = 1; foreach ($data as $row): ?>
                    <tr>
                        <td class="center"><?= $no++ ?></td>
                        <td><?= e($row['nama']) ?></td>
                        <td><?= e($row['nik']) ?></td>
                        <td><?= e(date('d-m-Y', strtotime($row['tanggal']))) ?></td>
                        <td><?= $row['jam_masuk'] ? e(substr($row['jam_masuk'], 0, 5)) : '-' ?></td>
                        <td><?= $row['jam_pulang'] ? e(substr($row['jam_pulang'], 0, 5)) : '-' ?></td>
                        <td>
                            <span class="badge <?= $row['status'] === 'Terlambat' ? 'badge-orange' : 'badge-green' ?>">
                                <?= e($row['status']) ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
