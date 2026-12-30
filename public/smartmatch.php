<?php
declare(strict_types=1);

/**
 * HOMEFIX - SmartMatch: klienti përshkruan problemin me fjalët e veta dhe
 * merr mjeshtrat më të përshtatshëm, të renditur me pikë (shih models/SmartMatch.php).
 */
require_once dirname(__DIR__) . '/config/bootstrap.php';

$pageTitle = t('SmartMatch');
$cities = array_values(array_unique(array_merge(allCities(), Craftsmen::cities())));
// Shembuj që plotësojnë fushën e tekstit me një klikim
$examples = array_map('t', [
    'Më duhet një hidraulik në Prishtinë për rrjedhjen e ujit në banjë.',
    'Kam nevojë për një elektricist në Prizren për të instaluar prizat e reja.',
    'Dua të lyej dhomën e ndenjes në Gjakovë, rreth 20 metra katrorë.',
    'Kondicioneri nuk ftoh mirë, më duhet servis në Tiranë.',
]);
$text = '';
$city = '';
$errors = [];
$run = null;

// Validimi i tekstit dhe ekzekutimi i analizës
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $text = trim((string) ($_POST['pershkrimi'] ?? ''));
    $city = (string) ($_POST['qyteti'] ?? '');
    $v = (new Validator())
        ->required('pershkrimi', $text, 'Përshkrimi i problemit')
        ->length('pershkrimi', $text, 'Përshkrimi i problemit', 10, 500);
    if ($city !== '' && !in_array($city, $cities, true)) {
        $v->custom('qyteti', false, 'Qyteti i zgjedhur nuk është i vlefshëm.');
    }
    if (!$v->passes()) {
        $errors[] = $v->first();
    } else {
        try {
            $run = SmartMatch::run($text, $city !== '' ? $city : null);
            Logger::info('SmartMatch u ekzekutua', ['kategoria' => $run['analysis']['kategoria']['Slug'] ?? null, 'rezultate' => count($run['results'])]);
        } catch (AppException $e) {
            $errors[] = $e->getMessage();
        }
    }
}

$favIds = Auth::can('favorite.manage') ? Social::favoriteIds((int) Auth::id()) : [];
$role = Auth::role();

include ROOT_PATH . '/includes/header.php';
?>

<!-- ============ HEADER ============ -->
<section class="hf-hero py-5" style="padding-bottom:30px!important">
    <div class="container-xxl">
        <div class="row g-4 align-items-center">
            <div class="col-lg-7">
                <span class="eyebrow"><i class="bi bi-stars"></i> SmartMatch</span>
                <h1 class="h2"><?= e(t('Përshkruani problemin, ne gjejmë mjeshtrin')) ?></h1>
                <p class="lead-sm"><?= e(t('SmartMatch identifikon kategorinë dhe qytetin nga teksti juaj, pastaj i rendit mjeshtrat sipas vlerësimit, çmimit, përvojës, disponueshmërisë dhe verifikimit.')) ?></p>
            </div>
            <div class="col-lg-5">
                <div class="hf-card hf-card-pad">
                    <div class="fw-bold text-navy mb-2"><i class="bi bi-lightbulb text-warning"></i> <?= e(t('Shembuj të shpejtë')) ?></div>
                    <div class="d-flex flex-wrap gap-2">
                        <?php foreach ($examples as $ex): ?>
                            <button type="button" class="btn btn-sm btn-hf-outline text-start" data-example="<?= e($ex) ?>"><?= e(mb_substr($ex, 0, 42)) ?>…</button>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ============ FORMULARI DHE REZULTATET ============ -->
