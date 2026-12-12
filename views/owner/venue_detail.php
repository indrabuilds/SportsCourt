<?php
declare(strict_types=1);
// Cegah akses langsung ke template view di luar controller
if (!defined('APP_NAME')) {
    http_response_code(403);
    exit;
}

/**
 * SportsCourt — View Manajemen Detail Venue Owner (views/owner/venue_detail.php)
 * Terdiri dari 6 panel: Daftar Lapangan, Galeri Foto, Informasi Venue, Jam Operasional,
 * Blokir Jadwal Lapangan, dan Zona Bahaya (Hapus Venue). Seluruh kontrol dikunci saat suspended.
 */
/** @var array<string, mixed> $venue */
/** @var int $venueId */
/** @var bool $isSuspended */
/** @var array<int, array<string, mixed>> $images */
/** @var array<int, array<string, mixed>> $courts */
/** @var array<int, array<string, mixed>> $hoursByDay */
/** @var array<int, array<string, mixed>> $blocks */
/** @var array<int, mixed> $selectedFacilities */

// Nonaktifkan seluruh input form bila venue berstatus suspended oleh admin
$disabledAttr = $isSuspended ? 'disabled' : '';
$todayLocal = venue_today_date((string) $venue['timezone']);
?>
<div class="page-intro">
  <a href="<?= e(base_url('owner_venues.php')) ?>" class="inline-flex items-center gap-2 text-sm font-medium text-primary hover:underline">
    <?= icon_svg('arrow-left', 16) ?> Kembali ke daftar venue
  </a>

  <div class="mt-3 flex flex-wrap items-start justify-between gap-4">
    <div>
      <h1 class="page-title"><?= e($venue['name']) ?></h1>
      <div class="mt-2 flex flex-wrap items-center gap-2">
        <?= venue_badge_html((string) $venue['status']) ?>
        <span class="sc-badge <?= !empty($venue['is_active']) ? 'sc-badge-open' : 'sc-badge-quiet' ?>">
          <?= !empty($venue['is_active']) ? 'Publikasi Aktif' : 'Nonaktif' ?>
        </span>
      </div>
      <?php if (!empty($venue['status_reason'])): ?>
        <div class="sc-alert sc-alert-error mt-3 max-w-2xl">
          <strong>Catatan Admin:</strong> <?= e($venue['status_reason']) ?>
        </div>
      <?php endif; ?>
      <?php if ($isSuspended): ?>
        <p class="mt-2 text-sm font-medium text-taken">
          Venue ini sedang ditangguhkan oleh admin. Seluruh pengeditan dikunci hingga admin mengaktifkan kembali venue.
        </p>
      <?php endif; ?>
    </div>

    <div class="flex flex-wrap gap-2">
      <?php if ($venue['status'] === 'approved' && !empty($venue['is_active'])): ?>
        <a href="<?= e(base_url('venue.php?id=' . $venueId)) ?>" class="sc-btn sc-btn-line">Lihat Halaman Publik</a>
      <?php endif; ?>
      <?php if (!$isSuspended): ?>
        <form method="post" action="<?= e(base_url('owner_venue_detail.php?id=' . $venueId)) ?>" class="inline">
          <?= csrf_field() ?>
          <input type="hidden" name="form_action" value="toggle_active">
          <button type="submit" class="sc-btn sc-btn-line">
            <?= !empty($venue['is_active']) ? 'Nonaktifkan Venue' : 'Aktifkan Venue' ?>
          </button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- 1. Daftar Lapangan (Courts) -->
