<div align="center">

<img src="public/favicon.svg" alt="Logo Kos Griya Adem" width="84" />

# Kos Griya Adem

**Sistem pengelolaan rumah kos yang sederhana, tertata, dan mudah digunakan.**

![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white)
![Database](https://img.shields.io/badge/Database-MySQL%20%7C%20MariaDB-4479A1?logo=mysql&logoColor=white)
![UI](https://img.shields.io/badge/UI-Blade%20%7C%20Sage%20%26%20Ivory-849B83)

</div>

Kos Griya Adem membantu pengelola mencatat kamar dan penghuni, menerbitkan tagihan, merekam pembayaran, mencetak bukti transaksi, serta melihat laporan operasional. Aplikasi menggunakan Laravel dan Blade dengan database MySQL atau MariaDB.

## Daftar isi

- [Fitur](#fitur)
- [Teknologi](#teknologi)
- [Menjalankan aplikasi](#menjalankan-aplikasi)
- [Peran pengguna](#peran-pengguna)
- [Aturan operasional](#aturan-operasional)
- [Dokumentasi](#dokumentasi)
- [Catatan pengembangan](#catatan-pengembangan)

## Fitur

| Area | Kemampuan |
| --- | --- |
| Dashboard | Ringkasan kamar, penghuni, pendapatan, tagihan, dan tunggakan pada periode pilihan. |
| Kamar dan tarif | Kelola kamar, tipe kamar, tarif berjalan, dan riwayat tarif. Daftar kamar diurutkan mulai nomor 01. |
| Penghuni | Catat penghuni, penempatan kamar, perpindahan, dan tanggal keluar. |
| Tagihan | Terbitkan tagihan per periode secara manual dan pantau status pembayaran. |
| Pembayaran | Catat pembayaran penuh atau sebagian, koreksi atau batalkan transaksi dengan jejak audit. |
| Bukti pembayaran | Buka halaman bukti transaksi dan gunakan fitur cetak atau simpan sebagai PDF di browser. |
| Laporan | Tinjau dan ekspor laporan penghuni, pembayaran bulanan, keuangan, serta riwayat transaksi ke XLSX. |
| Cadangan | Buat, unduh, dan pulihkan cadangan terenkripsi melalui halaman aplikasi sesuai hak akses. |
| Akun dan audit | Login, pendaftaran pengelola pertama, undangan pengguna, pengaturan profil, dan pencatatan aktivitas. |

Antarmuka menggunakan identitas **Kos Griya Adem** dengan palet sage dan ivory.
Warna jingga hangat `#D98952` menjadi aksen pada penanda merek dan tombol aksi utama.

## Teknologi

- PHP 8.2 atau lebih baru
- Laravel 12
- MySQL 8 atau MariaDB 10.6 atau lebih baru
- PHP PDO MySQL dan ekstensi PHP yang dibutuhkan Laravel
- Composer
- Browser modern

Halaman dirender di server menggunakan Blade. Tidak diperlukan `npm install`, `npm run dev`, ataupun Node.js untuk menjalankan antarmuka saat ini.

## Menjalankan aplikasi

Contoh berikut menggunakan PowerShell dan MySQL lokal.

### 1. Pasang dependensi

```powershell
composer install
```

### 2. Siapkan konfigurasi

```powershell
Copy-Item .env.example .env
```

Buka `.env`, lalu isi koneksi database MySQL yang benar. Contoh bawaan:

```dotenv
APP_NAME="Kos Griya Adem"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=kos_management
DB_USERNAME=root
DB_PASSWORD=
```

Buat database kosong terlebih dahulu, misalnya dari MySQL client:

```sql
CREATE DATABASE kos_management
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
```

Jika nama database atau kredensial berbeda, sesuaikan `.env` dengan pengaturan MySQL di komputer Anda.

### 3. Buat application key dan jalankan migrasi

```powershell
php artisan key:generate
php artisan migrate
```

Migrasi membuat tabel aplikasi dan data awal operasional. Jalankan migrasi pada database yang benar. Jika tabel sudah ada tetapi status migrasi tidak sesuai, periksa database dan tabel `migrations` terlebih dahulu. `php artisan migrate:fresh` menghapus seluruh tabel dan data; gunakan hanya untuk database pengembangan yang memang boleh dikosongkan.

### 4. Buat akun dan mulai aplikasi

Jalankan server lokal:

```powershell
php artisan serve
```

Buka `http://127.0.0.1:8000/daftar` untuk membuat akun **Pengelola pertama**. Akun ini langsung aktif dan masuk ke aplikasi. Setelah akun pertama dibuat, pendaftaran publik ditutup. Selanjutnya masuk lewat `/login`.

Perintah `php artisan kos:admin` bersifat opsional, hanya untuk instalasi yang membutuhkan akun Super Admin.

## Deploy ke Vercel

Repo ini sudah menyertakan `Dockerfile`, `Caddyfile`, dan `vercel.json` untuk menjalankan Laravel melalui container FrankenPHP. Tidak ada langkah build JavaScript.

Setelah mengimpor repo di Vercel, atur environment variables berikut pada environment yang akan dipakai:

```dotenv
APP_NAME="Kos Griya Adem"
APP_ENV=production
APP_KEY=<buat-sekali-dan-simpan-aman>
APP_DEBUG=false
APP_URL=https://<domain-vercel>

DB_CONNECTION=mysql
DB_HOST=<host-mysql-online>
DB_PORT=3306
DB_DATABASE=<nama-database>
DB_USERNAME=<pengguna-database>
DB_PASSWORD=<kata-sandi-database>

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=array
QUEUE_CONNECTION=sync
LOG_CHANNEL=stderr
MYSQL_ATTR_SSL_CA=/app/certs/tidb-ca.pem
```

Buat `APP_KEY` satu kali di lingkungan tepercaya dengan `php artisan key:generate --show`, lalu simpan nilainya di Vercel; jangan commit `.env` atau kunci tersebut. Siapkan database MySQL online yang menerima koneksi dari deployment, lalu jalankan `php artisan migrate --force` **satu kali** terhadap database itu sebelum memakai aplikasi. Jangan jalankan migrasi otomatis saat setiap container mulai.

Untuk TiDB Cloud, sertifikat CA publik disimpan di `certs/tidb-ca.pem` pada repo dan dimasukkan ke image Docker. Variabel `MYSQL_ATTR_SSL_CA` menunjuk ke path image tersebut. Jangan simpan password TiDB atau `APP_KEY` di repo.

> **Penyimpanan backup:** fitur backup aplikasi saat ini menulis ke filesystem lokal. Filesystem container Vercel tidak persisten, jadi file backup tidak aman disimpan di sana untuk penggunaan produksi. Siapkan object storage/persistent storage sebelum mengandalkan fitur backup.

## Peran pengguna

| Peran | Ringkasan akses |
| --- | --- |
| Pengelola | Mengelola kamar dan penghuni, tagihan dan pembayaran, laporan, pengaturan, serta membuat cadangan. |
| Super Admin | Akses operasional dan fitur administrasi pengguna, audit aktivitas, serta tindakan khusus yang dibatasi aplikasi. Dibutuhkan untuk memulihkan cadangan. |
| Viewer | Melihat informasi operasional tanpa melakukan perubahan. |

## Aturan operasional

- Tagihan tidak diterbitkan otomatis. Pengelola menerbitkannya dari halaman **Tagihan & Tunggakan** saat diperlukan.
- Dashboard dan daftar tagihan menampilkan kondisi tagihan yang sudah diterbitkan; keduanya tidak membuat tagihan baru.
- Pengingat tunggakan tampil di aplikasi berdasarkan tagihan yang belum lunas.
- Pembuatan cadangan juga dilakukan manual dari **Pengaturan → Kelola backup dan pemulihan**. Tidak ada scheduler atau proses backup harian otomatis yang harus dijalankan.
- Cadangan dienkripsi menggunakan `APP_KEY`. Simpan kunci aplikasi dan file cadangan dengan aman. Pemulihan harus menggunakan akun Super Admin aktif yang juga tercatat di dalam cadangan.
- Pemulihan memerlukan struktur/skema database yang cocok dengan versi aplikasi.
- Email SMTP perlu dikonfigurasi untuk undangan akun dan pemulihan kata sandi. Pendaftaran pengelola pertama tidak membutuhkan email.
- Bukti pembayaran tersedia dari detail transaksi; gunakan tombol cetak browser untuk mencetak atau menyimpannya sebagai PDF.

## Dokumentasi

- [Dokumen arsitektur dan skema data](docs/ARSITEKTUR.md)
- [Product Requirements Document (PRD)](PRD_Kos_Griya_Adem.docx)
- [Panduan operasional](Panduan_Operasional_Kos_Griya_Adem.docx)
- [Log perubahan proyek](AGENT.md)

## Catatan pengembangan

Untuk melihat rute aplikasi:

```powershell
php artisan route:list
```

Untuk menjalankan rangkaian pengujian yang tersedia:

```powershell
php artisan test
```

Sebelum menjalankan migrasi pada instalasi yang sudah memiliki data, buat cadangan dan baca [panduan operasional](docs/Panduan_Operasional_Kos_Griya_Adem.docx). Migrasi penggantian nama bawaan ke **Kos Griya Adem** hanya memperbarui nilai `kos_name` jika nilainya masih persis nama default lama.
