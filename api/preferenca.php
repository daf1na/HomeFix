<?php
declare(strict_types=1);

/**
 * API (AJAX) – të preferuarit (zemra) për klientët.
 * POST action=favorite, mjeshtri_id=ID → shton/heq dhe kthen gjendjen e re.
 */
require_once __DIR__ . '/../config/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

try {
    if (!Auth::check()) {
        echo json_encode(['ok' => false, 'redirect' => 'kycu.php', 'message' => 'Kyçuni për të ruajtur mjeshtrat e preferuar.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if (!Auth::can('favorite.manage')) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'message' => 'Vetëm klientët mund të ruajnë të preferuarit.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $action = (string) ($_POST['action'] ?? '');
    $mjeshtriId = filter_input(INPUT_POST, 'mjeshtri_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($action !== 'favorite' || !$mjeshtriId) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Kërkesë e pavlefshme.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if (Craftsmen::profile((int) $mjeshtriId, true) === null) {
        throw new AppException('Mjeshtri nuk u gjet.');
    }
    $active = Social::toggleFavorite((int) Auth::id(), (int) $mjeshtriId);
    echo json_encode([
        'ok' => true,
        'active' => $active,
        'message' => $active ? 'Mjeshtri u shtua te të preferuarit.' : 'Mjeshtri u hoq nga të preferuarit.',
    ], JSON_UNESCAPED_UNICODE);
} catch (AppException $e) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    Logger::error('API e të preferuarve dështoi', ['gabimi' => $e->getMessage()]);
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Ndodhi një gabim. Provoni përsëri.'], JSON_UNESCAPED_UNICODE);
}