<section class="surface-card mt-6 p-5 sm:p-6" aria-labelledby="courts-section-title">
  <div class="flex flex-wrap items-center justify-between gap-3">
    <div>
      <h2 id="courts-section-title" class="section-title">Lapangan (Courts)</h2>
      <p class="mt-0.5 text-sm text-ink-soft">Kelola tarif per jam, kategori olahraga, dan ketersediaan tiap lapangan.</p>
    </div>
    <?php if (!$isSuspended): ?>
      <a href="<?= e(base_url('owner_court_form.php?venue_id=' . $venueId)) ?>" class="sc-btn sc-btn-primary">
        <?= icon_svg('plus', 16) ?> Tambah Lapangan
      </a>
    <?php endif; ?>
  </div>

  <?php if ($courts === []): ?>
    <p class="mt-4 text-sm text-ink-soft">Belum ada lapangan di venue ini. Tambahkan minimal 1 lapangan agar pelanggan bisa mengajukan booking.</p>
  <?php else: ?>
    <ul class="mt-4 divide-y divide-line border-y border-line">
      <?php foreach ($courts as $court): ?>
        <li class="flex flex-wrap items-center justify-between gap-3 py-3.5">
          <div class="flex items-center gap-3 min-w-0">
            <?php if (!empty($court['image_path'])): ?>
              <img src="<?= e(base_url('assets/uploads/' . ltrim((string) $court['image_path'], '/'))) ?>" alt="" class="size-12 shrink-0 rounded-lg object-cover">
            <?php endif; ?>
            <div class="min-w-0">
              <p class="font-semibold text-ink"><?= e($court['name']) ?></p>
              <p class="text-sm text-ink-soft">
                <?= e($court['sport_name']) ?> · <?= e(format_idr($court['price_per_hour'])) ?>/jam
              </p>
            </div>
          </div>
          <div class="flex items-center gap-2">
            <span class="sc-badge <?= !empty($court['is_active']) ? 'sc-badge-open' : 'sc-badge-quiet' ?>">
              <?= !empty($court['is_active']) ? 'Aktif' : 'Nonaktif' ?>
            </span>
            <?php if (!$isSuspended): ?>
              <a href="<?= e(base_url('owner_court_form.php?venue_id=' . $venueId . '&id=' . (int) $court['id'])) ?>" class="sc-btn sc-btn-line">
                Ubah
              </a>
            <?php endif; ?>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>

<!-- 2. Galeri Foto Venue -->
<section class="surface-card mt-6 p-5 sm:p-6" aria-labelledby="gallery-section-title">
  <div class="flex flex-wrap items-center justify-between gap-3">
    <div>
      <h2 id="gallery-section-title" class="section-title">Foto Venue (<?= count($images) ?>/<?= VENUE_MAX_IMAGES ?>)</h2>
      <p class="mt-0.5 text-sm text-ink-soft">Foto pertama menjadi sampul utama venue. Format JPG, PNG, atau WebP (maks. 2 MB).</p>
    </div>
  </div>

  <?php if ($images !== []): ?>
    <ul class="mt-4 grid gap-3 sm:grid-cols-3">
      <?php foreach ($images as $idx => $img): ?>
        <li class="relative overflow-hidden rounded-xl border border-line bg-panel">
          <img
            src="<?= e(base_url('assets/uploads/' . ltrim((string) $img['path'], '/'))) ?>"
            alt=""
            class="aspect-[16/10] w-full object-cover"
          >
          <div class="flex items-center justify-between gap-2 p-2.5 text-xs">
            <span class="font-medium text-ink-soft"><?= $idx === 0 ? 'Sampul Utama' : 'Foto #' . ($idx + 1) ?></span>
            <?php if (!$isSuspended): ?>
              <form method="post" action="<?= e(base_url('owner_venue_detail.php?id=' . $venueId)) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="form_action" value="delete_image">
                <input type="hidden" name="image_id" value="<?= (int) $img['id'] ?>">
                <button type="submit" class="font-semibold text-taken hover:underline">Hapus</button>
              </form>
            <?php endif; ?>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>

  <?php if (!$isSuspended && count($images) < VENUE_MAX_IMAGES): ?>
    <form
      method="post"
      action="<?= e(base_url('owner_venue_detail.php?id=' . $venueId)) ?>"
      enctype="multipart/form-data"
      class="mt-4 flex flex-wrap items-end gap-3 border-t border-line pt-4"
    >
      <?= csrf_field() ?>
      <input type="hidden" name="form_action" value="upload_image">
      <label class="block text-sm font-medium text-ink">
        Unggah Foto Baru
        <input type="file" name="image" accept="image/jpeg,image/png,image/webp" required class="sc-field">
      </label>
      <button type="submit" class="sc-btn sc-btn-primary">Unggah Foto</button>
    </form>
  <?php endif; ?>
