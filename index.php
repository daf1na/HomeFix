<?php
declare(strict_types=1);

require_once __DIR__ . '/config/bootstrap.php';

$pageTitle = 'Ballina';
$categories = Craftsmen::categories();
$recommended = Craftsmen::recommended(6);
$reviews = Craftsmen::latestReviews(6);
$stats = Craftsmen::platformStats();
$cities = array_values(array_unique(array_merge(allCities(), Craftsmen::cities())));
$favIds = Auth::can('favorite.manage') ? Social::favoriteIds((int) Auth::id()) : [];
$role = Auth::role();

include __DIR__ . '/includes/header.php';
?>

<!-- ============ HERO ============ -->
<section class="hf-hero">
    <div class="container-xxl">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <span class="eyebrow reveal"><i class="bi bi-shield-check"></i> <?= e(config('app.slogan')) ?></span>
                <h1 class="reveal">Riparimet e shtëpisë, <span>më të lehta se kurrë.</span></h1>
                <p class="lead reveal">Gjeni mjeshtra të besueshëm, krahasoni shërbimet dhe rezervoni profesionistin e duhur për çdo nevojë.</p>

                <form class="hf-search reveal" action="<?= e(url('kerko.php')) ?>" method="get" role="search">
                    <div class="field">
                        <label class="visually-hidden" for="heroQ">Çfarë shërbimi ju nevojitet?</label>
                        <input class="form-control" id="heroQ" name="q" placeholder="Çfarë shërbimi ju nevojitet?" maxlength="100" autocomplete="off" aria-autocomplete="list" aria-expanded="false" aria-controls="heroCats">
                        <div class="hf-category-menu hf-hero-category-menu" id="heroCats" role="listbox" aria-label="Kategoritë kryesore">
                            <?php foreach ($categories as $cat): ?>
                                <button class="hf-category-option" type="button" role="option" data-category-name="<?= e($cat['Emri']) ?>"><i class="bi <?= e($cat['Ikona'] ?? 'bi-grid') ?>" aria-hidden="true"></i><span><?= e($cat['Emri']) ?></span></button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="field">
                        <label class="visually-hidden" for="heroCity">Në cilin qytet?</label>
                        <select class="form-select" id="heroCity" name="qyteti">
                            <option value="">Në cilin qytet?</option>
                            <?php foreach ($cities as $city): ?>
                                <option value="<?= e($city) ?>"><?= e($city) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button class="btn btn-hf-primary" type="submit"><i class="bi bi-search me-1"></i> Kërko tani</button>
                </form>

                <div class="d-flex flex-wrap gap-3 mt-4 reveal">
                    <a class="btn btn-hf-primary btn-lg" href="<?= e(url('kerko.php')) ?>">Gjej mjeshtër</a>
                    <a class="btn btn-hf-outline btn-lg" href="<?= e(url('smartmatch.php')) ?>"><i class="bi bi-stars text-warning"></i> Provo SmartMatch</a>
                </div>

                <div class="hf-trust reveal">
                    <div><i class="bi bi-patch-check-fill"></i> Mjeshtër të verifikuar</div>
                    <div><i class="bi bi-star-fill"></i> Vlerësime reale</div>
                    <div><i class="bi bi-calendar2-check"></i> Rezervim në pak minuta</div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="hf-hero-visual reveal">
                    <div class="hf-hero-photo">
                        <img src="<?= e(url('assets/images/hero-craftsman.jpg')) ?>" alt="Mjeshtër profesionist duke punuar brenda një shtëpie moderne" fetchpriority="high">
                    </div>
                    <div class="hf-float hf-float-rating">
                        <div class="hf-float-icon"><i class="bi bi-star-fill"></i></div>
                        <div>
                            <strong><?= e(number_format((float) $stats['Mesatarja'], 1, ',', '')) ?> / 5</strong>
                            <small>Vlerësimi mesatar i klientëve</small>
                        </div>
                    </div>
                    <div class="hf-float hf-float-stats">
                        <div class="hf-float-icon"><i class="bi bi-tools"></i></div>
                        <div>
                            <strong><?= e((string) $stats['Perfunduara']) ?>+ punë</strong>
                            <small><?= e((string) $stats['Mjeshtra']) ?> mjeshtra aktivë</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ============ KATEGORITË ============ -->
