<?php
declare(strict_types=1);
// Cegah akses langsung ke template view di luar controller
if (!defined('APP_NAME')) {
    http_response_code(403);
    exit;
}

/**
 * SportsCourt — View Detail Venue Publik & Jadwal Slot (views/public/venue.php)
 * Menampilkan profil & foto sampul venue, matriks ketersediaan slot per jam,
 * daftar lapangan aktif, deskripsi, fasilitas, kontak, dan jam operasional.
 */
/** @var array<string, mixed> $venue */
/** @var array<int, array<string, mixed>> $remainingImages */
/** @var array<int, array<string, mixed>> $courts */
/** @var array<int, string> $sportSlugs */
/** @var array<int, array<string, mixed>> $operatingHours */
/** @var array<int, string> $facilities */
/** @var array<string, mixed>|null $selectedCourt */
/** @var string $selectedDate */
/** @var array<string, mixed>|null $availability */
/** @var array{today_day: int, is_open: bool, label: string}|null $clockStatus */
/** @var string $timezoneLabel */
/** @var string|null $phoneHref */
/** @var array<string, mixed>|null $currentUser */

// Pemetaan label status slot dan hak akses tombol booking (tamu diarahkan ke login)
$slotLabels = [
    'available' => 'Tersedia',
    'booked'    => 'Terisi',
    'blocked'   => 'Diblokir',
    'past'      => 'Lewat',
];
$canBook = ($currentUser === null || $currentUser['role'] === 'customer');
$venueId = (int) $venue['id'];
?>
<!-- 1. Header venue, lokasi, badge terverifikasi, dan foto sampul utama -->
<div class="page-intro">
  <a href="<?= e(base_url('explore.php')) ?>" class="inline-flex items-center gap-2 font-medium text-primary hover:underline">
    <?= icon_svg('arrow-left', 16) ?> Kembali ke jelajah
  </a>

  <header class="venue-heading">
    <div class="venue-heading-copy">
      <h1><?= e($venue['name']) ?></h1>
      <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm">
        <p class="flex items-start gap-1.5 text-ink-soft">
          <?= icon_svg('map-pin', 16, 'mt-0.5 shrink-0 text-primary') ?>
          <?= e($venue['address']) ?>, <?= e($venue['city']) ?>, <?= e($venue['province']) ?>
        </p>
        <p class="flex items-center gap-1.5 font-medium text-open">
          <?= icon_svg('badge-check', 16) ?> Venue terverifikasi
        </p>
      </div>
    </div>
    <?= render_venue_cover_html($venue, $sportSlugs, 'venue-heading-photo', true) ?>
  </header>
</div>

