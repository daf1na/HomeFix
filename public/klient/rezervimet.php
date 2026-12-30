<?php
declare(strict_types=1);

/**
 * HOMEFIX - Rezervimet e klientit: lista, anulimi, konfirmimi .txt dhe vlerësimet (?tab=vleresimet).
 */
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

Auth::requireRole(Auth::ROLE_CLIENT);
$me = (int) Auth::id();
$pageTitle = t('Rezervimet e mia');
$layout = 'panel';

// Shkarkimi i konfirmimit (fopen/fread) – vetëm për rezervimet e vetë klientit
$downloadId = filter_input(INPUT_GET, 'download', FILTER_VALIDATE_INT);
if ($downloadId) {
    $row = Bookings::find((int) $downloadId);
    if ($row === null || (int) $row['KlientId'] !== $me) {
        abortWith(404, t('Konfirmimi nuk u gjet.'));
    }
    $file = Bookings::ensureConfirmation($row);
    Upload::streamDownload($file, 'konfirmim-' . $row['Kodi'] . '.txt');
}

// Veprimet POST: anulimi dhe vlerësimi
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['rezervimi'] ?? 0);
    $tab = 'rezervimet';
    try {
        if ($action === 'anulo') {
            Bookings::changeStatus($id, 'Anuluar', $me, Auth::ROLE_CLIENT);
            flash('success', 'Rezervimi u anulua.');
        } elseif ($action === 'vlereso') {
            $tab = 'vleresimet';
            $yjet = filter_input(INPUT_POST, 'yjet', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
            $komenti = trim((string) ($_POST['komenti'] ?? ''));
            if (!$yjet) {
                throw new AppException(t('Zgjidhni një vlerësim nga 1 deri në 5 yje.'));
            }
            if (mb_strlen($komenti) > 1000) {
                throw new AppException(t('Komenti nuk mund të kalojë 1000 karaktere.'));
            }
            Bookings::leaveReview($me, $id, $yjet, $komenti);
            flash('success', 'Faleminderit! Vlerësimi juaj u regjistrua.');
        } else {
            throw new AppException(t('Veprimi nuk njihet.'));
        }
    } catch (AppException $e) {
        flash('danger', $e->getMessage());
    }
    redirect('klient/rezervimet.php' . ($tab === 'vleresimet' ? '?tab=vleresimet' : ''));
}

// Skeda, filtri i statusit dhe të dhënat e faqes
$tab = (string) (filter_input(INPUT_GET, 'tab', FILTER_UNSAFE_RAW) ?? 'rezervimet');
$statusFilter = (string) (filter_input(INPUT_GET, 'statusi', FILTER_UNSAFE_RAW) ?? '');
if (!in_array($statusFilter, Bookings::STATUSES, true)) {
    $statusFilter = '';
}
$bookings = Bookings::forClient($me, $statusFilter ?: null);
$awaiting = Bookings::awaitingReview($me);
$reviews = Bookings::clientReviews($me);

include ROOT_PATH . '/includes/header.php';
?>

<div class="hf-page-head">
    <div>
        <h2><?= e(t('Rezervimet e mia')) ?></h2>
        <p><?= e(t('Ndiqni statusin, anuloni, shkarkoni konfirmimin ose lini vlerësimin.')) ?></p>
    </div>
    <a class="btn btn-hf-primary" href="<?= e(url('kerko.php')) ?>"><i class="bi bi-plus-lg"></i> <?= e(t('Rezervim i ri')) ?></a>
</div>

<!-- Skedat -->
<ul class="nav hf-tabs mb-4" role="tablist">
    <li class="nav-item"><a class="nav-link <?= $tab !== 'vleresimet' ? 'active' : '' ?>" href="<?= e(url('klient/rezervimet.php')) ?>"><?= e(t('Rezervimet ({n})', ['n' => count($bookings)])) ?></a></li>
    <li class="nav-item"><a class="nav-link <?= $tab === 'vleresimet' ? 'active' : '' ?>" href="<?= e(url('klient/rezervimet.php?tab=vleresimet')) ?>" id="vleresimet"><?= e(t('Vlerësimet ({n} në pritje)', ['n' => count($awaiting)])) ?></a></li>
