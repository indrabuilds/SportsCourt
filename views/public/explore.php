<?php
declare(strict_types=1);
// Cegah akses langsung ke template view di luar controller
if (!defined('APP_NAME')) {
    http_response_code(403);
    exit;
}

/**
 * SportsCourt — View Jelajah & Pencarian Venue (views/public/explore.php)
 * Menampilkan formulir pencarian (kata kunci, kota, rentang harga), tab kategori olahraga,
 * grid kartu venue terverifikasi, serta navigasi paginasi.
 */
/** @var array<int, string> $cities */
/** @var array<int, array<string, mixed>> $sportRows */
/** @var array<int, array{label: string, min: ?float, max: ?float}> $priceRanges */
/** @var string $selectedCity */
/** @var string $searchQuery */
/** @var string $selectedSport */
/** @var int $rangeKey */
/** @var int $totalVenues */
/** @var int $currentPage */
/** @var int $lastPage */
/** @var array<int, array<string, mixed>> $venues */
/** @var array<int, array<int, array{name: string, slug: string}>> $venueSportsMap */
/** @var Closure $buildExplorePageUrl */

$filterControlClass = 'w-full rounded-[10px] border border-line bg-surface py-2.5 text-sm/5 text-ink placeholder:text-ink-soft/75 transition-colors hover:border-primary/45 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20';
?>
<!-- 1. Header halaman dan formulir filter pencarian (kata kunci, kota, rentang harga) -->
<div class="explore-intro">
  <header class="explore-heading">
    <h1>Jelajah lapangan</h1>
  </header>

  <form id="explore-filter-form" method="get" action="<?= e(base_url('explore.php')) ?>" aria-label="Pencarian dan filter venue" class="explore-form">
    <div class="relative flex items-center">
      <?= icon_svg('search', 20, 'pointer-events-none absolute left-3.5 text-ink-soft') ?>
      <input
        id="pencarian-venue"
        name="q"
        type="search"
        aria-label="Cari nama venue atau alamat"
        value="<?= e($searchQuery) ?>"
        placeholder="Nama venue atau alamat"
        class="<?= e($filterControlClass) ?> scroll-mt-36 pr-3.5 pl-10"
      >
    </div>

    <div class="relative min-w-0">
      <select
        aria-label="Kota atau lokasi"
        name="city"
        class="<?= e($filterControlClass) ?> appearance-none pr-9 pl-3.5"
      >
        <option value="" <?= $selectedCity === '' ? 'selected' : '' ?>>Semua kota</option>
        <?php if ($selectedCity !== '' && !in_array($selectedCity, $cities, true)): ?>
          <option value="<?= e($selectedCity) ?>" selected><?= e($selectedCity) ?></option>
        <?php endif; ?>
        <?php foreach ($cities as $city): ?>
          <option value="<?= e($city) ?>" <?= $selectedCity === $city ? 'selected' : '' ?>><?= e($city) ?></option>
        <?php endforeach; ?>
      </select>
      <?= icon_svg('chevron-down', 16, 'pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-ink-soft') ?>
    </div>

    <div class="relative min-w-0">
      <select
        aria-label="Rentang harga"
        name="range"
        class="<?= e($filterControlClass) ?> appearance-none pr-9 pl-3.5"
      >
        <?php foreach ($priceRanges as $idx => $range): ?>
          <option value="<?= $idx ?>" <?= $rangeKey === $idx ? 'selected' : '' ?>><?= e($range['label']) ?></option>
        <?php endforeach; ?>
      </select>
      <?= icon_svg('chevron-down', 16, 'pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-ink-soft') ?>
    </div>

    <button type="submit" class="sc-btn sc-btn-primary min-h-[2.85rem]">
      Cari venue
    </button>
  </form>
</div>

<!-- 2. Tab filter kategori olahraga (auto-submit) dan indikator total hasil -->
<div class="explore-filters">
  <fieldset class="explore-sport-filter">
    <legend class="sr-only">Olahraga</legend>
    <div class="explore-sport-options">
      <label class="explore-sport-option">
        <input
          type="radio"
          form="explore-filter-form"
          class="sr-only"
          name="sport"
          value=""
          aria-label="Semua olahraga"
          data-autosubmit
          <?= $selectedSport === '' ? 'checked' : '' ?>
        >
        Semua
      </label>
      <?php foreach ($sportRows as $sport): ?>
        <label class="explore-sport-option">
          <input
            type="radio"
            form="explore-filter-form"
            class="sr-only"
            name="sport"
            value="<?= e((string) $sport['slug']) ?>"
            data-autosubmit
            <?= $selectedSport === (string) $sport['slug'] ? 'checked' : '' ?>
          >
          <?= e((string) $sport['name']) ?>
        </label>
      <?php endforeach; ?>
    </div>
  </fieldset>

  <?php if ($totalVenues > 0): ?>
    <span class="text-sm text-ink-soft tabular-nums" role="status">
      <?= $totalVenues ?> venue
    </span>
  <?php endif; ?>
