<?php
declare(strict_types=1);

/**
 * HOMEFIX - Header i përbashkët (include).
 * Variablat e pritura: $pageTitle (string, i përkthyer), $layout ('public' | 'panel'), $extraHead (opsionale).
 * Variablat e brendshme përdorin prefiksin $_hf për të mos mbishkruar variablat e faqes.
 */
$pageTitle = $pageTitle ?? 'HOMEFIX';
$layout = $layout ?? 'public';
$extraHead = $extraHead ?? '';
// Përdoruesi, roli dhe mesazhet flash
$_hfUser = Auth::user();
$_hfRole = Auth::role();
$_hfFlashes = getFlashes();
$_hfFlashClass = static fn(string $type): string => match ($type) {
    'success' => 'success', 'danger', 'error' => 'danger', 'warning' => 'warning', default => 'info',
};
$_hfPanelName = match ($_hfRole) {
    Auth::ROLE_ADMIN => t('Administrator'),
    Auth::ROLE_CRAFTSMAN => t('Mjeshtër'),
    Auth::ROLE_CLIENT => t('Klient'),
    default => '',
};
// Butoni i ndërrimit të gjuhës
$_hfOtherLang = Language::isEnglish() ? 'sq' : 'en';
$_hfSwitchLabel = Language::isEnglish() ? 'Shqip' : 'English';
$_hfSwitchAria = Language::isEnglish() ? 'Kalo në shqip' : 'Switch to English';
?>
<!doctype html>
<html lang="<?= e(Language::current()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= e(t('HOMEFIX – Çdo riparim fillon me mjeshtrin e duhur. Gjeni elektricistë, hidraulikë, piktorë dhe mjeshtra të verifikuar.')) ?>">
    <meta name="csrf-token" content="<?= e(Security::csrfToken()) ?>">
    <title><?= e($pageTitle) ?> · HOMEFIX</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 40 40'%3E%3Crect width='40' height='40' rx='10' fill='%23153B50'/%3E%3Cpath d='M9 19.5 20 10l11 9.5' fill='none' stroke='%231B998B' stroke-width='3' stroke-linecap='round' stroke-linejoin='round'/%3E%3Cpath d='M12.5 18.5V30h15V18.5' fill='none' stroke='%23fff' stroke-width='2.4' stroke-linejoin='round'/%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Tema e errët vendoset para CSS-së, që faqja të mos pulsojë -->
    <script>try { if (localStorage.getItem('hf-theme') === 'dark') document.documentElement.dataset.theme = 'dark'; } catch (e) {}</script>
    <link href="<?= e(url('assets/css/app.css?v=' . filemtime(PUBLIC_PATH . '/assets/css/app.css'))) ?>" rel="stylesheet">
    <?= $extraHead ?>
</head>
<body class="hf-body layout-<?= e($layout) ?>">
<!-- Vendi i njoftimeve të shkurtra (toast) nga app.js -->
<div id="hfToasts" class="position-fixed top-0 end-0 p-3" style="z-index:1100;max-width:380px"></div>

