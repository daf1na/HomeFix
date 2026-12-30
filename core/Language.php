<?php
declare(strict_types=1);

/**
 * HOMEFIX - Shtresa e gjuhës (shqip / anglisht).
 *
 * Teksti burimor i ndërfaqes shkruhet në shqip dhe kalon nëpër t(); kur përdoruesi zgjedh anglishten,
 * t() e kërkon përkthimin në lang/en.php. Të dhënat fillestare të DB-së (kategoritë, shërbimet, njoftimet)
 * përkthehen me td() nga lang/en-content.php. Gjuha ruhet në sesion dhe në cookie, që të mbijetojë daljen.
 */
final class Language
{
    public const DEFAULT = 'sq';
    public const SUPPORTED = ['sq', 'en'];
    private const COOKIE = 'hf_lang';
    private const SESSION_KEY = 'hf_language';

    /** @var array<string, string>|null Të gjitha përkthimet (ndërfaqja + të dhënat e DB-së). */
    private static ?array $dictionary = null;

    /** @var array<string, string>|null Vetëm të dhënat e DB-së (burimi i shablloneve për translateData). */
    private static ?array $content = null;

    /** @var list<array{0: string, 1: list<string>, 2: string}>|null Shabllonet: [regex, emrat e vendeve, teksti anglisht]. */
    private static ?array $templates = null;

    /* ---------------- Gjuha aktive ---------------- */

    /** Gjuha aktive: sesioni, pastaj cookie-ja, pastaj shqipja. */
    public static function current(): string
    {
        $lang = $_SESSION[self::SESSION_KEY] ?? ($_COOKIE[self::COOKIE] ?? self::DEFAULT);
        return in_array($lang, self::SUPPORTED, true) ? $lang : self::DEFAULT;
    }

    /** A është zgjedhur anglishtja? */
    public static function isEnglish(): bool
    {
        return self::current() === 'en';
    }

