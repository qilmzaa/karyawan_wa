<?php
/**
 * Hapus karyawan (khusus admin).
 * URUTAN WAJIB: POST + CSRF -> ambil data -> kirim WA -> DELETE.
 * Hanya menerima method POST (link GET tidak akan menghapus apa pun).
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../api/fonnte.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    flash('Permintaan tidak valid. Gunakan tombol Hapus di tabel.', 'error');
    redirect(url('karyawan/index.php'));
}

csrf_verify();

$id = (int) ($_POST['id'] ?? 0);
if ($id <= 0) {
    flash('ID karyawan tidak valid.', 'error');
    redirect(url('karyawan/index.php'));
}

// 1) Ambil data dulu (sebelum dihapus)
$stmt = db()->prepare('SELECT id, nik, nama, jabatan, no_hp FROM karyawan WHERE id = ?');
$stmt->execute([$id]);
$karyawan = $stmt->fetch();

if (!$karyawan) {
    flash('Data karyawan tidak ditemukan.', 'error');
    redirect(url('karyawan/index.php'));
}

// 2) Kirim WA penghapusan (ke karyawan + admin)
$pesan = "DATA KARYAWAN DIHAPUS\n"
    . "Nama: {$karyawan['nama']}\n"
    . "NIK: {$karyawan['nik']}\n"
    . "Jabatan: {$karyawan['jabatan']}\n"
    . "No. HP: {$karyawan['no_hp']}\n"
    . "Data Anda telah dihapus dari sistem " . APP_NAME . ".";
kirimWA($karyawan['no_hp'], $pesan);
kirimWA(ADMIN_WA, "PENGHAPUSAN KARYAWAN\nNama: {$karyawan['nama']}\nNIK: {$karyawan['nik']}");

// 3) Baru hapus dari database
try {
    db()->prepare('DELETE FROM karyawan WHERE id = ?')->execute([$id]);
    flash('Karyawan "' . $karyawan['nama'] . '" berhasil dihapus.', 'success');
} catch (PDOException $e) {
    flash('Gagal menghapus data karyawan.', 'error');
}

redirect(url('karyawan/index.php'));
