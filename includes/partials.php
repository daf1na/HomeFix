<?php
declare(strict_types=1);

/**
 * HOMEFIX - Komponentët e ripërdorshëm të UI-së (kartat, paginimi, badge-et, avatari).
 * Të gjitha përdoren nga faqet publike, paneli dhe API-ja (pa përsëritur kodin).
 */

// Imazhet që shfaqen kur fotoja mungon
const HF_FALLBACK_CRAFTSMAN = 'assets/images/fallback-craftsman.svg';
const HF_FALLBACK_SERVICE = 'assets/images/fallback-service.svg';

/* ---------------- Imazhet dhe avatari ---------------- */

/** Imazh lokal me fallback nëse skedari mungon. */
function imageSrc(?string $path, string $fallback = HF_FALLBACK_SERVICE): string
{
    if ($path && is_file(PUBLIC_PATH . '/' . $path)) {
        return url($path);
    }
    if ($path) {
        $rootImage = 'assets/images/' . basename(str_replace('\\', '/', $path));
        if (is_file(PUBLIC_PATH . '/' . $rootImage)) {
            return url($rootImage);
        }
    }
    return url($fallback);
}

/** Fotoja e portofolit; nëse skedari mungon, përdoret një foto e zanatit sipas kategorisë. */
function portfolioImageSrc(?string $path, array $craftsman): string
{
    if ($path !== null && $path !== '' && is_file(PUBLIC_PATH . '/' . $path)) {
        return url($path);
    }
    if ($path !== null && $path !== '') {
        $rootImage = 'assets/images/' . basename(str_replace('\\', '/', $path));
        if (is_file(PUBLIC_PATH . '/' . $rootImage)) {
            return url($rootImage);
        }
    }

    $fallbacks = [
        'Elektricist' => 'assets/images/elektricist.webp',
        'Hidraulik' => 'assets/images/hidraulik.webp',
        'Piktor' => 'assets/images/piktor.webp',
        'Murator' => 'assets/images/murator.webp',
        'Montues mobiliesh' => 'assets/images/montuesmobilesh.webp',
        'Teknik klimatizimi' => 'assets/images/teknikklimatizimi.webp',
        'Renovime' => 'assets/images/renovime.jpg',
        'Pastrim' => 'assets/images/pastrues.webp',
        'Marangoz' => 'assets/images/marangoz.webp',
    ];
    $fallback = $fallbacks[(string) ($craftsman['Kategoria'] ?? '')] ?? 'assets/images/hero-team.jpg';
    return is_file(PUBLIC_PATH . '/' . $fallback) ? url($fallback) : url(HF_FALLBACK_SERVICE);
}

/** Foto demonstrative e mjeshtrit sipas emrit, kur fotoja e DB-së mungon. */
function craftsmanImageSrc(array $craftsman): string
{
    $photo = (string) ($craftsman['Foto'] ?? '');
    if ($photo !== '' && is_file(PUBLIC_PATH . '/' . $photo)) {
        return url($photo);
    }

    $name = mb_strtolower(trim((string) ($craftsman['EmriPlote'] ?? (($craftsman['Emri'] ?? '') . ' ' . ($craftsman['Mbiemri'] ?? '')))));
    $photosByName = [
        'besnik berisha' => 'besnikberisha.jpg',
        'lirim gashi' => 'lirimgashi.jpg',
        'agim morina' => 'agimmorina.jpg',
        'driton krasniqi' => 'dritonkrasniqi.jpg',
        'erald hoti' => 'eraldhoti.jpg',
        'kujtim rexhepi' => 'kujtimrexhepi.jpg',
        'faton shala' => 'fatonshala.jpg',
        'ilir dervishi' => 'hero-craftsman.jpg',
        'gentian hoxha' => 'gentianhoxha.jpg',
        'blerta bytyqi' => 'blertabytyqi.jpg',
    ];
    $filename = $photosByName[$name] ?? '';
    $candidate = 'assets/images/' . $filename;
    if ($filename !== '' && is_file(PUBLIC_PATH . '/' . $candidate)) {
        return url($candidate);
    }

    return url(HF_FALLBACK_CRAFTSMAN);
}

