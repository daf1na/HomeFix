<?php
declare(strict_types=1);

/**
 * HOMEFIX - Rezervimi i një shërbimi (vetëm klientët).
 * Hapi 1 (GET): mjeshtri, shërbimi dhe data. Hapi 2 (POST): ora e lirë, adresa dhe përshkrimi.
 */
require_once dirname(__DIR__) . '/config/bootstrap.php';

Auth::requireRole(Auth::ROLE_CLIENT);

$pageTitle = t('Rezervo shërbimin');
$cities = array_values(array_unique(array_merge(allCities(), Craftsmen::cities())));
$clientRow = Social::user((int) Auth::id());
$errors = [];

// Lista e mjeshtrave aktivë (dropdown)
$craftsmen = Database::query(
    "SELECT m.ID_Mjeshtri, CONCAT(u.Emri, ' ', u.Mbiemri) AS Emri, m.Profesioni, u.Qyteti
     FROM Mjeshtrit m JOIN Perdoruesit u ON u.ID_Perdoruesi = m.ID_Perdoruesi
     WHERE m.StatusiAprovimit = 'aprovuar' AND u.Statusi = 'aktiv' ORDER BY u.Emri, u.Mbiemri"
);

// Zgjedhjet vijnë nga URL-ja (hapi 1) ose nga formulari (hapi 2)
$isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
$source = $isPost ? $_POST : $_GET;
$mId = (int) ($source['mjeshtri'] ?? 0);
$sId = (int) ($source['sherbimi'] ?? 0);
$date = trim((string) ($source['data'] ?? ''));
$profile = $mId > 0 ? Craftsmen::profile($mId, true) : null;
$services = $profile ? Craftsmen::services($mId) : [];
$service = null;
foreach ($services as $s) {
    if ((int) $s['ID_Sherbimi'] === $sId) {
        $service = $s;
    }
}
// Pa zgjedhje të vlefshme merret shërbimi i parë i mjeshtrit
if ($service === null && $services !== []) {
    $service = $services[0];
    $sId = (int) $service['ID_Sherbimi'];
}

// Vlerat fillestare të formularit; qyteti merret nga profili i klientit
$old = [
    'ora' => (string) ($source['ora'] ?? ''),
    'adresa' => '',
    'qyteti' => (string) ($clientRow['Qyteti'] ?? ($profile['Qyteti'] ?? '')),
    'pershkrimi' => '',
];

// Orët e lira për datën e zgjedhur (DateTime + disponueshmëria - rezervimet ekzistuese)
$slots = [];
if ($profile && $date !== '') {
    $slots = Bookings::slotsFor($mId, $date);
}

// Dërgimi i rezervimit: validim dhe krijim me sp_krijo_rezervim
if ($isPost) {
    $old = array_merge($old, postData([
        'adresa' => FILTER_DEFAULT, 'qyteti' => FILTER_DEFAULT, 'pershkrimi' => FILTER_DEFAULT,
    ]));
    $v = (new Validator())
        ->custom('mjeshtri', $profile !== null, 'Zgjidhni një mjeshtër të vlefshëm.')
        ->custom('sherbimi', $service !== null, 'Zgjidhni një shërbim.')
        ->futureDate('data', $date, 'Data')
        ->time('ora', $old['ora'], 'Ora')
        ->custom('ora', $old['ora'] !== '' && in_array($old['ora'], array_column(array_filter($slots, static fn($s) => $s['lire']), 'ora'), true), 'Ora e zgjedhur nuk është e lirë ose është jashtë orarit të punës.')
        ->length('adresa', $old['adresa'], 'Adresa', 5, 255)
        ->required('adresa', $old['adresa'], 'Adresa')
        ->inList('qyteti', $old['qyteti'], $cities, 'Qyteti')
        ->required('pershkrimi', $old['pershkrimi'], 'Përshkrimi i problemit')
        ->length('pershkrimi', $old['pershkrimi'], 'Përshkrimi i problemit', 10, 1000);

    if (!$v->passes()) {
        $errors[] = $v->first();
    } else {
        try {
            $booking = Bookings::create(Auth::id(), [
                'mjeshtri' => $mId, 'sherbimi' => $sId, 'data' => $date, 'ora' => $old['ora'],
                'adresa' => $old['adresa'], 'qyteti' => $old['qyteti'], 'pershkrimi' => $old['pershkrimi'],
            ]);
            flash('success', t('Rezervimi u dërgua me kodin {code}. Mjeshtri do t\'ju konfirmojë së shpejti.', ['code' => $booking['Kodi']]));
            redirect('klient/rezervimet.php');
        } catch (AppException $e) {
            $errors[] = $e->getMessage();
        }
    }
}

include ROOT_PATH . '/includes/header.php';
?>

