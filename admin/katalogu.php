<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';

Auth::requireRole(Auth::ROLE_ADMIN);
$pageTitle = 'Kategoritë & Shërbimet';
$layout = 'panel';

$tab = (string) (filter_input(INPUT_GET, 'tab', FILTER_UNSAFE_RAW) ?? 'kategorite');
if (!in_array($tab, ['kategorite', 'sherbimet'], true)) {
    $tab = 'kategorite';
}
$back = 'admin/katalogu.php?tab=' . $tab;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);
    try {
        if ($action === 'kat_ruaj') {
            $d = postData(['emri' => FILTER_DEFAULT, 'ikona' => FILTER_DEFAULT, 'pershkrimi' => FILTER_DEFAULT]);
            $d['aktive'] = !empty($_POST['aktive']) ? 1 : 0;
            $d['ikona'] = preg_match('/^bi-[a-z0-9-]+$/', (string) $d['ikona']) ? $d['ikona'] : 'bi-tools';
            $v = (new Validator())
                ->required('emri', $d['emri'] ?? '', 'Emri i kategorisë')
                ->length('emri', $d['emri'] ?? '', 'Emri i kategorisë', 2, 80)
                ->length('pershkrimi', $d['pershkrimi'] ?? '', 'Përshkrimi', 0, 255);
            if (!$v->passes()) {
                throw new AppException($v->first());
            }
            Admin::saveCategory($d, $id ?: null);
            flash('success', $id ? 'Kategoria u përditësua.' : 'Kategoria u krijua.');
        } elseif ($action === 'kat_fshi') {
            Admin::deleteCategory($id);
            flash('success', 'Kategoria u fshi.');
        } elseif ($action === 'sh_ruaj') {
            $d = postData([
                'titulli' => FILTER_DEFAULT, 'pershkrimi' => FILTER_DEFAULT,
                'mjeshtri' => ['filter' => FILTER_VALIDATE_INT],
                'kategoria' => ['filter' => FILTER_VALIDATE_INT],
                'cmimi' => ['filter' => FILTER_VALIDATE_FLOAT],
                'kohezgjatja' => ['filter' => FILTER_VALIDATE_FLOAT],
            ]);
            $d['aktiv'] = !empty($_POST['aktiv']) ? 1 : 0;
            $v = (new Validator())
                ->required('titulli', $d['titulli'] ?? '', 'Titulli')->length('titulli', $d['titulli'] ?? '', 'Titulli', 3, 150)
                ->number('mjeshtri', $d['mjeshtri'] ?? null, 'Mjeshtri', 1, 999999)
                ->number('kategoria', $d['kategoria'] ?? null, 'Kategoria', 1, 999999)
                ->number('cmimi', $d['cmimi'] ?? null, 'Çmimi', 0, 10000)
                ->number('kohezgjatja', $d['kohezgjatja'] ?? null, 'Kohëzgjatja', 0.5, 24);
            if (!$v->passes()) {
                throw new AppException($v->first());
            }
            Admin::saveService($d, $id ?: null);
            flash('success', $id ? 'Shërbimi u përditësua.' : 'Shërbimi u krijua.');
        } elseif ($action === 'sh_aktivo') {
            Admin::toggleService($id);
            flash('success', 'Statusi i shërbimit u ndryshua.');
        } elseif ($action === 'sh_fshi') {
            $result = Admin::deleteService($id);
            flash('success', 'Shërbimi u ' . $result . '.');
        } else {
            throw new AppException('Veprimi nuk njihet.');
        }
    } catch (AppException $e) {
        flash('danger', $e->getMessage());
    }
    redirect($back);
}

