# Laporan Akhir Proyek (Final Report) — SportsCourt

**Mata Kuliah:** Web Programming with PHP & MySQLi (Session 13 — Final Project Presentation & Evaluation)
**Aplikasi:** SportsCourt — Multi-Venue Sports Court Booking Marketplace
**Stack Teknis:** HTML5 + CSS3 + Vanilla JavaScript (Frontend) · Pure PHP 8+ Tanpa Framework (Backend) · MySQL / MariaDB InnoDB dengan Ekstensi `mysqli` (Database)

---

## 1. Introduction (Pendahuluan)

### 1.1 Latar Belakang Masalah
Pemesanan fasilitas olahraga seperti futsal, badminton, basket, dan tenis di berbagai kota di Indonesia umumnya masih dilakukan secara manual melalui pesan singkat, panggilan telepon, atau datang langsung ke lokasi GOR. Proses manual tersebut menimbulkan tiga kendala utama:
1. **Bagi pelanggan (Customer):** Sulit membandingkan tarif antar-venue dan mengecek ketersediaan jam main secara *real-time* tanpa menghubungi banyak tempat satu per satu.
2. **Bagi pengelola lapangan (Venue Owner):** Pencatatan manual di buku atau chat rawan menyebabkan bentrok jadwal (*double booking*), slot kosong tidak termonitor, dan rekap pesanan sulit dilacak.
3. **Bagi pengelola ekosistem:** Tanpa kurasi dan verifikasi terpusat, calon penyewa rentan menemukan informasi venue yang tidak lengkap atau sudah tidak beroperasi.

### 1.2 Solusi & Tujuan Proyek
**SportsCourt** dibangun sebagai aplikasi web marketplace terintegrasi berbasis **Pure PHP & MySQLi** yang menghubungkan penyewa lapangan olahraga (*Customer*), pengelola GOR (*Venue Owner*), dan pengelola platform (*Admin*) di atas basis data relasional InnoDB:
- Menyediakan katalog pencarian venue terverifikasi lengkap dengan filter kota, cabang olahraga, dan rentang harga per jam.
- Menampilkan matriks ketersediaan slot per jam secara akurat lintas tiga zona waktu Indonesia (`WIB`, `WITA`, `WIT`) serta mencegah *double booking* di tingkat transaksi basis data.
- Memberikan portal mandiri bagi pemilik venue untuk mengelola profil venue, lapangan, galeri foto, jam operasional 7 hari, blokir jadwal perawatan, dan persetujuan booking masuk.
- Menyediakan panel moderasi bagi admin untuk memverifikasi venue baru, mengelola master kategori olahraga, memoderasi pengguna, dan memantau riwayat audit booking.

---

## 2. SDG Justification (Keterkaitan dengan Sustainable Development Goals)

SportsCourt dirancang untuk menjawab dua agenda **Sustainable Development Goals (SDGs)**:

### 2.1 SDG 3: Good Health and Well-being *(Tujuan Utama)*
- **Alasan pemilihan:** Kurangnya aktivitas fisik merupakan salah satu faktor risiko utama penyakit tidak menular di masyarakat perkotaan (SDG Target 3.4). Salah satu hambatan terbesar untuk berolahraga rutin bersama teman atau komunitas adalah friksi logistik saat mencari lapangan kosong di jam sepulang kerja atau akhir pekan.
- **Dampak aplikasi:** SportsCourt memangkas proses pencarian dan pemesanan lapangan dari hitungan jam (menunggu balasan chat banyak GOR) menjadi hitungan detik. Kemudahan melihat jam kosong secara transparan mendorong masyarakat lebih konsisten menjadwalkan olahraga mingguan demi kebugaran fisik dan kesehatan mental.

### 2.2 SDG 8: Decent Work and Economic Growth *(Tujuan Pendukung)*
- **Alasan pemilihan:** Mayoritas pengelola lapangan olahraga lokal merupakan pelaku usaha kecil dan menengah (UMKM) yang belum memiliki sistem reservasi digital sendiri (SDG Target 8.2 & 8.3).
- **Dampak aplikasi:** Melalui portal *Venue Owner*, pemilik GOR memperoleh etalase digital, manajemen kapasitas lapangan, pengaturan tarif transparan, serta pencatatan histori pesanan otomatis tanpa biaya membangun sistem sendiri—meningkatkan okupansi lapangan dan efisiensi operasional usaha lokal.

