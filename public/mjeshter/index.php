<?php
declare(strict_types=1);

/**
 * HOMEFIX - Përmbledhja e mjeshtrit: kërkesat e reja, punët aktive, performanca
 * mujore, disponueshmëria dhe mesazhet.
 */
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

Auth::requireRole(Auth::ROLE_CRAFTSMAN);
$userId = (int) Auth::id();
// Faqja punon mbi profilin profesional të mjeshtrit të kyçur
$profile = Craftsmen::profileByUserId($userId);
if ($profile === null) {
    abortWith(404, t('Profili juaj profesional nuk u gjet. Kontaktoni administratorin.'));
}
$cid = (int) $profile['ID_Mjeshtri'];
$pageTitle = t('Përmbledhja');
$layout = 'panel';

// Ndryshimi i statusit nga mjeshtri (procedura e ruajtur valideon kalimin)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'status') {
    try {
        Bookings::changeStatus((int) ($_POST['rezervimi'] ?? 0), (string) ($_POST['statusi'] ?? ''), $userId, Auth::ROLE_CRAFTSMAN);
        flash('success', 'Statusi i rezervimit u përditësua.');
    } catch (AppException $e) {
        flash('danger', $e->getMessage());
    }
    redirect('mjeshter/index.php');
}

// Të dhënat e panelit
$stats = Craftsmen::stats($cid);
$t = $stats['totali'];
$bookings = Bookings::forCraftsman($cid);
$requests = array_values(array_filter($bookings, static fn($b) => $b['Statusi'] === 'Në pritje'));
$upcoming = array_values(array_filter($bookings, static fn($b) => in_array($b['Statusi'], ['Pranuar', 'Në proces'], true)));
$contacts = array_slice(Social::contacts($userId), 0, 4);
$availability = Craftsmen::availability($cid);

// Performanca mujore: 6 muajt e fundit (edhe muajt pa të dhëna)
$monthlyMap = [];
foreach ($stats['mujore'] as $row) {
    $monthlyMap[$row['Muaji']] = $row;
}
$labels = [];
$counts = [];
$earnings = [];
$months = months();
for ($i = 5; $i >= 0; $i--) {
    $dt = new DateTimeImmutable("first day of -$i month");
    $key = $dt->format('Y-m');
    $labels[] = ucfirst($months[(int) $dt->format('n') - 1]);
    $counts[] = (int) ($monthlyMap[$key]['Totali'] ?? 0);
    $earnings[] = (float) ($monthlyMap[$key]['TeArdhurat'] ?? 0);
}

// Butonat sipas statusit aktual: [statusi i ri, etiketa, klasa CSS, ikona]
$nextActions = [
    'Në pritje'  => [['Pranuar', 'Prano', 'btn-hf-primary', 'bi-check2'], ['Refuzuar', 'Refuzo', 'btn-hf-danger', 'bi-x']],
    'Pranuar'    => [['Në proces', 'Fillo punën', 'btn-hf-navy', 'bi-play'], ['Anuluar', 'Anulo', 'btn-hf-danger', 'bi-slash-circle']],
    'Në proces'  => [['Përfunduar', 'Shëno të përfunduar', 'btn-hf-primary', 'bi-flag']],
];

// Grafiku Chart.js: rezervimet dhe të ardhurat mujore
$extraScripts = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
  if (window.Chart) {
    new Chart(document.getElementById("perfChart"), {
      type: "bar",
      data: {
        labels: ' . json_encode($labels, JSON_UNESCAPED_UNICODE) . ',
        datasets: [
          { label: ' . json_encode(t('Rezervime'), JSON_UNESCAPED_UNICODE) . ', data: ' . json_encode($counts) . ', backgroundColor: "#1B998B", borderRadius: 8, yAxisID: "y" },
          { label: ' . json_encode(t('Të ardhura (€)'), JSON_UNESCAPED_UNICODE) . ', data: ' . json_encode($earnings) . ', type: "line", borderColor: "#F2A65A", backgroundColor: "#F2A65A", tension: .35, yAxisID: "y1" }
        ]
      },
      options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: "bottom" } },
        scales: { y: { beginAtZero: true, ticks: { precision: 0 } }, y1: { beginAtZero: true, position: "right", grid: { drawOnChartArea: false } } } }
    });
  }
</script>';

include ROOT_PATH . '/includes/header.php';
?>

