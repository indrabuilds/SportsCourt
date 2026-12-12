<?php
declare(strict_types=1);

// Cegah akses langsung via HTTP ke partial header
if (PHP_SAPI !== 'cli' && realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) {
    http_response_code(403);
    exit;
}

/**
 * SportsCourt — Reusable Header & Sticky Frosted-Glass Navbar (header.php)
 * Variabel opsional sebelum include:
 *  - $pageTitle     (string) Judul halaman
 *  - $fullWidthMain (bool)   True untuk halaman penuh seperti Beranda
 *  - $compactMain   (bool)   True untuk halaman terpusat 920px (Auth, Profil, Dashboard Customer)
 *  - $mainClass     (string) Kelas CSS tambahan pada elemen <main>
 */
require_once __DIR__ . '/auth.php';

$currentUser = current_user();
$currentScript = basename((string) ($_SERVER['SCRIPT_NAME'] ?? 'index.php'));
$docTitle = isset($pageTitle) && $pageTitle !== '' ? $pageTitle . ' — ' . APP_NAME : APP_NAME;

// Tautan navigasi publik yang selalu tampil untuk semua pengunjung
$sharedNav = [
    ['href' => 'index.php',   'label' => 'Beranda', 'match' => ['index.php']],
    ['href' => 'explore.php', 'label' => 'Jelajah', 'match' => ['explore.php', 'venue.php']],
];

// Susun menu navigasi tambahan sesuai peran pengguna (customer, owner, atau admin)
$roleNav = [];
if ($currentUser !== null) {
    $uRole = (string) $currentUser['role'];
    if ($uRole === 'customer') {
        $roleNav = [
            ['href' => 'dashboard.php',   'label' => 'Dashboard', 'match' => ['dashboard.php']],
            ['href' => 'my_bookings.php', 'label' => 'Jadwal',    'match' => ['my_bookings.php', 'booking_new.php']],
            ['href' => 'profile.php',     'label' => 'Profil',    'match' => ['profile.php']],
        ];
    } elseif ($uRole === 'owner') {
        $roleNav = [
            ['href' => 'owner.php',          'label' => 'Dashboard',     'match' => ['owner.php']],
            ['href' => 'owner_venues.php',   'label' => 'Venue & Court', 'match' => ['owner_venues.php', 'owner_venue_detail.php', 'owner_court_form.php']],
            ['href' => 'owner_bookings.php', 'label' => 'Pesanan Masuk', 'match' => ['owner_bookings.php']],
            ['href' => 'profile.php',        'label' => 'Profil',        'match' => ['profile.php']],
        ];
    } elseif ($uRole === 'admin') {
        $roleNav = [
            ['href' => 'admin.php',          'label' => 'Dashboard',        'match' => ['admin.php']],
            ['href' => 'admin_venues.php',   'label' => 'Verifikasi Venue', 'match' => ['admin_venues.php']],
            ['href' => 'admin_sports.php',   'label' => 'Kategori',         'match' => ['admin_sports.php']],
            ['href' => 'admin_users.php',    'label' => 'Pengguna',         'match' => ['admin_users.php']],
            ['href' => 'admin_bookings.php', 'label' => 'Booking',          'match' => ['admin_bookings.php']],
            ['href' => 'profile.php',        'label' => 'Profil',           'match' => ['profile.php']],
        ];
    }
}

// Tentukan mode lebar kontainer <main> (full-width, compact 920px, atau standar page-gutter)
$navLinks = array_merge($sharedNav, $roleNav);
$isFullWidth = !empty($fullWidthMain);
$isCompact = !empty($compactMain);
$extraMainClass = isset($mainClass) ? trim((string) $mainClass) : '';

$mainClasses = ['shell-main', 'w-full', 'flex-1'];
if (!$isFullWidth && !$isCompact) {
    $mainClasses[] = 'page-gutter py-7 sm:py-9';
} elseif (!$isFullWidth && $isCompact) {
    $mainClasses[] = 'mx-auto max-w-[920px] px-4 py-7 sm:px-8 sm:py-9';
}
if ($extraMainClass !== '') {
    $mainClasses[] = $extraMainClass;
}

$flash = pull_flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($docTitle) ?></title>
  <link rel="icon" type="image/svg+xml" href="<?= e(base_url('assets/img/favicon.svg')) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>">
</head>
<body>
  <div class="design-app flex min-h-screen flex-col" data-design="club">
    <!-- Bilah navigasi atas sticky dengan brand, menu sesuai peran, dan tombol aksi cepat -->
    <header class="site-header">
      <div class="site-header-inner page-gutter">
        <a href="<?= e(base_url('index.php')) ?>" class="site-brand">
          <span class="site-brand-mark" aria-hidden="true"><span></span></span>
          SportsCourt
        </a>

        <nav aria-label="Navigasi utama" class="site-nav">
          <?php foreach ($navLinks as $item): ?>
            <?php $isActive = in_array($currentScript, $item['match'], true); ?>
            <a
              href="<?= e(base_url($item['href'])) ?>"
              class="site-nav-link"
              <?= $isActive ? 'aria-current="page"' : '' ?>
            >
              <?= e($item['label']) ?>
            </a>
          <?php endforeach; ?>
          <?php if ($currentUser === null): ?>
            <a href="<?= e(base_url('register.php?type=owner')) ?>" class="site-nav-link">
              Untuk pemilik venue
            </a>
          <?php endif; ?>
        </nav>

        <div class="site-header-actions">
          <?php if ($currentUser !== null): ?>
            <?php if ($currentUser['role'] === 'customer'): ?>
              <a href="<?= e(base_url('explore.php#pencarian-venue')) ?>" class="sc-btn sc-btn-primary shrink-0 whitespace-nowrap">
                Buat Booking
              </a>
            <?php elseif ($currentUser['role'] === 'owner'): ?>
              <a href="<?= e(base_url('owner_venues.php?action=new')) ?>" class="sc-btn sc-btn-primary shrink-0 whitespace-nowrap">
                Tambah Venue
              </a>
            <?php endif; ?>
            <form method="post" action="<?= e(base_url('logout.php')) ?>" class="inline">
              <?= csrf_field() ?>
              <button type="submit" class="sc-btn sc-btn-ghost">Keluar</button>
            </form>
          <?php else: ?>
            <a href="<?= e(base_url('login.php')) ?>" class="site-login">Masuk</a>
            <a href="<?= e(base_url('register.php')) ?>" class="sc-btn sc-btn-primary">Daftar</a>
          <?php endif; ?>
        </div>
      </div>
    </header>

    <div class="flex flex-1 flex-col">
      <main class="<?= e(implode(' ', $mainClasses)) ?>">
        <?php // Tampilkan notifikasi flash satu-kali-tampil dari session bila tersedia ?>
        <?php if ($flash !== null): ?>
          <div class="<?= $isFullWidth ? 'page-gutter pt-4' : 'mb-5' ?>">
            <div role="alert" class="sc-alert <?= $flash['type'] === 'success' ? 'sc-alert-success' : ($flash['type'] === 'info' ? 'sc-alert-info' : 'sc-alert-error') ?>">
              <?= e($flash['message']) ?>
            </div>
          </div>
        <?php endif; ?>
