<?php
declare(strict_types=1);

/**
 * HOMEFIX - Përdoruesit (admin): krijimi, ndryshimi, pezullimi dhe fshirja e llogarive.
 */
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

Auth::requireRole(Auth::ROLE_ADMIN);
$adminId = (int) Auth::id();
$pageTitle = t('Përdoruesit');
$layout = 'panel';
$cities = allCities();

// Skeda filtron sipas rolit; kërkimi ruhet edhe pas një veprimi
$tab = (string) (filter_input(INPUT_GET, 'tab', FILTER_UNSAFE_RAW) ?? 'perdoruesit');
if (!in_array($tab, ['perdoruesit', 'mjeshtra', 'klientet'], true)) {
    $tab = 'perdoruesit';
}
$roleFilter = ['mjeshtra' => 'mjeshter', 'klientet' => 'klient'][$tab] ?? '';
$q = mb_substr(trim((string) (filter_input(INPUT_GET, 'q', FILTER_UNSAFE_RAW) ?? '')), 0, 100);
$back = 'admin/perdoruesit.php?tab=' . $tab;

// Veprimet POST: krijo, ruaj, statusi, fshi, aprovo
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
            flash('success', $newStatus === 'aktiv' ? t('Llogaria u aktivizua.') : t('Llogaria u pezullua.'));
        } elseif ($action === 'fshi') {
            Admin::deleteUser($id, $adminId);
            flash('success', 'Përdoruesi u fshi së bashku me të dhënat e lidhura.');
        } elseif ($action === 'aprovo') {
            $status = (string) ($_POST['statusi_aprovimit'] ?? '');
            Admin::setCraftsmanStatus((int) ($_POST['mjeshtri'] ?? 0), $status);
            flash('success', 'Statusi i aprovimit u ruajt.');
        } else {
            throw new AppException(t('Veprimi nuk njihet.'));
        }
    } catch (AppException $e) {
        flash('danger', $e->getMessage());
    }
    redirect($back . ($q !== '' ? '&q=' . rawurlencode($q) : ''));
}

// Lista dhe përdoruesi në ndryshim (?edit=ID)
$editId = (int) (filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT) ?: 0);
$users = Admin::users($roleFilter, $q);
$editing = null;
foreach ($users as $u) {
    if ((int) $u['ID_Perdoruesi'] === $editId) {
        $editing = $u;
    }
}

include ROOT_PATH . '/includes/header.php';
?>

<div class="hf-page-head">
    <div>
        <h2><?= e($tab === 'mjeshtra' ? t('Mjeshtrit') : ($tab === 'klientet' ? t('Klientët') : t('Të gjithë përdoruesit'))) ?></h2>
        <p><?= e(t('Shikoni, ndryshoni, pezulloni ose fshini llogaritë. Mjeshtrat mund të aprovohen ose refuzohen.')) ?></p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <form class="d-flex gap-2" method="get" action="<?= e(url('admin/perdoruesit.php')) ?>">
            <input type="hidden" name="tab" value="<?= e($tab) ?>">
            <input class="form-control" name="q" value="<?= e($q) ?>" placeholder="<?= e(t('Kërko emër ose email…')) ?>" maxlength="100" style="min-width:220px">
            <button class="btn btn-hf-navy" aria-label="<?= e(t('Kërko')) ?>"><i class="bi bi-search"></i></button>
        </form>
        <button class="btn btn-hf-primary" type="button" data-bs-toggle="collapse" data-bs-target="#newUserBox"><i class="bi bi-person-plus"></i> <?= e(t('Shto përdorues')) ?></button>
    </div>
</div>

<!-- Skedat sipas rolit -->
<ul class="nav hf-tabs mb-4">
    <?php foreach (['perdoruesit' => 'Të gjithë', 'mjeshtra' => 'Mjeshtrit', 'klientet' => 'Klientët'] as $key => $label): ?>
        <?php $tabHref = $key === 'mjeshtra' ? 'admin/mjeshtrit.php' : ($key === 'klientet' ? 'admin/klientet.php' : 'admin/perdoruesit.php?tab=' . $key); ?>
        <li class="nav-item"><a class="nav-link <?= $tab === $key ? 'active' : '' ?>" href="<?= e(url($tabHref)) ?>"><?= e(t($label)) ?></a></li>
    <?php endforeach; ?>
</ul>

