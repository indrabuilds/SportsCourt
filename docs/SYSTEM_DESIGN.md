# SportsCourt — Proposal, SDG Alignment, Flowchart & Page Map

Dokumen ini melengkapi artefak **Project Proposal** dan **System Design** (*SDG Alignment, Feature List, ERD, Flowchart, dan Page Map*) sesuai ketentuan **Session 13 — Final Project: Web Programming with PHP & MySQLi**.

Referensi artefak desain:
- `docs/diagrams/sportscourt_erd.dbml` — Source ERD untuk **dbdiagram.io** (`https://dbdiagram.io/d`)
- `docs/diagrams/sportscourt_erd.drawio` — Source ERD format **draw.io** (`https://app.diagrams.net`)
- `docs/diagrams/sportscourt_flowchart.drawio` — Source Flowchart 4-swimlane format **draw.io**
- `docs/diagrams/sportscourt_pagemap.drawio` — Source Page Map aplikasi PHP format **draw.io**
- `docs/SportsCourt_Final_Report.docx` — Laporan Akhir siap unggah ke **Google Docs**
- `docs/ERD.md` — Spesifikasi Entity-Relationship Diagram (9 tabel InnoDB) & state machine
- `database/sportscourt.sql` — Ekspor skema & data demo MySQL / MariaDB InnoDB

---

## 1. SDG Alignment (Sustainable Development Goals)

SportsCourt mendukung dua tujuan **UN Sustainable Development Goals (SDGs)** secara langsung:

### Tujuan Utama — SDG 3: Good Health and Well-being *(Kehidupan Sehat dan Sejahtera)*
- **Target terkait:** **SDG Target 3.4** — Mengurangi risiko penyakit tidak menular melalui pencegahan dan promosi gaya hidup aktif serta kesehatan fisik maupun mental.
- **Masalah nyata:** Masyarakat perkotaan yang ingin berolahraga rutin (futsal, badminton, basket, tenis) sering terhambat proses pencarian lapangan yang terpecah-pecah karena harus menghubungi banyak GOR satu per satu melalui chat/telepon hanya untuk menanyakan harga dan slot kosong.
- **Kontribusi SportsCourt:**
  1. **Transparansi jadwal & harga per jam:** Menampilkan daftar venue terverifikasi, tarif per jam, fasilitas, dan matriks slot kosong harian secara *real-time* dalam satu platform.
  2. **Kemudahan reservasi komunitas:** Memungkinkan penyewa memesan jadwal olahraga dalam hitungan detik tanpa risiko bentrok jadwal (*double booking*), sehingga mendorong kebiasaan olahraga mingguan yang konsisten.

### Tujuan Pendukung — SDG 8: Decent Work and Economic Growth *(Pekerjaan Layak dan Pertumbuhan Ekonomi)*
- **Target terkait:** **SDG Target 8.2 & 8.3** — Meningkatkan produktivitas ekonomi melalui digitalisasi serta mendukung pertumbuhan usaha mikro, kecil, dan menengah (UMKM).
- **Masalah nyata:** Pengelola GOR lokal umumnya masih mencatat reservasi secara manual di buku tulis atau pesan singkat, sehingga rawan jadwal ganda, jam kosong tidak termonitor, dan rekap pesanan sulit dilacak.
- **Kontribusi SportsCourt:**
  1. **Digitalisasi UMKM pengelola venue:** Menyediakan portal mandiri bagi pemilik GOR untuk mendaftarkan venue, mengatur tarif per lapangan, menyusun jam operasional 7 hari, memblokir jadwal perawatan, dan memproses pesanan masuk.
  2. **Kepercayaan ekosistem melalui moderasi:** Admin memverifikasi kelayakan data venue sebelum tampil ke publik sehingga menjaga kualitas informasi bagi pelanggan maupun mitra usaha lokal.

---

## 2. Peta Pemenuhan Kebutuhan Teknis & Fungsional (Slides 8–10)

