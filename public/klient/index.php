<?php
declare(strict_types=1);

/**
 * HOMEFIX - Përmbledhja e klientit: rezervimet, të preferuarit, mesazhet dhe njoftimet.
 */
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

Auth::requireRole(Auth::ROLE_CLIENT);
$me = (int) Auth::id();
$user = Auth::user();
$pageTitle = t('Përmbledhja');
$layout = 'panel';

// Rezervimet: numrat sipas statusit dhe shuma e punëve të përfunduara
$bookings = Bookings::forClient($me);
$counts = Bookings::countByStatus($bookings);
$active = $counts['Në pritje'] + $counts['Pranuar'] + $counts['Në proces'];
$spent = 0.0;
foreach ($bookings as $b) {
    if ($b['Statusi'] === 'Përfunduar') {
        $spent += (float) $b['Cmimi'];
    }
}
// Listat e shkurtra të panelit
$recent = array_slice($bookings, 0, 5);
$favorites = array_slice(Social::favorites($me), 0, 3);
$contacts = array_slice(Social::contacts($me), 0, 4);
$notifications = Social::notifications($me, 6);
$unread = Social::unreadMessages($me);
$favIds = Social::favoriteIds($me);
// Përshëndetja sipas orës së ditës
$hour = (int) date('G');
$greeting = $hour < 12 ? t('Mirëmëngjes') : ($hour < 18 ? t('Mirëdita') : t('Mirëmbrëma'));

include ROOT_PATH . '/includes/header.php';
?>

<!-- Përshëndetja -->
<div class="hf-greet mb-4 reveal">
    <div class="row align-items-center g-3 position-relative" style="z-index:1">
        <div class="col-lg-8">
            <p class="mb-1 small text-uppercase fw-bold" style="letter-spacing:.04em;color:#8fd9cd"><?= e(formatDate(date('Y-m-d'))) ?></p>
            <h2><?= e($greeting) ?>, <?= e($user['emri']) ?>! 👋</h2>
            <p class="mt-2"><?= t('Keni {active} rezervime aktive dhe {unread} mesazhe të palexuara.', ['active' => '<strong class="text-white">' . (int) $active . '</strong>', 'unread' => '<strong class="text-white">' . (int) $unread . '</strong>']) ?></p>
        </div>
        <div class="col-lg-4 d-flex flex-wrap gap-2 justify-content-lg-end">
            <a class="btn btn-hf-accent" href="<?= e(url('kerko.php')) ?>"><i class="bi bi-search"></i> <?= e(t('Kërko mjeshtër')) ?></a>
            <a class="btn btn-outline-light" href="<?= e(url('smartmatch.php')) ?>"><i class="bi bi-stars"></i> SmartMatch</a>
        </div>
    </div>
</div>

<!-- Kartelat e statistikave -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3 reveal"><?= statCard('bi-calendar2-check', (string) count($bookings), 'Rezervime totale', '') ?></div>
    <div class="col-6 col-xl-3 reveal"><?= statCard('bi-hourglass-split', (string) $active, 'Rezervime aktive', 'orange') ?></div>
    <div class="col-6 col-xl-3 reveal"><?= statCard('bi-check2-circle', (string) $counts['Përfunduar'], 'Punë të përfunduara', 'green') ?></div>
    <div class="col-6 col-xl-3 reveal"><?= statCard('bi-wallet2', money($spent), 'Shuma e shpenzuar', 'navy') ?></div>
</div>

