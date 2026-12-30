<?php
declare(strict_types=1);

/**
 * HOMEFIX - Katalogu publik i kategorive dhe shërbimeve, me filtër ?kategoria=slug.
 */
require_once dirname(__DIR__) . '/config/bootstrap.php';

$pageTitle = t('Shërbimet');
$categories = Craftsmen::categories();
// Kategoria e zgjedhur (slug i panjohur = të gjitha shërbimet)
$selectedSlug = trim((string) (filter_input(INPUT_GET, 'kategoria', FILTER_UNSAFE_RAW) ?? ''));
$selectedCat = $selectedSlug !== '' ? Craftsmen::categoryBySlug($selectedSlug) : null;
$services = Craftsmen::publicServices($selectedCat ? (int) $selectedCat['ID_Kategoria'] : null);
$role = Auth::role();

include ROOT_PATH . '/includes/header.php';
?>

<!-- ============ HEADER ============ -->
<section class="hf-hero py-5" style="padding-bottom:36px!important">
    <div class="container-xxl">
        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <span class="eyebrow"><i class="bi bi-grid"></i> <?= e(t('Katalogu i shërbimeve')) ?></span>
                <h1 class="h2 mb-2"><?= e(t('Të gjitha shërbimet për shtëpinë tuaj')) ?></h1>
                <p class="lead-sm mb-0"><?= e(t('Shfletoni kategoritë tona, krahasoni çmimet transparente dhe rezervoni drejtpërdrejt me mjeshtra të verifikuar.')) ?></p>
            </div>
            <div class="col-lg-4 text-lg-end">
                <a class="btn btn-hf-primary" href="<?= e(url('smartmatch.php')) ?>"><i class="bi bi-stars me-1"></i> <?= e(t('Provo SmartMatch')) ?></a>
                <a class="btn btn-hf-outline ms-1" href="<?= e(url('kerko.php')) ?>"><?= e(t('Gjej mjeshtër')) ?></a>
            </div>
        </div>
    </div>
</section>

<!-- ============ KATEGORITË ============ -->
<div class="container-xxl py-5">
    <h2 class="h4 mb-3"><?= e(t('Kategoritë kryesore')) ?></h2>
    <div class="row g-4 mb-5">
        <?php foreach ($categories as $cat): ?>
            <div class="col-6 col-md-4">
                <div style="height:230px"><?= categoryCard($cat) ?></div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- ============ SHËRBIMET DHE ÇMIMET ============ -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3" id="lista">
        <div>
            <h2 class="h4 mb-0"><?= e(t('Shërbimet dhe çmimet orientuese')) ?></h2>
            <p class="text-secondary small mb-0"><?= e(tn(count($services), '{n} shërbim aktiv nga mjeshtra të aprovuar', '{n} shërbime aktive nga mjeshtra të aprovuar')) ?></p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-sm <?= $selectedCat === null ? 'btn-hf-navy' : 'btn-hf-outline' ?>" href="<?= e(url('sherbimet.php#lista')) ?>"><?= e(t('Të gjitha')) ?></a>
            <?php foreach ($categories as $cat): ?>
                <a class="btn btn-sm <?= $selectedCat && (int) $selectedCat['ID_Kategoria'] === (int) $cat['ID_Kategoria'] ? 'btn-hf-navy' : 'btn-hf-outline' ?>"
                   href="<?= e(url('sherbimet.php?kategoria=' . rawurlencode((string) $cat['Slug']) . '#lista')) ?>">
                    <?= e(td($cat['Emri'])) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if ($services === []): ?>
        <?= emptyState('bi-tools', 'Nuk ka shërbime në këtë kategori', 'Zgjidhni një kategori tjetër ose shikoni të gjithë mjeshtrat.', 'sherbimet.php', 'Shiko të gjitha') ?>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($services as $s): ?>
                <div class="col-md-6 col-xl-4 d-flex">
                    <div class="hf-card hf-card-pad hf-service-card w-100 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <span class="hf-tag"><i class="bi <?= e((string) $s['Ikona']) ?> me-1"></i><?= e(td((string) $s['Kategoria'])) ?></span>
                            <span class="hf-price fs-5"><?= e(money($s['Cmimi'])) ?></span>
                        </div>
                        <h3 class="h5 mb-1"><?= e(td((string) $s['Titulli'])) ?></h3>
                        <p class="text-secondary small mb-3"><?= e(td((string) ($s['Pershkrimi'] ?? ''))) ?></p>
                        <div class="mt-auto pt-3 border-top d-flex align-items-center justify-content-between gap-2">
                            <div class="small min-w-0">
                                <a class="fw-bold text-navy text-decoration-none d-block text-truncate" href="<?= e(url('mjeshtri.php?id=' . (int) $s['ID_Mjeshtri'])) ?>">
                                    <?= e((string) $s['Mjeshtri']) ?>
                                    <?php if (!empty($s['Verifikuar'])): ?><i class="bi bi-patch-check-fill text-success"></i><?php endif; ?>
                                </a>
                                <span class="text-secondary"><i class="bi bi-geo-alt"></i> <?= e((string) $s['Qyteti']) ?> · ~<?= e(decimal((float) $s['KohezgjatjaOre'])) ?> <?= e(t('orë')) ?></span>
                            </div>
                            <?php if ($role === Auth::ROLE_CLIENT): ?>
                                <a class="btn btn-sm btn-hf-primary text-nowrap" href="<?= e(url('rezervo.php?mjeshtri=' . (int) $s['ID_Mjeshtri'] . '&sherbimi=' . (int) $s['ID_Sherbimi'])) ?>"><?= e(t('Rezervo')) ?></a>
                            <?php else: ?>
                                <a class="btn btn-sm btn-hf-outline text-nowrap" href="<?= e(url('mjeshtri.php?id=' . (int) $s['ID_Mjeshtri'])) ?>"><?= e(t('Profili')) ?></a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include ROOT_PATH . '/includes/footer.php';
