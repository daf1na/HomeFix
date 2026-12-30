<?php
declare(strict_types=1);

/**
 * HOMEFIX - Raportet (admin): të ardhurat mujore, top mjeshtrat dhe eksportimi
 * i rezervimeve në PDF ose CSV (storage/reports).
 */
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

Auth::requireRole(Auth::ROLE_ADMIN);
$pageTitle = t('Raportet');
$layout = 'panel';
$reportsDir = ROOT_PATH . '/storage/reports';

// Fshirja e një raporti: emri duhet të ndjekë formatin e raporteve dhe të jetë brenda dosjes
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'fshi') {
    $name = (string) ($_POST['report'] ?? '');
    if (preg_match('/^rezervimet-[0-9-]+\.(?:pdf|csv)$/', $name)) {
        $target = $reportsDir . DIRECTORY_SEPARATOR . $name;
        if (is_file($target) && realpath(dirname($target)) === realpath($reportsDir)) {
            if (!unlink($target)) flash('danger', 'Raporti nuk mund të fshihet.');
            else flash('success', 'Raporti u fshi.');
        }
    }
    redirect('admin/raportet.php');
}

// Eksportimi i raportit: CSV për Excel ose PDF (parazgjedhja)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'eksporto') {
    try {
        $file = ($_POST['format'] ?? 'pdf') === 'excel' ? Admin::exportBookingsCsv() : Admin::exportBookingsPdf();
        flash('success', t('Raporti u krijua: {file}. Mund ta shkarkoni nga lista më poshtë.', ['file' => basename($file)]));
    } catch (AppException $e) {
        flash('danger', $e->getMessage());
    }
    redirect('admin/raportet.php');
}

// Shkarkimi i një raporti ekzistues
$download = (string) (filter_input(INPUT_GET, 'shkarko', FILTER_UNSAFE_RAW) ?? '');
if ($download !== '' && preg_match('/^rezervimet-[0-9-]+\.(?:pdf|csv)$/', $download)) {
    Upload::streamDownload('storage/reports/' . $download, $download);
}

// Lista e raporteve (scandir + filtrim)
$exports = [];
if (is_dir($reportsDir)) {
    foreach (scandir($reportsDir) ?: [] as $file) {
        if (preg_match('/^rezervimet-[0-9-]+\.(?:pdf|csv)$/', $file)) {
            $exports[] = ['name' => $file, 'size' => (int) filesize($reportsDir . '/' . $file), 'date' => (int) filemtime($reportsDir . '/' . $file)];
        }
    }
}
usort($exports, static fn(array $a, array $b): int => $b['date'] <=> $a['date']);

// Të dhënat e tabelave dhe të grafikut (muajt nga më i vjetri te më i riu)
$monthly = Admin::monthlyReport();
$top = Admin::topCraftsmen(10);
$stats = Admin::stats();
$t = $stats['totali'];
$monthlyChart = array_reverse($monthly);

// Grafiku Chart.js: të ardhurat mujore
$extraScripts = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
  if (window.Chart) {
    new Chart(document.getElementById("incomeChart"), {
      type: "bar",
      data: { labels: ' . json_encode(array_column($monthlyChart, 'Muaji')) . ',
        datasets: [{ label: ' . json_encode(t('Të ardhura (€)'), JSON_UNESCAPED_UNICODE) . ', data: ' . json_encode(array_map(static fn($r) => (float) $r['TeArdhurat'], $monthlyChart)) . ', backgroundColor: "#1B998B", borderRadius: 8 }] },
      options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } } });
  }
</script>';

include ROOT_PATH . '/includes/header.php';
?>

<div class="hf-page-head">
    <div>
        <h2><?= e(t('Raportet e platformës')) ?></h2>
        <p><?= e(t('Të ardhurat mujore, performanca e mjeshtrave dhe eksportimi i rezervimeve në PDF.')) ?></p>
    </div>
    <form method="post" action="<?= e(url('admin/raportet.php')) ?>">
        <?= Security::csrfField() ?>
        <input type="hidden" name="action" value="eksporto">
        <button class="btn btn-hf-primary" name="format" value="pdf"><i class="bi bi-filetype-pdf"></i> <?= e(t('Shkarko PDF')) ?></button>
        <button class="btn btn-hf-outline" name="format" value="excel"><i class="bi bi-file-earmark-spreadsheet"></i> <?= e(t('Shkarko Excel')) ?></button>
    </form>
</div>

<!-- Kartelat e statistikave -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3 reveal"><?= statCard('bi-calendar2-range', (string) $t['TotaliRezervimeve'], 'Rezervime gjithsej', '') ?></div>
    <div class="col-6 col-xl-3 reveal"><?= statCard('bi-check2-circle', (string) $t['TePerfunduara'], 'Të përfunduara', 'green') ?></div>
    <div class="col-6 col-xl-3 reveal"><?= statCard('bi-cash-coin', money($t['TeArdhurat']), 'Të ardhura totale', 'navy') ?></div>
    <div class="col-6 col-xl-3 reveal"><?= statCard('bi-star-half', decimal((float) $t['VleresimiMesatar'], 2), 'Vlerësimi mesatar', 'orange') ?></div>
