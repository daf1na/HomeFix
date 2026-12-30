<?php
declare(strict_types=1);

/**
 * HOMEFIX - Faqja e kontaktit: të dhënat publike dhe formulari i mesazheve.
 * Mesazhet ruhen në tabelën Kontaktet dhe lexohen nga administratori te mesazhet.php?tab=kontaktet.
 */
require_once dirname(__DIR__) . '/config/bootstrap.php';

$pageTitle = t('Kontakti');
$errors = [];
$old = [];

// Dërgimi i formularit
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $old = postData([
        'emri' => FILTER_DEFAULT, 'email' => FILTER_DEFAULT, 'telefoni' => FILTER_DEFAULT,
        'subjekti' => FILTER_DEFAULT, 'mesazhi' => FILTER_DEFAULT,
    ]);
    $v = (new Validator())
        ->required('emri', $old['emri'] ?? '', 'Emri')
        ->required('email', $old['email'] ?? '', 'Email')->email('email', $old['email'] ?? '')
        ->phone('telefoni', $old['telefoni'] ?? '')
        ->required('mesazhi', $old['mesazhi'] ?? '', 'Mesazhi')->length('mesazhi', $old['mesazhi'] ?? '', 'Mesazhi', 10, 2000);
    if (!$v->passes()) {
        $errors[] = $v->first();
    } else {
        Social::submitContact($old);
        flash('success', 'Faleminderit! Mesazhi juaj u dërgua. Do t\'ju kthejmë përgjigje sa më shpejt.');
        redirect('kontakti.php');
    }
}

// Subjektet e formularit dhe kartelat e kontaktit: [ikona, titulli, vlera, lidhja]
$subjects = ['Pyetje e përgjithshme', 'Pyetje për çmimet', 'Problem me një rezervim', 'Bashkohu si mjeshtër', 'Tjetër'];
$infoCards = [
    ['bi-geo-alt', 'Adresa', td((string) Settings::get('adresa')), null],
    ['bi-telephone', 'Telefoni', Settings::get('telefoni'), Settings::phoneHref()],
    ['bi-envelope', 'Email', Settings::get('email'), 'https://mail.google.com/mail/?view=cm&fs=1&to=' . rawurlencode((string) Settings::get('email'))],
    ['bi-clock', 'Orari i punës', td(Settings::get('orari')), null],
];

include ROOT_PATH . '/includes/header.php';
?>

<!-- ============ HEADER ============ -->
<section class="hf-hero" style="padding:48px 0 40px">
    <div class="container-xxl">
        <span class="eyebrow reveal"><i class="bi bi-envelope"></i> <?= e(t('Kontakti')) ?></span>
        <h1 class="reveal"><?= e(t('Na kontaktoni, jemi këtu për')) ?> <span><?= e(t('t\'ju ndihmuar.')) ?></span></h1>
        <p class="lead reveal mb-0"><?= e(t('Keni pyetje mbi shërbimet, rezervimet ose bashkëpunimin si mjeshtër? Shkruani na dhe do t\'ju përgjigjemi sa më shpejt.')) ?></p>
    </div>
</section>

<!-- ============ INFORMACIONET ============ -->
<section class="pb-4">
    <div class="container-xxl">
        <div class="row g-3">
            <?php foreach ($infoCards as [$icon, $label, $value, $href]): ?>
                <div class="col-sm-6 col-xl-3 reveal">
                    <div class="hf-stat">
                        <div class="hf-stat-icon"><i class="bi <?= e($icon) ?>"></i></div>
                        <div class="min-w-0">
                            <div class="hf-stat-label"><?= e(t($label)) ?></div>
                            <?php if ($href): ?>
                                <a class="fw-bold text-navy text-decoration-none" href="<?= e($href) ?>"><?= e($value) ?></a>
                            <?php else: ?>
                                <div class="fw-bold text-navy"><?= e($value) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ============ FORMULARI ============ -->
