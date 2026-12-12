<?php
declare(strict_types=1);
// Cegah akses langsung ke template view di luar controller
if (!defined('APP_NAME')) {
    http_response_code(403);
    exit;
}

/**
 * SportsCourt — View Daftar & Pembatalan Booking Pelanggan (views/customer/my_bookings.php)
 * Menampilkan metrik ringkas, filter status/periode, kartu riwayat booking,
 * panel pembatalan inline terproteksi CSRF, dan kontrol paginasi.
 */
/** @var array<string, mixed> $customer */
/** @var array<int, string> $allowedStatuses */
/** @var string $statusFilter */
/** @var string $periodFilter */
/** @var int $upcomingCount */
/** @var int $pendingCount */
/** @var int $currentPage */
/** @var int $lastPage */
/** @var array<int, array<string, mixed>> $bookings */
/** @var Closure $buildMyBookingsUrl */
?>
<div class="page-intro">
  <div class="flex flex-wrap items-center justify-between gap-3">
    <h1 class="page-title">Daftar Booking Saya</h1>
    <a href="<?= e(base_url('explore.php')) ?>" class="sc-btn sc-btn-primary">Cari Lapangan</a>
  </div>
</div>

<!-- 1. Ringkasan jumlah jadwal akan datang dan menunggu konfirmasi -->
<div class="mt-6 grid grid-cols-2 gap-4">
  <div class="stat-readout surface-card flex min-w-0 flex-col gap-1.5 p-4 sm:p-5">
    <span class="text-xs font-medium text-ink-soft">Akan datang</span>
    <span class="font-display text-[1.875rem]/[1.2] font-semibold text-primary tabular-nums"><?= $upcomingCount ?></span>
  </div>
  <div class="stat-readout surface-card flex min-w-0 flex-col gap-1.5 p-4 sm:p-5">
    <span class="text-xs font-medium text-ink-soft">Menunggu konfirmasi</span>
    <span class="font-display text-[1.875rem]/[1.2] font-semibold text-primary tabular-nums"><?= $pendingCount ?></span>
  </div>
</div>

<!-- 2. Filter status booking (pil) dan filter periode waktu (auto-submit) -->
<div class="mt-6 flex flex-wrap items-end justify-between gap-3">
  <div role="group" aria-label="Status booking" class="flex flex-wrap gap-2">
    <?php foreach ($allowedStatuses as $st): ?>
      <?php $isActive = ($statusFilter === $st); ?>
      <a
        href="<?= e($buildMyBookingsUrl(['status' => $st, 'page' => 1])) ?>"
        aria-pressed="<?= $isActive ? 'true' : 'false' ?>"
        class="status-filter"
      >
        <?= e($st !== '' ? booking_status_label($st) : 'Semua Status') ?>
      </a>
    <?php endforeach; ?>
  </div>

  <form method="get" action="<?= e(base_url('my_bookings.php')) ?>" class="text-sm text-ink">
    <?php if ($statusFilter !== ''): ?>
      <input type="hidden" name="status" value="<?= e($statusFilter) ?>">
    <?php endif; ?>
    <label class="block font-medium">
      Waktu
      <select name="period" data-autosubmit class="sc-field min-w-[160px]">
        <option value="" <?= $periodFilter === '' ? 'selected' : '' ?>>Semua</option>
        <option value="upcoming" <?= $periodFilter === 'upcoming' ? 'selected' : '' ?>>Akan datang</option>
        <option value="past" <?= $periodFilter === 'past' ? 'selected' : '' ?>>Sudah lewat</option>
      </select>
    </label>
  </form>
</div>

<?php // 3. Daftar kartu booking pelanggan beserta panel form pembatalan inline bila memenuhi syarat ?>
<?php if ($bookings === []): ?>
  <p class="mt-6 text-sm text-ink-soft">Belum ada booking pada filter ini.</p>
<?php else: ?>
  <ul class="mt-6 space-y-3">
    <?php foreach ($bookings as $bk): ?>
      <?php
      $bid = (int) $bk['id'];
      $local = format_booking_local((string) $bk['start_at'], (string) $bk['end_at'], (string) $bk['timezone']);
      $canCancel = can_user_cancel_booking($customer, $bk);
      ?>
      <li class="surface-card p-5">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
          <p class="text-base font-semibold text-ink">
            <?= e($bk['venue_name']) ?> · <?= e($bk['court_name']) ?>
          </p>
          <?= booking_badge_html((string) $bk['status']) ?>
        </div>
        <p class="mt-1 text-sm text-ink-soft">
          <?= e($bk['code']) ?> · <?= e($local['date']) ?> <?= e($local['start']) ?>–<?= e($local['end']) ?> · <?= e(format_idr($bk['total_price'])) ?>
        </p>
        <?php if (!empty($bk['notes'])): ?>
          <p class="mt-1 text-sm text-ink-soft"><?= e($bk['notes']) ?></p>
        <?php endif; ?>

        <?php if ($canCancel): ?>
          <div class="mt-3">
            <button
              type="button"
              data-toggle-target="#cancel-panel-<?= $bid ?>"
              class="sc-btn sc-btn-line"
            >
              Batalkan
            </button>

            <form
              id="cancel-panel-<?= $bid ?>"
              method="post"
              action="<?= e(base_url('my_bookings.php')) ?>"
              class="sc-hidden mt-3 space-y-2 rounded-xl border border-line bg-panel p-4"
            >
              <?= csrf_field() ?>
              <input type="hidden" name="form_action" value="cancel_booking">
              <input type="hidden" name="booking_id" value="<?= $bid ?>">
              <input type="hidden" name="return_status" value="<?= e($statusFilter) ?>">
              <input type="hidden" name="return_period" value="<?= e($periodFilter) ?>">

              <label for="reason-<?= $bid ?>" class="block text-sm font-medium text-ink">
                Alasan pembatalan <span class="font-normal text-ink-soft">(opsional)</span>
                <textarea
                  id="reason-<?= $bid ?>"
                  name="reason"
                  maxlength="500"
                  rows="2"
                  class="sc-field"
                ></textarea>
              </label>

              <div class="flex flex-wrap gap-2">
                <button type="submit" class="sc-btn sc-btn-primary">Batalkan booking</button>
                <button
                  type="button"
                  data-toggle-target="#cancel-panel-<?= $bid ?>"
                  data-toggle-mode="hide"
                  class="sc-btn sc-btn-line"
                >
                  Tutup
                </button>
              </div>
            </form>
          </div>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>

<?php // 4. Navigasi paginasi daftar booking ?>
<?php if ($lastPage > 1): ?>
  <div class="mt-4 flex items-center gap-3 text-sm">
    <?php if ($currentPage > 1): ?>
      <a href="<?= e($buildMyBookingsUrl(['page' => $currentPage - 1])) ?>" class="sc-btn sc-btn-line">Sebelumnya</a>
    <?php else: ?>
      <span class="sc-btn sc-btn-line opacity-50 cursor-not-allowed">Sebelumnya</span>
    <?php endif; ?>

    <span class="text-ink-soft">Halaman <?= $currentPage ?> dari <?= $lastPage ?></span>

    <?php if ($currentPage < $lastPage): ?>
      <a href="<?= e($buildMyBookingsUrl(['page' => $currentPage + 1])) ?>" class="sc-btn sc-btn-line">Berikutnya</a>
    <?php else: ?>
      <span class="sc-btn sc-btn-line opacity-50 cursor-not-allowed">Berikutnya</span>
    <?php endif; ?>
  </div>
<?php endif; ?>
