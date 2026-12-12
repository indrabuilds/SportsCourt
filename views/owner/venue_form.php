<?php
declare(strict_types=1);
// Cegah akses langsung ke template view di luar controller
if (!defined('APP_NAME')) {
    http_response_code(403);
    exit;
}

/**
 * SportsCourt — View Formulir Pendaftaran Venue Baru (views/owner/venue_form.php)
 * Mengumpulkan profil lokasi, zona waktu Indonesia, deskripsi, dan fasilitas allowlist venue.
 */
/** @var array<string, mixed> $values */
/** @var array<string, string> $errors */
?>
<div class="page-intro">
  <a href="<?= e(base_url('owner_venues.php')) ?>" class="inline-flex items-center gap-2 text-sm font-medium text-primary hover:underline">
    <?= icon_svg('arrow-left', 16) ?> Kembali ke daftar venue
  </a>
  <h1 class="page-title mt-3">Daftarkan Venue Baru</h1>
  <p class="mt-2 max-w-xl text-sm leading-relaxed text-ink-soft">
    Lengkapi informasi lokasi, zona waktu, dan fasilitas. Setelah disimpan, Anda dapat menambahkan foto serta lapangan.
  </p>
</div>

<!-- Form pendaftaran venue baru (CSRF + validasi server-side per field) -->
<form method="post" action="<?= e(base_url('owner_venues.php?action=new')) ?>" class="surface-card mt-6 max-w-3xl space-y-4 p-6" novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="form_action" value="create_venue">

  <label class="block text-sm font-medium text-ink">
    Nama Venue
    <input type="text" name="name" value="<?= e($values['name']) ?>" maxlength="160" required class="sc-field" placeholder="Contoh: Champion Futsal Cilandak">
    <?php if (!empty($errors['name'])): ?>
      <span class="mt-1 block text-xs font-medium text-taken"><?= e($errors['name']) ?></span>
    <?php endif; ?>
  </label>

  <label class="block text-sm font-medium text-ink">
    Alamat Lengkap
    <input type="text" name="address" value="<?= e($values['address']) ?>" maxlength="255" required class="sc-field" placeholder="Jl. Cilandak Tengah No. 18">
    <?php if (!empty($errors['address'])): ?>
      <span class="mt-1 block text-xs font-medium text-taken"><?= e($errors['address']) ?></span>
    <?php endif; ?>
  </label>

  <div class="grid gap-4 sm:grid-cols-2">
    <label class="block text-sm font-medium text-ink">
      Kota / Kabupaten
      <input type="text" name="city" value="<?= e($values['city']) ?>" maxlength="100" required class="sc-field" placeholder="Jakarta Selatan">
      <?php if (!empty($errors['city'])): ?>
        <span class="mt-1 block text-xs font-medium text-taken"><?= e($errors['city']) ?></span>
      <?php endif; ?>
    </label>

    <label class="block text-sm font-medium text-ink">
      Provinsi
      <input type="text" name="province" value="<?= e($values['province']) ?>" maxlength="100" required class="sc-field" placeholder="DKI Jakarta">
      <?php if (!empty($errors['province'])): ?>
        <span class="mt-1 block text-xs font-medium text-taken"><?= e($errors['province']) ?></span>
      <?php endif; ?>
    </label>
  </div>

  <div class="grid gap-4 sm:grid-cols-2">
    <label class="block text-sm font-medium text-ink">
      Telepon Venue
      <input type="tel" name="phone" value="<?= e($values['phone']) ?>" required class="sc-field" placeholder="081280001122">
      <?php if (!empty($errors['phone'])): ?>
        <span class="mt-1 block text-xs font-medium text-taken"><?= e($errors['phone']) ?></span>
      <?php endif; ?>
    </label>

    <label class="block text-sm font-medium text-ink">
      Zona Waktu Venue
      <select name="timezone" class="sc-field">
        <?php foreach (VENUE_TIMEZONES as $tzKey => $tzLabel): ?>
          <option value="<?= e($tzKey) ?>" <?= $values['timezone'] === $tzKey ? 'selected' : '' ?>><?= e($tzLabel) ?></option>
        <?php endforeach; ?>
      </select>
      <?php if (!empty($errors['timezone'])): ?>
        <span class="mt-1 block text-xs font-medium text-taken"><?= e($errors['timezone']) ?></span>
      <?php endif; ?>
    </label>
  </div>

  <label class="block text-sm font-medium text-ink">
    Deskripsi Venue
    <textarea name="description" rows="3" maxlength="2000" required class="sc-field" placeholder="Jelaskan fasilitas utama, jenis lantai lapangan, dan suasana venue..."><?= e($values['description']) ?></textarea>
    <?php if (!empty($errors['description'])): ?>
      <span class="mt-1 block text-xs font-medium text-taken"><?= e($errors['description']) ?></span>
    <?php endif; ?>
  </label>

  <!-- Pilihan fasilitas venue berbasis konstanta VENUE_FACILITIES -->
  <fieldset class="space-y-2">
    <legend class="text-sm font-medium text-ink">Fasilitas Venue</legend>
    <div class="flex flex-wrap gap-2">
      <?php foreach (VENUE_FACILITIES as $fKey => $fLabel): ?>
        <label class="inline-flex cursor-pointer items-center gap-2 rounded-full border border-line bg-surface px-3.5 py-1.5 text-sm has-checked:border-primary has-checked:bg-primary-soft">
          <input
            type="checkbox"
            name="facilities[]"
            value="<?= e($fKey) ?>"
            class="accent-primary"
            <?= in_array($fKey, $values['facilities'], true) ? 'checked' : '' ?>
          >
          <span><?= e($fLabel) ?></span>
        </label>
      <?php endforeach; ?>
    </div>
  </fieldset>

  <div class="flex flex-wrap gap-3 border-t border-line pt-4">
    <button type="submit" class="sc-btn sc-btn-primary">Simpan &amp; Ajukan Verifikasi</button>
    <a href="<?= e(base_url('owner_venues.php')) ?>" class="sc-btn sc-btn-line">Batal</a>
  </div>
</form>