<section class="section-pad pt-4">
    <div class="container-xxl">
        <div class="row g-4 g-lg-5">
            <div class="col-lg-5">
                <h2 class="h3 reveal"><?= e(t('Dërgoni një mesazh')) ?></h2>
                <p class="text-secondary reveal"><?= e(t('Plotësoni formularin dhe ekipi ynë do t\'ju kontaktojë përmes email-it ose telefonit.')) ?></p>

                <div class="hf-card hf-card-pad mb-3 reveal">
                    <div class="d-flex gap-3 align-items-start">
                        <span class="hf-stat-icon navy flex-shrink-0" style="width:44px;height:44px;font-size:1.15rem"><i class="bi bi-person-workspace"></i></span>
                        <div>
                            <h3 class="h6 mb-1"><?= e(t('Jeni mjeshtër profesionist?')) ?></h3>
                            <p class="text-secondary small mb-2"><?= e(t('Krijoni profilin tuaj dhe filloni të merrni kërkesa nga klientë të rinj.')) ?></p>
                            <a class="fw-bold small" href="<?= e(url('regjistrohu.php?lloji=mjeshter')) ?>"><?= e(t('Regjistrohu si mjeshtër →')) ?></a>
                        </div>
                    </div>
                </div>
                <div class="hf-card hf-card-pad mb-3 reveal">
                    <div class="d-flex gap-3 align-items-start">
                        <span class="hf-stat-icon orange flex-shrink-0" style="width:44px;height:44px;font-size:1.15rem"><i class="bi bi-calendar-check"></i></span>
                        <div>
                            <h3 class="h6 mb-1"><?= e(t('Keni një problem me një rezervim?')) ?></h3>
                            <p class="text-secondary small mb-2"><?= e(t('Kyçuni për të parë statusin dhe për të shkruar drejtpërdrejt mjeshtrit.')) ?></p>
                            <a class="fw-bold small" href="<?= e(url(Auth::check() ? Auth::homePath() : 'kycu.php')) ?>"><?= e(Auth::check() ? t('Hap panelin tim') : t('Kyçu')) ?> →</a>
                        </div>
                    </div>
                </div>
                <div class="hf-card hf-card-pad reveal">
                    <div class="d-flex gap-3 align-items-start">
                        <span class="hf-stat-icon flex-shrink-0" style="width:44px;height:44px;font-size:1.15rem"><i class="bi bi-info-circle"></i></span>
                        <div>
                            <h3 class="h6 mb-1"><?= e(t('Dëshironi të na njihni më mirë?')) ?></h3>
                            <p class="text-secondary small mb-2"><?= e(t('Mësoni më shumë për misionin, vlerat dhe angazhimet tona.')) ?></p>
                            <a class="fw-bold small" href="<?= e(url('rreth-nesh.php')) ?>"><?= e(t('Lexo rreth nesh →')) ?></a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="hf-card hf-card-pad p-md-4 reveal">
                    <?php foreach ($errors as $err): ?>
                        <div class="alert hf-alert hf-alert-danger"><i class="bi bi-exclamation-octagon me-1"></i><?= e(td($err)) ?></div>
                    <?php endforeach; ?>
                    <form method="post" action="<?= e(url('kontakti.php')) ?>" novalidate>
                        <?= Security::csrfField() ?>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="kEmri"><?= e(t('Emri *')) ?></label>
                                <input class="form-control" id="kEmri" name="emri" maxlength="120" required value="<?= e($old['emri'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="kEmail"><?= e(t('Email *')) ?></label>
                                <input class="form-control" type="email" id="kEmail" name="email" required value="<?= e($old['email'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="kTel"><?= e(t('Telefoni')) ?></label>
                                <input class="form-control" id="kTel" name="telefoni" placeholder="+383 44 000 000" value="<?= e($old['telefoni'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="kSub"><?= e(t('Subjekti')) ?></label>
                                <select class="form-select" id="kSub" name="subjekti">
                                    <?php foreach ($subjects as $opt): ?>
                                        <option value="<?= e($opt) ?>" <?= ($old['subjekti'] ?? '') === $opt ? 'selected' : '' ?>><?= e(t($opt)) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="kMsg"><?= e(t('Mesazhi *')) ?></label>
                                <textarea class="form-control" id="kMsg" name="mesazhi" rows="6" minlength="10" maxlength="2000" required placeholder="<?= e(t('Shkruani pyetjen ose kërkesën tuaj…')) ?>"><?= e($old['mesazhi'] ?? '') ?></textarea>
                                <div class="form-text"><?= e(t('Të paktën 10 karaktere.')) ?></div>
                            </div>
                            <div class="col-12">
                                <button class="btn btn-hf-primary btn-lg" type="submit"><i class="bi bi-send"></i> <?= e(t('Dërgo mesazhin')) ?></button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include ROOT_PATH . '/includes/footer.php';
