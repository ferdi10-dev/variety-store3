# Variety Store (versi PHP)

Website penjualan online UMKM: katalog produk, pesanan lewat WhatsApp, scan barcode cek harga,
dan dashboard admin (statistik, grafik, upload foto, laporan bulanan, nota PDF, ekspor CSV).

Versi ini adalah hasil konversi dari Flask (Python) ke **PHP 8 + SQLite**. Tampilan dan fitur sama;
yang berubah hanya backend-nya.

## ⚠️ Baca dulu: GitHub tidak bisa menjalankan PHP

GitHub hanya **menyimpan** kode (repository). **GitHub Pages / Netlify / Vercel hanya untuk situs statis**
dan tidak menjalankan PHP, jadi website ini tidak akan hidup di sana.

Alurnya: **simpan kode di GitHub, lalu pasang di hosting PHP.**

| Pilihan hosting | Catatan |
|---|---|
| Hosting PHP biasa / cPanel (Niagahoster, Hostinger, IDwebhost, dll.) | Paling mudah. Upload lewat File Manager/FTP, atau cPanel → *Git Version Control* untuk menarik langsung dari GitHub. |
| Hosting gratis PHP (mis. InfinityFree) | Cukup untuk uji coba. Upload lewat File Manager/FTP. |
| VPS (Apache/Nginx + PHP) | Bebas, perlu pengaturan sendiri. |

**Hindari** platform dengan penyimpanan sementara (Render/Railway/Heroku gratis, dll.): database SQLite
dan foto upload akan **hilang** setiap kali aplikasi restart atau deploy ulang.

Kebutuhan server: **PHP 8.0+** dengan ekstensi `pdo_sqlite` (aktif di hampir semua hosting) dan Apache
dengan `.htaccess` (untuk Nginx lihat bagian bawah).

## Cara memasang

### 1. Simpan ke GitHub

```bash
git init
git add .
git commit -m "Variety Store versi PHP"
git branch -M main
git remote add origin https://github.com/USERNAME/variety-store.git
git push -u origin main
```

> Berkas `database/seed.sql` berisi data toko Anda (nama, alamat, nomor WhatsApp, email) yang memang
> tampil di website. Bila tidak ingin terlihat publik, buat repositori **Private**.
> File database `.db` dan `config.php` **tidak** ikut ter-upload (sudah masuk `.gitignore`).

### 2. Pasang di hosting

Upload seluruh isi folder ini ke `public_html` (atau subfolder, mis. `public_html/toko`).
Semua path otomatis menyesuaikan folder pemasangan.

### 3. Buka website

Saat pertama kali dibuka, database **dibuat otomatis** dari `database/schema.sql` + `database/seed.sql`
(61 produk, 6 kategori, pengaturan toko). Pastikan folder `database/` dan `static/uploads/`
dapat ditulis oleh PHP (permission 755, atau 775 bila perlu).

### 4. Login admin dan ganti password

Klik tombol **Admin**. Password awal: **`admin123`** → segera ganti di *Dashboard → Integrasi → Ganti Password*.

Lebih aman: sebelum membuka website pertama kali, salin `config.example.php` menjadi `config.php`
dan isi `ADMIN_PASSWORD`. Password itu yang dipakai saat database dibuat.

## Konfigurasi (opsional)

`config.php` (tidak ikut GitHub) atau environment variable:

| Nama | Fungsi | Bawaan |
|---|---|---|
| `ADMIN_PASSWORD` | Password admin awal (hanya saat database dibuat) | `admin123` |
| `TIMEZONE` | Zona waktu pencatatan pesanan | `Asia/Makassar` |
| `SECRET_KEY` | Kunci token login | dibuat otomatis di database |

## Struktur proyek

