<?php
declare(strict_types=1);

/**
 * HOMEFIX - Rezervimet dhe vlerësimet (admin), secila në skedën e vet (?tab=).
 */
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

Auth::requireRole(Auth::ROLE_ADMIN);
$adminId = (int) Auth::id();
$pageTitle = t('Rezervimet & Vlerësimet');
$layout = 'panel';

// Skeda dhe filtrat
$tab = (string) (filter_input(INPUT_GET, 'tab', FILTER_UNSAFE_RAW) ?? 'rezervimet');
$tab = $tab === 'vleresimet' ? 'vleresimet' : 'rezervimet';
$statusFilter = (string) (filter_input(INPUT_GET, 'statusi', FILTER_UNSAFE_RAW) ?? '');
if (!in_array($statusFilter, Bookings::STATUSES, true)) {
    $statusFilter = '';
}
$q = mb_substr(trim((string) (filter_input(INPUT_GET, 'q', FILTER_UNSAFE_RAW) ?? '')), 0, 100);
$back = 'admin/rezervimet.php?tab=' . $tab;

// Veprimet POST: statusi, rez_fshi, vleresim_fshi
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'statusi') {
            Bookings::changeStatus((int) ($_POST['rezervimi'] ?? 0), (string) ($_POST['statusi'] ?? ''), $adminId, Auth::ROLE_ADMIN);
            flash('success', 'Statusi u ndryshua nga administratori.');
        } elseif ($action === 'rez_fshi') {
            Admin::deleteBooking((int) ($_POST['id'] ?? 0));
            flash('success', 'Rezervimi u fshi dhe u regjistrua në historik.');
        } elseif ($action === 'vleresim_fshi') {
            Admin::deleteReview((int) ($_POST['id'] ?? 0));
            flash('success', 'Vlerësimi u fshi dhe mesatarja u rillogarit automatikisht nga triggeri.');
        } else {
            throw new AppException(t('Veprimi nuk njihet.'));
        }
    } catch (AppException $e) {
        flash('danger', $e->getMessage());
    }
    redirect($back);
}

// Lista e filtruar, vlerësimet dhe numrat sipas statusit (pa filtra)
$bookings = Bookings::all(['statusi' => $statusFilter, 'q' => $q]);
$reviews = Admin::reviews();
$counts = Bookings::countByStatus(Bookings::all([]));

include ROOT_PATH . '/includes/header.php';
?>

<div class="hf-page-head">
    <div>
        <h2><?= e(t('Rezervimet & vlerësimet')) ?></h2>
        <p><?= e(t('Monitoroni çdo rezervim, ndryshoni statusin si administrator dhe moderoni vlerësimet.')) ?></p>
    </div>
    <a class="btn btn-hf-outline" href="<?= e(url('admin/raportet.php')) ?>"><i class="bi bi-download"></i> <?= e(t('Eksporto CSV')) ?></a>
</div>

<!-- Skedat -->
<ul class="nav hf-tabs mb-4">
    <li class="nav-item"><a class="nav-link <?= $tab === 'rezervimet' ? 'active' : '' ?>" href="<?= e(url('admin/rezervimet.php')) ?>"><?= e(t('Rezervimet ({n})', ['n' => count($bookings)])) ?></a></li>
    <li class="nav-item"><a class="nav-link <?= $tab === 'vleresimet' ? 'active' : '' ?>" href="<?= e(url('admin/rezervimet.php?tab=vleresimet')) ?>"><?= e(t('Vlerësimet ({n})', ['n' => count($reviews)])) ?></a></li>
</ul>

