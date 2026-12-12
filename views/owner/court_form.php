<?php
declare(strict_types=1);
// Cegah akses langsung ke template view di luar controller
if (!defined('APP_NAME')) {
    http_response_code(403);
    exit;
}

/**
 * SportsCourt — View Form Tambah / Ubah Lapangan Owner (views/owner/court_form.php)
 * Menyediakan toggle aktif/nonaktif, formulir data & unggahan foto court, serta panel konfirmasi hapus.
 */
/** @var array<string, mixed> $venue */
/** @var int $venueId */
/** @var array<string, mixed>|null $court */
/** @var int $courtId */
/** @var bool $isSuspended */
/** @var array<int, array<string, mixed>> $sports */
/** @var array{name: string, sport_id: int, price_per_hour: string, description: string} $values */
/** @var array<string, string> $errors */
?>
<div class="page-intro">
  <a href="<?= e(base_url('owner_venue_detail.php?id=' . $venueId)) ?>" class="inline-flex items-center gap-2 text-sm font-medium text-primary hover:underline">
    <?= icon_svg('arrow-left', 16) ?> Kembali ke <?= e($venue['name']) ?>
  </a>
  <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
    <h1 class="page-title"><?= $court !== null ? 'Ubah Lapangan: ' . e($court['name']) : 'Tambah Lapangan Baru' ?></h1>
    <?php if ($court !== null && !$isSuspended): ?>
      <form method="post" action="<?= e(base_url('owner_court_form.php?venue_id=' . $venueId . '&id=' . $courtId)) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="form_action" value="toggle_court">
        <button type="submit" class="sc-btn sc-btn-line">
          <?= !empty($court['is_active']) ? 'Nonaktifkan Lapangan' : 'Aktifkan Lapangan' ?>
        </button>
      </form>
    <?php endif; ?>
  </div>
</div>

<!-- 1. Form utama tambah/ubah data lapangan dan foto (multipart/form-data + CSRF) -->
<form
  method="post"
  action="<?= e(base_url('owner_court_form.php?venue_id=' . $venueId . ($court !== null ? '&id=' . $courtId : ''))) ?>"
  enctype="multipart/form-data"
  class="surface-card mt-6 max-w-2xl space-y-4 p-6"
  novalidate
>
  <?= csrf_field() ?>
  <input type="hidden" name="form_action" value="save_court">

  <label class="block text-sm font-medium text-ink">
    Nama Lapangan
    <input type="text" name="name" value="<?= e($values['name']) ?>" maxlength="120" required class="sc-field" placeholder="Contoh: Lapangan Vinyl A">
    <?php if (!empty($errors['name'])): ?>
      <span class="mt-1 block text-xs font-medium text-taken"><?= e($errors['name']) ?></span>
    <?php endif; ?>
  </label>

  <div class="grid gap-4 sm:grid-cols-2">
    <label class="block text-sm font-medium text-ink">
      Kategori Olahraga
      <select name="sport_id" class="sc-field">
        <?php foreach ($sports as $sp): ?>
          <option value="<?= (int) $sp['id'] ?>" <?= $values['sport_id'] === (int) $sp['id'] ? 'selected' : '' ?>>
            <?= e($sp['name']) ?><?= empty($sp['is_active']) ? ' (Nonaktif)' : '' ?>
          </option>
        <?php endforeach; ?>
      </select>
      <?php if (!empty($errors['sport_id'])): ?>
        <span class="mt-1 block text-xs font-medium text-taken"><?= e($errors['sport_id']) ?></span>
      <?php endif; ?>
    </label>

    <label class="block text-sm font-medium text-ink">
      Tarif per Jam (IDR)
      <input type="number" name="price_per_hour" value="<?= e($values['price_per_hour']) ?>" min="1000" max="50000000" step="1000" required class="sc-field">
      <?php if (!empty($errors['price_per_hour'])): ?>
        <span class="mt-1 block text-xs font-medium text-taken"><?= e($errors['price_per_hour']) ?></span>
      <?php endif; ?>
    </label>
  </div>

  <label class="block text-sm font-medium text-ink">
    Deskripsi Lapangan <span class="font-normal text-ink-soft">(opsional)</span>
    <textarea name="description" rows="3" maxlength="1000" class="sc-field" placeholder="Contoh: Lantai vinyl standar turnamen dengan pencahayaan LED"><?= e($values['description']) ?></textarea>
    <?php if (!empty($errors['description'])): ?>
      <span class="mt-1 block text-xs font-medium text-taken"><?= e($errors['description']) ?></span>
    <?php endif; ?>
  </label>

  <div class="space-y-2">
    <?php if ($court !== null && !empty($court['image_path'])): ?>
      <img
        src="<?= e(base_url('assets/uploads/' . ltrim((string) $court['image_path'], '/'))) ?>"
        alt=""
        class="h-36 rounded-xl border border-line object-cover"
      >
    <?php endif; ?>
    <label class="block text-sm font-medium text-ink">
      Foto Lapangan <span class="font-normal text-ink-soft">(opsional, JPG/PNG/WebP maks. 2 MB)</span>
      <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="sc-field">
      <?php if (!empty($errors['image'])): ?>
        <span class="mt-1 block text-xs font-medium text-taken"><?= e($errors['image']) ?></span>
      <?php endif; ?>
    </label>
  </div>

  <?php if (!$isSuspended): ?>
    <div class="flex flex-wrap gap-3 border-t border-line pt-4">
      <button type="submit" class="sc-btn sc-btn-primary">
        <?= $court !== null ? 'Simpan Perubahan' : 'Tambah Lapangan' ?>
      </button>
      <a href="<?= e(base_url('owner_venue_detail.php?id=' . $venueId)) ?>" class="sc-btn sc-btn-line">Batal</a>
    </div>
  <?php endif; ?>
</form>

<?php // 2. Zona bahaya soft-delete lapangan (hanya tampil pada mode edit & venue tidak suspended) ?>
<?php if ($court !== null && !$isSuspended): ?>
  <section class="surface-card mt-6 max-w-2xl p-6">
    <h2 class="section-title text-taken">Hapus Lapangan</h2>
    <p class="mt-1 text-sm text-ink-soft">Lapangan hanya dapat dihapus bila tidak memiliki booking aktif mendatang.</p>
    <div class="mt-3">
      <button type="button" data-toggle-target="#confirm-delete-court" class="sc-btn sc-btn-danger">Hapus Lapangan</button>
      <form
        id="confirm-delete-court"
        method="post"
        action="<?= e(base_url('owner_court_form.php?venue_id=' . $venueId . '&id=' . $courtId)) ?>"
        class="sc-hidden mt-3 flex flex-wrap items-center gap-3 rounded-xl border border-taken/40 bg-taken-soft p-4"
      >
        <?= csrf_field() ?>
        <input type="hidden" name="form_action" value="delete_court">
        <span class="text-sm font-medium text-taken">Yakin ingin menghapus lapangan <?= e($court['name']) ?>?</span>
        <button type="submit" class="sc-btn sc-btn-danger">Ya, Hapus</button>
        <button type="button" data-toggle-target="#confirm-delete-court" data-toggle-mode="hide" class="sc-btn sc-btn-line">Batal</button>
      </form>
    </div>
  </section>
<?php endif; ?>