</section>

<!-- 3. Edit Informasi Venue -->
<section class="surface-card mt-6 p-5 sm:p-6" aria-labelledby="edit-venue-title">
  <h2 id="edit-venue-title" class="section-title">Informasi Venue</h2>
  <?php if ($venue['status'] === 'rejected'): ?>
    <p class="mt-1 text-sm text-ink-soft">Menyimpan perubahan akan otomatis mengajukan ulang venue untuk diverifikasi admin.</p>
  <?php endif; ?>

  <form method="post" action="<?= e(base_url('owner_venue_detail.php?id=' . $venueId)) ?>" class="mt-4 space-y-4">
    <?= csrf_field() ?>
    <input type="hidden" name="form_action" value="update_venue">

    <div class="grid gap-4 sm:grid-cols-2">
      <label class="block text-sm font-medium text-ink">
        Nama Venue
        <input type="text" name="name" value="<?= e($venue['name']) ?>" maxlength="160" required <?= $disabledAttr ?> class="sc-field">
      </label>
      <label class="block text-sm font-medium text-ink">
        Telepon Venue
        <input type="tel" name="phone" value="<?= e($venue['phone']) ?>" <?= $disabledAttr ?> class="sc-field">
      </label>
    </div>

    <label class="block text-sm font-medium text-ink">
      Alamat Lengkap
      <input type="text" name="address" value="<?= e($venue['address']) ?>" maxlength="255" required <?= $disabledAttr ?> class="sc-field">
    </label>

    <div class="grid gap-4 sm:grid-cols-3">
      <label class="block text-sm font-medium text-ink">
        Kota
        <input type="text" name="city" value="<?= e($venue['city']) ?>" maxlength="100" required <?= $disabledAttr ?> class="sc-field">
      </label>
      <label class="block text-sm font-medium text-ink">
        Provinsi
        <input type="text" name="province" value="<?= e($venue['province']) ?>" maxlength="100" required <?= $disabledAttr ?> class="sc-field">
      </label>
      <label class="block text-sm font-medium text-ink">
        Zona Waktu
        <select name="timezone" <?= $disabledAttr ?> class="sc-field">
          <?php foreach (VENUE_TIMEZONES as $tzKey => $tzLabel): ?>
            <option value="<?= e($tzKey) ?>" <?= $venue['timezone'] === $tzKey ? 'selected' : '' ?>><?= e($tzLabel) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
    </div>

    <label class="block text-sm font-medium text-ink">
      Deskripsi
      <textarea name="description" rows="3" maxlength="2000" required <?= $disabledAttr ?> class="sc-field"><?= e($venue['description']) ?></textarea>
    </label>

    <fieldset class="space-y-2">
      <legend class="text-sm font-medium text-ink">Fasilitas</legend>
      <div class="flex flex-wrap gap-2">
        <?php foreach (VENUE_FACILITIES as $fKey => $fLabel): ?>
          <label class="inline-flex cursor-pointer items-center gap-2 rounded-full border border-line bg-surface px-3.5 py-1.5 text-sm has-checked:border-primary has-checked:bg-primary-soft">
            <input
              type="checkbox"
              name="facilities[]"
              value="<?= e($fKey) ?>"
              class="accent-primary"
              <?= $disabledAttr ?>
              <?= in_array($fKey, $selectedFacilities, true) ? 'checked' : '' ?>
            >
            <span><?= e($fLabel) ?></span>
          </label>
        <?php endforeach; ?>
      </div>
    </fieldset>

    <?php if (!$isSuspended): ?>
      <button type="submit" class="sc-btn sc-btn-primary">
        <?= $venue['status'] === 'rejected' ? 'Simpan & Ajukan Ulang Verifikasi' : 'Simpan Informasi Venue' ?>
      </button>
    <?php endif; ?>
  </form>
</section>

