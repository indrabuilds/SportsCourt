<?php
declare(strict_types=1);
// Cegah akses langsung ke template view di luar controller
if (!defined('APP_NAME')) {
    http_response_code(403);
    exit;
}

/**
 * SportsCourt — View Pengaturan Profil & Password (views/account/profile.php)
 * Menampilkan ringkasan akun, form edit identitas (nama/HP), dan form ubah password.
 */
/** @var array<string, mixed> $user */
/** @var string $nameValue */
/** @var string $phoneValue */
/** @var array{type: string, message: string}|null $profileStatus */
/** @var array{type: string, message: string}|null $passwordStatus */
/** @var array<string, string> $profileErrors */
/** @var array<string, string> $passwordErrors */
?>
<div class="profile-content mx-auto max-w-3xl space-y-6">
  <div class="page-intro">
    <h1 class="page-title text-ink">Profil Akun</h1>
    <p class="mt-1 text-sm text-ink-soft">Kelola informasi pribadi dan keamanan akun Anda.</p>
  </div>

  <!-- 1. Ringkasan identitas akun baca-saja (email, peran, dan status aktif) -->
  <section class="surface-card rounded-2xl p-6 shadow-xs">
    <h2 class="font-display text-base font-bold tracking-[-0.015em] text-ink">Informasi Akun</h2>
    <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-3">
      <div>
        <dt class="text-ink-soft">Email</dt>
        <dd class="mt-1 font-medium text-ink break-all"><?= e($user['email']) ?></dd>
      </div>
      <div>
        <dt class="text-ink-soft">Peran</dt>
        <dd class="mt-1 font-medium text-ink"><?= e(role_label((string) $user['role'])) ?></dd>
      </div>
      <div>
        <dt class="text-ink-soft">Status</dt>
        <dd class="mt-1">
          <span class="sc-badge <?= $user['status'] === 'active' ? 'sc-badge-open' : 'sc-badge-taken' ?>">
            <?= $user['status'] === 'active' ? 'Aktif' : 'Dinonaktifkan' ?>
          </span>
        </dd>
      </div>
    </dl>
  </section>

  <!-- 2. Formulir pembaruan nama lengkap dan nomor HP pengguna -->
  <section class="surface-card rounded-2xl p-6 shadow-xs">
    <h2 class="font-display text-base font-bold tracking-[-0.015em] text-ink">Edit Profil</h2>
    <form method="post" action="<?= e(base_url('profile.php')) ?>" class="mt-4 space-y-4" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="form_action" value="update_profile">

      <?php if ($profileStatus !== null): ?>
        <div role="alert" class="sc-alert <?= $profileStatus['type'] === 'success' ? 'sc-alert-success' : 'sc-alert-error' ?>">
          <?= e($profileStatus['message']) ?>
        </div>
      <?php endif; ?>

      <label class="block text-sm font-medium text-ink">
        Nama Lengkap
        <input
          type="text"
          name="name"
          value="<?= e($nameValue) ?>"
          autocomplete="name"
          required
          class="sc-field"
        >
        <?php if (!empty($profileErrors['name'])): ?>
          <span class="mt-1 block text-xs font-medium text-taken"><?= e($profileErrors['name']) ?></span>
        <?php endif; ?>
      </label>

      <label class="block text-sm font-medium text-ink">
        Nomor HP
        <input
          type="tel"
          name="phone"
          value="<?= e($phoneValue) ?>"
          autocomplete="tel"
          placeholder="081234567890"
          class="sc-field"
        >
        <span class="mt-1 block text-xs text-ink-soft">Opsional. Contoh: 081234567890 atau +6281234567890</span>
        <?php if (!empty($profileErrors['phone'])): ?>
          <span class="mt-1 block text-xs font-medium text-taken"><?= e($profileErrors['phone']) ?></span>
        <?php endif; ?>
      </label>

      <div class="flex justify-end">
        <button type="submit" class="sc-btn sc-btn-primary">
          Simpan Perubahan
        </button>
      </div>
    </form>
  </section>

  <!-- 3. Formulir pembaruan password dengan verifikasi password lama -->
  <section class="surface-card rounded-2xl p-6 shadow-xs">
    <h2 class="font-display text-base font-bold tracking-[-0.015em] text-ink">Ubah Password</h2>
    <form method="post" action="<?= e(base_url('profile.php')) ?>" class="mt-4 space-y-4" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="form_action" value="update_password">

      <?php if ($passwordStatus !== null): ?>
        <div role="alert" class="sc-alert <?= $passwordStatus['type'] === 'success' ? 'sc-alert-success' : 'sc-alert-error' ?>">
          <?= e($passwordStatus['message']) ?>
        </div>
      <?php endif; ?>

      <label class="block text-sm font-medium text-ink">
        Password Saat Ini
        <input
          type="password"
          name="current_password"
          autocomplete="current-password"
          required
          class="sc-field"
        >
        <?php if (!empty($passwordErrors['current_password'])): ?>
          <span class="mt-1 block text-xs font-medium text-taken"><?= e($passwordErrors['current_password']) ?></span>
        <?php endif; ?>
      </label>

      <label class="block text-sm font-medium text-ink">
        Password Baru
        <input
          type="password"
          name="password"
          autocomplete="new-password"
          required
          class="sc-field"
        >
        <span class="mt-1 block text-xs text-ink-soft">Minimal 8 karakter, kombinasi huruf dan angka.</span>
        <?php if (!empty($passwordErrors['password'])): ?>
          <span class="mt-1 block text-xs font-medium text-taken"><?= e($passwordErrors['password']) ?></span>
        <?php endif; ?>
      </label>

      <label class="block text-sm font-medium text-ink">
        Konfirmasi Password Baru
        <input
          type="password"
          name="password_confirmation"
          autocomplete="new-password"
          required
          class="sc-field"
        >
        <?php if (!empty($passwordErrors['password_confirmation'])): ?>
          <span class="mt-1 block text-xs font-medium text-taken"><?= e($passwordErrors['password_confirmation']) ?></span>
        <?php endif; ?>
      </label>

      <div class="flex justify-end">
        <button type="submit" class="sc-btn sc-btn-primary">
          Perbarui Password
        </button>
      </div>
    </form>
  </section>
</div>
