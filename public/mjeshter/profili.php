<?php
declare(strict_types=1);

/**
 * HOMEFIX - Profili profesional i mjeshtrit: të dhënat, fotoja, kopertina dhe portofoli.
 */
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

Auth::requireRole(Auth::ROLE_CRAFTSMAN);
$userId = (int) Auth::id();
// Faqja punon mbi profilin profesional të mjeshtrit të kyçur
$profile = Craftsmen::profileByUserId($userId);
if ($profile === null) {
    abortWith(404, t('Profili juaj profesional nuk u gjet.'));
}
$cid = (int) $profile['ID_Mjeshtri'];
$cities = allCities();
$categories = Craftsmen::categories(false);
$pageTitle = t('Profili profesional');
$layout = 'panel';

// Veprimet POST: profile, foto, cover, galeria, galeria_fshi
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'profile') {
            $d = postData([
                'emri' => FILTER_DEFAULT, 'mbiemri' => FILTER_DEFAULT, 'telefoni' => FILTER_DEFAULT, 'qyteti' => FILTER_DEFAULT,
                'profesioni' => FILTER_DEFAULT, 'adresa' => FILTER_DEFAULT, 'biografia' => FILTER_DEFAULT,
                'kategoria' => ['filter' => FILTER_VALIDATE_INT], 'pervoja' => ['filter' => FILTER_VALIDATE_INT],
            ]);
            $v = (new Validator())
                ->required('emri', $d['emri'] ?? '', 'Emri')->required('mbiemri', $d['mbiemri'] ?? '', 'Mbiemri')
                ->phone('telefoni', $d['telefoni'] ?? '')
                ->inList('qyteti', $d['qyteti'] ?? '', $cities, 'Qyteti')
                ->inList('kategoria', $d['kategoria'] ?? null, array_map(static fn($c) => (int) $c['ID_Kategoria'], $categories), 'Kategoria')
                ->required('profesioni', $d['profesioni'] ?? '', 'Profesioni')->length('profesioni', $d['profesioni'] ?? '', 'Profesioni', 3, 120)
                ->number('pervoja', $d['pervoja'] ?? null, 'Përvoja', 0, 60)
                ->required('adresa', $d['adresa'] ?? '', 'Adresa')
                ->required('biografia', $d['biografia'] ?? '', 'Biografia')->length('biografia', $d['biografia'] ?? '', 'Biografia', 20, 1000);
            if (!$v->passes()) {
                throw new AppException($v->first());
            }
            $d['pervoja'] = (int) $d['pervoja'];
            $d['kategoria'] = (int) $d['kategoria'];
            Craftsmen::saveProfile($userId, $cid, $d);
            // Emri në sesion përditësohet që header-i ta shfaqë menjëherë
            $_SESSION['user']['emri'] = $d['emri'];
            $_SESSION['user']['mbiemri'] = $d['mbiemri'];
            flash('success', 'Profili profesional u përditësua.');
        } elseif ($action === 'foto' || $action === 'cover') {
            $isCover = $action === 'cover';
            $path = Upload::image($isCover ? 'cover' : 'foto', 'profiles', $isCover ? 'kopertina' : 'profil');
            if ($path === null) {
                throw new AppException(t('Zgjidhni një skedar imazhi për ta ngarkuar.'));
            }
            // Fotoja e vjetër fshihet vetëm pasi të ruhet e reja
            $old = Craftsmen::setImage($cid, $isCover ? 'Cover' : 'Foto', $path);
            Upload::deleteUpload($old);
            if (!$isCover) {
                $_SESSION['user']['avatar'] = $path;
            }
            flash('success', $isCover ? t('Kopertina u ndryshua.') : t('Fotoja e profilit u ndryshua.'));
        } elseif ($action === 'galeria') {
            $titulli = trim((string) ($_POST['titulli'] ?? ''));
            $pershkrimi = trim((string) ($_POST['pershkrimi'] ?? ''));
            if (mb_strlen($titulli) < 3 || mb_strlen($titulli) > 150) {
                throw new AppException(t('Titulli i punës duhet të ketë 3–150 karaktere.'));
            }
            $path = Upload::image('imazhi', 'portfolio', 'portofol');
            if ($path === null) {
                throw new AppException(t('Zgjidhni një foto për portofolin.'));
            }
            try {
                Craftsmen::addGallery($cid, $titulli, mb_substr($pershkrimi, 0, 255), $path);
            } catch (AppException $inner) {
                // Ruajtja në DB dështoi: fshihet skedari i ngarkuar
                Upload::deleteUpload($path);
                throw $inner;
            }
            flash('success', 'Fotoja u shtua në portofol.');
        } elseif ($action === 'galeria_fshi') {
            Craftsmen::deleteGallery($cid, (int) ($_POST['id'] ?? 0));
            flash('success', 'Fotoja u fshi nga portofoli.');
        } else {
            throw new AppException(t('Veprimi nuk njihet.'));
        }
    } catch (AppException $e) {
        flash('danger', $e->getMessage());
    }
    redirect('mjeshter/profili.php' . ($action === 'galeria' || $action === 'galeria_fshi' ? '#galeria' : ''));
}

