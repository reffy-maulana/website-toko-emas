# Panduan upload Hostinger Single

## 1. Siapkan paket

Di Laragon, pada folder proyek, jalankan `npm run build` lalu
`python deploy/hostinger-single/build-package.py`. Hasilnya dua ZIP di
`storage/app/private`: `laravel-*.zip` dan `public_html-*.zip`. Paket ini
tidak berisi `.env`, dump SQL, foto atau bukti transaksi yang sudah ada.
Pastikan PHP dan ekstensi komputer untuk Composer sesuai dengan server.

## 2. Upload

1. Buka hPanel → website `anara-gold.shop` → File Manager.
2. Buka folder `domains/anara-gold.shop` lalu buat folder `laravel` sejajar
   dengan `public_html`.
3. Upload `laravel-*.zip` ke folder `laravel`, lalu extract di sana. Pastikan
   file `artisan` dan folder `vendor` berada langsung di dalam folder itu.
4. Upload `public_html-*.zip` ke `public_html`, lalu extract di sana. Pastikan
   `index.php`, `.htaccess`, `build`, dan `storage/.htaccess` berada di lokasi
   tersebut. File tersembunyi harus ditampilkan agar `.htaccess` terlihat.
5. Hapus kedua ZIP dari server setelah memastikan hasil extract lengkap.
   Periksa file lama sebelum menimpa atau menghapusnya.

## 3. Konfigurasi

Di folder `laravel`, salin `.env.example` menjadi `.env`, lalu edit:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://anara-gold.shop
APP_KEY=ISI_APP_KEY
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=u282642898_gold_shop
DB_USERNAME=u282642898_anara
DB_PASSWORD=ISI_PASSWORD_DATABASE
SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync
PUBLIC_UPLOADS_IN_WEBROOT=true
```

Gunakan APP_KEY lama jika database mengandung data Laravel yang terenkripsi.
Jika tidak, buat key baru di terminal lokal dengan `php artisan key:generate
--show`. Masukkan secara privat, tanpa mengirim key atau password di chat.
Pastikan `laravel/storage`, `laravel/bootstrap/cache`, dan
`public_html/storage` dapat ditulis oleh PHP.

## 4. Foto dan data lama

Database di hosting sudah diimpor, jangan impor ulang atau seed tanpa rencana.
Jika ada foto/logo lama, salin isi folder `storage/app/public` lokal ke
`public_html/storage`, pertahankan struktur subfoldernya dan `.htaccess`.
Bukti buyback privat disalin secara terpisah ke `laravel/storage/app/private`.
SQL tidak menyimpan file tersebut. Simpan cadangan database, foto dan key.

## 5. Periksa sebelum digunakan

Aktifkan HTTPS dan verifikasi domain. Buka situs, masuk dengan akun dari
database hasil impor, lalu cek halaman dan tindakan Livewire, foto, logo,
laporan, cetak, dan transaksi uji. Uji juga `.env` dan source tidak dapat
diakses publik, file non-gambar dalam `/storage/` ditolak, dan bukti buyback
tidak dapat diakses tanpa izin. Hentikan penggunaan jika perlindungan gagal.

Migrasi database tidak dijalankan pada proses ini. Bandingkan tabel `migrations`
di phpMyAdmin dengan `database/migrations`; migrasi yang belum ada membutuhkan
cara menjalankan Artisan pada server atau proses deployment yang sesuai.
Fitur backup aplikasi memerlukan `mysqldump` dan izin menjalankannya di server.
Jika error, periksa `laravel/storage/logs` tanpa mengaktifkan APP_DEBUG.
