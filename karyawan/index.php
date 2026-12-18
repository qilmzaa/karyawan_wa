<?php
/**
 * Daftar karyawan (khusus admin) + tombol tambah/edit/hapus.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

require_admin();

$stmt = db()->query('SELECT id, nik, nama, jabatan, no_hp, email, role FROM karyawan ORDER BY nama ASC');
$daftar = $stmt->fetchAll();

$pageTitle  = 'Data Karyawan';
$activePage = 'karyawan';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <h1>Data Karyawan</h1>
    <a class="btn btn-primary" href="<?= e(url('karyawan/tambah.php')) ?>">+ Tambah Karyawan</a>
</div>

<div class="card">
    <?php if (!$daftar): ?>
        <p class="muted">Belum ada data karyawan. Klik <strong>+ Tambah Karyawan</strong> untuk menambah data.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th class="center" style="width:50px;">No</th>
                        <th>NIK</th>
                        <th>Nama</th>
                        <th>Jabatan</th>
                        <th>No. WA</th>
                        <th>Role</th>
                        <th class="center" style="width:170px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; foreach ($daftar as $k): ?>
                    <tr>
                        <td class="center"><?= $no++ ?></td>
                        <td><?= e($k['nik']) ?></td>
                        <td><?= e($k['nama']) ?></td>
                        <td><?= e($k['jabatan']) ?></td>
                        <td><?= e($k['no_hp']) ?></td>
                        <td>
                            <span class="badge <?= $k['role'] === 'admin' ? 'badge-orange' : 'badge-blue' ?>">
                                <?= e($k['role']) ?>
                            </span>
                        </td>
                        <td class="center">
                            <a class="btn btn-sm btn-edit" href="<?= e(url('karyawan/edit.php?id=' . (int) $k['id'])) ?>">Edit</a>
                            <form method="post" action="<?= e(url('karyawan/hapus.php')) ?>"
                                  style="display:inline-block;margin-left:6px;"
                                  onsubmit="return confirm('Yakin hapus karyawan <?= e($k['nama']) ?>? Data yang sudah dihapus tidak bisa dikembalikan.');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $k['id'] ?>">
                                <button class="btn btn-sm btn-hapus" type="submit">Hapus</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
