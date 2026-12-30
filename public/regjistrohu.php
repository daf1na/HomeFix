<?php
declare(strict_types=1);

/**
 * HOMEFIX - Regjistrimi i klientëve dhe i mjeshtrave (?lloji=klient|mjeshter).
 * Klienti kyçet menjëherë; mjeshtri pret aprovimin e administratorit para se të shfaqet publikisht.
 */
require_once dirname(__DIR__) . '/config/bootstrap.php';

// Përdoruesi i kyçur nuk ka nevojë për regjistrim
if (Auth::check()) {
    redirect(Auth::homePath());
}

$pageTitle = t('Regjistrohu');
$cities = allCities();
$categories = Craftsmen::categories();
$errors = [];

// Lloji i llogarisë: nga URL-ja ose nga formulari i dërguar
$lloji = (string) (filter_input(INPUT_GET, 'lloji', FILTER_UNSAFE_RAW) ?? 'klient');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $lloji = (string) ($_POST['lloji'] ?? 'klient');
}
$lloji = $lloji === 'mjeshter' ? 'mjeshter' : 'klient';

$old = [];
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    // Leximi i fushave (vlerat mbahen që formulari të mos humbasë pas një gabimi)
    $old = postData([
        'emri' => FILTER_DEFAULT, 'mbiemri' => FILTER_DEFAULT, 'email' => FILTER_DEFAULT,
        'telefoni' => FILTER_DEFAULT, 'qyteti' => FILTER_DEFAULT, 'adresa' => FILTER_DEFAULT,
        'profesioni' => FILTER_DEFAULT, 'biografia' => FILTER_DEFAULT, 'sherbimi_titulli' => FILTER_DEFAULT,
        'kategoria' => ['filter' => FILTER_VALIDATE_INT], 'pervoja' => ['filter' => FILTER_VALIDATE_INT],
        'cmimi' => ['filter' => FILTER_VALIDATE_FLOAT],
    ]);
    $password = (string) ($_POST['fjalekalimi'] ?? '');
    $confirm = (string) ($_POST['konfirmo'] ?? '');

    // Validimi i fushave të përbashkëta
    $v = (new Validator())
        ->required('emri', $old['emri'] ?? '', 'Emri')->length('emri', $old['emri'] ?? '', 'Emri', 2, 60)
        ->required('mbiemri', $old['mbiemri'] ?? '', 'Mbiemri')->length('mbiemri', $old['mbiemri'] ?? '', 'Mbiemri', 2, 60)
        ->required('email', $old['email'] ?? '', 'Email')->email('email', $old['email'] ?? '')
        ->phone('telefoni', $old['telefoni'] ?? '')
        ->inList('qyteti', $old['qyteti'] ?? '', $cities, 'Qyteti')
        ->password('fjalekalimi', $password)
        ->custom('konfirmo', $password === $confirm, 'Fjalëkalimet nuk përputhen.')
        ->custom('kushtet', !empty($_POST['kushtet']), 'Duhet të pranoni kushtet e përdorimit.');

    if (($old['email'] ?? '') !== '' && Social::emailExists((string) $old['email'])) {
        $v->custom('email', false, 'Ky email është i regjistruar tashmë.');
    }

    if ($lloji === 'mjeshter') {
        // Fushat shtesë që kërkohen vetëm për mjeshtrat
        $v->inList('kategoria', $old['kategoria'] ?? null, array_map(static fn($c) => (int) $c['ID_Kategoria'], $categories), 'Kategoria')
          ->required('profesioni', $old['profesioni'] ?? '', 'Profesioni')->length('profesioni', $old['profesioni'] ?? '', 'Profesioni', 3, 120)
          ->number('pervoja', $old['pervoja'] ?? null, 'Përvoja (vite)', 0, 60)
          ->required('adresa', $old['adresa'] ?? '', 'Adresa')->length('adresa', $old['adresa'] ?? '', 'Adresa', 5, 255)
          ->required('biografia', $old['biografia'] ?? '', 'Biografia')->length('biografia', $old['biografia'] ?? '', 'Biografia', 20, 1000)
          ->required('sherbimi_titulli', $old['sherbimi_titulli'] ?? '', 'Shërbimi kryesor')->length('sherbimi_titulli', $old['sherbimi_titulli'] ?? '', 'Shërbimi kryesor', 3, 150)
          ->number('cmimi', $old['cmimi'] ?? null, 'Çmimi bazë', 1, 5000);
    }

    if (!$v->passes()) {
        $errors[] = $v->first();
    } elseif ($lloji === 'klient') {
        try {
            // Klient: krijohet llogaria dhe kyçet automatikisht
            $id = Social::createClient($old + ['fjalekalimi' => $password]);
            Auth::login(Social::user($id) ?? []);
            flash('success', 'Llogaria juaj u krijua me sukses. Mirë se erdhët në HOMEFIX!');
            redirect('klient/index.php');
        } catch (AppException $e) {
            $errors[] = $e->getMessage();
        }
    } else {
        $foto = null;
        $portofoli = null;
        try {
            // Mjeshtër: ngarkohen fotot dhe krijohet profili në pritje të aprovimit
            $foto = Upload::image('foto', 'profiles', 'profil');
            $portofoli = Upload::image('portofoli', 'portfolio', 'portofol');
            Craftsmen::register($old + ['fjalekalimi' => $password, 'kategoria' => (int) $old['kategoria'], 'pervoja' => (int) $old['pervoja'], 'cmimi' => (float) $old['cmimi']], $foto, $portofoli);
            flash('success', 'Llogaria e mjeshtrit u krijua. Profili juaj do të aprovohet nga administratori para se të shfaqet publikisht.');
            redirect('kycu.php');
        } catch (AppException $e) {
            // Regjistrimi dështoi: fshihen fotot e ngarkuara
            Upload::deleteUpload($foto);
            Upload::deleteUpload($portofoli);
            $errors[] = $e->getMessage();
        }
    }
}

