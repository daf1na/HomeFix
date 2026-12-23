<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';

Auth::requireRole(Auth::ROLE_CLIENT);
$me = (int) Auth::id();
$user = Auth::user();
$pageTitle = 'Përmbledhja';
$layout = 'panel';

$bookings = Bookings::forClient($me);
$counts = Bookings::countByStatus($bookings);
$active = $counts['Në pritje'] + $counts['Pranuar'] + $counts['Në proces'];
$spent = 0.0;
foreach ($bookings as $b) {
    if ($b['Statusi'] === 'Përfunduar') {
        $spent += (float) $b['Cmimi'];
    }
}
$recent = array_slice($bookings, 0, 5);
$favorites = array_slice(Social::favorites($me), 0, 3);
$contacts = array_slice(Social::contacts($me), 0, 4);
$notifications = Social::notifications($me, 6);
$unread = Social::unreadMessages($me);
$favIds = Social::favoriteIds($me);
$hour = (int) date('G');
$greeting = $hour < 12 ? 'Mirëmëngjes' : ($hour < 18 ? 'Mirëdita' : 'Mirëmbrëma');

include __DIR__ . '/../includes/header.php';
?>

<div class="hf-greet mb-4 reveal">
    <div class="row align-items-center g-3 position-relative" style="z-index:1">
        <div class="col-lg-8">
            <p class="mb-1 small text-uppercase fw-bold" style="letter-spacing:.04em;color:#8fd9cd"><?= e(formatDateSq(date('Y-m-d'))) ?></p>
            <h2><?= e($greeting) ?>, <?= e($user['emri']) ?>! 👋</h2>
            <p class="mt-2">Keni <strong class="text-white"><?= $active ?></strong> rezervime aktive dhe <strong class="text-white"><?= $unread ?></strong> mesazhe të palexuara.</p>
        </div>
        <div class="col-lg-4 d-flex flex-wrap gap-2 justify-content-lg-end">
            <a class="btn btn-hf-accent" href="<?= e(url('kerko.php')) ?>"><i class="bi bi-search"></i> Kërko mjeshtër</a>
            <a class="btn btn-outline-light" href="<?= e(url('smartmatch.php')) ?>"><i class="bi bi-stars"></i> SmartMatch</a>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3 reveal"><?= statCard('bi-calendar2-check', (string) count($bookings), 'Rezervime totale', '') ?></div>
    <div class="col-6 col-xl-3 reveal"><?= statCard('bi-hourglass-split', (string) $active, 'Rezervime aktive', 'orange') ?></div>
    <div class="col-6 col-xl-3 reveal"><?= statCard('bi-check2-circle', (string) $counts['Përfunduar'], 'Punë të përfunduara', 'green') ?></div>
    <div class="col-6 col-xl-3 reveal"><?= statCard('bi-wallet2', money($spent), 'Shuma e shpenzuar', 'navy') ?></div>
</div>

<div class="hf-card hf-card-pad mb-4 reveal">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="h5 mb-0">Statusi i rezervimeve</h3>
        <a class="small fw-bold" href="<?= e(url('klient/rezervimet.php')) ?>">Shiko të gjitha →</a>
    </div>
    <div class="row g-3">
        <?php
        $tones = ['Në pritje' => 'bi-hourglass', 'Pranuar' => 'bi-check2', 'Në proces' => 'bi-tools', 'Përfunduar' => 'bi-flag', 'Refuzuar' => 'bi-x-circle', 'Anuluar' => 'bi-slash-circle'];
        foreach ($tones as $st => $icon): ?>
            <div class="col-6 col-md-4 col-xl-2">
                <a class="hf-status-tile d-block text-decoration-none" href="<?= e(url('klient/rezervimet.php?statusi=' . rawurlencode($st))) ?>">
                    <i class="bi <?= e($icon) ?> text-teal fs-5"></i>
                    <div class="n mt-1"><?= (int) $counts[$st] ?></div>
                    <div class="t"><?= e($st) ?></div>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-7">
        <div class="hf-card hf-card-pad mb-4 reveal">
            <h3 class="h5 mb-3">Rezervimet e fundit</h3>
            <?php if ($recent === []): ?>
                <?= emptyState('bi-calendar-plus', 'Nuk keni rezervime ende', 'Zgjidhni një mjeshtër dhe rezervoni shërbimin e parë.', 'kerko.php', 'Gjej mjeshtër') ?>
            <?php else: ?>
                <div class="hf-table-wrap">
                    <table class="table hf-table align-middle mb-0">
                        <thead><tr><th>Kodi</th><th>Shërbimi</th><th>Data</th><th>Statusi</th></tr></thead>
                        <tbody>
                        <?php foreach ($recent as $b): ?>
                            <tr>
                                <td class="fw-bold text-navy"><?= e($b['Kodi']) ?></td>
                                <td><?= e($b['Sherbimi']) ?><div class="small text-secondary"><?= e($b['MjeshtriEmri'] . ' ' . $b['MjeshtriMbiemri']) ?></div></td>
                                <td class="text-nowrap"><?= e(formatDateSq($b['DataRezervimit'])) ?><div class="small text-secondary"><?= e(substr((string) $b['OraRezervimit'], 0, 5)) ?></div></td>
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
                <h3 class="h5 mb-0">Mjeshtrat e preferuar</h3>
                <a class="small fw-bold" href="<?= e(url('klient/te-preferuarit.php')) ?>">Të gjithë →</a>
            </div>
            <?php if ($favorites === []): ?>
                <p class="text-secondary mb-0">Ende nuk keni mjeshtra të preferuar. Klikoni zemrën te një profil për ta ruajtur.</p>
            <?php endif; ?>
            <div class="row g-3">
                <?php foreach ($favorites as $f): ?>
                    <div class="col-md-4"><?= craftsmanCard($f, $favIds, Auth::ROLE_CLIENT) ?></div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="col-xl-5">
        <div class="hf-card hf-card-pad mb-4 reveal">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h3 class="h5 mb-0">Mesazhet e fundit</h3>
                <a class="small fw-bold" href="<?= e(url('mesazhet.php')) ?>">Hap të gjitha →</a>
            </div>
            <?php if ($contacts === []): ?>
                <p class="text-secondary mb-0">Nuk keni biseda ende.</p>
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
            <h3 class="h5 mb-2">Njoftimet</h3>
            <?php if ($notifications === []): ?>
                <p class="text-secondary mb-0">Nuk keni njoftime.</p>
            <?php endif; ?>
            <?php foreach ($notifications as $n): ?>
                <a class="hf-list-item text-decoration-none" href="<?= e(url((string) $n['Lidhja'])) ?>">
                    <span class="hf-stat-icon <?= $n['Lexuar'] ? '' : 'orange' ?>" style="width:42px;height:42px;font-size:1.05rem"><i class="bi bi-bell"></i></span>
                    <div class="flex-grow-1">
                        <strong class="d-block text-navy" style="font-size:.95rem"><?= e($n['Titulli']) ?></strong>
                        <span class="hf-muted-small"><?= e((string) $n['Permbajtja']) ?></span>
                        <div class="small text-secondary"><?= e(timeAgo((string) $n['KrijuarMe'])) ?></div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php';
