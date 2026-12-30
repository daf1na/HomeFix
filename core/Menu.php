<?php
declare(strict_types=1);

/**
 * HOMEFIX - Menutë dinamike: struktura me array shumëdimensionale,
 * navigimi sipas rolit, gjendja aktive dhe menutë me dropdown.
 */
final class Menu
{
    /* ---------------- Struktura e menuve ---------------- */

    /** Menuja publike (dropdown "Shërbimet" lexon kategoritë nga DB). */
    public static function publicItems(): array
    {
        $categoryChildren = [];
        try {
            foreach (Craftsmen::categories() as $cat) {
                $categoryChildren[] = [
                    'label' => td($cat['Emri']),
                    'href'  => 'kerko.php?kategoria=' . rawurlencode((string) $cat['Slug']),
                    'icon'  => $cat['Ikona'],
                ];
            }
        } catch (Throwable) {
            $categoryChildren = []; // Menuja nuk duhet ta bllokojë faqen
        }

        $items = [
            ['label' => t('Ballina'), 'href' => 'index.php', 'icon' => 'bi-house'],
            ['label' => t('Rreth nesh'), 'href' => 'rreth-nesh.php', 'icon' => 'bi-info-circle'],
            [
                'label'    => t('Shërbimet'),
                'href'     => 'sherbimet.php',
                'icon'     => 'bi-grid',
                'children' => $categoryChildren,
            ],
            ['label' => t('Gjej mjeshtër'), 'href' => 'kerko.php', 'icon' => 'bi-search'],
            ['label' => t('SmartMatch'), 'href' => 'smartmatch.php', 'icon' => 'bi-stars'],
            ['label' => t('Kontakti'), 'href' => 'kontakti.php', 'icon' => 'bi-envelope'],
        ];

        // Pas kyçjes, administratori e sheh lidhjen “Paneli” në menunë kryesore (desktop dhe mobile)
        if (Auth::isRole(Auth::ROLE_ADMIN)) {
            $items[] = ['label' => t('Paneli'), 'href' => 'admin/index.php', 'icon' => 'bi-speedometer2', 'highlight' => true];
        }

        return $items;
    }

