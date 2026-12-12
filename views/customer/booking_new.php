<?php
declare(strict_types=1);
// Cegah akses langsung ke template view di luar controller
if (!defined('APP_NAME')) {
    http_response_code(403);
    exit;
}

/**
 * SportsCourt — View Formulir Pengajuan Booking (views/customer/booking_new.php)
 * Menampilkan matriks slot jam pada tanggal terpilih, ringkasan tarif & durasi (preview JS),
 * serta kartu konfirmasi kode booking setelah pengajuan berhasil.
 */
/** @var bool $hasSelection */
/** @var int $venueId */
/** @var int $courtId */
/** @var string $date */
/** @var int $hour */
/** @var array<string, mixed>|null $venue */
/** @var array<string, mixed>|null $court */
/** @var array<string, mixed>|null $availability */
/** @var string|null $formError */
/** @var array<string, mixed>|null $createdBooking */
/** @var int $durationValue */
/** @var string $notesValue */

$slotLabels = [
    'available' => 'Tersedia',
    'booked'    => 'Terisi',
    'blocked'   => 'Diblokir',
    'past'      => 'Lewat',
];

// Format tanggal YYYY-MM-DD menjadi label lengkap berbahasa Indonesia (misal: Senin, 12 Desember 2026)
$monthsId = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];
$dateLabel = $date;
if ($hasSelection) {
    $dtObj = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    if ($dtObj !== false) {
        $isoDay = (int) $dtObj->format('N');
        $monthNum = (int) $dtObj->format('n');
        $dateLabel = (DAY_NAMES_ID[$isoDay] ?? '') . ', ' . (int) $dtObj->format('j') . ' ' . ($monthsId[$monthNum] ?? '') . ' ' . $dtObj->format('Y');
    }
}
?>
<?php if (!$hasSelection): ?>
  <div class="page-intro">
    <h1 class="page-title">Slot belum dipilih</h1>
    <p class="mt-3 max-w-xl text-sm leading-relaxed text-ink-soft">
      Pilih jam kosong di halaman venue. Formulir ini tidak menerima harga atau status dari halaman.
    </p>
    <a href="<?= e(base_url('explore.php')) ?>" class="mt-4 inline-flex text-sm font-medium text-primary hover:underline">
      Cari lapangan
    </a>
  </div>
