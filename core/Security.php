<?php
declare(strict_types=1);

/**
 * HOMEFIX - Siguria: sesionet, CSRF, enkriptimi (openssl AES-256-GCM), cookies të preferencave.
 */
final class Security
{
    private const REGENERATE_EVERY = 900; // rigjenerimi i ID-së së sesionit: çdo 15 minuta

    /* ---------------- HTTPS dhe SameSite ---------------- */

    /** Zbulon HTTPS edhe kur aplikacioni ndodhet pas një reverse proxy (X-Forwarded-Proto). */
    public static function isHttps(): bool
    {
        if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
            return true;
        }
        if ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443) {
            return true;
        }
        $proto = strtolower(trim(explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
        if ($proto === 'https') {
            return true;
        }
        return strtolower((string) ($_SERVER['HTTP_X_FORWARDED_SSL'] ?? '')) === 'on';
    }

    /**
     * Kthen opsionin SameSite për cookie-t.
     * Në HTTPS me COOKIE_SAMESITE=None (p.sh. kur hapet në iframe preview), lejon 'None' me Secure=true.
     * Në HTTP lokal përdor gjithmonë 'Lax' ose 'Strict' që shfletuesi të mos e refuzojë cookie-n.
     */
    public static function sameSite(): string
    {
        $configured = ucfirst(strtolower((string) config('app.cookie_samesite', 'Lax')));
        if (!in_array($configured, ['Lax', 'Strict', 'None'], true)) {
            $configured = 'Lax';
        }
        if ($configured === 'None' && !self::isHttps()) {
            return 'Lax';
        }
        return $configured;
    }

    /* ---------------- Sesioni ---------------- */

    /**
     * Nis sesionin me cookie të sigurt, kontrollon skadimin (timeout) dhe rigjeneron ID-në.
     */
    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name('HOMEFIX_SID');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'httponly' => true,
            'samesite' => self::sameSite(),
            'secure'   => self::isHttps(),
        ]);
        session_start();

        // Skadimi pas inaktivitetit: sesioni fshihet dhe përdoruesi njoftohet
        $now = time();
        $timeout = (int) config('app.session_timeout', 1800);
        if (isset($_SESSION['_last_activity']) && ($now - (int) $_SESSION['_last_activity']) > $timeout) {
            $wasLoggedIn = !empty($_SESSION['user']);
            self::destroy();
            session_start();
            if ($wasLoggedIn) {
                flash('warning', 'Sesioni juaj ka skaduar për shkak të inaktivitetit. Ju lutemi kyçuni përsëri.');
            }
            $now = time();
        }
        $_SESSION['_last_activity'] = $now;

        // Rigjenerimi periodik i ID-së (kundër session fixation)
        if (!isset($_SESSION['_created'])) {
            $_SESSION['_created'] = $now;
        } elseif ($now - (int) $_SESSION['_created'] > self::REGENERATE_EVERY) {
            session_regenerate_id(true);
            $_SESSION['_created'] = $now;
        }
    }

    /** Fshin sesionin plotësisht (session_destroy) dhe cookie-n e sesionit. */
    public static function destroy(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies') && !headers_sent()) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires'  => time() - 42000,
                'path'     => $p['path'] ?: '/',
                'httponly' => true,
                'samesite' => self::sameSite(),
                'secure'   => self::isHttps(),
            ]);
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    /* ---------------- CSRF ---------------- */

    /** Tokeni CSRF i sesionit (krijohet herën e parë). */
    public static function csrfToken(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['_csrf'];
    }

    /** Fushë e fshehur për çdo formular POST. */
    public static function csrfField(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(self::csrfToken()) . '">';
    }

    /** Kontrollon tokenin për çdo kërkesë POST (hash_equals kundër timing attacks). */
    public static function guardCsrf(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return;
        }
        $sent = (string) ($_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
        if ($sent === '' || !hash_equals(self::csrfToken(), $sent)) {
            Logger::warning('Tokeni CSRF nuk përputhet', ['uri' => $_SERVER['REQUEST_URI'] ?? '']);
            if (self::wantsJson()) {
                http_response_code(419);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['ok' => false, 'message' => t('Sesioni nuk është i vlefshëm. Rifreskoni faqen.')], JSON_UNESCAPED_UNICODE);
                exit;
            }
            abortWith(419, t('Sesioni juaj nuk është i vlefshëm ose ka skaduar. Rifreskoni faqen dhe provoni përsëri.'));
        }
    }

    /** A pret thirrësi përgjigje JSON (API ose AJAX)? */
    public static function wantsJson(): bool
    {
        return str_contains((string) ($_SERVER['REQUEST_URI'] ?? ''), '/api/')
            || strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
            || str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
    }

    /* ---------------- Enkriptimi (openssl) ---------------- */

    /**
     * Çelësi 256-bit i derivuar nga APP_KEY (sekret i menaxhuar jashtë kodit).
     * Në mjedis lokal (XAMPP), nëse APP_KEY nuk është vendosur në .env, gjeneron një çelës
     * të rastësishëm dhe e ruan në storage/.app_key me file_put_contents() (e bllokuar nga uebi).
     * Në prodhim (APP_ENV=production), APP_KEY kërkohet detyrimisht nga mjedisi.
     */
    private static function key(): string
    {
        $appKey = (string) config('app.key', '');
        if (strlen($appKey) < 32 && config('app.env') !== 'production') {
            $keyFile = (string) config('paths.storage') . '/.app_key';
            if (is_readable($keyFile)) {
                $appKey = trim((string) file_get_contents($keyFile));
            }
            if (strlen($appKey) < 32) {
                $dir = dirname($keyFile);
                if (!is_dir($dir)) {
                    @mkdir($dir, 0775, true);
                }
                $appKey = bin2hex(random_bytes(32));
                @file_put_contents($keyFile, $appKey, LOCK_EX);
                @chmod($keyFile, 0600);
            }
        }
        if (strlen($appKey) < 32) {
            throw new AppException(t('Konfigurimi i sigurisë mungon (APP_KEY). Kontaktoni administratorin.'));
        }
        return hash('sha256', $appKey, true);
    }

    /** Enkripton tekstin me AES-256-GCM (openssl_encrypt). Kthen base64url. */
    public static function encrypt(string $plain): string
    {
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($plain, 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $iv, $tag, '', 16);
        if ($cipher === false) {
            throw new AppException(t('Enkriptimi dështoi.'));
        }
        return rtrim(strtr(base64_encode($iv . $tag . $cipher), '+/', '-_'), '=');
    }

    /** Dekripton (openssl_decrypt). Kthen null nëse teksti është i prishur ose i manipuluar. */
    public static function decrypt(string $payload): ?string
    {
        $raw = base64_decode(strtr($payload, '-_', '+/'), true);
        if ($raw === false || strlen($raw) < 29) {
            return null;
        }
        $iv = substr($raw, 0, 12);
        $tag = substr($raw, 12, 16);
        $cipher = substr($raw, 28);
        $plain = openssl_decrypt($cipher, 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $iv, $tag);
        return $plain === false ? null : $plain;
    }

    /* ---------------- Cookies të preferencave (jo sensitive) ---------------- */

    /** Ruan preferencat e kërkimit në cookie të enkriptuar (30 ditë). */
    public static function savePreferences(array $prefs): void
    {
        // Pa pëlqimin e përdoruesit nuk ruhet asgjë
        if (($_COOKIE['hf_cookie_consent'] ?? '') !== 'all') {
            self::clearPreferences();
            return;
        }
        $clean = [];
        foreach (['kategoria', 'qyteti', 'renditja'] as $key) {
            if (!empty($prefs[$key])) {
                $clean[$key] = mb_substr((string) $prefs[$key], 0, 60);
            }
        }
        if ($clean === []) {
            self::clearPreferences();
            return;
        }
        try {
            $encoded = self::encrypt((string) json_encode($clean, JSON_UNESCAPED_UNICODE));
        } catch (AppException $e) {
            // Pa APP_KEY preferencat thjesht nuk ruhen; kërkimi dhe filtrat duhet të punojnë gjithsesi.
            Logger::error('Preferencat e kërkimit nuk u ruajtën', ['gabimi' => $e->getMessage()]);
            return;
        }
        if (!headers_sent()) {
            setcookie('hf_pref', $encoded, [
                'expires'  => time() + 30 * 86400,
                'path'     => '/',
                'httponly' => true,
                'samesite' => self::sameSite(),
                'secure'   => self::isHttps(),
            ]);
        }
        $_COOKIE['hf_pref'] = $encoded;
    }

    /** Lexon preferencat e kërkimit nga cookie (dekriptim). */
    public static function preferences(): array
    {
        if (($_COOKIE['hf_cookie_consent'] ?? '') !== 'all') {
            return [];
        }
        $payload = $_COOKIE['hf_pref'] ?? '';
        if ($payload === '') {
            return [];
        }
        try {
            $json = self::decrypt((string) $payload);
        } catch (AppException $e) {
            Logger::error('Preferencat e kërkimit nuk u lexuan', ['gabimi' => $e->getMessage()]);
            return [];
        }
        $data = $json ? json_decode($json, true) : null;
        return is_array($data) ? $data : [];
    }

    /** Fshin cookie-n e preferencave. */
    public static function clearPreferences(): void
    {
        if (!headers_sent()) {
            setcookie('hf_pref', '', [
                'expires'  => time() - 3600,
                'path'     => '/',
                'httponly' => true,
                'samesite' => self::sameSite(),
                'secure'   => self::isHttps(),
            ]);
        }
        unset($_COOKIE['hf_pref']);
    }
}