<?php if ($tab === 'rezervimet'): ?>
    <!-- Skeda: rezervimet (filtrat, statuset, tabela) -->
    <form class="row g-2 mb-3" method="get" action="<?= e(url('admin/rezervimet.php')) ?>">
        <div class="col-md-5"><input class="form-control" name="q" maxlength="100" value="<?= e($q) ?>" placeholder="<?= e(t('Kërko sipas kodit, klientit, mjeshtrit ose shërbimit')) ?>"></div>
        <div class="col-md-4">
            <select class="form-select" name="statusi">
                <option value=""><?= e(t('Çdo status')) ?></option>
                <?php foreach (Bookings::STATUSES as $st): ?><option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e(td($st)) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3"><button class="btn btn-hf-navy w-100"><i class="bi bi-funnel"></i> <?= e(t('Filtro')) ?></button></div>
    </form>
    <div class="d-flex flex-wrap gap-2 mb-3">
        <?php foreach ($counts as $st => $n): ?><span class="hf-tag"><?= e(td($st)) ?>: <?= (int) $n ?></span><?php endforeach; ?>
    </div>

    <div class="hf-card overflow-hidden reveal">
        <div class="hf-table-wrap">
            <table class="table hf-table align-middle mb-0">
                <thead><tr><th><?= e(t('Kodi')) ?></th><th><?= e(t('Klienti → Mjeshtri')) ?></th><th><?= e(t('Shërbimi')) ?></th><th><?= e(t('Data')) ?></th><th><?= e(t('Çmimi')) ?></th><th><?= e(t('Statusi')) ?></th><th><?= e(t('Ndrysho statusin')) ?></th></tr></thead>
                <tbody>
                <?php foreach ($bookings as $b): ?>
                    <tr>
                        <td class="fw-bold text-navy text-nowrap"><?= e($b['Kodi']) ?></td>
                        <td class="small"><?= e($b['KlientEmri'] . ' ' . $b['KlientMbiemri']) ?><div class="text-secondary">→ <?= e($b['MjeshtriEmri'] . ' ' . $b['MjeshtriMbiemri']) ?></div></td>
                        <td><?= e(td($b['Sherbimi'])) ?><div class="small text-secondary"><?= e($b['Qyteti']) ?></div></td>
                        <td class="text-nowrap small"><?= e(formatDate($b['DataRezervimit'])) ?> · <?= e(substr((string) $b['OraRezervimit'], 0, 5)) ?></td>
                        <td class="fw-bold text-nowrap"><?= e(money($b['Cmimi'])) ?></td>
                        <td><?= statusBadge($b['Statusi']) ?></td>
                        <td>
                            <div class="d-flex gap-1 align-items-center">
                                <form method="post" class="d-flex gap-1" action="<?= e(url($back)) ?>">
                                    <?= Security::csrfField() ?>
                                    <input type="hidden" name="action" value="statusi">
                                    <input type="hidden" name="rezervimi" value="<?= (int) $b['ID_Rezervimi'] ?>">
                                    <select class="form-select form-select-sm" name="statusi" style="min-width:125px">
                                        <?php foreach (Bookings::STATUSES as $st): ?><option value="<?= e($st) ?>" <?= $b['Statusi'] === $st ? 'selected' : '' ?>><?= e(td($st)) ?></option><?php endforeach; ?>
                                    </select>
                                    <button class="btn btn-sm btn-hf-outline" title="<?= e(t('Ruaj statusin')) ?>"><i class="bi bi-check2"></i></button>
                                </form>
                                <form method="post" action="<?= e(url($back)) ?>">
                                    <?= Security::csrfField() ?>
                                    <input type="hidden" name="action" value="rez_fshi">
                                    <input type="hidden" name="id" value="<?= (int) $b['ID_Rezervimi'] ?>">
                                    <button class="btn btn-sm btn-hf-danger" data-confirm="<?= e(t('Fshi këtë rezervim përgjithmonë?')) ?>" title="<?= e(t('Fshi')) ?>"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($bookings === []): ?><tr><td colspan="7" class="text-center text-secondary py-4"><?= e(t('Asnjë rezervim.')) ?></td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php else: ?>
    <!-- Skeda: vlerësimet -->
    <div class="hf-card overflow-hidden reveal">
        <div class="hf-table-wrap">
            <table class="table hf-table align-middle mb-0">
                <thead><tr><th><?= e(t('Klienti')) ?></th><th><?= e(t('Mjeshtri')) ?></th><th><?= e(t('Yjet')) ?></th><th><?= e(t('Komenti')) ?></th><th><?= e(t('Rezervimi')) ?></th><th><?= e(t('Data')) ?></th><th class="text-end"><?= e(t('Veprime')) ?></th></tr></thead>
                <tbody>
                <?php foreach ($reviews as $r): ?>
                    <tr>
                        <td class="fw-semibold"><?= e($r['Klienti']) ?></td>
                        <td><?= e($r['Mjeshtri']) ?></td>
                        <td><?= renderStars((float) $r['Yjet']) ?></td>
                        <td class="small" style="max-width:320px"><?= e(td((string) ($r['Komenti'] ?? '—'))) ?></td>
                        <td class="small text-navy fw-bold"><?= e($r['Kodi']) ?></td>
                        <td class="small text-nowrap"><?= e(formatDate((string) $r['KrijuarMe'])) ?></td>
                        <td class="text-end">
                            <form method="post" class="d-inline" action="<?= e(url($back)) ?>"><?= Security::csrfField() ?><input type="hidden" name="action" value="vleresim_fshi"><input type="hidden" name="id" value="<?= (int) $r['ID_Vleresimi'] ?>"><button class="btn btn-sm btn-hf-danger" data-confirm="<?= e(t('Fshi këtë vlerësim?')) ?>"><i class="bi bi-trash"></i></button></form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($reviews === []): ?><tr><td colspan="7" class="text-center text-secondary py-4"><?= e(t('Asnjë vlerësim.')) ?></td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php include ROOT_PATH . '/includes/footer.php';