---

## 3. System Design & Architecture Summary (Ringkasan Desain Sistem)

Aplikasi dibangun mengikuti arsitektur modular PHP murni yang bersih dan mudah dipelihara:
- **Pemisahan Folder Standar (`/assets`, `/includes`, `/views`, `/database`):**
  - `/assets`: Stylesheet CSS3 murni (`style.css`), skrip interaktif Vanilla JS (`app.js`), font lokal `DM Sans`, dan aset gambar WebP resolusi tinggi.
  - `/includes`: Komponen bersama yang dapat dipakai ulang (*reusable includes*) meliputi `config.php`, `db.php` (koneksi tunggal `mysqli` + helper *prepared statement* & transaksi), `helpers.php`, `auth.php`, `booking_service.php`, `header.php`, dan `footer.php`.
  - `/views`: Template HTML5 terpisah per peran (`public/`, `auth/`, `account/`, `customer/`, `owner/`, `admin/`).
  - `/database`: File ekspor `sportscourt.sql` berisi 9 tabel InnoDB beserta data demo siap impor di phpMyAdmin XAMPP.
- **Artefak Diagram Desain (`docs/diagrams/`):**
  - **ERD (9 Tabel InnoDB):** `sportscourt_erd.dbml` (dbdiagram.io) dan `sportscourt_erd.drawio` (draw.io).
  - **Flowchart (4 Swimlane):** `sportscourt_flowchart.drawio` (draw.io).
  - **Page Map (20 Halaman PHP):** `sportscourt_pagemap.drawio` (draw.io).

---

## 4. Features Overview (Gambaran Fitur Utama)

### 4.1 Autentikasi, Sesi PHP & Profil Pengguna
- **Registrasi (`register.php`):** Pendaftaran akun `Customer` atau `Pemilik Venue` dengan validasi server-side lengkap (email unik, nomor telepon 8–20 digit, password minimal 8 karakter kombinasi huruf dan angka) serta enkripsi `password_hash(..., PASSWORD_BCRYPT)`. Role `admin` dikunci dari form publik.
- **Login & Manajemen Sesi (`login.php`, `logout.php`):** Memakai PHP Session dengan atribut cookie aman (`HttpOnly`, `SameSite=Lax`), regenerasi ID sesi (`session_regenerate_id(true)`) untuk mencegah *session fixation*, pembatasan percobaan login berulang, dan proteksi token CSRF pada setiap form POST.
- **Profil Akun (`profile.php`):** Pembaruan nama lengkap & nomor HP serta penggantian password dengan verifikasi `password_verify()` terhadap password lama.

### 4.2 Tiga Dashboard Berbasis Peran (Role-Based Dashboards)
1. **Customer Dashboard (`dashboard.php`):** Menampilkan ringkasan kartu profil pelanggan, jumlah booking mendatang, jumlah pengajuan `pending`, jadwal terdekat, dan 5 riwayat transaksi terakhir.
2. **Owner Dashboard (`owner.php`):** Menampilkan total venue aktif, total lapangan, jumlah pesanan `pending` yang membutuhkan konfirmasi, jadwal `confirmed` mendatang, pesanan masuk terbaru beserta kontak penyewa, dan tautan akses cepat.
3. **Admin Dashboard (`admin.php`):** Menampilkan 5 kartu statistik global (total pengguna, pemilik venue, venue disetujui, total lapangan, venue menunggu verifikasi), daftar antrean verifikasi venue, dan rekap jumlah booking per status.

