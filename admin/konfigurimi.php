<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';

Auth::requireRole(Auth::ROLE_ADMIN);
$pageTitle = 'Cilësimet e platformës';
$layout = 'panel';
$errors = [];
$form = Settings::all();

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
            foreach (['facebook' => 'Facebook', 'instagram' => 'Instagram', 'linkedin' => 'LinkedIn', 'youtube' => 'YouTube'] as $net => $label) {
                $url = $form[$net];
                $valid = $url === '' || (mb_strlen($url) <= 200 && filter_var($url, FILTER_VALIDATE_URL) !== false && preg_match('#^https?://#i', $url) === 1);
                $v->custom($net, $valid, "Lidhja e $label duhet të fillojë me http:// ose https:// (ose lëreni bosh për ta fshehur).");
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
            flash('success', 'Mirëmbajtja u krye: u fshinë ' . $result['tokena'] . ' token-a të skaduar dhe ' . $result['njoftime'] . ' njoftime të vjetra.');
            redirect('admin/konfigurimi.php');
        } else {
            throw new AppException('Veprimi nuk njihet.');
        }
    } catch (AppException $e) {
        $errors[] = $e->getMessage();
    }
}

$info = Admin::systemInfo();

include __DIR__ . '/../includes/header.php';
?>

<div class="hf-page-head">
    <div>
        <h2>Cilësimet e platformës</h2>
        <p>Menaxhoni të dhënat publike të kontaktit, rrjetet sociale dhe kontrolloni gjendjen teknike të sistemit.</p>
    </div>
    <a class="btn btn-hf-outline" href="<?= e(url('cilesimet.php')) ?>"><i class="bi bi-person-circle"></i> Llogaria ime</a>
</div>

<?php foreach ($errors as $err): ?>
    <div class="alert hf-alert hf-alert-danger" role="alert"><i class="bi bi-exclamation-octagon me-1"></i><?= e($err) ?></div>
<?php endforeach; ?>