<?php if ($layout === 'public'): ?>
<!-- ============ FAQET PUBLIKE: MENUJA KRYESORE ============ -->
<header class="sticky-top" style="z-index:1030">
    <nav class="hf-navbar navbar navbar-expand-lg" aria-label="<?= e(t('Menuja kryesore')) ?>">
        <div class="container-xxl">
            <?= logo() ?>
            <div class="collapse navbar-collapse" id="hfMainNav">
                <ul class="navbar-nav mx-auto hf-nav-list align-items-lg-center"><?= Menu::renderPublic() ?></ul>
            </div>
            <!-- Tema, gjuha dhe llogaria -->
            <div class="hf-nav-actions d-none d-lg-flex align-items-center gap-2">
                <button type="button" class="btn btn-hf-ghost btn-sm hf-theme-toggle" data-theme-toggle aria-label="<?= e(t('Ndrysho temën')) ?>" title="<?= e(t('Ndrysho temën')) ?>"><i class="bi bi-moon-stars" aria-hidden="true"></i></button>
                <a class="btn btn-hf-ghost btn-sm" href="<?= e(Language::switchHref()) ?>" lang="<?= e($_hfOtherLang) ?>" hreflang="<?= e($_hfOtherLang) ?>" aria-label="<?= e($_hfSwitchAria) ?>"><?= e($_hfSwitchLabel) ?></a>
                <?php if ($_hfUser): ?>
                    <?= notificationBell((int) $_hfUser['id']) ?>
                    <div class="dropdown">
                        <button class="btn btn-hf-ghost d-flex align-items-center gap-2 px-2" data-bs-toggle="dropdown" aria-expanded="false">
                            <?= avatar((string) $_hfUser['emri'] . ' ' . $_hfUser['mbiemri'], $_hfUser['avatar'] ?? null, 'hf-avatar-sm') ?>
                            <span class="fw-bold small"><?= e($_hfUser['emri']) ?></span>
                            <i class="bi bi-chevron-down small text-secondary"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end hf-dropdown">
                            <li class="px-3 py-1 small text-secondary"><?= e($_hfPanelName) ?></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="<?= e(url(Auth::homePath())) ?>"><i class="bi bi-grid-1x2 me-2"></i><?= e(t('Paneli im')) ?></a></li>
                            <li><a class="dropdown-item" href="<?= e(url('mesazhet.php')) ?>"><i class="bi bi-chat-dots me-2"></i><?= e(t('Mesazhet')) ?></a></li>
                            <li><a class="dropdown-item" href="<?= e(url('cilesimet.php')) ?>"><i class="bi bi-gear me-2"></i><?= e(t('Cilësimet')) ?></a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="<?= e(url('dil.php')) ?>"><i class="bi bi-box-arrow-right me-2"></i><?= e(t('Dil')) ?></a></li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a class="btn btn-hf-ghost" href="<?= e(url('kycu.php')) ?>"><?= e(t('Kyçu')) ?></a>
                    <a class="btn btn-hf-primary" href="<?= e(url('regjistrohu.php')) ?>"><?= e(t('Regjistrohu')) ?></a>
                <?php endif; ?>
            </div>
            <button class="btn hf-burger d-lg-none ms-auto" type="button" data-bs-toggle="offcanvas" data-bs-target="#hfOffcanvas" aria-controls="hfOffcanvas" aria-label="<?= e(t('Hap menunë')) ?>">
                <i class="bi bi-list fs-4"></i>
            </button>
        </div>
    </nav>
</header>

<!-- Menuja mobile -->
<div class="offcanvas offcanvas-end hf-offcanvas" tabindex="-1" id="hfOffcanvas" aria-labelledby="hfOffcanvasLabel">
    <div class="offcanvas-header border-bottom">
        <h2 class="offcanvas-title h5 mb-0" id="hfOffcanvasLabel"><?= logo() ?></h2>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="<?= e(t('Mbyll')) ?>"></button>
    </div>
    <div class="offcanvas-body">
        <?= Menu::renderMobile() ?>
        <hr>
        <a class="btn btn-hf-outline w-100 mb-2" href="<?= e(Language::switchHref()) ?>" lang="<?= e($_hfOtherLang) ?>" hreflang="<?= e($_hfOtherLang) ?>" aria-label="<?= e($_hfSwitchAria) ?>"><?= e($_hfSwitchLabel) ?></a>
        <button type="button" class="btn btn-hf-outline w-100 mb-2 hf-theme-toggle" data-theme-toggle aria-label="<?= e(t('Ndrysho temën')) ?>"><i class="bi bi-moon-stars me-2" aria-hidden="true"></i><?= e(t('Tema e errët')) ?></button>
        <?php if ($_hfUser): ?>
            <a class="btn btn-hf-primary w-100 mb-2" href="<?= e(url(Auth::homePath())) ?>"><i class="bi bi-grid-1x2 me-1"></i> <?= e(t('Paneli im')) ?></a>
            <a class="btn btn-hf-outline w-100 mb-2" href="<?= e(url('mesazhet.php')) ?>"><i class="bi bi-chat-dots me-1"></i> <?= e(t('Mesazhet')) ?></a>
            <a class="btn btn-hf-danger w-100" href="<?= e(url('dil.php')) ?>"><i class="bi bi-box-arrow-right me-1"></i> <?= e(t('Dil')) ?></a>
        <?php else: ?>
            <a class="btn btn-hf-outline w-100 mb-2" href="<?= e(url('kycu.php')) ?>"><?= e(t('Kyçu')) ?></a>
            <a class="btn btn-hf-primary w-100" href="<?= e(url('regjistrohu.php')) ?>"><?= e(t('Regjistrohu')) ?></a>
        <?php endif; ?>
    </div>
</div>

