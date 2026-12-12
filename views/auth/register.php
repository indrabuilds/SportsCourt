<?php
declare(strict_types=1);
// Cegah akses langsung ke template view di luar controller
if (!defined('APP_NAME')) {
    http_response_code(403);
    exit;
}

/**
 * SportsCourt — View Formulir Registrasi Akun (views/auth/register.php)
 * Menyediakan pilihan tipe akun (Customer / Pemilik Venue) serta input identitas & password.
 */
/** @var array{account_type: string, name: string, email: string, phone: string} $values */
/** @var array<string, string> $errors */
?>
<div class="account-entry mx-auto flex max-w-md flex-col justify-center px-4 py-6 sm:px-6 sm:py-10">
  <div class="account-card surface-card rounded-2xl p-6 shadow-xs sm:p-8">
    <h1 class="font-display text-2xl font-bold tracking-[-0.025em] text-ink">Daftar Akun SportsCourt</h1>
    <p class="mt-1 text-sm text-ink-soft">
      Buat akun sebagai Customer atau Pemilik Venue.
    </p>

    <form method="post" action="<?= e(base_url('register.php')) ?>" class="mt-6 space-y-4" novalidate>
      <?= csrf_field() ?>

      <!-- Pilihan peran pendaftaran publik (hanya Customer atau Pemilik Venue) -->
      <fieldset class="space-y-2">
        <legend class="text-sm font-medium text-ink">Tipe Akun</legend>
        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
          <label class="flex cursor-pointer items-start gap-2.5 rounded-[12px] border border-line bg-surface p-3 text-sm transition-colors hover:border-primary/50 has-checked:border-primary has-checked:bg-primary-soft">
            <input
              type="radio"
              name="account_type"
              value="customer"
              class="mt-0.5 h-4 w-4 accent-primary"
              <?= $values['account_type'] === 'customer' ? 'checked' : '' ?>
            >
            <span>
              <span class="block font-medium text-ink">Customer</span>
              <span class="block text-xs text-ink-soft">Cari venue &amp; buat booking lapangan</span>
            </span>
          </label>

          <label class="flex cursor-pointer items-start gap-2.5 rounded-[12px] border border-line bg-surface p-3 text-sm transition-colors hover:border-primary/50 has-checked:border-primary has-checked:bg-primary-soft">
            <input
              type="radio"
              name="account_type"
              value="owner"
              class="mt-0.5 h-4 w-4 accent-primary"
              <?= $values['account_type'] === 'owner' ? 'checked' : '' ?>
            >
            <span>
              <span class="block font-medium text-ink">Pemilik Venue</span>
              <span class="block text-xs text-ink-soft">Daftarkan &amp; kelola venue olahraga</span>
            </span>
          </label>
        </div>
      </fieldset>

      <!-- Input data diri dan kredensial password beserta pesan validasi per field -->
      <label class="block text-sm font-medium text-ink">
        Nama Lengkap
        <input
          type="text"
          name="name"
          value="<?= e($values['name']) ?>"
          autocomplete="name"
          placeholder="Contoh: Budi Santoso"
          required
          class="sc-field"
        >
        <?php if (!empty($errors['name'])): ?>
          <span class="mt-1 block text-xs font-medium text-taken"><?= e($errors['name']) ?></span>
        <?php endif; ?>
      </label>

      <label class="block text-sm font-medium text-ink">
        Email
        <input
          type="email"
          name="email"
          value="<?= e($values['email']) ?>"
          autocomplete="email"
          placeholder="nama@email.com"
          required
          class="sc-field"
        >
        <?php if (!empty($errors['email'])): ?>
          <span class="mt-1 block text-xs font-medium text-taken"><?= e($errors['email']) ?></span>
        <?php endif; ?>
      </label>

      <label class="block text-sm font-medium text-ink">
        Nomor HP <span class="font-normal text-ink-soft">(opsional)</span>
        <input
          type="tel"
          name="phone"
          value="<?= e($values['phone']) ?>"
          autocomplete="tel"
          placeholder="081234567890"
          class="sc-field"
        >
        <?php if (!empty($errors['phone'])): ?>
          <span class="mt-1 block text-xs font-medium text-taken"><?= e($errors['phone']) ?></span>
        <?php endif; ?>
      </label>

      <label class="block text-sm font-medium text-ink">
        Password
        <input
          type="password"
          name="password"
          autocomplete="new-password"
          placeholder="Buat password"
          required
          class="sc-field"
        >
        <span class="mt-1 block text-xs text-ink-soft">Minimal 8 karakter, kombinasi huruf dan angka.</span>
        <?php if (!empty($errors['password'])): ?>
          <span class="mt-1 block text-xs font-medium text-taken"><?= e($errors['password']) ?></span>
        <?php endif; ?>
      </label>

      <label class="block text-sm font-medium text-ink">
        Konfirmasi Password
        <input
          type="password"
          name="password_confirmation"
          autocomplete="new-password"
          placeholder="Ulangi password"
          required
          class="sc-field"
        >
        <?php if (!empty($errors['password_confirmation'])): ?>
          <span class="mt-1 block text-xs font-medium text-taken"><?= e($errors['password_confirmation']) ?></span>
        <?php endif; ?>
      </label>

      <button type="submit" class="sc-btn sc-btn-primary w-full">
        Daftar
      </button>
    </form>

    <p class="mt-6 text-center text-sm text-ink-soft">
      Sudah punya akun?
      <a href="<?= e(base_url('login.php')) ?>" class="font-semibold text-primary hover:underline">
        Masuk di sini
      </a>
    </p>
  </div>
</div>
