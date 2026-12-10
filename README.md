# SportsCourt — Multi-Venue Sports Court Booking Marketplace

Aplikasi web pemesanan lapangan olahraga multi-venue yang dibangun **murni tanpa framework** (**HTML5 + CSS3 + Vanilla JavaScript + Pure PHP 8+ + MySQLi**) sesuai ketentuan **Session 13 — Final Project: Web Programming with PHP & MySQLi**.

## Kelengkapan Dokumen & Deliverables Tugas Akhir

- `docs/SportsCourt_Final_Report.docx` — Laporan Akhir format `.docx` siap diunggah ke **Google Docs**
- `docs/FINAL_REPORT.md` — Versi Markdown Laporan Akhir & panduan presentasi 10–15 menit
- `docs/SYSTEM_DESIGN.md` — Proposal, keterkaitan SDG (SDG 3 & SDG 8), daftar fitur, Flowchart, dan Page Map
- `docs/ERD.md` — Desain Entity-Relationship Diagram (9 tabel InnoDB) & state machine
- `docs/diagrams/sportscourt_erd.dbml` — Sumber ERD untuk **dbdiagram.io** (`https://dbdiagram.io/d`)
- `docs/diagrams/sportscourt_erd.drawio` — Sumber ERD untuk **draw.io** (`https://app.diagrams.net`)
- `docs/diagrams/sportscourt_flowchart.drawio` — Sumber Flowchart 4-swimlane untuk **draw.io**
- `docs/diagrams/sportscourt_pagemap.drawio` — Sumber Page Map untuk **draw.io**
- `database/sportscourt.sql` — Ekspor basis data MySQL / MariaDB InnoDB (9 tabel domain + akun & katalog demo)

## Struktur Folder (Sesuai Standar PHP & MySQLi)

```text
SportsCourt/
├── assets/
│   ├── css/style.css           # Stylesheet murni CSS3 (tema Court Club)
│   ├── js/app.js               # Vanilla JavaScript (navbar, scroll-scrub, crossfade, live price)
│   ├── fonts/                  # Font lokal DM Sans (offline-ready di XAMPP)
│   ├── img/                    # Aset foto 4K/HD landing page & sampul venue WebP
│   └── uploads/                # Direktori unggahan foto venue & lapangan
├── includes/
│   ├── config.php              # Konfigurasi koneksi DB, zona waktu UTC, aturan bisnis
│   ├── db.php                  # Singleton koneksi MySQLi, prepared statements & transaksi InnoDB
│   ├── helpers.php             # Sanitasi XSS e(), konversi zona waktu, validasi unggahan foto
│   ├── auth.php                # PHP Session HttpOnly, CSRF token, bcrypt login & RBAC
│   ├── booking_service.php     # Slot per jam, SELECT ... FOR UPDATE locking, kalkulasi bcmul
│   ├── header.php              # Reusable layout header & sticky frosted-glass navbar
│   └── footer.php              # Reusable layout footer & pemuat app.js
├── views/
│   ├── public/                 # Template tampilan Beranda, Jelajah, Detail Venue
│   ├── auth/                   # Template tampilan Login & Registrasi
│   ├── account/                # Template tampilan Pengaturan Profil & Password
│   ├── customer/               # Template tampilan Dashboard, Form Booking, Jadwal Saya
│   ├── owner/                  # Template tampilan Dashboard Owner, Kelola Venue/Court, Pesanan
│   └── admin/                  # Template tampilan Dashboard Admin, Verifikasi, Kategori, User
├── database/
│   └── sportscourt.sql         # Skema 9 tabel InnoDB + data awal siap impor di phpMyAdmin
├── scripts/
│   ├── create_admin.php        # Utilitas CLI pembuat akun administrator baru
│   └── test_suite.php          # Pengujian otomatis integrasi MySQLi & anti-double-booking
└── index.php, explore.php ...  # Entrypoint controller PHP tipis di root aplikasi
```

## Keterkaitan Sustainable Development Goals (SDGs)

- **SDG 3 — Good Health and Well-being (Tujuan Utama):** Memangkas hambatan pencarian jam kosong dan reservasi fasilitas olahraga (futsal, badminton, basket, tenis) sehingga mendorong rutinitas olahraga komunitas dan gaya hidup aktif.
- **SDG 8 — Decent Work and Economic Growth (Tujuan Pendukung):** Mendigitalisasi operasional UMKM pengelola GOR lokal melalui manajemen jadwal, tarif transparan, blokir perawatan, dan pencatatan booking bebas bentrok.

## Cara Menjalankan di XAMPP (Apache + MySQL/MariaDB)

1. Salin atau letakkan folder proyek ini ke dalam `htdocs/sportscourt` pada instalasi XAMPP Anda.
2. Buka **XAMPP Control Panel**, lalu jalankan **Apache** dan **MySQL**.
3. Buka **phpMyAdmin** (`http://localhost/phpmyadmin`), buat database baru bernama **`sportscourt`** dengan collation `utf8mb4_unicode_ci`.
4. Klik database `sportscourt`, buka tab **Import**, pilih file `database/sportscourt.sql`, lalu klik **Import / Go**.
5. Buka browser ke `http://localhost/sportscourt/` (atau jalankan `php -S localhost:8000` dari root folder dan buka `http://localhost:8000`).

*(Opsional: Jika kredensial MySQL lokal Anda berbeda dari default XAMPP `root` tanpa password, buat file `includes/config.local.php` yang mengembalikan array `['DB_HOST' => '...', 'DB_USER' => '...', 'DB_PASS' => '...', 'DB_NAME' => 'sportscourt']`.)*

## Akun Demo Siap Pakai

Seluruh akun demo di `database/sportscourt.sql` memiliki password yang sama: **`Rahasia12`** (disimpan sebagai hash bcrypt).

| Peran | Email | Kegunaan Demo |
| :--- | :--- | :--- |
| **Customer** | `andi@sportscourt.test` | Pelanggan dengan jadwal aktif & riwayat berbagai status booking |
| **Customer** | `bima@sportscourt.test` | Pelanggan kedua untuk simulasi persaingan slot jadwal |
| **Venue Owner** | `sari@sportscourt.test` | Pemilik *GOR Citra Bandung* (`approved`) & *Gelanggang Palmerah* (`pending_verification`) |
| **Venue Owner** | `raka@sportscourt.test` | Pemilik 6 venue utama Jakarta Selatan + contoh venue `rejected` & `suspended` |
| **Admin** | `admin@sportscourt.test` | Moderator platform untuk verifikasi venue, master olahraga, pengguna, dan audit booking |

Untuk membuat akun admin tambahan lewat terminal:

```bash
php scripts/create_admin.php "Nama Admin" email@domain.com Password12
```
