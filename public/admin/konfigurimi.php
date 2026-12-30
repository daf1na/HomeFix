<?php
declare(strict_types=1);

/**
 * HOMEFIX - Cilësimet e platformës (admin): kontakti publik, rrjetet sociale,
 * gjendja e sistemit dhe mirëmbajtja. Vlerat ruhen nga klasa Settings.
 */
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

Auth::requireRole(Auth::ROLE_ADMIN);
$pageTitle = t('Cilësimet e platformës');
$layout = 'panel';
$errors = [];
$form = Settings::all();

// Veprimet POST: ruaj, rivendos, pastro
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'ruaj') {
            $form = postData([
                'adresa' => FILTER_DEFAULT, 'telefoni' => FILTER_DEFAULT, 'email' => FILTER_DEFAULT, 'orari' => FILTER_DEFAULT,
                'facebook' => FILTER_DEFAULT, 'instagram' => FILTER_DEFAULT, 'linkedin' => FILTER_DEFAULT, 'youtube' => FILTER_DEFAULT,
            ]);
            // Fushat që mungojnë në kërkesë (ose janë null) trajtohen si tekst bosh, jo si gabim 500
            foreach (array_keys(Settings::defaults()) as $key) {
                $form[$key] = trim((string) ($form[$key] ?? ''));
            }

            $v = (new Validator())
                ->required('adresa', $form['adresa'], 'Adresa')->length('adresa', $form['adresa'], 'Adresa', 5, 150)
                ->required('telefoni', $form['telefoni'], 'Telefoni')->phone('telefoni', $form['telefoni'])
                ->required('email', $form['email'], 'Email')->email('email', $form['email'])
                ->required('orari', $form['orari'], 'Orari i punës')->length('orari', $form['orari'], 'Orari i punës', 3, 100);
            // Lidhjet sociale: bosh (fshihet ikona) ose URL e plotë http(s)
            foreach (['facebook' => 'Facebook', 'instagram' => 'Instagram', 'linkedin' => 'LinkedIn', 'youtube' => 'YouTube'] as $net => $label) {
                $url = $form[$net];
                $valid = $url === '' || (mb_strlen($url) <= 200 && filter_var($url, FILTER_VALIDATE_URL) !== false && preg_match('#^https?://#i', $url) === 1);
                $v->custom($net, $valid, t('Lidhja e {network} duhet të fillojë me http:// ose https:// (ose lëreni bosh për ta fshehur).', ['network' => $label]));
            }
            if (!$v->passes()) {
                $errors[] = $v->first();
            } else {
                Settings::save($form);
                flash('success', 'Cilësimet u ruajtën. Ndryshimet shfaqen menjëherë në footer dhe te faqja e kontaktit.');
                redirect('admin/konfigurimi.php');
            }
        } elseif ($action === 'rivendos') {
            Settings::reset();
            flash('success', 'Cilësimet u rikthyen te vlerat e paracaktuara.');
            redirect('admin/konfigurimi.php');
        } elseif ($action === 'pastro') {
            $result = Admin::cleanup();
            flash('success', t('Mirëmbajtja u krye: u fshinë {tokens} token-a të skaduar dhe {notifications} njoftime të vjetra.', ['tokens' => (int) $result['tokena'], 'notifications' => (int) $result['njoftime']]));
            redirect('admin/konfigurimi.php');
        } else {
            throw new AppException(t('Veprimi nuk njihet.'));
        }
    } catch (AppException $e) {
        $errors[] = $e->getMessage();
    }
}

// Të dhënat teknike për kartelën "Gjendja e sistemit"
$info = Admin::systemInfo();

include ROOT_PATH . '/includes/header.php';
?>

<div class="hf-page-head">
    <div>
        <h2><?= e(t('Cilësimet e platformës')) ?></h2>
        <p><?= e(t('Menaxhoni të dhënat publike të kontaktit, rrjetet sociale dhe kontrolloni gjendjen teknike të sistemit.')) ?></p>
    </div>
    <a class="btn btn-hf-outline" href="<?= e(url('cilesimet.php')) ?>"><i class="bi bi-person-circle"></i> <?= e(t('Llogaria ime')) ?></a>
</div>

<?php foreach ($errors as $err): ?>
    <div class="alert hf-alert hf-alert-danger" role="alert"><i class="bi bi-exclamation-octagon me-1"></i><?= e(td($err)) ?></div>
