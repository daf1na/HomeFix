<?php
declare(strict_types=1);

/**
 * HOMEFIX - Klientët (admin): kërkimi, aktiviteti, pezullimi dhe fshirja e llogarive.
 */
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

Auth::requireRole(Auth::ROLE_ADMIN);
$adminId = (int) Auth::id();
$pageTitle = t('Klientët');
$layout = 'panel';

// Kërkimi ruhet edhe pas kthimit nga një veprim
$q = mb_substr(trim((string) (filter_input(INPUT_GET, 'q', FILTER_UNSAFE_RAW) ?? '')), 0, 100);
$back = 'admin/klientet.php' . ($q !== '' ? '?q=' . rawurlencode($q) : '');

// Veprimet POST: statusi (aktivizo/pezullo), fshi
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);
    try {
        // Vetëm llogaritë e klientëve menaxhohen nga kjo faqe
        $role = Database::value('SELECT ID_Roli FROM Perdoruesit WHERE ID_Perdoruesi = ?', [$id]);
        if ((int) $role !== 1) {
            throw new AppException(t('Ky përdorues nuk është klient.'));
        }
        if ($action === 'statusi') {
            $newStatus = Admin::toggleUserStatus($id, $adminId);
            flash('success', $newStatus === 'aktiv' ? t('Llogaria e klientit u aktivizua.') : t('Llogaria e klientit u pezullua.'));
        } elseif ($action === 'fshi') {
            Admin::deleteUser($id, $adminId);
            flash('success', 'Klienti u fshi së bashku me rezervimet dhe vlerësimet e tij.');
        } else {
            throw new AppException(t('Veprimi nuk njihet.'));
        }
    } catch (AppException $e) {
        flash('danger', $e->getMessage());
    }
    redirect($back);
}

// Lista dhe përmbledhjet për kartelat
$clients = Admin::clientsOverview($q);
$totalActive = count(array_filter($clients, static fn(array $c): bool => $c['Statusi'] === 'aktiv'));
$withBookings = count(array_filter($clients, static fn(array $c): bool => (int) $c['Rezervime'] > 0));
$totalSpent = array_sum(array_map(static fn(array $c): float => (float) $c['Shpenzuar'], $clients));

include ROOT_PATH . '/includes/header.php';
?>

<div class="hf-page-head">
    <div>
        <h2><?= e(t('Menaxhimi i klientëve')) ?></h2>
        <p><?= e(t('Shikoni aktivitetin e çdo klienti, pezulloni llogari ose hapni një bisedë.')) ?></p>
    </div>
    <form class="d-flex gap-2" method="get" action="<?= e(url('admin/klientet.php')) ?>">
        <input class="form-control" name="q" value="<?= e($q) ?>" placeholder="<?= e(t('Kërko emër, email, qytet…')) ?>" maxlength="100" style="min-width:240px">
        <button class="btn btn-hf-navy" aria-label="<?= e(t('Kërko')) ?>"><i class="bi bi-search"></i></button>
        <?php if ($q !== ''): ?><a class="btn btn-hf-outline" href="<?= e(url('admin/klientet.php')) ?>"><?= e(t('Pastro')) ?></a><?php endif; ?>
    </form>
</div>

<!-- Kartelat e statistikave -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3 reveal"><?= statCard('bi-people', (string) count($clients), $q !== '' ? 'Klientë të gjetur' : 'Klientë gjithsej', '') ?></div>
    <div class="col-6 col-xl-3 reveal"><?= statCard('bi-person-check', (string) $totalActive, 'Llogari aktive', 'green') ?></div>
    <div class="col-6 col-xl-3 reveal"><?= statCard('bi-calendar-check', (string) $withBookings, 'Kanë bërë rezervime', 'orange') ?></div>
    <div class="col-6 col-xl-3 reveal"><?= statCard('bi-wallet2', money($totalSpent), 'Vlera e punëve të përfunduara', 'navy') ?></div>
</div>

