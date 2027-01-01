# SiapCPNS

Simulasi SKD Laravel 12 dengan akun peserta, riwayat permanen, dashboard admin dan ranking per paket. Soal latihan mandiri, tanpa afiliasi dengan BKN.

## Instalasi satu folder di cPanel

Seluruh repo, vendor, storage dan .env berada di `/home/tcinovas/siapcpns.tcinovasi.com`. Di cPanel → Domains → Manage, atur **New Document Root** ke `siapcpns.tcinovasi.com/public` untuk [siapcpns.tcinovasi.com](https://siapcpns.tcinovasi.com/). Aplikasi berjalan dari URL utama tanpa akhiran /public.

Gunakan Apache atau LiteSpeed yang menjalankan public/.htaccess dan mod_rewrite, SSL aktif, curl, Bash, Git, Composer 2 serta PHP CLI dan web 8.2+ dengan pdo_mysql, mbstring, fileinfo, XML dan DOM. Gunakan MySQL 8+ atau MariaDB 10.6+. Pastikan DNS sudah mengarah ke hosting ini dan koneksi HTTPS ke domain bisa dilakukan dari terminal hosting.

### Pemasangan baru

1. Buat database kosong khusus aplikasi, tambahkan pengguna MySQL dengan hak penuh pada database itu. Catat nama lengkap termasuk awalan cPanel.
2. Cadangkan isi domain lama di luar area web. Untuk folder domain kosong, jalankan di Terminal cPanel. Jika cPanel sudah membuat folder public, ikuti panduan folder tidak kosong di bawah.

```bash
cd /home/tcinovas/siapcpns.tcinovasi.com
git clone https://github.com/didikpurjahini/siapcpns.git .
bash install.sh
```

Jika folder sudah ada isinya seperti `.well-known`, gunakan perintah berikut sebagai pengganti clone untuk folder yang belum menjadi repo. Git akan berhenti jika file lama bentrok. Jangan pakai checkout paksa. Cadangkan dahulu berkas bentrok lalu pindahkan dari folder web. Jika ada pengaturan handler PHP cPanel dalam .htaccess lama, pertahankan blok handler tersebut setelah aturan dari repo atau pilih ulang versi PHP melalui cPanel.

```bash
cd /home/tcinovas/siapcpns.tcinovasi.com
git init
git remote add origin https://github.com/didikpurjahini/siapcpns.git
git fetch origin main
git checkout -b main --track origin/main
bash install.sh
```

3. Installer mengecek bahwa domain melayani file uji acak dari public dan memblokir akses langsung ke composer.json serta jalur bank soal dengan HTTP 403 atau 404. Installer membuat lalu membersihkan file uji sementara. Jika composer.json menghasilkan HTTP 200, periksa kembali document root, bersihkan cache hosting untuk subdomain dan jalankan pemeriksaan ulang. Jika perubahan document root tidak tersedia, minta dukungan hosting mengarahkannya ke `/home/tcinovas/siapcpns.tcinovasi.com/public` sebelum melanjutkan. Untuk memeriksa saja, gunakan `bash install.sh --check`. Jika gagal, periksa SSL, document root dan .htaccess. Jangan taruh kredensial di folder domain sebelum pemeriksaan berhasil. Pertahankan public/.htaccess saat memperbarui situs.
4. Masukkan host, port, nama database, nama pengguna dan sandi MySQL. Buat akun admin memakai email baru dan kata sandi minimal 12 karakter. Installer mengatur .env, menjalankan migrasi, mengisi paket pertama dan mengaktifkan cache Laravel. File .env yang sudah ada dipertahankan. Jangan masukkan kredensial ke Git.
5. Buka /login untuk admin, /admin untuk kelola paket, /daftar untuk peserta dan /ranking untuk papan peringkat.

Jika versi PHP CLI berbeda, gunakan path yang tersedia di hosting, misalnya

```bash
PHP_BIN=/opt/cpanel/ea-php83/root/usr/bin/php COMPOSER_BIN="$HOME/composer.phar" bash install.sh
```

### Pindah dari instalasi lama dengan dua folder

Cadangkan database, .env, file yang diunggah dan isi lama domain. Pindahkan berkas publik lama yang bentrok, termasuk index.php dan .htaccess, ke cadangan di luar web. Ikuti langkah pengambilan repo di atas lalu jalankan `bash install.sh --check` terlebih dahulu. Setelah berhasil, salin .env lama dengan izin 600 ke direktori proyek baru agar APP_KEY dan koneksi database tetap sama. Pulihkan unggahan bila ada. Jalankan `bash install.sh` dan pastikan login serta riwayat masih berfungsi. Installer tidak menghapus instalasi lama.

### Update

Cadangkan database dan konfigurasi terlebih dahulu.

```bash
cd /home/tcinovas/siapcpns.tcinovasi.com
git pull --ff-only origin main
bash install.sh
```

Cron opsional setiap menit dapat menjalankan `php /home/tcinovas/siapcpns.tcinovasi.com/artisan skd:expire`. Tanpa cron, ujian kedaluwarsa diproses saat peserta kembali atau ranking dibuka.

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

## Bank soal SKD 2026 · Seri A

Paket 02–06 memuat 550 latihan tambahan, terdiri dari 150 TWK, 175 TIU dan 225 TKP. Setiap paket berdurasi 100 menit dan terdiri dari 30 TWK, 35 TIU dan 45 TKP. Bersama paket awal tersedia 660 butir bawaan. Sebagian latihan memakai pola penalaran yang sama dengan konteks, kombinasi simbol atau angka berbeda.

Ruang lingkup mengacu pada [KepmenPANRB 674 Tahun 2026, Lampiran I bagian F](https://data-jdih.menpan.go.id/dokumen/2026kepmenpanrb674.pdf). [Ringkasan FR publik 2024](https://blog.analitica.id/fr-skd-cpns-terbaru/) digunakan sebagai inspirasi bentuk latihan, misalnya inti kalimat, kasus integritas, perbandingan, matriks simbol dan netralitas. Semua soal disusun untuk latihan mandiri. Bobot TKP merupakan penilaian latihan dan tidak mewakili kunci BKN.

Untuk instalasi yang sudah berjalan, cadangkan database lalu jalankan dari direktori proyek dengan PHP CLI yang sama seperti instalasi.

```bash
git pull --ff-only origin main
php artisan migrate --force
php artisan view:clear
```

Perintah migrasi menambahkan paket aktif sekali melalui transaksi. Jika ada nama yang sama, impor menambahkan akhiran angka pada nama baru. Tidak ada akun, paket lama atau riwayat yang dihapus. Jangan menjalankan migrate:fresh. Jika ingin menarik paket, gunakan menu Admin untuk menonaktifkannya. Migrasi data ini sengaja tidak menyediakan rollback otomatis agar paket dengan riwayat tidak ikut terhapus.

Berkas sumber ada di resources/soal/seri-a. Tiap baris soal berupa larik pertanyaan, lima pilihan menurut urutan nilai tertinggi ke terendah, lalu alasan jawaban. Setelah impor, gunakan admin untuk mengubah paket yang belum dikerjakan atau menyalin versi baru. Perubahan file JSON tidak otomatis memperbarui data yang sudah diimpor.

## Paket 07–16 · SKD Lanjutan 2026/2027

Seri B menambahkan sepuluh paket aktif berisi 1.100 soal latihan orisinal. Setiap paket memuat 30 TWK, 35 TIU dan 45 TKP dengan waktu 100 menit. Setelah semua migrasi berhasil, instalasi baru memiliki 16 paket dan 1.760 soal. Paket yang dibuat sendiri oleh admin dihitung terpisah.

- TWK menggunakan dua peristiwa, kutipan, atau persoalan konstitusional untuk menguji penerapan konsep yang berdekatan.
- TIU mencakup penalaran induktif, pemilihan tim dengan beberapa batasan, kecukupan data, perbandingan, hitungan bertahap, rotasi dan matriks simbol.
- TKP menggabungkan dua kewajiban dalam satu keputusan. Pilihan terbaik menangani kedua masalah secara langsung. Pilihan bernilai lebih rendah dapat menangani sebagian masalah atau memerlukan tindak lanjut. Pembobotannya adalah penilaian latihan.

Sebagian subkasus muncul dalam kombinasi berbeda di paket lain. Sejumlah soal TIU memakai keluarga pola yang sama dengan parameter dan solusi berbeda. Setiap pertanyaan utuh diperiksa terhadap pertanyaan lain dan bank lama setelah normalisasi kapitalisasi, tanda baca dan spasi. Pemeriksaan tersebut tidak mengukur kesamaan makna.

Acuan materi adalah [KepmenPANRB Nomor 674 Tahun 2026, Lampiran I bagian F](https://data-jdih.menpan.go.id/dokumen/2026kepmenpanrb674.pdf). Bentuk latihan mempertimbangkan [rangkuman pengalaman peserta 2024](https://blog.analitica.id/fr-skd-cpns-terbaru/) dan [pembahasan tipe latihan 2026](https://blog.ayocpns.com/berita/try-out-skd-cpns-dengan-fr-terbaru-gratis-2026-pakai-soal-tipe-baru-serentak-nasional-pada-10-16-oktober-2026/). Label 2026/2027 menunjukkan siklus persiapan. Pada 1 Januari 2027, [jadwal Kementan halaman 16](https://casn.pertanian.go.id/berkas/01a229d1-adaa-7c41-9d0c-3d29e7ffad16/pengumuman-cpns-kementan-tahun-2026.pdf#page=16) memuat pelaksanaan SKD pada Februari 2027. Seri ini tidak mengklaim berisi FR peserta ujian tersebut atau naskah resmi.

Untuk hosting aktif, cadangkan database lalu jalankan di Terminal cPanel dengan PHP CLI 8.2+.

```bash
cd /home/tcinovas/siapcpns.tcinovasi.com
git pull --ff-only origin main
php artisan migrate --force
php artisan view:clear
```

Migrasi membaca `resources/soal/seri-b/07.json` sampai `16.json`. Jika ditemukan soal ganda, seluruh transaksi impor Seri B dibatalkan dan pesan menunjukkan sumber konflik. Periksa ID terkait di bank soal sebelum mencoba lagi. Nama paket yang sudah dipakai mendapat akhiran angka pada paket baru. Gunakan dashboard admin untuk menonaktifkan paket tanpa menghapus riwayat ujian. Jalankan `php tests/check.php` dengan pdo_sqlite untuk menguji integrasi dalam database sementara.

## Login Google untuk peserta dan admin

Gunakan [Google Auth Platform](https://console.cloud.google.com/auth/clients) di proyek Google Cloud milik pengelola SiapCPNS. Konfigurasikan nama aplikasi, kontak dan audiens untuk peserta eksternal. Buat OAuth Client bertipe **Web application**. Daftarkan URI berikut di **Authorized redirect URIs** persis seperti tertulis, tanpa garis miring tambahan.

```text
https://siapcpns.tcinovasi.com/auth/google/callback
```

Pada hosting yang sudah terpasang, cadangkan database dan jalankan dari direktori utama proyek.

```bash
cd /home/tcinovas/siapcpns.tcinovasi.com
git pull --ff-only origin main
bash install.sh
```

Edit .env melalui File Manager cPanel dengan opsi tampilan berkas tersembunyi. Perbarui nilai yang ada atau tambahkan bila belum ada. Ganti dua contoh terakhir dengan kredensial klien web. Jangan simpan rahasia ke Git, log atau chat.

```dotenv
APP_URL=https://siapcpns.tcinovasi.com
GOOGLE_CLIENT_ID=ID_KLIEN_WEB
GOOGLE_CLIENT_SECRET=RAHASIA_KLIEN_WEB
```

Jalankan `php artisan config:cache` dengan PHP CLI yang sama dengan installer. Jika memakai instalasi manual melalui Composer, jalankan juga `php artisan package:discover`, `php artisan migrate --force`, `php artisan route:cache` dan `php artisan view:cache`. Jika salah satu kredensial kosong, tombol Google disembunyikan. Untuk localhost gunakan APP_URL lokal dan daftarkan URI callback yang sesuai di klien pengembangan.

Buka /login atau /daftar. Akun baru hanya perlu memilih nama tampilan untuk ranking. Akun lama dengan alamat sama harus memasukkan kata sandi **SiapCPNS** satu kali untuk menyetujui penautan. Akun lama tetap dapat memakai kata sandi. Hanya akun peserta yang dibuat melalui pendaftaran Google. Peran admin yang sudah ada dipertahankan. Aplikasi hanya meminta openid dan email. ID akun Google dipakai untuk login berikutnya. Token akses tidak disimpan di database.

Gunakan `php tests/google.php` dengan pdo_sqlite untuk menguji respons OAuth simulasi. Untuk pengujian langsung, gunakan akun Google dan kredensial aplikasi milik pengelola. Jika muncul redirect_uri_mismatch, cocokkan APP_URL, protokol HTTPS, host dan jalur callback dengan konfigurasi klien Google.
