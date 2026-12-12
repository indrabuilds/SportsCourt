<?php
declare(strict_types=1);
// Cegah akses langsung ke template view di luar controller
if (!defined('APP_NAME')) {
    http_response_code(403);
    exit;
}

/**
 * SportsCourt — View Dashboard Admin Platform (views/admin/dashboard.php)
 * Menampilkan 5 metrik global platform, antrean verifikasi venue, dan distribusi status booking.
 */
/** @var int $usersCount */
/** @var int $ownersCount */
/** @var int $approvedVenuesCount */
/** @var int $courtsCount */
/** @var int $pendingVenuesCount */
/** @var array<int, array<string, mixed>> $pendingVenues */
/** @var array<string, int> $bookingsByStatus */
?>
<div class="page-intro">
  <h1 class="page-title">Dashboard Admin Platform</h1>
  <p class="mt-2 text-ink-soft">Pantau aktivitas booking, status venue, dan pengguna SportsCourt.</p>
</div>

<!-- 1. Ringkasan 5 metrik global platform (pengguna, pemilik, venue disetujui, lapangan, pending) -->
<div class="mt-8 grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-5">
  <div class="stat-readout surface-card flex min-w-0 flex-col gap-1.5 p-4 sm:p-5">
    <span class="text-xs font-medium text-ink-soft">Total pengguna</span>
    <span class="font-display text-[1.875rem]/[1.2] font-semibold text-primary tabular-nums"><?= $usersCount ?></span>
  </div>
  <div class="stat-readout surface-card flex min-w-0 flex-col gap-1.5 p-4 sm:p-5">
    <span class="text-xs font-medium text-ink-soft">Pemilik venue</span>
    <span class="font-display text-[1.875rem]/[1.2] font-semibold text-primary tabular-nums"><?= $ownersCount ?></span>
  </div>
  <div class="stat-readout surface-card flex min-w-0 flex-col gap-1.5 p-4 sm:p-5">
    <span class="text-xs font-medium text-ink-soft">Venue disetujui</span>
    <span class="font-display text-[1.875rem]/[1.2] font-semibold text-primary tabular-nums"><?= $approvedVenuesCount ?></span>
  </div>
  <div class="stat-readout surface-card flex min-w-0 flex-col gap-1.5 p-4 sm:p-5">
    <span class="text-xs font-medium text-ink-soft">Total lapangan</span>
    <span class="font-display text-[1.875rem]/[1.2] font-semibold text-primary tabular-nums"><?= $courtsCount ?></span>
  </div>
  <div class="stat-readout surface-card flex min-w-0 flex-col gap-1.5 p-4 sm:p-5">
    <span class="text-xs font-medium text-ink-soft">Menunggu verifikasi</span>
    <span class="font-display text-[1.875rem]/[1.2] font-semibold text-primary tabular-nums"><?= $pendingVenuesCount ?></span>
  </div>
</div>

<!-- 2. Kolom kiri: antrean venue menunggu verifikasi; kolom kanan: ringkasan 6 status booking -->
<div class="mt-8 grid items-start gap-6 lg:grid-cols-[7fr_5fr]">
  <section class="surface-card p-5 sm:p-6">
    <h2 class="section-title">Perlu Tindak Lanjut</h2>
    <?php if ($pendingVenues === []): ?>
      <p class="mt-4 text-sm text-ink-soft">Tidak ada venue yang menunggu verifikasi.</p>
    <?php else: ?>
      <ul class="mt-4 divide-y divide-line border-y border-line">
        <?php foreach ($pendingVenues as $pv): ?>
          <li>
            <a
              href="<?= e(base_url('admin_venues.php?id=' . (int) $pv['id'])) ?>"
              class="flex items-center justify-between gap-3 py-3 text-primary hover:underline"
            >
              <span>
                <span class="block font-semibold"><?= e($pv['name']) ?></span>
                <span class="mt-1 block text-xs text-ink-soft"><?= e($pv['city']) ?> · <?= e($pv['owner_name']) ?></span>
              </span>
              <?= icon_svg('arrow-right', 16, 'shrink-0') ?>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
    <a href="<?= e(base_url('admin_venues.php')) ?>" class="sc-btn sc-btn-primary mt-4">Verifikasi Venue</a>
  </section>

  <section class="surface-card p-5 sm:p-6">
    <h2 class="section-title">Ringkasan Status Booking</h2>
    <dl class="mt-3 divide-y divide-line">
      <?php foreach ($bookingsByStatus as $st => $cnt): ?>
        <div class="flex items-center justify-between gap-3 py-2.5 text-sm">
          <dt class="text-ink-soft"><?= e(booking_status_label($st)) ?></dt>
          <dd class="font-semibold text-primary tabular-nums"><?= $cnt ?></dd>
        </div>
      <?php endforeach; ?>
    </dl>
    <a href="<?= e(base_url('admin_bookings.php')) ?>" class="sc-btn sc-btn-line mt-4">Pantau Booking</a>
  </section>
</div>
