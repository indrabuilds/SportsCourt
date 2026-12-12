<?php
declare(strict_types=1);
// Cegah akses langsung ke template view di luar controller
if (!defined('APP_NAME')) {
    http_response_code(403);
    exit;
}

/**
 * SportsCourt — View Manajemen Master Kategori Olahraga Admin (views/admin/sports.php)
 * Menyediakan form tambah kategori baru, daftar kategori aktif/nonaktif, dan form ubah nama inline.
 */
/** @var array<int, array<string, mixed>> $sports */
?>
<div class="page-intro">
  <a href="<?= e(base_url('admin.php')) ?>" class="inline-flex items-center gap-2 text-sm font-medium text-primary hover:underline">
    <?= icon_svg('arrow-left', 16) ?> Kembali ke ringkasan
  </a>
  <h1 class="page-title mt-3">Kategori Olahraga</h1>
  <p class="mt-2 max-w-xl text-sm leading-relaxed text-ink-soft">
    Nama yang nonaktif tidak muncul di pencarian. Data tidak dihapus supaya lapangan yang sudah ada tetap punya kategori.
  </p>
</div>

<!-- 1. Form tambah master kategori olahraga baru (CSRF) -->
<form method="post" action="<?= e(base_url('admin_sports.php')) ?>" class="surface-card mt-6 flex flex-wrap items-end gap-3 p-5">
  <?= csrf_field() ?>
  <input type="hidden" name="form_action" value="create_sport">

  <label class="min-w-56 flex-1 text-sm font-medium text-ink">
    Nama Kategori Baru
    <input type="text" name="name" maxlength="50" required placeholder="Contoh: Padel" class="sc-field">
  </label>

  <button type="submit" class="sc-btn sc-btn-primary">Tambah</button>
</form>

<!-- 2. Daftar seluruh kategori olahraga beserta aksi ubah nama inline dan toggle aktif/nonaktif -->
<ul class="surface-card mt-6 divide-y divide-line px-5">
  <?php foreach ($sports as $sp): ?>
    <?php $sid = (int) $sp['id']; ?>
    <li class="py-4">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <span class="font-semibold text-ink"><?= e($sp['name']) ?></span>
          <span class="ml-2 text-xs text-ink-soft">(slug: <?= e($sp['slug']) ?> · <?= (int) $sp['courts_count'] ?> lapangan)</span>
          <span class="ml-2 sc-badge <?= !empty($sp['is_active']) ? 'sc-badge-open' : 'sc-badge-quiet' ?>">
            <?= !empty($sp['is_active']) ? 'Aktif' : 'Nonaktif' ?>
          </span>
        </div>

        <div class="flex flex-wrap items-center gap-2">
          <button type="button" data-toggle-target="#rename-sport-<?= $sid ?>" class="sc-btn sc-btn-line">
            Ubah Nama
          </button>
          <form method="post" action="<?= e(base_url('admin_sports.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="form_action" value="toggle_sport">
            <input type="hidden" name="sport_id" value="<?= $sid ?>">
            <button type="submit" class="sc-btn sc-btn-line">
              <?= !empty($sp['is_active']) ? 'Nonaktifkan' : 'Aktifkan' ?>
            </button>
          </form>
        </div>
      </div>

      <form
        id="rename-sport-<?= $sid ?>"
        method="post"
        action="<?= e(base_url('admin_sports.php')) ?>"
        class="sc-hidden mt-3 flex flex-wrap items-end gap-2 rounded-xl border border-line bg-panel p-3"
      >
        <?= csrf_field() ?>
        <input type="hidden" name="form_action" value="rename_sport">
        <input type="hidden" name="sport_id" value="<?= $sid ?>">
        <label class="flex-1 text-xs font-medium text-ink">
          Nama Baru
          <input type="text" name="name" value="<?= e($sp['name']) ?>" maxlength="50" required class="sc-field mt-1">
        </label>
        <button type="submit" class="sc-btn sc-btn-primary">Simpan</button>
        <button type="button" data-toggle-target="#rename-sport-<?= $sid ?>" data-toggle-mode="hide" class="sc-btn sc-btn-line">Batal</button>
      </form>
    </li>
  <?php endforeach; ?>
</ul>