<!-- 4. Jam Operasional Mingguan -->
<section id="jadwal" tabindex="-1" class="surface-card mt-6 p-5 sm:p-6" aria-labelledby="hours-section-title">
  <h2 id="hours-section-title" class="section-title">Jam Operasional Mingguan</h2>
  <p class="mt-0.5 text-sm text-ink-soft">Atur jam buka (00–23) dan jam tutup (01–24) pada zona waktu <?= e(VENUE_TIMEZONES[(string) $venue['timezone']] ?? $venue['timezone']) ?>.</p>

  <form method="post" action="<?= e(base_url('owner_venue_detail.php?id=' . $venueId)) ?>" class="mt-4 space-y-3">
    <?= csrf_field() ?>
    <input type="hidden" name="form_action" value="save_hours">

    <div class="divide-y divide-line border-y border-line">
      <?php foreach (DAY_NAMES_ID as $dayNum => $dayName): ?>
        <?php
        $hr = $hoursByDay[$dayNum];
        $closed = !empty($hr['is_closed']);
        $openVal = $hr['open_hour'] !== null ? (int) $hr['open_hour'] : 8;
        $closeVal = $hr['close_hour'] !== null ? (int) $hr['close_hour'] : 22;
        ?>
        <div class="grid items-center gap-3 py-3 sm:grid-cols-[140px_110px_1fr_1fr]">
          <span class="font-medium text-ink"><?= e($dayName) ?></span>
          <label class="inline-flex items-center gap-2 text-sm text-ink">
            <input
              type="checkbox"
              name="hours[<?= $dayNum ?>][is_closed]"
              value="1"
              class="accent-primary"
              <?= $disabledAttr ?>
              <?= $closed ? 'checked' : '' ?>
            >
            <span>Tutup</span>
          </label>
          <label class="text-xs font-medium text-ink-soft">
            Jam Buka
            <select name="hours[<?= $dayNum ?>][open_hour]" <?= $disabledAttr ?> class="sc-field mt-1 py-1.5">
              <?php for ($h = 0; $h <= 23; $h++): ?>
                <option value="<?= $h ?>" <?= $openVal === $h ? 'selected' : '' ?>><?= sprintf('%02d:00', $h) ?></option>
              <?php endfor; ?>
            </select>
          </label>
          <label class="text-xs font-medium text-ink-soft">
            Jam Tutup
            <select name="hours[<?= $dayNum ?>][close_hour]" <?= $disabledAttr ?> class="sc-field mt-1 py-1.5">
              <?php for ($h = 1; $h <= 24; $h++): ?>
                <option value="<?= $h ?>" <?= $closeVal === $h ? 'selected' : '' ?>><?= sprintf('%02d:00', $h) ?></option>
              <?php endfor; ?>
            </select>
          </label>
        </div>
      <?php endforeach; ?>
    </div>

    <?php if (!$isSuspended): ?>
      <button type="submit" class="sc-btn sc-btn-primary">Simpan Jam Operasional</button>
    <?php endif; ?>
  </form>
</section>