<div class="container-xxl pt-4 pb-5">
    <div class="row g-4">
        <!-- Përshkrimi i problemit -->
        <div class="col-lg-5">
            <form method="post" action="<?= e(url('smartmatch.php')) ?>" class="hf-card hf-card-pad hf-side-box" novalidate>
                <?= Security::csrfField() ?>
                <?php foreach ($errors as $err): ?>
                    <div class="alert hf-alert hf-alert-danger"><?= e(td($err)) ?></div>
                <?php endforeach; ?>
                <label class="form-label" for="smPershkrimi"><?= e(t('Çfarë problemi keni?')) ?></label>
                <textarea class="form-control mb-3" id="smPershkrimi" name="pershkrimi" rows="5" maxlength="500" minlength="10" required placeholder="<?= e(t('Më duhet një hidraulik në Prishtinë për rrjedhjen e ujit në banjë.')) ?>"><?= e($text) ?></textarea>
                <label class="form-label" for="smQyteti"><?= e(t('Qyteti (opsionale)')) ?></label>
                <select class="form-select mb-3" id="smQyteti" name="qyteti">
                    <option value=""><?= e(t('Zbulo automatikisht nga teksti')) ?></option>
                    <?php foreach ($cities as $c): ?>
                        <option value="<?= e($c) ?>" <?= $city === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-hf-primary btn-lg w-100" type="submit"><i class="bi bi-magic"></i> <?= e(t('Gjej mjeshtrin më të mirë')) ?></button>
                <p class="small text-secondary mt-3 mb-0"><?= e(t('Algoritmi bazohet në rregulla (rule-based) dhe është i përgatitur për integrim të ardhshëm me AI.')) ?></p>
            </form>
        </div>

        <!-- Analiza dhe mjeshtrat e propozuar -->
        <div class="col-lg-7">
            <?php if ($run === null): ?>
                <?= emptyState('bi-cpu', 'Gati për analizë', 'Shkruani problemin tuaj dhe klikoni “Gjej mjeshtrin më të mirë”.') ?>
            <?php else: ?>
                <?php $a = $run['analysis']; ?>
                <div class="hf-card hf-card-pad mb-4">
                    <h2 class="h5 mb-3"><i class="bi bi-diagram-2 text-teal"></i> <?= e(t('Analiza e kërkesës')) ?></h2>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="small text-secondary"><?= e(t('Kategoria e zbuluar')) ?></div>
                            <div class="fw-bold text-navy fs-5"><?= $a['kategoria'] ? e(td($a['kategoria']['Emri'])) : e(t('Nuk u identifikua')) ?></div>
                        </div>
                        <div class="col-md-6">
                            <div class="small text-secondary"><?= e(t('Qyteti')) ?></div>
                            <div class="fw-bold text-navy fs-5"><?= $run['qyteti'] ? e($run['qyteti']) : e(t('Çdo qytet')) ?></div>
                        </div>
                        <div class="col-12">
                            <div class="small text-secondary mb-1"><?= e(t('Fjalët kyçe të gjetura')) ?></div>
                            <?php if (!empty($a['fjalët'])): ?>
                                <?php foreach ($a['fjalët'] as $w): ?><span class="hf-tag me-1 mb-1"><?= e($w) ?></span><?php endforeach; ?>
                            <?php else: ?>
                                <span class="text-secondary small"><?= e(t('Asnjë fjalë kyçe nuk u gjet.')) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="col-12 small text-secondary"><?= e(t('Burimi i analizës:')) ?> <?= e(t($a['burimi'])) ?></div>
                    </div>
                </div>

                <?php if ($run['fallback']): ?>
                    <div class="alert hf-alert hf-alert-warning"><i class="bi bi-info-circle me-1"></i><?= e(t('Nuk u gjet mjeshtër në qytetin e kërkuar, prandaj po shfaqim mjeshtrat e kategorisë në qytete të tjera.')) ?></div>
                <?php endif; ?>

                <?php if ($run['results'] === []): ?>
                    <?= emptyState('bi-search', 'Nuk u gjet asnjë përputhje', 'Provoni një përshkrim më të detajuar ose zgjidhni një qytet tjetër.', 'kerko.php', 'Shiko të gjithë mjeshtrat') ?>
                <?php else: ?>
                    <h2 class="h5 mb-3"><?= e(t('Rezultatet e renditura ({n})', ['n' => count($run['results'])])) ?></h2>
                    <div class="row g-3">
                        <?php foreach ($run['results'] as $i => $m): ?>
                            <div class="col-md-6 d-flex flex-column">
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <span class="badge rounded-pill px-3 py-2" style="background:<?= $i === 0 ? 'var(--hf-orange)' : 'var(--hf-navy)' ?>;color:<?= $i === 0 ? 'var(--hf-navy)' : '#fff' ?>">
                                        <?= $i === 0 ? '<i class="bi bi-trophy-fill"></i> ' . e(t('Rekomandimi kryesor')) : '#' . ($i + 1) ?> · <?= e(t('{score}/100 pikë', ['score' => decimal((float) $m['Pikët'])])) ?>
                                    </span>
                                </div>
                                <div class="d-flex flex-grow-1"><?= craftsmanCard($m, $favIds, $role, implode(' · ', $m['Arsyet']) ?: null) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
$extraScripts = '<script>
document.querySelectorAll("[data-example]").forEach(function (btn) {
  btn.addEventListener("click", function () {
    var ta = document.getElementById("smPershkrimi");
    ta.value = btn.dataset.example; ta.focus();
  });
});
</script>';
include ROOT_PATH . '/includes/footer.php';