<!-- Forma: përdorues i ri (e mbyllur në fillim) -->
<div class="collapse mb-4" id="newUserBox">
    <div class="hf-card hf-card-pad">
        <h3 class="h5 mb-3"><i class="bi bi-person-plus text-teal"></i> <?= e(t('Krijo përdorues të ri')) ?></h3>
        <form method="post" action="<?= e(url($back)) ?>" class="row g-3">
            <?= Security::csrfField() ?>
            <input type="hidden" name="action" value="krijo">
            <div class="col-md-3"><label class="form-label"><?= e(t('Emri *')) ?></label><input class="form-control" name="emri" required maxlength="60"></div>
            <div class="col-md-3"><label class="form-label"><?= e(t('Mbiemri *')) ?></label><input class="form-control" name="mbiemri" required maxlength="60"></div>
            <div class="col-md-3"><label class="form-label"><?= e(t('Email *')) ?></label><input class="form-control" type="email" name="email" required></div>
            <div class="col-md-3"><label class="form-label"><?= e(t('Telefoni')) ?></label><input class="form-control" name="telefoni" placeholder="+383 44 ..."></div>
            <div class="col-md-3"><label class="form-label"><?= e(t('Qyteti')) ?></label><select class="form-select" name="qyteti"><?php foreach ($cities as $c): ?><option><?= e($c) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-3"><label class="form-label"><?= e(t('Roli *')) ?></label><select class="form-select" name="roli"><option value="klient"><?= e(t('Klient')) ?></option><option value="admin"><?= e(t('Administrator')) ?></option></select></div>
            <div class="col-md-3"><label class="form-label"><?= e(t('Fjalëkalimi *')) ?></label><input class="form-control" type="password" name="fjalekalimi" required minlength="8" placeholder="<?= e(t('Min. 8 karaktere')) ?>"></div>
            <div class="col-md-3 d-flex align-items-end"><button class="btn btn-hf-primary w-100" type="submit"><i class="bi bi-check2"></i> <?= e(t('Krijo')) ?></button></div>
        </form>
    </div>
</div>

<!-- Forma: ndryshimi i përdoruesit -->
<?php if ($editing): ?>
    <div class="hf-card hf-card-pad mb-4" id="ndrysho">
        <h3 class="h5 mb-3"><i class="bi bi-pencil-square text-teal"></i> <?= e(t('Ndrysho përdoruesin #{id}', ['id' => (int) $editing['ID_Perdoruesi']])) ?></h3>
        <form method="post" action="<?= e(url($back)) ?>" class="row g-3">
            <?= Security::csrfField() ?>
            <input type="hidden" name="action" value="ruaj">
            <input type="hidden" name="id" value="<?= (int) $editing['ID_Perdoruesi'] ?>">
            <div class="col-md-3"><label class="form-label"><?= e(t('Emri')) ?></label><input class="form-control" name="emri" required maxlength="60" value="<?= e($editing['Emri']) ?>"></div>
            <div class="col-md-3"><label class="form-label"><?= e(t('Mbiemri')) ?></label><input class="form-control" name="mbiemri" required maxlength="60" value="<?= e($editing['Mbiemri']) ?>"></div>
            <div class="col-md-3"><label class="form-label">Email</label><input class="form-control" type="email" name="email" required value="<?= e($editing['Email']) ?>"></div>
            <div class="col-md-3"><label class="form-label"><?= e(t('Telefoni')) ?></label><input class="form-control" name="telefoni" value="<?= e((string) $editing['Telefoni']) ?>"></div>
            <div class="col-md-3">
                <label class="form-label"><?= e(t('Statusi i llogarisë')) ?></label>
                <select class="form-select" name="statusi"><option value="aktiv" <?= $editing['Statusi'] === 'aktiv' ? 'selected' : '' ?>><?= e(t('Aktiv')) ?></option><option value="pezulluar" <?= $editing['Statusi'] === 'pezulluar' ? 'selected' : '' ?>><?= e(t('Pezulluar')) ?></option></select>
            </div>
            <div class="col-md-3"><label class="form-label"><?= e(t('Qyteti')) ?></label><select class="form-select" name="qyteti"><?php foreach ($cities as $c): ?><option value="<?= e($c) ?>" <?= $editing['Qyteti'] === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></div>
            <div class="col-12 d-flex gap-2"><button class="btn btn-hf-primary"><i class="bi bi-save"></i> <?= e(t('Ruaj')) ?></button><a class="btn btn-hf-outline" href="<?= e(url($back)) ?>"><?= e(t('Anulo')) ?></a></div>
        </form>
    </div>