/** Inicialet e emrit për avatarin. */
function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $letters = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        $letters .= mb_strtoupper(mb_substr($part, 0, 1));
    }
    return $letters !== '' ? $letters : 'H';
}

/** Avatari i përdoruesit (foto ose inicialet). */
function avatar(string $name, ?string $photo = null, string $size = ''): string
{
    if ($photo && is_file(PUBLIC_PATH . '/' . $photo)) {
        return '<img class="hf-avatar ' . e($size) . '" src="' . e(url($photo)) . '" alt="' . e(t('Foto e {name}', ['name' => $name])) . '">';
    }
    return '<span class="hf-avatar ' . e($size) . '" aria-label="' . e($name) . '">' . e(initials($name)) . '</span>';
}

/* ---------------- Kartat ---------------- */

/** Karta e mjeshtrit (përdoret në ballinë, kërkim, SmartMatch dhe të preferuarit). */
function craftsmanCard(array $m, array $favoriteIds = [], ?string $userRole = null, ?string $reason = null): string
{
    $id = (int) $m['ID_Mjeshtri'];
    $name = (string) ($m['EmriPlote'] ?? trim(($m['Emri'] ?? '') . ' ' . ($m['Mbiemri'] ?? '')));
    $rating = (float) ($m['VleresimiMesatar'] ?? 0);
    $verified = !empty($m['Verifikuar']);
    $isFav = in_array($id, $favoriteIds, true);
    $isClient = $userRole === Auth::ROLE_CLIENT;
    $profession = td((string) $m['Profesioni']);

    $html = '<article class="hf-craft-card reveal h-100 w-100">';
    $html .= '<div class="hf-craft-photo"><img loading="lazy" src="' . e(craftsmanImageSrc($m))
        . '" alt="' . e(t('Portreti i {name}, {profession}', ['name' => $name, 'profession' => $profession])) . '" onerror="this.onerror=null;this.src=\'' . e(url(HF_FALLBACK_CRAFTSMAN)) . '\'">';
    $html .= $verified
        ? '<span class="hf-verified"><i class="bi bi-patch-check-fill"></i> ' . e(t('I verifikuar')) . '</span>'
        : '<span class="hf-unverified"><i class="bi bi-hourglass-split"></i> ' . e(t('Në verifikim')) . '</span>';
    if ($isClient) {
        $html .= '<button type="button" class="hf-fav' . ($isFav ? ' is-active' : '') . '" data-fav-id="' . $id . '" aria-pressed="' . ($isFav ? 'true' : 'false') . '" title="' . e($isFav ? t('Hiqe nga të preferuarit') : t('Shto te të preferuarit')) . '" aria-label="' . e(t('Të preferuarit')) . '">'
            . '<i class="bi ' . ($isFav ? 'bi-heart-fill' : 'bi-heart') . '"></i></button>';
    }
    $html .= '</div>';

    $html .= '<div class="hf-craft-body">';
    $html .= '<div class="d-flex justify-content-between align-items-start gap-2"><h3 class="hf-craft-name">' . e($name) . '</h3>';
    $html .= '<span class="hf-price text-nowrap">' . (!empty($m['CmimiNisjes']) ? '<small>' . e(t('nga')) . '</small> ' . e(money($m['CmimiNisjes'])) : '<small>' . e(t('Çmim me kërkesë')) . '</small>') . '</span></div>';
    $html .= '<p class="hf-profession">' . e($profession) . '</p>';
    $html .= '<ul class="hf-meta">'
        . '<li><i class="bi bi-geo-alt-fill"></i>' . e((string) ($m['Qyteti'] ?? '')) . '</li>'
        . '<li><i class="bi bi-award-fill"></i>' . e(tn((int) $m['PervojaVite'], '{n} vit përvojë', '{n} vite përvojë')) . '</li></ul>';
    $html .= '<div class="hf-rating-row">' . renderStars($rating)
        . '<span><span class="hf-rating-num">' . e(decimal($rating)) . '</span> <span class="hf-rating-count">(' . e(tn((int) ($m['NumriVleresimeve'] ?? 0), '{n} vlerësim', '{n} vlerësime')) . ')</span></span></div>';
    if ($reason) {
        $html .= '<p class="small text-secondary mb-0"><i class="bi bi-lightbulb text-warning"></i> ' . e($reason) . '</p>';
    }
    $html .= '<div class="hf-craft-footer"><a class="btn btn-hf-outline btn-sm w-100" href="' . e(url('mjeshtri.php?id=' . $id)) . '">' . e(t('Shiko profilin')) . '</a></div>';
    $html .= '</div></article>';
    return $html;
}