<div class="container-xxl pt-4 pb-5">
    <nav aria-label="<?= e(t('Shtegu')) ?>" class="mb-3 small"><a href="<?= e(url('kerko.php')) ?>"><?= e(t('Kërko mjeshtër')) ?></a> <span class="text-secondary">/</span> <span><?= e(t('Rezervo')) ?></span></nav>

    <div class="row g-4">
        <div class="col-lg-8">
            <!-- Hapi 1: zgjedhja e mjeshtrit dhe datës -->
            <div class="hf-card hf-card-pad mb-4">
                <h2 class="h5 mb-1"><span class="badge bg-hf-teal me-1" style="background:var(--hf-teal)">1</span> <?= e(t('Zgjidhni mjeshtrin, shërbimin dhe datën')) ?></h2>
                <p class="text-secondary small mb-3"><?= e(t('Pasi zgjidhni datën, shfaqen orët e lira të mjeshtrit.')) ?></p>
                <form method="get" action="<?= e(url('rezervo.php')) ?>" class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="rMjeshtri"><?= e(t('Mjeshtri *')) ?></label>
                        <select class="form-select" id="rMjeshtri" name="mjeshtri" required>
                            <option value=""><?= e(t('Zgjidhni mjeshtrin')) ?></option>
                            <?php foreach ($craftsmen as $c): ?>
                                <option value="<?= (int) $c['ID_Mjeshtri'] ?>" <?= $mId === (int) $c['ID_Mjeshtri'] ? 'selected' : '' ?>><?= e($c['Emri']) ?> · <?= e(td($c['Profesioni'])) ?> (<?= e((string) $c['Qyteti']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="rSherbimi"><?= e(t('Shërbimi *')) ?></label>
                        <select class="form-select" id="rSherbimi" name="sherbimi" <?= $services === [] ? 'disabled' : '' ?>>
                            <?php foreach ($services as $s): ?>
                                <option value="<?= (int) $s['ID_Sherbimi'] ?>" <?= $sId === (int) $s['ID_Sherbimi'] ? 'selected' : '' ?>><?= e(td($s['Titulli'])) ?> — <?= e(money($s['Cmimi'])) ?></option>
                            <?php endforeach; ?>
                            <?php if ($services === []): ?><option value=""><?= e(t('Zgjidhni fillimisht mjeshtrin')) ?></option><?php endif; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="rData"><?= e(t('Data *')) ?></label>
                        <input class="form-control" type="date" id="rData" name="data" value="<?= e($date) ?>" data-min-today required>
                    </div>
                    <div class="col-md-6 d-flex align-items-end">
                        <button class="btn btn-hf-outline w-100" type="submit"><i class="bi bi-clock"></i> <?= e(t('Shfaq orët e lira')) ?></button>
                    </div>
                </form>
            </div>

            <!-- Hapi 2: orari dhe detajet -->
            <div class="hf-card hf-card-pad">
                <h2 class="h5 mb-3"><span class="badge me-1" style="background:var(--hf-teal)">2</span> <?= e(t('Orari dhe detajet e punës')) ?></h2>

                <?php foreach ($errors as $err): ?>
                    <div class="alert hf-alert hf-alert-danger"><i class="bi bi-exclamation-triangle me-1"></i><?= e(td($err)) ?></div>
                <?php endforeach; ?>

                <?php if (!$profile): ?>
                    <?= emptyState('bi-person-x', 'Zgjidhni një mjeshtër', 'Përdorni listën më lart për të zgjedhur mjeshtrin që dëshironi.') ?>
                <?php elseif ($date === ''): ?>
                    <p class="text-secondary mb-0"><?= e(t('Zgjidhni një datë për të parë orët e lira.')) ?></p>
                <?php elseif ($slots === []): ?>
                    <div class="alert hf-alert hf-alert-warning mb-0"><i class="bi bi-calendar-x me-1"></i><?= e(t('Mjeshtri nuk punon në datën e zgjedhur. Provoni një datë tjetër.')) ?></div>
                <?php else: ?>
                    <form method="post" action="<?= e(url('rezervo.php')) ?>" novalidate>
                        <?= Security::csrfField() ?>
                        <input type="hidden" name="mjeshtri" value="<?= $mId ?>">
                        <input type="hidden" name="sherbimi" value="<?= $sId ?>">
                        <input type="hidden" name="data" value="<?= e($date) ?>">

                        <label class="form-label d-block"><?= e(t('Orët e lira për {date}', ['date' => formatDate($date)])) ?></label>
                        <div class="d-flex flex-wrap gap-2 mb-4" role="radiogroup" aria-label="<?= e(t('Orët e lira')) ?>">
                            <?php foreach ($slots as $slot): ?>
                                <?php $id = 'slot-' . str_replace(':', '', $slot['ora']); ?>
                                <input class="btn-check" type="radio" name="ora" id="<?= e($id) ?>" value="<?= e($slot['ora']) ?>" <?= !$slot['lire'] ? 'disabled' : '' ?> <?= $old['ora'] === $slot['ora'] ? 'checked' : '' ?>>
                                <label class="btn btn-outline-secondary rounded-3 fw-semibold <?= $slot['lire'] ? '' : 'text-decoration-line-through' ?>" for="<?= e($id) ?>" style="min-width:86px">
                                    <?= e($slot['ora']) ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <style>.btn-check:checked + .btn-outline-secondary { background: var(--hf-teal); border-color: var(--hf-teal); color:#fff; }</style>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="rAdresa"><?= e(t('Adresa e punës *')) ?></label>
                                <input class="form-control" id="rAdresa" name="adresa" maxlength="255" required value="<?= e($old['adresa']) ?>" placeholder="<?= e(t('Rruga, numri, kati')) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="rQyteti"><?= e(t('Qyteti *')) ?></label>
                                <select class="form-select" id="rQyteti" name="qyteti" required>
                                    <option value=""><?= e(t('Zgjidhni qytetin')) ?></option>
                                    <?php foreach ($cities as $city): ?>
                                        <option value="<?= e($city) ?>" <?= $old['qyteti'] === $city ? 'selected' : '' ?>><?= e($city) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="rPershkrimi"><?= e(t('Përshkruani problemin *')) ?></label>
                                <textarea class="form-control" id="rPershkrimi" name="pershkrimi" rows="4" minlength="10" maxlength="1000" required placeholder="<?= e(t('P.sh. Rrjedhje uji nën lavamanin e kuzhinës, që nga dje.')) ?>"><?= e($old['pershkrimi']) ?></textarea>
                            </div>
                            <div class="col-12">
                                <button class="btn btn-hf-primary btn-lg w-100" type="submit"><i class="bi bi-send-check"></i> <?= e(t('Dërgo kërkesën për rezervim')) ?></button>
                            </div>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <!-- Përmbledhja e rezervimit -->
        <aside class="col-lg-4">
            <div class="hf-card hf-card-pad hf-side-box">
                <h2 class="h5 mb-3"><?= e(t('Përmbledhja')) ?></h2>
                <?php if ($profile): ?>
                    <div class="d-flex gap-3 align-items-center mb-3">
                        <img src="<?= e(imageSrc($profile['Foto'], HF_FALLBACK_CRAFTSMAN)) ?>" alt="<?= e(t('Foto e {name}', ['name' => $profile['EmriPlote']])) ?>" style="width:64px;height:64px;border-radius:16px;object-fit:cover">
                        <div>
                            <strong class="text-navy d-block"><?= e($profile['EmriPlote']) ?></strong>
                            <span class="small text-secondary"><?= e(td($profile['Profesioni'])) ?></span>
                        </div>
                    </div>
                    <?php if ($service): ?>
                        <div class="d-flex justify-content-between py-2 border-top"><span class="text-secondary"><?= e(t('Shërbimi')) ?></span><strong class="text-end"><?= e(td($service['Titulli'])) ?></strong></div>
                        <div class="d-flex justify-content-between py-2 border-top"><span class="text-secondary"><?= e(t('Kohëzgjatja')) ?></span><strong>~<?= e(decimal((float) $service['KohezgjatjaOre'])) ?> <?= e(t('orë')) ?></strong></div>
                        <div class="d-flex justify-content-between py-2 border-top"><span class="text-secondary"><?= e(t('Çmimi')) ?></span><strong class="text-navy fs-5"><?= e(money($service['Cmimi'])) ?></strong></div>
                    <?php endif; ?>
                <?php else: ?>
                    <p class="text-secondary mb-0"><?= e(t('Zgjidhni një mjeshtër për të parë përmbledhjen.')) ?></p>
                <?php endif; ?>
                <hr>
                <ul class="small text-secondary ps-3 mb-0">
                    <li class="mb-1"><?= e(t('Rezervimi konfirmohet nga mjeshtri.')) ?></li>
                    <li class="mb-1"><?= e(t('Konfirmimi me kodin HF-… ruhet si skedar.')) ?></li>
                    <li><?= e(t('Mund ta anuloni deri në pranimin e kërkesës.')) ?></li>
                </ul>
            </div>
        </aside>
    </div>
</div>

<?php
$extraScripts = '<script>
(function () {
  var m = document.getElementById("rMjeshtri");
  var s = document.getElementById("rSherbimi");
  var d = document.getElementById("rData");
  if (m) m.addEventListener("change", function () { if (s) s.disabled = true; m.form.submit(); });
  if (s) s.addEventListener("change", function () { if (m && m.value) s.form.submit(); });
  if (d) d.addEventListener("change", function () { if (m && m.value && d.value) d.form.submit(); });
})();
</script>';
include ROOT_PATH . '/includes/footer.php';
