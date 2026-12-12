<?php
declare(strict_types=1);
// Cegah akses langsung ke template view di luar controller
if (!defined('APP_NAME')) {
    http_response_code(403);
    exit;
}

/**
 * SportsCourt — View Daftar Moderasi Venue Admin (views/admin/venues.php)
 * Menampilkan filter pencarian nama/kota/status, antrean venue terprioritas, dan paginasi.
 */
/** @var array<int, string> $allowedStatuses */
/** @var string $filterStatus */
/** @var string $filterQ */
/** @var string $filterCity */
/** @var int $currentPage */
/** @var int $lastPage */
/** @var array<int, array<string, mixed>> $venues */
/** @var Closure $buildAdminVenuesUrl */
?>
<div class="page-intro">
  <h1 class="page-title">Verifikasi &amp; Status Venue</h1>
  <p class="mt-2 max-w-xl text-sm leading-relaxed text-ink-soft">
    Setujui venue yang datanya lengkap, atau tolak dengan alasan yang bisa dibaca pemilik.
  </p>
</div>

<!-- 1. Filter daftar venue moderasi berdasarkan nama, kota, dan status verifikasi -->
<form method="get" action="<?= e(base_url('admin_venues.php')) ?>" class="surface-card mt-6 grid items-end gap-3 p-4 sm:grid-cols-4">
  <label class="block text-sm font-medium text-ink">
    Nama Venue
    <input type="text" name="q" value="<?= e($filterQ) ?>" placeholder="Cari nama venue" class="sc-field">
  </label>

  <label class="block text-sm font-medium text-ink">
    Kota
    <input type="text" name="city" value="<?= e($filterCity) ?>" placeholder="Contoh: Jakarta" class="sc-field">
  </label>

  <label class="block text-sm font-medium text-ink">
    Status
    <select name="status" data-autosubmit class="sc-field">
      <?php foreach ($allowedStatuses as $st): ?>
        <option value="<?= e($st) ?>" <?= $filterStatus === $st ? 'selected' : '' ?>>
          <?= e($st !== '' ? venue_status_label($st) : 'Semua status') ?>
        </option>
      <?php endforeach; ?>
    </select>
  </label>

  <button type="submit" class="sc-btn sc-btn-primary">Cari</button>
</form>

<?php // 2. Daftar kartu venue untuk diperiksa admin ?>
<?php if ($venues === []): ?>
  <p class="mt-6 text-sm text-ink-soft">Tidak ada venue pada filter ini.</p>
<?php else: ?>
  <ul class="mt-6 space-y-3">
    <?php foreach ($venues as $v): ?>
      <li>
        <a
          href="<?= e(base_url('admin_venues.php?id=' . (int) $v['id'])) ?>"
          class="flex flex-wrap items-center justify-between gap-3 surface-card p-5 transition-colors hover:border-primary"
        >
          <div>
            <p class="font-display text-base font-semibold text-ink"><?= e($v['name']) ?></p>
            <p class="mt-1 text-sm text-ink-soft">
              <?= e($v['city']) ?>, <?= e($v['province']) ?> · Pemilik: <?= e($v['owner_name']) ?> · <?= (int) $v['courts_count'] ?> lapangan
            </p>
          </div>
          <div class="flex items-center gap-2">
            <?= venue_badge_html((string) $v['status']) ?>
            <?php if (empty($v['is_active'])): ?>
              <span class="sc-badge sc-badge-quiet">Nonaktif</span>
            <?php endif; ?>
          </div>
        </a>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>

<?php // 3. Kontrol paginasi daftar venue ?>
<?php if ($lastPage > 1): ?>
  <div class="mt-4 flex items-center gap-3 text-sm">
    <?php if ($currentPage > 1): ?>
      <a href="<?= e($buildAdminVenuesUrl($currentPage - 1)) ?>" class="sc-btn sc-btn-line">Sebelumnya</a>
    <?php else: ?>
      <span class="sc-btn sc-btn-line opacity-50 cursor-not-allowed">Sebelumnya</span>
    <?php endif; ?>
    <span class="text-ink-soft">Halaman <?= $currentPage ?> dari <?= $lastPage ?></span>
    <?php if ($currentPage < $lastPage): ?>
      <a href="<?= e($buildAdminVenuesUrl($currentPage + 1)) ?>" class="sc-btn sc-btn-line">Berikutnya</a>
    <?php else: ?>
      <span class="sc-btn sc-btn-line opacity-50 cursor-not-allowed">Berikutnya</span>
    <?php endif; ?>
  </div>
<?php endif; ?>
