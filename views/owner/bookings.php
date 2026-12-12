<?php
declare(strict_types=1);
// Cegah akses langsung ke template view di luar controller
if (!defined('APP_NAME')) {
    http_response_code(403);
    exit;
}

/**
 * SportsCourt — View Manajemen Pesanan Masuk Owner (views/owner/bookings.php)
 * Menampilkan filter multi-kriteria (venue, lapangan, status, rentang tanggal), daftar booking masuk,
 * aksi konfirmasi/tolak/batalkan beserta panel alasan inline, dan paginasi.
 */
/** @var array<string, mixed> $owner */
/** @var array<int, array<string, mixed>> $ownerVenues */
/** @var array<int, array<string, mixed>> $venueCourts */
/** @var int $filterVenueId */
/** @var int $filterCourtId */
/** @var array<int, string> $allowedStatuses */
/** @var string $filterStatus */
/** @var string $dateFrom */
/** @var string $dateTo */
/** @var int $currentPage */
/** @var int $lastPage */
/** @var array<int, array<string, mixed>> $bookings */
/** @var Closure $buildOwnerBookingsUrl */

$nowUtc = gmdate('Y-m-d H:i:s');
?>
<div class="page-intro">
  <h1 class="page-title">Permintaan Booking Masuk</h1>
  <p class="mt-2 max-w-xl text-sm leading-relaxed text-ink-soft">
    Konfirmasi atau tolak pengajuan yang masih menunggu. Pembatalan booking yang sudah dikonfirmasi wajib disertai alasan.
  </p>
</div>

<!-- 1. Filter pesanan berdasarkan venue (auto-submit), lapangan, status, dan rentang tanggal -->
<form method="get" action="<?= e(base_url('owner_bookings.php')) ?>" class="surface-card mt-6 grid items-end gap-3 p-4 sm:grid-cols-5">
  <label class="block text-sm font-medium text-ink">
    Venue
    <select name="venue_id" data-autosubmit class="sc-field">
      <option value="">Semua venue</option>
      <?php foreach ($ownerVenues as $ov): ?>
        <option value="<?= (int) $ov['id'] ?>" <?= $filterVenueId === (int) $ov['id'] ? 'selected' : '' ?>>
          <?= e($ov['name']) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </label>

  <label class="block text-sm font-medium text-ink">
    Lapangan
    <select name="court_id" class="sc-field" <?= $venueCourts === [] ? 'disabled' : '' ?>>
      <option value="">Semua lapangan</option>
      <?php foreach ($venueCourts as $vc): ?>
        <option value="<?= (int) $vc['id'] ?>" <?= $filterCourtId === (int) $vc['id'] ? 'selected' : '' ?>>
          <?= e($vc['name']) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </label>

  <label class="block text-sm font-medium text-ink">
    Status
    <select name="status" class="sc-field">
      <?php foreach ($allowedStatuses as $st): ?>
        <option value="<?= e($st) ?>" <?= $filterStatus === $st ? 'selected' : '' ?>>
          <?= e($st !== '' ? booking_status_label($st) : 'Semua status') ?>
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

<?php // 2. Daftar pesanan masuk beserta tombol aksi state-machine (konfirmasi, tolak, batalkan) ?>
<?php if ($bookings === []): ?>
  <p class="mt-6 text-sm text-ink-soft">Belum ada pesanan pada filter ini.</p>
