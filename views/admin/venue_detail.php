<?php
declare(strict_types=1);
// Cegah akses langsung ke template view di luar controller
if (!defined('APP_NAME')) {
    http_response_code(403);
    exit;
}

/**
 * SportsCourt — View Detail Moderasi Venue Admin (views/admin/venue_detail.php)
 * Menampilkan profil & pemilik venue, galeri foto, daftar lapangan, jam operasional,
 * serta panel aksi moderasi state-machine (approve, reject, suspend, reactivate).
 */
/** @var array<string, mixed> $venue */
/** @var int $detailId */
/** @var array<int, array<string, mixed>> $courts */
/** @var array<int, array<string, mixed>> $images */
/** @var array<int, array<string, mixed>> $hours */

$status = (string) $venue['status'];
$rawFacilities = json_decode((string) ($venue['facilities'] ?? '[]'), true);
$facilities = is_array($rawFacilities) ? $rawFacilities : [];
?>
<div class="page-intro">
  <a href="<?= e(base_url('admin_venues.php')) ?>" class="inline-flex items-center gap-2 text-sm font-medium text-primary hover:underline">
    <?= icon_svg('arrow-left', 16) ?> Kembali ke daftar
  </a>
  <div class="mt-3 flex flex-wrap items-center gap-3">
    <h1 class="page-title"><?= e($venue['name']) ?></h1>
    <?= venue_badge_html($status) ?>
  </div>
  <?php if (!empty($venue['status_reason'])): ?>
    <div class="sc-alert sc-alert-error mt-3 max-w-2xl">
      <strong>Alasan status saat ini:</strong> <?= e($venue['status_reason']) ?>
    </div>
  <?php endif; ?>
</div>

