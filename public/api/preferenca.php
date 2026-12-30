<?php
declare(strict_types=1);

/**
 * HOMEFIX - API (AJAX): të preferuarit (zemra) për klientët.
 * POST action=favorite, mjeshtri_id=ID → shton/heq dhe kthen gjendjen e re.
 */
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

try {
    // Vizitori dërgohet te kyçja; vetëm klientët kanë të preferuar
    if (!Auth::check()) {
        echo json_encode(['ok' => false, 'redirect' => 'kycu.php', 'message' => t('Kyçuni për të ruajtur mjeshtrat e preferuar.')], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if (!Auth::can('favorite.manage')) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'message' => t('Vetëm klientët mund të ruajnë të preferuarit.')], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $action = (string) ($_POST['action'] ?? '');
    $mjeshtriId = filter_input(INPUT_POST, 'mjeshtri_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($action !== 'favorite' || !$mjeshtriId) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => t('Kërkesë e pavlefshme.')], JSON_UNESCAPED_UNICODE);
        exit;
    }
    // Mjeshtri duhet të ekzistojë dhe të jetë i aprovuar
    if (Craftsmen::profile((int) $mjeshtriId, true) === null) {
        throw new AppException(t('Mjeshtri nuk u gjet.'));
    }
    $active = Social::toggleFavorite((int) Auth::id(), (int) $mjeshtriId);
    echo json_encode([
        'ok' => true,
        'active' => $active,
        'message' => $active ? t('Mjeshtri u shtua te të preferuarit.') : t('Mjeshtri u hoq nga të preferuarit.'),
    ], JSON_UNESCAPED_UNICODE);
} catch (AppException $e) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => td($e->getMessage())], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    Logger::error('API e të preferuarve dështoi', ['gabimi' => $e->getMessage()]);
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => t('Ndodhi një gabim. Provoni përsëri.')], JSON_UNESCAPED_UNICODE);
}