<section class="section-pad" id="kategorite">
    <div class="container-xxl">
        <div class="section-title reveal">
            <span class="eyebrow"><i class="bi bi-grid"></i> Shërbimet</span>
            <h2>Kategoritë më të kërkuara</h2>
            <p class="lead-sm mb-0">Zgjidhni shërbimin që ju nevojitet dhe shihni mjeshtrat e disponueshëm.</p>
        </div>
        <div class="row g-4">
            <?php foreach (array_slice($categories, 0, 8) as $cat): ?>
                <div class="col-6 col-md-4 col-xl-3">
                    <div style="height:250px"><?= categoryCard($cat) ?></div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="text-center mt-4">
            <a class="btn btn-hf-outline" href="<?= e(url('sherbimet.php')) ?>">Shiko të gjitha kategoritë dhe shërbimet <i class="bi bi-arrow-right"></i></a>
        </div>
    </div>
</section>

<!-- ============ MJESHTRAT E REKOMANDUAR ============ -->
<section class="section-pad pt-0" id="mjeshtrat">
    <div class="container-xxl">
        <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 reveal">
            <div>
                <span class="eyebrow"><i class="bi bi-award"></i> Të rekomanduar</span>
                <h2 class="mb-0">Mjeshtrat më të vlerësuar</h2>
            </div>
            <a class="btn btn-hf-outline" href="<?= e(url('kerko.php?renditja=vleresim')) ?>">Shiko të gjithë <i class="bi bi-arrow-right"></i></a>
        </div>
        <?php if ($recommended === []): ?>
            <?= emptyState('bi-person-workspace', 'Së shpejti', 'Mjeshtrat e rinj do të shfaqen këtu pas aprovimit.') ?>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($recommended as $m): ?>
                    <div class="col-md-6 col-xl-4 d-flex"><?= craftsmanCard($m, $favIds, $role) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- ============ PSE HOMEFIX ============ -->
<section class="section-pad pt-0">
    <div class="container-xxl">
        <div class="row g-5 align-items-stretch">
            <div class="col-lg-5 reveal">
                <div class="hf-why-photo">
                    <img loading="lazy" src="<?= e(url('assets/images/hero-team.jpg')) ?>" alt="Ekip renovimi duke punuar në një ambient të ri shtëpie">
                </div>
            </div>
            <div class="col-lg-7">
                <span class="eyebrow reveal"><i class="bi bi-gem"></i> Pse HOMEFIX?</span>
                <h2 class="reveal mb-4">Besueshmëri, transparencë dhe rezultate të qëndrueshme</h2>
                <div class="row g-3">
                    <?php
                    $features = [
                        ['bi-patch-check', 'Mjeshtër të verifikuar', 'Çdo profil kalon një verifikim para se të shfaqet te klientët.'],
                        ['bi-star', 'Vlerësime nga klientët', 'Vlerësimet shkruhen vetëm nga klientë realë pas përfundimit të punës.'],
                        ['bi-calendar2-week', 'Rezervime të lehta', 'Zgjidhni orarin e lirë të mjeshtrit dhe merrni konfirmim të shpejtë.'],
                        ['bi-receipt', 'Transparencë në shërbime', 'Çmime të qarta, pa kosto të fshehura, dhe konfirmim i shkruar.'],
                        ['bi-chat-square-text', 'Komunikim i drejtpërdrejtë', 'Bisedoni me mjeshtrin brenda platformës, me njoftime për çdo përditësim.'],
                    ];
                    foreach ($features as $idx => [$icon, $title, $text]): ?>
                        <div class="<?= $idx === 4 ? 'col-12' : 'col-md-6' ?> reveal">
                            <div class="hf-feature">
                                <div class="hf-feature-icon"><i class="bi <?= e($icon) ?>"></i></div>
                                <div><h3><?= e($title) ?></h3><p><?= e($text) ?></p></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ============ TESTIMONIALET ============ -->
