<?php
declare(strict_types=1);
// Cegah akses langsung ke template view di luar controller
if (!defined('APP_NAME')) {
    http_response_code(403);
    exit;
}

/**
 * SportsCourt — View Beranda Publik (views/public/landing.php)
 * Menampilkan hero scroll-scrubbed, katalog olahraga dengan crossfade foto,
 * stepper 3 langkah booking, showcase parallax, dan ajakan pendaftaran pemilik venue.
 */
/** @var array<int, array{slug: string, name: string, image: string}> $landingSports */
/** @var array<int, array{heading: string, detail: string}> $bookingSteps */
/** @var array<string, mixed>|null $currentUser */
?>
<!-- 1. Hero sticky dengan efek ekspansi bingkai foto dan overlay teks saat digulir -->
<section class="landing-hero">
  <div class="landing-hero-sticky">
    <div class="landing-hero-copy page-gutter">
      <h1>Cari lapangan. Main bareng.</h1>
      <p>Bandingkan tarif lapangan dan cek jam kosong sebelum ajukan booking.</p>
      <a href="<?= e(base_url('explore.php')) ?>" class="landing-action">
        Jelajah venue <?= icon_svg('arrow-right', 19) ?>
      </a>
    </div>

    <div class="landing-hero-frame" aria-hidden="true">
      <img
        src="<?= e(base_url('assets/img/club-hero-sunny-4k.webp')) ?>"
        alt=""
        fetchpriority="high"
        class="landing-hero-photo"
        width="3840"
        height="2144"
      >
      <div class="landing-hero-scrim"></div>
      <div class="landing-hero-copy landing-hero-copy-overlay page-gutter">
        <span class="landing-hero-title-mirror">Cari lapangan. Main bareng.</span>
        <p>Bandingkan tarif lapangan dan cek jam kosong sebelum ajukan booking.</p>
        <span class="landing-action landing-action-spacer">
          Jelajah venue <?= icon_svg('arrow-right', 19) ?>
        </span>
      </div>
    </div>
  </div>
</section>

<div class="landing-after-hero">
  <!-- 2. Bagian pilihan kategori olahraga dengan foto dinamis saat hover/fokus -->
  <section id="pilih-olahraga" aria-labelledby="sport-heading" class="landing-sports">
    <div class="landing-sports-layout page-gutter">
      <div>
        <h2 id="sport-heading" data-reveal="left">Pilih olahraga</h2>
        <ul data-sport-list>
          <?php foreach ($landingSports as $idx => $sport): ?>
            <li data-reveal="left" data-reveal-delay="<?= 80 + ($idx * 70) ?>ms">
              <a
                href="<?= e(base_url('explore.php?city=&sport=' . urlencode($sport['slug']))) ?>"
                data-sport-trigger="<?= e($sport['slug']) ?>"
              >
                <?= e($sport['name']) ?>
                <?= icon_svg('arrow-right', 19) ?>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>

      <div class="landing-sports-media" data-reveal="media-right" data-reveal-delay="120ms">
        <img
          src="<?= e(base_url('assets/img/club-sports-landscape-hd.webp')) ?>"
          alt=""
          width="2400"
          height="1600"
          loading="lazy"
          class="landing-sports-photo landing-sports-photo-base"
        >
        <?php foreach ($landingSports as $sport): ?>
          <img
            src="<?= e(base_url($sport['image'])) ?>"
            alt=""
            width="2400"
            height="1600"
            loading="lazy"
            decoding="async"
            class="landing-sports-photo"
            data-sport="<?= e($sport['slug']) ?>"
            data-active="false"
          >
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- 3. Stepper 3 langkah cara booking dengan progres garis mengikuti posisi scroll -->
  <section id="cara-kerja" aria-labelledby="booking-heading" class="landing-booking">
    <div class="page-gutter">
      <h2 id="booking-heading" data-reveal="up">Cara booking</h2>
      <ol class="landing-booking-steps" role="list">
        <?php foreach ($bookingSteps as $idx => $step): ?>
          <li data-reveal="up" data-reveal-delay="<?= 90 + ($idx * 100) ?>ms">
            <h3><?= e($step['heading']) ?></h3>
            <p><?= e($step['detail']) ?></p>
          </li>
        <?php endforeach; ?>
      </ol>
    </div>
  </section>

  <!-- 4. Banner showcase visual lapangan dengan efek parallax halus -->
  <section class="landing-showcase" data-reveal="curtain" aria-hidden="true">
    <img
      src="<?= e(base_url('assets/img/club-booking-court-empty-4k.webp')) ?>"
      alt=""
      width="3840"
      height="2162"
      loading="lazy"
      class="landing-booking-photo"
    >
  </section>

  <?php // 5. Ajakan kemitraan pemilik venue (hanya tampil untuk tamu atau akun owner) ?>
  <?php if ($currentUser === null || $currentUser['role'] === 'owner'): ?>
    <section id="untuk-owner" aria-labelledby="owner-heading" class="landing-owner page-gutter">
      <div data-reveal="left">
        <h2 id="owner-heading">Punya lapangan?</h2>
        <p>Atur tarif dan jam operasional, lalu kelola booking yang masuk.</p>
      </div>
      <div class="landing-owner-cta" data-reveal="right" data-reveal-delay="120ms">
        <a
          href="<?= e(base_url($currentUser !== null ? 'owner_venues.php?action=new' : 'register.php?type=owner')) ?>"
          class="landing-action"
        >
          Daftarkan venue <?= icon_svg('arrow-right', 19) ?>
        </a>
      </div>
    </section>
  <?php endif; ?>
</div>
