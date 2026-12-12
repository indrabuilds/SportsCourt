<?php
declare(strict_types=1);
// Cegah akses langsung ke template view di luar controller
if (!defined('APP_NAME')) {
    http_response_code(403);
    exit;
}

/**
 * SportsCourt — View Dashboard Pemilik Venue (views/owner/dashboard.php)
 * Menampilkan 4 metrik KPI utama pemilik, daftar 5 booking terbaru, dan pintasan navigasi.
 */
/** @var int $venuesCount */
/** @var int $courtsCount */
/** @var int $pendingBookingsCount */
/** @var int $confirmedUpcomingCount */
/** @var array<int, array<string, mixed>> $recentBookings */
?>
<div class="page-intro">
  <h1 class="page-title">Ringkasan Venue Owner</h1>
  <p class="mt-2 text-ink-soft">Pantau venue, lapangan, dan permintaan booking dari pelanggan.</p>
</div>

<!-- 1. Ringkasan 4 metrik KPI (venue, lapangan, antrean pending, booking terkonfirmasi) -->
<div class="mt-8 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
  <div class="stat-readout surface-card flex min-w-0 flex-col gap-1.5 p-4 sm:p-5">
    <span class="text-xs font-medium text-ink-soft">Total venue saya</span>
    <span class="font-display text-[1.875rem]/[1.2] font-semibold text-primary tabular-nums"><?= $venuesCount ?></span>
  </div>
  <div class="stat-readout surface-card flex min-w-0 flex-col gap-1.5 p-4 sm:p-5">
    <span class="text-xs font-medium text-ink-soft">Total lapangan</span>
    <span class="font-display text-[1.875rem]/[1.2] font-semibold text-primary tabular-nums"><?= $courtsCount ?></span>
  </div>
  <div class="stat-readout surface-card flex min-w-0 flex-col gap-1.5 p-4 sm:p-5">
    <span class="text-xs font-medium text-ink-soft">Booking menunggu</span>
    <span class="font-display text-[1.875rem]/[1.2] font-semibold text-primary tabular-nums"><?= $pendingBookingsCount ?></span>
  </div>
  <div class="stat-readout surface-card flex min-w-0 flex-col gap-1.5 p-4 sm:p-5">
    <span class="text-xs font-medium text-ink-soft">Booking dikonfirmasi</span>
    <span class="font-display text-[1.875rem]/[1.2] font-semibold text-primary tabular-nums"><?= $confirmedUpcomingCount ?></span>
  </div>
</div>

<!-- 2. Kolom kiri: daftar 5 booking terbaru; kolom kanan: tautan akses cepat manajemen -->
<div class="mt-8 grid items-start gap-6 lg:grid-cols-[2fr_1fr]">
  <section class="surface-card p-5 sm:p-6">
    <h2 class="section-title">Booking Terbaru</h2>
    <?php if ($recentBookings === []): ?>
      <p class="mt-2 text-sm text-ink-soft">Belum ada booking di venue Anda.</p>
    <?php else: ?>
      <ul class="mt-2 divide-y divide-line border-y border-line">
        <?php foreach ($recentBookings as $bk): ?>
          <?php $local = format_booking_local((string) $bk['start_at'], (string) $bk['end_at'], (string) $bk['timezone']); ?>
          <li class="py-3">
            <div class="booking-line-heading flex flex-wrap items-baseline justify-between gap-2">
              <p class="font-medium text-ink"><?= e($bk['venue_name']) ?> · <?= e($bk['court_name']) ?></p>
              <?= booking_badge_html((string) $bk['status']) ?>
            </div>
            <p class="mt-1 text-sm text-ink-soft">
              <?= e($bk['code']) ?> · <?= e($local['date']) ?> <?= e($local['start']) ?>-<?= e($local['end']) ?> · <?= e(format_idr($bk['total_price'])) ?>
            </p>
            <p class="mt-1 text-sm text-ink-soft">
              <?= e($bk['customer_name']) ?> · <?= !empty($bk['customer_phone']) ? e($bk['customer_phone']) : 'Telepon belum diisi' ?>
            </p>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <section class="surface-card space-y-3 p-5 sm:p-6">
    <h2 class="section-title">Akses Cepat</h2>
    <a href="<?= e(base_url('owner_venues.php')) ?>" class="sc-btn sc-btn-line w-full justify-start">
      <?= icon_svg('map-pin', 17, 'text-primary') ?>
      <span>Venue &amp; Court</span>
      <?= icon_svg('arrow-right', 16, 'ml-auto') ?>
    </a>
    <a href="<?= e(base_url('owner_bookings.php')) ?>" class="sc-btn sc-btn-line w-full justify-start">
      <?= icon_svg('calendar', 17, 'text-primary') ?>
      <span>Pesanan Masuk</span>
      <?= icon_svg('arrow-right', 16, 'ml-auto') ?>
    </a>
    <a href="<?= e(base_url('owner_venues.php?action=new')) ?>" class="sc-btn sc-btn-primary w-full">
      <?= icon_svg('plus', 17) ?>
      <span>Tambah Venue</span>
    </a>
  </section>
</div>