<!-- Kolom kiri: profil pemilik, alamat, fasilitas, galeri foto, dan daftar lapangan terdaftar -->
<div class="mt-6 grid items-start gap-6 lg:grid-cols-[7fr_5fr]">
  <div class="space-y-6">
    <section class="surface-card p-5 sm:p-6">
      <h2 class="section-title">Detail &amp; Pemilik Venue</h2>
      <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
        <div>
          <dt class="text-ink-soft">Pemilik</dt>
          <dd class="mt-0.5 font-medium text-ink"><?= e($venue['owner_name']) ?> (<?= e($venue['owner_email']) ?>)</dd>
        </div>
        <div>
          <dt class="text-ink-soft">Telepon</dt>
          <dd class="mt-0.5 font-medium text-ink"><?= !empty($venue['phone']) ? e($venue['phone']) : '—' ?></dd>
        </div>
        <div class="sm:col-span-2">
          <dt class="text-ink-soft">Alamat</dt>
          <dd class="mt-0.5 font-medium text-ink">
            <?= e($venue['address']) ?>, <?= e($venue['city']) ?>, <?= e($venue['province']) ?>
          </dd>
        </div>
        <div>
          <dt class="text-ink-soft">Zona Waktu</dt>
          <dd class="mt-0.5 font-medium text-ink"><?= e(VENUE_TIMEZONES[(string) $venue['timezone']] ?? $venue['timezone']) ?></dd>
        </div>
        <div>
          <dt class="text-ink-soft">Fasilitas</dt>
          <dd class="mt-0.5 font-medium text-ink">
            <?php
            $fLabels = [];
            foreach ($facilities as $fKey) {
                if (is_string($fKey) && isset(VENUE_FACILITIES[$fKey])) {
                    $fLabels[] = VENUE_FACILITIES[$fKey];
                }
            }
            echo $fLabels !== [] ? e(implode(', ', $fLabels)) : '—';
            ?>
          </dd>
        </div>
      </dl>
      <?php if (!empty($venue['description'])): ?>
        <p class="mt-4 border-t border-line pt-4 text-sm whitespace-pre-line text-ink-soft"><?= e($venue['description']) ?></p>
      <?php endif; ?>

      <?php if ($images !== []): ?>
        <div class="mt-4 grid gap-3 border-t border-line pt-4 sm:grid-cols-3">
          <?php foreach ($images as $img): ?>
            <img
              src="<?= e(base_url('assets/uploads/' . ltrim((string) $img['path'], '/'))) ?>"
              alt=""
              class="aspect-[16/10] w-full rounded-xl object-cover"
            >
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

    <section class="surface-card p-5 sm:p-6">
      <h2 class="section-title">Lapangan Terdaftar (<?= count($courts) ?>)</h2>
      <?php if ($courts === []): ?>
        <p class="mt-3 text-sm text-ink-soft">Pemilik belum menambahkan lapangan.</p>
      <?php else: ?>
        <ul class="mt-3 divide-y divide-line border-y border-line text-sm">
          <?php foreach ($courts as $c): ?>
            <li class="flex flex-wrap items-center justify-between gap-2 py-2.5">
              <span>
                <strong class="font-semibold text-ink"><?= e($c['name']) ?></strong>
                <span class="text-ink-soft"> · <?= e($c['sport_name']) ?> · <?= e(format_idr($c['price_per_hour'])) ?>/jam</span>
              </span>
              <span class="sc-badge <?= !empty($c['is_active']) ? 'sc-badge-open' : 'sc-badge-quiet' ?>">
                <?= !empty($c['is_active']) ? 'Aktif' : 'Nonaktif' ?>
              </span>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>
  </div>

  <!-- Kolom kanan: panel aksi moderasi state-machine (CSRF) dan ringkasan jam operasional -->
  <aside class="space-y-6">
    <section class="surface-card space-y-4 p-5 sm:p-6">
      <h2 class="section-title">Tindakan Moderasi</h2>

      <?php if (in_array($status, ['pending_verification', 'rejected'], true)): ?>
        <form method="post" action="<?= e(base_url('admin_venues.php?id=' . $detailId)) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="form_action" value="approve">
          <button type="submit" class="sc-btn sc-btn-primary w-full">Setujui Venue (Approve)</button>
        </form>
      <?php endif; ?>

      <?php if ($status === 'suspended'): ?>
        <form method="post" action="<?= e(base_url('admin_venues.php?id=' . $detailId)) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="form_action" value="reactivate">
          <button type="submit" class="sc-btn sc-btn-primary w-full">Aktifkan Kembali Venue</button>
        </form>
      <?php endif; ?>

      <?php if ($status === 'pending_verification'): ?>
        <form method="post" action="<?= e(base_url('admin_venues.php?id=' . $detailId)) ?>" class="space-y-3 border-t border-line pt-4">
          <?= csrf_field() ?>
          <input type="hidden" name="form_action" value="reject">
          <label class="block text-sm font-medium text-ink">
            Alasan Penolakan <span class="text-taken">(wajib)</span>
            <textarea name="reason" rows="3" maxlength="500" required placeholder="Jelaskan data yang perlu dilengkapi oleh pemilik venue..." class="sc-field"></textarea>
          </label>
          <button type="submit" class="sc-btn sc-btn-danger w-full">Tolak Pengajuan</button>
        </form>
      <?php endif; ?>

      <?php if ($status === 'approved'): ?>
        <form method="post" action="<?= e(base_url('admin_venues.php?id=' . $detailId)) ?>" class="space-y-3">
          <?= csrf_field() ?>
          <input type="hidden" name="form_action" value="suspend">
          <label class="block text-sm font-medium text-ink">
            Alasan Penangguhan <span class="text-taken">(wajib)</span>
            <textarea name="reason" rows="3" maxlength="500" required placeholder="Alasan penangguhan sementara venue..." class="sc-field"></textarea>
          </label>
          <button type="submit" class="sc-btn sc-btn-danger w-full">Tangguhkan Venue (Suspend)</button>
        </form>
      <?php endif; ?>
    </section>

    <section class="surface-card p-5 sm:p-6">
      <h2 class="section-title">Jam Operasional</h2>
      <ul class="mt-3 divide-y divide-line text-sm">
        <?php foreach ($hours as $h): ?>
          <?php $closed = !empty($h['is_closed']) || $h['open_hour'] === null || $h['close_hour'] === null; ?>
          <li class="flex justify-between py-2">
            <span class="text-ink"><?= e(DAY_NAMES_ID[(int) $h['day_of_week']] ?? '') ?></span>
            <span class="tabular-nums text-ink-soft">
              <?= $closed ? 'Tutup' : sprintf('%02d:00–%02d:00', (int) $h['open_hour'], (int) $h['close_hour']) ?>
            </span>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
  </aside>
</div>