    /**
     * Lexon ?lang=sq|en, e ruan dhe ridrejton te i njëjti URL pa parametrin (që linku të mbetet i pastër).
     * Pa parametër, rikthen gjuhën nga cookie-ja (p.sh. pas daljes nga llogaria, kur sesioni fshihet).
     */
    public static function initialize(): void
    {
        $requested = $_GET['lang'] ?? null;
        if (is_string($requested) && in_array($requested, self::SUPPORTED, true)) {
            self::remember($requested);
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && !headers_sent()) {
                header('Location: ' . self::currentUrl(null), true, 302);
                exit;
            }
            return;
        }
        $fromCookie = $_COOKIE[self::COOKIE] ?? null;
        if (!isset($_SESSION[self::SESSION_KEY]) && is_string($fromCookie) && in_array($fromCookie, self::SUPPORTED, true)) {
            $_SESSION[self::SESSION_KEY] = $fromCookie;
        }
    }

    /** Ruan gjuhën në sesion dhe në cookie (1 vit). */
    private static function remember(string $lang): void
    {
        $_SESSION[self::SESSION_KEY] = $lang;
        $_COOKIE[self::COOKIE] = $lang;
        if (!headers_sent()) {
            setcookie(self::COOKIE, $lang, [
                'expires'  => time() + 365 * 86400,
                'path'     => '/',
                'httponly' => true,
                'samesite' => Security::sameSite(),
                'secure'   => Security::isHttps(),
            ]);
        }
    }

    /** URL-ja aktuale me parametrin lang të vendosur (ose të hequr kur $lang = null). */
    private static function currentUrl(?string $lang): string
    {
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $query = [];
        parse_str((string) (parse_url($uri, PHP_URL_QUERY) ?? ''), $query);
        unset($query['lang']);
        if ($lang !== null) {
            $query['lang'] = $lang;
        }
        return $path . ($query !== [] ? '?' . http_build_query($query) : '');
    }

    /** Lidhja për butonin e ndërrimit të gjuhës (te gjuha tjetër). */
    public static function switchHref(): string
    {
        return self::currentUrl(self::isEnglish() ? 'sq' : 'en');
    }

    /* ---------------- Përkthimi ---------------- */

    /** Përkthen tekstin e ndërfaqes; {emri} zëvendësohet me vlerat nga $vars. */
    public static function translate(string $text, array $vars = []): string
    {
        if (self::isEnglish()) {
            $text = self::dictionary()[$text] ?? $text;
        }
        return $vars === [] ? $text : self::interpolate($text, $vars);
    }

    /**
     * Përkthen tekst që vjen nga DB-ja (kategori, shërbime, njoftime, mesazhe gabimi nga procedurat).
     * Provon përputhjen e plotë, pastaj shabllonet me {vend} (p.sh. "Rezervimi {kodi} u anulua nga klienti.").
     * Teksti që nuk njihet (p.sh. i shkruar nga përdoruesit) kthehet i pandryshuar.
     */
    public static function translateData(?string $text): string
    {
        $text = (string) $text;
        if ($text === '' || !self::isEnglish()) {
            return $text;
        }
        $dictionary = self::dictionary();
        if (isset($dictionary[$text])) {
            return $dictionary[$text];
        }
        foreach (self::templates() as [$pattern, $names, $english]) {
            if (preg_match($pattern, $text, $match) === 1) {
                $vars = [];
                foreach ($names as $i => $name) {
                    $vars[$name] = self::translateData($match[$i + 1]);
                }
                return self::interpolate($english, $vars);
            }
        }
        return $text;
    }

    /** Përkthimet që i duhen JavaScript-it (assets/js/app.js) për mesazhet që krijon vetë. */
    public static function scriptStrings(): array
    {
        if (!self::isEnglish()) {
            return [];
        }
        $keys = [
            'Përgjigje e pavlefshme nga serveri.', 'Qyteti', 'Zgjidhni qytetin', 'Kategoria', 'Zgjidhni kategorinë',
            'Konfirmo veprimin', 'Jeni i sigurt?', 'Anulo', 'Vazhdo', 'Fshih', 'Shfaq',
            'Zgjidhni një imazh JPG, PNG ose WEBP.', 'Imazhi duhet të jetë më i vogël se 2 MB.',
            'Ndodhi një gabim.', 'I preferuar', 'Preferoj', 'Hiqe nga të preferuarit', 'Shto te të preferuarit',
            'Lidhja me serverin dështoi.', 'Nuk keni njoftime të reja.', 'Të gjitha shërbimet', 'Kërkimi dështoi.',
            'mjeshtër u gjet', 'mjeshtra u gjetën', 'Kërkimi AJAX dështoi. Provoni përsëri.',
            'Mesazhi nuk u dërgua.', 'Mesazhi nuk u dërgua. Kontrolloni lidhjen.', 'Foto e portofolit',
        ];
        $dictionary = self::dictionary();
        $out = [];
        foreach ($keys as $key) {
            $out[$key] = $dictionary[$key] ?? $key;
        }
        return $out;
    }

    /* ---------------- Fjalori dhe shabllonet ---------------- */

    /** Zëvendëson {emri} me vlerat përkatëse. */
    private static function interpolate(string $text, array $vars): string
    {
        $replace = [];
        foreach ($vars as $key => $value) {
            $replace['{' . $key . '}'] = (string) $value;
        }
        return strtr($text, $replace);
    }

    /**
     * Ngarkon fjalorët lang/ vetëm një herë për kërkesë.
     *
     * @return array<string, string>
     */
    private static function dictionary(): array
    {
        if (self::$dictionary === null) {
            $ui = require ROOT_PATH . '/lang/en.php';
            self::$content = require ROOT_PATH . '/lang/en-content.php';
            self::$dictionary = $ui + self::$content;
        }
        return self::$dictionary;
    }

    /**
     * Shabllonet (çelësat me {vend}) të kthyera në shprehje të rregullta.
     * Merren vetëm nga lang/en-content.php (tekst i gjeneruar nga sistemi), që teksti i shkruar
     * nga përdoruesit (p.sh. komentet) të mos përputhet rastësisht me një shabllon të ndërfaqes.
     */
    private static function templates(): array
    {
        if (self::$templates !== null) {
            return self::$templates;
        }
        self::dictionary();
        self::$templates = [];
        foreach (self::$content as $source => $english) {
            if (!str_contains($source, '{')) {
                continue;
            }
            $parts = preg_split('/\{([a-z_]+)\}/', $source, -1, PREG_SPLIT_DELIM_CAPTURE);
            if ($parts === false || count($parts) < 3) {
                continue;
            }
            $regex = '';
            $names = [];
            foreach ($parts as $i => $part) {
                if ($i % 2 === 1) {
                    $names[] = $part;
                    $regex .= '(.+?)';
                } else {
                    $regex .= preg_quote($part, '/');
                }
            }
            self::$templates[] = ['/^' . $regex . '$/us', $names, $english];
        }
        // Shabllonet më specifike (më shumë tekst fiks) provohen të parat
        usort(self::$templates, static fn(array $a, array $b): int => strlen($b[0]) <=> strlen($a[0]));
        return self::$templates;
    }
}
