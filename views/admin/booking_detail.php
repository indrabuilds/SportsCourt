<?php
declare(strict_types=1);
// Cegah akses langsung ke template view di luar controller
if (!defined('APP_NAME')) {
    http_response_code(403);
    exit;
}

/**
 * SportsCourt — View Detail & Audit Trail Booking Admin (views/admin/booking_detail.php)
 * Menampilkan ringkasan transaksi booking read-only serta lini masa perubahan status dari booking_status_histories.
 */
/** @var array<string, mixed> $booking */
/** @var array<int, array<string, mixed>> $histories */

$local = format_booking_local((string) $booking['start_at'], (string) $booking['end_at'], (string) $booking['timezone']);
?>
<div class="page-intro">
  <a href="<?= e(base_url('admin_bookings.php')) ?>" class="inline-flex items-center gap-2 text-sm font-medium text-primary hover:underline">
    <?= icon_svg('arrow-left', 16) ?> Kembali ke pantauan
  </a>

  <div class="mt-3 flex flex-wrap items-center gap-3">
    <h1 class="page-title"><?= e($booking['code']) ?></h1>
    <?= booking_badge_html((string) $booking['status']) ?>
  </div>
</div>

<!-- 1. Ringkasan metadata booking (venue, jadwal lokal, pelanggan, tarif & total) -->
<section class="surface-card mt-6 max-w-3xl p-6">
  <dl class="grid gap-4 text-sm sm:grid-cols-2">
    <div>
      <dt class="text-ink-soft">Venue &amp; Lapangan</dt>
      <dd class="mt-0.5 font-semibold text-ink"><?= e($booking['venue_name']) ?> · <?= e($booking['court_name']) ?></dd>
    </div>
    <div>
      <dt class="text-ink-soft">Jadwal Lokal</dt>
      <dd class="mt-0.5 font-semibold text-ink tabular-nums">
        <?= e($local['date']) ?> <?= e($local['start']) ?>–<?= e($local['end']) ?> (<?= e($local['timezone']) ?>)
      </dd>
    </div>
    <div>
      <dt class="text-ink-soft">Pelanggan</dt>
      <dd class="mt-0.5 font-medium text-ink">
        <?= e($booking['customer_name']) ?> · <?= !empty($booking['customer_phone']) ? e($booking['customer_phone']) : e($booking['customer_email']) ?>
      </dd>
    </div>
    <div>
      <dt class="text-ink-soft">Tarif &amp; Total</dt>
      <dd class="mt-0.5 font-semibold text-primary tabular-nums">
        <?= e(format_idr($booking['total_price'])) ?> (<?= e(format_idr($booking['price_per_hour'])) ?>/jam)
      </dd>
    </div>
  </dl>
  <?php if (!empty($booking['notes'])): ?>
    <p class="mt-4 border-t border-line pt-4 text-sm text-ink-soft">Catatan pelanggan: <?= e($booking['notes']) ?></p>
  <?php endif; ?>
</section>

<!-- 2. Lini masa audit perubahan status booking kronologis (aktor, timestamp UTC, alasan) -->
<section class="surface-card mt-6 max-w-3xl p-6">
  <h2 class="section-title">Riwayat Perubahan Status</h2>
  <?php if ($histories === []): ?>
    <p class="mt-3 text-sm text-ink-soft">Belum ada catatan perubahan status.</p>
  <?php else: ?>
    <ol class="mt-4 space-y-3 border-l-2 border-primary/30 pl-4 text-sm text-ink">
      <?php foreach ($histories as $item): ?>
        <li>
          <p class="font-medium">
            <?= $item['from_status'] !== null ? e(booking_status_label((string) $item['from_status'])) . ' → ' : 'Dibuat sebagai ' ?>
            <strong><?= e(booking_status_label((string) $item['to_status'])) ?></strong>
          </p>
          <p class="text-xs text-ink-soft">
            <?= !empty($item['actor_name']) ? 'Oleh ' . e($item['actor_name']) : 'Oleh sistem otomatis' ?>
            · <?= e((string) $item['created_at']) ?> UTC
            <?= !empty($item['reason']) ? ' · Alasan: ' . e($item['reason']) : '' ?>
          </p>
        </li>
      <?php endforeach; ?>
    </ol>
  <?php endif; ?>
</section>