$gallery = Craftsmen::gallery($cid);

include ROOT_PATH . '/includes/header.php';
?>

<!-- Kopertina -->
<div class="hf-profile-cover rounded-4 mb-4" style="height:200px">
    <img src="<?= e(imageSrc($profile['Cover'], HF_FALLBACK_SERVICE)) ?>" alt="<?= e(t('Kopertina e profilit tuaj')) ?>">
    <div class="position-absolute bottom-0 end-0 m-3" style="z-index:3">
        <form method="post" enctype="multipart/form-data" action="<?= e(url('mjeshter/profili.php')) ?>" class="d-flex gap-2 align-items-center">
            <?= Security::csrfField() ?>
            <input type="hidden" name="action" value="cover">
            <input class="form-control form-control-sm" type="file" name="cover" accept="image/jpeg,image/png,image/webp" required style="max-width:240px">
            <button class="btn btn-sm btn-light fw-bold"><i class="bi bi-image"></i> <?= e(t('Ndrysho kopertinën')) ?></button>
        </form>
    </div>
</div>

<div class="row g-4">
    <!-- Fotoja dhe përmbledhja e profilit -->
    <div class="col-xl-4">
        <div class="hf-card hf-card-pad text-center mb-4">
            <img id="profilePreview" class="hf-upload-preview mx-auto" style="max-width:220px" src="<?= e(imageSrc($profile['Foto'], HF_FALLBACK_CRAFTSMAN)) ?>" alt="<?= e(t('Foto e profilit tuaj')) ?>">
            <form method="post" enctype="multipart/form-data" action="<?= e(url('mjeshter/profili.php')) ?>" class="mt-3">
                <?= Security::csrfField() ?>
                <input type="hidden" name="action" value="foto">
                <input class="form-control mb-2" type="file" id="fotoInput" name="foto" accept="image/jpeg,image/png,image/webp" data-preview="profilePreview" required>
                <small class="form-text d-block mb-2"><?= e(t('JPG, PNG ose WEBP · maks. 2 MB')) ?></small>
                <button class="btn btn-hf-outline w-100"><i class="bi bi-camera"></i> <?= e(t('Ngarko foton')) ?></button>
            </form>
            <hr>
            <div class="text-start small">
                <div class="d-flex justify-content-between py-1"><span class="text-secondary"><?= e(t('Statusi i verifikimit')) ?></span><?= (int) $profile['Verifikuar'] ? '<span class="text-success fw-bold">' . e(t('I verifikuar')) . '</span>' : '<span class="text-warning fw-bold">' . e(t('Në pritje')) . '</span>' ?></div>
                <div class="d-flex justify-content-between py-1"><span class="text-secondary"><?= e(t('Aprovimi')) ?></span><strong><?= e(approvalLabel((string) $profile['StatusiAprovimit'])) ?></strong></div>
                <div class="d-flex justify-content-between py-1"><span class="text-secondary"><?= e(t('Vlerësimi')) ?></span><strong><?= e(decimal((float) $profile['VleresimiMesatar'])) ?> / 5</strong></div>
            </div>
        </div>
    </div>

    <div class="col-xl-8">
        <!-- Të dhënat profesionale -->
        <div class="hf-card hf-card-pad mb-4">
            <h2 class="h5 mb-3"><i class="bi bi-person-badge text-teal"></i> <?= e(t('Të dhënat profesionale')) ?></h2>
            <form method="post" action="<?= e(url('mjeshter/profili.php')) ?>" class="row g-3" novalidate>
                <?= Security::csrfField() ?>
                <input type="hidden" name="action" value="profile">
                <div class="col-md-6"><label class="form-label" for="pEmri"><?= e(t('Emri')) ?></label><input class="form-control" id="pEmri" name="emri" required value="<?= e($profile['Emri']) ?>"></div>
                <div class="col-md-6"><label class="form-label" for="pMbiemri"><?= e(t('Mbiemri')) ?></label><input class="form-control" id="pMbiemri" name="mbiemri" required value="<?= e($profile['Mbiemri']) ?>"></div>
                <div class="col-md-6"><label class="form-label" for="pTel"><?= e(t('Telefoni')) ?></label><input class="form-control" id="pTel" name="telefoni" value="<?= e((string) $profile['Telefoni']) ?>"></div>
                <div class="col-md-6">
                    <label class="form-label" for="pQyteti"><?= e(t('Qyteti')) ?></label>
                    <select class="form-select" id="pQyteti" name="qyteti"><?php foreach ($cities as $c): ?><option <?= $profile['Qyteti'] === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="pKat"><?= e(t('Kategoria kryesore')) ?></label>
                    <select class="form-select" id="pKat" name="kategoria"><?php foreach ($categories as $c): ?><option value="<?= (int) $c['ID_Kategoria'] ?>" <?= (int) $profile['ID_Kategoria'] === (int) $c['ID_Kategoria'] ? 'selected' : '' ?>><?= e(td($c['Emri'])) ?></option><?php endforeach; ?></select>
                </div>
                <div class="col-md-6"><label class="form-label" for="pProf"><?= e(t('Profesioni')) ?></label><input class="form-control" id="pProf" name="profesioni" maxlength="120" required value="<?= e($profile['Profesioni']) ?>"></div>
                <div class="col-md-4"><label class="form-label" for="pPerv"><?= e(t('Vite përvojë')) ?></label><input class="form-control" type="number" min="0" max="60" id="pPerv" name="pervoja" required value="<?= (int) $profile['PervojaVite'] ?>"></div>
                <div class="col-md-8"><label class="form-label" for="pAdr"><?= e(t('Adresa e punës')) ?></label><input class="form-control" id="pAdr" name="adresa" maxlength="255" value="<?= e((string) $profile['Adresa']) ?>"></div>
                <div class="col-12"><label class="form-label" for="pBio"><?= e(t('Biografia')) ?></label><textarea class="form-control" id="pBio" name="biografia" rows="5" minlength="20" maxlength="1000" required><?= e((string) $profile['Biografia']) ?></textarea></div>
                <div class="col-12"><button class="btn btn-hf-primary" type="submit"><i class="bi bi-check2"></i> <?= e(t('Ruaj profilin')) ?></button> <a class="btn btn-hf-outline" href="<?= e(url('mjeshter/sherbimet.php')) ?>"><?= e(t('Menaxho shërbimet e mia')) ?></a></div>
            </form>
        </div>

        <!-- Portofoli -->
        <div class="hf-card hf-card-pad" id="galeria">
            <h2 class="h5 mb-3"><i class="bi bi-images text-teal"></i> <?= e(t('Galeria e punëve')) ?></h2>
            <form method="post" enctype="multipart/form-data" action="<?= e(url('mjeshter/profili.php')) ?>" class="row g-2 align-items-end mb-4">
                <?= Security::csrfField() ?>
                <input type="hidden" name="action" value="galeria">
                <div class="col-md-4"><label class="form-label" for="gTitulli"><?= e(t('Titulli')) ?></label><input class="form-control" id="gTitulli" name="titulli" maxlength="150" required placeholder="<?= e(t('P.sh. Banjë e renovuar')) ?>"></div>
                <div class="col-md-4"><label class="form-label" for="gPer"><?= e(t('Përshkrimi')) ?></label><input class="form-control" id="gPer" name="pershkrimi" maxlength="255"></div>
                <div class="col-md-3"><label class="form-label" for="gImg"><?= e(t('Foto')) ?></label><input class="form-control" type="file" id="gImg" name="imazhi" accept="image/jpeg,image/png,image/webp" required></div>
                <div class="col-md-1"><button class="btn btn-hf-primary w-100" title="<?= e(t('Shto')) ?>"><i class="bi bi-plus-lg"></i></button></div>
            </form>
            <?php if ($gallery === []): ?>
                <p class="text-secondary mb-0"><?= e(t('Portofoli është bosh. Shtoni foto të punëve tuaja të kryera.')) ?></p>
            <?php else: ?>
                <div class="hf-gallery">
                    <?php foreach ($gallery as $g): ?>
                        <figure>
                            <img loading="lazy" src="<?= e(imageSrc($g['Skedari'], HF_FALLBACK_SERVICE)) ?>" alt="<?= e(td((string) $g['Titulli'])) ?>">
                            <figcaption><?= e(td((string) $g['Titulli'])) ?></figcaption>
                            <form method="post" action="<?= e(url('mjeshter/profili.php')) ?>" class="position-absolute top-0 end-0 m-2" style="z-index:2">
                                <?= Security::csrfField() ?>
                                <input type="hidden" name="action" value="galeria_fshi">
                                <input type="hidden" name="id" value="<?= (int) $g['ID_Galeria'] ?>">
                                <button class="btn btn-sm btn-light" data-confirm="<?= e(t('Fshi këtë foto nga portofoli?')) ?>" title="<?= e(t('Fshi')) ?>"><i class="bi bi-trash text-danger"></i></button>
                            </form>
                        </figure>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include ROOT_PATH . '/includes/footer.php';
