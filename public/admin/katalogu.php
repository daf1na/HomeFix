<?php
declare(strict_types=1);

/**
 * HOMEFIX - Katalogu (admin): kategoritë dhe shërbimet, secila në skedën e vet (?tab=).
 */
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

Auth::requireRole(Auth::ROLE_ADMIN);
$pageTitle = t('Kategoritë & Shërbimet');
$layout = 'panel';

// Skeda aktive dhe adresa e kthimit pas çdo veprimi
$tab = (string) (filter_input(INPUT_GET, 'tab', FILTER_UNSAFE_RAW) ?? 'kategorite');
if (!in_array($tab, ['kategorite', 'sherbimet'], true)) {
    $tab = 'kategorite';
}
$back = 'admin/katalogu.php?tab=' . $tab;

// Veprimet POST: kat_ruaj, kat_fshi, sh_ruaj, sh_aktivo, sh_fshi
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);
    try {
        if ($action === 'kat_ruaj') {
            $d = postData(['emri' => FILTER_DEFAULT, 'ikona' => FILTER_DEFAULT, 'pershkrimi' => FILTER_DEFAULT]);
            $d['aktive'] = !empty($_POST['aktive']) ? 1 : 0;
            // Lejohen vetëm emra ikonash të Bootstrap Icons
            $d['ikona'] = preg_match('/^bi-[a-z0-9-]+$/', (string) $d['ikona']) ? $d['ikona'] : 'bi-tools';
            $v = (new Validator())
                ->required('emri', $d['emri'] ?? '', 'Emri i kategorisë')
                ->length('emri', $d['emri'] ?? '', 'Emri i kategorisë', 2, 80)
                ->length('pershkrimi', $d['pershkrimi'] ?? '', 'Përshkrimi', 0, 255);
            if (!$v->passes()) {
                throw new AppException($v->first());
            }
            Admin::saveCategory($d, $id ?: null);
            flash('success', $id ? t('Kategoria u përditësua.') : t('Kategoria u krijua.'));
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
            flash('success', $id ? t('Shërbimi u përditësua.') : t('Shërbimi u krijua.'));
        } elseif ($action === 'sh_aktivo') {
            Admin::toggleService($id);
            flash('success', 'Statusi i shërbimit u ndryshua.');
        } elseif ($action === 'sh_fshi') {
            $result = Admin::deleteService($id);
            flash('success', $result === 'fshirë' ? t('Shërbimi u fshi.') : t('Shërbimi u çaktivizua sepse ka rezervime.'));
        } else {
            throw new AppException(t('Veprimi nuk njihet.'));
        }
    } catch (AppException $e) {
        flash('danger', $e->getMessage());
    }
    redirect($back);
}

// Listat e faqes dhe rreshti në ndryshim (?edit=ID)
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

include ROOT_PATH . '/includes/header.php';
?>

<div class="hf-page-head">
    <div>
        <h2><?= e(t('Katalogu i shërbimeve')) ?></h2>
        <p><?= e(t('Menaxhoni kategoritë (CRUD) dhe shërbimet e ofruara nga mjeshtrat.')) ?></p>
    </div>
</div>

<!-- Skedat -->
<ul class="nav hf-tabs mb-4">
    <li class="nav-item"><a class="nav-link <?= $tab === 'kategorite' ? 'active' : '' ?>" href="<?= e(url('admin/katalogu.php?tab=kategorite')) ?>"><?= e(t('Kategoritë ({n})', ['n' => count($categories)])) ?></a></li>
    <li class="nav-item"><a class="nav-link <?= $tab === 'sherbimet' ? 'active' : '' ?>" href="<?= e(url('admin/katalogu.php?tab=sherbimet')) ?>"><?= e(t('Shërbimet ({n})', ['n' => count($services)])) ?></a></li>
</ul>

