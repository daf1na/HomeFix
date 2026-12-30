<?php
declare(strict_types=1);

/**
 * HOMEFIX - Shërbimet e mjeshtrit: shtimi, ndryshimi (?edit=ID) dhe fshirja.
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
$categories = Craftsmen::categories(false);
$pageTitle = t('Shërbimet e mia');
$layout = 'panel';
$editId = (int) (filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT) ?: 0);

// Veprimet POST: save, delete
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'save') {
            $d = postData([
                'titulli' => FILTER_DEFAULT, 'pershkrimi' => FILTER_DEFAULT,
                'kategoria' => ['filter' => FILTER_VALIDATE_INT],
                'cmimi' => ['filter' => FILTER_VALIDATE_FLOAT], 'kohezgjatja' => ['filter' => FILTER_VALIDATE_FLOAT],
            ]);
            $d['aktiv'] = !empty($_POST['aktiv']) ? 1 : 0;
            $id = (int) ($_POST['id'] ?? 0) ?: null;
            $v = (new Validator())
                ->required('titulli', $d['titulli'] ?? '', 'Titulli')->length('titulli', $d['titulli'] ?? '', 'Titulli', 3, 150)
                ->inList('kategoria', $d['kategoria'] ?? null, array_map(static fn($c) => (int) $c['ID_Kategoria'], $categories), 'Kategoria')
                ->number('cmimi', $d['cmimi'] ?? null, 'Çmimi', 0, 10000)
                ->number('kohezgjatja', $d['kohezgjatja'] ?? null, 'Kohëzgjatja', 0.5, 24)
                ->length('pershkrimi', $d['pershkrimi'] ?? '', 'Përshkrimi', 0, 1000);
            if (!$v->passes()) {
                throw new AppException($v->first());
            }
            Craftsmen::saveService($cid, $d, $id);
            flash('success', $id ? t('Shërbimi u përditësua.') : t('Shërbimi i ri u shtua.'));
        } elseif ($action === 'delete') {
            $result = Craftsmen::deleteService($cid, (int) ($_POST['id'] ?? 0));
            flash('success', $result === 'fshirë' ? t('Shërbimi u fshi.') : t('Shërbimi u çaktivizua sepse ka rezervime.'));
        } else {
            throw new AppException(t('Veprimi nuk njihet.'));
        }
    } catch (AppException $e) {
        flash('danger', $e->getMessage());
    }
    redirect('mjeshter/sherbimet.php');
}

// Lista (edhe joaktivet) dhe shërbimi në ndryshim
$services = Craftsmen::services($cid, false);
$editing = null;
foreach ($services as $s) {
    if ((int) $s['ID_Sherbimi'] === $editId) {
        $editing = $s;
    }
}

include ROOT_PATH . '/includes/header.php';
?>

<div class="hf-page-head">
    <div>
        <h2><?= e(t('Shërbimet dhe çmimet')) ?></h2>
        <p><?= e(t('Shtoni, ndryshoni ose çaktivizoni shërbimet që ofroni. Çmimet shfaqen menjëherë te profili juaj.')) ?></p>
    </div>
</div>

<div class="row g-4">
    <!-- Forma e shërbimit -->
    <div class="col-xl-5">
        <div class="hf-card hf-card-pad hf-side-box" id="forma">
            <h2 class="h5 mb-3"><?= $editing ? '<i class="bi bi-pencil-square text-teal"></i> ' . e(t('Ndrysho shërbimin')) : '<i class="bi bi-plus-circle text-teal"></i> ' . e(t('Shërbim i ri')) ?></h2>
            <form method="post" action="<?= e(url('mjeshter/sherbimet.php')) ?>" class="row g-3" novalidate>
                <?= Security::csrfField() ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= (int) ($editing['ID_Sherbimi'] ?? 0) ?>">
                <div class="col-12"><label class="form-label" for="sTitulli"><?= e(t('Titulli i shërbimit *')) ?></label><input class="form-control" id="sTitulli" name="titulli" maxlength="150" required value="<?= e($editing['Titulli'] ?? '') ?>"></div>
                <div class="col-12">
                    <label class="form-label" for="sKat"><?= e(t('Kategoria *')) ?></label>
                    <select class="form-select" id="sKat" name="kategoria" required>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int) $c['ID_Kategoria'] ?>" <?= (int) ($editing['ID_Kategoria'] ?? $profile['ID_Kategoria']) === (int) $c['ID_Kategoria'] ? 'selected' : '' ?>><?= e(td($c['Emri'])) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6"><label class="form-label" for="sCmim"><?= e(t('Çmimi (€) *')) ?></label><input class="form-control" type="number" step="0.5" min="0" max="10000" id="sCmim" name="cmimi" required value="<?= e((string) ($editing['Cmimi'] ?? '')) ?>"></div>
                <div class="col-md-6"><label class="form-label" for="sKoh"><?= e(t('Kohëzgjatja (orë) *')) ?></label><input class="form-control" type="number" step="0.5" min="0.5" max="24" id="sKoh" name="kohezgjatja" required value="<?= e((string) ($editing['KohezgjatjaOre'] ?? '1')) ?>"></div>
                <div class="col-12"><label class="form-label" for="sPer"><?= e(t('Përshkrimi')) ?></label><textarea class="form-control" id="sPer" name="pershkrimi" rows="3" maxlength="1000"><?= e((string) ($editing['Pershkrimi'] ?? '')) ?></textarea></div>
                <div class="col-12">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="sAktiv" name="aktiv" value="1" <?= !$editing || (int) $editing['Aktiv'] === 1 ? 'checked' : '' ?>>
                        <label class="form-check-label fw-semibold" for="sAktiv"><?= e(t('Shërbimi është aktiv (i dukshëm për klientët)')) ?></label>
                    </div>
                </div>
                <div class="col-12 d-flex gap-2">
                    <button class="btn btn-hf-primary flex-fill" type="submit"><i class="bi bi-check2"></i> <?= e($editing ? t('Ruaj ndryshimet') : t('Shto shërbimin')) ?></button>
                    <?php if ($editing): ?><a class="btn btn-hf-outline" href="<?= e(url('mjeshter/sherbimet.php')) ?>"><?= e(t('Anulo')) ?></a><?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Lista e shërbimeve -->
    <div class="col-xl-7">
        <div class="hf-card overflow-hidden">
            <?php if ($services === []): ?>
                <div class="p-4"><?= emptyState('bi-tools', 'Nuk keni shërbime ende', 'Shtoni shërbimin e parë që klientët të mund të rezervojnë.') ?></div>
            <?php else: ?>
            <div class="hf-table-wrap">
                <table class="table hf-table align-middle mb-0">
                    <thead><tr><th><?= e(t('Shërbimi')) ?></th><th><?= e(t('Kategoria')) ?></th><th><?= e(t('Çmimi')) ?></th><th><?= e(t('Statusi')) ?></th><th class="text-end"><?= e(t('Veprime')) ?></th></tr></thead>
                    <tbody>
                    <?php foreach ($services as $s): ?>
                        <tr>
                            <td><div class="fw-semibold text-navy"><?= e(td($s['Titulli'])) ?></div><div class="small text-secondary">~<?= e(decimal((float) $s['KohezgjatjaOre'])) ?> <?= e(t('orë')) ?></div></td>
                            <td><?= e(td($s['Kategoria'])) ?></td>
                            <td class="fw-bold text-nowrap"><?= e(money($s['Cmimi'])) ?></td>
                            <td><?= (int) $s['Aktiv'] ? '<span class="hf-badge hf-badge-done">' . e(t('Aktiv')) . '</span>' : '<span class="hf-badge">' . e(t('Joaktiv')) . '</span>' ?></td>
                            <td class="text-end text-nowrap">
                                <a class="btn btn-sm btn-hf-outline" href="<?= e(url('mjeshter/sherbimet.php?edit=' . (int) $s['ID_Sherbimi'] . '#forma')) ?>"><i class="bi bi-pencil"></i></a>
                                <form method="post" class="d-inline" action="<?= e(url('mjeshter/sherbimet.php')) ?>">
                                    <?= Security::csrfField() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $s['ID_Sherbimi'] ?>">
                                    <button class="btn btn-sm btn-hf-danger" data-confirm="<?= e(t('Fshi ose çaktivizo këtë shërbim? Nëse ka rezervime, do të çaktivizohet.')) ?>"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include ROOT_PATH . '/includes/footer.php';