| Kebutuhan Tugas Akhir (PPT Session 13) | Implementasi di SportsCourt | File / Modul Utama |
| :--- | :--- | :--- |
| **Frontend: HTML5, CSS3, JavaScript** | Antarmuka responsif *Court Club* menggunakan HTML5 semantik, CSS3 murni (`assets/css/style.css`), dan Vanilla JS (`assets/js/app.js`) tanpa framework frontend. | `assets/css/style.css`, `assets/js/app.js` |
| **Backend: Pure PHP (No Frameworks)** | Arsitektur modular PHP 8+ murni dengan pemisahan controller tipis di root, logika bersama di `/includes`, dan template HTML di `/views`. | `includes/*.php`, `views/*/*.php` |
| **Database: MySQL / MariaDB via `mysqli`** | Seluruh akses basis data memakai ekstensi `mysqli` dengan *prepared statements* (`$stmt->bind_param`) dan transaksi ACID InnoDB. | `includes/db.php`, `database/sportscourt.sql` |
| **Reusable Components (`header.php`, `footer.php`, `db.php`)** | Layout header & sticky frosted-glass navbar di `includes/header.php`, footer di `includes/footer.php`, dan koneksi tunggal MySQLi di `includes/db.php`. | `includes/header.php`, `includes/footer.php`, `includes/db.php` |
| **User Registration + Validation** | Pendaftaran akun `customer` atau `owner` dengan validasi format email unik, nomor telepon, password kombinasi huruf-angka, dan hash `PASSWORD_BCRYPT`. | `register.php`, `includes/auth.php` |
| **User Login, Auth & Session Management** | Sesi PHP aman (`HttpOnly`, `SameSite=Lax`), regenerasi ID sesi (`session_regenerate_id`), token CSRF pada setiap form POST, edit profil, dan ganti password. | `login.php`, `logout.php`, `profile.php` |
| **Role-Based Interactive Dashboards** | Tiga dashboard khusus sesuai peran: Pelanggan (`dashboard.php`), Pemilik Venue (`owner.php`), dan Administrator (`admin.php`). | `dashboard.php`, `owner.php`, `admin.php` |
| **Core Feature 1 — Eksplorasi & Filter Venue** | Pencarian nama/alamat (`escape_like`), filter kota, filter cabang olahraga, filter rentang tarif, dan paginasi. | `explore.php`, `views/public/explore.php` |
| **Core Feature 2 — Matriks Ketersediaan Slot Per Jam** | Perhitungan slot harian sesuai zona waktu lokal venue (`WIB`/`WITA`/`WIT`) dengan penandaan `available`, `booked`, `blocked`, dan `past`. | `venue.php`, `includes/booking_service.php` |
| **Core Feature 3 — Booking Anti-Bentrok & Pembatalan** | Pengajuan durasi 1–4 jam dengan kalkulasi tarif server (`bcmul`), penguncian baris `SELECT ... FOR UPDATE`, kode `SC-XXXXXXXX`, dan aturan batal H-24 jam. | `booking_new.php`, `my_bookings.php` |
| **Core Feature 4 — Manajemen Venue & Galeri Foto** | CRUD profil venue, fasilitas tervalidasi allowlist, unggah hingga 5 foto (JPG/PNG/WebP maks. 2 MB), dan kirim ulang verifikasi otomatis saat diperbaiki. | `owner_venues.php`, `owner_venue_detail.php` |
| **Core Feature 5 — Manajemen Lapangan, Jam & Blokir** | CRUD lapangan (`courts`), tarif per jam, foto lapangan, jam buka Senin–Minggu (`operating_hours`), blokir perawatan (`court_blocks`), dan *soft-delete* aman. | `owner_court_form.php`, `owner_venue_detail.php` |
| **Core Feature 6 — Pemrosesan Pesanan Masuk Owner** | Konfirmasi (`confirmed`), penolakan (`rejected`), atau pembatalan oleh pemilik disertai alasan wajib yang tercatat ke `booking_status_histories`. | `owner_bookings.php` |
| **Core Feature 7 — Moderasi Admin & Audit Platform** | Verifikasi venue (`approve`/`reject`/`suspend`/`reactivate`), master kategori olahraga, moderasi status pengguna, dan pantauan riwayat booking global. | `admin_venues.php`, `admin_sports.php`, `admin_users.php`, `admin_bookings.php` |

---

## 3. System Flowchart (Alur Kerja Aplikasi)