<div class="row g-4">
    <div class="col-xl-7">
        <form class="hf-card hf-card-pad mb-4" method="post" action="<?= e(url('admin/konfigurimi.php')) ?>" novalidate>
            <?= Security::csrfField() ?>
            <input type="hidden" name="action" value="ruaj">
            <h3 class="h5 mb-1"><i class="bi bi-telephone text-teal"></i> Të dhënat e kontaktit</h3>
            <p class="text-secondary small">Shfaqen te footer-i dhe te faqja “Kontakti”.</p>
            <div class="row g-3 mb-4">
                <div class="col-12">
                    <label class="form-label" for="cAdresa">Adresa *</label>
                    <input class="form-control" id="cAdresa" name="adresa" maxlength="150" required value="<?= e($form['adresa']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="cTel">Telefoni *</label>
                    <input class="form-control" id="cTel" name="telefoni" maxlength="25" required value="<?= e($form['telefoni']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="cEmail">Email *</label>
                    <input class="form-control" type="email" id="cEmail" name="email" maxlength="120" required value="<?= e($form['email']) ?>">
                </div>
                <div class="col-12">
                    <label class="form-label" for="cOrari">Orari i punës *</label>
                    <input class="form-control" id="cOrari" name="orari" maxlength="100" required value="<?= e($form['orari']) ?>">
                </div>
            </div>

            <h3 class="h5 mb-1"><i class="bi bi-share text-teal"></i> Rrjetet sociale</h3>
            <p class="text-secondary small">Vendosni lidhjen e plotë të profilit. Lërini bosh rrjetet që nuk i përdorni dhe ikona nuk do të shfaqet.</p>
            <div class="row g-3 mb-4">
                <?php foreach (['facebook' => ['Facebook', 'bi-facebook'], 'instagram' => ['Instagram', 'bi-instagram'], 'linkedin' => ['LinkedIn', 'bi-linkedin'], 'youtube' => ['YouTube', 'bi-youtube']] as $net => [$label, $icon]): ?>
                    <div class="col-md-6">
                        <label class="form-label" for="s<?= e($net) ?>"><i class="bi <?= e($icon) ?> me-1"></i><?= e($label) ?></label>
                        <input class="form-control" type="url" id="s<?= e($net) ?>" name="<?= e($net) ?>" maxlength="200" placeholder="https://" value="<?= e($form[$net]) ?>">
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <button class="btn btn-hf-primary" type="submit"><i class="bi bi-save"></i> Ruaj cilësimet</button>
                <a class="btn btn-hf-outline" href="<?= e(url('kontakti.php')) ?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> Shiko faqen e kontaktit</a>
            </div>
        </form>

        <?php if (Settings::isCustomized()): ?>
            <form class="hf-card hf-card-pad d-flex flex-wrap align-items-center justify-content-between gap-3" method="post" action="<?= e(url('admin/konfigurimi.php')) ?>">
                <?= Security::csrfField() ?>
                <input type="hidden" name="action" value="rivendos">
                <div>
                    <strong class="text-navy d-block">Rikthe vlerat e paracaktuara</strong>
                    <span class="small text-secondary">Fshin ndryshimet e ruajtura dhe rikthen të dhënat fillestare të kontaktit.</span>
                </div>
                <button class="btn btn-hf-danger" type="submit" data-confirm="Rikthehen cilësimet te vlerat e paracaktuara?"><i class="bi bi-arrow-counterclockwise"></i> Rivendos</button>
            </form>
        <?php endif; ?>
    </div>

    <div class="col-xl-5">
        <div class="hf-card hf-card-pad mb-4">
            <h3 class="h5 mb-3"><i class="bi bi-cpu text-teal"></i> Gjendja e sistemit</h3>
            <dl class="row small mb-0">
                <dt class="col-6 text-secondary">Versioni i PHP</dt><dd class="col-6 fw-bold"><?= e($info['php']) ?></dd>
                <dt class="col-6 text-secondary">Versioni i MySQL</dt><dd class="col-6 fw-bold text-break"><?= e($info['mysql']) ?></dd>
                <dt class="col-6 text-secondary">Zona kohore</dt><dd class="col-6 fw-bold"><?= e($info['timezone']) ?></dd>
                <dt class="col-6 text-secondary">Mjedisi</dt><dd class="col-6 fw-bold"><?= e($info['env']) ?></dd>
                <dt class="col-6 text-secondary">Mënyra debug</dt><dd class="col-6 fw-bold"><?= $info['debug'] ? '<span class="text-danger">Aktive (çaktivizojeni në prodhim)</span>' : '<span class="text-success">Joaktive</span>' ?></dd>
                <dt class="col-6 text-secondary">Lidhja</dt><dd class="col-6 fw-bold"><?= $info['https'] ? '<span class="text-success">HTTPS</span>' : '<span class="text-warning">HTTP</span>' ?></dd>
                <dt class="col-6 text-secondary">Skadimi i sesionit</dt><dd class="col-6 fw-bold"><?= (int) round($info['timeout'] / 60) ?> minuta</dd>
                <dt class="col-6 text-secondary">Madhësia e logut</dt><dd class="col-6 fw-bold"><?= e(number_format($info['log_size'] / 1024, 1, ',', '')) ?> KB</dd>
            </dl>
            <hr>
            <div class="small fw-bold text-navy mb-2">Ekstensionet PHP</div>
            <div class="d-flex flex-wrap gap-2 mb-3">
                <?php foreach ($info['extensions'] as $ext => $ok): ?>
                    <span class="hf-badge <?= $ok ? 'hf-badge-done' : 'hf-badge-rejected' ?>"><?= e($ext) ?></span>
                <?php endforeach; ?>
            </div>
            <div class="small fw-bold text-navy mb-2">Dosjet e shkrueshme</div>
            <div class="d-flex flex-wrap gap-2">
                <?php foreach ($info['dirs'] as $dir => $ok): ?>
                    <span class="hf-badge <?= $ok ? 'hf-badge-done' : 'hf-badge-rejected' ?>"><?= e($dir) ?>/</span>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="hf-card hf-card-pad">
            <h3 class="h5 mb-2"><i class="bi bi-tools text-teal"></i> Mirëmbajtja</h3>
            <p class="small text-secondary">Keni <strong><?= (int) $info['tokens'] ?></strong> token-a aktivë “Më mbaj të kyçur” dhe <strong><?= (int) $info['expired'] ?></strong> të skaduar. Pastrimi fshin edhe njoftimet e lexuara më të vjetra se 30 ditë.</p>
            <form method="post" action="<?= e(url('admin/konfigurimi.php')) ?>" class="mb-3">
                <?= Security::csrfField() ?>
                <input type="hidden" name="action" value="pastro">
                <button class="btn btn-hf-navy" type="submit" data-confirm="Pastrohen token-at e skaduar dhe njoftimet e vjetra?"><i class="bi bi-trash3"></i> Pastro të dhënat e vjetra</button>
            </form>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-sm btn-hf-outline" href="<?= e(url('admin/logjet.php')) ?>"><i class="bi bi-journal-text"></i> Logjet</a>
                <a class="btn btn-sm btn-hf-outline" href="<?= e(url('admin/historiku.php')) ?>"><i class="bi bi-clock-history"></i> Historiku</a>
                <a class="btn btn-sm btn-hf-outline" href="<?= e(url('admin/raportet.php')) ?>"><i class="bi bi-file-earmark-bar-graph"></i> Raportet</a>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php';
