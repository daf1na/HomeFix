<?php
declare(strict_types=1);

/**
 * HOMEFIX - Mjeshtrat e preferuar të klientit.
 */
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

Auth::requireRole(Auth::ROLE_CLIENT);
$me = (int) Auth::id();
$pageTitle = t('Të preferuarit');
$layout = 'panel';

// Heqja nga të preferuarit (POST, me CSRF)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'hiq') {
    $mId = (int) ($_POST['mjeshtri'] ?? 0);
    if ($mId > 0 && in_array($mId, Social::favoriteIds($me), true)) {
        Social::toggleFavorite($me, $mId);
        flash('success', 'Mjeshtri u hoq nga të preferuarit.');
    }
    redirect('klient/te-preferuarit.php');
}

// Kartelat dhe zemrat e shënuara
$favorites = Social::favorites($me);
$favIds = Social::favoriteIds($me);

include ROOT_PATH . '/includes/header.php';
?>

<div class="hf-page-head">
    <div>
        <h2><?= e(t('Mjeshtrat e preferuar')) ?></h2>
        <p><?= e(t('Mjeshtrat që keni ruajtur për t\'i rirezervuar shpejt.')) ?></p>
    </div>
    <a class="btn btn-hf-outline" href="<?= e(url('kerko.php')) ?>"><i class="bi bi-search"></i> <?= e(t('Gjej të tjerë')) ?></a>
</div>

<?php if ($favorites === []): ?>
    <?= emptyState('bi-heart', 'Nuk keni mjeshtra të preferuar', 'Klikoni ikonën e zemrës te një kartë mjeshtri për ta ruajtur këtu.', 'kerko.php', 'Shiko mjeshtrat') ?>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($favorites as $f): ?>
            <div class="col-md-6 col-xl-4 d-flex flex-column">
                <?= craftsmanCard($f, $favIds, Auth::ROLE_CLIENT) ?>
                <form method="post" class="mt-2 text-end" action="<?= e(url('klient/te-preferuarit.php')) ?>">
                    <?= Security::csrfField() ?>
                    <input type="hidden" name="action" value="hiq">
                    <input type="hidden" name="mjeshtri" value="<?= (int) $f['ID_Mjeshtri'] ?>">
                    <button class="btn btn-sm btn-hf-ghost text-danger" data-confirm="<?= e(t('Hiqet nga të preferuarit?')) ?>"><i class="bi bi-trash"></i> <?= e(t('Hiqe')) ?></button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include ROOT_PATH . '/includes/footer.php';
