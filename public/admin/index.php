<?php
declare(strict_types=1);

/**
 * HOMEFIX - Pasqyra e administratorit: statistikat, grafikët, aktiviteti i fundit
 * dhe mjeshtrat që presin aprovim.
 */
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

Auth::requireRole(Auth::ROLE_ADMIN);
$pageTitle = t('Pasqyra');
$layout = 'panel';

// Aprovimi / refuzimi i mjeshtrave nga dashboard-i
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'aprovo') {
    try {
        Admin::setCraftsmanStatus((int) ($_POST['mjeshtri'] ?? 0), (string) ($_POST['statusi'] ?? ''));
        flash('success', 'Statusi i mjeshtrit u përditësua dhe njoftimi u dërgua.');
    } catch (AppException $e) {
        flash('danger', $e->getMessage());
    }
    redirect('admin/index.php');
}

// Të dhënat e pasqyrës
$stats = Admin::stats();
$t = $stats['totali'];
$pending = Admin::pendingCraftsmen();
$recent = array_slice(Bookings::all([]), 0, 6);
$activity = Admin::recentActivity(8);

// Etiketat e 6 muajve të fundit (edhe kur s'ka të dhëna)
$months = months();
$labels = [];
$bookingsSeries = [];
$completedSeries = [];
$usersSeries = [];
$bm = [];
foreach ($stats['mujore'] as $r) {
    $bm[$r['Muaji']] = $r;
}
$um = [];
foreach ($stats['regjistrime'] as $r) {
    $um[$r['Muaji']] = (int) $r['Totali'];
}
for ($i = 5; $i >= 0; $i--) {
    $dt = new DateTimeImmutable("first day of -$i month");
    $key = $dt->format('Y-m');
    $labels[] = ucfirst($months[(int) $dt->format('n') - 1]);
    $bookingsSeries[] = (int) ($bm[$key]['Totali'] ?? 0);
    $completedSeries[] = (int) ($bm[$key]['Perfunduara'] ?? 0);
    $usersSeries[] = (int) ($um[$key] ?? 0);
}
$catLabels = array_map('td', array_column($stats['kategori'], 'Kategoria'));
$catValues = array_map('intval', array_column($stats['kategori'], 'Rezervime'));

// Grafikët Chart.js: rezervimet mujore, regjistrimet dhe kategoritë
$extraScripts = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
  if (window.Chart) {
    new Chart(document.getElementById("bookingsChart"), {
      type: "line",
      data: { labels: ' . json_encode($labels, JSON_UNESCAPED_UNICODE) . ',
        datasets: [
          { label: ' . json_encode(t('Rezervime'), JSON_UNESCAPED_UNICODE) . ', data: ' . json_encode($bookingsSeries) . ', borderColor: "#1B998B", backgroundColor: "rgba(27,153,139,.15)", fill: true, tension: .35, pointRadius: 4 },
          { label: ' . json_encode(t('Të përfunduara'), JSON_UNESCAPED_UNICODE) . ', data: ' . json_encode($completedSeries) . ', borderColor: "#153B50", backgroundColor: "#153B50", tension: .35, pointRadius: 3 } ] },
      options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: "bottom" } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } } });
    new Chart(document.getElementById("usersChart"), {
      type: "bar",
      data: { labels: ' . json_encode($labels, JSON_UNESCAPED_UNICODE) . ',
        datasets: [{ label: ' . json_encode(t('Regjistrime të reja'), JSON_UNESCAPED_UNICODE) . ', data: ' . json_encode($usersSeries) . ', backgroundColor: "#F2A65A", borderRadius: 8 }] },
      options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } } });
    new Chart(document.getElementById("catChart"), {
      type: "doughnut",
      data: { labels: ' . json_encode($catLabels, JSON_UNESCAPED_UNICODE) . ',
        datasets: [{ data: ' . json_encode($catValues) . ', backgroundColor: ["#153B50","#1B998B","#F2A65A","#4fc3b5","#7b8ea0","#9fe0d7","#c9d6de","#2c5f7a","#e9b27a"], borderWidth: 0 }] },
      options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: "right" } }, cutout: "60%" } });
  }
</script>';

include ROOT_PATH . '/includes/header.php';
?>

<div class="hf-page-head">
    <div>
        <h2><?= e(t('Pasqyra e platformës')) ?></h2>
        <p><?= e(t('Statistikat kryesore, aprovimet e mjeshtrave dhe aktiviteti i fundit.')) ?></p>
    </div>
    <a class="btn btn-hf-outline" href="<?= e(url('admin/raportet.php')) ?>"><i class="bi bi-file-earmark-bar-graph"></i> <?= e(t('Raportet')) ?></a>
</div>

