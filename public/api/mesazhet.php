<?php
declare(strict_types=1);

/**
 * HOMEFIX - API (AJAX) e mesazheve.
 *  GET  ?action=poll&with=ID&after=ID  → mesazhet e reja
 *  POST action=send, to=ID, message=...  → dërgon dhe kthen mesazhin e ri
 */
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => t('Ju lutemi kyçuni.')], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $me = (int) Auth::id();
    $action = (string) ($_REQUEST['action'] ?? '');

    // poll: mesazhet më të reja se "after" në bisedën me "with"
    if ($action === 'poll') {
        $with = (int) ($_GET['with'] ?? 0);
        $after = (int) ($_GET['after'] ?? 0);
        $partner = Social::user($with);
        if (!$partner || !Social::canMessage((string) Auth::role(), (string) $partner['Roli'])) {
            throw new AppException(t('Biseda nuk është e disponueshme.'));
        }
        $items = array_map(static function (array $m): array {
            $m['KohaFormatuar'] = formatDate((string) $m['KrijuarMe'], true);
            return $m;
        }, Social::conversation($me, $with, $after));
        echo json_encode(['ok' => true, 'items' => $items], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // send: ruan mesazhin dhe e kthen të formatuar për shfaqje
    if ($action === 'send' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        $to = (int) ($_POST['to'] ?? 0);
        $partner = Social::user($to);
        if (!$partner || !Social::canMessage((string) Auth::role(), (string) $partner['Roli'])) {
            throw new AppException(t('Nuk keni leje t\'i dërgoni mesazh këtij përdoruesi.'));
        }
        $newId = Social::sendMessage($me, $to, (string) ($_POST['message'] ?? ''));
        $items = array_map(static function (array $m): array {
            $m['KohaFormatuar'] = formatDate((string) $m['KrijuarMe'], true);
            return $m;
        }, Social::conversation($me, $to, $newId - 1));
        echo json_encode(['ok' => true, 'items' => $items], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => t('Veprim i panjohur.')], JSON_UNESCAPED_UNICODE);
} catch (AppException $e) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => td($e->getMessage())], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    Logger::error('API mesazhe dështoi', ['gabimi' => $e->getMessage()]);
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => t('Ndodhi një gabim. Provoni përsëri.')], JSON_UNESCAPED_UNICODE);
}
