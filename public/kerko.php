<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/bootstrap.php';

$pageTitle = t('Gjej mjeshtër');
$categories = Craftsmen::categories();
$cities = array_values(array_unique(array_merge(allCities(), Craftsmen::cities())));

if (!empty($_GET['clear'])) {
    Security::clearPreferences();
    redirect('kerko.php');
}

$filters = searchFiltersFromRequest();

// Preferencat e ruajtura me cookie të enkriptuar (vetëm kur nuk ka filtra në URL)
$hasQuery = !empty($_GET);
$savedPrefs = Security::preferences();
$usedSavedPrefs = false;
if (!$hasQuery && $savedPrefs !== []) {
    if (!empty($savedPrefs['qyteti']) && in_array($savedPrefs['qyteti'], $cities, true)) {
        $filters['qyteti'] = $savedPrefs['qyteti'];
        $usedSavedPrefs = true;
    }
    if (!empty($savedPrefs['renditja']) && in_array($savedPrefs['renditja'], ['vleresim', 'cmim_asc', 'cmim_desc', 'pervoja'], true)) {
        $filters['renditja'] = $savedPrefs['renditja'];
        $usedSavedPrefs = true;
    }
}
if ($hasQuery) {
    $cookieSlug = '';
    foreach ($categories as $cat) {
        if ((int) $cat['ID_Kategoria'] === (int) $filters['kategoria']) {
            $cookieSlug = (string) $cat['Slug'];
        }
    }
    Security::savePreferences(['kategoria' => $cookieSlug, 'qyteti' => $filters['qyteti'], 'renditja' => $filters['renditja']]);
}

$result = Craftsmen::search($filters, (int) $filters['page']);
$favIds = Auth::can('favorite.manage') ? Social::favoriteIds((int) Auth::id()) : [];
$role = Auth::role();
$sortOptions = [
    ''           => 'Më të rekomanduarit',
    'vleresim'   => 'Vlerësimi më i lartë',
    'cmim_asc'   => 'Çmimi: më i ulët',
    'cmim_desc'  => 'Çmimi: më i lartë',
    'pervoja'    => 'Përvoja më e madhe',
];
$queryNoPage = array_filter($filters, static fn($v, $k): bool => $k !== 'page' && $v !== '' && $v !== null && $v !== false && $v !== 0, ARRAY_FILTER_USE_BOTH);

include ROOT_PATH . '/includes/header.php';
?>

<section class="hf-hero py-4" style="background:#fff;padding-bottom:20px!important">
    <div class="container-xxl">
        <span class="eyebrow"><i class="bi bi-search"></i> <?= e(t('Kërkimi i avancuar')) ?></span>
        <h1 class="h2 mb-1"><?= e(t('Gjej mjeshtrin e duhur')) ?></h1>
        <p class="text-secondary mb-0"><?= e(t('Filtroni sipas kategorisë, qytetit, çmimit, vlerësimit, përvojës dhe disponueshmërisë.')) ?></p>
    </div>
</section>

