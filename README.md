# Kos Management System

Aplikasi administrasi kos 22 kamar dengan PHP Laravel 12, Blade, MySQL dan ekspor Excel. Nomor 01–02 bertipe AC dengan tarif Rp1.200.000 per bulan. Nomor 03–22 bertipe Non-AC dengan tarif Rp650.000 per bulan. Seluruh kamar mulai kosong. Pengelola pertama membuat akun melalui halaman registrasi.

## Jalankan di komputer

Gunakan PHP 8.4.1 atau yang lebih baru dalam seri 8.4, Composer 2, MySQL 8 atau MariaDB 10.6+, serta ekstensi PDO MySQL, mbstring, XML/DOM, fileinfo, GD, ZIP dan OpenSSL. Dependensi dikunci di composer.lock. Tidak ada build JavaScript atau instalasi npm.

Ekstrak ZIP, buka terminal di direktori yang memuat artisan, lalu jalankan perintah berikut. Sintaks ini juga dapat dijalankan di PowerShell.

```sh
composer install
php -r "file_exists('.env') || copy('.env.example', '.env');"
php artisan key:generate
php artisan migrate
php artisan serve
```

Buka http://127.0.0.1:8000/daftar untuk membuat akun pengelola pertama. Akun langsung aktif dan masuk setelah registrasi berhasil. Pendaftaran publik hanya tersedia sebelum akun pertama dibuat. Jalankan key:generate hanya pada instalasi baru. Kunci aplikasi yang sama diperlukan untuk membuka arsip cadangan kelak.

Buat database MySQL (default `.env.example`: `kos_management`) dan sesuaikan `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, serta `DB_PASSWORD` sebelum menjalankan migrasi. Pastikan pengguna MySQL memiliki izin membuat tabel, indeks, dan foreign key pada database tersebut.

## Operasional pertama

1. Buka **Pengaturan** untuk nama kos, kontak, hari penerbitan, jatuh tempo dan metode bayar. Hari 29–31 dibatasi ke hari terakhir pada bulan yang lebih pendek.
2. Buka **Data Penghuni → Tambah penghuni**. Isi tanggal masuk sebenarnya dan pilih kamar. Entri tanggal lama dapat menerbitkan tagihan untuk beberapa bulan sekaligus.
3. Di **Pembayaran**, pilih **Lunasi** atau detail tagihan. Periksa nominal, tanggal, dan metode, lalu simpan. Setiap cicilan, koreksi dan pembatalan muncul dalam riwayat. Bukti dapat dicetak atau disimpan sebagai PDF dari dialog cetak browser.
4. Buka **Laporan & Ekspor** untuk data penghuni, pembayaran bulanan, keuangan dan riwayat transaksi. Rekap pembayaran dapat ditelusuri ke transaksi sumber.
5. Untuk mengakses cadangan, buka **Pengaturan → Kelola backup dan pemulihan**. Uji pemulihan lebih dahulu pada salinan instalasi dengan APP_KEY dan versi skema yang sama.

## Tagihan dan jadwal

Satu periode adalah satu bulan kalender. Aplikasi mengenakan satu sewa bulanan penuh per penghuni per periode, termasuk saat penghuni masuk di tengah bulan. Tanggal keluar mengakhiri masa huni pada awal tanggal tersebut. Perpindahan pada bulan yang sama mempertahankan tagihan yang sudah diterbitkan. Jika tagihan belum terbentuk, sistem memilih masa huni pada hari penerbitan atau masa huni yang relevan dalam bulan itu, lalu mengambil tarif efektif dari riwayat. Perubahan pengaturan berlaku untuk penerbitan selanjutnya. Super Admin juga dapat mengubah jatuh tempo satu tagihan di halaman detailnya.

Untuk menjalankan scheduler saat mengembangkan aplikasi, buka terminal kedua.

```sh
php artisan schedule:work
```

Scheduler menjalankan pemeriksaan backup setiap menit dan penerbitan tagihan pukul 00.05 WIB. Jadwal awal backup adalah harian pukul 02.00 WIB dengan retensi 30 hari. Frekuensi, hari, jam dan retensi bisa diubah dari aplikasi. Dashboard dan daftar tagihan juga mengejar periode penerbitan yang terlewat. Periksa daftar jadwal dengan `php artisan schedule:list`.

## Hosting PHP dan email

Gunakan PHP-FPM dengan Nginx, Apache atau cPanel yang mendukung PHP 8.4, Composer, MySQL 8 atau MariaDB 10.6+ dan cron. Arahkan document root ke direktori **public/**. Sediakan izin tulis untuk storage dan bootstrap/cache serta database MySQL yang persisten. Tempatkan variabel lingkungan hanya pada server. Set APP_ENV=production, APP_DEBUG=false, APP_URL ke URL HTTPS sendiri, dan SESSION_SECURE_COOKIE=true.

Jalankan `composer install --no-dev --optimize-autoloader`, buat file .env dan database untuk instalasi baru, lalu jalankan migrasi dengan `php artisan migrate --force`. Setelah konfigurasi selesai, jalankan `php artisan config:cache`. Untuk pembaruan source, buat backup, pertahankan .env dan database, pasang dependensi sesuai lockfile, terapkan migrasi dan perbarui cache.

Konfigurasikan MAIL_MAILER=smtp, MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD, MAIL_FROM_ADDRESS dan MAIL_SCHEME sesuai penyedia. APP_URL digunakan untuk tautan email. Registrasi pengelola pertama tidak memerlukan email. Fitur undangan dan pemulihan kata sandi melalui email memerlukan pengirim yang sudah dikonfigurasi.

Pada server aktifkan cron milik aplikasi. Ganti direktori dan PHP CLI sesuai hosting.

```cron
* * * * * cd /var/www/kos && /usr/bin/php artisan schedule:run >> storage/logs/scheduler.log 2>&1
```

KOS_BACKUP_PATH menerima path absolut ke direktori privat. Pada produksi arahkan ke volume cadangan terpisah dari disk database. Default lokal adalah storage/app/private/backups. Konfigurasikan batas upload PHP dan web server jika perlu memulihkan arsip berukuran besar. Aplikasi membatasi arsip hingga 64 MiB. Jaga salinan APP_KEY di tempat aman terpisah. Halaman backup menampilkan kegagalan terakhir dan log server menyimpan detail teknis.

## Pengujian dan pengembangan

```sh
php artisan test
php tests/integration/backup.php
```

Pengujian memakai database terisolasi, transport email uji dan direktori backup sementara. Pengujian mencakup render halaman, konfigurasi awal kamar, perpindahan, penutupan masa huni, tarif historis, idempotensi dan koreksi pembayaran, pembatasan akses, undangan, reset kata sandi, pembacaan empat workbook dan pemulihan backup. Pengiriman email ke inbox sungguhan dan uptime cron diverifikasi setelah hosting tersedia.

[Arsitektur, ERD dan skema](docs/ARSITEKTUR.md)

Simpan source, migrasi dan composer.lock di repositori Git privat. Pertahankan dokumen dan tes bersama perubahan fitur. File .env, database operasional, arsip dan dependensi terpasang dikecualikan dari Git.
