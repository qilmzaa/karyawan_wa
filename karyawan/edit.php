<?php
/**
 * Edit karyawan (khusus admin).
 * Setelah berhasil disimpan, kirim WA pembaruan ke karyawan.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../api/fonnte.php';

require_admin();

$id     = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt   = db()->prepare('SELECT * FROM karyawan WHERE id = ?');
$stmt->execute([$id]);
$karyawan = $stmt->fetch();

if (!$karyawan) {
    flash('Data karyawan tidak ditemukan.', 'error');
    redirect(url('karyawan/index.php'));
}

$errors = [];
$old = [
    'nik'      => $karyawan['nik'],
    'nama'     => $karyawan['nama'],
    'jabatan'  => $karyawan['jabatan'],
    'no_hp'    => $karyawan['no_hp'],
    'email'    => $karyawan['email'],
    'alamat'   => $karyawan['alamat'],
    'password' => '',
    'role'     => $karyawan['role'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    foreach ($old as $k => $v) {
        if ($k !== 'password') {
            $old[$k] = trim($_POST[$k] ?? '');
        }
    }
    $old['password'] = $_POST['password'] ?? '';
    if (!in_array($old['role'], ['admin', 'karyawan'], true)) {
        $old['role'] = 'karyawan';
    }

    if ($old['nik'] === '')     { $errors[] = 'NIK wajib diisi.'; }
    if ($old['nama'] === '')    { $errors[] = 'Nama wajib diisi.'; }
    if ($old['jabatan'] === '') { $errors[] = 'Jabatan wajib diisi.'; }
    if ($old['no_hp'] === '')   { $errors[] = 'No. WhatsApp wajib diisi.'; }
    if ($old['email'] === '')   { $errors[] = 'Email wajib diisi.'; }
    if ($old['alamat'] === '')  { $errors[] = 'Alamat wajib diisi.'; }

    if ($old['email'] !== '' && !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Format email tidak valid.';
    }
    if ($old['password'] !== '' && strlen($old['password']) < 6) {
        $errors[] = 'Password minimal 6 karakter (atau kosongkan untuk tetap sama).';
    }

    $noHp = null;
    if ($old['no_hp'] !== '') {
        $noHp = normalize_wa($old['no_hp']);
        if ($noHp === null) {
            $errors[] = 'Nomor WhatsApp tidak valid. Gunakan format 08xx atau 628xx.';
        }
    }

    if ($errors === []) {
        $stmt = db()->prepare('SELECT id, nik, email FROM karyawan WHERE (nik = ? OR email = ?) AND id <> ? LIMIT 1');
        $stmt->execute([$old['nik'], strtolower($old['email']), $id]);
        $dup = $stmt->fetch();
        if ($dup) {
            $errors[] = ($dup['nik'] === $old['nik']) ? 'NIK sudah dipakai karyawan lain.' : 'Email sudah dipakai karyawan lain.';
        }
    }

    if ($errors === []) {
        try {
            if ($old['password'] !== '') {
                $sql = 'UPDATE karyawan SET nik=?, nama=?, jabatan=?, no_hp=?, email=?, alamat=?, password=?, role=?, updated_at=NOW() WHERE id=?';
                $params = [
                    $old['nik'], $old['nama'], $old['jabatan'], $noHp,
                    strtolower($old['email']), $old['alamat'],
                    password_hash($old['password'], PASSWORD_DEFAULT),
                    $old['role'], $id,
                ];
            } else {
                $sql = 'UPDATE karyawan SET nik=?, nama=?, jabatan=?, no_hp=?, email=?, alamat=?, role=?, updated_at=NOW() WHERE id=?';
                $params = [
                    $old['nik'], $old['nama'], $old['jabatan'], $noHp,
                    strtolower($old['email']), $old['alamat'],
                    $old['role'], $id,
                ];
            }
            db()->prepare($sql)->execute($params);

            // Kirim WA pembaruan ke karyawan (data terbaru: jabatan, no. HP, email)
            $pesan = "PEMBARUAN DATA KARYAWAN\n"
                . "Nama: {$old['nama']}\n"
                . "NIK: {$old['nik']}\n"
                . "Jabatan terbaru: {$old['jabatan']}\n"
                . "No. HP terbaru: {$noHp}\n"
                . "Email terbaru: " . strtolower($old['email']);
            kirimWA($noHp, $pesan);

            flash('Data karyawan "' . $old['nama'] . '" berhasil diperbarui.', 'success');
            redirect(url('karyawan/index.php'));
        } catch (PDOException $e) {
            $errors[] = ($e->getCode() === '23000')
                ? 'NIK atau email sudah terdaftar.'
                : 'Gagal memperbarui data. Silakan coba lagi.';
        }
    }
}

$pageTitle  = 'Edit Karyawan';
$activePage = 'karyawan';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <h1>Edit Karyawan</h1>
    <a class="btn btn-secondary" href="<?= e(url('karyawan/index.php')) ?>">Kembali</a>
</div>

<div class="card" style="max-width:720px;">
    <?php if ($errors): ?>
        <div class="alert alert-error">
            <strong>Data belum valid:</strong>
            <ul style="margin:6px 0 0 18px;padding:0;">
                <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('karyawan/edit.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $id ?>">

        <div class="form-row">
            <div class="form-group">
                <label for="nik">NIK *</label>
                <input class="input" type="text" id="nik" name="nik" maxlength="20"
                       value="<?= e($old['nik']) ?>" required>
            </div>
            <div class="form-group">
                <label for="nama">Nama Lengkap *</label>
                <input class="input" type="text" id="nama" name="nama" maxlength="100"
                       value="<?= e($old['nama']) ?>" required>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="jabatan">Jabatan *</label>
                <input class="input" type="text" id="jabatan" name="jabatan" maxlength="100"
                       value="<?= e($old['jabatan']) ?>" required>
            </div>
            <div class="form-group">
                <label for="no_hp">No. WhatsApp *</label>
                <input class="input" type="text" id="no_hp" name="no_hp" maxlength="20"
                       value="<?= e($old['no_hp']) ?>" placeholder="081234567890" required>
                <small class="muted">Format 08xx (otomatis menjadi 628xx).</small>
            </div>
        </div>
        <div class="form-group">
            <label for="email">Email *</label>
            <input class="input" type="email" id="email" name="email" maxlength="100"
                   value="<?= e($old['email']) ?>" required>
        </div>
        <div class="form-group">
            <label for="alamat">Alamat *</label>
            <textarea class="input" id="alamat" name="alamat" rows="3" maxlength="255" required><?= e($old['alamat']) ?></textarea>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="password">Password (opsional)</label>
                <input class="input" type="password" id="password" name="password" autocomplete="new-password">
                <small class="muted">Kosongkan jika tidak ingin mengubah password.</small>
            </div>
            <div class="form-group">
                <label for="role">Role *</label>
                <select class="input" id="role" name="role">
                    <option value="karyawan" <?= $old['role'] === 'karyawan' ? 'selected' : '' ?>>Karyawan</option>
                    <option value="admin" <?= $old['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                </select>
            </div>
        </div>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Simpan Perubahan</button>
            <a class="btn btn-secondary" href="<?= e(url('karyawan/index.php')) ?>">Batal</a>
        </div>
    </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
