<?php
declare(strict_types=1);
// Cegah akses langsung ke template view di luar controller
if (!defined('APP_NAME')) {
    http_response_code(403);
    exit;
}

/**
 * SportsCourt — View Dashboard Pelanggan (views/customer/dashboard.php)
 * Menampilkan kartu profil pelanggan, metrik ringkas, daftar jadwal mendatang,
 * dan 5 riwayat booking terbaru.
 */
/** @var array<string, mixed> $customer */
/** @var string $initials */
/** @var int $upcomingCount */
/** @var int $pendingCount */
/** @var array<int, array<string, mixed>> $upcomingBookings */
/** @var array<int, array<string, mixed>> $recentBookings */
?>
<!-- 1. Kartu header identitas pelanggan dan pintasan ke pengaturan profil -->
<div class="page-intro">
  <header class="surface-card flex flex-wrap items-center gap-4 p-5 sm:p-6">
    <span aria-hidden="true" class="grid size-14 shrink-0 place-items-center rounded-full bg-primary-soft font-display text-xl font-semibold text-primary sm:size-16">
      <?= e($initials) ?>
    </span>
    <div class="min-w-0 flex-1">
      <h1 class="page-title wrap-break-word"><?= e($customer['name']) ?></h1>
      <p class="mt-1 break-all text-ink-soft"><?= e($customer['email']) ?></p>
      <div class="mt-2"><span class="sc-badge sc-badge-open">Pelanggan</span></div>
    </div>
    <a href="<?= e(base_url('profile.php')) ?>" class="sc-btn sc-btn-line">
      <?= icon_svg('settings', 16) ?> Pengaturan
    </a>
  </header>
</div>

<!-- 2. Kartu KPI ringkasan jumlah booking mendatang dan menunggu konfirmasi -->
<div class="mt-6 grid gap-4 sm:grid-cols-2">
  <div class="stat-readout surface-card flex min-w-0 flex-col gap-1.5 p-4 sm:p-5">
    <span class="text-xs font-medium text-ink-soft">Booking akan datang</span>
    <span class="font-display text-[1.875rem]/[1.2] font-semibold text-primary tabular-nums"><?= $upcomingCount ?></span>
  </div>
  <div class="stat-readout surface-card flex min-w-0 flex-col gap-1.5 p-4 sm:p-5">
    <span class="text-xs font-medium text-ink-soft">Menunggu konfirmasi</span>
    <span class="font-display text-[1.875rem]/[1.2] font-semibold text-primary tabular-nums"><?= $pendingCount ?></span>
  </div>
</div>

<!-- 3. Daftar jadwal mendatang yang masih aktif -->
<section class="surface-card mt-6 p-5 sm:p-6">
  <div class="flex flex-wrap items-center justify-between gap-3">
    <h2 class="section-title">Jadwal Mendatang</h2>
    <a href="<?= e(base_url('explore.php')) ?>" class="sc-btn sc-btn-line">Cari Lapangan</a>
  </div>
  <?php if ($upcomingBookings === []): ?>
    <p class="mt-2 text-sm text-ink-soft">Belum ada jadwal yang masih berjalan.</p>
  <?php else: ?>
    <ul class="mt-2 divide-y divide-line border-y border-line">
      <?php foreach ($upcomingBookings as $bk): ?>
        <?php $local = format_booking_local((string) $bk['start_at'], (string) $bk['end_at'], (string) $bk['timezone']); ?>
        <li class="py-3">
          <div class="booking-line-heading flex flex-wrap items-baseline justify-between gap-2">
            <p class="font-medium text-ink"><?= e($bk['venue_name']) ?> · <?= e($bk['court_name']) ?></p>
            <?= booking_badge_html((string) $bk['status']) ?>
          </div>
          <p class="mt-1 text-sm text-ink-soft">
            <?= e($bk['code']) ?> · <?= e($local['date']) ?> <?= e($local['start']) ?>-<?= e($local['end']) ?> · <?= e(format_idr($bk['total_price'])) ?>
          </p>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>

<!-- 4. Daftar 5 riwayat pengajuan booking terakhir -->
<section class="surface-card mt-6 p-5 sm:p-6">
  <div class="flex flex-wrap items-center justify-between gap-3">
    <h2 class="section-title">Riwayat Booking Terakhir</h2>
    <a href="<?= e(base_url('my_bookings.php')) ?>" class="sc-btn sc-btn-line">Lihat Semua</a>
  </div>
  <?php if ($recentBookings === []): ?>
    <p class="mt-2 text-sm text-ink-soft">Belum ada booking.</p>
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
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>