<?php // 2. Seksi matriks jadwal ketersediaan per jam (pilih lapangan & tanggal auto-submit) ?>
<?php if ($courts !== [] && $selectedCourt !== null): ?>
  <section id="venue-availability" tabindex="-1" class="venue-schedule" aria-labelledby="availability-title">
    <div class="venue-schedule-header">
      <div>
        <h2 id="availability-title" class="section-title">Jadwal lapangan</h2>
        <?php if ($currentUser === null): ?>
          <p class="mt-0.5 text-sm text-ink-soft">Pilih jam, lalu masuk untuk mengajukan booking.</p>
        <?php elseif ($currentUser['role'] !== 'customer'): ?>
          <p class="mt-0.5 text-sm text-ink-soft">Booking tersedia untuk akun pelanggan.</p>
        <?php endif; ?>
      </div>

      <form method="get" action="<?= e(base_url('venue.php')) ?>#venue-availability" class="venue-schedule-controls">
        <input type="hidden" name="id" value="<?= $venueId ?>">
        <label class="min-w-0 text-xs font-semibold text-ink-soft">
          Lapangan
          <div class="relative mt-1">
            <select name="court" data-autosubmit class="sc-field mt-0 min-h-9 appearance-none py-2 pr-9">
              <?php foreach ($courts as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= (int) $c['id'] === (int) $selectedCourt['id'] ? 'selected' : '' ?>>
                  <?= e($c['name']) ?> · <?= e($c['sport_name']) ?> · <?= e(format_idr($c['price_per_hour'])) ?>/jam
                </option>
              <?php endforeach; ?>
            </select>
            <?= icon_svg('chevron-down', 16, 'pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-ink-soft') ?>
          </div>
        </label>

        <label class="min-w-0 text-xs font-semibold text-ink-soft">
          Tanggal
          <input
            type="date"
            name="date"
            value="<?= e($selectedDate) ?>"
            data-autosubmit
            class="sc-field mt-1 min-h-9 py-2"
          >
        </label>
        <noscript>
          <button type="submit" class="sc-btn sc-btn-line">Tampilkan</button>
        </noscript>
      </form>
    </div>

    <?php if ($availability !== null && !$availability['ok']): ?>
      <p class="mt-3 text-taken" role="alert"><?= e($availability['error'] ?? 'Jadwal gagal dimuat.') ?></p>
    <?php elseif ($availability !== null && !empty($availability['is_closed'])): ?>
      <p class="mt-3 text-ink-soft">Venue tutup pada tanggal yang dipilih.</p>
    <?php elseif ($availability !== null && !empty($availability['slots'])): ?>
      <ul class="mt-3.5 grid grid-cols-2 gap-2 sm:grid-cols-4 md:grid-cols-5 lg:grid-cols-7">
        <?php foreach ($availability['slots'] as $slot): ?>
          <?php
          $st = (string) $slot['status'];
          $slotToneClass = 'sc-slot sc-slot-' . $st;
          $bookingTarget = 'booking_new.php?venue=' . $venueId
              . '&court=' . (int) $selectedCourt['id']
              . '&date=' . urlencode($selectedDate)
              . '&hour=' . (int) $slot['start_hour'];
          $slotHref = null;
          if ($canBook && $st === 'available') {
              $slotHref = $currentUser !== null
                  ? base_url($bookingTarget)
                  : base_url('login.php?redirect=' . urlencode($bookingTarget));
          }
          ?>
          <li>
            <?php if ($slotHref !== null): ?>
              <a href="<?= e($slotHref) ?>" class="<?= e($slotToneClass) ?>">
                <span class="text-sm font-semibold leading-tight tabular-nums"><?= e($slot['label']) ?></span>
                <span class="mt-0.5 text-[11px] font-medium leading-tight text-primary"><?= e($slotLabels[$st] ?? $st) ?></span>
              </a>
            <?php else: ?>
              <div class="<?= e($slotToneClass) ?>">
                <span class="text-sm font-semibold leading-tight tabular-nums"><?= e($slot['label']) ?></span>
                <span class="mt-0.5 text-[11px] font-medium leading-tight"><?= e($slotLabels[$st] ?? $st) ?></span>
              </div>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
<?php endif; ?>

<!-- 3. Daftar seluruh lapangan aktif pada venue untuk berpindah jadwal dengan cepat -->
<section class="mt-5" aria-labelledby="venue-courts-title">
  <h2 id="venue-courts-title" class="section-title">Lapangan</h2>
  <?php if ($courts !== []): ?>
    <ul class="venue-court-list">
      <?php foreach ($courts as $court): ?>
        <?php
        $isSelected = $selectedCourt !== null && (int) $court['id'] === (int) $selectedCourt['id'];
        $courtScheduleHref = base_url('venue.php?id=' . $venueId . '&court=' . (int) $court['id'] . '&date=' . urlencode($selectedDate) . '#venue-availability');
        ?>
        <li class="venue-court-row" <?= $isSelected ? 'data-selected="true"' : '' ?>>
          <div class="venue-court-info">
            <?php if (!empty($court['image_path'])): ?>
              <img src="<?= e(base_url('assets/uploads/' . ltrim((string) $court['image_path'], '/'))) ?>" alt="" loading="lazy">
            <?php endif; ?>
            <div class="min-w-0">
              <h3 class="text-sm font-bold leading-snug text-ink"><?= e($court['name']) ?></h3>
              <p class="venue-court-meta">
                <?= e($court['sport_name']) ?> · <?= e(format_idr($court['price_per_hour'])) ?>/jam
              </p>
              <?php if (!empty($court['description'])): ?>
                <p class="venue-court-description"><?= e($court['description']) ?></p>
              <?php endif; ?>
            </div>
          </div>
          <a
            href="<?= e($courtScheduleHref) ?>"
            class="venue-court-link"
            aria-label="<?= e(($isSelected ? 'Jadwal aktif ' : 'Lihat jadwal ') . $court['name']) ?>"
          >
            <?= $isSelected ? 'Jadwal aktif' : 'Lihat jadwal' ?>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php else: ?>
    <p class="mt-3 text-ink-soft">Venue ini belum punya lapangan aktif.</p>
  <?php endif; ?>
</section>

<!-- 4. Informasi detail venue (deskripsi, fasilitas, kontak, galeri) dan tabel jam operasional -->
<div class="venue-information">
  <section class="venue-info-card surface-card" aria-labelledby="venue-about-title">
    <h2 id="venue-about-title" class="section-title">Tentang venue</h2>
    <?php if (!empty($venue['description'])): ?>
      <p class="mt-2.5 whitespace-pre-line text-sm leading-relaxed text-ink-soft"><?= e($venue['description']) ?></p>
    <?php else: ?>
      <p class="mt-2.5 text-sm text-ink-soft">Informasi deskripsi venue belum ditambahkan.</p>
    <?php endif; ?>

    <?php if ($facilities !== []): ?>
      <div class="mt-5 border-t border-line/70 pt-4">
        <h3 id="venue-facilities-title" class="text-xs font-semibold tracking-[0.04em] text-ink-soft uppercase">
          Fasilitas
        </h3>
        <ul aria-labelledby="venue-facilities-title" class="venue-facility-list">
          <?php foreach ($facilities as $fKey): ?>
            <li class="venue-facility-chip">
              <?= icon_svg('check', 15, 'shrink-0 text-primary') ?>
              <span><?= e(VENUE_FACILITIES[$fKey]) ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <?php if (!empty($venue['phone']) && $phoneHref !== null): ?>
      <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-line/70 pt-4">
        <div class="min-w-0">
          <p class="text-xs font-semibold tracking-[0.04em] text-ink-soft uppercase">Kontak venue</p>
          <p class="mt-0.5 text-sm font-semibold text-ink tabular-nums"><?= e($venue['phone']) ?></p>
        </div>
        <a href="<?= e($phoneHref) ?>" class="venue-contact-link">
          <?= icon_svg('phone', 14) ?>
          Hubungi venue
        </a>
      </div>
    <?php endif; ?>

    <?php if ($remainingImages !== []): ?>
      <ul aria-label="Foto venue" class="mt-5 grid gap-3 border-t border-line/70 pt-4 sm:grid-cols-2">
        <?php foreach ($remainingImages as $img): ?>
          <li>
            <img
              src="<?= e(base_url('assets/uploads/' . ltrim((string) $img['path'], '/'))) ?>"
              alt=""
              class="aspect-[16/10] w-full rounded-xl object-cover"
              loading="lazy"
            >
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <section class="venue-info-card surface-card" aria-labelledby="venue-hours-title">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <h2 id="venue-hours-title" class="section-title">Jam operasional</h2>
      <?php if ($clockStatus !== null): ?>
        <span class="sc-badge <?= $clockStatus['is_open'] ? 'sc-badge-open' : 'sc-badge-quiet' ?>">
          <?= e($clockStatus['label']) ?>
        </span>
      <?php endif; ?>
    </div>

    <ul class="venue-hours-list">
      <?php foreach ($operatingHours as $hour): ?>
        <?php
        $dayNum = (int) $hour['day_of_week'];
        $isToday = $clockStatus !== null && $clockStatus['today_day'] === $dayNum;
        $isClosed = !empty($hour['is_closed']) || $hour['open_hour'] === null || $hour['close_hour'] === null;
        ?>
        <li class="venue-hours-row" <?= $isToday ? 'data-today="true"' : '' ?>>
          <span class="flex items-center gap-2">
            <span><?= e(DAY_NAMES_ID[$dayNum] ?? (string) $dayNum) ?></span>
            <?php if ($isToday): ?>
              <span class="venue-today-tag">Hari ini</span>
            <?php endif; ?>
          </span>
          <span class="tabular-nums <?= $isClosed ? 'font-medium text-taken/80' : ($isToday ? 'font-semibold text-ink' : 'text-ink-soft') ?>">
            <?= $isClosed ? 'Tutup' : sprintf('%02d:00–%02d:00', (int) $hour['open_hour'], (int) $hour['close_hour']) ?>
          </span>
        </li>
      <?php endforeach; ?>
    </ul>

    <p class="mt-3.5 flex items-center gap-1.5 border-t border-line/70 pt-3 text-xs text-ink-soft">
      <?= icon_svg('clock', 14, 'shrink-0 text-primary') ?>
      Zona waktu <?= e($timezoneLabel) ?>
    </p>
  </section>
</div>