<div class="container-xxl pt-4 pb-5">
    <?php if ($usedSavedPrefs): ?>
        <div id="prefBanner" class="alert hf-alert hf-alert-info d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span><i class="bi bi-cookie me-1"></i> <?= e(t('Po përdorim preferencat tuaja të ruajtura të kërkimit (cookie e enkriptuar).')) ?></span>
            <a class="btn btn-sm btn-hf-outline" href="<?= e(url('kerko.php?clear=1')) ?>"><?= e(t('Pastro preferencat')) ?></a>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <aside class="col-lg-3">
            <form id="searchForm" class="hf-card hf-card-pad hf-filter-card" action="<?= e(url('kerko.php')) ?>" method="get" novalidate>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h5 mb-0"><?= e(t('Filtrat')) ?></h2>
                    <button type="button" class="btn btn-sm btn-hf-ghost" id="clearFilters"><i class="bi bi-x-circle"></i> <?= e(t('Pastro')) ?></button>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="fQ"><?= e(t('Shërbimi ose emri')) ?></label>
                    <input class="form-control" id="fQ" name="q" maxlength="100" value="<?= e($filters['q']) ?>" placeholder="<?= e(t('P.sh. rrjedhje uji')) ?>" data-live>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="fKat"><?= e(t('Kategoria')) ?></label>
                    <div class="hf-category-dropdown dropdown">
                    <select class="hf-category-select-source" id="fKat" name="kategoria" tabindex="-1" aria-hidden="true">
                        <option value="0"><?= e(t('Të gjitha kategoritë')) ?></option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int) $cat['ID_Kategoria'] ?>" <?= (int) $filters['kategoria'] === (int) $cat['ID_Kategoria'] ? 'selected' : '' ?>><?= e(td($cat['Emri'])) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button class="hf-category-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-haspopup="listbox" aria-controls="fKatMenu">
                        <span class="hf-category-current"><?= (int) $filters['kategoria'] === 0 ? e(t('Të gjitha shërbimet')) : '' ?></span>
                        <i class="bi bi-chevron-down" aria-hidden="true"></i>
                    </button>
                    <div class="dropdown-menu hf-category-menu" id="fKatMenu" role="listbox" aria-label="<?= e(t('Kategoritë e shërbimeve')) ?>">
                        <button class="hf-category-option <?= (int) $filters['kategoria'] === 0 ? 'is-selected' : '' ?>" type="button" role="option" data-category-value="0" aria-selected="<?= (int) $filters['kategoria'] === 0 ? 'true' : 'false' ?>"><?= e(t('Të gjitha shërbimet')) ?></button>
                        <div class="hf-category-divider"></div>
                        <?php foreach ($categories as $cat): ?>
                            <button class="hf-category-option <?= (int) $filters['kategoria'] === (int) $cat['ID_Kategoria'] ? 'is-selected' : '' ?>" type="button" role="option" data-category-value="<?= (int) $cat['ID_Kategoria'] ?>" aria-selected="<?= (int) $filters['kategoria'] === (int) $cat['ID_Kategoria'] ? 'true' : 'false' ?>"><i class="bi <?= e($cat['Ikona'] ?? 'bi-grid') ?>" aria-hidden="true"></i><span><?= e(td($cat['Emri'])) ?></span></button>
                        <?php endforeach; ?>
                    </div>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="fQyteti"><?= e(t('Qyteti')) ?></label>
                    <select class="form-select" id="fQyteti" name="qyteti">
                        <option value=""><?= e(t('Të gjitha qytetet')) ?></option>
                        <?php foreach ($cities as $city): ?>
                            <option value="<?= e($city) ?>" <?= $filters['qyteti'] === $city ? 'selected' : '' ?>><?= e($city) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label" for="fMin"><?= e(t('Çmimi min (€)')) ?></label>
                        <input class="form-control" id="fMin" type="number" min="0" step="5" name="cmim_min" value="<?= e((string) $filters['cmim_min']) ?>" placeholder="0" data-live>
                    </div>
                    <div class="col-6">
                        <label class="form-label" for="fMax"><?= e(t('Çmimi max (€)')) ?></label>
                        <input class="form-control" id="fMax" type="number" min="0" step="5" name="cmim_max" value="<?= e((string) $filters['cmim_max']) ?>" placeholder="500" data-live>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="fPerv"><?= e(t('Përvoja minimale')) ?></label>
                    <select class="form-select" id="fPerv" name="pervoja_min">
                        <?php foreach ([0 => t('Çdo përvojë'), 3 => t('{n}+ vite', ['n' => 3]), 5 => t('{n}+ vite', ['n' => 5]), 10 => t('{n}+ vite', ['n' => 10])] as $v => $label): ?>
                            <option value="<?= $v ?>" <?= (int) $filters['pervoja_min'] === $v ? 'selected' : '' ?>><?= e(t($label)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="hf-switch mb-2">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="fDisp" name="disponueshem" value="1" <?= $filters['disponueshem'] ? 'checked' : '' ?>>
                        <label class="form-check-label fw-semibold" for="fDisp"><?= e(t('Vetëm të disponueshëm')) ?></label>
                    </div>
                </div>
                <div class="hf-switch mb-3">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="fVer" name="verifikuar" value="1" <?= $filters['verifikuar'] ? 'checked' : '' ?>>
                        <label class="form-check-label fw-semibold" for="fVer"><?= e(t('Vetëm të verifikuar')) ?></label>
                    </div>
                </div>
                <button class="btn btn-hf-primary w-100" type="submit"><i class="bi bi-funnel"></i> <?= e(t('Zbato filtrat')) ?></button>
            </form>
        </aside>

        <section class="col-lg-9">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
                <div>
                    <span class="hf-result-count" id="resultCount"><?= (int) $result['total'] ?></span>
                    <span class="text-secondary" id="resultLabel"><?= e($result['total'] === 1 ? t('mjeshtër u gjet') : t('mjeshtra u gjetën')) ?></span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <label class="small fw-bold text-secondary text-nowrap" for="fSort"><?= e(t('Rendit sipas:')) ?></label>
                    <select class="form-select" id="fSort" name="renditja" form="searchForm" style="min-width:220px">
                        <?php foreach ($sortOptions as $v => $label): ?>
                            <option value="<?= e($v) ?>" <?= $filters['renditja'] === $v ? 'selected' : '' ?>><?= e(t($label)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div id="results" class="transition-results">
                <?= searchResultsHtml($result, $queryNoPage, $favIds, $role) ?>
            </div>
        </section>
    </div>
</div>
<?php include ROOT_PATH . '/includes/footer.php';
<script>
document.addEventListener('DOMContentLoaded', function () {
    const sortSelect = document.getElementById('fSort');
    const searchForm = document.getElementById('searchForm');

    if (!sortSelect || !searchForm) {
        return;
    }

    sortSelect.addEventListener('change', function () {
        // Rikthehu në faqen e parë
        const pageInput = searchForm.querySelector('input[name="page"]');

        if (pageInput) {
            pageInput.value = '1';
        }

        // Apliko renditjen automatikisht
        searchForm.requestSubmit();
    });
});
</script>