/**
 * SportsCourt — Vanilla JavaScript UI Enhancements (No Framework)
 * Handles:
 *  1. Sticky frosted-glass navbar state on scroll
 *  2. Landing page scroll-scrubbed hero expansion, stepper fill, parallax & reveal
 *  3. Landing page sport hover/focus image crossfade
 *  4. Auto-submitting filter controls & live booking total price calculation
 *  5. Inline toggle forms (reject/cancel reason, rename sport, delete confirmation)
 */
(function () {
  'use strict';

  // 1. Status frosted-glass pada sticky navbar saat halaman digulir melewati 12px
  var header = document.querySelector('.site-header');
  if (header) {
    // Sinkronkan atribut data-scrolled agar CSS menerapkan efek blur dan bayangan lembut
    var syncHeader = function () {
      if (window.scrollY > 12) {
        header.setAttribute('data-scrolled', 'true');
      } else {
        header.removeAttribute('data-scrolled');
      }
    };
    syncHeader();
    window.addEventListener('scroll', syncHeader, { passive: true });
  }

  // 2. Animasi interaktif halaman beranda (scroll reveal, hero ekspansi, stepper, dan parallax)
  var heroStage = document.querySelector('.landing-hero');
  var heroCopy = document.querySelector('.landing-hero-copy:not(.landing-hero-copy-overlay)');
  var afterHero = document.querySelector('.landing-after-hero');
  var bookingSteps = document.querySelector('.landing-booking-steps');
  var showcase = document.querySelector('.landing-showcase');

  // 2a. Reveal elemen bertahap saat masuk viewport via IntersectionObserver (hormati prefers-reduced-motion)
  if (afterHero) {
    var revealTargets = Array.prototype.slice.call(afterHero.querySelectorAll('[data-reveal]'));
    revealTargets.forEach(function (el) {
      var delay = el.getAttribute('data-reveal-delay');
      if (delay && /^[0-9]+(ms|s)$/.test(delay)) {
        el.style.setProperty('--reveal-delay', delay);
      }
    });
    var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

    var revealAll = function () {
      revealTargets.forEach(function (el) {
        el.setAttribute('data-revealed', 'true');
      });
    };

    if (reducedMotion.matches || typeof IntersectionObserver === 'undefined') {
      revealAll();
    } else if (revealTargets.length > 0) {
      afterHero.setAttribute('data-reveal-ready', 'true');
      var observer = new IntersectionObserver(
        function (entries) {
          entries.forEach(function (entry) {
            if (entry.isIntersecting) {
              entry.target.setAttribute('data-revealed', 'true');
              observer.unobserve(entry.target);
            }
          });
        },
        { rootMargin: '0px 0px -8% 0px', threshold: 0.08 }
      );

      revealTargets.forEach(function (el) {
        var rect = el.getBoundingClientRect();
        if (rect.top < window.innerHeight * 0.94 && rect.bottom > 0) {
          el.setAttribute('data-revealed', 'true');
        } else {
          observer.observe(el);
        }
      });
    }
  }

  // 2b. Efek scroll-scrubbed via requestAnimationFrame untuk hero clip-path, progres stepper, dan parallax
  if (heroStage) {
    var reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    var stepItems = bookingSteps ? Array.prototype.slice.call(bookingSteps.querySelectorAll('li')) : [];
    var frameId = 0;

    // Distribusikan progres scroll (0..1) ke masing-masing 3 segmen langkah booking
    var applyBookingProgress = function (p) {
      if (!bookingSteps) return;
      bookingSteps.style.setProperty('--booking-p', p.toFixed(4));
      var fills = [
        Math.min(1, Math.max(0, (p - 0.04) / 0.32)),
        Math.min(1, Math.max(0, (p - 0.36) / 0.33)),
        Math.min(1, Math.max(0, (p - 0.69) / 0.31))
      ];
      var thresholds = [0.04, 0.36, 0.69];
      stepItems.forEach(function (item, index) {
        var fill = fills[index] || 0;
        item.style.setProperty('--step-fill', fill.toFixed(4));
        item.setAttribute('data-active', p >= (thresholds[index] || 1) ? 'true' : 'false');
      });
    };

    // Ukur tinggi aktual teks hero agar posisi awal bingkai foto tidak menutupi judul
    var syncCopyHeight = function () {
      if (!heroCopy) return;
      var h = Math.ceil(heroCopy.getBoundingClientRect().height);
      if (h > 0) {
        heroStage.style.setProperty('--hero-copy-h', h + 'px');
      }
    };

    // Hitung rasio scroll dengan kurva smoothstep (3x^2 - 2x^3) untuk transisi hero yang halus
    var updateScrollEffects = function () {
      frameId = 0;
      if (reduced.matches) {
        heroStage.style.setProperty('--hero-p', '0');
        applyBookingProgress(1);
        if (showcase) showcase.style.setProperty('--showcase-drift', '0');
        return;
      }

      var rect = heroStage.getBoundingClientRect();
      var endScrollY = window.scrollY + rect.bottom - window.innerHeight;
      var expandDistance = Math.max(1, endScrollY * 0.82);
      var raw = Math.min(1, Math.max(0, window.scrollY / expandDistance));
      var eased = raw * raw * (3 - 2 * raw);
      heroStage.style.setProperty('--hero-p', eased.toFixed(4));

      if (bookingSteps) {
        var bRect = bookingSteps.getBoundingClientRect();
        var viewH = window.innerHeight || 1;
        var maxRemaining = Math.max(0, document.documentElement.scrollHeight - viewH - window.scrollY);
        var startTop = viewH * 0.82;
        var endTop = Math.max(viewH * 0.24, bRect.top - maxRemaining + 24);
        var travel = Math.max(1, startTop - endTop);
        var bookingP = Math.min(1, Math.max(0, (startTop - bRect.top) / travel));
        applyBookingProgress(bookingP);
      }

      if (showcase) {
        var sRect = showcase.getBoundingClientRect();
        var vh = window.innerHeight || 1;
        var drift = Math.min(
          1,
          Math.max(-1, (sRect.top + sRect.height / 2 - vh / 2) / Math.max(1, (vh + sRect.height) / 2))
        );
        showcase.style.setProperty('--showcase-drift', drift.toFixed(4));
      }
    };

    // Jadwalkan pembaruan maksimal sekali per frame layar untuk menjaga kelancaran scroll
    var scheduleUpdate = function () {
      if (frameId === 0) {
        frameId = window.requestAnimationFrame(updateScrollEffects);
      }
    };

    syncCopyHeight();
    updateScrollEffects();
    window.addEventListener('scroll', scheduleUpdate, { passive: true });
    window.addEventListener('resize', function () {
      syncCopyHeight();
      scheduleUpdate();
    }, { passive: true });
  }

  // 3. Crossfade foto olahraga saat kursor hover atau fokus keyboard pada daftar olahraga beranda
  var sportList = document.querySelector('[data-sport-list]');
  if (sportList) {
    var sportPhotos = Array.prototype.slice.call(document.querySelectorAll('.landing-sports-photo[data-sport]'));
    var setActiveSport = function (slug) {
      sportPhotos.forEach(function (img) {
        img.setAttribute('data-active', img.getAttribute('data-sport') === slug ? 'true' : 'false');
      });
    };

    Array.prototype.slice.call(sportList.querySelectorAll('[data-sport-trigger]')).forEach(function (link) {
      var slug = link.getAttribute('data-sport-trigger');
      link.addEventListener('mouseenter', function () { setActiveSport(slug); });
      link.addEventListener('focus', function () { setActiveSport(slug); });
    });

    sportList.addEventListener('mouseleave', function () { setActiveSport(''); });
    sportList.addEventListener('focusout', function (e) {
      if (!sportList.contains(e.relatedTarget)) {
        setActiveSport('');
      }
    });
  }

  // 4. Auto-submit formulir filter saat opsi berubah (radio olahraga, pilihan lapangan, tanggal, periode)
  document.addEventListener('change', function (e) {
    var target = e.target;
    if (target && target.hasAttribute && target.hasAttribute('data-autosubmit') && target.form) {
      target.form.submit();
    }
  });

  // 5. Pratinjau live estimasi total harga booking saat durasi diubah (nilai akhir tetap dihitung server)
  var durationSelect = document.querySelector('[data-booking-duration]');
  var totalDisplay = document.querySelector('[data-booking-total]');
  if (durationSelect && totalDisplay) {
    var rate = parseFloat(durationSelect.getAttribute('data-price-per-hour') || '0');
    var fmtIdr = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });
    var syncTotal = function () {
      var hours = parseInt(durationSelect.value, 10) || 1;
      totalDisplay.textContent = fmtIdr.format(rate * hours);
    };
    durationSelect.addEventListener('change', syncTotal);
  }

  // 6. Panel toggle inline untuk alasan tolak/batal, ubah nama olahraga, dan konfirmasi hapus
  document.addEventListener('click', function (e) {
    var trigger = e.target.closest ? e.target.closest('[data-toggle-target]') : null;
    if (!trigger) return;
    var selector = trigger.getAttribute('data-toggle-target');
    var panel = selector ? document.querySelector(selector) : null;
    if (!panel) return;
    e.preventDefault();
    var mode = trigger.getAttribute('data-toggle-mode') || 'toggle';
    if (mode === 'show') {
      panel.classList.remove('sc-hidden');
    } else if (mode === 'hide') {
      panel.classList.add('sc-hidden');
    } else {
      panel.classList.toggle('sc-hidden');
    }
    var firstInput = panel.querySelector('textarea, input:not([type="hidden"])');
    if (firstInput && !panel.classList.contains('sc-hidden')) {
      firstInput.focus();
    }
  });
})();
