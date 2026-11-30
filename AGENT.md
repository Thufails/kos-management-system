# Log perubahan proyek

Catatan ini merangkum perubahan yang telah dikerjakan pada Kos Griya Adem dan status pekerjaan dokumentasi. Tanggal mengikuti catatan sesi yang tersedia.

## 30 November 2026

### Database dan instalasi

- Konfigurasi proyek diarahkan ke MySQL (`DB_CONNECTION=mysql`) dengan charset `utf8mb4`; rancangan migrasi menargetkan MySQL dan MariaDB.
- Menambahkan indeks serta batasan yang menjaga satu kamar dan satu penghuni tidak memiliki hunian aktif ganda.
- Menambahkan migrasi untuk mengganti nama kos bawaan menjadi **Kos Griya Adem** hanya saat pengaturan masih berisi nilai default lama.
- Migrasi nama baru belum dijalankan terhadap database lokal pengguna pada sesi ini.

### Akun dan akses

- Pendaftaran akun pertama di `/daftar` membuat Pengelola aktif, menandai email terverifikasi, dan langsung memasukkan pengguna ke aplikasi.
- Pendaftaran publik ditutup setelah akun pertama tersedia.
- Pembuatan Super Admin melalui `php artisan kos:admin` tetap tersedia sebagai prosedur opsional.
- Akses aplikasi dibagi dalam peran Pengelola, Super Admin, dan Viewer dengan pembatasan fitur di sisi server.

### Operasional dan transaksi

- Penerbitan tagihan dilakukan manual dari halaman tagihan. Dashboard dan daftar tagihan tidak menerbitkan tagihan otomatis.
- Pemeriksaan tunggakan ditampilkan di antarmuka untuk tagihan yang sudah terbit; scheduler untuk tagihan dan cadangan harian tidak digunakan.
- Cadangan dibuat secara manual, dienkripsi dengan `APP_KEY`, dan disimpan di luar direktori publik. Pemulihan dibatasi kepada Super Admin aktif yang identitasnya ada di arsip.
- Pembayaran mendukung pencatatan, koreksi, dan pembatalan melalui entri ledger dengan jejak aktivitas.
- Bukti pembayaran dapat dicetak atau disimpan sebagai PDF melalui browser.

### Tampilan dan daftar

- Identitas aplikasi diperbarui dari KosMS menjadi **Kos Griya Adem**.
- Palet antarmuka diperbarui ke warna sage dan ivory: sidebar `#46594B`, primary `#849B83`, background `#F5F6F0`, surface `#FFFFFF`, dan menu aktif `#DFE8D9`.
- Aksen jingga hangat `#D98952` ditambahkan pada penanda logo dan tombol aksi utama; tombol memakai teks gelap agar kontras tetap terbaca.
- Ikon favicon disesuaikan dengan aplikasi pengelolaan kos.
- Halaman daftar menggunakan 15 baris per halaman.
- Daftar kamar dan riwayat tarif ditata berurutan dari nomor kamar 01.
- Format kode Blade dan PHP dirapikan mengikuti gaya penulisan multi-baris yang konsisten.

### Dokumentasi

- README GitHub disusun ulang dengan panduan setup PowerShell dan MySQL, fitur, peran, aturan operasional, serta tautan dokumentasi.
- Ditambahkan PRD dan panduan operasional dalam format Word di folder utama proyek.
- Struktur DOCX divalidasi dengan membaca ulang file; render visual halaman tidak tersedia karena LibreOffice tidak terpasang. Word tidak dibuka.

### Persiapan deployment Vercel

- Menambahkan `Dockerfile` berbasis FrankenPHP/PHP 8.4 dengan ekstensi MySQL dan spreadsheet yang diperlukan aplikasi.
- Menambahkan `Caddyfile` untuk menyajikan folder `public` dan meneruskan rute aplikasi ke Laravel.
- Menambahkan `vercel.json` agar seluruh request diarahkan ke layanan container Laravel.
- Menambahkan `.dockerignore` agar `.env`, dependensi lokal, data backup, dan berkas non-runtime tidak ikut ke image.
- Menambahkan sertifikat CA publik TiDB di `certs/tidb-ca.pem`; Laravel menerima path melalui `MYSQL_ATTR_SSL_CA` dan Docker menyalinnya bersama source.
- `vercel.json` lolos parse JSON. Docker image belum dibangun karena Docker CLI tidak tersedia di lingkungan kerja.
- File backup aplikasi masih memakai filesystem lokal; backup tidak persisten pada container serverless dan perlu object storage sebelum diandalkan untuk produksi.

## Status verifikasi

- Pada sesi implementasi sebelumnya, sintaks PHP dan kompilasi tampilan Blade telah diperiksa.
- Pengujian otomatis tidak dijalankan dalam sesi dokumentasi ini.
- Migrasi terhadap database lokal pengguna belum dijalankan, sehingga data pengguna tidak disentuh oleh sesi ini.