```
variety-store-php/
├── index.php            Halaman utama
├── api/
│   ├── index.php        Seluruh endpoint API
│   └── .htaccess        Mengarahkan /api/... ke index.php
├── app/bootstrap.php    Koneksi database, instalasi otomatis, token login
├── database/
│   ├── schema.sql       Struktur tabel
│   └── seed.sql         Data awal (dimuat otomatis sekali)
│                        (variety_store.db dibuat otomatis, tidak ikut GitHub)
├── static/
│   ├── css/  js/        Tampilan & skrip halaman (tidak berubah dari versi Flask)
│   └── uploads/         Foto produk
├── tools/
│   ├── reset-password.php   Atur ulang password admin (hanya lewat terminal)
│   └── dev-router.php       Untuk menjalankan di komputer sendiri
├── config.example.php
└── .htaccess
```

## Menjalankan di komputer sendiri

```bash
php -S localhost:8000 tools/dev-router.php
```

Buka http://localhost:8000 (butuh internet untuk font, ikon, Chart.js, dan jsPDF dari CDN).

## Lupa password admin

Lewat terminal/SSH di folder proyek:

```bash
php tools/reset-password.php PASSWORD_BARU
```

Jika hosting tidak punya terminal: hapus file `database/variety_store.db` untuk membuat ulang dari
data awal (**pesanan dan perubahan produk akan hilang**, jadi cadangkan dulu).

## Cadangan data

Salin dua hal ini secara berkala: `database/variety_store.db` dan folder `static/uploads/`.

## API

| Method | Endpoint | Akses |
|---|---|---|
| GET | `/api/products`, `/api/categories`, `/api/settings` | publik |
| GET | `/api/products/barcode/<kode>` | publik |
| POST | `/api/orders` | publik |
| POST | `/api/login` | publik |
| POST / DELETE | `/api/products`, `/api/products/<id>` | admin |
| PATCH | `/api/orders/<id>/status` | admin |
| GET | `/api/stats`, `/api/report?month=YYYY-MM`, `/api/report.csv?month=YYYY-MM` | admin |
| PUT | `/api/settings`, `/api/password` | admin |

Admin memakai header `Authorization: Bearer <token>` dari `/api/login` (berlaku 8 jam).
Setelah 5 kali salah password, login dikunci 1 menit.

## Keamanan

- Pasang **HTTPS** (gratis lewat Let's Encrypt di sebagian besar hosting).
- Ganti password bawaan sebelum website dibuka untuk umum.
- `.htaccess` memblokir akses browser ke folder `app/`, `database/`, `tools/`, file `.db`, dan `.sql`.
  Setelah pemasangan, coba buka `https://domainanda.com/database/variety_store.db`: harus **Forbidden**.
  Jika file terunduh, hosting Anda tidak membaca `.htaccess`; pindahkan database ke luar folder web atau
  atur aturan blokir di server.
- Foto upload divalidasi dari isi file (bukan sekadar ekstensi), maks. 5 MB, dan skrip PHP diblokir
  dari folder `static/uploads/`.

## Nginx (bila bukan Apache)

`.htaccess` tidak dibaca Nginx. Tambahkan aturan setara:

```nginx
location /api/ { try_files $uri /api/index.php?$query_string; }
location ~ ^/(app|database|tools)/ { deny all; }
location ~* \.(db|sqlite3?|sql)$ { deny all; }
location ~* ^/static/uploads/.*\.php$ { deny all; }
location = /config.php { deny all; }
```

## Masalah umum

| Gejala | Penyebab / solusi |
|---|---|
| "Database tidak dapat dibuka" | Folder `database/` belum dapat ditulis PHP (ubah permission), atau ekstensi `pdo_sqlite` belum aktif. |
| Produk tidak muncul / "Endpoint tidak ditemukan" | `api/.htaccess` tidak terbaca (mod_rewrite mati). Aktifkan mod_rewrite atau gunakan aturan Nginx di atas. |
| Upload foto gagal | Batas unggah PHP hosting terlalu kecil. Naikkan `upload_max_filesize` dan `post_max_size` ke ≥ 6M di pengaturan PHP hosting. |
| Selalu diminta login ulang | Jam server bermasalah, atau hosting membuang header `Authorization` (sudah ada cadangan `X-Auth-Token`; pastikan `static/js/api.js` terbaru ter-upload). |
| Foto produk tidak tampil setelah dipindah | Pastikan folder `static/uploads/` ikut ter-upload. |
