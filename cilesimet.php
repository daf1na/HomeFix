<?php
declare(strict_types=1);

/**
 * Cilësimet e llogarisë (të gjitha rolet): profili, fjalëkalimi, preferencat (cookie) dhe sesionet.
 */
require_once __DIR__ . '/config/bootstrap.php';

Auth::requireLogin();
$me = (int) Auth::id();
$cities = allCities();
$pageTitle = 'Cilësimet';
$layout = 'panel';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'profile') {
            $d = postData(['emri' => FILTER_DEFAULT, 'mbiemri' => FILTER_DEFAULT, 'telefoni' => FILTER_DEFAULT, 'qyteti' => FILTER_DEFAULT]);
            (new Validator())
                ->required('emri', $d['emri'] ?? '', 'Emri')->length('emri', $d['emri'] ?? '', 'Emri', 2, 60)
                ->required('mbiemri', $d['mbiemri'] ?? '', 'Mbiemri')->length('mbiemri', $d['mbiemri'] ?? '', 'Mbiemri', 2, 60)
                ->phone('telefoni', $d['telefoni'] ?? '')
                ->inList('qyteti', $d['qyteti'] ?? '', $cities, 'Qyteti')
                ->passes() or throw new AppException('Të dhënat nuk janë të sakta. Kontrolloni fushat e kërkuara.');
            Social::updateAccount($me, $d);
            $_SESSION['user']['emri'] = $d['emri'];
            $_SESSION['user']['mbiemri'] = $d['mbiemri'];
            flash('success', 'Profili juaj u përditësua me sukses.');
        } elseif ($action === 'password') {
            $current = (string) ($_POST['aktuale'] ?? '');
            $new = (string) ($_POST['i_ri'] ?? '');
            $confirm = (string) ($_POST['konfirmo'] ?? '');
            $v = (new Validator())->password('i_ri', $new);
            if (!$v->passes()) {
                throw new AppException($v->first());
            }
            if ($new !== $confirm) {
                throw new AppException('Fjalëkalimi i ri dhe konfirmimi nuk përputhen.');
            }
            Social::changePassword($me, $current, $new);
            flash('success', 'Fjalëkalimi u ndryshua. Të gjitha sesionet e tjera u shkyçën.');
        } elseif ($action === 'avatar') {
            $path = Upload::image('avatar', 'profiles', 'avatar');
            if ($path === null) {
                throw new AppException('Zgjidhni një foto (JPG, PNG ose WEBP).');
            }
            $old = Social::setAvatar($me, $path);
            Upload::deleteUpload($old);
            $_SESSION['user']['avatar'] = $path;
            flash('success', 'Fotoja e profilit u përditësua.');
        } elseif ($action === 'clear_prefs') {
            Security::clearPreferences();
            flash('success', 'Preferencat e kërkimit u fshinë nga cookie-t.');
        } elseif ($action === 'logout_all') {
            Database::execute('DELETE FROM RememberTokens WHERE ID_Perdoruesi = ?', [$me]);
            flash('success', 'Të gjitha pajisjet e tjera u shkyçën nga “Më mbaj të kyçur”.');
        } else {
            throw new AppException('Veprimi nuk njihet.');
        }
    } catch (AppException $e) {
        flash('danger', $e->getMessage());
    }
    redirect('cilesimet.php' . ($action === 'password' ? '#siguria' : ($action === 'profile' ? '#profili' : '#cilesimet')));
}

$user = Social::user($me);
$prefs = Security::preferences();
$rememberCount = (int) Database::value('SELECT COUNT(*) FROM RememberTokens WHERE ID_Perdoruesi = ? AND SkadonMe > NOW()', [$me]);
$craftProfile = Auth::isRole(Auth::ROLE_CRAFTSMAN) ? Craftsmen::profileByUserId($me) : null;

$accountData = $user; // header.php rishkruan $user me të dhënat e sesionit
include __DIR__ . '/includes/header.php';
$user = $accountData;
?>