<?php else: ?>
  <ul class="mt-6 space-y-3">
    <?php foreach ($bookings as $bk): ?>
      <?php
      $bid = (int) $bk['id'];
      $local = format_booking_local((string) $bk['start_at'], (string) $bk['end_at'], (string) $bk['timezone']);
      $isPendingActive = ($bk['status'] === 'pending' && ($bk['expires_at'] === null || $bk['expires_at'] > $nowUtc));
      $canConfirm = $isPendingActive && $bk['venue_status'] === 'approved' && $bk['venue_deleted_at'] === null && $bk['court_deleted_at'] === null;
      $canOwnerCancel = can_user_cancel_booking($owner, $bk);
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
        <p class="mt-1 text-sm text-ink-soft">
          Pelanggan: <strong class="font-medium text-ink"><?= e($bk['customer_name']) ?></strong>
          · <?= !empty($bk['customer_phone']) ? e($bk['customer_phone']) : e($bk['customer_email']) ?>
        </p>
        <?php if (!empty($bk['notes'])): ?>
          <p class="mt-1 text-sm text-ink-soft">Catatan: <?= e($bk['notes']) ?></p>
        <?php endif; ?>

        <?php if ($isPendingActive || $canOwnerCancel): ?>
          <div class="mt-3 flex flex-wrap gap-2">
            <?php if ($canConfirm): ?>
              <form method="post" action="<?= e(base_url('owner_bookings.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="form_action" value="confirm">
                <input type="hidden" name="booking_id" value="<?= $bid ?>">
                <button type="submit" class="sc-btn sc-btn-primary">Konfirmasi</button>
              </form>
            <?php endif; ?>

            <?php if ($isPendingActive): ?>
              <button type="button" data-toggle-target="#reject-panel-<?= $bid ?>" class="sc-btn sc-btn-line">
                Tolak
              </button>
            <?php endif; ?>

            <?php if ($canOwnerCancel): ?>
              <button type="button" data-toggle-target="#owner-cancel-panel-<?= $bid ?>" class="sc-btn sc-btn-line">
                Batalkan Booking
              </button>
            <?php endif; ?>
          </div>

          <?php if ($isPendingActive): ?>
            <form
              id="reject-panel-<?= $bid ?>"
              method="post"
              action="<?= e(base_url('owner_bookings.php')) ?>"
              class="sc-hidden mt-3 space-y-2 rounded-xl border border-line bg-panel p-4"
            >
              <?= csrf_field() ?>
              <input type="hidden" name="form_action" value="reject">
              <input type="hidden" name="booking_id" value="<?= $bid ?>">
              <label class="block text-sm font-medium text-ink">
                Alasan penolakan <span class="font-normal text-ink-soft">(opsional)</span>
                <textarea name="reason" rows="2" maxlength="500" class="sc-field"></textarea>
              </label>
              <div class="flex gap-2">
                <button type="submit" class="sc-btn sc-btn-danger">Tolak Pengajuan</button>
                <button type="button" data-toggle-target="#reject-panel-<?= $bid ?>" data-toggle-mode="hide" class="sc-btn sc-btn-line">Tutup</button>
              </div>
            </form>
          <?php endif; ?>

          <?php if ($canOwnerCancel): ?>
            <form
              id="owner-cancel-panel-<?= $bid ?>"
              method="post"
              action="<?= e(base_url('owner_bookings.php')) ?>"
              class="sc-hidden mt-3 space-y-2 rounded-xl border border-line bg-panel p-4"
            >
              <?= csrf_field() ?>
              <input type="hidden" name="form_action" value="cancel">
              <input type="hidden" name="booking_id" value="<?= $bid ?>">
              <label class="block text-sm font-medium text-ink">
                Alasan pembatalan <span class="font-normal text-taken">(wajib diisi)</span>
                <textarea name="reason" rows="2" maxlength="500" required class="sc-field"></textarea>
              </label>
              <div class="flex gap-2">
                <button type="submit" class="sc-btn sc-btn-danger">Batalkan Booking</button>
                <button type="button" data-toggle-target="#owner-cancel-panel-<?= $bid ?>" data-toggle-mode="hide" class="sc-btn sc-btn-line">Tutup</button>
              </div>
            </form>
          <?php endif; ?>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>

<?php // 3. Kontrol paginasi daftar pesanan ?>
<?php if ($lastPage > 1): ?>
  <div class="mt-4 flex items-center gap-3 text-sm">
    <?php if ($currentPage > 1): ?>
      <a href="<?= e($buildOwnerBookingsUrl($currentPage - 1)) ?>" class="sc-btn sc-btn-line">Sebelumnya</a>
    <?php else: ?>
      <span class="sc-btn sc-btn-line opacity-50 cursor-not-allowed">Sebelumnya</span>
    <?php endif; ?>
    <span class="text-ink-soft">Halaman <?= $currentPage ?> dari <?= $lastPage ?></span>
    <?php if ($currentPage < $lastPage): ?>
      <a href="<?= e($buildOwnerBookingsUrl($currentPage + 1)) ?>" class="sc-btn sc-btn-line">Berikutnya</a>
    <?php else: ?>
      <span class="sc-btn sc-btn-line opacity-50 cursor-not-allowed">Berikutnya</span>
    <?php endif; ?>
  </div>
<?php endif; ?>
