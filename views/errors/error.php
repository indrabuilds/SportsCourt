<?php
declare(strict_types=1);
// Cegah akses langsung ke template view di luar controller
if (!defined('APP_NAME')) {
    http_response_code(403);
    exit;
}

/**
 * SportsCourt — View Halaman Error HTTP Seragam (views/errors/error.php)
 * Digunakan oleh render_error_page() untuk merender status 403 Forbidden dan 404 Not Found.
 */
/** @var int $errorStatus */
/** @var string $errorBadge */
/** @var string $errorHeading */
/** @var string $errorMessage */
/** @var string $errorBackUrl */
/** @var string $errorBackLabel */
/** @var bool $errorCentered */
?>
<?php // Pilih tata letak kartu terpusat (403 RBAC) atau header standar (404 halaman/entitas tidak ditemukan) ?>
<?php if ($errorCentered): ?>
  <section class="surface-card mx-auto max-w-lg p-6 sm:p-8 text-center">
    <?php if ($errorBadge !== ''): ?>
      <p class="text-xs font-semibold uppercase tracking-wider text-taken"><?= e($errorBadge) ?></p>
    <?php endif; ?>
    <h1 class="page-title mt-2"><?= e($errorHeading) ?></h1>
    <?php if ($errorMessage !== ''): ?>
      <p class="mt-2 text-sm text-ink-soft"><?= e($errorMessage) ?></p>
    <?php endif; ?>
    <a href="<?= e(base_url($errorBackUrl)) ?>" class="sc-btn sc-btn-primary mt-5"><?= e($errorBackLabel) ?></a>
  </section>
<?php else: ?>
  <div class="page-intro">
    <h1 class="page-title"><?= e($errorHeading) ?></h1>
    <?php if ($errorMessage !== ''): ?>
      <p class="mt-2 text-ink-soft"><?= e($errorMessage) ?></p>
    <?php endif; ?>
    <a href="<?= e(base_url($errorBackUrl)) ?>" class="mt-4 inline-flex text-sm font-medium text-primary hover:underline">
      <?= e($errorBackLabel) ?>
    </a>
  </div>
<?php endif; ?>
