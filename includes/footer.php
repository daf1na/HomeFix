<?php
declare(strict_types=1);

/**
 * HOMEFIX - Footer dhe skriptet e përbashkëta (include).
 * Variabla opsionale: $layout, $extraScripts (HTML me <script>).
 */
$layout = $layout ?? 'public';
$extraScripts = $extraScripts ?? '';
// Kategoritë e footer-it; gabimi i DB-së nuk duhet ta prishë faqen
$footerCategories = [];
try {
    if ($layout === 'public') {
        $footerCategories = array_slice(Craftsmen::categories(), 0, 6);
    }
} catch (Throwable) {
    $footerCategories = [];
}
?>
<?php if ($layout === 'public'): ?>
</main>
<!-- ============ FOOTER ============ -->
<footer class="hf-footer">
    <div class="container-xxl">
        <div class="row g-4 g-lg-5">
            <div class="col-lg-4">
                <?= logo(true) ?>
                <p class="mt-3 mb-3"><?= e(t('HOMEFIX lidh klientët me mjeshtra të verifikuar për riparime, instalime, mirëmbajtje dhe renovime.')) ?></p>
                <p class="fst-italic text-white mb-3">“<?= e(t((string) config('app.slogan'))) ?>”</p>
                <div class="hf-social">
                    <?php foreach (['facebook' => 'Facebook', 'instagram' => 'Instagram', 'linkedin' => 'LinkedIn', 'youtube' => 'YouTube'] as $net => $netLabel): ?>
                        <?php if (Settings::get($net) !== ''): ?>
                            <a href="<?= e(Settings::get($net)) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= e($netLabel) ?>"><i class="bi bi-<?= e($net) ?>"></i></a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="col-6 col-lg-2">
                <h4><?= e(t('Navigimi')) ?></h4>
                <ul>
                    <li><a href="<?= e(url('index.php')) ?>"><?= e(t('Ballina')) ?></a></li>
                    <li><a href="<?= e(url('sherbimet.php')) ?>"><?= e(t('Shërbimet')) ?></a></li>
                    <li><a href="<?= e(url('kerko.php')) ?>"><?= e(t('Gjej mjeshtër')) ?></a></li>
                    <li><a href="<?= e(url('smartmatch.php')) ?>">SmartMatch</a></li>
                    <li><a href="<?= e(url('rreth-nesh.php')) ?>"><?= e(t('Rreth nesh')) ?></a></li>
                    <li><a href="<?= e(url('kontakti.php')) ?>"><?= e(t('Kontakti')) ?></a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-3">
                <h4><?= e(t('Shërbimet')) ?></h4>
                <ul>
                    <?php foreach ($footerCategories as $cat): ?>
                        <li><a href="<?= e(url('kerko.php?kategoria=' . rawurlencode((string) $cat['Slug']))) ?>"><?= e(td($cat['Emri'])) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="col-lg-3">
                <h4><?= e(t('Kontakti')) ?></h4>
                <ul>
                    <li><i class="bi bi-geo-alt me-2"></i><?= e(td((string) Settings::get('adresa'))) ?></li>
                    <li><i class="bi bi-telephone me-2"></i><a href="<?= e(Settings::phoneHref()) ?>"><?= e(Settings::get('telefoni')) ?></a></li>
                    <li><i class="bi bi-envelope me-2"></i><a href="mailto:<?= e(Settings::get('email')) ?>"><?= e(Settings::get('email')) ?></a></li>
                    <li><i class="bi bi-clock me-2"></i><?= e(td(Settings::get('orari'))) ?></li>
                </ul>
                <a class="btn btn-hf-accent btn-sm mt-2 hf-footer-join" href="<?= e(url('regjistrohu.php?lloji=mjeshter')) ?>"><?= e(t('Bashkohu si mjeshtër')) ?></a>
            </div>
        </div>
        <div class="hf-footer-bottom d-flex flex-column flex-md-row justify-content-between gap-2">
            <span>&copy; <?= date('Y') ?> HOMEFIX. <?= e(t('Të gjitha të drejtat e rezervuara.')) ?></span>
            <span><?= e(t('Projekt universitar')) ?> · PHP 8 · MySQL · Bootstrap 5</span>
        </div>
    </div>
</footer>
<?php else: ?>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($layout === 'public' && !in_array($_COOKIE['hf_cookie_consent'] ?? '', ['all', 'necessary'], true)): ?>
<!-- Pëlqimi për cookies (derisa përdoruesi të zgjedhë) -->
<section class="hf-cookie-banner" id="hfCookieBanner" role="region" aria-label="<?= e(t('Njoftimi për cookies')) ?>">
    <div class="hf-cookie-copy">
        <h2><i class="bi bi-hammer me-2" aria-hidden="true"></i><?= e(t('Cookies dhe privatësia')) ?></h2>
        <p><?= e(t('HOMEFIX përdor cookies të domosdoshme për sesionin dhe sigurinë. Me pranimin e cookies opsionale, ruajmë në mënyrë të enkriptuar preferencat tuaja të kërkimit për t’i përdorur përsëri.')) ?></p>
    </div>
    <div class="hf-cookie-actions">
        <button type="button" class="btn btn-hf-outline" data-cookie-consent="necessary"><?= e(t('Vetëm të domosdoshmet')) ?></button>
        <button type="button" class="btn btn-hf-primary" data-cookie-consent="all"><?= e(t('Prano të gjitha')) ?></button>
    </div>
</section>
<?php endif; ?>

<!-- Konfigurimi për app.js, skriptet e përbashkëta dhe skriptet e faqes -->
<script>
    window.HF = {
        base: <?= json_encode(rtrim(url(''), '/'), JSON_UNESCAPED_SLASHES) ?>,
        csrf: <?= json_encode(Security::csrfToken()) ?>,
        lang: <?= json_encode(Language::current()) ?>,
        i18n: <?= json_encode((object) Language::scriptStrings(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>
    };
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(url('assets/js/app.js?v=' . filemtime(PUBLIC_PATH . '/assets/js/app.js'))) ?>"></script>
<?= $extraScripts ?>
<!-- Tema e çelët / e errët (ruhet në localStorage) -->
<script>
(() => {
  const applyTheme = (dark) => {
    if (dark) document.documentElement.dataset.theme = 'dark';
    else delete document.documentElement.dataset.theme;
    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
      const icon = button.querySelector('i');
      if (icon) icon.className = `bi ${dark ? 'bi-sun' : 'bi-moon-stars'}${button.classList.contains('w-100') ? ' me-2' : ''}`;
      button.setAttribute('aria-pressed', String(dark));
    });
  };
  document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-theme-toggle]');
    if (!button) return;
    const dark = document.documentElement.dataset.theme !== 'dark';
    applyTheme(dark);
    try { localStorage.setItem('hf-theme', dark ? 'dark' : 'light'); } catch { /* Tema vlen gjithsesi për këtë faqe. */ }
  });
  applyTheme(document.documentElement.dataset.theme === 'dark');
})();
</script>
</body>
</html>
