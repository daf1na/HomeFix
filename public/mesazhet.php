<?php
declare(strict_types=1);

/**
 * HOMEFIX - Mesazhet (të përbashkëta për klientët, mjeshtrat dhe administratorin).
 * Administratori ka edhe skedën e mesazheve nga formulari publik i kontaktit (Kontaktet).
 */
require_once dirname(__DIR__) . '/config/bootstrap.php';

Auth::requireLogin();
$me = (int) Auth::id();
$role = (string) Auth::role();
$pageTitle = t('Mesazhet');
$layout = 'panel';
$with = (int) (filter_input(INPUT_GET, 'with', FILTER_VALIDATE_INT) ?: 0);
$tab = (string) (filter_input(INPUT_GET, 'tab', FILTER_UNSAFE_RAW) ?? 'bisedat');

// Veprimet POST: kontakt_lexo dhe kontakt_fshi (admin), send (të gjithë)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = (string) ($_POST['action'] ?? 'send');
    try {
        if ($action === 'kontakt_lexo' && $role === Auth::ROLE_ADMIN) {
            Admin::markContactRead((int) ($_POST['id'] ?? 0));
            flash('success', 'Mesazhi i kontaktit u shënua si i lexuar.');
            redirect('mesazhet.php?tab=kontaktet');
        }
        if ($action === 'kontakt_fshi' && $role === Auth::ROLE_ADMIN) {
            Admin::deleteContact((int) ($_POST['id'] ?? 0));
            flash('success', 'Mesazhi i kontaktit u fshi.');
            redirect('mesazhet.php?tab=kontaktet');
        }
        // Dërgimi i mesazhit, vetëm mes roleve të lejuara (Social::canMessage)
        $to = (int) ($_POST['to'] ?? 0);
        $target = Social::user($to);
        if (!$target || !Social::canMessage($role, (string) $target['Roli'])) {
            throw new AppException(t('Nuk keni leje t\'i dërgoni mesazh këtij përdoruesi.'));
        }
        Social::sendMessage($me, $to, (string) ($_POST['message'] ?? ''));
        redirect('mesazhet.php?with=' . $to);
    } catch (AppException $e) {
        flash('danger', $e->getMessage());
        redirect('mesazhet.php' . ($with ? '?with=' . $with : ''));
    }
}

// Lista e bisedave dhe përdoruesit me të cilët mund të fillohet bisedë
$contacts = Social::contacts($me);
$messageable = Social::messageableUsers($me, $role);
$partner = null;
$thread = [];
$lastId = 0;
// Biseda e hapur; $lastId përdoret nga polling-u AJAX për mesazhet e reja
if ($with > 0) {
    $partner = Social::user($with);
    if ($partner === null || $with === $me || !Social::canMessage($role, (string) $partner['Roli'])) {
        flash('warning', 'Kjo bisedë nuk është e disponueshme.');
        redirect('mesazhet.php');
    }
    $thread = Social::conversation($me, $with);
    foreach ($thread as $m) {
        $lastId = max($lastId, (int) $m['ID_Mesazhi']);
    }
}
// Pamjet e administratorit: të gjitha mesazhet dhe formulari publik i kontaktit
$allMessages = ($role === Auth::ROLE_ADMIN && $with === 0 && $tab !== 'kontaktet') ? Social::allMessages(100) : [];
$publicContacts = ($role === Auth::ROLE_ADMIN) ? Admin::contacts() : [];
$unreadContacts = count(array_filter($publicContacts, static fn(array $c): bool => $c['Statusi'] === 'E re'));

include ROOT_PATH . '/includes/header.php';
?>