<?php endif; ?>

<!-- Tabela e përdoruesve -->
<div class="hf-card overflow-hidden reveal">
    <div class="hf-table-wrap">
        <table class="table hf-table align-middle mb-0">
            <thead>
            <tr><th><?= e(t('Përdoruesi')) ?></th><th><?= e(t('Roli')) ?></th><th><?= e(t('Qyteti')) ?></th><th><?= e(t('Regjistruar')) ?></th><th><?= e(t('Statusi')) ?></th><th class="text-end"><?= e(t('Veprime')) ?></th></tr>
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
                    <td><span class="hf-tag"><?= e(td($u['RoliEmri'])) ?></span></td>
                    <td><?= e((string) $u['Qyteti']) ?></td>
                    <td class="small text-nowrap"><?= e(formatDate((string) $u['KrijuarMe'])) ?></td>
                    <td>
                        <?php if ($u['Roli'] === 'mjeshter'): ?>
                            <span class="hf-badge <?= $u['StatusiAprovimit'] === 'aprovuar' ? 'hf-badge-done' : ($u['StatusiAprovimit'] === 'refuzuar' ? 'hf-badge-rejected' : 'hf-badge-pending') ?>"><?= e(approvalLabel((string) $u['StatusiAprovimit'])) ?></span>
                        <?php endif; ?>
                        <span class="hf-badge <?= $u['Statusi'] === 'aktiv' ? 'hf-badge-done' : 'hf-badge-cancelled' ?> ms-1"><?= e($u['Statusi'] === 'aktiv' ? t('Aktiv') : t('Pezulluar')) ?></span>
                    </td>
                    <td class="text-end text-nowrap">
                        <?php if ($u['Roli'] === 'mjeshter' && $u['ID_Mjeshtri']): ?>
                            <form method="post" class="d-inline" action="<?= e(url($back)) ?>"><?= Security::csrfField() ?><input type="hidden" name="action" value="aprovo"><input type="hidden" name="mjeshtri" value="<?= (int) $u['ID_Mjeshtri'] ?>"><input type="hidden" name="statusi_aprovimit" value="aprovuar"><button class="btn btn-sm btn-hf-primary" title="<?= e(t('Aprovo')) ?>"><i class="bi bi-check2"></i></button></form>
                            <form method="post" class="d-inline" action="<?= e(url($back)) ?>"><?= Security::csrfField() ?><input type="hidden" name="action" value="aprovo"><input type="hidden" name="mjeshtri" value="<?= (int) $u['ID_Mjeshtri'] ?>"><input type="hidden" name="statusi_aprovimit" value="refuzuar"><button class="btn btn-sm btn-hf-outline" title="<?= e(t('Refuzo')) ?>"><i class="bi bi-x"></i></button></form>
                        <?php endif; ?>
                        <a class="btn btn-sm btn-hf-outline" href="<?= e(url($back . '&edit=' . (int) $u['ID_Perdoruesi'] . '#ndrysho')) ?>" title="<?= e(t('Ndrysho')) ?>"><i class="bi bi-pencil"></i></a>
                        <?php if ((int) $u['ID_Perdoruesi'] !== $adminId): ?>
                            <form method="post" class="d-inline" action="<?= e(url($back)) ?>"><?= Security::csrfField() ?><input type="hidden" name="action" value="statusi"><input type="hidden" name="id" value="<?= (int) $u['ID_Perdoruesi'] ?>"><button class="btn btn-sm btn-hf-outline" title="<?= e(t('Aktivizo/Pezullo')) ?>"><i class="bi bi-power"></i></button></form>
                            <?php if ((int) $u['ID_Roli'] !== 3): ?>
                            <form method="post" class="d-inline" action="<?= e(url($back)) ?>"><?= Security::csrfField() ?><input type="hidden" name="action" value="fshi"><input type="hidden" name="id" value="<?= (int) $u['ID_Perdoruesi'] ?>"><button class="btn btn-sm btn-hf-danger" data-confirm="<?= e(t('Fshi përdoruesin dhe të gjitha të dhënat e lidhura?')) ?>" title="<?= e(t('Fshi')) ?>"><i class="bi bi-trash"></i></button></form>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($users === []): ?><tr><td colspan="6" class="text-center text-secondary py-4"><?= e(t('Asnjë përdorues nuk u gjet.')) ?></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include ROOT_PATH . '/includes/footer.php';
