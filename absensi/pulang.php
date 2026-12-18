<?php
/**
 * Absen PULANG — method POST + CSRF.
 * Tolak jika belum absen masuk atau sudah pulang; simpan jam pulang; kirim WA.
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
$jamPulang = date('H:i:s');

$stmt = db()->prepare('SELECT id, jam_masuk, jam_pulang FROM absensi WHERE id_karyawan = ? AND tanggal = ?');
$stmt->execute([$karyawan['id'], $tanggal]);
$absen = $stmt->fetch();

if (!$absen) {
    flash('Anda belum absen masuk hari ini. Silakan absen masuk terlebih dahulu.', 'error');
    redirect(url('absensi/index.php'));
}

if ($absen['jam_pulang'] !== null) {
    flash('Anda sudah melakukan absen pulang hari ini (pukul ' . substr($absen['jam_pulang'], 0, 5) . ').', 'error');
    redirect(url('absensi/index.php'));
}

try {
    db()->prepare('UPDATE absensi SET jam_pulang = ? WHERE id = ?')
        ->execute([$jamPulang, $absen['id']]);
} catch (PDOException $e) {
    flash('Gagal menyimpan absen pulang. Silakan coba lagi.', 'error');
    redirect(url('absensi/index.php'));
}

$status      = status_absensi($absen['jam_masuk']);
$tanggalTxt  = date('d-m-Y', strtotime($tanggal));
$jamMasukTxt = substr($absen['jam_masuk'], 0, 5);
$jamPulangTxt = substr($jamPulang, 0, 5);

// WA ke karyawan
$pesanKaryawan = "ABSENSI PULANG\n"
    . "Nama: {$karyawan['nama']}\n"
    . "NIK: {$karyawan['nik']}\n"
    . "Tanggal: {$tanggalTxt}\n"
    . "Jam Masuk: {$jamMasukTxt}\n"
    . "Jam Pulang: {$jamPulangTxt}\n"
    . "Status: {$status}";
kirimWA($karyawan['no_hp'], $pesanKaryawan);

// WA notifikasi ke admin
$pesanAdmin = "NOTIFIKASI ABSENSI PULANG\n"
    . "Nama: {$karyawan['nama']}\n"
    . "NIK: {$karyawan['nik']}\n"
    . "Tanggal: {$tanggalTxt}\n"
    . "Jam Masuk: {$jamMasukTxt}\n"
    . "Jam Pulang: {$jamPulangTxt}\n"
    . "Status: {$status}";
kirimWA(ADMIN_WA, $pesanAdmin);

flash('Absen pulang berhasil pada pukul ' . $jamPulangTxt . '.', 'success');
redirect(url('absensi/index.php'));
