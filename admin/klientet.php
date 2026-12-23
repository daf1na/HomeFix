<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';

Auth::requireRole(Auth::ROLE_ADMIN);
$adminId = (int) Auth::id();
$pageTitle = 'Klientët';
$layout = 'panel';

$q = mb_substr(trim((string) (filter_input(INPUT_GET, 'q', FILTER_UNSAFE_RAW) ?? '')), 0, 100);
$back = 'admin/klientet.php' . ($q !== '' ? '?q=' . rawurlencode($q) : '');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);
    try {
        // Vetëm llogaritë e klientëve menaxhohen nga kjo faqe
        $role = Database::value('SELECT ID_Roli FROM Perdoruesit WHERE ID_Perdoruesi = ?', [$id]);
        if ((int) $role !== 1) {
            throw new AppException('Ky përdorues nuk është klient.');
        }
        if ($action === 'statusi') {
            $newStatus = Admin::toggleUserStatus($id, $adminId);
            flash('success', 'Llogaria e klientit u ' . ($newStatus === 'aktiv' ? 'aktivizua' : 'pezullua') . '.');
        } elseif ($action === 'fshi') {
            Admin::deleteUser($id, $adminId);
            flash('success', 'Klienti u fshi së bashku me rezervimet dhe vlerësimet e tij.');
        } else {
            throw new AppException('Veprimi nuk njihet.');
        }
    } catch (AppException $e) {
        flash('danger', $e->getMessage());
    }
    redirect($back);
}

$clients = Admin::clientsOverview($q);
$totalActive = count(array_filter($clients, static fn(array $c): bool => $c['Statusi'] === 'aktiv'));
$withBookings = count(array_filter($clients, static fn(array $c): bool => (int) $c['Rezervime'] > 0));
$totalSpent = array_sum(array_map(static fn(array $c): float => (float) $c['Shpenzuar'], $clients));

include __DIR__ . '/../includes/header.php';
?>

<div class="hf-page-head">
    <div>
        <h2>Menaxhimi i klientëve</h2>
        <p>Shikoni aktivitetin e çdo klienti, pezulloni llogari ose hapni një bisedë.</p>
    </div>
    <form class="d-flex gap-2" method="get" action="<?= e(url('admin/klientet.php')) ?>">
        <input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Kërko emër, email, qytet…" maxlength="100" style="min-width:240px">
        <button class="btn btn-hf-navy" aria-label="Kërko"><i class="bi bi-search"></i></button>
        <?php if ($q !== ''): ?><a class="btn btn-hf-outline" href="<?= e(url('admin/klientet.php')) ?>">Pastro</a><?php endif; ?>
    </form>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3 reveal"><?= statCard('bi-people', (string) count($clients), $q !== '' ? 'Klientë të gjetur' : 'Klientë gjithsej', '') ?></div>
    <div class="col-6 col-xl-3 reveal"><?= statCard('bi-person-check', (string) $totalActive, 'Llogari aktive', 'green') ?></div>
    <div class="col-6 col-xl-3 reveal"><?= statCard('bi-calendar-check', (string) $withBookings, 'Kanë bërë rezervime', 'orange') ?></div>
    <div class="col-6 col-xl-3 reveal"><?= statCard('bi-wallet2', money($totalSpent), 'Vlera e punëve të përfunduara', 'navy') ?></div>
</div>

<div class="hf-card overflow-hidden reveal">
    <div class="hf-table-wrap">
        <table class="table hf-table align-middle mb-0">
            <thead>
            <tr><th>Klienti</th><th>Qyteti</th><th>Rezervime</th><th>Shpenzuar</th><th>Vlerësime</th><th>Aktiviteti</th><th>Statusi</th><th class="text-end">Veprime</th></tr>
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
                    <td class="small text-nowrap"><strong><?= (int) $c['Rezervime'] ?></strong> gjithsej<?php if ((int) $c['Aktive'] > 0): ?><div class="text-secondary"><?= (int) $c['Aktive'] ?> aktive</div><?php endif; ?></td>
                    <td class="fw-bold text-nowrap"><?= e(money($c['Shpenzuar'])) ?></td>
                    <td><?= (int) $c['Vleresime'] ?></td>
                    <td class="small text-nowrap">
                        <div>Regjistruar: <?= e(formatDateSq((string) $c['KrijuarMe'])) ?></div>
                        <div class="text-secondary">Hyrja e fundit: <?= $c['UltimaHyrje'] ? e(timeAgo((string) $c['UltimaHyrje'])) : 'asnjëherë' ?></div>
                    </td>
                    <td><span class="hf-badge <?= $c['Statusi'] === 'aktiv' ? 'hf-badge-done' : 'hf-badge-cancelled' ?>"><?= $c['Statusi'] === 'aktiv' ? 'Aktiv' : 'Pezulluar' ?></span></td>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-sm btn-hf-outline" href="<?= e(url('mesazhet.php?with=' . (int) $c['ID_Perdoruesi'])) ?>" title="Dërgo mesazh" aria-label="Dërgo mesazh"><i class="bi bi-chat-dots"></i></a>
                        <a class="btn btn-sm btn-hf-outline" href="<?= e(url('admin/perdoruesit.php?tab=klientet&edit=' . (int) $c['ID_Perdoruesi'] . '#ndrysho')) ?>" title="Ndrysho të dhënat" aria-label="Ndrysho të dhënat"><i class="bi bi-pencil"></i></a>
                        <form method="post" class="d-inline" action="<?= e(url($back)) ?>">
                            <?= Security::csrfField() ?>
                            <input type="hidden" name="action" value="statusi">
                            <input type="hidden" name="id" value="<?= (int) $c['ID_Perdoruesi'] ?>">
                            <button class="btn btn-sm btn-hf-outline" title="<?= $c['Statusi'] === 'aktiv' ? 'Pezullo llogarinë' : 'Aktivizo llogarinë' ?>" aria-label="Aktivizo ose pezullo"><i class="bi bi-power"></i></button>
                        </form>
                        <form method="post" class="d-inline" action="<?= e(url($back)) ?>">
                            <?= Security::csrfField() ?>
                            <input type="hidden" name="action" value="fshi">
                            <input type="hidden" name="id" value="<?= (int) $c['ID_Perdoruesi'] ?>">
                            <button class="btn btn-sm btn-hf-danger" data-confirm="Fshi klientin me të gjitha rezervimet dhe vlerësimet e tij? Ky veprim nuk kthehet." title="Fshi klientin" aria-label="Fshi klientin"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($clients === []): ?>
                <tr><td colspan="8" class="text-center text-secondary py-4">Asnjë klient nuk u gjet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php';