</ul>

<?php if ($tab !== 'vleresimet'): ?>
    <!-- Skeda: rezervimet (statuset dhe tabela) -->
    <div class="d-flex flex-wrap gap-2 mb-3">
        <a class="btn btn-sm <?= $statusFilter === '' ? 'btn-hf-navy' : 'btn-hf-outline' ?>" href="<?= e(url('klient/rezervimet.php')) ?>"><?= e(t('Të gjitha')) ?></a>
        <?php foreach (Bookings::STATUSES as $st): ?>
            <a class="btn btn-sm <?= $statusFilter === $st ? 'btn-hf-navy' : 'btn-hf-outline' ?>" href="<?= e(url('klient/rezervimet.php?statusi=' . rawurlencode($st))) ?>"><?= e(td($st)) ?></a>
        <?php endforeach; ?>
    </div>

    <div class="hf-card overflow-hidden reveal">
        <?php if ($bookings === []): ?>
            <div class="p-4"><?= emptyState('bi-calendar-x', 'Asnjë rezervim', 'Nuk ka rezervime me këtë filtër.', 'kerko.php', 'Gjej mjeshtër') ?></div>
        <?php else: ?>
        <div class="hf-table-wrap">
            <table class="table hf-table align-middle mb-0">
                <thead>
                <tr><th><?= e(t('Kodi')) ?></th><th><?= e(t('Shërbimi / Mjeshtri')) ?></th><th><?= e(t('Data & ora')) ?></th><th><?= e(t('Vendi')) ?></th><th><?= e(t('Çmimi')) ?></th><th><?= e(t('Statusi')) ?></th><th class="text-end"><?= e(t('Veprime')) ?></th></tr>
                </thead>
                <tbody>
                <?php foreach ($bookings as $b): ?>
                    <tr>
                        <td class="fw-bold text-navy text-nowrap"><?= e($b['Kodi']) ?></td>
                        <td>
                            <div class="fw-semibold"><?= e(td($b['Sherbimi'])) ?></div>
                            <div class="small text-secondary"><?= e($b['MjeshtriEmri'] . ' ' . $b['MjeshtriMbiemri']) ?> · <?= e(td($b['Profesioni'])) ?></div>
                        </td>
                        <td class="text-nowrap"><?= e(formatDate($b['DataRezervimit'])) ?><div class="small text-secondary"><?= e(substr((string) $b['OraRezervimit'], 0, 5)) ?></div></td>
                        <td class="small"><?= e($b['Adresa']) ?><div class="text-secondary"><?= e($b['Qyteti']) ?></div></td>
                        <td class="fw-bold text-nowrap"><?= e(money($b['Cmimi'])) ?></td>
                        <td><?= statusBadge($b['Statusi']) ?></td>
                        <td class="text-end text-nowrap">
                            <?php if (in_array($b['Statusi'], ['Në pritje', 'Pranuar'], true)): ?>
                                <form method="post" class="d-inline" action="<?= e(url('klient/rezervimet.php')) ?>">
                                    <?= Security::csrfField() ?>
                                    <input type="hidden" name="action" value="anulo">
                                    <input type="hidden" name="rezervimi" value="<?= (int) $b['ID_Rezervimi'] ?>">
                                    <button class="btn btn-sm btn-hf-danger" data-confirm="<?= e(t('Jeni i sigurt që dëshironi ta anuloni rezervimin?')) ?>"><i class="bi bi-x-circle"></i> <?= e(t('Anulo')) ?></button>
                                </form>
                            <?php endif; ?>
                            <a class="btn btn-sm btn-hf-outline" href="<?= e(url('klient/rezervimet.php?download=' . (int) $b['ID_Rezervimi'])) ?>" title="<?= e(t('Shkarko konfirmimin')) ?>"><i class="bi bi-download"></i></a>
                            <a class="btn btn-sm btn-hf-outline" href="<?= e(url('mesazhet.php?with=' . (int) $b['MjeshtriUserId'])) ?>" title="<?= e(t('Mesazh mjeshtrit')) ?>"><i class="bi bi-chat-dots"></i></a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