```mermaid
flowchart TD
    Start(["Pengunjung Membuka SportsCourt"]) --> PublicBrowse["Jelajah Beranda & Daftar Venue (index.php, explore.php)"]
    PublicBrowse --> ViewVenue["Lihat Detail Venue & Matriks Jam Kosong (venue.php?id=...)"]
    ViewVenue --> WantAction{"Ingin Booking atau Kelola Venue?"}
    WantAction -- "Tidak" --> EndBrowse(["Selesai Menjelajah"])
    WantAction -- "Ya" --> IsLogged{"Sudah Login?"}

    IsLogged -- "Belum" --> AuthChoice{"Punya Akun?"}
    AuthChoice -- "Belum" --> Register["Registrasi Customer / Owner (register.php)"]
    AuthChoice -- "Sudah" --> Login["Login Email & Password (login.php)"]
    Register --> SessionInit["Inisialisasi PHP Session HttpOnly + Token CSRF"]
    Login --> SessionInit
    IsLogged -- "Sudah" --> RoleCheck{"Cek Role Pengguna"}
    SessionInit --> RoleCheck

    %% Customer Flow
    RoleCheck -- "Customer" --> CustDash["Dashboard Pelanggan (dashboard.php)"]
    CustDash --> PickSlot["Pilih Jam Mulai & Durasi 1-4 Jam (booking_new.php)"]
    PickSlot --> LockCheck{"Transaksi MySQLi: SELECT FOR UPDATE & Cek Slot?"}
    LockCheck -- "Bentrok / Tutup" --> SlotFail["Tolak Pengajuan & Tampilkan Pesan Error"]
    SlotFail --> PickSlot
    LockCheck -- "Tersedia" --> CreatePending["Simpan Booking status=pending + Hitung Total bcmul()"]
    CreatePending --> OwnerDecision{"Keputusan Owner Sebelum expires_at?"}
    OwnerDecision -- "Lewat Batas Waktu" --> AutoExpire["Status Otomatis menjadi expired"]
    OwnerDecision -- "Ditolak Owner" --> MarkRejected["Status menjadi rejected"]
    OwnerDecision -- "Disetujui Owner" --> MarkConfirmed["Status menjadi confirmed"]
    MarkConfirmed --> PlayDone(["Jadwal Terlaksana -> Status completed"])

    %% Owner Flow
    RoleCheck -- "Owner" --> OwnerDash["Dashboard Owner (owner.php)"]
    OwnerDash --> CreateVenue["Daftarkan Venue Baru (owner_venues.php?action=new)"]
    CreateVenue --> PendingVerif["Status Venue: pending_verification"]
    PendingVerif --> AdminVerify{"Keputusan Verifikasi Admin?"}
    AdminVerify -- "Ditolak + Alasan" --> EditResubmit["Owner Perbaiki Data Venue -> Resubmit"]
    EditResubmit --> PendingVerif
    AdminVerify -- "Disetujui (approved)" --> ManageOps["Kelola Court, Foto, Jam Buka & Blokir Jadwal (owner_venue_detail.php)"]
    ManageOps --> HandleIncoming["Proses Pesanan Masuk (owner_bookings.php): Confirm / Reject / Cancel"]

    %% Admin Flow
    RoleCheck -- "Admin" --> AdminDash["Dashboard Admin (admin.php)"]
    AdminDash --> AdminTasks["Verifikasi Venue (admin_venues.php) · Kategori (admin_sports.php) · Pengguna (admin_users.php) · Pantau Booking (admin_bookings.php)"]
```

---

## 4. Page Map (Peta Halaman & Hak Akses)