<!-- Përshëndetja -->
<div class="hf-greet mb-4 reveal">
    <div class="row align-items-center g-3 position-relative" style="z-index:1">
        <div class="col-lg-8">
            <p class="mb-1 small fw-bold" style="color:#8fd9cd"><?= e(td($profile['Profesioni'])) ?></p>
            <h2><?= e(t('Mirë se erdhët, {name}!', ['name' => $profile['Emri']])) ?></h2>
            <p class="mt-2"><?= t('Keni {n} kërkesa të reja për rezervim. Vlerësimi juaj mesatar është {rating}.', ['n' => '<strong class="text-white">' . count($requests) . '</strong>', 'rating' => '<strong class="text-white">' . e(decimal((float) $profile['VleresimiMesatar'])) . '</strong>']) ?></p>
        </div>
        <div class="col-lg-4 d-flex flex-wrap gap-2 justify-content-lg-end">
            <a class="btn btn-hf-accent" href="<?= e(url('mjeshter/sherbimet.php')) ?>"><i class="bi bi-plus-lg"></i> <?= e(t('Shërbim i ri')) ?></a>
            <a class="btn btn-outline-light" href="<?= e(url('mjeshtri.php?id=' . $cid)) ?>"><i class="bi bi-eye"></i> <?= e(t('Profili publik')) ?></a>
        </div>
    </div>
</div>

<?php if ((int) $profile['Verifikuar'] === 0): ?>
    <div class="alert hf-alert hf-alert-warning"><i class="bi bi-hourglass-split me-1"></i> <?= e(t('Profili juaj është në pritje të verifikimit nga administratori. Rezervimet e reja mund të mos shfaqen publikisht derisa të aprovohet.')) ?></div>
<?php endif; ?>

<!-- Kartelat e statistikave -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3 reveal"><?= statCard('bi-inbox', (string) count($requests), 'Kërkesa të reja', 'orange') ?></div>
    <div class="col-6 col-xl-3 reveal"><?= statCard('bi-check2-circle', (string) $t['Perfunduara'], 'Punë të përfunduara', 'green') ?></div>
    <div class="col-6 col-xl-3 reveal"><?= statCard('bi-star-fill', decimal((float) $profile['VleresimiMesatar']), 'Vlerësimi mesatar', '') ?></div>
    <div class="col-6 col-xl-3 reveal"><?= statCard('bi-wallet2', money($t['TeArdhurat']), 'Të ardhurat totale', 'navy') ?></div>
</div>

