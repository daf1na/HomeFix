<?php
declare(strict_types=1);

/**
 * HOMEFIX - Rreth nesh: misioni, statistikat, vlerat dhe angazhimet e platformës.
 */
require_once dirname(__DIR__) . '/config/bootstrap.php';

$pageTitle = t('Rreth nesh');
$stats = Craftsmen::platformStats();
$role = Auth::role();

// Vlerat: [ikona, titulli, përshkrimi]
$values = [
    ['bi-eye', 'Transparencë', 'Çmimet dhe shërbimet shfaqen qartë para rezervimit, pa kosto të fshehura dhe pa befasi.'],
    ['bi-shield-check', 'Besueshmëri', 'Çdo profil mjeshtri shqyrtohet nga ekipi ynë përpara se të bëhet i dukshëm për klientët.'],
    ['bi-award', 'Cilësi', 'Vlerësimet e klientëve realë na ndihmojnë të theksojmë mjeshtrat që punojnë me përkushtim.'],
    ['bi-chat-heart', 'Komunikim', 'Klienti dhe mjeshtri bisedojnë drejtpërdrejt në platformë, me njoftime për çdo ndryshim.'],
];

// Angazhimet ndaj klientëve dhe mjeshtrave
$commitments = [
    'Çdo mjeshtër i ri aprovohet nga administratori para se të shfaqet publikisht.',
    'Vlerësimet shkruhen vetëm nga klientët që kanë përfunduar një punë përmes platformës.',
    'Çdo rezervim merr një kod unik dhe një konfirmim të shkruar që mund ta shkarkoni.',
    'Statusi i punës ndiqet hap pas hapi: në pritje, pranuar, në proces dhe përfunduar.',
    'Të dhënat tuaja mbrohen me fjalëkalime të enkriptuara dhe sesione të sigurta.',
];

include ROOT_PATH . '/includes/header.php';
?>

<!-- ============ HERO ============ -->
<section class="hf-hero" style="padding-bottom:64px">
    <div class="container-xxl">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <span class="eyebrow reveal"><i class="bi bi-info-circle"></i> <?= e(t('Rreth nesh')) ?></span>
                <h1 class="reveal"><?= e(t('HOMEFIX lidh familjet me')) ?> <span><?= e(t('mjeshtrat më të besueshëm.')) ?></span></h1>
                <p class="lead reveal"><?= e(t('Misioni ynë është ta bëjmë riparimin e shtëpisë të thjeshtë, transparent dhe të sigurt për çdo familje, dhe t\'u japim mjeshtrave të ndershëm klientë të rinj çdo ditë.')) ?></p>
                <div class="d-flex flex-wrap gap-3 mt-4 reveal">
                    <a class="btn btn-hf-primary btn-lg" href="<?= e(url('kerko.php')) ?>"><?= e(t('Gjej mjeshtër')) ?></a>
                    <a class="btn btn-hf-outline btn-lg" href="<?= e(url('kontakti.php')) ?>"><?= e(t('Na kontaktoni')) ?></a>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="hf-hero-visual reveal">
                    <div class="hf-hero-photo">
                        <img src="<?= e(url('assets/images/hero-team.jpg')) ?>" alt="<?= e(t('Ekip renovimi duke punuar në një ambient shtëpie')) ?>" fetchpriority="high">
                    </div>
                    <div class="hf-float hf-float-stats">
                        <div class="hf-float-icon"><i class="bi bi-people"></i></div>
                        <div>
                            <strong><?= e(tn((int) $stats['Mjeshtra'], '{n} mjeshtër', '{n} mjeshtra')) ?></strong>
                            <small><?= e(t('të verifikuar në platformë')) ?></small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ============ MISIONI DHE VIZIONI ============ -->
<section class="section-pad pt-0">
    <div class="container-xxl">
        <div class="row g-5 align-items-center">
            <div class="col-lg-5 reveal">
                <div class="hf-why-photo" style="min-height:420px">
                    <img loading="lazy" src="<?= e(url('assets/images/hero-craftsman.jpg')) ?>" alt="<?= e(t('Mjeshtër profesionist duke matur me nivel një raft druri në mur')) ?>">
                </div>
            </div>
            <div class="col-lg-7">
                <span class="eyebrow reveal"><i class="bi bi-bullseye"></i> <?= e(t('Misioni dhe vizioni')) ?></span>
                <h2 class="mb-4 reveal"><?= e(t('Një vend ku riparimi gjen mjeshtrin e duhur')) ?></h2>
                <div class="row g-3">
                    <div class="col-md-6 reveal">
                        <div class="hf-card hf-card-pad h-100">
                            <div class="hf-step-icon mb-3"><i class="bi bi-flag"></i></div>
                            <h3 class="h5"><?= e(t('Misioni ynë')) ?></h3>
                            <p class="text-secondary mb-0"><?= e(t('T\'u mundësojmë klientëve të gjejnë, krahasojnë dhe rezervojnë mjeshtra të besueshëm për çdo nevojë të shtëpisë, brenda pak minutash.')) ?></p>
                        </div>
                    </div>
                    <div class="col-md-6 reveal">
                        <div class="hf-card hf-card-pad h-100">
                            <div class="hf-step-icon mb-3"><i class="bi bi-binoculars"></i></div>
                            <h3 class="h5"><?= e(t('Vizioni ynë')) ?></h3>
                            <p class="text-secondary mb-0"><?= e(t('Të jemi platforma e parë që mendon çdokush kur i duhet një elektricist, hidraulik, piktor apo cilido mjeshtër tjetër.')) ?></p>
                        </div>
                    </div>
                </div>
                <p class="text-secondary mt-4 mb-0 reveal"><?= e(t('Çdo mjeshtër në HOMEFIX kalon verifikimin tonë, ndërsa çdo klient ka në dispozicion profilin, portofolin, çmimet dhe vlerësimet reale para se të vendosë.')) ?></p>
            </div>
        </div>
    </div>