$editId = (int) (filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT) ?: 0);
$categories = Admin::categories();
$editing = null;
foreach ($categories as $c) {
    if ((int) $c['ID_Kategoria'] === $editId) {
        $editing = $c;
    }
}
$services = Admin::services();
$craftsmenList = Admin::craftsmenList();
$editingService = null;
if ($tab === 'sherbimet' && $editId > 0) {
    foreach ($services as $s) {
        if ((int) $s['ID_Sherbimi'] === $editId) {
            $editingService = $s;
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="hf-page-head">
    <div>
        <h2>Katalogu i shërbimeve</h2>
        <p>Menaxhoni kategoritë (CRUD) dhe shërbimet e ofruara nga mjeshtrat.</p>
    </div>
</div>

<ul class="nav hf-tabs mb-4">
    <li class="nav-item"><a class="nav-link <?= $tab === 'kategorite' ? 'active' : '' ?>" href="<?= e(url('admin/katalogu.php?tab=kategorite')) ?>">Kategoritë (<?= count($categories) ?>)</a></li>
    <li class="nav-item"><a class="nav-link <?= $tab === 'sherbimet' ? 'active' : '' ?>" href="<?= e(url('admin/katalogu.php?tab=sherbimet')) ?>">Shërbimet (<?= count($services) ?>)</a></li>
</ul>

<?php if ($tab === 'kategorite'): ?>
<div class="row g-4">
    <div class="col-xl-4">
        <div class="hf-card hf-card-pad hf-side-box" id="forma">
            <h3 class="h5 mb-3"><?= $editing ? '<i class="bi bi-pencil-square text-teal"></i> Ndrysho kategorinë' : '<i class="bi bi-plus-circle text-teal"></i> Kategori e re' ?></h3>
            <form method="post" action="<?= e(url($back)) ?>" class="row g-3">
                <?= Security::csrfField() ?>
                <input type="hidden" name="action" value="kat_ruaj">
                <input type="hidden" name="id" value="<?= (int) ($editing['ID_Kategoria'] ?? 0) ?>">
                <div class="col-12"><label class="form-label" for="kEmri">Emri *</label><input class="form-control" id="kEmri" name="emri" required maxlength="80" value="<?= e($editing['Emri'] ?? '') ?>"></div>
                <div class="col-12">
                    <label class="form-label" for="kIkona">Ikona (Bootstrap Icons)</label>
                    <input class="form-control" id="kIkona" name="ikona" list="ikonat" value="<?= e($editing['Ikona'] ?? 'bi-tools') ?>" placeholder="bi-tools">
                    <datalist id="ikonat"><option value="bi-lightning-charge"><option value="bi-droplet-half"><option value="bi-brush"><option value="bi-bricks"><option value="bi-box-seam"><option value="bi-thermometer-snow"><option value="bi-house-gear"><option value="bi-stars"><option value="bi-tree"><option value="bi-tools"></datalist>
                </div>
                <div class="col-12"><label class="form-label" for="kPer">Përshkrimi</label><textarea class="form-control" id="kPer" name="pershkrimi" rows="3" maxlength="255"><?= e((string) ($editing['Pershkrimi'] ?? '')) ?></textarea></div>
                <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="kAkt" name="aktive" value="1" <?= !$editing || (int) $editing['Aktive'] === 1 ? 'checked' : '' ?>><label class="form-check-label fw-semibold" for="kAkt">Kategoria është aktive</label></div></div>
                <div class="col-12 d-flex gap-2"><button class="btn btn-hf-primary flex-fill"><i class="bi bi-save"></i> <?= $editing ? 'Ruaj' : 'Krijo' ?></button><?php if ($editing): ?><a class="btn btn-hf-outline" href="<?= e(url($back)) ?>">Anulo</a><?php endif; ?></div>
            </form>
        </div>
    </div>
    <div class="col-xl-8">
        <div class="hf-card overflow-hidden">
            <div class="hf-table-wrap">
                <table class="table hf-table align-middle mb-0">
                    <thead><tr><th>Kategoria</th><th>Mjeshtra</th><th>Shërbime</th><th>Statusi</th><th class="text-end">Veprime</th></tr></thead>
                    <tbody>
                    <?php foreach ($categories as $c): ?>
                        <tr>
                            <td><div class="d-flex align-items-center gap-2"><span class="hf-stat-icon" style="width:38px;height:38px;font-size:1rem"><i class="bi <?= e($c['Ikona']) ?>"></i></span><div><div class="fw-semibold text-navy"><?= e($c['Emri']) ?></div><div class="small text-secondary">/<?= e($c['Slug']) ?></div></div></div></td>
                            <td><?= (int) $c['Mjeshtra'] ?></td>
                            <td><?= (int) $c['Sherbime'] ?></td>
                            <td><?= (int) $c['Aktive'] ? '<span class="hf-badge hf-badge-done">Aktive</span>' : '<span class="hf-badge">Joaktive</span>' ?></td>
                            <td class="text-end text-nowrap">
                                <a class="btn btn-sm btn-hf-outline" href="<?= e(url($back . '&edit=' . (int) $c['ID_Kategoria'] . '#forma')) ?>"><i class="bi bi-pencil"></i></a>
                                <form method="post" class="d-inline" action="<?= e(url($back)) ?>"><?= Security::csrfField() ?><input type="hidden" name="action" value="kat_fshi"><input type="hidden" name="id" value="<?= (int) $c['ID_Kategoria'] ?>"><button class="btn btn-sm btn-hf-danger" data-confirm="Fshi kategorinë? Kjo mund të dështojë nëse ka shërbime të lidhura." title="Fshi"><i class="bi bi-trash"></i></button></form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php else: ?>
<div class="hf-card hf-card-pad mb-4" id="shForma">
    <h3 class="h5 mb-3"><?= $editingService ? '<i class="bi bi-pencil-square text-teal"></i> Ndrysho shërbimin' : '<i class="bi bi-plus-circle text-teal"></i> Shto shërbim të ri' ?></h3>
    <form method="post" action="<?= e(url($back)) ?>" class="row g-3">
        <?= Security::csrfField() ?>
        <input type="hidden" name="action" value="sh_ruaj">
        <input type="hidden" name="id" value="<?= (int) ($editingService['ID_Sherbimi'] ?? 0) ?>">
        <div class="col-md-4"><label class="form-label">Titulli *</label><input class="form-control" name="titulli" required maxlength="150" value="<?= e($editingService['Titulli'] ?? '') ?>"></div>
        <div class="col-md-3"><label class="form-label">Mjeshtri *</label><select class="form-select" name="mjeshtri" required><?php foreach ($craftsmenList as $cm): ?><option value="<?= (int) $cm['ID_Mjeshtri'] ?>" <?= (int) ($editingService['ID_Mjeshtri'] ?? 0) === (int) $cm['ID_Mjeshtri'] ? 'selected' : '' ?>><?= e($cm['Emri']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><label class="form-label">Kategoria *</label><select class="form-select" name="kategoria" required><?php foreach ($categories as $c): ?><option value="<?= (int) $c['ID_Kategoria'] ?>" <?= (int) ($editingService['ID_Kategoria'] ?? 0) === (int) $c['ID_Kategoria'] ? 'selected' : '' ?>><?= e($c['Emri']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-1"><label class="form-label">€ *</label><input class="form-control" type="number" step="0.5" min="0" name="cmimi" required value="<?= e((string) ($editingService['Cmimi'] ?? '')) ?>"></div>
        <div class="col-md-2"><label class="form-label">Orë *</label><input class="form-control" type="number" step="0.5" min="0.5" max="24" name="kohezgjatja" required value="<?= e((string) ($editingService['KohezgjatjaOre'] ?? '1')) ?>"></div>
        <div class="col-md-8"><input class="form-control" name="pershkrimi" maxlength="500" placeholder="Përshkrim i shkurtër (opsional)" value="<?= e((string) ($editingService['Pershkrimi'] ?? '')) ?>"></div>
        <div class="col-md-2 d-flex align-items-center"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="aktiv" id="shAkt" value="1" <?= !$editingService || (int) $editingService['Aktiv'] === 1 ? 'checked' : '' ?>><label class="form-check-label" for="shAkt">Aktiv</label></div></div>
        <div class="col-md-2 d-flex gap-1"><button class="btn btn-hf-primary flex-fill" type="submit"><?= $editingService ? 'Ruaj' : 'Shto' ?></button><?php if ($editingService): ?><a class="btn btn-hf-outline" href="<?= e(url($back)) ?>">×</a><?php endif; ?></div>
    </form>
</div>
<div class="hf-card overflow-hidden">
    <div class="hf-table-wrap">
        <table class="table hf-table align-middle mb-0">
            <thead><tr><th>Shërbimi</th><th>Mjeshtri</th><th>Kategoria</th><th>Çmimi</th><th>Statusi</th><th class="text-end">Veprime</th></tr></thead>
            <tbody>
            <?php foreach ($services as $s): ?>
                <tr>
                    <td class="fw-semibold text-navy"><?= e($s['Titulli']) ?></td>
                    <td><?= e($s['Mjeshtri']) ?></td>
                    <td><span class="hf-tag"><?= e($s['Kategoria']) ?></span></td>
                    <td class="fw-bold text-nowrap"><?= e(money($s['Cmimi'])) ?></td>
                    <td><?= (int) $s['Aktiv'] ? '<span class="hf-badge hf-badge-done">Aktiv</span>' : '<span class="hf-badge">Joaktiv</span>' ?></td>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-sm btn-hf-outline" href="<?= e(url($back . '&edit=' . (int) $s['ID_Sherbimi'] . '#shForma')) ?>" title="Ndrysho"><i class="bi bi-pencil"></i></a>
                        <form method="post" class="d-inline" action="<?= e(url($back)) ?>"><?= Security::csrfField() ?><input type="hidden" name="action" value="sh_aktivo"><input type="hidden" name="id" value="<?= (int) $s['ID_Sherbimi'] ?>"><button class="btn btn-sm btn-hf-outline" title="Aktivizo/Çaktivizo"><i class="bi bi-toggle2-on"></i></button></form>
                        <form method="post" class="d-inline" action="<?= e(url($back)) ?>"><?= Security::csrfField() ?><input type="hidden" name="action" value="sh_fshi"><input type="hidden" name="id" value="<?= (int) $s['ID_Sherbimi'] ?>"><button class="btn btn-sm btn-hf-danger" data-confirm="Fshi shërbimin? Nëse ka rezervime, do të çaktivizohet." title="Fshi"><i class="bi bi-trash"></i></button></form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($services === []): ?><tr><td colspan="6" class="text-center text-secondary py-4">Nuk ka shërbime.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php';