<?php else: ?>
    <!-- Skeda: vlerësimet (në pritje dhe të shkruara) -->
    <div class="row g-4">
        <div class="col-lg-6">
            <h3 class="h5 mb-3"><?= e(t('Lini vlerësimin')) ?></h3>
            <?php if ($awaiting === []): ?>
                <?= emptyState('bi-star', 'Asnjë vlerësim në pritje', 'Vlerësimi hapet pasi një punë të ketë statusin “Përfunduar”.') ?>
            <?php endif; ?>
            <?php foreach ($awaiting as $b): ?>
                <div class="hf-card hf-card-pad mb-3">
                    <div class="d-flex justify-content-between flex-wrap gap-2 mb-2">
                        <strong class="text-navy"><?= e(td($b['Sherbimi'])) ?></strong>
                        <span class="small text-secondary"><?= e($b['MjeshtriEmri'] . ' ' . $b['MjeshtriMbiemri']) ?></span>
                    </div>
                    <form method="post" action="<?= e(url('klient/rezervimet.php?tab=vleresimet')) ?>">
                        <?= Security::csrfField() ?>
                        <input type="hidden" name="action" value="vlereso">
                        <input type="hidden" name="rezervimi" value="<?= (int) $b['ID_Rezervimi'] ?>">
                        <div class="hf-star-input mb-2" data-value="">
                            <?php for ($s = 5; $s >= 1; $s--): ?>
                                <input type="radio" id="st<?= (int) $b['ID_Rezervimi'] ?>-<?= $s ?>" name="yjet" value="<?= $s ?>" <?= $s === 5 ? 'checked' : '' ?>>
                                <label for="st<?= (int) $b['ID_Rezervimi'] ?>-<?= $s ?>" title="<?= e(tn((int) $s, '{n} yll', '{n} yje')) ?>"><i class="bi bi-star-fill"></i></label>
                            <?php endfor; ?>
                        </div>
                        <textarea class="form-control mb-3" name="komenti" rows="3" maxlength="1000" placeholder="<?= e(t('Shkruani përvojën tuaj (opsionale)')) ?>"></textarea>
                        <button class="btn btn-hf-primary" type="submit"><i class="bi bi-send"></i> <?= e(t('Dërgo vlerësimin')) ?></button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="col-lg-6">
            <h3 class="h5 mb-3"><?= e(t('Vlerësimet e mia')) ?></h3>
            <?php if ($reviews === []): ?>
                <p class="text-secondary"><?= e(t('Ende nuk keni dhënë vlerësime.')) ?></p>
            <?php endif; ?>
            <?php foreach ($reviews as $r): ?>
                <div class="hf-card hf-card-pad mb-3">
                    <div class="d-flex justify-content-between flex-wrap gap-2">
                        <strong class="text-navy"><?= e($r['Mjeshtri']) ?></strong>
                        <span class="small text-secondary"><?= e(formatDate((string) $r['KrijuarMe'])) ?></span>
                    </div>
                    <?= renderStars((float) $r['Yjet']) ?>
                    <p class="mb-1 mt-2"><?= e(!empty($r['Komenti']) ? td((string) $r['Komenti']) : t('Pa koment.')) ?></p>
                    <small class="text-secondary"><?= e(td($r['Sherbimi'])) ?> · <?= e($r['Kodi']) ?></small>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<?php include ROOT_PATH . '/includes/footer.php';