</section>

<!-- ============ STATISTIKAT ============ -->
<section class="pb-5">
    <div class="container-xxl">
        <div class="hf-stats reveal">
            <div class="row g-4 text-center">
                <div class="col-6 col-lg-3">
                    <div class="hf-stat-num"><?= (int) $stats['Mjeshtra'] ?></div>
                    <div class="hf-stat-label"><?= e(t('Mjeshtra të aprovuar')) ?></div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="hf-stat-num"><?= (int) $stats['Klienta'] ?></div>
                    <div class="hf-stat-label"><?= e(t('Klientë të regjistruar')) ?></div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="hf-stat-num"><?= (int) $stats['Perfunduara'] ?></div>
                    <div class="hf-stat-label"><?= e(t('Punë të përfunduara')) ?></div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="hf-stat-num"><?= e(decimal((float) $stats['Mesatarja'])) ?><small> / 5</small></div>
                    <div class="hf-stat-label"><?= e(t('Vlerësimi mesatar')) ?></div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ============ VLERAT ============ -->
<section class="section-pad pt-5">
    <div class="container-xxl">
        <div class="section-title reveal">
            <span class="eyebrow"><i class="bi bi-gem"></i> <?= e(t('Vlerat tona')) ?></span>
            <h2><?= e(t('Çfarë na udhëheq çdo ditë')) ?></h2>
            <p class="lead-sm mb-0"><?= e(t('Katër parime që kemi ndërtuar në çdo pjesë të platformës.')) ?></p>
        </div>
        <div class="row g-4">
            <?php foreach ($values as [$icon, $title, $text]): ?>
                <div class="col-md-6 col-xl-3 reveal">
                    <div class="hf-feature flex-column">
                        <div class="hf-feature-icon"><i class="bi <?= e($icon) ?>"></i></div>
                        <div><h3><?= e(t($title)) ?></h3><p><?= e(t($text)) ?></p></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ============ ANGAZHIMET ============ -->
<section class="section-pad pt-0">
    <div class="container-xxl">
        <div class="row g-5 align-items-center">
            <div class="col-lg-7">
                <span class="eyebrow reveal"><i class="bi bi-patch-check"></i> <?= e(t('Angazhimet tona')) ?></span>
                <h2 class="mb-4 reveal"><?= e(t('Si e mbajmë platformën të besueshme')) ?></h2>
                <ul class="list-unstyled d-grid gap-3 mb-0">
                    <?php foreach ($commitments as $item): ?>
                        <li class="d-flex gap-3 align-items-start reveal">
                            <span class="hf-stat-icon green flex-shrink-0" style="width:38px;height:38px;font-size:1.05rem"><i class="bi bi-check2"></i></span>
                            <span class="pt-1"><?= e(t($item)) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="col-lg-5 reveal">
                <div class="hf-why-photo" style="min-height:380px">
                    <img loading="lazy" src="<?= e(url('assets/images/renovime.jpg')) ?>" alt="<?= e(t('Dy kontraktorë duke inspektuar një shtëpi gjatë renovimit')) ?>">
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ============ CTA ============ -->
<section class="pb-5">
    <div class="container-xxl">
        <div class="hf-cta reveal d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-4">
            <div class="col-lg-7 p-0">
                <span class="eyebrow"><i class="bi bi-heart"></i> <?= e(t('Bashkohuni me ne')) ?></span>
                <h2 class="mb-2"><?= e(t('Gati të gjeni mjeshtrin e duhur, apo të gjeni klientë të rinj?')) ?></h2>
                <p class="text-secondary mb-0"><?= e(t('Klientët mund të rezervojnë në pak minuta, ndërsa mjeshtrat mund të krijojnë profilin e tyre falas.')) ?></p>
            </div>
            <div class="d-flex flex-wrap gap-2 p-0">
                <a class="btn btn-hf-primary btn-lg" href="<?= e(url('kerko.php')) ?>"><?= e(t('Gjej mjeshtër')) ?></a>
                <?php if ($role === null): ?>
                    <a class="btn btn-hf-outline btn-lg" href="<?= e(url('regjistrohu.php?lloji=mjeshter')) ?>"><?= e(t('Regjistrohu si mjeshtër')) ?></a>
                <?php else: ?>
                    <a class="btn btn-hf-outline btn-lg" href="<?= e(url('kontakti.php')) ?>"><?= e(t('Na kontaktoni')) ?></a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php include ROOT_PATH . '/includes/footer.php';
