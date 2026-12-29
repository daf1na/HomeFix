<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';

Auth::requireRole(Auth::ROLE_CRAFTSMAN);
$userId = (int) Auth::id();
$profile = Craftsmen::profileByUserId($userId);
if ($profile === null) {
    abortWith(404, 'Profili juaj profesional nuk u gjet.');
}
$cid = (int) $profile['ID_Mjeshtri'];
$pageTitle = 'Kalendari';
$layout = 'panel';
$weekdays = weekdaysSq();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    try {
        $input = $_POST['dita'] ?? [];
        $days = [];
        for ($d = 1; $d <= 7; $d++) {
            $row = is_array($input[$d] ?? null) ? $input[$d] : [];
            $nga = (string) ($row['nga'] ?? '08:00');
            $deri = (string) ($row['deri'] ?? '17:00');
            $aktive = !empty($row['aktive']);
            if ($aktive) {
                (new Validator())
                    ->time('nga', $nga, 'Ora e fillimit')
                    ->time('deri', $deri, 'Ora e mbarimit')
                    ->custom('deri', $deri > $nga, 'Ora e mbarimit duhet të jetë pas orës së fillimit (' . $weekdays[$d] . ').')
                    ->passes() or throw new AppException('Orari nuk është i saktë për ' . $weekdays[$d] . '.');
            }
            $days[$d] = ['aktive' => $aktive, 'nga' => $nga, 'deri' => $deri];
        }
        Craftsmen::saveAvailability($cid, $days);
        flash('success', 'Orari i punës u ruajt.');
    } catch (AppException $e) {
        flash('danger', $e->getMessage());
    }
    redirect('mjeshter/kalendari.php');
}

$availability = [];
foreach (Craftsmen::availability($cid) as $a) {
    $availability[(int) $a['DitaJaves']] = $a;
}

// Kalendari i 14 ditëve: rezervimet sipas datës (DateTime + date)
$start = new DateTimeImmutable('today');
$end = $start->modify('+13 days');
$bookingsByDate = [];
foreach (Bookings::calendar($cid, $start->format('Y-m-d'), $end->format('Y-m-d')) as $b) {
    $bookingsByDate[$b['DataRezervimit']][] = $b;
}

include __DIR__ . '/../includes/header.php';
?>

<div class="hf-page-head">
    <div>
        <h2>Kalendari i disponueshmërisë</h2>
        <p>Caktoni orarin tuaj javor dhe shikoni rezervimet e 14 ditëve të ardhshme.</p>
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-5">
        <div class="hf-card hf-card-pad hf-side-box">
            <h2 class="h5 mb-3"><i class="bi bi-clock-history text-teal"></i> Orari javor</h2>
            <form method="post" action="<?= e(url('mjeshter/kalendari.php')) ?>">
                <?= Security::csrfField() ?>
                <?php for ($d = 1; $d <= 7; $d++):
                    $a = $availability[$d] ?? null;
                    $on = $a && (int) $a['Aktive'] === 1;
                    $nga = $a ? substr((string) $a['OraNises'], 0, 5) : '08:00';
                    $deri = $a ? substr((string) $a['OraMbarimit'], 0, 5) : '17:00';
                ?>
                    <div class="d-flex flex-wrap align-items-center gap-2 py-2 border-bottom">
                        <div class="form-check form-switch me-auto" style="min-width:130px">
                            <input class="form-check-input" type="checkbox" id="d<?= $d ?>" name="dita[<?= $d ?>][aktive]" value="1" <?= $on ? 'checked' : '' ?>>
                            <label class="form-check-label fw-semibold" for="d<?= $d ?>"><?= e($weekdays[$d]) ?></label>
                        </div>
                        <input class="form-control form-control-sm" style="width:110px" type="time" name="dita[<?= $d ?>][nga]" value="<?= e($nga) ?>" aria-label="Fillimi">
                        <span class="text-secondary">–</span>
                        <input class="form-control form-control-sm" style="width:110px" type="time" name="dita[<?= $d ?>][deri]" value="<?= e($deri) ?>" aria-label="Mbarimi">
                    </div>
                <?php endfor; ?>
                <button class="btn btn-hf-primary w-100 mt-3" type="submit"><i class="bi bi-save"></i> Ruaj orarin</button>
            </form>
        </div>
    </div>

    <div class="col-xl-7">
        <div class="hf-card hf-card-pad">
            <h2 class="h5 mb-3">14 ditët e ardhshme</h2>
            <div class="hf-calendar-grid">
                <?php
                $cursor = $start;
                for ($i = 0; $i < 14; $i++):
                    $dateKey = $cursor->format('Y-m-d');
                    $wd = (int) $cursor->format('N');
                    $working = isset($availability[$wd]) && (int) $availability[$wd]['Aktive'] === 1;
                    $items = $bookingsByDate[$dateKey] ?? [];
                ?>
                    <div class="hf-day <?= $working ? '' : 'is-off' ?>">
                        <div class="hf-day-head"><?= e($weekdays[$wd]) ?> · <?= e($cursor->format('d.m')) ?></div>
                        <?php if (!$working): ?>
                            <small class="text-secondary">Pushim</small>
                        <?php elseif ($items === []): ?>
                            <small class="text-success fw-semibold">I lirë</small>
                        <?php endif; ?>
                        <?php foreach ($items as $b):
                            $cls = $b['Statusi'] === 'Përfunduar' ? 'done' : ($b['Statusi'] === 'Në pritje' ? 'pending' : '');
                        ?>
                            <a class="hf-day-item <?= e($cls) ?>" href="<?= e(url('mjeshter/rezervimet.php')) ?>" title="<?= e($b['Kodi']) ?>">
                                <?= e(substr((string) $b['OraRezervimit'], 0, 5)) ?> · <?= e($b['Sherbimi']) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php
                    $cursor = $cursor->modify('+1 day');
                endfor;
                ?>
            </div>
            <div class="small text-secondary mt-3 d-flex gap-3 flex-wrap">
                <span><span class="hf-day-item d-inline-block m-0 px-2">I pranuar</span></span>
                <span><span class="hf-day-item pending d-inline-block m-0 px-2">Në pritje</span></span>
                <span><span class="hf-day-item done d-inline-block m-0 px-2">Përfunduar</span></span>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php';
