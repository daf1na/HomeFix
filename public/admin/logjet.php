<?php
declare(strict_types=1);

/**
 * HOMEFIX - Logjet e sistemit (admin): leximi i logs/app.log me filtër niveli dhe kërkim.
 */
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

Auth::requireRole(Auth::ROLE_ADMIN);
$pageTitle = t('Logjet e sistemit');
$layout = 'panel';

// Pastrimi i logut: krijim i skedarit bosh me fopen('w') (vetëm administratori)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'pastro') {
    $file = config('paths.logs') . '/app.log';
    $handle = @fopen($file, 'w');
    if ($handle !== false) {
        fwrite($handle, '');
        fclose($handle);
        Logger::info('Logu u pastrua nga administratori');
        flash('success', 'Logu u pastrua.');
    } else {
        flash('danger', 'Logu nuk mund të pastrohet. Kontrolloni lejet e dosjes logs/.');
    }
    redirect('admin/logjet.php');
}

// Filtrat dhe 250 rreshtat e fundit që përputhen
$level = (string) (filter_input(INPUT_GET, 'niveli', FILTER_UNSAFE_RAW) ?? '');
if (!in_array($level, ['error', 'warning', 'info'], true)) {
    $level = '';
}
$search = mb_substr(trim((string) (filter_input(INPUT_GET, 'kerko', FILTER_UNSAFE_RAW) ?? '')), 0, 100);
$log = Logger::read(250, $level ?: null, $search ?: null);
$logFile = config('paths.logs') . '/app.log';

include ROOT_PATH . '/includes/header.php';
?>

<div class="hf-page-head">
    <div>
        <h2><?= e(t('Logjet e sistemit')) ?></h2>
        <p><?= t('Lexuar me {fopen} dhe {fgets}. Të dhënat e ndjeshme maskohen automatikisht.', ['fopen' => '<code>fopen()</code>', 'fgets' => '<code>fgets()</code>']) ?></p>
    </div>
    <form method="post" action="<?= e(url('admin/logjet.php')) ?>">
        <?= Security::csrfField() ?>
        <input type="hidden" name="action" value="pastro">
        <button class="btn btn-hf-danger" data-confirm="<?= e(t('Pastro të gjitha logjet?')) ?>"><i class="bi bi-eraser"></i> <?= e(t('Pastro logun')) ?></button>
    </form>
</div>

<!-- Kartelat e statistikave -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3 reveal"><?= statCard('bi-file-earmark-text', (string) $log['total'], 'Rreshta të përputhur', '') ?></div>
    <div class="col-6 col-xl-3 reveal"><?= statCard('bi-hdd', decimal($log['size'] / 1024) . ' KB', 'Madhësia e skedarit', 'navy') ?></div>
    <div class="col-6 col-xl-3 reveal"><?= statCard('bi-exclamation-octagon', (string) ($log['errors'] ?? 0), 'Gabime gjithsej', 'red') ?></div>
    <div class="col-6 col-xl-3 reveal"><?= statCard('bi-folder2-open', is_writable(dirname($logFile)) ? t('Po') : t('Jo'), 'Dosja logs e shkrueshme', 'green') ?></div>
</div>

<!-- Filtrat -->
<form class="row g-2 mb-3" method="get" action="<?= e(url('admin/logjet.php')) ?>">
    <div class="col-md-3">
        <select class="form-select" name="niveli">
            <option value=""><?= e(t('Të gjitha nivelet')) ?></option>
            <option value="error" <?= $level === 'error' ? 'selected' : '' ?>><?= e(t('Gabime')) ?></option>
            <option value="warning" <?= $level === 'warning' ? 'selected' : '' ?>><?= e(t('Paralajmërime')) ?></option>
            <option value="info" <?= $level === 'info' ? 'selected' : '' ?>><?= e(t('Informacione')) ?></option>
        </select>
    </div>
    <div class="col-md-6"><input class="form-control" name="kerko" maxlength="100" value="<?= e($search) ?>" placeholder="<?= e(t('Kërko në mesazhe…')) ?>"></div>
    <div class="col-md-3"><button class="btn btn-hf-navy w-100"><i class="bi bi-funnel"></i> <?= e(t('Filtro')) ?></button></div>
</form>

<!-- Rreshtat e logut -->
<div class="hf-log reveal">
    <?php if ($log['lines'] === []): ?>
        <div class="text-center py-4" style="color:#8fb0bc"><?= e(t('Nuk ka rreshta për filtrat e zgjedhur.')) ?></div>
    <?php endif; ?>
    <?php foreach ($log['lines'] as $line): ?>
        <div class="mb-1">
            <span style="color:#8fb0bc"><?= e($line['data']) ?></span>
            <span class="lvl-<?= e($line['niveli']) ?> fw-bold">[<?= e(strtoupper($line['niveli'])) ?>]</span>
            <?php [$msgText, $msgContext] = preg_match('/^(.*?)(\s\{.*\})$/us', (string) $line['mesazhi'], $mm) === 1 ? [$mm[1], $mm[2]] : [(string) $line['mesazhi'], '']; ?>
            <span><?= e(td($msgText) . $msgContext) ?></span>
        </div>
    <?php endforeach; ?>
</div>

<?php include ROOT_PATH . '/includes/footer.php';