| Kelompok | File Controller PHP | Template View (`/views`) | Proteksi Akses | Fungsi Utama |
| :--- | :--- | :--- | :--- | :--- |
| **Publik** | `index.php` | `views/public/landing.php` | Terbuka | Beranda Court Club, pilih olahraga, alur booking, CTA mitra owner |
| **Publik** | `explore.php` | `views/public/explore.php` | Terbuka | Pencarian venue terverifikasi, filter kota, olahraga, rentang harga |
| **Publik** | `venue.php` | `views/public/venue.php` | Terbuka | Detail venue, fasilitas, jam operasional, matriks slot per jam |
| **Auth** | `login.php` | `views/auth/login.php` | `require_guest()` | Autentikasi email & password bcrypt + rate limit sesi |
| **Auth** | `register.php` | `views/auth/register.php` | `require_guest()` | Pendaftaran akun baru sebagai `customer` atau `owner` |
| **Auth** | `logout.php` | — *(POST redirect)* | `verify_csrf()` | Penghapusan sesi login secara aman |
| **Akun** | `profile.php` | `views/account/profile.php` | `require_login()` | Edit nama/telepon dan ubah password dengan verifikasi password lama |
| **Customer** | `dashboard.php` | `views/customer/dashboard.php` | `require_role('customer')` | Statistik jadwal pelanggan, jadwal mendatang, riwayat terbaru |
| **Customer** | `booking_new.php` | `views/customer/booking_new.php` | `require_role('customer')` | Form pengajuan booking 1–4 jam dengan kalkulasi tarif server |
| **Customer** | `my_bookings.php` | `views/customer/my_bookings.php` | `require_role('customer')` | Daftar booking pelanggan, filter status/periode, pembatalan mandiri |
| **Owner** | `owner.php` | `views/owner/dashboard.php` | `require_role('owner')` | Ringkasan metrik venue/court owner & 5 pesanan masuk terbaru |
| **Owner** | `owner_venues.php` | `views/owner/venues.php`, `venue_form.php` | `require_role('owner')` | Daftar venue milik owner & form pendaftaran venue baru |
| **Owner** | `owner_venue_detail.php` | `views/owner/venue_detail.php` | `require_role('owner')` | Edit venue, unggah foto, atur jam operasional, blokir jadwal, hapus venue |
| **Owner** | `owner_court_form.php` | `views/owner/court_form.php` | `require_role('owner')` | Tambah/ubah lapangan, tarif per jam, foto lapangan, hapus aman |
| **Owner** | `owner_bookings.php` | `views/owner/bookings.php` | `require_role('owner')` | Filter pesanan masuk serta aksi konfirmasi, tolak, dan batalkan |
| **Admin** | `admin.php` | `views/admin/dashboard.php` | `require_role('admin')` | Statistik platform global, antrean venue pending, rekap status booking |
| **Admin** | `admin_venues.php` | `views/admin/venues.php`, `venue_detail.php` | `require_role('admin')` | Daftar & pemeriksaan detail venue (`approve`, `reject`, `suspend`, `reactivate`) |
| **Admin** | `admin_sports.php` | `views/admin/sports.php` | `require_role('admin')` | Tambah, ubah nama, dan aktifkan/nonaktifkan kategori olahraga |
| **Admin** | `admin_users.php` | `views/admin/users.php` | `require_role('admin')` | Moderasi penangguhan/pengaktifan pengguna beserta pencabutan sesi |
| **Admin** | `admin_bookings.php` | `views/admin/bookings.php`, `booking_detail.php` | `require_role('admin')` | Pemantauan seluruh booking & lini masa `booking_status_histories` |

---

## 5. Ringkasan Desain Basis Data (ERD)

Skema lengkap didefinisikan di `docs/ERD.md` dan diekspor ke `database/sportscourt.sql`, terdiri atas **9 tabel domain** dengan engine **InnoDB** (`utf8mb4_unicode_ci`):
1. `users` — Akun pengguna (`customer`, `owner`, `admin`) dengan hash password bcrypt dan status (`active`, `suspended`).
2. `sports` — Master kategori olahraga (`badminton`, `futsal`, `basket`, `tenis`, `padel`).
3. `venues` — Data GOR milik `owner`, zona waktu (`Asia/Jakarta`, `Asia/Makassar`, `Asia/Jayapura`), fasilitas JSON, status moderasi, dan `deleted_at`.
4. `venue_images` — Galeri foto venue (maksimal 5 foto per venue).
5. `operating_hours` — Jam operasional harian per venue (`day_of_week` 1–7).
6. `courts` — Lapangan olahraga per venue dengan tarif per jam (`DECIMAL(12,2)`) dan `deleted_at`.
7. `court_blocks` — Jadwal lapangan yang diblokir pemilik (perawatan / pemakaian internal).
8. `bookings` — Transaksi pemesanan slot (`[start_at, end_at)` dalam UTC) beserta snapshot harga dan masa kedaluwarsa (`expires_at`).
9. `booking_status_histories` — Jejak audit setiap perubahan status booking beserta pelaku dan alasannya.