    /** Menuja e panelit sipas rolit (multidimensionale: roli => lista e linkeve). */
    public static function panelItems(string $role): array
    {
        $all = [
            Auth::ROLE_CLIENT => [
                ['label' => t('Përmbledhja'), 'href' => 'klient/index.php', 'icon' => 'bi-grid-1x2'],
                ['label' => t('Kërko mjeshtër'), 'href' => 'kerko.php', 'icon' => 'bi-search'],
                ['label' => t('Rezervimet e mia'), 'href' => 'klient/rezervimet.php', 'icon' => 'bi-calendar-check'],
                ['label' => t('Mesazhet'), 'href' => 'mesazhet.php', 'icon' => 'bi-chat-dots', 'badge' => 'mesazhe'],
                ['label' => t('Të preferuarit'), 'href' => 'klient/te-preferuarit.php', 'icon' => 'bi-heart'],
                ['label' => t('Vlerësimet'), 'href' => 'klient/rezervimet.php?tab=vleresimet', 'icon' => 'bi-star'],
                ['label' => t('Profili im'), 'href' => 'cilesimet.php', 'icon' => 'bi-person-circle'],
                ['label' => t('Cilësimet'), 'href' => 'cilesimet.php#cilesimet', 'icon' => 'bi-gear'],
            ],
            Auth::ROLE_CRAFTSMAN => [
                ['label' => t('Përmbledhja'), 'href' => 'mjeshter/index.php', 'icon' => 'bi-grid-1x2'],
                ['label' => t('Profili profesional'), 'href' => 'mjeshter/profili.php', 'icon' => 'bi-person-badge'],
                ['label' => t('Shërbimet e mia'), 'href' => 'mjeshter/sherbimet.php', 'icon' => 'bi-tools'],
                ['label' => t('Rezervimet'), 'href' => 'mjeshter/rezervimet.php', 'icon' => 'bi-calendar-check', 'badge' => 'rezervime'],
                ['label' => t('Kalendari'), 'href' => 'mjeshter/kalendari.php', 'icon' => 'bi-calendar3'],
                ['label' => t('Galeria'), 'href' => 'mjeshter/profili.php#galeria', 'icon' => 'bi-images'],
                ['label' => t('Mesazhet'), 'href' => 'mesazhet.php', 'icon' => 'bi-chat-dots', 'badge' => 'mesazhe'],
                ['label' => t('Vlerësimet'), 'href' => 'mjeshter/statistikat.php#vleresimet', 'icon' => 'bi-star'],
                ['label' => t('Statistikat'), 'href' => 'mjeshter/statistikat.php', 'icon' => 'bi-graph-up'],
                ['label' => t('Cilësimet'), 'href' => 'cilesimet.php', 'icon' => 'bi-gear'],
            ],
            Auth::ROLE_ADMIN => [
                ['label' => t('Pasqyra'), 'href' => 'admin/index.php', 'icon' => 'bi-speedometer2'],
                ['label' => t('Përdoruesit'), 'href' => 'admin/perdoruesit.php', 'icon' => 'bi-people'],
                ['label' => t('Mjeshtrit'), 'href' => 'admin/mjeshtrit.php', 'icon' => 'bi-person-workspace', 'badge' => 'aprovime'],
                ['label' => t('Klientët'), 'href' => 'admin/klientet.php', 'icon' => 'bi-person-heart'],
                ['label' => t('Kategoritë'), 'href' => 'admin/katalogu.php?tab=kategorite', 'icon' => 'bi-tags'],
                ['label' => t('Shërbimet'), 'href' => 'admin/katalogu.php?tab=sherbimet', 'icon' => 'bi-tools'],
                ['label' => t('Rezervimet'), 'href' => 'admin/rezervimet.php', 'icon' => 'bi-calendar-check'],
                ['label' => t('Vlerësimet'), 'href' => 'admin/rezervimet.php?tab=vleresimet', 'icon' => 'bi-star'],
                ['label' => t('Mesazhet'), 'href' => 'mesazhet.php', 'icon' => 'bi-chat-dots', 'badge' => 'mesazhe'],
                ['label' => t('Historiku'), 'href' => 'admin/historiku.php', 'icon' => 'bi-clock-history'],
                ['label' => t('Raportet'), 'href' => 'admin/raportet.php', 'icon' => 'bi-file-earmark-bar-graph'],
                ['label' => t('Logjet'), 'href' => 'admin/logjet.php', 'icon' => 'bi-journal-text'],
                ['label' => t('Cilësimet'), 'href' => 'admin/konfigurimi.php', 'icon' => 'bi-gear'],
                ['label' => t('Llogaria ime'), 'href' => 'cilesimet.php', 'icon' => 'bi-person-circle'],
            ],
        ];

        return $all[$role] ?? [];
    }

    /* ---------------- Gjendja aktive dhe numrat ---------------- */

    /** Kontrollon nëse linku është aktiv (faqja aktuale + parametrat e query-t, pa dyfishuar anchor-et). */
    public static function isActive(string $href): bool
    {
        if (parse_url($href, PHP_URL_FRAGMENT) !== null) {
            return false;
        }
        $path = (string) parse_url($href, PHP_URL_PATH);
        $query = (string) parse_url($href, PHP_URL_QUERY);
        $current = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        if ($path === '' || !str_ends_with($current, '/' . ltrim($path, '/'))) {
            return false;
        }
        $currentTab = (string) ($_GET['tab'] ?? '');
        if ($query !== '') {
            parse_str($query, $params);
            foreach ($params as $key => $value) {
                if ($key === 'tab' && $currentTab === '' && in_array($value, ['kategorite', 'perdoruesit', 'rezervimet'], true)) {
                    continue;
                }
                if ((string) ($_GET[$key] ?? '') !== (string) $value) {
                    return false;
                }
            }
            return true;
        }
        // Kur linku nuk ka ?tab=, mos e shëno aktiv nëse jemi në një nën-tab tjetër
        if ($currentTab !== '' && !in_array($currentTab, ['perdoruesit', 'rezervimet', 'kategorite'], true)) {
            return false;
        }
        return true;
    }

