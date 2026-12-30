<?php
declare(strict_types=1);

/**
 * HOMEFIX - Profili publik i mjeshtrit: biografia, shërbimet, portofoli, vlerësimet dhe orari.
 */
require_once dirname(__DIR__) . '/config/bootstrap.php';

$id = (int) (filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
$m = $id ? Craftsmen::profile($id, false) : null;
// Profili i paaprovuar shihet vetëm nga administratori dhe nga vetë mjeshtri
$canPreview = $m !== null && (
    $m['StatusiAprovimit'] === 'aprovuar'
    || Auth::isRole(Auth::ROLE_ADMIN)
    || (Auth::check() && (int) $m['UserId'] === (int) Auth::id())
);
if (!$canPreview) {
    abortWith(404, t('Profili i mjeshtrit nuk u gjet ose nuk është aprovuar ende.'));
}

// Të dhënat e profilit
$services = Craftsmen::services($id);
$availability = Craftsmen::availability($id);
$gallery = Craftsmen::gallery($id);
$reviews = Craftsmen::reviews($id, 12);
$role = Auth::role();
$isFav = Auth::can('favorite.manage') && in_array($id, Social::favoriteIds((int) Auth::id()), true);
$days = weekdays();
// Orari sipas ditës (1 = e hënë), vetëm ditët aktive
$availableByDay = [];
foreach ($availability as $slot) {
    if (!empty($slot['Aktive'])) {
        $availableByDay[(int) $slot['DitaJaves']] = $slot;
    }
}
// Kopertina: nëse mungon, përdoret fotoja e parë e portofolit
$cover = $m['Cover'] ?: ($gallery[0]['Skedari'] ?? null);
$rating = (float) $m['VleresimiMesatar'];
$name = (string) $m['EmriPlote'];

// Titulli i faqes dhe etiketa Open Graph
$pageTitle = $name . ' · ' . td($m['Profesioni']);
$extraHead = '<meta property="og:title" content="' . e($name . ' – ' . $m['Profesioni']) . '">';

include ROOT_PATH . '/includes/header.php';
?>

<!-- Kopertina e profilit -->
<section>
    <div class="hf-profile-cover">
        <img src="<?= e(imageSrc($cover, HF_FALLBACK_SERVICE)) ?>" alt="<?= e(t('Kopertina e punës së {name}', ['name' => $name])) ?>">
    </div>
</section>

<div class="container-xxl pb-5">
    <!-- Kartela e profilit -->
    <div class="hf-profile-head mb-4">
        <div class="hf-card hf-card-pad">
            <div class="row align-items-center g-4">
                <div class="col-md-auto text-center">
                    <img class="hf-profile-avatar" src="<?= e(craftsmanImageSrc($m)) ?>" alt="<?= e(t('Foto e profilit të {name}', ['name' => $name])) ?>">
                </div>
                <div class="col-md">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <h1 class="h2 mb-0"><?= e($name) ?></h1>
                        <?php if (!empty($m['Verifikuar'])): ?>
                            <span class="hf-verified position-static"><i class="bi bi-patch-check-fill"></i> <?= e(t('I verifikuar')) ?></span>
                        <?php endif; ?>
                    </div>
                    <p class="hf-profession fs-5 mb-2"><?= e(td((string) $m['Profesioni'])) ?> · <?= e(td((string) $m['Kategoria'])) ?></p>
                    <ul class="hf-meta mb-3">
                        <li><i class="bi bi-geo-alt-fill"></i> <?= e((string) $m['Qyteti']) ?></li>
                        <li><i class="bi bi-award-fill"></i> <?= e(tn((int) $m['PervojaVite'], '{n} vit përvojë', '{n} vite përvojë')) ?></li>
                        <li><i class="bi bi-check2-circle"></i> <?= e(tn((int) $m['PunePerfunduara'], '{n} punë e përfunduar', '{n} punë të përfunduara')) ?></li>
                        <li><i class="bi bi-heart-fill"></i> <?= e(t('{n} të preferuar', ['n' => (int) $m['Preferime']])) ?></li>
                    </ul>
                    <div class="d-flex align-items-center gap-3 flex-wrap">
                        <?= renderStars($rating) ?>
                        <span class="fw-bold text-navy fs-5"><?= e(decimal($rating)) ?></span>
                        <span class="text-secondary">(<?= e(tn((int) $m['NumriVleresimeve'], '{n} vlerësim', '{n} vlerësime')) ?>)</span>
                    </div>
                </div>
                <div class="col-md-auto">
                    <?php if (!$role): ?>
                        <a class="btn btn-hf-primary btn-lg w-100" href="<?= e(url('kycu.php?redirect=' . rawurlencode((string) ($_SERVER['REQUEST_URI'] ?? '')))) ?>"><i class="bi bi-calendar-plus"></i> <?= e(t('Kyçu për të rezervuar')) ?></a>
                    <?php elseif ($role === Auth::ROLE_CLIENT): ?>
                        <a class="btn btn-hf-primary btn-lg w-100 mb-2" href="<?= e(url('rezervo.php?mjeshtri=' . $id)) ?>"><i class="bi bi-calendar-plus"></i> <?= e(t('Rezervo tani')) ?></a>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-hf-outline flex-fill <?= $isFav ? 'text-danger is-active' : '' ?>" data-fav-id="<?= $id ?>" aria-pressed="<?= $isFav ? 'true' : 'false' ?>">
                                <i class="bi <?= $isFav ? 'bi-heart-fill' : 'bi-heart' ?>"></i> <span data-fav-label><?= e($isFav ? t('I preferuar') : t('Preferoj')) ?></span>
                            </button>
                            <a class="btn btn-hf-outline flex-fill" href="<?= e(url('mesazhet.php?with=' . (int) $m['UserId'])) ?>"><i class="bi bi-chat-dots"></i> <?= e(t('Mesazh')) ?></a>
                        </div>
                    <?php else: ?>
                        <span class="badge text-bg-light p-2"><?= e(t('Jeni kyçur si')) ?> <?= e($role === Auth::ROLE_ADMIN ? t('administrator') : t('mjeshtër')) ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <!-- Biografia -->
            <div class="hf-card hf-card-pad mb-4" id="biografia">
                <h2 class="h4 mb-3"><?= e(t('Rreth mjeshtrit')) ?></h2>
                <p class="mb-0" style="white-space:pre-line"><?= e(td((string) $m['Biografia'])) ?></p>
            </div>

            <!-- Shërbimet dhe çmimet -->
            <div class="hf-card hf-card-pad mb-4" id="sherbimet">
                <h2 class="h4 mb-3"><?= e(t('Shërbimet dhe çmimet')) ?></h2>
                <?php if ($services === []): ?>
                    <p class="text-secondary mb-0"><?= e(t('Ky mjeshtër nuk ka shërbime aktive ende.')) ?></p>
                <?php endif; ?>
                <?php foreach ($services as $s): ?>
                    <div class="hf-service-row">
                        <div>
                            <h4><?= e(td((string) $s['Titulli'])) ?></h4>
                            <p class="text-secondary small mb-0"><?= e(td((string) $s['Pershkrimi'])) ?></p>
                            <span class="small text-secondary"><i class="bi bi-clock"></i> ~<?= e(decimal((float) $s['KohezgjatjaOre'])) ?> <?= e(t('orë')) ?> · <?= e(td((string) $s['Kategoria'])) ?></span>
                        </div>
                        <div class="text-end text-nowrap">
                            <div class="hf-price-big fs-4"><?= e(money($s['Cmimi'])) ?></div>
                            <?php if ($role === Auth::ROLE_CLIENT): ?>
                                <a class="btn btn-hf-outline btn-sm mt-1" href="<?= e(url('rezervo.php?mjeshtri=' . $id . '&sherbimi=' . (int) $s['ID_Sherbimi'])) ?>"><?= e(t('Rezervo')) ?></a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Galeria -->
            <div class="hf-card hf-card-pad mb-4" id="galeria">
                <h2 class="h4 mb-3"><?= e(t('Portofoli')) ?></h2>
                <?php if ($gallery === []): ?>
                    <p class="text-secondary mb-0"><?= e(t('Ende nuk ka foto në portofol.')) ?></p>
                <?php else: ?>
                    <div class="hf-gallery">
                        <?php foreach ($gallery as $g): $gSrc = portfolioImageSrc($g['Skedari'], $m); ?>
                            <figure data-lightbox-src="<?= e($gSrc) ?>" data-lightbox-title="<?= e(td((string) $g['Titulli'])) ?>" data-lightbox-desc="<?= e(td((string) ($g['Pershkrimi'] ?? ''))) ?>">
                                <img loading="lazy" src="<?= e($gSrc) ?>" alt="<?= e(t('{title} – punë e {profession}', ['title' => td((string) $g['Titulli']), 'profession' => td((string) $m['Profesioni'])])) ?>" onerror="this.onerror=null;this.src='<?= e(portfolioImageSrc(null, $m)) ?>'">
                                <figcaption><?= e(td((string) $g['Titulli'])) ?></figcaption>
                            </figure>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Vlerësimet -->
            <div class="hf-card hf-card-pad" id="vleresimet">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h2 class="h4 mb-0"><?= e(t('Vlerësimet e klientëve')) ?></h2>
                    <span class="fw-bold text-navy"><?= e(decimal($rating)) ?> / 5</span>
                </div>
                <?php if ($reviews === []): ?>
                    <p class="text-secondary mb-0"><?= e(t('Ende nuk ka vlerësime.')) ?></p>
                <?php endif; ?>
                <?php foreach ($reviews as $rv): ?>
                    <div class="hf-list-item align-items-start">
                        <?= avatar((string) $rv['Klienti']) ?>
                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between flex-wrap gap-2">
                                <strong class="text-navy"><?= e((string) $rv['Klienti']) ?></strong>
                                <span class="hf-muted-small"><?= e(formatDate((string) $rv['KrijuarMe'])) ?></span>
                            </div>
                            <?= renderStars((float) $rv['Yjet']) ?>
                            <p class="mb-1 mt-1"><?= e(td((string) ($rv['Komenti'] ?? ''))) ?></p>
                            <small class="text-secondary"><?= e(t('Shërbimi:')) ?> <?= e(td((string) $rv['Sherbimi'])) ?></small>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <aside class="col-lg-4">
            <div class="hf-card hf-card-pad hf-side-box">
                <h2 class="h5 mb-3"><i class="bi bi-calendar3 text-teal"></i> <?= e(t('Orari i punës')) ?></h2>
                <?php foreach ($days as $num => $dayName): ?>
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="fw-semibold"><?= e($dayName) ?></span>
                        <?php if (isset($availableByDay[$num])): ?>
                            <span class="text-success fw-bold small"><?= e(substr((string) $availableByDay[$num]['OraNises'], 0, 5)) ?> – <?= e(substr((string) $availableByDay[$num]['OraMbarimit'], 0, 5)) ?></span>
                        <?php else: ?>
                            <span class="text-secondary small"><?= e(t('Jo i disponueshëm')) ?></span>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>

                <div class="mt-4 p-3 rounded-3" style="background:var(--hf-mint)">
                    <div class="small text-secondary"><?= e(t('Çmimi fillestar')) ?></div>
                    <div class="hf-price-big"><?= $m['CmimiNisjes'] ? e(money($m['CmimiNisjes'])) : e(t('Me kërkesë')) ?></div>
                </div>

                <?php if ($role === Auth::ROLE_CLIENT): ?>
                    <a class="btn btn-hf-primary w-100 mt-3" href="<?= e(url('rezervo.php?mjeshtri=' . $id)) ?>"><?= e(t('Rezervo këtë mjeshtër')) ?></a>
                <?php elseif (!$role): ?>
                    <a class="btn btn-hf-primary w-100 mt-3" href="<?= e(url('kycu.php')) ?>"><?= e(t('Kyçu për të rezervuar')) ?></a>
                <?php endif; ?>
                <p class="small text-secondary mt-3 mb-0"><i class="bi bi-shield-check"></i> <?= e(t('Pagesa dhe konfirmimi bëhen përmes platformës. Çdo rezervim ruhet me konfirmim të shkruar.')) ?></p>
            </div>
        </aside>
    </div>
</div>

<!-- Modal për zmadhimin e fotove të portofolit -->
<div class="modal fade" id="hfLightbox" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 rounded-4 overflow-hidden">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title" id="hfLightboxTitle"></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= e(t('Mbyll')) ?>"></button>
            </div>
            <div class="modal-body">
                <img id="hfLightboxImg" src="" alt="" class="w-100 rounded-3" style="max-height:70vh;object-fit:cover">
                <p id="hfLightboxDesc" class="text-secondary small mt-2 mb-0"></p>
            </div>
        </div>
    </div>
</div>

<?php include ROOT_PATH . '/includes/footer.php';

