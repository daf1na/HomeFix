<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';

Auth::requireRole(Auth::ROLE_ADMIN);
$adminId = (int) Auth::id();
$pageTitle = 'Mjeshtrit';
$layout = 'panel';

$status = (string) (filter_input(INPUT_GET, 'statusi', FILTER_UNSAFE_RAW) ?? '');
if (!in_array($status, ['pritje', 'aprovuar', 'refuzuar'], true)) {
    $status = '';
}
$q = mb_substr(trim((string) (filter_input(INPUT_GET, 'q', FILTER_UNSAFE_RAW) ?? '')), 0, 100);
$backQuery = array_filter(['statusi' => $status, 'q' => $q], static fn(string $v): bool => $v !== '');
$back = 'admin/mjeshtrit.php' . ($backQuery !== [] ? '?' . http_build_query($backQuery) : '');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'aprovo') {
            Admin::setCraftsmanStatus((int) ($_POST['mjeshtri'] ?? 0), (string) ($_POST['statusi_aprovimit'] ?? ''));
            flash('success', 'Statusi i aprovimit u ruajt dhe mjeshtri u njoftua.');
        } elseif ($action === 'verifiko') {
            $verify = ($_POST['vlera'] ?? '') === '1';
            Admin::setVerified((int) ($_POST['mjeshtri'] ?? 0), $verify);
            flash('success', $verify ? 'Mjeshtri u verifikua.' : 'Shenja e verifikimit u hoq.');
        } elseif ($action === 'llogaria') {
            $newStatus = Admin::toggleUserStatus((int) ($_POST['id'] ?? 0), $adminId);
            flash('success', 'Llogaria u ' . ($newStatus === 'aktiv' ? 'aktivizua' : 'pezullua') . '.');
        } elseif ($action === 'fshi') {
            Admin::deleteUser((int) ($_POST['id'] ?? 0), $adminId);
            flash('success', 'Mjeshtri u fshi së bashku me shërbimet dhe rezervimet e tij.');
        } else {
            throw new AppException('Veprimi nuk njihet.');
        }
    } catch (AppException $e) {
        flash('danger', $e->getMessage());
    }
    redirect($back);
}

$counts = Admin::craftsmenCounts();
$rows = Admin::craftsmenOverview($status, $q);
$pending = ($status === '' && $q === '') ? array_values(array_filter($rows, static fn(array $r): bool => $r['StatusiAprovimit'] === 'pritje')) : [];

$approvalBadge = static fn(string $s): string => match ($s) {
    'aprovuar' => '<span class="hf-badge hf-badge-done">Aprovuar</span>',
    'refuzuar' => '<span class="hf-badge hf-badge-rejected">Refuzuar</span>',
    default    => '<span class="hf-badge hf-badge-pending">Në pritje</span>',
};
$postForm = static function (string $action, array $fields, string $icon, string $btnClass, string $title, string $confirm = '') use ($back): string {
    $html = '<form method="post" class="d-inline" action="' . e(url($back)) . '">' . Security::csrfField()
        . '<input type="hidden" name="action" value="' . e($action) . '">';
    foreach ($fields as $name => $value) {
        $html .= '<input type="hidden" name="' . e($name) . '" value="' . e((string) $value) . '">';
    }
    return $html . '<button class="btn btn-sm ' . e($btnClass) . '" title="' . e($title) . '" aria-label="' . e($title) . '"'
        . ($confirm !== '' ? ' data-confirm="' . e($confirm) . '"' : '') . '><i class="bi ' . e($icon) . '"></i></button></form>';
};

include __DIR__ . '/../includes/header.php';
?>

<div class="hf-page-head">
    <div>
        <h2>Menaxhimi i mjeshtrave</h2>
        <p>Aprovoni profilet e reja, jepni shenjën “I verifikuar”, pezulloni llogari dhe shikoni performancën e secilit.</p>
    </div>
    <form class="d-flex gap-2" method="get" action="<?= e(url('admin/mjeshtrit.php')) ?>">
        <?php if ($status !== ''): ?><input type="hidden" name="statusi" value="<?= e($status) ?>"><?php endif; ?>
        <input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Kërko emër, profesion, qytet…" maxlength="100" style="min-width:240px">
        <button class="btn btn-hf-navy" aria-label="Kërko"><i class="bi bi-search"></i></button>
    </form>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3 reveal"><?= statCard('bi-people', (string) array_sum($counts), 'Mjeshtra gjithsej', '') ?></div>
    <div class="col-6 col-xl-3 reveal"><?= statCard('bi-hourglass-split', (string) $counts['pritje'], 'Në pritje të aprovimit', 'orange') ?></div>
    <div class="col-6 col-xl-3 reveal"><?= statCard('bi-patch-check', (string) $counts['aprovuar'], 'Të aprovuar', 'green') ?></div>
    <div class="col-6 col-xl-3 reveal"><?= statCard('bi-x-octagon', (string) $counts['refuzuar'], 'Të refuzuar', 'red') ?></div>
