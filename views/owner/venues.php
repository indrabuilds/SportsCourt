<?php
declare(strict_types=1);
// Cegah akses langsung ke template view di luar controller
if (!defined('APP_NAME')) {
    http_response_code(403);
    exit;
}

/**
 * SportsCourt — View Daftar Venue Pemilik (views/owner/venues.php)
 * Menampilkan seluruh venue milik owner beserta status verifikasi, publikasi, dan jumlah lapangan.
 */
/** @var array<int, array<string, mixed>> $venues */
?>
<div class="page-intro">
  <div class="flex flex-wrap items-end justify-between gap-3">
    <div>
      <h1 class="page-title">Venue Milik Saya</h1>
      <p class="mt-2 max-w-xl text-sm leading-relaxed text-ink-soft">
        Venue baru berstatus menunggu verifikasi. Admin yang menyetujui atau menolak.
      </p>
    </div>
    <a href="<?= e(base_url('owner_venues.php?action=new')) ?>" class="sc-btn sc-btn-primary">
      Tambah venue
    </a>
  </div>
</div>

<?php // Daftar kartu venue milik owner atau empty-state pendaftaran pertama ?>
<?php if ($venues === []): ?>
  <section class="surface-card mt-8 p-6 text-center">
    <p class="text-sm text-ink-soft">Anda belum mendaftarkan venue olahraga.</p>
    <a href="<?= e(base_url('owner_venues.php?action=new')) ?>" class="sc-btn sc-btn-primary mt-4">
      Daftarkan Venue Pertama
    </a>
  </section>
<?php else: ?>
  <ul class="mt-8 grid gap-4 sm:grid-cols-2">
    <?php foreach ($venues as $venue): ?>
      <li>
        <a
          href="<?= e(base_url('owner_venue_detail.php?id=' . (int) $venue['id'])) ?>"
          class="block surface-card p-5 transition-colors hover:border-primary"
        >
          <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
              <h2 class="font-display text-lg font-semibold text-ink"><?= e($venue['name']) ?></h2>
              <p class="mt-1 text-sm text-ink-soft">
                <?= e($venue['city']) ?>, <?= e($venue['province']) ?> · <?= (int) $venue['courts_count'] ?> lapangan
              </p>
            </div>
            <div class="flex flex-wrap gap-2">
              <?= venue_badge_html((string) $venue['status']) ?>
              <?php if (empty($venue['is_active'])): ?>
                <span class="sc-badge sc-badge-quiet">Nonaktif</span>
              <?php endif; ?>
            </div>
          </div>
          <p class="mt-4 border-t border-line pt-3 text-sm font-semibold text-primary">
            Kelola Venue &amp; Lapangan →
          </p>
        </a>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>