<!-- Performanca mujore dhe statuset -->
<div class="row g-4 mb-4">
    <div class="col-xl-8">
        <div class="hf-card hf-card-pad reveal h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h3 class="h5 mb-0"><?= e(t('Performanca mujore')) ?></h3>
                <a class="small fw-bold" href="<?= e(url('mjeshter/statistikat.php')) ?>"><?= e(t('Statistikat e plota →')) ?></a>
            </div>
            <div class="hf-chart-box"><canvas id="perfChart" role="img" aria-label="<?= e(t('Grafiku i rezervimeve dhe të ardhurave mujore')) ?>"></canvas></div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="hf-card hf-card-pad reveal h-100">
            <h3 class="h5 mb-3"><?= e(t('Statistikat e rezervimeve')) ?></h3>
            <div class="row g-2">
                <?php foreach (['NePritje' => 'Në pritje', 'Pranuara' => 'Pranuar', 'NeProces' => 'Në proces', 'Perfunduara' => 'Përfunduar', 'Refuzuara' => 'Refuzuar', 'Anuluara' => 'Anuluar'] as $k => $label): ?>
                    <div class="col-6"><div class="hf-status-tile"><div class="n"><?= (int) $t[$k] ?></div><div class="t"><?= e(t($label)) ?></div></div></div>
                <?php endforeach; ?>
            </div>
            <div class="mt-3 small text-secondary"><?= e(t('Totali i rezervimeve:')) ?> <strong class="text-navy"><?= (int) $t['Totali'] ?></strong></div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Kërkesat e reja dhe punët aktive -->
    <div class="col-xl-7">
        <div class="hf-card hf-card-pad reveal mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="h5 mb-0"><?= e(t('Kërkesat e reja për rezervim')) ?></h3>
                <a class="small fw-bold" href="<?= e(url('mjeshter/rezervimet.php')) ?>"><?= e(t('Të gjitha →')) ?></a>
            </div>
            <?php if ($requests === []): ?>
                <p class="text-secondary mb-0"><?= e(t('Nuk ka kërkesa të reja.')) ?></p>
            <?php endif; ?>
            <?php foreach (array_slice($requests, 0, 5) as $b): ?>
                <div class="hf-booking-card mb-3">
                    <div class="d-flex justify-content-between flex-wrap gap-2">
                        <span class="code"><?= e($b['Kodi']) ?></span>
                        <?= statusBadge($b['Statusi']) ?>
                    </div>
                    <h4 class="h6 mt-1 mb-1"><?= e(td($b['Sherbimi'])) ?> · <?= e($b['KlientEmri'] . ' ' . $b['KlientMbiemri']) ?></h4>
                    <p class="small text-secondary mb-2"><i class="bi bi-calendar3"></i> <?= e(t('{date}, ora {time}', ['date' => formatDate($b['DataRezervimit']), 'time' => substr((string) $b['OraRezervimit'], 0, 5)])) ?> · <i class="bi bi-geo-alt"></i> <?= e($b['Adresa']) ?></p>
                    <p class="small mb-3"><?= e(mb_substr((string) $b['Pershkrimi'], 0, 160)) ?></p>
                    <div class="d-flex gap-2 flex-wrap">
                        <?php foreach ($nextActions['Në pritje'] as [$st, $label, $cls, $icon]): ?>
                            <form method="post" action="<?= e(url('mjeshter/index.php')) ?>">
                                <?= Security::csrfField() ?>
                                <input type="hidden" name="action" value="status">
                                <input type="hidden" name="rezervimi" value="<?= (int) $b['ID_Rezervimi'] ?>">
                                <input type="hidden" name="statusi" value="<?= e($st) ?>">
                                <button class="btn btn-sm <?= e($cls) ?>"><i class="bi <?= e($icon) ?>"></i> <?= e(t($label)) ?></button>
                            </form>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="hf-card hf-card-pad reveal">
            <h3 class="h5 mb-3"><?= e(t('Punët aktive')) ?></h3>
            <?php if ($upcoming === []): ?>
                <p class="text-secondary mb-0"><?= e(t('Nuk keni punë aktive.')) ?></p>
            <?php endif; ?>
            <?php foreach ($upcoming as $b): ?>
                <div class="hf-list-item">
                    <div class="flex-grow-1">
                        <strong class="text-navy d-block"><?= e(td($b['Sherbimi'])) ?></strong>
                        <span class="hf-muted-small"><?= e($b['KlientEmri'] . ' ' . $b['KlientMbiemri']) ?> · <?= e(formatDate($b['DataRezervimit'])) ?> <?= e(substr((string) $b['OraRezervimit'], 0, 5)) ?></span>
                    </div>
                    <?= statusBadge($b['Statusi']) ?>
                    <?php foreach ($nextActions[$b['Statusi']] ?? [] as [$st, $label, $cls, $icon]): ?>
                        <form method="post" action="<?= e(url('mjeshter/index.php')) ?>">
                            <?= Security::csrfField() ?>
                            <input type="hidden" name="action" value="status">
                            <input type="hidden" name="rezervimi" value="<?= (int) $b['ID_Rezervimi'] ?>">
                            <input type="hidden" name="statusi" value="<?= e($st) ?>">
                            <button class="btn btn-sm <?= e($cls) ?>" <?= $st === 'Anuluar' ? 'data-confirm="' . e(t('Anulo këtë punë?')) . '"' : '' ?>><i class="bi <?= e($icon) ?>"></i> <?= e(t($label)) ?></button>
                        </form>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Disponueshmëria dhe mesazhet -->
    <div class="col-xl-5">
        <div class="hf-card hf-card-pad reveal mb-4">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h3 class="h5 mb-0"><?= e(t('Disponueshmëria')) ?></h3>
                <a class="small fw-bold" href="<?= e(url('mjeshter/kalendari.php')) ?>"><?= e(t('Ndrysho →')) ?></a>
            </div>
            <?php
            $wd = weekdays();
            $openDays = array_filter($availability, static fn($a) => (int) $a['Aktive'] === 1);
            ?>
            <?php if ($openDays === []): ?>
                <p class="text-secondary mb-0"><?= e(t('Nuk keni orar të caktuar.')) ?></p>
            <?php endif; ?>
            <?php foreach ($openDays as $a): ?>
                <div class="d-flex justify-content-between py-1 small">
                    <span class="fw-semibold"><?= e($wd[(int) $a['DitaJaves']]) ?></span>
                    <span class="text-secondary"><?= e(substr((string) $a['OraNises'], 0, 5)) ?> – <?= e(substr((string) $a['OraMbarimit'], 0, 5)) ?></span>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="hf-card hf-card-pad reveal">
            <h3 class="h5 mb-2"><?= e(t('Mesazhet e fundit')) ?></h3>
            <?php if ($contacts === []): ?>
                <p class="text-secondary mb-0"><?= e(t('Nuk keni mesazhe.')) ?></p>
            <?php endif; ?>
            <?php foreach ($contacts as $c): ?>
                <a class="hf-contact" href="<?= e(url('mesazhet.php?with=' . (int) $c['ID_Perdoruesi'])) ?>">
                    <?= avatar($c['Emri'] . ' ' . $c['Mbiemri']) ?>
                    <div class="flex-grow-1 min-w-0">
                        <strong class="d-block text-navy"><?= e($c['Emri'] . ' ' . $c['Mbiemri']) ?></strong>
                        <span class="preview d-block"><?= e((string) ($c['Fundit'] ?? '')) ?></span>
                    </div>
                    <?php if ((int) $c['PaLexuara'] > 0): ?><span class="hf-count"><?= (int) $c['PaLexuara'] ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php include ROOT_PATH . '/includes/footer.php';