<?php if ($tab === 'kategorite'): ?>
<!-- Skeda: kategoritë (forma dhe lista) -->
<div class="row g-4">
    <div class="col-xl-4">
        <div class="hf-card hf-card-pad hf-side-box" id="forma">
            <h3 class="h5 mb-3"><?= $editing ? '<i class="bi bi-pencil-square text-teal"></i> ' . e(t('Ndrysho kategorinë')) : '<i class="bi bi-plus-circle text-teal"></i> ' . e(t('Kategori e re')) ?></h3>
            <form method="post" action="<?= e(url($back)) ?>" class="row g-3">
                <?= Security::csrfField() ?>
                <input type="hidden" name="action" value="kat_ruaj">
                <input type="hidden" name="id" value="<?= (int) ($editing['ID_Kategoria'] ?? 0) ?>">
                <div class="col-12"><label class="form-label" for="kEmri"><?= e(t('Emri *')) ?></label><input class="form-control" id="kEmri" name="emri" required maxlength="80" value="<?= e($editing['Emri'] ?? '') ?>"></div>
                <div class="col-12">
                    <label class="form-label" for="kIkona"><?= e(t('Ikona (Bootstrap Icons)')) ?></label>
                    <input class="form-control" id="kIkona" name="ikona" list="ikonat" value="<?= e($editing['Ikona'] ?? 'bi-tools') ?>" placeholder="<?= e(t('bi-tools')) ?>">
                    <datalist id="ikonat"><option value="bi-lightning-charge"><option value="bi-droplet-half"><option value="bi-brush"><option value="bi-bricks"><option value="bi-box-seam"><option value="bi-thermometer-snow"><option value="bi-house-gear"><option value="bi-stars"><option value="bi-tree"><option value="bi-tools"></datalist>
                </div>
                <div class="col-12"><label class="form-label" for="kPer"><?= e(t('Përshkrimi')) ?></label><textarea class="form-control" id="kPer" name="pershkrimi" rows="3" maxlength="255"><?= e((string) ($editing['Pershkrimi'] ?? '')) ?></textarea></div>
                <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="kAkt" name="aktive" value="1" <?= !$editing || (int) $editing['Aktive'] === 1 ? 'checked' : '' ?>><label class="form-check-label fw-semibold" for="kAkt"><?= e(t('Kategoria është aktive')) ?></label></div></div>
                <div class="col-12 d-flex gap-2"><button class="btn btn-hf-primary flex-fill"><i class="bi bi-save"></i> <?= e($editing ? t('Ruaj') : t('Krijo')) ?></button><?php if ($editing): ?><a class="btn btn-hf-outline" href="<?= e(url($back)) ?>"><?= e(t('Anulo')) ?></a><?php endif; ?></div>
            </form>
        </div>
    </div>
    <div class="col-xl-8">
        <div class="hf-card overflow-hidden">
            <div class="hf-table-wrap">
                <table class="table hf-table align-middle mb-0">
                    <thead><tr><th><?= e(t('Kategoria')) ?></th><th><?= e(t('Mjeshtra')) ?></th><th><?= e(t('Shërbime')) ?></th><th><?= e(t('Statusi')) ?></th><th class="text-end"><?= e(t('Veprime')) ?></th></tr></thead>
                    <tbody>
                    <?php foreach ($categories as $c): ?>
                        <tr>
                            <td><div class="d-flex align-items-center gap-2"><span class="hf-stat-icon" style="width:38px;height:38px;font-size:1rem"><i class="bi <?= e($c['Ikona']) ?>"></i></span><div><div class="fw-semibold text-navy"><?= e(td($c['Emri'])) ?></div><div class="small text-secondary">/<?= e($c['Slug']) ?></div></div></div></td>
                            <td><?= (int) $c['Mjeshtra'] ?></td>
                            <td><?= (int) $c['Sherbime'] ?></td>
                            <td><?= (int) $c['Aktive'] ? '<span class="hf-badge hf-badge-done">Aktive</span>' : '<span class="hf-badge">Joaktive</span>' ?></td>
                            <td class="text-end text-nowrap">
                                <a class="btn btn-sm btn-hf-outline" href="<?= e(url($back . '&edit=' . (int) $c['ID_Kategoria'] . '#forma')) ?>"><i class="bi bi-pencil"></i></a>
                                <form method="post" class="d-inline" action="<?= e(url($back)) ?>"><?= Security::csrfField() ?><input type="hidden" name="action" value="kat_fshi"><input type="hidden" name="id" value="<?= (int) $c['ID_Kategoria'] ?>"><button class="btn btn-sm btn-hf-danger" data-confirm="<?= e(t('Fshi kategorinë? Kjo mund të dështojë nëse ka shërbime të lidhura.')) ?>" title="<?= e(t('Fshi')) ?>"><i class="bi bi-trash"></i></button></form>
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
<!-- Skeda: shërbimet (forma) -->
<div class="hf-card hf-card-pad mb-4" id="shForma">
    <h3 class="h5 mb-3"><?= $editingService ? '<i class="bi bi-pencil-square text-teal"></i> ' . e(t('Ndrysho shërbimin')) : '<i class="bi bi-plus-circle text-teal"></i> ' . e(t('Shto shërbim të ri')) ?></h3>
    <form method="post" action="<?= e(url($back)) ?>" class="row g-3">
        <?= Security::csrfField() ?>
        <input type="hidden" name="action" value="sh_ruaj">
        <input type="hidden" name="id" value="<?= (int) ($editingService['ID_Sherbimi'] ?? 0) ?>">
        <div class="col-md-4"><label class="form-label"><?= e(t('Titulli *')) ?></label><input class="form-control" name="titulli" required maxlength="150" value="<?= e($editingService['Titulli'] ?? '') ?>"></div>
        <div class="col-md-3"><label class="form-label"><?= e(t('Mjeshtri *')) ?></label><select class="form-select" name="mjeshtri" required><?php foreach ($craftsmenList as $cm): ?><option value="<?= (int) $cm['ID_Mjeshtri'] ?>" <?= (int) ($editingService['ID_Mjeshtri'] ?? 0) === (int) $cm['ID_Mjeshtri'] ? 'selected' : '' ?>><?= e($cm['Emri']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><label class="form-label"><?= e(t('Kategoria *')) ?></label><select class="form-select" name="kategoria" required><?php foreach ($categories as $c): ?><option value="<?= (int) $c['ID_Kategoria'] ?>" <?= (int) ($editingService['ID_Kategoria'] ?? 0) === (int) $c['ID_Kategoria'] ? 'selected' : '' ?>><?= e(td($c['Emri'])) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-1"><label class="form-label">€ *</label><input class="form-control" type="number" step="0.5" min="0" name="cmimi" required value="<?= e((string) ($editingService['Cmimi'] ?? '')) ?>"></div>
        <div class="col-md-2"><label class="form-label"><?= e(t('Orë *')) ?></label><input class="form-control" type="number" step="0.5" min="0.5" max="24" name="kohezgjatja" required value="<?= e((string) ($editingService['KohezgjatjaOre'] ?? '1')) ?>"></div>
        <div class="col-md-8"><input class="form-control" name="pershkrimi" maxlength="500" placeholder="<?= e(t('Përshkrim i shkurtër (opsional)')) ?>" value="<?= e((string) ($editingService['Pershkrimi'] ?? '')) ?>"></div>
        <div class="col-md-2 d-flex align-items-center"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="aktiv" id="shAkt" value="1" <?= !$editingService || (int) $editingService['Aktiv'] === 1 ? 'checked' : '' ?>><label class="form-check-label" for="shAkt"><?= e(t('Aktiv')) ?></label></div></div>
        <div class="col-md-2 d-flex gap-1"><button class="btn btn-hf-primary flex-fill" type="submit"><?= e($editingService ? t('Ruaj') : t('Shto')) ?></button><?php if ($editingService): ?><a class="btn btn-hf-outline" href="<?= e(url($back)) ?>">×</a><?php endif; ?></div>
    </form>
</div>
<div class="hf-card overflow-hidden">
    <!-- Lista e shërbimeve -->
    <div class="hf-table-wrap">
        <table class="table hf-table align-middle mb-0">
            <thead><tr><th><?= e(t('Shërbimi')) ?></th><th><?= e(t('Mjeshtri')) ?></th><th><?= e(t('Kategoria')) ?></th><th><?= e(t('Çmimi')) ?></th><th><?= e(t('Statusi')) ?></th><th class="text-end"><?= e(t('Veprime')) ?></th></tr></thead>
            <tbody>
            <?php foreach ($services as $s): ?>
                <tr>
                    <td class="fw-semibold text-navy"><?= e(td($s['Titulli'])) ?></td>
                    <td><?= e($s['Mjeshtri']) ?></td>
                    <td><span class="hf-tag"><?= e(td($s['Kategoria'])) ?></span></td>
                    <td class="fw-bold text-nowrap"><?= e(money($s['Cmimi'])) ?></td>
                    <td><?= (int) $s['Aktiv'] ? '<span class="hf-badge hf-badge-done">' . e(t('Aktiv')) . '</span>' : '<span class="hf-badge">' . e(t('Joaktiv')) . '</span>' ?></td>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-sm btn-hf-outline" href="<?= e(url($back . '&edit=' . (int) $s['ID_Sherbimi'] . '#shForma')) ?>" title="<?= e(t('Ndrysho')) ?>"><i class="bi bi-pencil"></i></a>
                        <form method="post" class="d-inline" action="<?= e(url($back)) ?>"><?= Security::csrfField() ?><input type="hidden" name="action" value="sh_aktivo"><input type="hidden" name="id" value="<?= (int) $s['ID_Sherbimi'] ?>"><button class="btn btn-sm btn-hf-outline" title="<?= e(t('Aktivizo/Çaktivizo')) ?>"><i class="bi bi-toggle2-on"></i></button></form>
                        <form method="post" class="d-inline" action="<?= e(url($back)) ?>"><?= Security::csrfField() ?><input type="hidden" name="action" value="sh_fshi"><input type="hidden" name="id" value="<?= (int) $s['ID_Sherbimi'] ?>"><button class="btn btn-sm btn-hf-danger" data-confirm="<?= e(t('Fshi shërbimin? Nëse ka rezervime, do të çaktivizohet.')) ?>" title="<?= e(t('Fshi')) ?>"><i class="bi bi-trash"></i></button></form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($services === []): ?><tr><td colspan="6" class="text-center text-secondary py-4"><?= e(t('Nuk ka shërbime.')) ?></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php include ROOT_PATH . '/includes/footer.php';
