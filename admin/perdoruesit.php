<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';

Auth::requireRole(Auth::ROLE_ADMIN);
$adminId = (int) Auth::id();
$pageTitle = 'Përdoruesit';
$layout = 'panel';
$cities = allCities();

$tab = (string) (filter_input(INPUT_GET, 'tab', FILTER_UNSAFE_RAW) ?? 'perdoruesit');
if (!in_array($tab, ['perdoruesit', 'mjeshtra', 'klientet'], true)) {
    $tab = 'perdoruesit';
}
$roleFilter = ['mjeshtra' => 'mjeshter', 'klientet' => 'klient'][$tab] ?? '';
$q = mb_substr(trim((string) (filter_input(INPUT_GET, 'q', FILTER_UNSAFE_RAW) ?? '')), 0, 100);
$back = 'admin/perdoruesit.php?tab=' . $tab;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);
    try {
        if ($action === 'krijo') {
            $d = postData(['emri' => FILTER_DEFAULT, 'mbiemri' => FILTER_DEFAULT, 'email' => FILTER_DEFAULT, 'telefoni' => FILTER_DEFAULT, 'qyteti' => FILTER_DEFAULT, 'roli' => FILTER_DEFAULT]);
            $d['fjalekalimi'] = (string) ($_POST['fjalekalimi'] ?? '');
            $v = (new Validator())
                ->required('emri', $d['emri'] ?? '', 'Emri')->length('emri', $d['emri'] ?? '', 'Emri', 2, 60)
                ->required('mbiemri', $d['mbiemri'] ?? '', 'Mbiemri')->length('mbiemri', $d['mbiemri'] ?? '', 'Mbiemri', 2, 60)
                ->required('email', $d['email'] ?? '', 'Email')->email('email', $d['email'] ?? '')
                ->phone('telefoni', $d['telefoni'] ?? '')
                ->inList('roli', $d['roli'] ?? 'klient', ['klient', 'admin'], 'Roli')
                ->password('fjalekalimi', $d['fjalekalimi']);
            if (!$v->passes()) {
                throw new AppException($v->first());
            }
            Admin::createUser($d);
            flash('success', 'Përdoruesi i ri u krijua me sukses.');
        } elseif ($action === 'ruaj') {
            $d = postData(['emri' => FILTER_DEFAULT, 'mbiemri' => FILTER_DEFAULT, 'email' => FILTER_DEFAULT, 'telefoni' => FILTER_DEFAULT, 'qyteti' => FILTER_DEFAULT]);
            $d['statusi'] = ($_POST['statusi'] ?? '') === 'pezulluar' ? 'pezulluar' : 'aktiv';
            $v = (new Validator())
                ->required('emri', $d['emri'] ?? '', 'Emri')->length('emri', $d['emri'] ?? '', 'Emri', 2, 60)
                ->required('mbiemri', $d['mbiemri'] ?? '', 'Mbiemri')->length('mbiemri', $d['mbiemri'] ?? '', 'Mbiemri', 2, 60)
                ->required('email', $d['email'] ?? '', 'Email')->email('email', $d['email'] ?? '')
                ->phone('telefoni', $d['telefoni'] ?? '');
            if (!$v->passes()) {
                throw new AppException($v->first());
            }
            Admin::updateUser($id, $d);
            flash('success', 'Të dhënat e përdoruesit u përditësuan.');
        } elseif ($action === 'statusi') {
            $newStatus = Admin::toggleUserStatus($id, $adminId);
            flash('success', 'Llogaria u ' . ($newStatus === 'aktiv' ? 'aktivizua' : 'pezullua') . '.');
        } elseif ($action === 'fshi') {
            Admin::deleteUser($id, $adminId);
            flash('success', 'Përdoruesi u fshi së bashku me të dhënat e lidhura.');
        } elseif ($action === 'aprovo') {
            $status = (string) ($_POST['statusi_aprovimit'] ?? '');
            Admin::setCraftsmanStatus((int) ($_POST['mjeshtri'] ?? 0), $status);
            flash('success', 'Statusi i aprovimit u ruajt.');
        } else {
            throw new AppException('Veprimi nuk njihet.');
        }
    } catch (AppException $e) {
        flash('danger', $e->getMessage());
    }
    redirect($back . ($q !== '' ? '&q=' . rawurlencode($q) : ''));
}

