<?php
declare(strict_types=1);
// Cegah akses langsung ke template view di luar controller
if (!defined('APP_NAME')) {
    http_response_code(403);
    exit;
}

/**
 * SportsCourt — View Formulir Login (views/auth/login.php)
 * Menyediakan form masuk email & password dengan token CSRF dan penerusan redirect aman.
 */
/** @var string|null $formError */
/** @var string $emailValue */
/** @var string $safeRedirect */
?>
<div class="account-entry mx-auto flex max-w-md flex-col justify-center px-4 py-6 sm:px-6 sm:py-10">
  <div class="account-card surface-card rounded-2xl p-6 shadow-xs sm:p-8">
    <h1 class="font-display text-2xl font-bold tracking-[-0.025em] text-ink">Masuk ke SportsCourt</h1>
    <p class="mt-1 text-sm text-ink-soft">
      Gunakan email dan password akun SportsCourt Anda.
    </p>

    <!-- Form autentikasi POST dengan proteksi CSRF dan penerusan rute tujuan -->
    <form method="post" action="<?= e(base_url('login.php')) ?>" class="mt-6 space-y-4" novalidate>
      <?= csrf_field() ?>
      <?php if ($safeRedirect !== ''): ?>
        <input type="hidden" name="redirect" value="<?= e($safeRedirect) ?>">
      <?php endif; ?>

      <?php if ($formError !== null): ?>
        <div role="alert" class="sc-alert sc-alert-error"><?= e($formError) ?></div>
      <?php endif; ?>

      <label class="block text-sm font-medium text-ink">
        Email
        <input
          type="email"
          name="email"
          value="<?= e($emailValue) ?>"
          autocomplete="email"
          placeholder="nama@email.com"
          required
          class="sc-field"
        >
      </label>

      <label class="block text-sm font-medium text-ink">
        Password
        <input
          type="password"
          name="password"
          autocomplete="current-password"
          placeholder="Masukkan password"
          required
          class="sc-field"
        >
      </label>

      <button type="submit" class="sc-btn sc-btn-primary w-full">
        Masuk
      </button>
    </form>

    <p class="mt-6 text-center text-sm text-ink-soft">
      Belum punya akun?
      <a href="<?= e(base_url('register.php')) ?>" class="font-semibold text-primary hover:underline">
        Daftar sekarang
      </a>
    </p>
  </div>
</div>