include ROOT_PATH . '/includes/header.php';
?>

<section class="hf-auth-wrap">
    <div class="container-xxl">
        <div class="row g-4 justify-content-center">
            <div class="col-lg-10">
                <!-- Titulli -->
                <div class="text-center mb-4">
                    <span class="eyebrow"><i class="bi bi-person-plus"></i> <?= e(t('Krijo llogari')) ?></span>
                    <h1 class="h2"><?= e(t('Zgjidhni llojin e llogarisë')) ?></h1>
                </div>

                <!-- Zgjedhja: klient ose mjeshtër -->
                <div class="hf-seg mx-auto mb-4" style="max-width:480px" role="tablist">
                    <a class="hf-seg-item <?= $lloji === 'klient' ? 'is-active' : '' ?>" href="<?= e(url('regjistrohu.php?lloji=klient')) ?>"><i class="bi bi-person"></i> <?= e(t('Klient')) ?></a>
                    <a class="hf-seg-item <?= $lloji === 'mjeshter' ? 'is-active' : '' ?>" href="<?= e(url('regjistrohu.php?lloji=mjeshter')) ?>"><i class="bi bi-person-workspace"></i> <?= e(t('Mjeshtër')) ?></a>
                </div>

                <!-- Formulari i regjistrimit -->
                <div class="hf-card hf-card-pad p-md-5">
                    <?php foreach ($errors as $err): ?>
                        <div class="alert hf-alert hf-alert-danger" role="alert"><i class="bi bi-exclamation-octagon me-1"></i><?= e(td($err)) ?></div>
                    <?php endforeach; ?>

                    <form method="post" action="<?= e(url('regjistrohu.php?lloji=' . $lloji)) ?>" enctype="multipart/form-data" novalidate>
                        <?= Security::csrfField() ?>
                        <input type="hidden" name="lloji" value="<?= e($lloji) ?>">

                        <h2 class="h5 mb-3"><i class="bi bi-person-vcard text-teal"></i> <?= e(t('Të dhënat personale')) ?></h2>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label" for="emri"><?= e(t('Emri *')) ?></label>
                                <input class="form-control" id="emri" name="emri" maxlength="60" required value="<?= e($old['emri'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="mbiemri"><?= e(t('Mbiemri *')) ?></label>
                                <input class="form-control" id="mbiemri" name="mbiemri" maxlength="60" required value="<?= e($old['mbiemri'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="email"><?= e(t('Email *')) ?></label>
                                <input class="form-control" type="email" id="email" name="email" required value="<?= e($old['email'] ?? '') ?>" autocomplete="email">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="telefoni"><?= e(t('Telefoni')) ?></label>
                                <input class="form-control" id="telefoni" name="telefoni" placeholder="+383 44 000 000" value="<?= e($old['telefoni'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="qyteti"><?= e(t('Qyteti *')) ?></label>
                                <select class="form-select" id="qyteti" name="qyteti" required>
                                    <option value=""><?= e(t('Zgjidhni qytetin')) ?></option>
                                    <?php foreach ($cities as $city): ?>
                                        <option value="<?= e($city) ?>" <?= ($old['qyteti'] ?? '') === $city ? 'selected' : '' ?>><?= e($city) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="fjalekalimi"><?= e(t('Fjalëkalimi *')) ?></label>
                                <input class="form-control" type="password" id="fjalekalimi" name="fjalekalimi" required autocomplete="new-password">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="konfirmo"><?= e(t('Konfirmo *')) ?></label>
                                <input class="form-control" type="password" id="konfirmo" name="konfirmo" required autocomplete="new-password">
                            </div>
                            <div class="col-12"><p class="form-text mb-0"><?= e(t('Fjalëkalimi duhet të ketë të paktën 8 karaktere, me shkronja dhe numra.')) ?></p></div>
                        </div>

                        <?php if ($lloji === 'mjeshter'): ?>
                            <h2 class="h5 mb-3"><i class="bi bi-tools text-teal"></i> <?= e(t('Të dhënat profesionale')) ?></h2>
                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <label class="form-label" for="kategoria"><?= e(t('Kategoria kryesore *')) ?></label>
                                    <select class="form-select" id="kategoria" name="kategoria" required>
                                        <option value=""><?= e(t('Zgjidhni kategorinë')) ?></option>
                                        <?php foreach ($categories as $cat): ?>
                                            <option value="<?= (int) $cat['ID_Kategoria'] ?>" <?= (int) ($old['kategoria'] ?? 0) === (int) $cat['ID_Kategoria'] ? 'selected' : '' ?>><?= e(td($cat['Emri'])) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="profesioni"><?= e(t('Profesioni *')) ?></label>
                                    <input class="form-control" id="profesioni" name="profesioni" maxlength="120" placeholder="<?= e(t('P.sh. Elektricist i licencuar')) ?>" required value="<?= e($old['profesioni'] ?? '') ?>">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="pervoja"><?= e(t('Vite përvojë *')) ?></label>
                                    <input class="form-control" type="number" min="0" max="60" id="pervoja" name="pervoja" required value="<?= e((string) ($old['pervoja'] ?? '')) ?>">
                                </div>
                                <div class="col-md-8">
                                    <label class="form-label" for="adresa"><?= e(t('Adresa e punës *')) ?></label>
                                    <input class="form-control" id="adresa" name="adresa" maxlength="255" required value="<?= e($old['adresa'] ?? '') ?>">
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="biografia"><?= e(t('Biografia profesionale *')) ?></label>
                                    <textarea class="form-control" id="biografia" name="biografia" rows="4" maxlength="1000" required placeholder="<?= e(t('Përshkruani përvojën, certifikimet dhe llojet e punëve që kryeni.')) ?>"><?= e($old['biografia'] ?? '') ?></textarea>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="sherbimi_titulli"><?= e(t('Shërbimi kryesor *')) ?></label>
                                    <input class="form-control" id="sherbimi_titulli" name="sherbimi_titulli" maxlength="150" required placeholder="<?= e(t('P.sh. Riparim i rrjedhjes')) ?>" value="<?= e($old['sherbimi_titulli'] ?? '') ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="cmimi"><?= e(t('Çmimi bazë (€) *')) ?></label>
                                    <input class="form-control" type="number" min="1" max="5000" step="0.5" id="cmimi" name="cmimi" required value="<?= e((string) ($old['cmimi'] ?? '')) ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="foto"><?= e(t('Foto profili (JPG/PNG/WEBP, max 2 MB)')) ?></label>
                                    <input class="form-control" type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp" data-preview="fotoPreview">
                                    <img id="fotoPreview" class="hf-upload-preview mt-2" style="max-width:140px" src="<?= e(url('assets/images/fallback-craftsman.svg')) ?>" alt="<?= e(t('Parapamja e fotos së profilit')) ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="portofoli"><?= e(t('Foto e punës (portofol)')) ?></label>
                                    <input class="form-control" type="file" id="portofoli" name="portofoli" accept="image/jpeg,image/png,image/webp" data-preview="portPreview">
                                    <img id="portPreview" class="hf-upload-preview mt-2" style="max-width:140px" src="<?= e(url('assets/images/fallback-service.svg')) ?>" alt="<?= e(t('Parapamja e fotos së portofolit')) ?>">
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="form-check mb-4">
                            <input class="form-check-input" type="checkbox" id="kushtet" name="kushtet" value="1" required>
                            <label class="form-check-label" for="kushtet"><?= e(t('Pranoj kushtet e përdorimit dhe politikën e privatësisë së HOMEFIX.')) ?></label>
                        </div>
                        <button class="btn btn-hf-primary btn-lg w-100" type="submit"><i class="bi bi-check2-circle"></i> <?= e($lloji === 'mjeshter' ? t('Krijo llogarinë e mjeshtrit') : t('Krijo llogarinë time')) ?></button>
                        <p class="text-center mt-3 mb-0 text-secondary"><?= e(t('Keni llogari?')) ?> <a class="fw-bold" href="<?= e(url('kycu.php')) ?>"><?= e(t('Kyçuni')) ?></a></p>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include ROOT_PATH . '/includes/footer.php';