/** Karta e kategorisë me foto dhe fallback lokal. */
function categoryCard(array $cat): string
{
    return '<a class="hf-cat-card reveal" href="' . e(url('kerko.php?kategoria=' . rawurlencode((string) $cat['Slug']))) . '">'
        . '<img loading="lazy" src="' . e(imageSrc($cat['Imazhi'] ?? null)) . '" alt="' . e(t('Shërbimi: {name}', ['name' => td((string) $cat['Emri'])])) . '" onerror="this.onerror=null;this.src=\'' . e(url(HF_FALLBACK_SERVICE)) . '\'">'
        . '<div class="hf-cat-body"><span class="hf-cat-icon"><i class="bi ' . e((string) $cat['Ikona']) . '"></i></span>'
        . '<h3>' . e(td((string) $cat['Emri'])) . '</h3><p>' . e(td((string) ($cat['Pershkrimi'] ?? ''))) . '</p></div></a>';
}

/* ---------------- Etiketat ---------------- */

/** Badge për statusin e rezervimit (vlera ruhet në shqip në DB, shfaqet e përkthyer). */
function statusBadge(string $status): string
{
    return '<span class="' . e(statusClass($status)) . '">' . e(td($status)) . '</span>';
}

/** Etiketa e statusit të aprovimit të mjeshtrit (pritje / aprovuar / refuzuar). */
function approvalLabel(string $status): string
{
    return match ($status) {
        'aprovuar' => t('Aprovuar'),
        'refuzuar' => t('Refuzuar'),
        default    => t('Në pritje'),
    };
}

/** Emri i rolit sipas kodit (klient / mjeshter / admin). */
function roleLabel(string $role): string
{
    return match ($role) {
        'mjeshter' => t('Mjeshtër'),
        'admin'    => t('Administrator'),
        default    => t('Klient'),
    };
}

/* ---------------- Kërkimi dhe paginimi ---------------- */

/** Paginimi me të njëjtat filtra (query string). */
function pagination(int $page, int $pages, array $query = []): string
{
    if ($pages <= 1) {
        return '';
    }
    $html = '<nav aria-label="' . e(t('Faqet e rezultateve')) . '"><ul class="pagination hf-pagination justify-content-center flex-wrap mt-4">';
    $link = static function (int $p) use ($query): string {
        return '?' . http_build_query(array_merge($query, ['page' => $p]));
    };
    $html .= '<li class="page-item' . ($page <= 1 ? ' disabled' : '') . '"><a class="page-link" data-page="' . max(1, $page - 1) . '" href="' . e($link(max(1, $page - 1))) . '">‹ ' . e(t('Para')) . '</a></li>';
    for ($p = 1; $p <= $pages; $p++) {
        $html .= '<li class="page-item' . ($p === $page ? ' active' : '') . '"><a class="page-link" data-page="' . $p . '" href="' . e($link($p)) . '">' . $p . '</a></li>';
    }
    $html .= '<li class="page-item' . ($page >= $pages ? ' disabled' : '') . '"><a class="page-link" data-page="' . min($pages, $page + 1) . '" href="' . e($link(min($pages, $page + 1))) . '">' . e(t('Pas')) . ' ›</a></li>';
    return $html . '</ul></nav>';
}

