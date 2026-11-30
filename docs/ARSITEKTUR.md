# Arsitektur dan database

Blade merender halaman di server menggunakan Laravel. Browser mengirim permintaan HTTP dengan cookie sesi. Form perubahan menggunakan POST atau PUT dengan token CSRF, validasi Laravel, middleware autentikasi dan otorisasi pada server. Login memperbarui ID sesi. Perubahan pembayaran dan audit berada dalam satu transaksi database. Semua nominal disimpan sebagai bilangan bulat Rupiah.

| Lapisan | Lokasi | Tanggung jawab |
|---|---|---|
| Tampilan | resources/views | Dashboard, daftar dengan filter, formulir dan bukti cetak |
| HTTP | routes/web.php, accounts.php, occupancy.php, billing.php | Rute web berbasis sesi, navigasi, tindakan dan file unduhan |
| Aplikasi | app/Http/Controllers | Validasi, pemeriksaan hak akses dan koordinasi transaksi |
| Logika domain | app/Services | Tarif, tagihan, ledger pembayaran dan pemulihan |
| Persistensi | database/migrations | MySQL/MariaDB dengan foreign key, indeks unik dan transaksi |
| Operasional berkala | Dashboard dan halaman tagihan | Pengingat tunggakan; penerbitan tagihan dan backup dilakukan manual |
| File | config/kosbackup.php | Arsip terenkripsi di luar direktori publik |
| Tes | tests/Feature dan tests/integration | Verifikasi alur HTTP, rekonsiliasi Excel dan pemulihan |

## ERD

```mermaid
erDiagram
  ROOMS ||--o{ ROOM_RATE_HISTORY : tarif
  ROOMS ||--o{ ROOM_OCCUPANCIES : ditempati
  TENANTS ||--o{ ROOM_OCCUPANCIES : tinggal
  ROOMS ||--o{ INVOICES : kamar
  TENANTS ||--o{ INVOICES : ditagih
  INVOICES ||--o{ PAYMENTS : dibayar
  PAYMENTS o|--o| PAYMENTS : pembalikan
  USERS ||--o{ PAYMENTS : mencatat
  USERS o|--o{ ACTIVITY_LOGS : melakukan
  USERS ||--o{ ACCOUNT_INVITATIONS : mengundang
  USERS ||--|| USER_ROLES : memiliki
  ROLES ||--o{ USER_ROLES : menetapkan
  ROLES ||--o{ ROLE_PERMISSIONS : mengatur
  PERMISSIONS ||--o{ ROLE_PERMISSIONS : memberikan
```

## Kamus tabel

| Tabel | Data dan kendala |
|---|---|
| users | Identitas, email unik, hash kata sandi, email_verified_at, role dan active |
| roles, permissions, role_permissions, user_roles | Nama peran, matriks izin serta keanggotaan pengguna. Perubahan peran menyelaraskan relasi pengguna |
| account_invitations | Email, hash token unik, peran, pengundang dan waktu kedaluwarsa |
| sessions, password_reset_tokens | Sesi dan token sementara |
| rooms | ID, nomor unik, tipe, tarif berjalan, status dan catatan |
| room_rate_history | ID kamar, tarif dan tanggal efektif. ID mengurutkan perubahan pada tanggal yang sama |
| tenants | Identitas, kontak, asal, tanggal masuk dan keluar, hari jatuh tempo, serta catatan |
| room_occupancies | Relasi kamar dan penghuni dengan interval mulai inklusif dan akhir eksklusif. Indeks unik pada kolom terhitung nullable membatasi satu masa huni aktif per kamar dan per orang |
| invoices | Periode YYYY-MM, ID penghuni dan kamar, salinan nomor, tipe, tarif, tanggal terbit dan jatuh tempo. Pasangan penghuni dan periode unik |
| payments | ID permintaan unik, ID tagihan, nominal bertanda, tanggal, metode, pencatat, catatan, dan referensi transaksi yang dibalik |
| settings | Pasangan key dan value untuk pengaturan operasional dan jadwal |
| activity_logs | Waktu, pengguna dan deskripsi tindakan termasuk objek terkait. Aktivitas sistem memiliki user_id kosong |
| backup_logs | Nama arsip, status, ukuran dan waktu. Katalog menyertai file yang masih tersedia pada server |

## Akses dan keuangan

Pengelola pertama mendaftar melalui halaman registrasi dan langsung memperoleh akses operasional. Pendaftaran publik ditutup setelah akun pertama dibuat. Viewer dapat melihat data operasional. Fitur khusus Super Admin tetap tersedia bagi instalasi yang mengelola akun Super Admin melalui prosedur admin server atau backup yang sudah ada.

Total dibayar merupakan jumlah semua entri ledger pada tagihan, termasuk transaksi pembalik. Koreksi menambahkan pembalik dan pengganti. Pembatalan menambahkan pembalik tunggal. Sisa merupakan nominal tagihan dikurangi total dibayar. Status keterlambatan ditentukan per hari dalam Asia/Jakarta. Laporan arus kas memakai tanggal pembayaran. Ekspor pembayaran periode memakai tagihan periode terkait dengan batas akhir tanggal laporan.

## Pemulihan

Sistem mengambil snapshot logis MySQL/MariaDB dalam transaksi konsisten, mengompresi dan mengenkripsi arsip dengan kunci Laravel. Saat pemulihan, aplikasi memeriksa integritas enkripsi, versi dan kolom skema, keterkaitan tabel serta keberadaan akun Super Admin pemulih. Database aktif dicadangkan sebelum penggantian. Restore berjalan dalam transaksi dan mencabut sesi serta token reset. Katalog file lokal dipertahankan agar cadangan sebelum pemulihan tetap dapat diunduh. File cadangan dan APP_KEY diperlukan untuk skenario pemulihan pada server pengganti dengan skema dan akun pemulih yang sesuai.