<div class="hf-page-head">
    <div>
        <h2>Cilësimet e llogarisë</h2>
        <p>Menaxhoni profilin, sigurinë dhe preferencat tuaja.</p>
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-8">
        <section class="hf-card hf-card-pad mb-4" id="profili">
            <h3 class="h5 mb-3"><i class="bi bi-person-circle text-teal"></i> Të dhënat personale</h3>
            <form method="post" action="<?= e(url('cilesimet.php')) ?>" class="row g-3" novalidate>
                <?= Security::csrfField() ?>
                <input type="hidden" name="action" value="profile">
                <div class="col-md-6">
                    <label class="form-label" for="pEmri">Emri</label>
                    <input class="form-control" id="pEmri" name="emri" maxlength="60" required value="<?= e($user['Emri']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="pMbiemri">Mbiemri</label>
                    <input class="form-control" id="pMbiemri" name="mbiemri" maxlength="60" required value="<?= e($user['Mbiemri']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="pEmail">Email (nuk ndryshohet)</label>
                    <input class="form-control" id="pEmail" value="<?= e($user['Email']) ?>" disabled>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="pTel">Telefoni</label>
                    <input class="form-control" id="pTel" name="telefoni" value="<?= e((string) $user['Telefoni']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="pQyteti">Qyteti</label>
                    <select class="form-select" id="pQyteti" name="qyteti">
                        <?php foreach ($cities as $c): ?>
                            <option value="<?= e($c) ?>" <?= $user['Qyteti'] === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Roli</label>
                    <input class="form-control" value="<?= e($user['Roli'] === 'klient' ? 'Klient' : ($user['Roli'] === 'mjeshter' ? 'Mjeshtër' : 'Administrator')) ?>" disabled>
                </div>
                <div class="col-12 d-flex flex-wrap gap-2">
                    <button class="btn btn-hf-primary" type="submit"><i class="bi bi-check2"></i> Ruaj ndryshimet</button>
                    <?php if ($craftProfile): ?>
                        <a class="btn btn-hf-outline" href="<?= e(url('mjeshter/profili.php')) ?>"><i class="bi bi-person-badge"></i> Përditëso profilin profesional</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <section class="hf-card hf-card-pad mb-4" id="siguria">
            <h3 class="h5 mb-3"><i class="bi bi-shield-lock text-teal"></i> Siguria e llogarisë</h3>
            <form method="post" action="<?= e(url('cilesimet.php')) ?>" class="row g-3" novalidate>
                <?= Security::csrfField() ?>
                <input type="hidden" name="action" value="password">
                <div class="col-md-4">
                    <label class="form-label" for="sAktuale">Fjalëkalimi aktual</label>
                    <input class="form-control" type="password" id="sAktuale" name="aktuale" required autocomplete="current-password">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="sIRi">Fjalëkalimi i ri</label>
                    <input class="form-control" type="password" id="sIRi" name="i_ri" required autocomplete="new-password">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="sKonf">Konfirmo fjalëkalimin</label>
                    <input class="form-control" type="password" id="sKonf" name="konfirmo" required autocomplete="new-password">
                </div>
                <div class="col-12"><button class="btn btn-hf-navy" type="submit"><i class="bi bi-key"></i> Ndrysho fjalëkalimin</button></div>
            </form>
        </section>
    </div>

    <div class="col-xl-4">
        <section class="hf-card hf-card-pad mb-4 text-center">
            <h3 class="h5 mb-3 text-start"><i class="bi bi-camera text-teal"></i> Fotoja e profilit</h3>
            <img id="avatarPreview" class="hf-upload-preview mx-auto mb-3" style="max-width:130px;border-radius:50%" src="<?= e(imageSrc($user['Avatari'] ?? null, HF_FALLBACK_CRAFTSMAN)) ?>" alt="Fotoja e profilit">
            <form method="post" enctype="multipart/form-data" action="<?= e(url('cilesimet.php')) ?>">
                <?= Security::csrfField() ?>
                <input type="hidden" name="action" value="avatar">
                <input class="form-control form-control-sm mb-2" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" data-preview="avatarPreview" required>
                <button class="btn btn-hf-outline btn-sm w-100" type="submit"><i class="bi bi-upload"></i> Ngarko foton</button>
            </form>
        </section>
        <section class="hf-card hf-card-pad mb-4" id="cilesimet">
            <h3 class="h5 mb-3"><i class="bi bi-cookie text-teal"></i> Preferencat e kërkimit</h3>
            <p class="small text-secondary">Ruhen si cookie e enkriptuar (AES-256-GCM) dhe nuk përmbajnë të dhëna personale.</p>
            <dl class="row small mb-3">
                <dt class="col-5">Qyteti i preferuar</dt><dd class="col-7"><?= e((string) ($prefs['qyteti'] ?? '—')) ?></dd>
                <dt class="col-5">Kategoria</dt><dd class="col-7"><?= e((string) ($prefs['kategoria'] ?? '—')) ?></dd>
                <dt class="col-5">Renditja</dt><dd class="col-7"><?= e((string) ($prefs['renditja'] ?? '—')) ?></dd>
            </dl>
            <form method="post" action="<?= e(url('cilesimet.php')) ?>">
                <?= Security::csrfField() ?>
                <input type="hidden" name="action" value="clear_prefs">
                <button class="btn btn-hf-outline btn-sm" type="submit" data-confirm="Fshi preferencat e ruajtura?">Fshi preferencat</button>
            </form>
        </section>

        <section class="hf-card hf-card-pad">
            <h3 class="h5 mb-3"><i class="bi bi-device-ssd text-teal"></i> Sesionet e kyçura</h3>
            <p class="small text-secondary">Keni <strong><?= $rememberCount ?></strong> pajisje me “Më mbaj të kyçur”. Sesioni skadon automatikisht pas inaktivitetit.</p>
            <form method="post" action="<?= e(url('cilesimet.php')) ?>">
                <?= Security::csrfField() ?>
                <input type="hidden" name="action" value="logout_all">
                <button class="btn btn-hf-danger btn-sm" type="submit" data-confirm="Shkyç të gjitha pajisjet e tjera?"><i class="bi bi-door-closed"></i> Shkyç pajisjet e tjera</button>
            </form>
        </section>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php';