<!-- Statusi i rezervimeve -->
<div class="hf-card hf-card-pad mb-4 reveal">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="h5 mb-0"><?= e(t('Statusi i rezervimeve')) ?></h3>
        <a class="small fw-bold" href="<?= e(url('klient/rezervimet.php')) ?>"><?= e(t('Shiko të gjitha →')) ?></a>
    </div>
    <div class="row g-3">
        <?php
        $tones = ['Në pritje' => 'bi-hourglass', 'Pranuar' => 'bi-check2', 'Në proces' => 'bi-tools', 'Përfunduar' => 'bi-flag', 'Refuzuar' => 'bi-x-circle', 'Anuluar' => 'bi-slash-circle'];
        foreach ($tones as $st => $icon): ?>
            <div class="col-6 col-md-4 col-xl-2">
                <a class="hf-status-tile d-block text-decoration-none" href="<?= e(url('klient/rezervimet.php?statusi=' . rawurlencode($st))) ?>">
                    <i class="bi <?= e($icon) ?> text-teal fs-5"></i>
                    <div class="n mt-1"><?= (int) $counts[$st] ?></div>
                    <div class="t"><?= e(td($st)) ?></div>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="row g-4">
    <!-- Rezervimet e fundit dhe të preferuarit -->
    <div class="col-xl-7">
        <div class="hf-card hf-card-pad mb-4 reveal">
            <h3 class="h5 mb-3"><?= e(t('Rezervimet e fundit')) ?></h3>
            <?php if ($recent === []): ?>
                <?= emptyState('bi-calendar-plus', 'Nuk keni rezervime ende', 'Zgjidhni një mjeshtër dhe rezervoni shërbimin e parë.', 'kerko.php', 'Gjej mjeshtër') ?>
            <?php else: ?>
                <div class="hf-table-wrap">
                    <table class="table hf-table align-middle mb-0">
                        <thead><tr><th><?= e(t('Kodi')) ?></th><th><?= e(t('Shërbimi')) ?></th><th><?= e(t('Data')) ?></th><th><?= e(t('Statusi')) ?></th></tr></thead>
                        <tbody>
                        <?php foreach ($recent as $b): ?>
                            <tr>
                                <td class="fw-bold text-navy"><?= e($b['Kodi']) ?></td>
                                <td><?= e(td($b['Sherbimi'])) ?><div class="small text-secondary"><?= e($b['MjeshtriEmri'] . ' ' . $b['MjeshtriMbiemri']) ?></div></td>
                                <td class="text-nowrap"><?= e(formatDate($b['DataRezervimit'])) ?><div class="small text-secondary"><?= e(substr((string) $b['OraRezervimit'], 0, 5)) ?></div></td>
                                <td><?= statusBadge($b['Statusi']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <div class="hf-card hf-card-pad reveal">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h3 class="h5 mb-0"><?= e(t('Mjeshtrat e preferuar')) ?></h3>
                <a class="small fw-bold" href="<?= e(url('klient/te-preferuarit.php')) ?>"><?= e(t('Të gjithë →')) ?></a>
            </div>
            <?php if ($favorites === []): ?>
                <p class="text-secondary mb-0"><?= e(t('Ende nuk keni mjeshtra të preferuar. Klikoni zemrën te një profil për ta ruajtur.')) ?></p>
            <?php endif; ?>
            <div class="row g-3">
                <?php foreach ($favorites as $f): ?>
                    <div class="col-md-4"><?= craftsmanCard($f, $favIds, Auth::ROLE_CLIENT) ?></div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Mesazhet dhe njoftimet -->
    <div class="col-xl-5">
        <div class="hf-card hf-card-pad mb-4 reveal">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h3 class="h5 mb-0"><?= e(t('Mesazhet e fundit')) ?></h3>
                <a class="small fw-bold" href="<?= e(url('mesazhet.php')) ?>"><?= e(t('Hap të gjitha →')) ?></a>
            </div>
            <?php if ($contacts === []): ?>
                <p class="text-secondary mb-0"><?= e(t('Nuk keni biseda ende.')) ?></p>
            <?php endif; ?>
            <?php foreach ($contacts as $c): ?>
                <a class="hf-contact" href="<?= e(url('mesazhet.php?with=' . (int) $c['ID_Perdoruesi'])) ?>">
                    <?= avatar($c['Emri'] . ' ' . $c['Mbiemri']) ?>
                    <div class="flex-grow-1 min-w-0">
                        <strong class="d-block text-navy"><?= e($c['Emri'] . ' ' . $c['Mbiemri']) ?></strong>
                        <span class="preview d-block"><?= e((string) ($c['Fundit'] ?? '')) ?></span>
                    </div>
                    <?php if ((int) $c['PaLexuara'] > 0): ?><span class="hf-count"><?= (int) $c['PaLexuara'] ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="hf-card hf-card-pad reveal">
            <h3 class="h5 mb-2"><?= e(t('Njoftimet')) ?></h3>
            <?php if ($notifications === []): ?>
                <p class="text-secondary mb-0"><?= e(t('Nuk keni njoftime.')) ?></p>
            <?php endif; ?>
            <?php foreach ($notifications as $n): ?>
                <a class="hf-list-item text-decoration-none" href="<?= e(url((string) $n['Lidhja'])) ?>">
                    <span class="hf-stat-icon <?= $n['Lexuar'] ? '' : 'orange' ?>" style="width:42px;height:42px;font-size:1.05rem"><i class="bi bi-bell"></i></span>
                    <div class="flex-grow-1">
                        <strong class="d-block text-navy" style="font-size:.95rem"><?= e(td($n['Titulli'])) ?></strong>
                        <span class="hf-muted-small"><?= e(td((string) $n['Permbajtja'])) ?></span>
                        <div class="small text-secondary"><?= e(timeAgo((string) $n['KrijuarMe'])) ?></div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php include ROOT_PATH . '/includes/footer.php';
