<?php
declare(strict_types=1);

/**
 * HOMEFIX - API (AJAX) e njoftimeve.
 *  GET  ?action=list   → 10 njoftimet e fundit + numri i palexuarve
 *  GET  ?action=count  → vetëm numri i palexuarve
 *  POST action=mark_one, id=ID → shënon një njoftim si të lexuar
 *  POST action=mark_all → shënon të gjitha si të lexuara
 */
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => t('Ju lutemi kyçuni.')], JSON_UNESCAPED_UNICODE);
    exit;
}

$me = (int) Auth::id();
$action = (string) ($_REQUEST['action'] ?? 'list');

try {
    if ($action === 'count') {
        echo json_encode(['ok' => true, 'unread' => Social::unreadNotifications($me)]);
        exit;
    }
    if ($action === 'mark_one' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        $nid = (int) ($_POST['id'] ?? 0);
        if ($nid > 0) {
            Social::markNotificationsRead($me, $nid);
        }
        echo json_encode(['ok' => true, 'unread' => Social::unreadNotifications($me)], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($action === 'mark_all' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        Social::markNotificationsRead($me);
        echo json_encode(['ok' => true, 'unread' => 0, 'message' => t('Njoftimet u shënuan si të lexuara.')], JSON_UNESCAPED_UNICODE);
        exit;
    }
    // list (veprimi i parazgjedhur)
    $items = array_map(static function (array $n): array {
        $n['Koha'] = timeAgo((string) $n['KrijuarMe']);
        // Njoftimet ruhen në shqip në DB; përkthehen sipas gjuhës së përdoruesit
        $n['Titulli'] = td((string) $n['Titulli']);
        $n['Permbajtja'] = td((string) $n['Permbajtja']);
        return $n;
    }, Social::notifications($me, 10));
    echo json_encode([
        'ok' => true,
        'items' => $items,
        'unread' => Social::unreadNotifications($me),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    Logger::error('API njoftimesh dështoi', ['gabimi' => $e->getMessage()]);
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => t('Njoftimet nuk u ngarkuan.')], JSON_UNESCAPED_UNICODE);
}