    /** Numri i njoftimit për badge (mesazhe / rezervime / aprovime). */
    private static function badgeCount(string $type): int
    {
        $id = Auth::id();
        if ($id === null) {
            return 0;
        }
        return match ($type) {
            'mesazhe'    => Social::unreadMessages($id),
            'rezervime'  => Bookings::pendingForCraftsman($id),
            'aprovime'   => Admin::pendingCount(),
            default      => 0,
        };
    }

    /* ---------------- HTML ---------------- */

    /** HTML për linqet e menusë publike (desktop). */
    public static function renderPublic(): string
    {
        $html = '';
        foreach (self::publicItems() as $item) {
            if (!empty($item['children'])) {
                $active = self::isActive($item['href']) ? ' active' : '';
                $html .= '<li class="nav-item dropdown">'
                    . '<a class="nav-link dropdown-toggle' . $active . '" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">'
                    . e($item['label']) . '</a><ul class="dropdown-menu hf-dropdown">'
                    . '<li><a class="dropdown-item fw-semibold" href="' . e(url($item['href'])) . '">' . e(t('Të gjitha shërbimet')) . '</a></li><li><hr class="dropdown-divider"></li>';
                foreach ($item['children'] as $child) {
                    $html .= '<li><a class="dropdown-item" href="' . e(url($child['href'])) . '"><i class="bi ' . e($child['icon']) . ' me-2"></i>' . e($child['label']) . '</a></li>';
                }
                $html .= '</ul></li>';
                continue;
            }
            $active = self::isActive($item['href']) ? ' active' : '';
            if (!empty($item['highlight'])) {
                $html .= '<li class="nav-item"><a class="nav-link hf-nav-panel' . $active . '" href="' . e(url($item['href'])) . '">'
                    . '<i class="bi ' . e($item['icon']) . '"></i>' . e($item['label']) . '</a></li>';
                continue;
            }
            $html .= '<li class="nav-item"><a class="nav-link' . $active . '" href="' . e(url($item['href'])) . '">' . e($item['label']) . '</a></li>';
        }
        return $html;
    }

    /** HTML për sidebar-in e panelit (roli aktual). */
    public static function renderSidebar(string $role): string
    {
        $html = '';
        foreach (self::panelItems($role) as $item) {
            $active = self::isActive($item['href']) ? ' is-active' : '';
            $badge = '';
            if (!empty($item['badge'])) {
                $count = self::badgeCount($item['badge']);
                if ($count > 0) {
                    $badge = '<span class="hf-count">' . e((string) $count) . '</span>';
                }
            }
            $html .= '<a class="hf-side-link' . $active . '" href="' . e(url($item['href'])) . '">'
                . '<i class="bi ' . e($item['icon']) . '"></i><span>' . e($item['label']) . '</span>' . $badge . '</a>';
        }
        return $html;
    }

    /** Lista e lidhjeve për menunë mobile (offcanvas) – përdor të njëjtën strukturë. */
    public static function renderMobile(): string
    {
        $html = '';
        foreach (self::publicItems() as $item) {
            if (!empty($item['children'])) {
                $html .= '<div class="hf-mobile-group"><span>' . e($item['label']) . '</span>';
                foreach ($item['children'] as $child) {
                    $html .= '<a class="hf-mobile-sub" href="' . e(url($child['href'])) . '">' . e($child['label']) . '</a>';
                }
                $html .= '</div>';
                continue;
            }
            $panelClass = !empty($item['highlight']) ? ' hf-nav-panel' : '';
            $panelIcon = !empty($item['highlight']) ? '<i class="bi ' . e($item['icon']) . ' me-2"></i>' : '';
            $html .= '<a class="hf-mobile-link' . $panelClass . (self::isActive($item['href']) ? ' is-active' : '') . '" href="' . e(url($item['href'])) . '">'
                . $panelIcon . e($item['label']) . '</a>';
        }
        return $html;
    }
}