<!-- Lidhjet e shpejta -->
<div class="hf-card hf-card-pad mb-4 reveal">
    <div class="d-flex flex-wrap align-items-center gap-2">
        <strong class="text-navy me-2"><i class="bi bi-lightning-charge text-teal"></i> <?= e(t('Veprime të shpejta')) ?></strong>
        <a class="btn btn-sm btn-hf-primary" href="<?= e(url('admin/mjeshtrit.php?statusi=pritje')) ?>"><i class="bi bi-patch-check"></i> <?= e(t('Aprovo mjeshtra')) ?><?php if (count($pending) > 0): ?> <span class="hf-count ms-1"><?= count($pending) ?></span><?php endif; ?></a>
        <a class="btn btn-sm btn-hf-outline" href="<?= e(url('admin/perdoruesit.php')) ?>"><i class="bi bi-person-plus"></i> <?= e(t('Përdoruesit')) ?></a>
        <a class="btn btn-sm btn-hf-outline" href="<?= e(url('admin/katalogu.php')) ?>"><i class="bi bi-tags"></i> <?= e(t('Kategoritë')) ?></a>
        <a class="btn btn-sm btn-hf-outline" href="<?= e(url('admin/rezervimet.php')) ?>"><i class="bi bi-calendar-check"></i> <?= e(t('Rezervimet')) ?></a>
        <a class="btn btn-sm btn-hf-outline" href="<?= e(url('mesazhet.php?tab=kontaktet')) ?>"><i class="bi bi-envelope"></i> <?= e(t('Mesazhet e kontaktit')) ?></a>
        <a class="btn btn-sm btn-hf-outline" href="<?= e(url('admin/konfigurimi.php')) ?>"><i class="bi bi-gear"></i> <?= e(t('Cilësimet')) ?></a>
    </div>
</div>

<!-- Kartelat e statistikave -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3 reveal"><?= statCard('bi-people', (string) $t['TotaliPerdoruesve'], 'Përdorues gjithsej', '') ?></div>
    <div class="col-6 col-xl-3 reveal"><?= statCard('bi-person-workspace', (string) $t['MjeshtraAprovuar'], 'Mjeshtra të aprovuar', 'navy') ?></div>
    <div class="col-6 col-xl-3 reveal"><?= statCard('bi-calendar-check', (string) $t['TotaliRezervimeve'], 'Rezervime gjithsej', 'orange') ?></div>
    <div class="col-6 col-xl-3 reveal"><?= statCard('bi-cash-stack', money($t['TeArdhurat']), 'Vlera e punëve të përfunduara', 'green') ?></div>
    <div class="col-6 col-xl-3 reveal"><?= statCard('bi-hourglass-split', (string) $t['MjeshtraNePritje'], 'Mjeshtra në pritje', 'orange') ?></div>
    <div class="col-6 col-xl-3 reveal"><?= statCard('bi-star-fill', decimal((float) $t['VleresimiMesatar'], 2), 'Vlerësimi mesatar', '') ?></div>
    <div class="col-6 col-xl-3 reveal"><?= statCard('bi-chat-dots', (string) $t['TotaliMesazheve'], 'Mesazhe të dërguara', 'navy') ?></div>
    <div class="col-6 col-xl-3 reveal"><?= statCard('bi-clock-history', (string) $t['TotaliHistorikut'], 'Ndryshime në historik', 'green') ?></div>
</div>

<!-- Grafikët: rezervimet dhe kategoritë -->
<div class="row g-4 mb-4">
    <div class="col-xl-8"><div class="hf-card hf-card-pad h-100 reveal"><h3 class="h5 mb-3"><?= e(t('Rezervimet mujore')) ?></h3><div class="hf-chart-box"><canvas id="bookingsChart" role="img" aria-label="<?= e(t('Rezervimet mujore')) ?>"></canvas></div></div></div>
    <div class="col-xl-4"><div class="hf-card hf-card-pad h-100 reveal"><h3 class="h5 mb-3"><?= e(t('Kategoritë më të kërkuara')) ?></h3><div class="hf-chart-box"><canvas id="catChart" role="img" aria-label="<?= e(t('Kategoritë')) ?>"></canvas></div></div></div>
</div>

