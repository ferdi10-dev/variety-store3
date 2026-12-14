<?php
/* Salin file ini menjadi config.php (config.php tidak ikut GitHub).
   Semua baris bersifat opsional. */

// Password admin AWAL. Hanya dipakai saat database dibuat pertama kali.
// Jika dikosongkan, passwordnya "admin123" -> segera ganti lewat Dashboard > Integrasi.
define('ADMIN_PASSWORD', 'ganti-dengan-password-kuat');

// Zona waktu pencatatan pesanan: Asia/Jakarta (WIB), Asia/Makassar (WITA), Asia/Jayapura (WIT)
define('TIMEZONE', 'Asia/Makassar');

// Kunci penanda token login. Biarkan kosong agar dibuat otomatis dan disimpan di database.
// define('SECRET_KEY', '');