</div>

<!-- Grafiku dhe raportet e eksportuara -->
<div class="row g-4 mb-4">
    <div class="col-xl-7"><div class="hf-card hf-card-pad h-100 reveal"><h3 class="h5 mb-3"><?= e(t('Të ardhurat mujore')) ?></h3><div class="hf-chart-box"><canvas id="incomeChart" role="img" aria-label="<?= e(t('Të ardhurat mujore')) ?>"></canvas></div></div></div>
    <div class="col-xl-5">
        <div class="hf-card hf-card-pad h-100 reveal">
            <h3 class="h5 mb-3"><?= e(t('Raportet e eksportuara')) ?></h3>
            <?php if ($exports === []): ?><p class="text-secondary mb-0"><?= e(t('Nuk ka raporte ende. Klikoni “Gjenero raportin PDF”.')) ?></p><?php endif; ?>
            <?php foreach ($exports as $ex): ?>
                <div class="hf-list-item">
                    <span class="hf-stat-icon green" style="width:40px;height:40px;font-size:1rem"><i class="bi <?= str_ends_with($ex['name'], '.pdf') ? 'bi-filetype-pdf' : 'bi-file-earmark-spreadsheet' ?>"></i></span>
                    <div class="flex-grow-1 min-w-0">
                        <div class="fw-semibold text-navy text-truncate small"><?= e($ex['name']) ?></div>
                        <div class="hf-muted-small"><?= e(formatDate(date('Y-m-d H:i:s', $ex['date']), true)) ?> · <?= e(decimal($ex['size'] / 1024)) ?> KB</div>
                    </div>
                    <a class="btn btn-sm btn-hf-outline" href="<?= e(url('admin/raportet.php?shkarko=' . rawurlencode($ex['name']))) ?>" aria-label="<?= e(t('Shkarko raportin')) ?>"><i class="bi bi-download"></i></a>
                    <form method="post" action="<?= e(url('admin/raportet.php')) ?>" data-confirm="<?= e(t('Ta fshijmë këtë raport?')) ?>">
                        <?= Security::csrfField() ?>
                        <input type="hidden" name="action" value="fshi">
                        <input type="hidden" name="report" value="<?= e($ex['name']) ?>">
                        <button class="btn btn-sm btn-hf-danger" type="submit" aria-label="<?= e(t('Fshi raportin')) ?>"><i class="bi bi-trash"></i></button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Tabelat: muajt dhe top mjeshtrat -->
<div class="row g-4">
    <div class="col-xl-6">
        <div class="hf-card overflow-hidden h-100 reveal">
            <div class="p-3 border-bottom"><h3 class="h5 mb-0"><?= e(t('Të dhënat mujore')) ?></h3></div>
            <div class="hf-table-wrap">
                <table class="table hf-table align-middle mb-0">
                    <thead><tr><th><?= e(t('Muaji')) ?></th><th><?= e(t('Rezervime')) ?></th><th><?= e(t('Përfunduar')) ?></th><th><?= e(t('Të ardhura')) ?></th></tr></thead>
                    <tbody>
                    <?php foreach ($monthly as $r): ?>
                        <tr><td class="fw-semibold"><?= e($r['Muaji']) ?></td><td><?= (int) $r['Rezervime'] ?></td><td><?= (int) $r['Perfunduara'] ?></td><td class="fw-bold"><?= e(money($r['TeArdhurat'])) ?></td></tr>
                    <?php endforeach; ?>
                    <?php if ($monthly === []): ?><tr><td colspan="4" class="text-center text-secondary py-4"><?= e(t('Nuk ka të dhëna.')) ?></td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-6">
        <div class="hf-card overflow-hidden h-100 reveal">
            <div class="p-3 border-bottom"><h3 class="h5 mb-0"><?= e(t('Top mjeshtrat')) ?></h3></div>
            <div class="hf-table-wrap">
                <table class="table hf-table align-middle mb-0">
                    <thead><tr><th><?= e(t('Mjeshtri')) ?></th><th><?= e(t('Rezervime')) ?></th><th><?= e(t('Vlerësimi')) ?></th><th><?= e(t('Të ardhura')) ?></th></tr></thead>
                    <tbody>
                    <?php foreach ($top as $r): ?>
                        <tr>
                            <td><div class="fw-semibold text-navy"><?= e($r['Emri']) ?></div><div class="small text-secondary"><?= e(td($r['Kategoria'])) ?></div></td>
                            <td><?= (int) $r['Rezervime'] ?></td>
                            <td><?= renderStars((float) $r['VleresimiMesatar']) ?> <span class="small text-secondary"><?= (int) $r['NumriVleresimeve'] ?></span></td>
                            <td class="fw-bold"><?= e(money($r['Te_ardhurat'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($top === []): ?><tr><td colspan="4" class="text-center text-secondary py-4"><?= e(t('Nuk ka mjeshtra.')) ?></td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include ROOT_PATH . '/includes/footer.php';