</div>

<ul class="nav hf-tabs mb-4">
    <li class="nav-item"><a class="nav-link <?= $status === '' ? 'active' : '' ?>" href="<?= e(url('admin/mjeshtrit.php' . ($q !== '' ? '?q=' . rawurlencode($q) : ''))) ?>">Të gjithë (<?= array_sum($counts) ?>)</a></li>
    <?php foreach (['pritje' => 'Në pritje', 'aprovuar' => 'Aprovuar', 'refuzuar' => 'Refuzuar'] as $key => $label): ?>
        <li class="nav-item"><a class="nav-link <?= $status === $key ? 'active' : '' ?>" href="<?= e(url('admin/mjeshtrit.php?' . http_build_query(array_filter(['statusi' => $key, 'q' => $q])))) ?>"><?= e($label) ?> (<?= (int) $counts[$key] ?>)</a></li>
    <?php endforeach; ?>
</ul>

<?php if ($pending !== []): ?>
    <div class="hf-card hf-card-pad mb-4 reveal" style="border-color:#f7d8b1;background:#fffaf3">
        <h3 class="h5 mb-3"><i class="bi bi-hourglass-split" style="color:#c97a2b"></i> Kërkesa për aprovim (<?= count($pending) ?>)</h3>
        <div class="row g-3">
            <?php foreach ($pending as $p): ?>
                <div class="col-lg-6">
                    <div class="hf-booking-card h-100 d-flex flex-column">
                        <div class="d-flex gap-3 mb-2">
                            <img src="<?= e(craftsmanImageSrc($p)) ?>" alt="Foto e <?= e($p['Emri'] . ' ' . $p['Mbiemri']) ?>" style="width:64px;height:64px;border-radius:14px;object-fit:cover;object-position:center 20%">
                            <div class="min-w-0">
                                <strong class="text-navy d-block"><?= e($p['Emri'] . ' ' . $p['Mbiemri']) ?></strong>
                                <span class="small text-secondary d-block"><?= e($p['Profesioni']) ?> · <?= e($p['Kategoria']) ?></span>
                                <span class="small text-secondary"><i class="bi bi-geo-alt"></i> <?= e((string) $p['Qyteti']) ?> · <?= (int) $p['PervojaVite'] ?> vite · <?= (int) $p['Sherbime'] ?> shërbime</span>
                            </div>
                        </div>
                        <p class="small mb-3"><?= e(mb_substr((string) $p['Biografia'], 0, 190)) ?><?= mb_strlen((string) $p['Biografia']) > 190 ? '…' : '' ?></p>
                        <div class="small text-secondary mb-3"><i class="bi bi-envelope"></i> <?= e($p['Email']) ?> · Aplikoi më <?= e(formatDateSq((string) $p['KrijuarMe'])) ?></div>
                        <div class="mt-auto d-flex flex-wrap gap-2">
                            <form method="post" action="<?= e(url($back)) ?>"><?= Security::csrfField() ?><input type="hidden" name="action" value="aprovo"><input type="hidden" name="mjeshtri" value="<?= (int) $p['ID_Mjeshtri'] ?>"><input type="hidden" name="statusi_aprovimit" value="aprovuar"><button class="btn btn-sm btn-hf-primary"><i class="bi bi-check2"></i> Aprovo</button></form>
                            <form method="post" action="<?= e(url($back)) ?>"><?= Security::csrfField() ?><input type="hidden" name="action" value="aprovo"><input type="hidden" name="mjeshtri" value="<?= (int) $p['ID_Mjeshtri'] ?>"><input type="hidden" name="statusi_aprovimit" value="refuzuar"><button class="btn btn-sm btn-hf-danger" data-confirm="Refuzoni këtë profil?"><i class="bi bi-x"></i> Refuzo</button></form>
                            <a class="btn btn-sm btn-hf-outline ms-auto" href="<?= e(url('mjeshtri.php?id=' . (int) $p['ID_Mjeshtri'])) ?>"><i class="bi bi-eye"></i> Shiko profilin</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<div class="hf-card overflow-hidden reveal">
    <div class="hf-table-wrap">
        <table class="table hf-table align-middle mb-0">
            <thead>
            <tr><th>Mjeshtri</th><th>Kategoria</th><th>Përvoja</th><th>Vlerësimi</th><th>Rezervime</th><th>Statusi</th><th class="text-end">Veprime</th></tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r): $fullName = $r['Emri'] . ' ' . $r['Mbiemri']; ?>
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <img src="<?= e(craftsmanImageSrc($r)) ?>" alt="Foto e <?= e($fullName) ?>" style="width:42px;height:42px;border-radius:12px;object-fit:cover;object-position:center 20%">
                            <div class="min-w-0">
                                <div class="fw-semibold text-navy text-nowrap"><?= e($fullName) ?></div>
                                <div class="small text-secondary"><?= e($r['Email']) ?> · <?= e((string) $r['Qyteti']) ?></div>
                            </div>
                        </div>
                    </td>
                    <td><div class="fw-semibold small"><?= e($r['Kategoria']) ?></div><div class="small text-secondary"><?= e($r['Profesioni']) ?></div></td>
                    <td class="text-nowrap"><?= (int) $r['PervojaVite'] ?> vite</td>
                    <td class="text-nowrap"><?= renderStars((float) $r['VleresimiMesatar']) ?> <span class="small text-secondary"><?= e(number_format((float) $r['VleresimiMesatar'], 1, ',', '')) ?> (<?= (int) $r['NumriVleresimeve'] ?>)</span></td>
                    <td class="small text-nowrap"><strong><?= (int) $r['Rezervime'] ?></strong> gjithsej<div class="text-secondary"><?= (int) $r['Perfunduara'] ?> përfunduar</div></td>
                    <td>
                        <?= $approvalBadge((string) $r['StatusiAprovimit']) ?>
                        <?php if ((int) $r['Verifikuar'] === 1): ?><span class="hf-badge hf-badge-accepted ms-1"><i class="bi bi-patch-check-fill"></i> Verifikuar</span><?php endif; ?>
                        <?php if ($r['LlogariaStatusi'] !== 'aktiv'): ?><span class="hf-badge hf-badge-cancelled ms-1">Pezulluar</span><?php endif; ?>
                    </td>
                    <td class="text-end">
                        <div class="d-inline-flex flex-wrap gap-1 justify-content-end" style="max-width:230px">
                            <?php if ($r['StatusiAprovimit'] !== 'aprovuar'): ?>
                                <?= $postForm('aprovo', ['mjeshtri' => $r['ID_Mjeshtri'], 'statusi_aprovimit' => 'aprovuar'], 'bi-check2', 'btn-hf-primary', 'Aprovo') ?>
                            <?php endif; ?>
                            <?php if ($r['StatusiAprovimit'] !== 'refuzuar'): ?>
                                <?= $postForm('aprovo', ['mjeshtri' => $r['ID_Mjeshtri'], 'statusi_aprovimit' => 'refuzuar'], 'bi-x-lg', 'btn-hf-outline', 'Refuzo', 'Refuzoni këtë profil?') ?>
                            <?php endif; ?>
                            <?php if ($r['StatusiAprovimit'] === 'aprovuar'): ?>
                                <?php if ((int) $r['Verifikuar'] === 1): ?>
                                    <?= $postForm('verifiko', ['mjeshtri' => $r['ID_Mjeshtri'], 'vlera' => '0'], 'bi-patch-minus', 'btn-hf-outline', 'Hiq verifikimin', 'Hiqet shenja “I verifikuar”?') ?>
                                <?php else: ?>
                                    <?= $postForm('verifiko', ['mjeshtri' => $r['ID_Mjeshtri'], 'vlera' => '1'], 'bi-patch-check', 'btn-hf-outline', 'Verifiko') ?>
                                <?php endif; ?>
                            <?php endif; ?>
                            <a class="btn btn-sm btn-hf-outline" href="<?= e(url('mjeshtri.php?id=' . (int) $r['ID_Mjeshtri'])) ?>" title="Shiko profilin" aria-label="Shiko profilin"><i class="bi bi-eye"></i></a>
                            <a class="btn btn-sm btn-hf-outline" href="<?= e(url('mesazhet.php?with=' . (int) $r['ID_Perdoruesi'])) ?>" title="Dërgo mesazh" aria-label="Dërgo mesazh"><i class="bi bi-chat-dots"></i></a>
                            <a class="btn btn-sm btn-hf-outline" href="<?= e(url('admin/perdoruesit.php?edit=' . (int) $r['ID_Perdoruesi'] . '#ndrysho')) ?>" title="Ndrysho të dhënat" aria-label="Ndrysho të dhënat"><i class="bi bi-pencil"></i></a>
                            <?= $postForm('llogaria', ['id' => $r['ID_Perdoruesi']], 'bi-power', 'btn-hf-outline', $r['LlogariaStatusi'] === 'aktiv' ? 'Pezullo llogarinë' : 'Aktivizo llogarinë') ?>
                            <?= $postForm('fshi', ['id' => $r['ID_Perdoruesi']], 'bi-trash', 'btn-hf-danger', 'Fshi mjeshtrin', 'Fshi mjeshtrin me të gjitha shërbimet dhe rezervimet e tij? Ky veprim nuk kthehet.') ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($rows === []): ?>
                <tr><td colspan="7" class="text-center text-secondary py-4">Asnjë mjeshtër nuk përputhet me kërkimin.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php';
