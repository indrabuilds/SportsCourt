<?php
declare(strict_types=1);

// Cegah akses langsung via HTTP ke partial footer
if (PHP_SAPI !== 'cli' && realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) {
    http_response_code(403);
    exit;
}

/**
 * SportsCourt — Reusable Footer & JavaScript Loader (footer.php)
 */
?>
      </main>
      <!-- Footer situs global dan pemuatan skrip interaksi Vanilla JS -->
      <footer class="site-footer">
        <div class="site-footer-inner page-gutter">
          <div class="site-footer-signature">
            <strong>SportsCourt</strong>
            <span>Bahasa Indonesia · IDR</span>
          </div>
          <nav aria-label="Tautan footer" class="site-footer-links">
            <a href="<?= e(base_url('index.php')) ?>">Beranda</a>
            <a href="<?= e(base_url('explore.php')) ?>">Jelajah</a>
            <a href="<?= e(base_url('index.php#cara-kerja')) ?>">Cara booking</a>
          </nav>
        </div>
      </footer>
    </div>
  </div>
  <script src="<?= e(base_url('assets/js/app.js')) ?>" defer></script>
</body>
</html>