<?php endforeach; ?>

<div class="row g-4">
    <!-- Kontakti dhe rrjetet sociale -->
    <div class="col-xl-7">
        <form class="hf-card hf-card-pad mb-4" method="post" action="<?= e(url('admin/konfigurimi.php')) ?>" novalidate>
            <?= Security::csrfField() ?>
            <input type="hidden" name="action" value="ruaj">
            <h3 class="h5 mb-1"><i class="bi bi-telephone text-teal"></i> <?= e(t('Të dhënat e kontaktit')) ?></h3>
            <p class="text-secondary small"><?= e(t('Shfaqen te footer-i dhe te faqja “Kontakti”.')) ?></p>
            <div class="row g-3 mb-4">
                <div class="col-12">
                    <label class="form-label" for="cAdresa"><?= e(t('Adresa *')) ?></label>
                    <input class="form-control" id="cAdresa" name="adresa" maxlength="150" required value="<?= e($form['adresa']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="cTel"><?= e(t('Telefoni *')) ?></label>
                    <input class="form-control" id="cTel" name="telefoni" maxlength="25" required value="<?= e($form['telefoni']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="cEmail"><?= e(t('Email *')) ?></label>
                    <input class="form-control" type="email" id="cEmail" name="email" maxlength="120" required value="<?= e($form['email']) ?>">
                </div>
                <div class="col-12">
                    <label class="form-label" for="cOrari"><?= e(t('Orari i punës *')) ?></label>
                    <input class="form-control" id="cOrari" name="orari" maxlength="100" required value="<?= e($form['orari']) ?>">
                </div>
            </div>

            <h3 class="h5 mb-1"><i class="bi bi-share text-teal"></i> <?= e(t('Rrjetet sociale')) ?></h3>
            <p class="text-secondary small"><?= e(t('Vendosni lidhjen e plotë të profilit. Lërini bosh rrjetet që nuk i përdorni dhe ikona nuk do të shfaqet.')) ?></p>
            <div class="row g-3 mb-4">
                <?php foreach (['facebook' => ['Facebook', 'bi-facebook'], 'instagram' => ['Instagram', 'bi-instagram'], 'linkedin' => ['LinkedIn', 'bi-linkedin'], 'youtube' => ['YouTube', 'bi-youtube']] as $net => [$label, $icon]): ?>
                    <div class="col-md-6">
                        <label class="form-label" for="s<?= e($net) ?>"><i class="bi <?= e($icon) ?> me-1"></i><?= e($label) ?></label>
                        <input class="form-control" type="url" id="s<?= e($net) ?>" name="<?= e($net) ?>" maxlength="200" placeholder="https://" value="<?= e($form[$net]) ?>">
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <button class="btn btn-hf-primary" type="submit"><i class="bi bi-save"></i> <?= e(t('Ruaj cilësimet')) ?></button>
                <a class="btn btn-hf-outline" href="<?= e(url('kontakti.php')) ?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> <?= e(t('Shiko faqen e kontaktit')) ?></a>
            </div>
        </form>

        <?php if (Settings::isCustomized()): ?>
            <form class="hf-card hf-card-pad d-flex flex-wrap align-items-center justify-content-between gap-3" method="post" action="<?= e(url('admin/konfigurimi.php')) ?>">
                <?= Security::csrfField() ?>
                <input type="hidden" name="action" value="rivendos">
                <div>
                    <strong class="text-navy d-block"><?= e(t('Rikthe vlerat e paracaktuara')) ?></strong>
                    <span class="small text-secondary"><?= e(t('Fshin ndryshimet e ruajtura dhe rikthen të dhënat fillestare të kontaktit.')) ?></span>
                </div>
                <button class="btn btn-hf-danger" type="submit" data-confirm="<?= e(t('Rikthehen cilësimet te vlerat e paracaktuara?')) ?>"><i class="bi bi-arrow-counterclockwise"></i> <?= e(t('Rivendos')) ?></button>
            </form>
        <?php endif; ?>
    </div>

    <!-- Gjendja e sistemit dhe mirëmbajtja -->
    <div class="col-xl-5">
        <div class="hf-card hf-card-pad mb-4">
            <h3 class="h5 mb-3"><i class="bi bi-cpu text-teal"></i> <?= e(t('Gjendja e sistemit')) ?></h3>
            <dl class="row small mb-0">
                <dt class="col-6 text-secondary"><?= e(t('Versioni i PHP')) ?></dt><dd class="col-6 fw-bold"><?= e($info['php']) ?></dd>
                <dt class="col-6 text-secondary"><?= e(t('Versioni i MySQL')) ?></dt><dd class="col-6 fw-bold text-break"><?= e($info['mysql']) ?></dd>
                <dt class="col-6 text-secondary"><?= e(t('Zona kohore')) ?></dt><dd class="col-6 fw-bold"><?= e($info['timezone']) ?></dd>
                <dt class="col-6 text-secondary"><?= e(t('Mjedisi')) ?></dt><dd class="col-6 fw-bold"><?= e($info['env']) ?></dd>
                <dt class="col-6 text-secondary"><?= e(t('Mënyra debug')) ?></dt><dd class="col-6 fw-bold"><?= $info['debug'] ? '<span class="text-danger">' . e(t('Aktive (çaktivizojeni në prodhim)')) . '</span>' : '<span class="text-success">' . e(t('Joaktive')) . '</span>' ?></dd>
                <dt class="col-6 text-secondary"><?= e(t('Lidhja')) ?></dt><dd class="col-6 fw-bold"><?= $info['https'] ? '<span class="text-success">HTTPS</span>' : '<span class="text-warning">HTTP</span>' ?></dd>
                <dt class="col-6 text-secondary"><?= e(t('Skadimi i sesionit')) ?></dt><dd class="col-6 fw-bold"><?= (int) round($info['timeout'] / 60) ?> <?= e(t('minuta')) ?></dd>
                <dt class="col-6 text-secondary"><?= e(t('Madhësia e logut')) ?></dt><dd class="col-6 fw-bold"><?= e(decimal($info['log_size'] / 1024)) ?> KB</dd>
            </dl>
            <hr>
            <div class="small fw-bold text-navy mb-2"><?= e(t('Ekstensionet PHP')) ?></div>
            <div class="d-flex flex-wrap gap-2 mb-3">
                <?php foreach ($info['extensions'] as $ext => $ok): ?>
                    <span class="hf-badge <?= $ok ? 'hf-badge-done' : 'hf-badge-rejected' ?>"><?= e($ext) ?></span>
                <?php endforeach; ?>
            </div>
            <div class="small fw-bold text-navy mb-2"><?= e(t('Dosjet e shkrueshme')) ?></div>
            <div class="d-flex flex-wrap gap-2">
                <?php foreach ($info['dirs'] as $dir => $ok): ?>
                    <span class="hf-badge <?= $ok ? 'hf-badge-done' : 'hf-badge-rejected' ?>"><?= e($dir) ?>/</span>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="hf-card hf-card-pad">
            <h3 class="h5 mb-2"><i class="bi bi-tools text-teal"></i> <?= e(t('Mirëmbajtja')) ?></h3>
            <p class="small text-secondary"><?= t('Keni {active} token-a aktivë “Më mbaj të kyçur” dhe {expired} të skaduar. Pastrimi fshin edhe njoftimet e lexuara më të vjetra se 30 ditë.', ['active' => '<strong>' . (int) $info['tokens'] . '</strong>', 'expired' => '<strong>' . (int) $info['expired'] . '</strong>']) ?></p>
            <form method="post" action="<?= e(url('admin/konfigurimi.php')) ?>" class="mb-3">
                <?= Security::csrfField() ?>
                <input type="hidden" name="action" value="pastro">
                <button class="btn btn-hf-navy" type="submit" data-confirm="<?= e(t('Pastrohen token-at e skaduar dhe njoftimet e vjetra?')) ?>"><i class="bi bi-trash3"></i> <?= e(t('Pastro të dhënat e vjetra')) ?></button>
            </form>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-sm btn-hf-outline" href="<?= e(url('admin/logjet.php')) ?>"><i class="bi bi-journal-text"></i> <?= e(t('Logjet')) ?></a>
                <a class="btn btn-sm btn-hf-outline" href="<?= e(url('admin/historiku.php')) ?>"><i class="bi bi-clock-history"></i> <?= e(t('Historiku')) ?></a>
                <a class="btn btn-sm btn-hf-outline" href="<?= e(url('admin/raportet.php')) ?>"><i class="bi bi-file-earmark-bar-graph"></i> <?= e(t('Raportet')) ?></a>
            </div>
        </div>
    </div>
</div>

<?php include ROOT_PATH . '/includes/footer.php';
