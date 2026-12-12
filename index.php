<?php
declare(strict_types=1);

/**
 * SportsCourt — Halaman Beranda Publik (index.php)
 * Menampilkan hero interaktif Court Club, pilihan kategori olahraga, alur 3 langkah booking,
 * dan ajakan kemitraan bagi pemilik venue olahraga (SDG 3 & SDG 8).
 */
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Beranda';
$fullWidthMain = true;

// Daftar kategori olahraga unggulan beserta aset gambar untuk efek crossfade di beranda
$landingSports = [
    ['slug' => 'futsal',    'name' => 'Futsal',    'image' => 'assets/img/club-sport-futsal-hd.webp'],
    ['slug' => 'badminton', 'name' => 'Badminton', 'image' => 'assets/img/club-sport-badminton-hd.webp'],
    ['slug' => 'basket',    'name' => 'Basket',    'image' => 'assets/img/club-sport-basket-hd.webp'],
    ['slug' => 'tenis',     'name' => 'Tenis',     'image' => 'assets/img/club-sport-tenis-hd.webp'],
];

// Daftar 3 langkah alur pemesanan lapangan yang ditampilkan pada stepper interaktif
$bookingSteps = [
    [
        'heading' => 'Cari lapangan',
        'detail'  => 'Pilih olahraga dan lokasi, lalu bandingkan tarif per jam.',
    ],
    [
        'heading' => 'Pilih jam main',
        'detail'  => 'Buka jadwal lapangan dan pilih jam yang masih kosong.',
    ],
    [
        'heading' => 'Ajukan booking',
        'detail'  => 'Kirim permintaan dan cek konfirmasi pemilik di Jadwal.',
    ],
];

// Render halaman beranda menggunakan layout global (header -> view -> footer)
require __DIR__ . '/includes/header.php';
require __DIR__ . '/views/public/landing.php';
require __DIR__ . '/includes/footer.php';
