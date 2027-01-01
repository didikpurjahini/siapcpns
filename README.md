# SiapCPNS

Simulasi SKD Laravel 12 dengan akun peserta, riwayat permanen, dashboard admin dan ranking per paket. Soal latihan mandiri, tanpa afiliasi dengan BKN.

## Instalasi hosting cPanel

Target HTTPS [siapcpns.tcinovasi.com](https://siapcpns.tcinovasi.com/). Gunakan Apache atau LiteSpeed dengan mod_rewrite, SSL aktif, PHP web dan CLI 8.2+ beserta pdo_mysql, mbstring, fileinfo, XML, DOM dan ekstensi Laravel, Composer 2, Git serta Bash. Gunakan MySQL 8+ atau MariaDB dengan dukungan RANK() (disarankan 10.6+).

1. Atur document root subdomain ke `$HOME/siapcpns.tcinovasi.com`. Jika akun hosting bernama tcinovas, lokasinya `/home/tcinovas/siapcpns.tcinovasi.com`. Simpan kode privat di `$HOME/siapcpns-app`. Jangan jadikan folder privat sebagai document root.
2. Buat database kosong dan pengguna MySQL khusus melalui cPanel. Beri pengguna hak penuh hanya pada database tersebut. Catat nama lengkap termasuk awalan akun. Cadangkan isi lama folder domain sebelum memasang. Jika ada index.html bawaan yang mengambil alih halaman utama, pindahkan ke lokasi cadangan.
3. Jalankan di Terminal cPanel.

```bash
cd "$HOME"
git clone https://github.com/didikpurjahini/siapcpns.git siapcpns-app
cd siapcpns-app
bash install.sh
```

Masukkan host, port, database, user dan sandi MySQL saat diminta. Lalu buat admin dengan email baru dan sandi minimal 12 karakter. Sandi disembunyikan. Jangan masukkan kredensial ke Git. Installer memeriksa berkas bentrok saat pemasangan awal, memasang dependensi, membuat .env privat dan kunci, memigrasikan database, menyiapkan satu paket 110 soal dan menyalin aset publik serta index.php ke folder domain. Jika instalasi terhenti, perbaiki kendala dan jalankan ulang. File .env yang sudah ada tidak ditimpa. Untuk kendala PHP CLI, sesuaikan path yang tersedia di hosting, misalnya

```bash
PHP_BIN=/opt/cpanel/ea-php83/root/usr/bin/php COMPOSER_BIN="$HOME/composer.phar" bash install.sh
```

4. Buka /login untuk admin, /admin untuk kelola paket, /daftar untuk peserta dan /ranking untuk papan peringkat. Periksa HTTPS dan uji dengan satu akun peserta.
5. Untuk update, cadangkan database, .env dan file publik. Jalankan dari Terminal cPanel.

```bash
cd "$HOME/siapcpns-app"
git pull --ff-only origin main
bash install.sh
```

Update mengganti aset aplikasi dan index.php publik. Jangan ubah aset langsung di folder domain. Bila memakai cron, jalankan `php "$HOME/siapcpns-app/artisan" skd:expire` tiap menit dengan PHP CLI yang sesuai untuk memproses ujian kedaluwarsa. Tanpa cron, pemrosesan dilakukan saat peserta kembali atau ranking dibuka.

## Pengembangan lokal

Salin .env.example menjadi .env dan sesuaikan DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME serta DB_PASSWORD dengan database MySQL kosong. Jalankan hanya pada instalasi baru.

```bash
composer install
cp .env.example .env
# Sesuaikan .env sebelum migrasi
php artisan key:generate
php artisan migrate
php artisan skd:admin
php artisan serve
```

Buka http://127.0.0.1:8000. Pengujian mandiri dengan `php tests/check.php` memerlukan pdo_sqlite dan menggunakan database sementara di memori. Tidak ada build Node. Riwayat lama yang hanya disimpan di sesi versi awal tidak diimpor.

## Penggunaan

- Ujian berlangsung 100 menit menurut waktu server. Jawaban dan tanda ragu tersimpan per akun. Tunggu indikator tersimpan dan gunakan satu tab. Satu ujian aktif per akun. Pembahasan tersedia setelah selesai.
- Admin bisa menambah paket kosong atau menyalin paket, menyunting nama, menambah, mengedit dan menghapus soal draf, serta mengaktifkan dan menonaktifkan paket. Paket hanya bisa terbit jika TWK 30, TIU 35, TKP 45. Paket yang sudah pernah dimulai dikunci untuk perubahan soal dan penghapusan. Nonaktifkan untuk menghentikan pendaftaran baru. Salin untuk membuat revisi.
- Untuk TWK/TIU masukkan jawaban benar pertama. Untuk TKP urutkan dari 5 sampai 1. Sistem mengacak pilihan dan urutan soal per materi. File resources/soal hanya digunakan untuk inisialisasi database.
- Ranking nasional mencakup peserta SiapCPNS, tanpa admin. Satu skor terbaik per akun per paket, termasuk percobaan ulang. Nilai sama mendapat peringkat sama, misalnya 1, 1, 3. Nama tampilan terlihat oleh peserta terdaftar. Ranking ini untuk latihan, bukan ranking resmi seleksi.
- Ambang kebutuhan umum mengikuti [KepmenPANRB 674/2026](https://data-jdih.menpan.go.id/dokumen/2026kepmenpanrb674.pdf). TWK 65, TIU 80, TKP 166. Tiap bagian harus memenuhi ambang masing-masing.