/**
 * Filtrat e kërkimit nga query string: filter_input_array + whitelist (siguri dhe validim).
 */
function searchFiltersFromRequest(): array
{
    $raw = filter_input_array(INPUT_GET, [
        'q'            => ['filter' => FILTER_DEFAULT],
        'kategoria'    => ['filter' => FILTER_VALIDATE_INT, 'options' => ['min_range' => 0]],
        'qyteti'       => ['filter' => FILTER_DEFAULT],
        'cmim_min'     => ['filter' => FILTER_VALIDATE_FLOAT, 'options' => ['min_range' => 0]],
        'cmim_max'     => ['filter' => FILTER_VALIDATE_FLOAT, 'options' => ['min_range' => 0]],
        'vleresim_min' => ['filter' => FILTER_VALIDATE_FLOAT, 'options' => ['min_range' => 0, 'max_range' => 5]],
        'pervoja_min'  => ['filter' => FILTER_VALIDATE_INT, 'options' => ['min_range' => 0, 'max_range' => 60]],
        'disponueshem' => ['filter' => FILTER_VALIDATE_BOOLEAN],
        'verifikuar'   => ['filter' => FILTER_VALIDATE_BOOLEAN],
        'renditja'     => ['filter' => FILTER_DEFAULT],
        'page'         => ['filter' => FILTER_VALIDATE_INT, 'options' => ['min_range' => 1]],
    ]) ?: [];

    $clean = [];
    $clean['q'] = isset($raw['q']) && is_string($raw['q']) ? mb_substr(trim(strip_tags($raw['q'])), 0, 100) : '';
    $catId = (int) ($raw['kategoria'] ?? 0);
    if ($catId === 0) {
        $rawCat = filter_input(INPUT_GET, 'kategoria', FILTER_UNSAFE_RAW);
        if (is_string($rawCat) && $rawCat !== '' && !ctype_digit($rawCat)) {
            $found = Craftsmen::categoryBySlug(trim($rawCat));
            $catId = $found ? (int) $found['ID_Kategoria'] : 0;
        }
    }
    // Kërkimi nga ballina dërgon emrin e kategorisë si tekst (në shqip ose anglisht): ktheje në filtër kategorie
    if ($catId === 0 && $clean['q'] !== '') {
        foreach (Craftsmen::categories() as $cat) {
            $names = [mb_strtolower((string) $cat['Emri']), mb_strtolower(td((string) $cat['Emri']))];
            if (in_array(mb_strtolower($clean['q']), $names, true)) {
                $catId = (int) $cat['ID_Kategoria'];
                $clean['q'] = '';
                break;
            }
        }
    }
    $clean['kategoria'] = $catId;
    $qyteti = isset($raw['qyteti']) && is_string($raw['qyteti']) ? trim($raw['qyteti']) : '';
    $allowedCities = array_unique(array_merge(allCities(), Craftsmen::cities()));
    $clean['qyteti'] = in_array($qyteti, $allowedCities, true) ? $qyteti : '';
    $clean['cmim_min'] = is_float($raw['cmim_min'] ?? null) ? $raw['cmim_min'] : '';
    $clean['cmim_max'] = is_float($raw['cmim_max'] ?? null) ? $raw['cmim_max'] : '';
    $clean['vleresim_min'] = is_float($raw['vleresim_min'] ?? null) ? $raw['vleresim_min'] : '';
    $clean['pervoja_min'] = (int) ($raw['pervoja_min'] ?? 0);
    $clean['disponueshem'] = !empty($raw['disponueshem']);
    $clean['verifikuar'] = !empty($raw['verifikuar']);
    $sort = (string) ($raw['renditja'] ?? '');
    $clean['renditja'] = in_array($sort, ['', 'vleresim', 'cmim_asc', 'cmim_desc', 'pervoja'], true) ? $sort : '';
    $clean['page'] = max(1, (int) ($raw['page'] ?? 1));
    return $clean;
}