</div>

<?php // 3. Grid kartu venue hasil pencarian atau pesan kosong ?>
<?php if ($venues === []): ?>
  <p class="py-6 text-ink-soft" role="status">Tidak ada venue yang cocok. Coba ubah kata kunci atau filter.</p>
<?php else: ?>
  <ul aria-label="Daftar venue terverifikasi" class="explore-results">
    <?php foreach ($venues as $venue): ?>
      <?php
      $vid = (int) $venue['id'];
      $vSports = $venueSportsMap[$vid] ?? [];
      $sportNames = array_map(static fn (array $s): string => $s['name'], $vSports);
      $sportSlugs = array_map(static fn (array $s): string => $s['slug'], $vSports);
      $summaryParts = array_merge($sportNames, [(int) $venue['court_count'] . ' lapangan']);
      ?>
      <li class="explore-card">
        <?= render_venue_cover_html($venue, $sportSlugs, 'aspect-[16/9]') ?>
        <div class="explore-card-details">
          <h2><?= e($venue['name']) ?></h2>
          <p class="explore-card-meta"><?= e($venue['address']) ?>, <?= e($venue['city']) ?></p>
          <p class="explore-card-sports"><?= e(implode(' · ', $summaryParts)) ?></p>
          <div class="explore-card-action">
            <span class="explore-card-price">
              <?= $venue['starting_price'] !== null ? 'Mulai ' . e(format_idr($venue['starting_price'])) . '/jam' : 'Harga belum tersedia' ?>
            </span>
            <a
              href="<?= e(base_url('venue.php?id=' . $vid)) ?>"
              aria-label="<?= e('Lihat detail dan jadwal ' . $venue['name']) ?>"
              class="explore-card-link"
            >
              Lihat jadwal <?= icon_svg('arrow-up-right', 16) ?>
            </a>
          </div>
        </div>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>

<?php // 4. Navigasi paginasi dengan mempertahankan seluruh parameter filter aktif ?>
<?php if ($lastPage > 1): ?>
  <?php
  $pageNumbers = array_values(array_unique([
      max(1, $currentPage - 1),
      $currentPage,
      min($lastPage, $currentPage + 1),
  ]));
  $pageBtnClass = 'rounded-[10px] border border-line bg-surface px-3.5 py-1.5 text-sm/5 font-medium text-ink hover:bg-panel';
  $disabledBtnClass = 'rounded-[10px] border border-line bg-panel px-3.5 py-1.5 text-sm/5 font-medium text-ink-soft cursor-not-allowed';
  ?>
  <nav aria-label="Halaman" class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-6">
    <span class="text-[13px]/[18px] text-ink-soft tabular-nums">Halaman <?= $currentPage ?> dari <?= $lastPage ?></span>
    <div class="flex flex-wrap items-center gap-2">
      <?php if ($currentPage > 1): ?>
        <a href="<?= e($buildExplorePageUrl($currentPage - 1)) ?>" class="<?= e($pageBtnClass) ?>">Sebelumnya</a>
      <?php else: ?>
        <span class="<?= e($disabledBtnClass) ?>" aria-disabled="true">Sebelumnya</span>
      <?php endif; ?>

      <?php foreach ($pageNumbers as $pNum): ?>
        <?php if ($pNum === $currentPage): ?>
          <span aria-current="page" class="rounded-[10px] border border-primary bg-primary px-3.5 py-1.5 text-sm/5 font-medium text-on-primary tabular-nums">
            <?= $pNum ?>
          </span>
        <?php else: ?>
          <a href="<?= e($buildExplorePageUrl($pNum)) ?>" class="<?= e($pageBtnClass) ?> tabular-nums"><?= $pNum ?></a>
        <?php endif; ?>
      <?php endforeach; ?>

      <?php if ($currentPage < $lastPage): ?>
        <a href="<?= e($buildExplorePageUrl($currentPage + 1)) ?>" class="<?= e($pageBtnClass) ?>">Berikutnya</a>
      <?php else: ?>
        <span class="<?= e($disabledBtnClass) ?>" aria-disabled="true">Berikutnya</span>
      <?php endif; ?>
    </div>
  </nav>
<?php endif; ?>