<!-- Tabela e klientëve -->
<div class="hf-card overflow-hidden reveal">
    <div class="hf-table-wrap">
        <table class="table hf-table align-middle mb-0">
            <thead>
            <tr><th><?= e(t('Klienti')) ?></th><th><?= e(t('Qyteti')) ?></th><th><?= e(t('Rezervime')) ?></th><th><?= e(t('Shpenzuar')) ?></th><th><?= e(t('Vlerësime')) ?></th><th><?= e(t('Aktiviteti')) ?></th><th><?= e(t('Statusi')) ?></th><th class="text-end"><?= e(t('Veprime')) ?></th></tr>
            </thead>
            <tbody>
            <?php foreach ($clients as $c): $fullName = $c['Emri'] . ' ' . $c['Mbiemri']; ?>
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <?= avatar($fullName, null, 'hf-avatar-sm') ?>
                            <div class="min-w-0">
                                <div class="fw-semibold text-navy text-nowrap"><?= e($fullName) ?></div>
                                <div class="small text-secondary"><?= e($c['Email']) ?></div>
                            </div>
                        </div>
                    </td>
                    <td><?= e((string) $c['Qyteti']) ?></td>
                    <td class="small text-nowrap"><strong><?= (int) $c['Rezervime'] ?></strong> <?= e(t('gjithsej')) ?><?php if ((int) $c['Aktive'] > 0): ?><div class="text-secondary"><?= (int) $c['Aktive'] ?> <?= e(t('aktive')) ?></div><?php endif; ?></td>
                    <td class="fw-bold text-nowrap"><?= e(money($c['Shpenzuar'])) ?></td>
                    <td><?= (int) $c['Vleresime'] ?></td>
                    <td class="small text-nowrap">
                        <div><?= e(t('Regjistruar:')) ?> <?= e(formatDate((string) $c['KrijuarMe'])) ?></div>
                        <div class="text-secondary"><?= e(t('Hyrja e fundit:')) ?> <?= $c['UltimaHyrje'] ? e(timeAgo((string) $c['UltimaHyrje'])) : e(t('asnjëherë')) ?></div>
                    </td>
                    <td><span class="hf-badge <?= $c['Statusi'] === 'aktiv' ? 'hf-badge-done' : 'hf-badge-cancelled' ?>"><?= e($c['Statusi'] === 'aktiv' ? t('Aktiv') : t('Pezulluar')) ?></span></td>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-sm btn-hf-outline" href="<?= e(url('mesazhet.php?with=' . (int) $c['ID_Perdoruesi'])) ?>" title="<?= e(t('Dërgo mesazh')) ?>" aria-label="<?= e(t('Dërgo mesazh')) ?>"><i class="bi bi-chat-dots"></i></a>
                        <a class="btn btn-sm btn-hf-outline" href="<?= e(url('admin/perdoruesit.php?tab=klientet&edit=' . (int) $c['ID_Perdoruesi'] . '#ndrysho')) ?>" title="<?= e(t('Ndrysho të dhënat')) ?>" aria-label="<?= e(t('Ndrysho të dhënat')) ?>"><i class="bi bi-pencil"></i></a>
                        <form method="post" class="d-inline" action="<?= e(url($back)) ?>">
                            <?= Security::csrfField() ?>
                            <input type="hidden" name="action" value="statusi">
                            <input type="hidden" name="id" value="<?= (int) $c['ID_Perdoruesi'] ?>">
                            <button class="btn btn-sm btn-hf-outline" title="<?= e($c['Statusi'] === 'aktiv' ? t('Pezullo llogarinë') : t('Aktivizo llogarinë')) ?>" aria-label="<?= e(t('Aktivizo ose pezullo')) ?>"><i class="bi bi-power"></i></button>
                        </form>
                        <form method="post" class="d-inline" action="<?= e(url($back)) ?>">
                            <?= Security::csrfField() ?>
                            <input type="hidden" name="action" value="fshi">
                            <input type="hidden" name="id" value="<?= (int) $c['ID_Perdoruesi'] ?>">
                            <button class="btn btn-sm btn-hf-danger" data-confirm="<?= e(t('Fshi klientin me të gjitha rezervimet dhe vlerësimet e tij? Ky veprim nuk kthehet.')) ?>" title="<?= e(t('Fshi klientin')) ?>" aria-label="<?= e(t('Fshi klientin')) ?>"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($clients === []): ?>
                <tr><td colspan="8" class="text-center text-secondary py-4"><?= e(t('Asnjë klient nuk u gjet.')) ?></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include ROOT_PATH . '/includes/footer.php';
