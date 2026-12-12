<?php
declare(strict_types=1);
// Cegah akses langsung ke template view di luar controller
if (!defined('APP_NAME')) {
    http_response_code(403);
    exit;
}

/**
 * SportsCourt — View Moderasi Pengguna Admin (views/admin/users.php)
 * Menyediakan filter nama/email, peran, dan status, tombol suspend/activate non-admin, serta paginasi.
 */
/** @var string $filterRole */
/** @var string $filterStatus */
/** @var string $filterQ */
/** @var int $currentPage */
/** @var int $lastPage */
/** @var array<int, array<string, mixed>> $users */
/** @var Closure $buildAdminUsersUrl */
?>
<div class="page-intro">
  <a href="<?= e(base_url('admin.php')) ?>" class="inline-flex items-center gap-2 text-sm font-medium text-primary hover:underline">
    <?= icon_svg('arrow-left', 16) ?> Kembali ke ringkasan
  </a>
  <h1 class="page-title mt-3">Manajemen Pengguna</h1>
  <p class="mt-2 max-w-xl text-sm leading-relaxed text-ink-soft">
    Tangguhkan akun yang melanggar kebijakan platform. Pemilik venue yang ditangguhkan otomatis disembunyikan dari halaman publik.
  </p>
</div>

<!-- 1. Filter pencarian pengguna berdasarkan nama/email, peran, dan status akun -->
<form method="get" action="<?= e(base_url('admin_users.php')) ?>" class="surface-card mt-6 grid items-end gap-3 p-4 sm:grid-cols-4">
  <label class="block text-sm font-medium text-ink">
    Nama / Email
    <input type="text" name="q" value="<?= e($filterQ) ?>" placeholder="Cari pengguna" class="sc-field">
  </label>

  <label class="block text-sm font-medium text-ink">
    Peran
    <select name="role" class="sc-field">
      <option value="" <?= $filterRole === '' ? 'selected' : '' ?>>Semua peran</option>
      <option value="customer" <?= $filterRole === 'customer' ? 'selected' : '' ?>>Pelanggan</option>
      <option value="owner" <?= $filterRole === 'owner' ? 'selected' : '' ?>>Pemilik Venue</option>
      <option value="admin" <?= $filterRole === 'admin' ? 'selected' : '' ?>>Admin</option>
    </select>
  </label>

  <label class="block text-sm font-medium text-ink">
    Status
    <select name="status" class="sc-field">
      <option value="" <?= $filterStatus === '' ? 'selected' : '' ?>>Semua status</option>
      <option value="active" <?= $filterStatus === 'active' ? 'selected' : '' ?>>Aktif</option>
      <option value="suspended" <?= $filterStatus === 'suspended' ? 'selected' : '' ?>>Ditangguhkan</option>
    </select>
  </label>

  <button type="submit" class="sc-btn sc-btn-primary">Filter</button>
</form>

<?php // 2. Daftar akun pengguna beserta tombol moderasi (akun admin tidak menampilkan tombol aksi) ?>
<?php if ($users === []): ?>
  <p class="mt-6 text-sm text-ink-soft">Tidak ada pengguna pada filter ini.</p>
<?php else: ?>
  <ul class="surface-card mt-6 divide-y divide-line px-5">
    <?php foreach ($users as $u): ?>
      <li class="flex flex-wrap items-center justify-between gap-3 py-4">
        <div class="min-w-0">
          <p class="font-semibold text-ink"><?= e($u['name']) ?></p>
          <p class="mt-0.5 text-sm text-ink-soft">
            <?= e($u['email']) ?>
            <?= !empty($u['phone']) ? ' · ' . e($u['phone']) : '' ?>
          </p>
          <div class="mt-1.5 flex flex-wrap gap-2">
            <span class="sc-badge sc-badge-primary"><?= e(role_label((string) $u['role'])) ?></span>
            <span class="sc-badge <?= $u['status'] === 'active' ? 'sc-badge-open' : 'sc-badge-taken' ?>">
              <?= $u['status'] === 'active' ? 'Aktif' : 'Ditangguhkan' ?>
            </span>
          </div>
        </div>

        <?php if ($u['role'] !== 'admin'): ?>
          <form method="post" action="<?= e(base_url('admin_users.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
            <?php if ($u['status'] === 'active'): ?>
              <input type="hidden" name="form_action" value="suspend">
              <button type="submit" class="sc-btn sc-btn-line text-taken">Tangguhkan</button>
            <?php else: ?>
              <input type="hidden" name="form_action" value="activate">
              <button type="submit" class="sc-btn sc-btn-primary">Aktifkan</button>
            <?php endif; ?>
          </form>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>

<?php // 3. Kontrol paginasi daftar pengguna ?>
<?php if ($lastPage > 1): ?>
  <div class="mt-4 flex items-center gap-3 text-sm">
    <?php if ($currentPage > 1): ?>
      <a href="<?= e($buildAdminUsersUrl($currentPage - 1)) ?>" class="sc-btn sc-btn-line">Sebelumnya</a>
    <?php else: ?>
      <span class="sc-btn sc-btn-line opacity-50 cursor-not-allowed">Sebelumnya</span>
    <?php endif; ?>
    <span class="text-ink-soft">Halaman <?= $currentPage ?> dari <?= $lastPage ?></span>
    <?php if ($currentPage < $lastPage): ?>
      <a href="<?= e($buildAdminUsersUrl($currentPage + 1)) ?>" class="sc-btn sc-btn-line">Berikutnya</a>
    <?php else: ?>
      <span class="sc-btn sc-btn-line opacity-50 cursor-not-allowed">Berikutnya</span>
    <?php endif; ?>
  </div>
<?php endif; ?>