/** HTML i rezultateve të kërkimit (përdoret nga kerko.php dhe API-ja AJAX). */
function searchResultsHtml(array $result, array $query, array $favIds, ?string $role): string
{
    if ($result['rows'] === []) {
        return emptyState('bi-search', t('Asnjë mjeshtër nuk u gjet'), t('Provoni të ndryshoni filtrat ose kërkoni në një qytet tjetër.'), 'kerko.php', t('Pastro filtrat'));
    }
    $html = '<div class="row g-4">';
    foreach ($result['rows'] as $row) {
        $html .= '<div class="col-md-6 col-xl-4 d-flex">' . craftsmanCard($row, $favIds, $role) . '</div>';
    }
    $html .= '</div>';
    $clean = [];
    foreach ($query as $k => $v) {
        if ($k === 'page' || $v === '' || $v === null || $v === false || $v === 0) {
            continue;
        }
        $clean[$k] = $v === true ? 1 : $v;
    }
    return $html . pagination((int) $result['page'], (int) $result['pages'], $clean);
}

/* ---------------- Elementet e panelit ---------------- */

/** Gjendje bosh (empty state) me ikonë. Tekstet jepen në shqip dhe përkthehen këtu. */
function emptyState(string $icon, string $title, string $text = '', ?string $ctaHref = null, ?string $ctaLabel = null): string
{
    $html = '<div class="hf-empty"><i class="bi ' . e($icon) . '"></i><h3 class="mt-3 mb-1">' . e(t($title)) . '</h3>';
    if ($text !== '') {
        $html .= '<p class="text-secondary mb-3">' . e(t($text)) . '</p>';
    }
    if ($ctaHref && $ctaLabel) {
        $html .= '<a class="btn btn-hf-primary" href="' . e(url($ctaHref)) . '">' . e(t($ctaLabel)) . '</a>';
    }
    return $html . '</div>';
}

/** Kartë statistike për dashboard-et (etiketa jepet në shqip dhe përkthehet këtu). */
function statCard(string $icon, string $value, string $label, string $tone = ''): string
{
    return '<div class="hf-stat"><div class="hf-stat-icon ' . e($tone) . '"><i class="bi ' . e($icon) . '"></i></div>'
        . '<div><div class="hf-stat-value">' . e($value) . '</div><div class="hf-stat-label">' . e(t($label)) . '</div></div></div>';
}

/** Dropdown i njoftimeve (zilja) – përmbajtja ngarkohet me AJAX. */
function notificationBell(int $userId): string
{
    $unread = Social::unreadNotifications($userId);
    return '<div class="dropdown">'
        . '<button class="hf-icon-btn" id="hfBell" data-bs-toggle="dropdown" aria-expanded="false" aria-label="' . e(t('Njoftimet')) . '">'
        . '<i class="bi bi-bell"></i><span class="hf-dot' . ($unread === 0 ? ' d-none' : '') . '" id="hfBellDot">' . $unread . '</span></button>'
        . '<div class="dropdown-menu dropdown-menu-end hf-notif-menu p-0">'
        . '<div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">'
        . '<strong class="text-navy">' . e(t('Njoftimet')) . '</strong><a href="#" id="hfMarkRead" class="small fw-bold">' . e(t('Shëno të lexuara')) . '</a></div>'
        . '<div id="hfBellList" style="max-height:340px;overflow:auto"><div class="p-4 text-center text-secondary small">' . e(t('Duke ngarkuar…')) . '</div></div>'
        . '</div></div>';
}
