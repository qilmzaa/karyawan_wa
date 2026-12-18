<?php
/**
 * Absen MASUK — method POST + CSRF.
 * Tolak jika sudah absen hari ini; simpan jam masuk + status; kirim WA.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../api/fonnte.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    flash('Permintaan tidak valid.', 'error');
    redirect(url('absensi/index.php'));
}

csrf_verify();

$user = current_user();

$stmt = db()->prepare('SELECT id, nik, nama, jabatan, no_hp FROM karyawan WHERE id = ?');
$stmt->execute([$user['id']]);
$karyawan = $stmt->fetch();

if (!$karyawan) {
    flash('Akun Anda tidak ditemukan.', 'error');
    redirect(url('absensi/index.php'));
}

$tanggal = date('Y-m-d');
$jamMasuk = date('H:i:s');

// Cek apakah sudah absen hari ini
$stmt = db()->prepare('SELECT id, jam_masuk, jam_pulang FROM absensi WHERE id_karyawan = ? AND tanggal = ?');
$stmt->execute([$karyawan['id'], $tanggal]);
$ada = $stmt->fetch();

if ($ada) {
    flash('Anda sudah melakukan absen masuk hari ini (pukul ' . substr($ada['jam_masuk'], 0, 5) . ').', 'error');
    redirect(url('absensi/index.php'));
}

$status = status_absensi($jamMasuk); // Tepat Waktu / Terlambat

try {
    db()->prepare(
        'INSERT INTO absensi (id_karyawan, tanggal, jam_masuk, jam_pulang, status)
         VALUES (?, ?, ?, NULL, ?)'
    )->execute([$karyawan['id'], $tanggal, $jamMasuk, $status]);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        flash('Anda sudah melakukan absen masuk hari ini.', 'error');
    } else {
        flash('Gagal menyimpan absen. Silakan coba lagi.', 'error');
    }
    redirect(url('absensi/index.php'));
}

// Kirim WA ke karyawan
$pesanKaryawan = "ABSENSI MASUK\n"
    . "Nama: {$karyawan['nama']}\n"
    . "NIK: {$karyawan['nik']}\n"
    . "Tanggal: " . date('d-m-Y', strtotime($tanggal)) . "\n"
    . "Jam: " . substr($jamMasuk, 0, 5) . "\n"
    . "Status: {$status}";
kirimWA($karyawan['no_hp'], $pesanKaryawan);

// Kirim WA notifikasi ke admin (masuk / terlambat)
$pesanAdmin = "NOTIFIKASI ABSENSI MASUK\n"
    . "Nama: {$karyawan['nama']}\n"
    . "NIK: {$karyawan['nik']}\n"
    . "Tanggal: " . date('d-m-Y', strtotime($tanggal)) . "\n"
    . "Jam: " . substr($jamMasuk, 0, 5) . "\n"
    . "Status: {$status}";
kirimWA(ADMIN_WA, $pesanAdmin);

flash(
    'Absen masuk berhasil pada pukul ' . substr($jamMasuk, 0, 5) . ' — status: ' . $status . '.',
    'success'
);
redirect(url('absensi/index.php'));
