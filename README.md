# SiapCPNS

Simulasi SKD CPNS berbasis Laravel dengan latihan TWK, TIU dan TKP. Soal latihan mandiri, tidak berafiliasi dengan BKN.

## Menjalankan aplikasi

Gunakan PHP 8.2 atau lebih baru dengan ekstensi standar Laravel termasuk mbstring, DOM, XML dan fileinfo, serta Composer 2. Pastikan versi PHP terminal dan web sesuai.

```sh
composer install
cp .env.example .env
php artisan key:generate
php tests/check.php
php artisan serve
```

Buka http://127.0.0.1:8000. Tidak perlu Node, database atau migrasi. Jangan timpa .env atau buat ulang APP_KEY pada instalasi aktif.

Untuk hosting, arahkan document root ke folder public, izinkan proses PHP menulis ke storage dan bootstrap/cache, atur APP_ENV=production, APP_DEBUG=false, APP_URL sesuai domain HTTPS dan SESSION_SECURE_COOKIE=true. Jalankan composer install --no-dev --optimize-autoloader. Gunakan SESSION_DRIVER=file dan CACHE_STORE=file untuk satu server. Jangan publikasikan folder utama proyek.

## Fitur dan batasan

- Satu paket 110 soal dengan urutan soal per materi dan opsi diacak. Timer 100 menit dihitung server. Saat waktu habis, hasil dihitung dari jawaban tersimpan pada permintaan berikutnya.
- Jawaban dan tanda ragu-ragu disimpan di sesi. Tunggu indikator tersimpan. Gunakan satu tab. Riwayat 10 skor dan pembahasan terakhir hilang jika sesi berakhir atau cookie dihapus. Bawaan masa tidak aktif 240 menit.
- Acuan kebutuhan umum [KepmenPANRB 674/2026](https://data-jdih.menpan.go.id/dokumen/2026kepmenpanrb674.pdf). TWK 30 soal minimum 65, TIU 35 minimum 80, TKP 45 minimum 166. Memenuhi ambang batas simulasi tidak menjamin lolos SKB.
- Soal dan pembobotan TKP adalah materi latihan mandiri. Edit resources/soal dengan satu baris per soal, dipisahkan tanda pipa. Urutan kolom adalah pertanyaan, lima pilihan dan pembahasan. Tuliskan jawaban benar pertama untuk TWK/TIU dan pilihan bernilai 5 sampai 1 untuk TKP. Pertahankan jumlah per materi. Jalankan php tests/check.php sesudah mengedit.