$editId = (int) (filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT) ?: 0);
$users = Admin::users($roleFilter, $q);
$editing = null;
foreach ($users as $u) {
    if ((int) $u['ID_Perdoruesi'] === $editId) {
        $editing = $u;
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="hf-page-head">
    <div>
        <h2><?= $tab === 'mjeshtra' ? 'Mjeshtrit' : ($tab === 'klientet' ? 'Klientët' : 'Të gjithë përdoruesit') ?></h2>
        <p>Shikoni, ndryshoni, pezulloni ose fshini llogaritë. Mjeshtrat mund të aprovohen ose refuzohen.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <form class="d-flex gap-2" method="get" action="<?= e(url('admin/perdoruesit.php')) ?>">
            <input type="hidden" name="tab" value="<?= e($tab) ?>">
            <input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Kërko emër ose email…" maxlength="100" style="min-width:220px">
            <button class="btn btn-hf-navy" aria-label="Kërko"><i class="bi bi-search"></i></button>
        </form>
        <button class="btn btn-hf-primary" type="button" data-bs-toggle="collapse" data-bs-target="#newUserBox"><i class="bi bi-person-plus"></i> Shto përdorues</button>
    </div>
</div>

<ul class="nav hf-tabs mb-4">
    <?php foreach (['perdoruesit' => 'Të gjithë', 'mjeshtra' => 'Mjeshtrit', 'klientet' => 'Klientët'] as $key => $label): ?>
        <?php $tabHref = $key === 'mjeshtra' ? 'admin/mjeshtrit.php' : ($key === 'klientet' ? 'admin/klientet.php' : 'admin/perdoruesit.php?tab=' . $key); ?>
        <li class="nav-item"><a class="nav-link <?= $tab === $key ? 'active' : '' ?>" href="<?= e(url($tabHref)) ?>"><?= e($label) ?></a></li>
    <?php endforeach; ?>
</ul>

<div class="collapse mb-4" id="newUserBox">
    <div class="hf-card hf-card-pad">
        <h3 class="h5 mb-3"><i class="bi bi-person-plus text-teal"></i> Krijo përdorues të ri</h3>
        <form method="post" action="<?= e(url($back)) ?>" class="row g-3">
            <?= Security::csrfField() ?>
            <input type="hidden" name="action" value="krijo">
            <div class="col-md-3"><label class="form-label">Emri *</label><input class="form-control" name="emri" required maxlength="60"></div>
            <div class="col-md-3"><label class="form-label">Mbiemri *</label><input class="form-control" name="mbiemri" required maxlength="60"></div>
            <div class="col-md-3"><label class="form-label">Email *</label><input class="form-control" type="email" name="email" required></div>
            <div class="col-md-3"><label class="form-label">Telefoni</label><input class="form-control" name="telefoni" placeholder="+383 44 ..."></div>
            <div class="col-md-3"><label class="form-label">Qyteti</label><select class="form-select" name="qyteti"><?php foreach ($cities as $c): ?><option><?= e($c) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-3"><label class="form-label">Roli *</label><select class="form-select" name="roli"><option value="klient">Klient</option><option value="admin">Administrator</option></select></div>
            <div class="col-md-3"><label class="form-label">Fjalëkalimi *</label><input class="form-control" type="password" name="fjalekalimi" required minlength="8" placeholder="Min. 8 karaktere"></div>
            <div class="col-md-3 d-flex align-items-end"><button class="btn btn-hf-primary w-100" type="submit"><i class="bi bi-check2"></i> Krijo</button></div>
        </form>
    </div>
</div>

<?php if ($editing): ?>
    <div class="hf-card hf-card-pad mb-4" id="ndrysho">
        <h3 class="h5 mb-3"><i class="bi bi-pencil-square text-teal"></i> Ndrysho përdoruesin #<?= (int) $editing['ID_Perdoruesi'] ?></h3>
        <form method="post" action="<?= e(url($back)) ?>" class="row g-3">
            <?= Security::csrfField() ?>
            <input type="hidden" name="action" value="ruaj">
            <input type="hidden" name="id" value="<?= (int) $editing['ID_Perdoruesi'] ?>">
            <div class="col-md-3"><label class="form-label">Emri</label><input class="form-control" name="emri" required maxlength="60" value="<?= e($editing['Emri']) ?>"></div>
            <div class="col-md-3"><label class="form-label">Mbiemri</label><input class="form-control" name="mbiemri" required maxlength="60" value="<?= e($editing['Mbiemri']) ?>"></div>
            <div class="col-md-3"><label class="form-label">Email</label><input class="form-control" type="email" name="email" required value="<?= e($editing['Email']) ?>"></div>
            <div class="col-md-3"><label class="form-label">Telefoni</label><input class="form-control" name="telefoni" value="<?= e((string) $editing['Telefoni']) ?>"></div>
            <div class="col-md-3">
                <label class="form-label">Statusi i llogarisë</label>
                <select class="form-select" name="statusi"><option value="aktiv" <?= $editing['Statusi'] === 'aktiv' ? 'selected' : '' ?>>Aktiv</option><option value="pezulluar" <?= $editing['Statusi'] === 'pezulluar' ? 'selected' : '' ?>>Pezulluar</option></select>
            </div>
            <div class="col-md-3"><label class="form-label">Qyteti</label><select class="form-select" name="qyteti"><?php foreach ($cities as $c): ?><option <?= $editing['Qyteti'] === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></div>
            <div class="col-12 d-flex gap-2"><button class="btn btn-hf-primary"><i class="bi bi-save"></i> Ruaj</button><a class="btn btn-hf-outline" href="<?= e(url($back)) ?>">Anulo</a></div>
        </form>
    </div>
<?php endif; ?>

<div class="hf-card overflow-hidden reveal">
    <div class="hf-table-wrap">
        <table class="table hf-table align-middle mb-0">
            <thead>
            <tr><th>Përdoruesi</th><th>Roli</th><th>Qyteti</th><th>Regjistruar</th><th>Statusi</th><th class="text-end">Veprime</th></tr>
            </thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <?= avatar($u['Emri'] . ' ' . $u['Mbiemri'], $u['Avatari'] ?? null, 'hf-avatar-sm') ?>
                            <div><div class="fw-semibold text-navy"><?= e($u['Emri'] . ' ' . $u['Mbiemri']) ?></div><div class="small text-secondary"><?= e($u['Email']) ?></div></div>
                        </div>
                    </td>
                    <td><span class="hf-tag"><?= e($u['RoliEmri']) ?></span></td>
                    <td><?= e((string) $u['Qyteti']) ?></td>
                    <td class="small text-nowrap"><?= e(formatDateSq((string) $u['KrijuarMe'])) ?></td>
                    <td>
                        <?php if ($u['Roli'] === 'mjeshter'): ?>
                            <span class="hf-badge <?= $u['StatusiAprovimit'] === 'aprovuar' ? 'hf-badge-done' : ($u['StatusiAprovimit'] === 'refuzuar' ? 'hf-badge-rejected' : 'hf-badge-pending') ?>"><?= e(ucfirst((string) $u['StatusiAprovimit'])) ?></span>
                        <?php endif; ?>
                        <span class="hf-badge <?= $u['Statusi'] === 'aktiv' ? 'hf-badge-done' : 'hf-badge-cancelled' ?> ms-1"><?= $u['Statusi'] === 'aktiv' ? 'Aktiv' : 'Pezulluar' ?></span>
                    </td>
                    <td class="text-end text-nowrap">
                        <?php if ($u['Roli'] === 'mjeshter' && $u['ID_Mjeshtri']): ?>
                            <form method="post" class="d-inline" action="<?= e(url($back)) ?>"><?= Security::csrfField() ?><input type="hidden" name="action" value="aprovo"><input type="hidden" name="mjeshtri" value="<?= (int) $u['ID_Mjeshtri'] ?>"><input type="hidden" name="statusi_aprovimit" value="aprovuar"><button class="btn btn-sm btn-hf-primary" title="Aprovo"><i class="bi bi-check2"></i></button></form>
                            <form method="post" class="d-inline" action="<?= e(url($back)) ?>"><?= Security::csrfField() ?><input type="hidden" name="action" value="aprovo"><input type="hidden" name="mjeshtri" value="<?= (int) $u['ID_Mjeshtri'] ?>"><input type="hidden" name="statusi_aprovimit" value="refuzuar"><button class="btn btn-sm btn-hf-outline" title="Refuzo"><i class="bi bi-x"></i></button></form>
                        <?php endif; ?>
                        <a class="btn btn-sm btn-hf-outline" href="<?= e(url($back . '&edit=' . (int) $u['ID_Perdoruesi'] . '#ndrysho')) ?>" title="Ndrysho"><i class="bi bi-pencil"></i></a>
                        <?php if ((int) $u['ID_Perdoruesi'] !== $adminId): ?>
                            <form method="post" class="d-inline" action="<?= e(url($back)) ?>"><?= Security::csrfField() ?><input type="hidden" name="action" value="statusi"><input type="hidden" name="id" value="<?= (int) $u['ID_Perdoruesi'] ?>"><button class="btn btn-sm btn-hf-outline" title="Aktivizo/Pezullo"><i class="bi bi-power"></i></button></form>
                            <?php if ((int) $u['ID_Roli'] !== 3): ?>
                            <form method="post" class="d-inline" action="<?= e(url($back)) ?>"><?= Security::csrfField() ?><input type="hidden" name="action" value="fshi"><input type="hidden" name="id" value="<?= (int) $u['ID_Perdoruesi'] ?>"><button class="btn btn-sm btn-hf-danger" data-confirm="Fshi përdoruesin dhe të gjitha të dhënat e lidhura?" title="Fshi"><i class="bi bi-trash"></i></button></form>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($users === []): ?><tr><td colspan="6" class="text-center text-secondary py-4">Asnjë përdorues nuk u gjet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php';
