<?php
declare(strict_types=1);

/**
 * HOMEFIX - Statistikat e mjeshtrit: grafikët e 6 muajve, vlerësimet dhe shërbimet më të kërkuara.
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
$pageTitle = t('Statistikat');
$layout = 'panel';

// Të dhënat nga procedura sp_statistikat_mjeshtri
$stats = Craftsmen::stats($cid);
$t = $stats['totali'];
$reviews = Craftsmen::reviews($cid, 50);

// Shpërndarja e vlerësimeve 1–5 yje
$ratingDist = array_fill(1, 5, 0);
foreach ($stats['vleresime'] as $r) {
    $ratingDist[(int) $r['Yjet']] = (int) $r['Numri'];
}

// 6 muajt e fundit
$monthlyMap = [];
foreach ($stats['mujore'] as $row) {
    $monthlyMap[$row['Muaji']] = $row;
}
$months = months();
$labels = [];
$counts = [];
$earnings = [];
for ($i = 5; $i >= 0; $i--) {
    $dt = new DateTimeImmutable("first day of -$i month");
    $key = $dt->format('Y-m');
    $labels[] = ucfirst($months[(int) $dt->format('n') - 1]) . ' ' . $dt->format('Y');
    $counts[] = (int) ($monthlyMap[$key]['Totali'] ?? 0);
    $earnings[] = (float) ($monthlyMap[$key]['TeArdhurat'] ?? 0);
}

// Shërbimet sipas numrit të punëve të përfunduara
$serviceLabels = array_map('td', array_column($stats['sherbime'], 'Sherbimi'));
$serviceCounts = array_map('intval', array_column($stats['sherbime'], 'Numri'));

// Grafikët Chart.js: mujori, vlerësimet dhe shërbimet
$extraScripts = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
  if (window.Chart) {
    new Chart(document.getElementById("monthlyChart"), {
      type: "bar",
      data: { labels: ' . json_encode($labels, JSON_UNESCAPED_UNICODE) . ',
        datasets: [
          { label: ' . json_encode(t('Rezervime'), JSON_UNESCAPED_UNICODE) . ', data: ' . json_encode($counts) . ', backgroundColor: "#153B50", borderRadius: 8, yAxisID: "y" },
          { label: ' . json_encode(t('Të ardhura (€)'), JSON_UNESCAPED_UNICODE) . ', data: ' . json_encode($earnings) . ', type: "line", borderColor: "#F2A65A", backgroundColor: "#F2A65A", tension: .35, yAxisID: "y1" } ] },
      options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: "bottom" } },
        scales: { y: { beginAtZero: true, ticks: { precision: 0 } }, y1: { beginAtZero: true, position: "right", grid: { drawOnChartArea: false } } } } });
    new Chart(document.getElementById("ratingChart"), {
      type: "doughnut",
      data: { labels: ["5 yje", "4 yje", "3 yje", "2 yje", "1 yll"],
        datasets: [{ data: ' . json_encode([$ratingDist[5], $ratingDist[4], $ratingDist[3], $ratingDist[2], $ratingDist[1]]) . ',
          backgroundColor: ["#1B998B", "#4fc3b5", "#9fe0d7", "#F2A65A", "#D9534F"], borderWidth: 0 }] },
      options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: "bottom" } }, cutout: "62%" } });
    new Chart(document.getElementById("serviceChart"), {
      type: "bar",
      data: { labels: ' . json_encode($serviceLabels, JSON_UNESCAPED_UNICODE) . ',
        datasets: [{ label: ' . json_encode(t('Punë të përfunduara'), JSON_UNESCAPED_UNICODE) . ', data: ' . json_encode($serviceCounts) . ', backgroundColor: "#1B998B", borderRadius: 8 }] },
      options: { indexAxis: "y", responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, ticks: { precision: 0 } } } } });
  }
</script>';

include ROOT_PATH . '/includes/header.php';
?>

<div class="hf-page-head">
    <div>
        <h2><?= e(t('Statistikat e performancës')) ?></h2>
        <p><?= e(t('Pasqyra mujore, të ardhurat, shpërndarja e vlerësimeve dhe shërbimet më të kërkuara.')) ?></p>
    </div>
</div>

<!-- Kartelat e statistikave -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3 reveal"><?= statCard('bi-collection', (string) $t['Totali'], 'Rezervime totale', '') ?></div>
    <div class="col-6 col-xl-3 reveal"><?= statCard('bi-check2-all', (string) $t['Perfunduara'], 'Punë të përfunduara', 'green') ?></div>
    <div class="col-6 col-xl-3 reveal"><?= statCard('bi-star-half', decimal((float) $profile['VleresimiMesatar'], 2), 'Vlerësimi mesatar', 'orange') ?></div>
    <div class="col-6 col-xl-3 reveal"><?= statCard('bi-cash-coin', money($t['TeArdhurat']), 'Të ardhura totale', 'navy') ?></div>
</div>

<!-- Grafikët: performanca mujore dhe vlerësimet -->
<div class="row g-4 mb-4">
    <div class="col-xl-8"><div class="hf-card hf-card-pad h-100 reveal"><h3 class="h5 mb-3"><?= e(t('Rezervimet dhe të ardhurat (6 muaj)')) ?></h3><div class="hf-chart-box"><canvas id="monthlyChart" role="img" aria-label="<?= e(t('Grafiku mujor')) ?>"></canvas></div></div></div>
    <div class="col-xl-4"><div class="hf-card hf-card-pad h-100 reveal"><h3 class="h5 mb-3"><?= e(t('Shpërndarja e vlerësimeve')) ?></h3><div class="hf-chart-box"><canvas id="ratingChart" role="img" aria-label="<?= e(t('Shpërndarja e yjeve')) ?>"></canvas></div></div></div>
</div>

<!-- Shërbimet më të kërkuara dhe statuset -->
<div class="row g-4 mb-4">
    <div class="col-xl-6">
        <div class="hf-card hf-card-pad h-100 reveal">
            <h3 class="h5 mb-3"><?= e(t('Shërbimet më të kërkuara')) ?></h3>
            <?php if ($stats['sherbime'] === []): ?>
                <p class="text-secondary mb-0"><?= e(t('Nuk ka ende të dhëna.')) ?></p>
            <?php else: ?>
                <div class="hf-chart-box" style="height:240px"><canvas id="serviceChart" role="img" aria-label="<?= e(t('Shërbimet')) ?>"></canvas></div>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-xl-6">
        <div class="hf-card hf-card-pad h-100 reveal">
            <h3 class="h5 mb-3"><?= e(t('Statusi i rezervimeve')) ?></h3>
            <div class="row g-2">
                <?php foreach (['NePritje' => 'Në pritje', 'Pranuara' => 'Pranuar', 'NeProces' => 'Në proces', 'Perfunduara' => 'Përfunduar', 'Refuzuara' => 'Refuzuar', 'Anuluara' => 'Anuluar'] as $k => $label): ?>
                    <div class="col-6 col-md-4"><div class="hf-status-tile"><div class="n"><?= (int) $t[$k] ?></div><div class="t"><?= e(t($label)) ?></div></div></div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- Vlerësimet e klientëve -->
<div class="hf-card hf-card-pad reveal" id="vleresimet">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="h5 mb-0"><i class="bi bi-star text-teal"></i> <?= e(t('Vlerësimet e klientëve')) ?></h3>
        <span class="fw-bold text-navy"><?= e(tn(count($reviews), '{n} vlerësim', '{n} vlerësime')) ?></span>
    </div>
    <?php if ($reviews === []): ?>
        <?= emptyState('bi-star', 'Ende pa vlerësime', 'Vlerësimet e klientëve shfaqen këtu pas përfundimit të punëve.') ?>
    <?php endif; ?>
    <div class="row g-3">
        <?php foreach ($reviews as $rv): ?>
            <div class="col-md-6">
                <div class="p-3 rounded-4 h-100" style="background:var(--hf-bg)">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <strong class="text-navy"><?= e((string) $rv['Klienti']) ?></strong>
                        <span class="small text-secondary"><?= e(timeAgo((string) $rv['KrijuarMe'])) ?></span>
                    </div>
                    <?= renderStars((float) $rv['Yjet']) ?>
                    <p class="mb-1 mt-2 small"><?= e(td((string) ($rv['Komenti'] ?? ''))) ?></p>
                    <small class="text-secondary"><?= e(td((string) $rv['Sherbimi'])) ?></small>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php include ROOT_PATH . '/includes/footer.php';
