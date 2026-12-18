# karyawan-wa

Aplikasi absensi karyawan berbasis **PHP Native + MySQL (XAMPP)** dengan notifikasi
**WhatsApp lewat API Fonnte**. Tanpa framework — hanya CSS biasa.

Fitur: Register, Login/Logout (session), CRUD Karyawan (admin), Absen Masuk/Pulang,
Dashboard Admin, dan Laporan Absensi + Export CSV.

---

## 1. Instalasi

1. **Start Apache & MySQL** dari XAMPP Control Panel.
2. **Import database**
   - Buka `http://localhost/phpmyadmin` → tab *Import* → pilih `database.sql` → Go, **atau**
   - Jalankan: `mysql -u root < database.sql` (di folder `karyawan-wa/`).
   - Database `db_karyawan` berisi tabel `karyawan`, `absensi`, dan 1 akun admin.
3. **Salin konfigurasi**
   ```
   copy config\config.example.php config\config.php
   ```
   Lalu isi `config/config.php`:
   - `FONNTE_TOKEN` — token dari dashboard Fonnte (https://fonnte.com → menu Token).
   - `ADMIN_WA` — nomor WhatsApp admin penerima notifikasi, format `628xxxxxxxxxx`.
   - `APP_URL` — `http://localhost/karyawan-wa` (sesuaikan jika port/path berbeda).
   > `config/config.php` masuk `.gitignore` sehingga token tidak ikut ter-commit.
4. Buka **`http://localhost/karyawan-wa/`** → otomatis diarahkan ke halaman login.

### Struktur file

```
karyawan-wa/
├── config/            database.php, config.php (rahasia), config.example.php
├── api/               fonnte.php (fungsi kirimWA), test_wa.php (uji kirim)
├── auth/              register.php, login.php, logout.php
├── karyawan/          index.php, tambah.php, edit.php, hapus.php   (admin)
├── absensi/           index.php, masuk.php, pulang.php             (karyawan)
├── admin/             index.php (dashboard), absensi.php (rekap hari ini), laporan.php
├── includes/          helpers.php (CSRF, escape, validasi), header.php, footer.php
├── assets/            style.css
├── logs/              fonnte.log (dibuat otomatis, tidak ikut di-commit)
├── database.sql
├── index.php
├── .gitignore
└── README.md
```

> Catatan: `config/layout.php` adalah sisa percobaan lama dan **tidak dipakai** oleh
> versi ini (silakan dihapus bila tidak diperlukan).

### Uji kirim WhatsApp

Buka `http://localhost/karyawan-wa/api/test_wa.php`, isi nomor (format `08xx` atau
`628xx`) dan pesan → Kirim. Hasil response Fonnte ditampilkan; detail log ada di
`logs/fonnte.log`. Jika token belum diisi, pesan **tidak** membuat aplikasi crash —
hanya dicatat ke log dan muncul status GAGAL.

---

## 2. Akun admin awal

| Field    | Value                          |
|----------|--------------------------------|
| Email    | `admin@karyawan-wa.local`      |
| Password | `admin123`                     |
| NIK      | `198001011980010101`           |
| Role     | admin                          |

> Ganti password admin setelah pertama kali login (menu Karyawan → Edit).

---

## 3. Catatan perilaku

- **Zona waktu** aplikasi: `Asia/Jakarta` (diatur di `config/config.php`).
- **Status absensi**: masuk sebelum/equal `07:00` → **Tepat Waktu**, `07:01` dst → **Terlambat** (batas bisa diubah lewat `JAM_BATAS_TERLAMBAT`).
- **Nomor WA** dinormalisasi: `08xx` → `628xx`, `8xx` → `628xx`, `+62 8xx` → `628xx`.
- **Password** disimpan dengan `password_hash()` (bcrypt); token/password tidak pernah ditampilkan.
- **Semua query** memakai prepared statement PDO; semua output di-escape `htmlspecialchars`.
- **Edit & hapus** hanya method **POST** + token **CSRF**; hapus memakai konfirmasi dialog,
  urutannya: ambil data → kirim WA → `DELETE`.
- **Notifikasi WA** dikirim ke karyawan dan/atau admin untuk: registrasi, pembaruan data,
  penghapusan, absen masuk (termasuk ke admin), dan absen pulang (termasuk ke admin).
  Kegagalan kirim WA dicatat di `logs/fonnte.log` tanpa menggagalkan operasi utama.

---

## 4. Tabel pengujian

| No | Skenario | Langkah | Hasil yang diharapkan |
|----|----------|---------|------------------------|
| 1 | Register valid | Isi semua field dengan NIK/email/nomor WA baru, password ≥ 6 char, konfirmasi sama → Daftar | Berhasil → redirect login; WA "REGISTRASI BERHASIL" ke karyawan + "KARYAWAN BARU TERDAFTAR" ke admin |
| 2 | Register field kosong | Kosongkan 1 field (mis. Jabatan) → Daftar | Ditolak: "Jabatan wajib diisi." — data tidak tersimpan |
| 3 | Register password beda | Isi password `rahasia123`, konfirmasi `rahasia999` | Ditolak: "Password dan konfirmasi password tidak sama." |
| 4 | Register NIK duplikat | Pakai NIK akun admin (`198001011980010101`) | Ditolak: "NIK sudah terdaftar." |
| 5 | Register email duplikat | Pakai `admin@karyawan-wa.local` | Ditolak: "Email sudah terdaftar." |
| 6 | Normalisasi nomor WA | Isi No. WA `081234567890` saat register | Tersimpan sebagai `6281234567890` di tabel `karyawan` |
| 7 | Nomor WA tidak valid | Isi No. WA `abc123` atau `12345` | Ditolak: "Nomor WhatsApp tidak valid." |
| 8 | Login password salah | Email benar + password salah | Ditolak: "Email atau password salah." |
| 9 | Login sukses | Login `admin@karyawan-wa.local` / `admin123` | Masuk sebagai admin → `/admin/index.php`; login karyawan → `/absensi/index.php` |
| 10 | Proteksi halaman admin | Login sebagai karyawan, akses `http://localhost/karyawan-wa/karyawan/index.php` | Ditolak (HTTP 403) — hanya admin yang boleh CRUD |
| 11 | Tambah karyawan | Admin → Karyawan → **+ Tambah Karyawan** → isi lengkap → Simpan | Baris baru muncul di tabel dengan No, NIK, Nama, Jabatan, No. WA, Aksi |
| 12 | Edit karyawan | Admin → Edit salah satu karyawan → ubah jabatan & no. HP → Simpan | Data berubah di tabel; WA "PEMBARUAN DATA KARYAWAN" (jabatan, no. HP, email terbaru) terkirim ke karyawan |
| 13 | Hapus karyawan | Admin → Hapus → konfirmasi dialog "OK" | Urutan benar: data diambil → WA "DATA KARYAWAN DIHAPUS" terkirim → baris terhapus dari tabel |
| 14 | Absen masuk 2× | Karyawan → **ABSEN MASUK** → setelah berhasil, klik lagi / akses ulang `masuk.php` | Kedua kali ditolak: "Anda sudah melakukan absen masuk hari ini." (UNIQUE `id_karyawan`+`tanggal`) |
| 15 | Absen pulang sebelum masuk | Karyawan yang belum absen masuk → paksa POST `absensi/pulang.php` | Ditolak: "Anda belum absen masuk hari ini." — `jam_pulang` tetap kosong |

**Tambahan (opsional):**

| No | Skenario | Hasil yang diharapkan |
|----|----------|------------------------|
| 16 | Absen pulang normal | Setelah absen masuk → **ABSEN PULANG**: `jam_pulang` terisi; WA "ABSENSI PULANG" (nama, NIK, tanggal, jam masuk, jam pulang, status) ke karyawan + notifikasi ke admin |
| 17 | Absen masuk terlambat | Absen masuk pukul 07:01–08:00 → status **Terlambat**; sebelum 07:00 → **Tepat Waktu**; admin menerima notifikasi |
| 18 | Token CSRF hilang | Ubah form hapus/edit: buang field `csrf_token` → 403 "Token CSRF tidak valid." |
| 19 | Laporan filter tanggal | Admin → Laporan → pilih tanggal → Tampilkan; hanya baris tanggal itu yang muncul; tombol **Export CSV** mengunduh file yang bisa dibuka di Excel |
| 20 | Token Fonnte kosong | Set `FONNTE_TOKEN` ke placeholder → operasi CRUD/absensi tetap sukses, WA status GAGAL tercatat di `logs/fonnte.log` |

---

## 5. Keamanan

- Prepared statement (PDO) untuk **semua** query.
- Escape output dengan `htmlspecialchars()` (`e()`).
- Validasi input di sisi server (wajib isi, format email, duplikasi NIK/email, normalisasi & validasi nomor WA).
- Password di-hash (`password_hash` / `password_verify`); password & token tidak pernah ditampilkan.
- Edit/hapus hanya **POST** + **token CSRF** (`csrf_verify()`).
- Session diregenerasi saat login (`session_regenerate_id`).
# karyawan_wa