<!-- Titulli dhe fillimi i një bisede të re -->
<div class="hf-page-head">
    <div>
        <h2><?= e(t('Mesazhet')) ?></h2>
        <p><?= e(t('Komunikim i drejtpërdrejtë dhe i sigurt me përditësim automatik.')) ?></p>
    </div>
    <?php if ($messageable !== []): ?>
        <form method="get" action="<?= e(url('mesazhet.php')) ?>" class="d-flex gap-2">
            <select class="form-select" name="with" aria-label="<?= e(t('Fillo bisedë të re')) ?>" style="min-width:240px" required>
                <option value=""><?= e(t('Fillo bisedë të re…')) ?></option>
                <?php foreach ($messageable as $u): ?>
                    <option value="<?= (int) $u['ID_Perdoruesi'] ?>" <?= $with === (int) $u['ID_Perdoruesi'] ? 'selected' : '' ?>>
                        <?= e($u['Emri'] . ' ' . $u['Mbiemri']) ?> (<?= e(td((string) $u['RoliEmri'])) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-hf-primary text-nowrap" type="submit"><i class="bi bi-chat-plus"></i> <?= e(t('Hap')) ?></button>
        </form>
    <?php endif; ?>
</div>

<?php if ($role === Auth::ROLE_ADMIN): ?>
    <!-- Skedat e administratorit -->
    <ul class="nav hf-tabs mb-4">
        <li class="nav-item"><a class="nav-link <?= $tab !== 'kontaktet' ? 'active' : '' ?>" href="<?= e(url('mesazhet.php')) ?>"><?= e(t('Bisedat & monitorimi')) ?></a></li>
        <li class="nav-item"><a class="nav-link <?= $tab === 'kontaktet' ? 'active' : '' ?>" href="<?= e(url('mesazhet.php?tab=kontaktet')) ?>"><?= e(t('Formulari i kontaktit ({n} të reja)', ['n' => $unreadContacts])) ?></a></li>
    </ul>
<?php endif; ?>

<?php if ($role === Auth::ROLE_ADMIN && $tab === 'kontaktet'): ?>
    <!-- Mesazhet nga formulari i kontaktit -->
    <div class="hf-card overflow-hidden">
        <div class="hf-table-wrap">
            <table class="table hf-table align-middle mb-0">
                <thead><tr><th><?= e(t('Dërguesi')) ?></th><th><?= e(t('Subjekti')) ?></th><th><?= e(t('Mesazhi')) ?></th><th><?= e(t('Data')) ?></th><th><?= e(t('Statusi')) ?></th><th class="text-end"><?= e(t('Veprime')) ?></th></tr></thead>
                <tbody>
                <?php foreach ($publicContacts as $c): ?>
                    <tr>
                        <td>
                            <div class="fw-semibold text-navy"><?= e($c['Emri']) ?></div>
                            <div class="small text-secondary"><?= e($c['Email']) ?><?= !empty($c['Telefoni']) ? ' · ' . e($c['Telefoni']) : '' ?></div>
                        </td>
                        <td class="small fw-semibold"><?= e(td((string) ($c['Subjekti'] ?? '—'))) ?></td>
                        <td class="small" style="max-width:340px"><?= e((string) $c['Mesazhi']) ?></td>
                        <td class="small text-nowrap"><?= e(formatDate((string) $c['KrijuarMe'], true)) ?></td>
                        <td><?= $c['Statusi'] === 'E re' ? '<span class="hf-badge hf-badge-pending">' . e(t('E re')) . '</span>' : '<span class="hf-badge hf-badge-done">' . e(t('E lexuar')) . '</span>' ?></td>
                        <td class="text-end text-nowrap">
                            <?php if ($c['Statusi'] === 'E re'): ?>
                                <form method="post" class="d-inline" action="<?= e(url('mesazhet.php?tab=kontaktet')) ?>">
                                    <?= Security::csrfField() ?>
                                    <input type="hidden" name="action" value="kontakt_lexo">
                                    <input type="hidden" name="id" value="<?= (int) $c['ID_Kontakti'] ?>">
                                    <button class="btn btn-sm btn-hf-outline" title="<?= e(t('Shëno si të lexuar')) ?>"><i class="bi bi-check2"></i></button>
                                </form>
                            <?php endif; ?>
                            <form method="post" class="d-inline" action="<?= e(url('mesazhet.php?tab=kontaktet')) ?>">
                                <?= Security::csrfField() ?>
                                <input type="hidden" name="action" value="kontakt_fshi">
                                <input type="hidden" name="id" value="<?= (int) $c['ID_Kontakti'] ?>">
                                <button class="btn btn-sm btn-hf-danger" data-confirm="<?= e(t('Fshi këtë mesazh kontakti?')) ?>" title="<?= e(t('Fshi')) ?>"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($publicContacts === []): ?><tr><td colspan="6" class="text-center text-secondary py-4"><?= e(t('Nuk ka mesazhe nga formulari i kontaktit.')) ?></td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php else: ?>
<div class="row g-4">
    <!-- Lista e bisedave -->
    <div class="col-lg-4 col-xl-3">
        <div class="hf-card p-3">
            <h3 class="h6 fw-bold text-navy px-2 mb-2"><?= e(t('Bisedat e mia')) ?></h3>
            <?php if ($contacts === []): ?>
                <p class="text-secondary small px-2 mb-0"><?= e(t('Nuk keni biseda ende.')) ?> <?= $role === Auth::ROLE_CLIENT ? e(t('Zgjidhni një mjeshtër më sipër për të filluar.')) : '' ?></p>
            <?php endif; ?>
            <?php foreach ($contacts as $c): ?>
                <a class="hf-contact <?= (int) $c['ID_Perdoruesi'] === $with ? 'is-active' : '' ?>" href="<?= e(url('mesazhet.php?with=' . (int) $c['ID_Perdoruesi'])) ?>">
                    <?= avatar($c['Emri'] . ' ' . $c['Mbiemri']) ?>
                    <div class="flex-grow-1 min-w-0">
                        <div class="d-flex justify-content-between align-items-center">
                            <strong class="text-navy text-truncate"><?= e($c['Emri'] . ' ' . $c['Mbiemri']) ?></strong>
                            <?php if ((int) $c['PaLexuara'] > 0): ?><span class="hf-count"><?= (int) $c['PaLexuara'] ?></span><?php endif; ?>
                        </div>
                        <div class="preview"><?= e((string) ($c['Fundit'] ?? '')) ?></div>
                        <small class="text-secondary"><?= $c['KohaFundit'] ? e(timeAgo((string) $c['KohaFundit'])) : '' ?></small>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Biseda e hapur, pamja e administratorit ose gjendja bosh -->
    <div class="col-lg-8 col-xl-9">
        <?php if ($partner): ?>
            <div class="hf-card overflow-hidden">
                <div class="d-flex align-items-center gap-3 p-3 border-bottom">
                    <?= avatar($partner['Emri'] . ' ' . $partner['Mbiemri'], $partner['Avatari'] ?? null) ?>
                    <div>
                        <strong class="text-navy d-block"><?= e($partner['Emri'] . ' ' . $partner['Mbiemri']) ?></strong>
                        <small class="text-secondary"><?= e(roleLabel((string) $partner['Roli'])) ?> · <?= e(t('Bisedë e drejtpërdrejtë')) ?></small>
                    </div>
                </div>
                <div class="p-3">
                    <div id="chatBox" class="hf-bubble-wrap" data-with="<?= $with ?>" data-me="<?= $me ?>" data-last="<?= $lastId ?>" aria-live="polite">
                        <?php if ($thread === []): ?>
                            <p class="text-center text-secondary small my-auto" data-chat-empty><?= e(t('Nuk ka mesazhe ende. Shkruani mesazhin e parë.')) ?></p>
                        <?php endif; ?>
                        <?php foreach ($thread as $m): $mine = (int) $m['ID_Derguesi'] === $me; ?>
                            <div class="hf-bubble <?= $mine ? 'mine' : 'theirs' ?>">
                                <p><?= e((string) $m['Permbajtja']) ?></p>
                                <small><?= e(formatDate((string) $m['KrijuarMe'], true)) ?><?= $mine ? ($m['Lexuar'] ? ' · ✓✓' : ' · ✓') : '' ?></small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <form id="chatForm" class="d-flex gap-2 mt-3" method="post" action="<?= e(url('mesazhet.php')) ?>">
                        <?= Security::csrfField() ?>
                        <input type="hidden" name="action" value="send">
                        <input type="hidden" name="to" value="<?= $with ?>">
                        <textarea id="chatInput" class="form-control" name="message" rows="1" maxlength="2000" placeholder="<?= e(t('Shkruani mesazhin… (Enter për dërgim)')) ?>" required></textarea>
                        <button class="btn btn-hf-primary px-4" type="submit" aria-label="<?= e(t('Dërgo')) ?>"><i class="bi bi-send"></i></button>
                    </form>
                    <div class="small text-secondary mt-2"><i class="bi bi-arrow-repeat"></i> <?= e(t('Mesazhet përditësohen automatikisht çdo 4 sekonda.')) ?></div>
                </div>
            </div>
        <?php elseif ($role === Auth::ROLE_ADMIN): ?>
            <div class="hf-card overflow-hidden">
                <div class="p-3 border-bottom"><h3 class="h5 mb-0"><?= e(t('Të gjitha mesazhet e platformës')) ?></h3><small class="text-secondary"><?= e(t('Pamje vetëm për lexim (monitorim)')) ?></small></div>
                <div class="hf-table-wrap">
                    <table class="table hf-table align-middle mb-0">
                        <thead><tr><th><?= e(t('Nga')) ?></th><th><?= e(t('Për')) ?></th><th><?= e(t('Mesazhi')) ?></th><th><?= e(t('Koha')) ?></th><th><?= e(t('Statusi')) ?></th></tr></thead>
                        <tbody>
                        <?php foreach ($allMessages as $m): ?>
                            <tr>
                                <td><?= e($m['Derguesi']) ?></td>
                                <td><?= e($m['Marresi']) ?></td>
                                <td class="text-truncate" style="max-width:320px"><?= e((string) $m['Permbajtja']) ?></td>
                                <td class="text-nowrap small"><?= e(formatDate((string) $m['KrijuarMe'], true)) ?></td>
                                <td><?= $m['Lexuar'] ? '<span class="hf-badge hf-badge-done">' . e(t('Lexuar')) . '</span>' : '<span class="hf-badge hf-badge-pending">' . e(t('Pa lexuar')) . '</span>' ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if ($allMessages === []): ?><tr><td colspan="5" class="text-center text-secondary py-4"><?= e(t('Nuk ka mesazhe ende.')) ?></td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php else: ?>
            <?= emptyState('bi-chat-dots', 'Zgjidhni një bisedë', 'Klikoni një kontakt nga lista ose zgjidhni një përdorues më sipër për të filluar bisedën.', $role === Auth::ROLE_CLIENT ? 'kerko.php' : null, $role === Auth::ROLE_CLIENT ? 'Gjej mjeshtër' : null) ?>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php include ROOT_PATH . '/includes/footer.php';