<!-- Përmbajtja e faqes (mbyllet te footer.php) -->
<main id="permbajtja">
    <?php if ($_hfFlashes !== []): ?>
    <div class="container-xxl pt-3">
        <?php foreach ($_hfFlashes as $_hfFlash): ?>
            <div class="alert hf-alert hf-alert-<?= e($_hfFlashClass($_hfFlash['type'])) ?> alert-dismissible fade show mb-2" role="alert">
                <?= e($_hfFlash['msg']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="<?= e(t('Mbyll')) ?>"></button>
            </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
<?php else: ?>
<!-- ============ PANELI: SIDEBAR-I DHE SHIRITI I SIPËRM ============ -->
<div class="hf-panel">
    <div class="hf-sidebar-backdrop" id="hfSidebarBackdrop" data-toggle-sidebar></div>
    <aside class="hf-sidebar" id="hfSidebar" aria-label="<?= e(t('Menuja e panelit')) ?>">
        <div class="hf-sidebar-brand d-flex align-items-center justify-content-between">
            <?= logo() ?>
            <button class="btn btn-sm btn-hf-ghost d-lg-none" type="button" data-toggle-sidebar aria-label="<?= e(t('Mbyll menunë')) ?>"><i class="bi bi-x-lg"></i></button>
        </div>
        <?php if ($_hfUser): ?>
        <div class="hf-user-chip">
            <?= avatar((string) $_hfUser['emri'] . ' ' . $_hfUser['mbiemri'], $_hfUser['avatar'] ?? null) ?>
            <div class="min-w-0">
                <strong class="text-truncate"><?= e($_hfUser['emri'] . ' ' . $_hfUser['mbiemri']) ?></strong>
                <small><?= e($_hfPanelName) ?></small>
            </div>
        </div>
        <?php endif; ?>
        <nav class="hf-side-nav">
            <?= Menu::renderSidebar((string) $_hfRole) ?>
            <a class="hf-side-link hf-logout mt-2" href="<?= e(url('dil.php')) ?>" data-confirm="<?= e(t('Jeni i sigurt që dëshironi të dilni?')) ?>"><i class="bi bi-box-arrow-right"></i><span><?= e(t('Dil')) ?></span></a>
        </nav>
        <a class="small text-secondary mt-auto pt-2 text-decoration-none" href="<?= e(url('index.php')) ?>"><i class="bi bi-arrow-left"></i> <?= e(t('Kthehu te faqja publike')) ?></a>
    </aside>
    <div class="hf-main">
        <!-- Shiriti i sipërm -->
        <header class="hf-topbar">
            <button class="hf-icon-btn hf-mobile-toggle" type="button" data-toggle-sidebar aria-label="<?= e(t('Hap menunë')) ?>"><i class="bi bi-list"></i></button>
            <div class="flex-grow-1 min-w-0">
                <div class="hf-crumb"><?= e($_hfPanelName) ?> · HOMEFIX</div>
                <h1 class="text-truncate"><?= e($pageTitle) ?></h1>
            </div>
            <button type="button" class="btn btn-hf-ghost btn-sm hf-theme-toggle" data-theme-toggle aria-label="<?= e(t('Ndrysho temën')) ?>" title="<?= e(t('Ndrysho temën')) ?>"><i class="bi bi-moon-stars" aria-hidden="true"></i></button>
            <?php if ($_hfUser): ?>
                <a class="hf-icon-btn d-none d-sm-inline-flex text-decoration-none" href="<?= e(url('index.php')) ?>" title="<?= e(t('Ballina')) ?>" aria-label="<?= e(t('Ballina')) ?>"><i class="bi bi-house"></i></a>
                <?= notificationBell((int) $_hfUser['id']) ?>
            <?php endif; ?>
            <a class="btn btn-hf-outline btn-sm" href="<?= e(Language::switchHref()) ?>" lang="<?= e($_hfOtherLang) ?>" hreflang="<?= e($_hfOtherLang) ?>" aria-label="<?= e($_hfSwitchAria) ?>"><?= e($_hfSwitchLabel) ?></a>
        </header>
        <!-- Përmbajtja e faqes (mbyllet te footer.php) -->
        <div class="hf-content">
            <?php foreach ($_hfFlashes as $_hfFlash): ?>
                <div class="alert hf-alert hf-alert-<?= e($_hfFlashClass($_hfFlash['type'])) ?> alert-dismissible fade show" role="alert">
                    <?= e($_hfFlash['msg']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="<?= e(t('Mbyll')) ?>"></button>
                </div>
            <?php endforeach; ?>
<?php endif; ?>
