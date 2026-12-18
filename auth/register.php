<?php
/**
 * Register karyawan baru.
 * Validasi server-side, password_hash(), normalisasi nomor WA,
 * lalu kirim WA ke karyawan baru dan ke admin.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../api/fonnte.php';

$errors = [];
$old = [
    'nik' => '', 'nama' => '', 'jabatan' => '', 'no_hp' => '',
    'email' => '', 'alamat' => '', 'password' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    foreach ($old as $k => $v) {
        $old[$k] = trim($_POST[$k] ?? '');
    }
    $konfirmasi = trim($_POST['konfirmasi_password'] ?? '');

    // 1. Semua wajib diisi
    if ($old['nik'] === '')      { $errors[] = 'NIK wajib diisi.'; }
    if ($old['nama'] === '')     { $errors[] = 'Nama wajib diisi.'; }
    if ($old['jabatan'] === '')  { $errors[] = 'Jabatan wajib diisi.'; }
    if ($old['no_hp'] === '')    { $errors[] = 'No. WhatsApp wajib diisi.'; }
    if ($old['email'] === '')    { $errors[] = 'Email wajib diisi.'; }
    if ($old['alamat'] === '')   { $errors[] = 'Alamat wajib diisi.'; }
    if ($old['password'] === '') { $errors[] = 'Password wajib diisi.'; }
    if ($konfirmasi === '')      { $errors[] = 'Konfirmasi password wajib diisi.'; }

    // 2. Format email
    if ($old['email'] !== '' && !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Format email tidak valid.';
    }

    // 3. Password sama & minimal 6 karakter
    if ($old['password'] !== '' && strlen($old['password']) < 6) {
        $errors[] = 'Password minimal 6 karakter.';
    }
    if ($old['password'] !== $konfirmasi) {
        $errors[] = 'Password dan konfirmasi password tidak sama.';
    }

    // 4. Normalisasi & validasi nomor WhatsApp (08xx -> 628xx)
    $noHp = null;
    if ($old['no_hp'] !== '') {
        $noHp = normalize_wa($old['no_hp']);
        if ($noHp === null) {
            $errors[] = 'Nomor WhatsApp tidak valid. Gunakan format 08xx atau 628xx.';
        }
    }

    // 5. Cek duplikasi NIK & email
    if ($errors === []) {
        $stmt = db()->prepare('SELECT COUNT(*) FROM karyawan WHERE nik = ? OR email = ?');
        $stmt->execute([$old['nik'], strtolower($old['email'])]);
        if ((int) $stmt->fetchColumn() > 0) {
            $stmt2 = db()->prepare('SELECT nik, email FROM karyawan WHERE nik = ? OR email = ? LIMIT 1');
            $stmt2->execute([$old['nik'], strtolower($old['email'])]);
            $dup = $stmt2->fetch();
            if ($dup && $dup['nik'] === $old['nik']) {
                $errors[] = 'NIK sudah terdaftar.';
            } else {
                $errors[] = 'Email sudah terdaftar.';
            }
        }
    }

    // 6. Simpan
    if ($errors === []) {
        try {
            $sql = 'INSERT INTO karyawan (nik, nama, jabatan, no_hp, email, alamat, password, role)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)';
            db()->prepare($sql)->execute([
                $old['nik'],
                $old['nama'],
                $old['jabatan'],
                $noHp,
                strtolower($old['email']),
                $old['alamat'],
                password_hash($old['password'], PASSWORD_DEFAULT),
                'karyawan',
            ]);

            // 7. Kirim WA: ke karyawan baru, lalu ke admin
            $pesanKaryawan = "REGISTRASI BERHASIL\n"
                . "Nama: {$old['nama']}\n"
                . "NIK: {$old['nik']}\n"
                . "Jabatan: {$old['jabatan']}\n"
                . "No. HP: {$noHp}\n"
                . "Akun Anda telah terdaftar di aplikasi " . APP_NAME . ". Silakan login.";
            kirimWA($noHp, $pesanKaryawan);

            $pesanAdmin = "KARYAWAN BARU TERDAFTAR\n"
                . "Nama: {$old['nama']}\n"
                . "NIK: {$old['nik']}\n"
                . "Jabatan: {$old['jabatan']}\n"
                . "No. HP: {$noHp}";
            kirimWA(ADMIN_WA, $pesanAdmin);

            flash('Registrasi berhasil! Silakan login dengan akun Anda.', 'success');
            redirect(url('auth/login.php'));
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errors[] = 'NIK atau email sudah terdaftar.';
            } else {
                $errors[] = 'Gagal menyimpan data. Silakan coba lagi.';
            }
        }
    }
}

$pageTitle  = 'Register';
$activePage = 'register';
require __DIR__ . '/../includes/header.php';
?>
<div class="auth-wrap">
    <div class="card">
        <h1 class="auth-title">Register Karyawan</h1>
        <p class="auth-sub muted">Buat akun baru untuk karyawan.</p>

        <?php if ($errors): ?>
            <div class="alert alert-error">
                <strong>Data belum valid:</strong>
                <ul style="margin:6px 0 0 18px;padding:0;">
                    <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('auth/register.php')) ?>">
            <?= csrf_field() ?>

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
            <div class="form-group">
                <label for="jabatan">Jabatan *</label>
                <input class="input" type="text" id="jabatan" name="jabatan" maxlength="100"
                       value="<?= e($old['jabatan']) ?>" required>
            </div>
            <div class="form-group">
                <label for="no_hp">No. WhatsApp *</label>
                <input class="input" type="text" id="no_hp" name="no_hp" maxlength="20"
                       value="<?= e($old['no_hp']) ?>" placeholder="081234567890" required>
                <small class="muted">Format 08xx (otomatis diubah menjadi 628xx).</small>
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
                    <label for="password">Password *</label>
                    <input class="input" type="password" id="password" name="password" minlength="6" required>
                </div>
                <div class="form-group">
                    <label for="konfirmasi_password">Konfirmasi Password *</label>
                    <input class="input" type="password" id="konfirmasi_password" name="konfirmasi_password" minlength="6" required>
                </div>
            </div>

            <button class="btn btn-primary btn-block" type="submit">Daftar</button>
        </form>

        <p class="auth-foot">Sudah punya akun? <a href="<?= e(url('auth/login.php')) ?>">Login di sini</a></p>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