<!-- 5. Blokir Jadwal Lapangan (Maintenance / Turnamen Internal) -->
<section id="blokir" class="surface-card mt-6 p-5 sm:p-6" aria-labelledby="blocks-section-title">
  <h2 id="blocks-section-title" class="section-title">Blokir Jadwal Lapangan</h2>
  <p class="mt-0.5 text-sm text-ink-soft">Gunakan untuk perawatan lapangan atau jadwal turnamen internal. Tidak dapat dibuat bila ada booking aktif di jam tersebut.</p>

  <?php if (!$isSuspended && $courts !== []): ?>
    <form method="post" action="<?= e(base_url('owner_venue_detail.php?id=' . $venueId)) ?>" class="mt-4 grid items-end gap-3 rounded-xl border border-line bg-panel p-4 sm:grid-cols-5">
      <?= csrf_field() ?>
      <input type="hidden" name="form_action" value="create_block">

      <label class="block text-xs font-medium text-ink">
        Lapangan
        <select name="court_id" class="sc-field mt-1">
          <?php foreach ($courts as $court): ?>
            <option value="<?= (int) $court['id'] ?>"><?= e($court['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>

      <label class="block text-xs font-medium text-ink">
        Tanggal
        <input type="date" name="block_date" value="<?= e($todayLocal) ?>" required class="sc-field mt-1">
      </label>

      <label class="block text-xs font-medium text-ink">
        Mulai
        <select name="start_hour" class="sc-field mt-1">
          <?php for ($h = 0; $h <= 23; $h++): ?>
            <option value="<?= $h ?>" <?= $h === 12 ? 'selected' : '' ?>><?= sprintf('%02d:00', $h) ?></option>
          <?php endfor; ?>
        </select>
      </label>

      <label class="block text-xs font-medium text-ink">
        Selesai
        <select name="end_hour" class="sc-field mt-1">
          <?php for ($h = 1; $h <= 24; $h++): ?>
            <option value="<?= $h ?>" <?= $h === 14 ? 'selected' : '' ?>><?= sprintf('%02d:00', $h) ?></option>
          <?php endfor; ?>
        </select>
      </label>

      <label class="block text-xs font-medium text-ink sm:col-span-4">
        Alasan Blokir
        <input type="text" name="reason" maxlength="255" required placeholder="Contoh: Perawatan karpet lapangan" class="sc-field mt-1">
      </label>

      <button type="submit" class="sc-btn sc-btn-primary">Tambah Blokir</button>
    </form>
  <?php endif; ?>

  <?php if ($blocks === []): ?>
    <p class="mt-4 text-sm text-ink-soft">Tidak ada blokir jadwal mendatang.</p>
  <?php else: ?>
    <ul class="mt-4 divide-y divide-line border-y border-line">
      <?php foreach ($blocks as $bl): ?>
        <?php $localBl = format_booking_local((string) $bl['start_at'], (string) $bl['end_at'], (string) $venue['timezone']); ?>
        <li class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
          <div>
            <p class="font-semibold text-ink"><?= e($bl['court_name']) ?> · <?= e($localBl['date']) ?> <?= e($localBl['start']) ?>–<?= e($localBl['end']) ?></p>
            <p class="text-ink-soft"><?= e($bl['reason']) ?></p>
          </div>
          <?php if (!$isSuspended): ?>
            <form method="post" action="<?= e(base_url('owner_venue_detail.php?id=' . $venueId)) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="form_action" value="delete_block">
              <input type="hidden" name="block_id" value="<?= (int) $bl['id'] ?>">
              <button type="submit" class="sc-btn sc-btn-line">Hapus</button>
            </form>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>

<!-- 6. Zona Bahaya: Hapus Venue -->
<?php if (!$isSuspended): ?>
  <section class="surface-card mt-6 border-taken/30 p-5 sm:p-6" aria-labelledby="danger-venue-title">
    <h2 id="danger-venue-title" class="section-title text-taken">Hapus Venue</h2>
    <p class="mt-1 text-sm text-ink-soft">
      Venue hanya dapat dihapus bila tidak memiliki booking aktif mendatang. Riwayat booking lama tetap tersimpan aman di sistem.
    </p>
    <div class="mt-4">
      <button type="button" data-toggle-target="#confirm-delete-venue" class="sc-btn sc-btn-danger">
        Hapus Venue Ini
      </button>
      <form
        id="confirm-delete-venue"
        method="post"
        action="<?= e(base_url('owner_venue_detail.php?id=' . $venueId)) ?>"
        class="sc-hidden mt-3 flex flex-wrap items-center gap-3 rounded-xl border border-taken/40 bg-taken-soft p-4"
      >
        <?= csrf_field() ?>
        <input type="hidden" name="form_action" value="delete_venue">
        <span class="text-sm font-medium text-taken">Yakin ingin menghapus venue <?= e($venue['name']) ?>?</span>
        <button type="submit" class="sc-btn sc-btn-danger">Ya, Hapus Permanen dari Katalog</button>
        <button type="button" data-toggle-target="#confirm-delete-venue" data-toggle-mode="hide" class="sc-btn sc-btn-line">Batal</button>
      </form>
    </div>
  </section>
<?php endif; ?>
