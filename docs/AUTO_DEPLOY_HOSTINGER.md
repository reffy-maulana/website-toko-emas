# Auto-deploy ke Hostinger Single

Workflow `.github/workflows/deploy-hostinger.yml` membangun dan menguji kode
setiap push ke `main`, lalu mengunggah dua paket lewat FTPS dengan verifikasi
sertifikat. Workflow ini baru berfungsi setelah pemasangan manual awal dan
konfigurasi GitHub di bawah. Workflow tidak mengirim SQL, `.env`, isi
`laravel/storage`, foto di `public_html/storage`, dan tidak menghapus file
server yang sudah tidak ada di repository.

## Prasyarat

1. Selesaikan dan uji pemasangan awal di `PANDUAN_HOSTINGER_SINGLE.md`.
   Pastikan `.env`, `laravel/artisan`, `public_html/index.php`, dan
   `public_html/storage/.htaccess` sudah ada dan terbaca akun FTP. Pastikan
   `laravel/bootstrap/cache/config.php` tidak ada; konfigurasi cache tidak
   diperbarui oleh workflow dan dapat membuat aplikasi membaca nilai lama.
2. Minta Hostinger hostname FTPS yang cocok dengan sertifikat dan bisa diakses
   akun FTP. `ftp.anara-gold.shop` merespons TLS, tetapi saat diuji nama
   sertifikatnya tidak cocok. Jangan menonaktifkan pemeriksaan sertifikat dan
   jangan memakai FTP tanpa enkripsi. Pastikan akun FTP dapat menulis ke kedua
   folder `laravel` dan `public_html`; lokasi awal atau pembatasan akun FTP
   dapat berbeda dari path File Manager.
3. Pastikan migrasi database saat ini sudah sesuai dengan commit yang akan
   dipasang. Migrasi tidak dijalankan otomatis dan deployment pertama akan
   berhenti sampai commit tersebut ditandai telah diperiksa.

## Pengaturan GitHub

Di repository GitHub buka **Settings → Secrets and variables → Actions**.
Buat repository secrets:

- `HOSTINGER_FTPS_HOST`: hostname FTPS yang valid, tanpa `ftp://` atau port.
- `HOSTINGER_FTPS_USERNAME`: username akun FTP.
- `HOSTINGER_FTPS_PASSWORD`: password akun FTP.

Pada tab Variables buat:

- `HOSTINGER_FTP_SITE_ROOT`: path absolut direktori situs menurut akun FTP,
  yaitu direktori yang berisi `laravel` dan `public_html`. Konfirmasi path ini
  melalui klien FTP; path dalam sesi FTP bisa berbeda dari File Manager.
- `HOSTINGER_MIGRATIONS_REVIEWED_COMMIT`: SHA lengkap commit yang telah
  diperiksa kecocokan migrasinya dengan database hosting. Dibutuhkan untuk
  deployment pertama dan setiap kali migrasi berubah.

Simpan password hanya di GitHub Secrets, jangan di repository atau chat.
Jangan aktifkan workflow sampai seluruh prasyarat terpenuhi. Setelah workflow
masuk ke branch `main`, setiap push akan memicu build, tes dan upload.

## Migrasi dan pemulihan

Workflow menyimpan SHA deployment terakhir di `laravel/.deployed-commit`.
Jika file migrasi berbeda dari deployment terakhir, upload berhenti. Setelah
backup dan migrasi diperiksa serta diterapkan dengan cara yang didukung host,
set variable `HOSTINGER_MIGRATIONS_REVIEWED_COMMIT` ke SHA lengkap yang akan
dideploy, lalu jalankan ulang workflow. Jangan gunakan override sebelum database
benar-benar siap. Workflow tidak menghapus file lama dan tidak menyediakan
switch versi atomik: proses upload dapat menyebabkan gangguan singkat; versi
file yang dihapus dari repository perlu dibersihkan manual setelah ditinjau.

Periksa hasil di tab Actions dan uji login, foto dan transaksi terkontrol.
Jika gagal, lihat log tanpa menampilkan rahasia, lalu cek kembali FTPS, izin,
path dan sertifikat. Pembaruan dengan perubahan migrasi membutuhkan proses
database terpisah; fitur backup aplikasi juga memerlukan `mysqldump` di host.