### 4.3 Tujuh Fitur Inti Domain (Melebihi Minimum 5 Core Features)
1. **Beranda Interaktif & Jelajah Venue (`index.php`, `explore.php`):** Hero *Court Club* dengan animasi scroll-scrubbed, pratinjau kategori olahraga interaktif, pencarian kata kunci (`escape_like`), filter kota, filter cabang olahraga, filter rentang tarif per jam, dan paginasi.
2. **Detail Venue & Matriks Ketersediaan Slot Per Jam (`venue.php`):** Menampilkan informasi lengkap venue terverifikasi, fasilitas, indikator *Buka sekarang / Sedang tutup* sesuai zona waktu venue, serta matriks slot harian (`Tersedia`, `Terisi`, `Diblokir`, `Lewat`).
3. **Pengajuan Booking Anti-Bentrok (`booking_new.php`):** Pemilihan slot mulai dan durasi 1–4 jam dengan pratinjau harga langsung di sisi klien dan perhitungan resmi di sisi server menggunakan `bcmul()`, penguncian baris `SELECT ... FOR UPDATE`, kode booking unik `SC-XXXXXXXX`, serta batas waktu konfirmasi `expires_at`.
4. **Riwayat & Pembatalan Mandiri Pelanggan (`my_bookings.php`):** Filter status & periode waktu, serta fitur pembatalan mandiri (kapan saja saat `pending`, atau maksimal H-24 jam sebelum mulai saat `confirmed`).
5. **Manajemen Venue, Galeri Foto, Jam Buka & Blokir Jadwal (`owner_venues.php`, `owner_venue_detail.php`):** Pendaftaran venue baru, unggah hingga 5 foto (divalidasi MIME `finfo` & dimensi `getimagesize`, menolak SVG), pengaturan jam buka Senin–Minggu, pemblokiran jam perawatan lapangan, dan pengiriman ulang otomatis ke antrean verifikasi bila venue yang sempat ditolak diperbaiki.
6. **Manajemen Lapangan & Pesanan Masuk Owner (`owner_court_form.php`, `owner_bookings.php`):** CRUD lapangan beserta foto dan tarif per jam, penghapusan *soft-delete* aman yang menolak penghapusan jika masih ada booking aktif, serta aksi *Konfirmasi*, *Tolak*, dan *Batalkan* pesanan masuk.
7. **Moderasi Venue, Kategori Olahraga, Pengguna & Audit Booking Admin (`admin_*.php`):** Persetujuan/penolakan/penangguhan venue, CRUD & toggle kategori olahraga, penangguhan akun bermasalah (langsung mencabut sesi aktif pada request berikutnya), serta pemantauan riwayat perubahan status di `booking_status_histories`.

---

## 5. Screenshots (Daftar Tangkapan Layar untuk Lampiran Laporan)

Sisipkan tangkapan layar berikut dari aplikasi yang berjalan di `http://localhost/sportscourt/` (atau `http://localhost:8000`):
1. **Beranda (`index.php`):** Hero Court Club 4K, seksi *Pilih olahraga*, stepper *Cara booking*, dan ajakan pemilik venue.
2. **Halaman Jelajah (`explore.php`):** Form pencarian, filter kota & rentang harga, pil olahraga, dan kartu venue.
3. **Detail Venue & Matriks Slot (`venue.php?id=8`):** Info venue terverifikasi, jam operasional, dan grid slot jam kosong/terisi.
4. **Form Pengajuan Booking (`booking_new.php`) & Bukti Kode Booking (`SC-XXXXXXXX`).**
5. **Halaman Registrasi & Login (`register.php`, `login.php`).**
6. **Dashboard & Jadwal Pelanggan (`dashboard.php`, `my_bookings.php`).**
7. **Dashboard Owner & Kelola Venue (`owner.php`, `owner_venue_detail.php`).**
8. **Pesanan Masuk Owner (`owner_bookings.php`):** Tombol *Konfirmasi* dan *Tolak*.
9. **Dashboard Admin, Verifikasi Venue & Moderasi Pengguna (`admin.php`, `admin_venues.php`, `admin_users.php`).**

---

## 6. Challenges & Learnings (Tantangan & Pembelajaran)

1. **Mencegah *Double Booking* Tanpa Framework ORM (MySQLi Concurrency Control):**
   - *Tantangan:* Dua pelanggan yang mengajukan booking pada lapangan dan jam yang sama secara bersamaan dapat lolos pengecekan `SELECT` biasa (*race condition*).
   - *Solusi & Pembelajaran:* Mengimplementasikan helper transaksi `db_transaction()` di atas `mysqli::begin_transaction()` yang mengunci baris induk `courts` menggunakan `SELECT ... FOR UPDATE` dengan urutan kunci konsisten (`courts` → `bookings`), dilengkapi mekanisme *automatic retry* untuk kode error deadlock InnoDB (`1205`/`1213`).
