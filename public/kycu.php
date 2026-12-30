<?php
declare(strict_types=1);

/**
 * HOMEFIX - Kyçja me email dhe fjalëkalim, me opsionin "Më mbaj të kyçur".
 */
require_once dirname(__DIR__) . '/config/bootstrap.php';

// Përdoruesi i kyçur dërgohet direkt te paneli i vet
if (Auth::check()) {
    redirect(Auth::homePath());
}

$pageTitle = t('Kyçu');
$errors = [];
$email = '';

// Ridrejtimi pas kyçjes lejohet vetëm brenda aplikacionit (parandalon open-redirect)
$appBase = rtrim((string) url(''), '/');
$requested = (string) (filter_input(INPUT_GET, 'redirect', FILTER_UNSAFE_RAW) ?? '');
$safeRedirect = ($requested !== '' && str_starts_with($requested, $appBase . '/') && !str_contains($requested, '//')) ? $requested : '';

// Kufizimi i përpjekjeve (5 gabime → bllokim 5 minuta)
$throttle = $_SESSION['login_throttle'] ?? ['fails' => 0, 'until' => 0];
$locked = time() < (int) $throttle['until'];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['fjalekalimi'] ?? '');

    $v = (new Validator())
        ->required('email', $email, 'Email')
        ->email('email', $email)
        ->required('fjalekalimi', $password, 'Fjalëkalimi');

    if ($locked) {
        $errors[] = t('Shumë përpjekje të dështuara. Provoni përsëri pas pak minutash.');
    } elseif (!$v->passes()) {
        $errors[] = $v->first();
    } else {
        $result = Auth::attempt($email, $password);
        if ($result['ok']) {
            // Sukses: pastrohet numëruesi i gabimeve dhe hapet faqja e kërkuar
            unset($_SESSION['login_throttle']);
            if (!empty($_POST['remember'])) {
                Auth::rememberMe((int) Auth::id());
            }
            flash('success', t('Mirë se erdhët, {name}!', ['name' => Auth::user()['emri']]));
            redirect($safeRedirect !== '' ? $safeRedirect : Auth::homePath());
        }
        // Dështim: numërohet përpjekja; pas 5 gabimeve bllokohet për 5 minuta
        $throttle['fails'] = (int) $throttle['fails'] + 1;
        if ($throttle['fails'] >= 5) {
            $throttle = ['fails' => 0, 'until' => time() + 300];
        }
        $_SESSION['login_throttle'] = $throttle;
        $errors[] = $result['message'];
    }
}

include ROOT_PATH . '/includes/header.php';
?>

<section class="hf-auth-wrap">
    <div class="container-xxl">
        <div class="row g-4 align-items-stretch justify-content-center">
            <!-- Paneli anësor (vetëm në ekrane të mëdha) -->
            <div class="col-lg-5 d-none d-lg-block">
                <div class="hf-auth-side h-100">
                    <img src="<?= e(url('assets/images/hero-craftsman.jpg')) ?>" alt="<?= e(t('Mjeshtër duke punuar në shtëpi')) ?>">
                    <div class="hf-auth-content">
                        <?= logo(true) ?>
                        <h2 class="mt-4 mb-3"><?= e(t('Mirë se erdhët përsëri')) ?></h2>
                        <p class="mb-4"><?= e(t('Hyni në llogarinë tuaj për të menaxhuar rezervimet, mesazhet dhe profilin.')) ?></p>
                        <ul class="list-unstyled mb-0 d-grid gap-2">
                            <li><i class="bi bi-check2-circle text-info me-2"></i><?= e(t('Rezervime të ruajtura dhe të ndjekura')) ?></li>
                            <li><i class="bi bi-check2-circle text-info me-2"></i><?= e(t('Mesazhe direkte me mjeshtrat')) ?></li>
                            <li><i class="bi bi-check2-circle text-info me-2"></i><?= e(t('Njoftime për çdo ndryshim statusi')) ?></li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Formulari i kyçjes -->
            <div class="col-md-8 col-lg-5">
                <div class="hf-card hf-card-pad p-md-5">
                    <h1 class="h3 mb-1"><?= e(t('Kyçu')) ?></h1>
                    <p class="text-secondary mb-4"><?= e(t('Shkruani email-in dhe fjalëkalimin tuaj.')) ?></p>

                    <?php foreach ($errors as $err): ?>
                        <div class="alert hf-alert hf-alert-danger" role="alert"><i class="bi bi-exclamation-octagon me-1"></i><?= e(td($err)) ?></div>
                    <?php endforeach; ?>

                    <form method="post" action="<?= e(url('kycu.php') . ($safeRedirect ? '?redirect=' . rawurlencode($safeRedirect) : '')) ?>" novalidate>
                        <?= Security::csrfField() ?>
                        <div class="mb-3">
                            <label class="form-label" for="email">Email</label>
                            <input class="form-control" type="email" id="email" name="email" value="<?= e($email) ?>" placeholder="emri@shembull.al" required autocomplete="username">
                        </div>
                        <div class="mb-3">
                            <label class="form-label d-flex justify-content-between" for="fjalekalimi">
                                <span><?= e(t('Fjalëkalimi')) ?></span>
                                <button type="button" class="btn btn-link p-0 small fw-bold text-decoration-none" data-toggle-pass="fjalekalimi"><?= e(t('Shfaq')) ?></button>
                            </label>
                            <input class="form-control" type="password" id="fjalekalimi" name="fjalekalimi" required autocomplete="current-password">
                        </div>
                        <div class="form-check mb-4">
                            <input class="form-check-input" type="checkbox" id="remember" name="remember" value="1">
                            <label class="form-check-label" for="remember"><?= e(t('Më mbaj të kyçur në këtë pajisje (30 ditë)')) ?></label>
                        </div>
                        <button class="btn btn-hf-primary btn-lg w-100" type="submit" <?= $locked ? 'disabled' : '' ?>><i class="bi bi-box-arrow-in-right"></i> <?= e(t('Kyçu')) ?></button>
                    </form>

                    <p class="text-center mt-4 mb-0 text-secondary"><?= e(t('Nuk keni llogari?')) ?> <a class="fw-bold" href="<?= e(url('regjistrohu.php')) ?>"><?= e(t('Regjistrohu')) ?></a></p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include ROOT_PATH . '/includes/footer.php';