<?php else: ?>
  <div class="page-intro">
    <a href="<?= e(base_url('venue.php?id=' . $venueId . '&court=' . $courtId . '&date=' . urlencode($date))) ?>" class="inline-flex items-center gap-2 font-medium text-primary hover:underline">
      <?= icon_svg('arrow-left', 16) ?> Kembali ke venue
    </a>
    <h1 class="page-title mt-3">Cek Ketersediaan &amp; Buat Booking</h1>
    <p class="mt-2 max-w-2xl text-ink-soft">Pilih jam yang tersedia dan ajukan permintaan kepada pemilik venue.</p>
  </div>

  <?php if ($venue === null || $court === null): ?>
    <p class="mt-6 text-taken" role="alert">Lapangan ini tidak bisa dipesan dari halaman publik.</p>
  <?php // Tampilan kartu sukses setelah booking berhasil disimpan di server ?>
  <?php elseif ($createdBooking !== null): ?>
    <section class="surface-card mt-6 max-w-xl space-y-3 p-6" role="status">
      <h2 class="section-title flex items-center gap-2">
        <?= icon_svg('check-circle', 22, 'text-primary') ?>
        Booking <?= e($createdBooking['code']) ?> diajukan
      </h2>
      <p>
        Status <?= e(booking_status_label((string) $createdBooking['status'])) ?> ·
        <?= e($createdBooking['local']['date']) ?> <?= e($createdBooking['local']['start']) ?>–<?= e($createdBooking['local']['end']) ?>
        (<?= e($createdBooking['local']['timezone']) ?>).
      </p>
      <p class="font-semibold text-primary tabular-nums">Total <?= e(format_idr($createdBooking['total_price'])) ?></p>
      <p class="text-ink-soft">Pemilik venue perlu mengonfirmasi sebelum batas waktu pengajuan habis.</p>
      <a href="<?= e(base_url('my_bookings.php')) ?>" class="sc-btn sc-btn-primary mt-2">Lihat Jadwal Saya</a>
    </section>
  <?php else: ?>
    <?php
    $selectedSlot = null;
    if ($availability !== null && !empty($availability['slots'])) {
        foreach ($availability['slots'] as $s) {
            if ((int) $s['start_hour'] === $hour) {
                $selectedSlot = $s;
                break;
            }
        }
    }
    $canSubmit = ($selectedSlot !== null && $selectedSlot['status'] === 'available');
    $estimatedTotal = (float) $court['price_per_hour'] * $durationValue;
    ?>
    <form method="post" action="<?= e(base_url('booking_new.php')) ?>" class="mt-6 grid items-start gap-6 lg:grid-cols-[7fr_5fr]" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="venue" value="<?= $venueId ?>">
      <input type="hidden" name="court" value="<?= $courtId ?>">
      <input type="hidden" name="date" value="<?= e($date) ?>">
      <input type="hidden" name="hour" value="<?= $hour ?>">

      <!-- Kolom kiri: matriks slot ketersediaan untuk memeriksa atau berpindah jam mulai -->
      <section class="surface-card space-y-5 p-5 sm:p-6" aria-labelledby="booking-availability">
        <dl class="grid gap-3 sm:grid-cols-2">
          <div class="rounded-md bg-panel p-3">
            <dt class="text-xs font-medium text-ink-soft">Lapangan</dt>
            <dd class="mt-1 font-semibold"><?= e($court['name']) ?></dd>
          </div>
          <div class="rounded-md bg-panel p-3">
            <dt class="text-xs font-medium text-ink-soft">Tanggal</dt>
            <dd class="mt-1 flex items-center gap-2 font-semibold">
              <?= icon_svg('calendar', 15) ?> <?= e($dateLabel) ?>
            </dd>
          </div>
        </dl>

        <h2 id="booking-availability" class="section-title">Ketersediaan Slot</h2>

        <?php if ($availability !== null && !$availability['ok']): ?>
          <p role="alert" class="text-taken"><?= e($availability['error'] ?? 'Jadwal gagal dimuat.') ?></p>
        <?php elseif ($availability !== null && !empty($availability['is_closed'])): ?>
          <p class="text-ink-soft">Venue tutup pada tanggal ini.</p>
        <?php elseif ($availability !== null && !empty($availability['slots'])): ?>
          <ul class="grid grid-cols-2 gap-2 sm:grid-cols-3 md:grid-cols-4">
            <?php foreach ($availability['slots'] as $slot): ?>
              <?php
              $st = (string) $slot['status'];
              $sHour = (int) $slot['start_hour'];
              $isCurrent = ($sHour === $hour);
              $slotCls = 'sc-slot sc-slot-' . $st . ($isCurrent && $st === 'available' ? ' sc-slot-selected' : '');
              $switchHref = base_url('booking_new.php?venue=' . $venueId . '&court=' . $courtId . '&date=' . urlencode($date) . '&hour=' . $sHour);
              ?>
              <li>
                <?php if ($st === 'available'): ?>
                  <a
                    href="<?= e($switchHref) ?>"
                    <?= $isCurrent ? 'aria-current="true"' : '' ?>
                    class="<?= e($slotCls) ?>"
                  >
                    <span class="text-sm font-semibold leading-tight tabular-nums"><?= e($slot['label']) ?></span>
                    <span class="mt-0.5 text-[11px] font-medium leading-tight <?= !$isCurrent ? 'text-primary' : '' ?>">
                      <?= e($slotLabels[$st] ?? $st) ?>
                    </span>
                  </a>
                <?php else: ?>
                  <div class="<?= e($slotCls) ?>">
                    <span class="text-sm font-semibold leading-tight tabular-nums"><?= e($slot['label']) ?></span>
                    <span class="mt-0.5 text-[11px] font-medium leading-tight"><?= e($slotLabels[$st] ?? $st) ?></span>
                  </div>
                <?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </section>

      <!-- Kolom kanan: ringkasan pesanan, pilihan durasi, catatan, dan estimasi total harga -->
      <aside class="booking-summary surface-card space-y-5 p-5 sm:p-6" aria-labelledby="booking-summary">
        <h2 id="booking-summary" class="section-title">Ringkasan Pengajuan</h2>
        <dl class="space-y-2 rounded-md bg-panel p-4">
          <div class="flex justify-between gap-3">
            <dt class="text-ink-soft">Venue</dt>
            <dd class="text-right font-semibold"><?= e($venue['name']) ?></dd>
          </div>
          <div class="flex justify-between gap-3">
            <dt class="text-ink-soft">Mulai</dt>
            <dd class="text-right font-semibold tabular-nums"><?= e($selectedSlot['label'] ?? sprintf('%02d:00', $hour)) ?></dd>
          </div>
          <div class="flex justify-between gap-3">
            <dt class="text-ink-soft">Tarif</dt>
            <dd class="text-right font-semibold tabular-nums"><?= e(format_idr($court['price_per_hour'])) ?>/jam</dd>
          </div>
        </dl>

        <?php if ($formError !== null): ?>
          <div role="alert" class="sc-alert sc-alert-error"><?= e($formError) ?></div>
        <?php endif; ?>

        <label class="block text-sm font-medium text-ink" for="duration_hours">
          Durasi
          <select
            id="duration_hours"
            name="duration_hours"
            data-booking-duration
            data-price-per-hour="<?= e((string) (float) $court['price_per_hour']) ?>"
            class="sc-field"
          >
            <?php for ($d = BOOKING_MIN_HOURS; $d <= BOOKING_MAX_HOURS; $d++): ?>
              <option value="<?= $d ?>" <?= $durationValue === $d ? 'selected' : '' ?>><?= $d ?> jam</option>
            <?php endfor; ?>
          </select>
        </label>

        <label class="block text-sm font-medium text-ink" for="notes">
          Catatan <span class="font-normal text-ink-soft">(opsional)</span>
          <textarea
            id="notes"
            name="notes"
            rows="3"
            maxlength="500"
            class="sc-field"
          ><?= e($notesValue) ?></textarea>
        </label>

        <div class="flex items-center justify-between gap-3 border-t border-line pt-4">
          <span class="font-semibold">Perkiraan total</span>
          <span data-booking-total class="font-display text-xl font-semibold text-primary tabular-nums">
            <?= e(format_idr($estimatedTotal)) ?>
          </span>
        </div>

        <p class="text-xs text-ink-soft">
          Total akhir dihitung ulang oleh server saat diajukan. Booking menunggu konfirmasi pemilik venue.
        </p>

        <button type="submit" class="sc-btn sc-btn-primary w-full" <?= !$canSubmit ? 'disabled' : '' ?>>
          Ajukan Booking
        </button>
      </aside>
    </form>
  <?php endif; ?>
<?php endif; ?>