2. **Keamanan Aplikasi PHP Murni (SQL Injection, XSS, CSRF, dan IDOR):**
   - *Tantangan:* Tanpa perlindungan bawaan framework, setiap input pengguna dan aksi form harus diamankan secara disiplin.
   - *Solusi & Pembelajaran:* Mewajibkan *prepared statements* (`db_prepare_exec` dengan `bind_param`) di seluruh query SQL, membungkus setiap output HTML dengan fungsi `e()` (`htmlspecialchars`), memverifikasi token `csrf_token()` menggunakan `hash_equals()` pada seluruh request POST, serta memvalidasi `owner_id` dan `user_id` di sisi server agar bebas celah IDOR.
3. **Konsistensi Waktu Lintas Tiga Zona Waktu Indonesia (`WIB`, `WITA`, `WIT`):**
   - *Tantangan:* Mengelola batas jam buka/tutup lokal venue sekaligus menjaga perbandingan waktu yang akurat di database.
   - *Solusi & Pembelajaran:* Menetapkan `SET time_zone = '+00:00'` pada koneksi MySQLi dan menyimpan seluruh kolom `DATETIME` dalam UTC, lalu mengonversi jam lokal masing-masing venue menggunakan `DateTimeImmutable` dan `DateTimeZone` PHP native.
4. **Menjaga Integritas Riwayat Transaksi Saat Lapangan Dihapus:**
   - *Tantangan:* Penghapusan baris `courts` atau `venues` secara fisik akan memutus relasi *foreign key* pada histori booking pelanggan dan laporan admin.
   - *Solusi & Pembelajaran:* Menerapkan kolom `deleted_at` (*soft-delete*) yang dikunci dalam transaksi sebelum penghapusan, menolak hapus apabila masih terdapat booking aktif mendatang, dan tetap menampilkan nama venue/lapangan lama pada halaman riwayat transaksi.

---

## 7. Panduan Presentasi & Live Demo 10–15 Menit (Session 13)

| Menit | Bagian Presentasi | Poin Utama yang Ditunjukkan (Sesuai Rubrik 100 Poin) |
| :--- | :--- | :--- |
| **00:00 – 02:00** | **Masalah & SDG Alignment** *(10 pts)* | Jelaskan masalah reservasi GOR manual dan kontribusi SportsCourt terhadap **SDG 3 (Gaya Hidup Aktif & Sehat)** serta **SDG 8 (Digitalisasi UMKM Venue Olahraga)**. |
| **02:00 – 04:00** | **Struktur Kode PHP & Desain DB** *(20 pts)* | Tunjukkan struktur `/assets`, `/includes` (`db.php`, `header.php`, `footer.php`), `/views`, `/database`, diagram ERD 9 tabel InnoDB, Flowchart, Page Map, serta penggunaan *prepared statements* MySQLi. |
| **04:00 – 07:30** | **Live Demo — Publik & Customer** *(35 pts)* | Buka `index.php` → `explore.php` (filter kota & olahraga) → pilih *Champion Futsal Cilandak* → pilih slot kosong → login `andi@sportscourt.test` (`Rahasia12`) → ajukan booking di `booking_new.php` → cek `dashboard.php` & `my_bookings.php`. |
| **07:30 – 10:30** | **Live Demo — Venue Owner** *(15 pts)* | Login `raka@sportscourt.test` (`Rahasia12`) → buka `owner.php` → kelola lapangan, jam operasional, dan blokir jadwal di `owner_venue_detail.php` → konfirmasi pesanan pelanggan di `owner_bookings.php`. |
| **10:30 – 13:00** | **Live Demo — Admin & Pengujian** *(15 pts)* | Login `admin@sportscourt.test` (`Rahasia12`) → buka `admin.php` → setujui venue `pending_verification` (*Gelanggang Palmerah*) di `admin_venues.php`, kelola olahraga di `admin_sports.php`, dan cek histori status di `admin_bookings.php`. |
| **13:00 – 15:00** | **Tantangan Teknis & Tanya Jawab** *(5 pts)* | Ringkas solusi `SELECT ... FOR UPDATE` MySQLi anti-*double booking*, proteksi CSRF/XSS/SQLi di PHP murni, dan buka sesi tanya jawab. |
