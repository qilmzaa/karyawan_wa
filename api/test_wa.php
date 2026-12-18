<?php
/**
 * Halaman uji pengiriman WhatsApp (satu pesan percobaan).
 * Akses: http://localhost/karyawan-wa/api/test_wa.php
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/fonnte.php';

$result = null;
$nomor  = '';
$pesan  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $nomor = trim($_POST['nomor'] ?? '');
    $pesan = trim($_POST['pesan'] ?? '');

    if ($pesan === '') {
        flash('Pesan tidak boleh kosong.', 'error');
    } else {
        $target = normalize_wa($nomor);
        if ($target === null) {
            flash('Nomor tidak valid. Gunakan format 08xx atau 628xx.', 'error');
        } else {
            $result = kirimWA($target, $pesan);
            if ($result['success']) {
                flash('Pesan berhasil dikirim ke ' . $target . '.', 'success');
            } else {
                flash('Pesan GAGAL dikirim. Lihat logs/fonnte.log untuk detail.', 'error');
            }
            $nomor = $target;
        }
    }
}

$pageTitle = 'Uji Kirim WhatsApp';
$activePage = '';
require __DIR__ . '/../includes/header.php';
?>
<div class="card" style="max-width:640px;margin:0 auto;">
    <h1>Uji Kirim WhatsApp (Fonnte)</h1>
    <p class="muted">Kirim satu pesan percobaan. Token tidak pernah ditampilkan di halaman ini.</p>

    <form method="post" action="<?= e(url('api/test_wa.php')) ?>">
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="nomor">Nomor Tujuan</label>
            <input class="input" type="text" id="nomor" name="nomor"
                   value="<?= e($nomor) ?>" placeholder="081234567890 atau 6281234567890" required>
        </div>
        <div class="form-group">
            <label for="pesan">Pesan</label>
            <textarea class="input" id="pesan" name="pesan" rows="4" required
                      placeholder="Halo, ini pesan uji dari aplikasi karyawan-wa."><?= e($pesan) ?></textarea>
        </div>
        <button class="btn btn-primary" type="submit">Kirim Pesan</button>
        <a class="btn btn-secondary" href="<?= e(url('index.php')) ?>">Kembali</a>
    </form>
</div>

<?php if ($result !== null): ?>
<div class="card" style="max-width:640px;margin:20px auto 0;">
    <h2>Hasil Response</h2>
    <p>
        Status:
        <?php if ($result['success']): ?>
            <span class="badge badge-green">BERHASIL</span>
        <?php else: ?>
            <span class="badge badge-red">GAGAL</span>
        <?php endif; ?>
    </p>
    <pre class="code-block"><?= e($result['response']) ?></pre>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
