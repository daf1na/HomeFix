<?php
declare(strict_types=1);

/**
 * HOMEFIX - API (AJAX): kërkimi i mjeshtrave. Kthen JSON me HTML-në e rezultateve.
 * GET /api/kerko.php?kategoria=2&qyteti=Prishtinë&page=1 ...
 */
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

try {
    // Butoni "Pastro" fshin preferencat e ruajtura
    if (!empty($_GET['clear'])) {
        Security::clearPreferences();
    }
    $filters = searchFiltersFromRequest();
    // Përndryshe filtrat kryesorë ruhen në cookie-n e enkriptuar hf_pref (vetëm me pëlqim)
    if (empty($_GET['clear']) && ($filters['qyteti'] !== '' || $filters['renditja'] !== '' || $filters['kategoria'] > 0)) {
        $slug = '';
        if ($filters['kategoria'] > 0) {
            foreach (Craftsmen::categories() as $cat) {
                if ((int) $cat['ID_Kategoria'] === (int) $filters['kategoria']) {
                    $slug = (string) $cat['Slug'];
                    break;
                }
            }
        }
        Security::savePreferences(['kategoria' => $slug, 'qyteti' => $filters['qyteti'], 'renditja' => $filters['renditja']]);
    }
    // Rezultatet dhe HTML-ja e gatshme për #results
    $result = Craftsmen::search($filters, (int) $filters['page']);
    $favIds = Auth::can('favorite.manage') ? Social::favoriteIds((int) Auth::id()) : [];
    $query = array_filter($filters, static fn($k): bool => $k !== 'page', ARRAY_FILTER_USE_KEY);

    echo json_encode([
        'ok'    => true,
        'total' => (int) $result['total'],
        'pages' => (int) $result['pages'],
        'html'  => searchResultsHtml($result, $query, $favIds, Auth::role()),
    ], JSON_UNESCAPED_UNICODE);
} catch (AppException $e) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => td($e->getMessage())], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    Logger::error('Kërkimi AJAX dështoi', ['gabimi' => $e->getMessage()]);
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => t('Kërkimi nuk u krye. Provoni përsëri.')], JSON_UNESCAPED_UNICODE);
}