<section class="section-pad pt-0" id="vleresimet">
    <div class="container-xxl">
        <div class="section-title reveal">
            <span class="eyebrow"><i class="bi bi-chat-quote"></i> Dëshmitë</span>
            <h2>Çfarë thonë klientët tanë</h2>
        </div>
        <?php if ($reviews === []): ?>
            <?= emptyState('bi-chat-quote', 'Ende pa vlerësime', 'Vlerësimet e klientëve do të shfaqen këtu pas përfundimit të punëve.') ?>
        <?php else: ?>
            <div id="testimonialCarousel" class="carousel slide" data-bs-ride="carousel" data-bs-interval="6000">
                <div class="carousel-indicators hf-carousel-indicators">
                    <?php foreach ($reviews as $i => $_): ?>
                        <button type="button" data-bs-target="#testimonialCarousel" data-bs-slide-to="<?= $i ?>" class="<?= $i === 0 ? 'active' : '' ?>" aria-label="Vlerësimi <?= $i + 1 ?>"></button>
                    <?php endforeach; ?>
                </div>
                <div class="carousel-inner pb-5">
                    <?php foreach ($reviews as $i => $rv): ?>
                        <div class="carousel-item <?= $i === 0 ? 'active' : '' ?>">
                            <div class="hf-testimonial text-center">
                                <i class="bi bi-quote hf-quote-icon"></i>
                                <blockquote>“<?= e((string) $rv['Komenti']) ?>”</blockquote>
                                <?= renderStars((float) $rv['Yjet']) ?>
                                <div class="mt-3">
                                    <strong class="text-navy"><?= e((string) $rv['Klienti']) ?></strong>
                                    <div class="text-secondary small">për <?= e((string) $rv['MjeshtriEmri']) ?> · <?= e((string) $rv['Profesioni']) ?></div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="carousel-controls hf-carousel-controls d-flex justify-content-between position-absolute top-50 start-50 translate-middle" style="pointer-events:none">
                    <button class="carousel-control-prev position-static" style="pointer-events:auto" type="button" data-bs-target="#testimonialCarousel" data-bs-slide="prev"><span class="carousel-control-prev-icon" aria-hidden="true"></span><span class="visually-hidden">Para</span></button>
                    <button class="carousel-control-next position-static" style="pointer-events:auto" type="button" data-bs-target="#testimonialCarousel" data-bs-slide="next"><span class="carousel-control-next-icon" aria-hidden="true"></span><span class="visually-hidden">Pas</span></button>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- ============ STATISTIKAT ============ -->
<section class="pb-5">
    <div class="container-xxl">
        <div class="hf-stats reveal">
            <div class="row g-4 text-center">
                <div class="col-6 col-lg-3">
                    <div class="hf-stat-num" data-count="<?= (int) $stats['Mjeshtra'] ?>"><?= (int) $stats['Mjeshtra'] ?></div>
                    <div class="hf-stat-label">Numri i mjeshtërve</div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="hf-stat-num" data-count="<?= (int) $stats['Klienta'] ?>"><?= (int) $stats['Klienta'] ?></div>
                    <div class="hf-stat-label">Numri i klientëve</div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="hf-stat-num" data-count="<?= (int) $stats['Perfunduara'] ?>"><?= (int) $stats['Perfunduara'] ?></div>
                    <div class="hf-stat-label">Shërbimet e përfunduara</div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="hf-stat-num"><?= e(number_format((float) $stats['Mesatarja'], 1, ',', '')) ?><small> / 5</small></div>
                    <div class="hf-stat-label">Vlerësimi mesatar</div>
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
                <span class="eyebrow"><i class="bi bi-briefcase"></i> Për mjeshtrat</span>
                <h2 class="mb-2">Jeni mjeshtër profesionist? Bashkohuni me HOMEFIX dhe gjeni klientë të rinj.</h2>
                <p class="text-secondary mb-0">Krijoni profilin tuaj, shtoni shërbimet dhe portofolin, dhe menaxhoni rezervimet nga një panel i vetëm.</p>
            </div>
            <div class="d-flex flex-wrap gap-2 p-0">
                <a class="btn btn-hf-primary btn-lg" href="<?= e(url('regjistrohu.php?lloji=mjeshter')) ?>">Regjistrohu si mjeshtër</a>
                <a class="btn btn-hf-outline btn-lg" href="<?= e(url('kontakti.php')) ?>">Na kontaktoni</a>
            </div>
        </div>
    </div>
</section>

<?php
$extraScripts = '<script>
document.querySelectorAll("[data-count]").forEach(function (el) {
  var target = Number(el.dataset.count), start = 0, steps = 40, i = 0;
  var tick = function () { i++; el.textContent = Math.round(target * i / steps); if (i < steps) requestAnimationFrame(tick); };
  if (!("IntersectionObserver" in window)) return;
  var io = new IntersectionObserver(function (entries) { if (entries[0].isIntersecting) { requestAnimationFrame(tick); io.disconnect(); } });
  io.observe(el);
});
</script>';
include __DIR__ . '/includes/footer.php';
