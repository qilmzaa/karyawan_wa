<?php
/**
 * Contoh konfigurasi aplikasi karyawan-wa.
 * Salin file ini menjadi config.php lalu isi nilainya:
 *   copy config.example.php config.php
 * File config.php tidak ikut di-commit (lihat .gitignore).
 */

// Umum
define('APP_NAME', 'Karyawan WA');
define('APP_URL', 'http://localhost/karyawan-wa'); // tanpa slash di akhir
define('APP_TIMEZONE', 'Asia/Jakarta');

// API Fonnte — isi dengan token asli dari https://fonnte.com (menu Token)
define('FONNTE_TOKEN', 'ISI_TOKEN_FONNTE_ANDA');

// Nomor WhatsApp admin penerima notifikasi, format 628xx
define('ADMIN_WA', '628xxxxxxxxxx');

// Batas jam masuk untuk status Terlambat
define('JAM_BATAS_TERLAMBAT', '07:00');
