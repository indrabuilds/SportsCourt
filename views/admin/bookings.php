<?php
declare(strict_types=1);
// Cegah akses langsung ke template view di luar controller
if (!defined('APP_NAME')) {
    http_response_code(403);
    exit;
}

/**
 * SportsCourt — View Pantauan Booking Global Admin (views/admin/bookings.php)
 * Menyediakan filter read-only (status, venue, rentang tanggal), daftar transaksi, dan paginasi.
 */
/** @var array<int, string> $allowedStatuses */
/** @var string $filterStatus */
/** @var int $filterVenueId */
/** @var string $dateFrom */
/** @var string $dateTo */
/** @var array<int, array<string, mixed>> $allVenues */
/** @var int $currentPage */
/** @var int $lastPage */
/** @var array<int, array<string, mixed>> $bookings */
/** @var Closure $buildAdminBookingsUrl */
?>
<div class="page-intro">
  <a href="<?= e(base_url('admin.php')) ?>" class="inline-flex items-center gap-2 text-sm font-medium text-primary hover:underline">
    <?= icon_svg('arrow-left', 16) ?> Kembali ke ringkasan
  </a>
  <h1 class="page-title mt-3">Pantauan Booking Global</h1>
  <p class="mt-2 max-w-xl text-sm leading-relaxed text-ink-soft">
    Tampilan audit hanya-baca (read-only) untuk memantau seluruh transaksi jadwal dan riwayat perubahan status.
  </p>
</div>

<!-- 1. Form filter pantauan global berdasarkan status, venue, dan rentang tanggal -->
<form method="get" action="<?= e(base_url('admin_bookings.php')) ?>" class="surface-card mt-6 grid items-end gap-3 p-4 sm:grid-cols-5">
  <label class="block text-sm font-medium text-ink">
    Status
    <select name="status" class="sc-field">
      <?php foreach ($allowedStatuses as $st): ?>
        <option value="<?= e($st) ?>" <?= $filterStatus === $st ? 'selected' : '' ?>>
          <?= e($st !== '' ? booking_status_label($st) : 'Semua') ?>
        </option>
      <?php endforeach; ?>
    </select>
  </label>

  <label class="block text-sm font-medium text-ink sm:col-span-2">
    Venue
    <select name="venue_id" class="sc-field">
      <option value="">Semua venue</option>
      <?php foreach ($allVenues as $av): ?>
        <option value="<?= (int) $av['id'] ?>" <?= $filterVenueId === (int) $av['id'] ? 'selected' : '' ?>>
          <?= e($av['name']) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </label>

  <label class="block text-sm font-medium text-ink">
    Dari Tanggal
    <input type="date" name="date_from" value="<?= e($dateFrom) ?>" class="sc-field">
  </label>

  <div class="flex items-end gap-2">
    <label class="block flex-1 text-sm font-medium text-ink">
      Sampai
      <input type="date" name="date_to" value="<?= e($dateTo) ?>" class="sc-field">
    </label>
    <button type="submit" class="sc-btn sc-btn-primary">Filter</button>
  </div>
</form>

<?php // 2. Daftar transaksi booking global (klik untuk melihat lini masa audit status) ?>
<?php if ($bookings === []): ?>
  <p class="mt-6 text-sm text-ink-soft">Tidak ada booking pada filter ini.</p>
<?php else: ?>
  <ul class="mt-6 space-y-3">
    <?php foreach ($bookings as $bk): ?>
      <?php $local = format_booking_local((string) $bk['start_at'], (string) $bk['end_at'], (string) $bk['timezone']); ?>
      <li>
        <a
          href="<?= e(base_url('admin_bookings.php?id=' . (int) $bk['id'])) ?>"
          class="flex flex-wrap items-center justify-between gap-3 surface-card p-5 transition-colors hover:border-primary"
        >
          <div>
            <p class="font-semibold text-ink">
              <?= e($bk['code']) ?> · <?= e($bk['venue_name']) ?> · <?= e($bk['court_name']) ?>
            </p>
            <p class="mt-1 text-sm text-ink-soft">
              <?= e($local['date']) ?> <?= e($local['start']) ?>–<?= e($local['end']) ?> · Pelanggan: <?= e($bk['customer_name']) ?> · <?= e(format_idr($bk['total_price'])) ?>
            </p>
          </div>
          <?= booking_badge_html((string) $bk['status']) ?>
        </a>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>

<?php // 3. Kontrol paginasi pantauan booking ?>
<?php if ($lastPage > 1): ?>
  <div class="mt-4 flex items-center gap-3 text-sm">
    <?php if ($currentPage > 1): ?>
      <a href="<?= e($buildAdminBookingsUrl($currentPage - 1)) ?>" class="sc-btn sc-btn-line">Sebelumnya</a>
    <?php else: ?>
      <span class="sc-btn sc-btn-line opacity-50 cursor-not-allowed">Sebelumnya</span>
    <?php endif; ?>
    <span class="text-ink-soft">Halaman <?= $currentPage ?> dari <?= $lastPage ?></span>
    <?php if ($currentPage < $lastPage): ?>
      <a href="<?= e($buildAdminBookingsUrl($currentPage + 1)) ?>" class="sc-btn sc-btn-line">Berikutnya</a>
    <?php else: ?>
      <span class="sc-btn sc-btn-line opacity-50 cursor-not-allowed">Berikutnya</span>
    <?php endif; ?>
  </div>
<?php endif; ?>
