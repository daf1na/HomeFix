<?php
declare(strict_types=1);

/**
 * HOMEFIX - Historiku i ndryshimeve (admin).
 * Shfaq rreshtat që triggerët e DB-së shkruajnë te HistorikuNdryshimeve, me filtra dhe 15 për faqe.
 */
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

Auth::requireRole(Auth::ROLE_ADMIN);
$pageTitle = t('Historiku i ndryshimeve');
$layout = 'panel';

/** Shndërron JSON të ruajtur nga triggeri në çift çelës: vlerë (për lexim të lehtë). */
function historyPairs(?string $json): string
{
    if ($json === null || $json === '') {
        return '<span class="text-secondary">—</span>';
    }
    $data = json_decode($json, true);
    if (!is_array($data)) {
        return '<span class="hf-json">' . e($json) . '</span>';
    }
    $html = '<dl class="mb-0 small">';
    foreach ($data as $key => $value) {
        $html .= '<div><span class="fw-bold text-navy">' . e((string) $key) . ':</span> ' . e(is_bool($value) ? ($value ? t('po') : t('jo')) : (string) ($value ?? 'null')) . '</div>';
    }
    return $html . '</dl>';
}

// Filtrat: tabela dhe veprimi (vlerat e panjohura injorohen)
$tabela = (string) (filter_input(INPUT_GET, 'tabela', FILTER_UNSAFE_RAW) ?? '');
$veprimi = (string) (filter_input(INPUT_GET, 'veprimi', FILTER_UNSAFE_RAW) ?? '');
if (!in_array($veprimi, ['INSERT', 'UPDATE', 'DELETE'], true)) {
    $veprimi = '';
}
$tables = Admin::historyTables();
if ($tabela !== '' && !in_array($tabela, $tables, true)) {
    $tabela = '';
}
// Faqja aktuale dhe rreshtat e saj; $query mban filtrat te lidhjet e paginimit
$page = max(1, (int) (filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT) ?: 1));
$history = Admin::history($tabela, $veprimi, $page, 15);
$query = array_filter(['tabela' => $tabela, 'veprimi' => $veprimi], static fn($v): bool => $v !== '');

include ROOT_PATH . '/includes/header.php';
?>

<div class="hf-page-head">
    <div>
        <h2><?= e(t('Historiku i ndryshimeve')) ?></h2>
        <p><?= e(t('Çdo INSERT, UPDATE dhe DELETE në tabelat kryesore regjistrohet automatikisht nga triggerët e MySQL, me vlerat e mëparshme dhe të reja.')) ?></p>
    </div>
    <span class="hf-tag"><i class="bi bi-database"></i> <?= e(t('Totali: {n}', ['n' => (int) $history['total']])) ?></span>
</div>

<!-- Filtrat -->
<form class="row g-2 mb-4" method="get" action="<?= e(url('admin/historiku.php')) ?>">
    <div class="col-md-4">
        <select class="form-select" name="tabela">
            <option value=""><?= e(t('Të gjitha tabelat')) ?></option>
            <?php foreach ($tables as $t): ?><option value="<?= e($t) ?>" <?= $tabela === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-4">
        <select class="form-select" name="veprimi">
            <option value=""><?= e(t('Të gjitha veprimet')) ?></option>
            <?php foreach (['INSERT', 'UPDATE', 'DELETE'] as $v): ?><option value="<?= e($v) ?>" <?= $veprimi === $v ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2"><button class="btn btn-hf-navy w-100"><i class="bi bi-funnel"></i> <?= e(t('Filtro')) ?></button></div>
    <div class="col-md-2"><a class="btn btn-hf-outline w-100" href="<?= e(url('admin/historiku.php')) ?>"><?= e(t('Pastro')) ?></a></div>
</form>

<!-- Tabela e ndryshimeve -->
<div class="hf-card overflow-hidden reveal">
    <div class="hf-table-wrap">
        <table class="table hf-table align-middle mb-0">
            <thead>
            <tr><th>#</th><th><?= e(t('Tabela')) ?></th><th><?= e(t('Veprimi')) ?></th><th>ID</th><th><?= e(t('Vlerat e mëparshme')) ?></th><th><?= e(t('Vlerat e reja')) ?></th><th><?= e(t('Përdoruesi')) ?></th><th><?= e(t('Koha')) ?></th></tr>
            </thead>
            <tbody>
            <?php foreach ($history['rows'] as $h): ?>
                <tr>
                    <td class="small text-secondary"><?= (int) $h['ID_Historiku'] ?></td>
                    <td><span class="hf-tag"><?= e($h['Tabela']) ?></span></td>
                    <td><span class="hf-tag <?= $h['Veprimi'] === 'INSERT' ? 'hf-ins' : ($h['Veprimi'] === 'UPDATE' ? 'hf-upd' : 'hf-del') ?>"><?= e($h['Veprimi']) ?></span></td>
                    <td class="fw-bold text-navy"><?= e((string) $h['ID_Regjistrimit']) ?></td>
                    <td style="min-width:180px"><?= historyPairs($h['VleratEMeparshme']) ?></td>
                    <td style="min-width:180px"><?= historyPairs($h['VleratERe']) ?></td>
                    <td class="small"><?= e((string) $h['Perdoruesi']) ?></td>
                    <td class="small text-nowrap"><?= e(formatDate((string) $h['KohaRegjistrimit'], true)) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($history['rows'] === []): ?><tr><td colspan="8" class="text-center text-secondary py-4"><?= e(t('Nuk ka ndryshime për filtrat e zgjedhur.')) ?></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?= pagination((int) $history['page'], (int) $history['pages'], $query) ?>

<?php include ROOT_PATH . '/includes/footer.php';
