<?php
declare(strict_types=1);

/**
 * HOMEFIX - Rezervimet e mjeshtrit: ndryshimi i statusit, shënimet dhe konfirmimi .txt.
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
$pageTitle = t('Rezervimet');
$layout = 'panel';

// Shkarkimi i konfirmimit (fopen/fread) – vetëm për rezervimet e mjeshtrit
$downloadId = filter_input(INPUT_GET, 'download', FILTER_VALIDATE_INT);
if ($downloadId) {
    $row = Bookings::find((int) $downloadId);
    if ($row === null || (int) $row['MjeshtriUserId'] !== $userId) {
        abortWith(404, t('Konfirmimi nuk u gjet.'));
    }
    $file = Bookings::ensureConfirmation($row);
    Upload::streamDownload($file, 'konfirmim-' . $row['Kodi'] . '.txt');
}

// Veprimet POST: status, shenim
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['rezervimi'] ?? 0);
    try {
        if ($action === 'status') {
            Bookings::changeStatus($id, (string) ($_POST['statusi'] ?? ''), $userId, Auth::ROLE_CRAFTSMAN);
            flash('success', 'Statusi u përditësua.');
        } elseif ($action === 'shenim') {
            Bookings::updateNote($cid, $id, mb_substr(trim((string) ($_POST['shenim'] ?? '')), 0, 500));
            flash('success', 'Shënimi u ruajt.');
        } else {
            throw new AppException(t('Veprimi nuk njihet.'));
        }
    } catch (AppException $e) {
        flash('danger', $e->getMessage());
    }
    redirect('mjeshter/rezervimet.php' . (isset($_GET['statusi']) ? '?statusi=' . rawurlencode((string) $_GET['statusi']) : ''));
}

// Filtri i statusit dhe numrat për secilin status
$statusFilter = (string) (filter_input(INPUT_GET, 'statusi', FILTER_UNSAFE_RAW) ?? '');
if (!in_array($statusFilter, Bookings::STATUSES, true)) {
    $statusFilter = '';
}
$bookings = Bookings::forCraftsman($cid, $statusFilter ?: null);
$allCounts = Bookings::countByStatus(Bookings::forCraftsman($cid));

// Veprimet e lejuara sipas statusit (përputhen me procedurën sp_perditeso_statusin_rezervimit)
$actions = [
    'Në pritje'  => [['Pranuar', 'Prano', 'btn-hf-primary', 'bi-check2'], ['Refuzuar', 'Refuzo', 'btn-hf-danger', 'bi-x']],
    'Pranuar'    => [['Në proces', 'Fillo', 'btn-hf-navy', 'bi-play'], ['Përfunduar', 'Përfundo', 'btn-hf-primary', 'bi-flag'], ['Anuluar', 'Anulo', 'btn-hf-danger', 'bi-slash-circle']],
    'Në proces'  => [['Përfunduar', 'Shëno të përfunduar', 'btn-hf-primary', 'bi-flag']],
];

include ROOT_PATH . '/includes/header.php';
?>

<div class="hf-page-head">
    <div>
        <h2><?= e(t('Menaxhimi i rezervimeve')) ?></h2>
        <p><?= e(t('Pranoni, refuzoni ose ndryshoni statusin e çdo pune. Ndryshimet regjistrohen në historik.')) ?></p>
    </div>
</div>

<!-- Filtrat sipas statusit -->
<div class="d-flex flex-wrap gap-2 mb-4">
    <a class="btn btn-sm <?= $statusFilter === '' ? 'btn-hf-navy' : 'btn-hf-outline' ?>" href="<?= e(url('mjeshter/rezervimet.php')) ?>"><?= e(t('Të gjitha ({n})', ['n' => array_sum($allCounts)])) ?></a>
    <?php foreach (Bookings::STATUSES as $st): ?>
        <a class="btn btn-sm <?= $statusFilter === $st ? 'btn-hf-navy' : 'btn-hf-outline' ?>" href="<?= e(url('mjeshter/rezervimet.php?statusi=' . rawurlencode($st))) ?>"><?= e(td($st)) ?> (<?= (int) $allCounts[$st] ?>)</a>
    <?php endforeach; ?>
</div>

<?php if ($bookings === []): ?>
    <?= emptyState('bi-calendar-x', 'Asnjë rezervim', 'Nuk ka rezervime me këtë filtër.') ?>
<?php endif; ?>

<!-- Kartelat e rezervimeve -->
<div class="row g-4">
    <?php foreach ($bookings as $b): ?>
        <div class="col-xl-6">
            <div class="hf-booking-card h-100 d-flex flex-column">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="code"><?= e($b['Kodi']) ?> · <?= e(formatDate((string) $b['KrijuarMe'])) ?></span>
                    <?= statusBadge($b['Statusi']) ?>
                </div>
                <h3 class="h6 mb-1"><?= e(td($b['Sherbimi'])) ?></h3>
                <div class="small text-secondary mb-2">
                    <i class="bi bi-person"></i> <?= e($b['KlientEmri'] . ' ' . $b['KlientMbiemri']) ?>
                    · <i class="bi bi-telephone"></i> <?= e((string) $b['KlientTelefoni']) ?>
                </div>
                <div class="d-flex flex-wrap gap-3 small mb-2">
                    <span><i class="bi bi-calendar3 text-teal"></i> <?= e(formatDate($b['DataRezervimit'])) ?></span>
                    <span><i class="bi bi-clock text-teal"></i> <?= e(substr((string) $b['OraRezervimit'], 0, 5)) ?></span>
                    <span><i class="bi bi-geo-alt text-teal"></i> <?= e($b['Adresa']) ?>, <?= e($b['Qyteti']) ?></span>
                    <span class="fw-bold text-navy"><?= e(money($b['Cmimi'])) ?></span>
                </div>
                <p class="small mb-2 p-2 rounded-3" style="background:var(--hf-bg)"><?= e((string) $b['Pershkrimi']) ?></p>

                <form method="post" class="mb-3" action="<?= e(url('mjeshter/rezervimet.php' . ($statusFilter ? '?statusi=' . rawurlencode($statusFilter) : ''))) ?>">
                    <?= Security::csrfField() ?>
                    <input type="hidden" name="action" value="shenim">
                    <input type="hidden" name="rezervimi" value="<?= (int) $b['ID_Rezervimi'] ?>">
                    <div class="input-group input-group-sm">
                        <input class="form-control" name="shenim" maxlength="500" placeholder="<?= e(t('Shënim i brendshëm…')) ?>" value="<?= e((string) ($b['ShenimMjeshtri'] ?? '')) ?>">
                        <button class="btn btn-hf-outline" type="submit"><i class="bi bi-save"></i></button>
                    </div>
                </form>

                <div class="mt-auto d-flex flex-wrap gap-2 align-items-center">
                    <?php foreach ($actions[$b['Statusi']] ?? [] as [$st, $label, $cls, $icon]): ?>
                        <form method="post" action="<?= e(url('mjeshter/rezervimet.php' . ($statusFilter ? '?statusi=' . rawurlencode($statusFilter) : ''))) ?>">
                            <?= Security::csrfField() ?>
                            <input type="hidden" name="action" value="status">
                            <input type="hidden" name="rezervimi" value="<?= (int) $b['ID_Rezervimi'] ?>">
                            <input type="hidden" name="statusi" value="<?= e($st) ?>">
                            <button class="btn btn-sm <?= e($cls) ?>" <?= $st === 'Anuluar' || $st === 'Refuzuar' ? 'data-confirm="' . e(t('Jeni i sigurt?')) . '"' : '' ?>><i class="bi <?= e($icon) ?>"></i> <?= e(t($label)) ?></button>
                        </form>
                    <?php endforeach; ?>
                    <a class="btn btn-sm btn-hf-outline ms-auto" href="<?= e(url('mesazhet.php?with=' . (int) $b['KlientId'])) ?>" title="<?= e(t('Mesazh klientit')) ?>"><i class="bi bi-chat-dots"></i></a>
                    <a class="btn btn-sm btn-hf-ghost" href="<?= e(url('mjeshter/rezervimet.php?download=' . (int) $b['ID_Rezervimi'])) ?>"><i class="bi bi-file-earmark-arrow-down"></i> <?= e(t('Konfirmimi')) ?></a>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php include ROOT_PATH . '/includes/footer.php';