<!-- Regjistrimet dhe aktiviteti i fundit -->
<div class="row g-4 mb-4">
    <div class="col-xl-5"><div class="hf-card hf-card-pad h-100 reveal"><h3 class="h5 mb-3"><?= e(t('Regjistrimet e përdoruesve')) ?></h3><div class="hf-chart-box" style="height:250px"><canvas id="usersChart" role="img" aria-label="<?= e(t('Regjistrimet')) ?>"></canvas></div></div></div>
    <div class="col-xl-7">
        <div class="hf-card hf-card-pad h-100 reveal">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h3 class="h5 mb-0"><?= e(t('Aktiviteti i fundit')) ?></h3>
                <a class="small fw-bold" href="<?= e(url('admin/historiku.php')) ?>"><?= e(t('Historiku i plotë →')) ?></a>
            </div>
            <?php if ($activity === []): ?><p class="text-secondary mb-0"><?= e(t('Nuk ka aktivitet ende.')) ?></p><?php endif; ?>
            <?php foreach ($activity as $a): ?>
                <div class="hf-list-item">
                    <span class="hf-stat-icon navy" style="width:40px;height:40px;font-size:1rem"><i class="bi bi-activity"></i></span>
                    <div class="flex-grow-1">
                        <div class="fw-semibold text-navy small"><span class="hf-tag me-1"><?= e($a['Tabela']) ?></span> <?= e($a['Veprimi']) ?> #<?= e((string) $a['ID_Regjistrimit']) ?></div>
                        <div class="hf-muted-small"><?= e(t('nga {name}', ['name' => (string) $a['Perdoruesi']])) ?></div>
                    </div>
                    <span class="small text-secondary text-nowrap"><?= e(timeAgo((string) $a['KohaRegjistrimit'])) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Aprovimet në pritje dhe rezervimet e fundit -->
<div class="row g-4">
    <div class="col-xl-5">
        <div class="hf-card hf-card-pad h-100 reveal">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="h5 mb-0"><?= e(t('Mjeshtra në pritje të aprovimit')) ?></h3>
                <span class="hf-count"><?= count($pending) ?></span>
            </div>
            <?php if ($pending === []): ?><p class="text-secondary mb-0"><?= e(t('Nuk ka mjeshtra në pritje.')) ?></p><?php endif; ?>
            <?php foreach ($pending as $p): ?>
                <div class="hf-list-item align-items-start">
                    <img class="hf-avatar" style="object-fit:cover;border-radius:12px" src="<?= e(imageSrc($p['Foto'], HF_FALLBACK_CRAFTSMAN)) ?>" alt="<?= e(t('Foto e {name}', ['name' => $p['Emri']])) ?>">
                    <div class="flex-grow-1">
                        <strong class="text-navy d-block"><?= e($p['Emri'] . ' ' . $p['Mbiemri']) ?></strong>
                        <span class="hf-muted-small"><?= e(td($p['Profesioni'])) ?> · <?= e($p['Qyteti']) ?> · <?= e(tn((int) $p['PervojaVite'], '{n} vit', '{n} vite')) ?></span>
                        <div class="d-flex gap-2 mt-2">
                            <form method="post" action="<?= e(url('admin/index.php')) ?>"><?= Security::csrfField() ?><input type="hidden" name="action" value="aprovo"><input type="hidden" name="mjeshtri" value="<?= (int) $p['ID_Mjeshtri'] ?>"><input type="hidden" name="statusi" value="aprovuar"><button class="btn btn-sm btn-hf-primary"><i class="bi bi-check2"></i> <?= e(t('Aprovo')) ?></button></form>
                            <form method="post" action="<?= e(url('admin/index.php')) ?>"><?= Security::csrfField() ?><input type="hidden" name="action" value="aprovo"><input type="hidden" name="mjeshtri" value="<?= (int) $p['ID_Mjeshtri'] ?>"><input type="hidden" name="statusi" value="refuzuar"><button class="btn btn-sm btn-hf-danger" data-confirm="<?= e(t('Refuzoni këtë profil?')) ?>"><i class="bi bi-x"></i> <?= e(t('Refuzo')) ?></button></form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="col-xl-7">
        <div class="hf-card overflow-hidden reveal">
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                <h3 class="h5 mb-0"><?= e(t('Rezervimet e fundit')) ?></h3>
                <a class="small fw-bold" href="<?= e(url('admin/rezervimet.php')) ?>"><?= e(t('Të gjitha →')) ?></a>
            </div>
            <div class="hf-table-wrap">
                <table class="table hf-table align-middle mb-0">
                    <thead><tr><th><?= e(t('Kodi')) ?></th><th><?= e(t('Shërbimi')) ?></th><th><?= e(t('Data')) ?></th><th><?= e(t('Statusi')) ?></th></tr></thead>
                    <tbody>
                    <?php foreach ($recent as $b): ?>
                        <tr>
                            <td class="fw-bold text-navy text-nowrap"><?= e($b['Kodi']) ?></td>
                            <td><?= e(td($b['Sherbimi'])) ?><div class="small text-secondary"><?= e($b['KlientEmri']) ?> → <?= e($b['MjeshtriEmri']) ?></div></td>
                            <td class="text-nowrap small"><?= e(formatDate($b['DataRezervimit'])) ?></td>
                            <td><?= statusBadge($b['Statusi']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($recent === []): ?><tr><td colspan="4" class="text-center text-secondary py-4"><?= e(t('Nuk ka rezervime ende.')) ?></td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include ROOT_PATH . '/includes/footer.php';
