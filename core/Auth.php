<?php
declare(strict_types=1);

/**
 * HOMEFIX - Autentikimi, rolet dhe autorizimi.
 * Fjalëkalimet ruhen me password_hash (bcrypt) dhe verifikohen me password_verify.
 * Remember-me përdor token të rastësishëm, selector/validator, të ruajtur si hash.
 */
final class Auth
{
    public const ROLE_CLIENT = 'klient';
    public const ROLE_CRAFTSMAN = 'mjeshter';
    public const ROLE_ADMIN = 'admin';

    /** Harta e lejeve sipas roleve (permission checks). */
    private const PERMISSIONS = [
        'booking.create'  => [self::ROLE_CLIENT],
        'booking.manage'  => [self::ROLE_CRAFTSMAN],
        'review.write'    => [self::ROLE_CLIENT],
        'favorite.manage' => [self::ROLE_CLIENT],
        'profile.craft'   => [self::ROLE_CRAFTSMAN],
        'admin.panel'     => [self::ROLE_ADMIN],
        'users.manage'    => [self::ROLE_ADMIN],
        'logs.view'       => [self::ROLE_ADMIN],
        'message.send'    => [self::ROLE_CLIENT, self::ROLE_CRAFTSMAN, self::ROLE_ADMIN],
    ];

    /* ---------------- Përdoruesi aktual ---------------- */

    /** Të dhënat e përdoruesit të kyçur nga sesioni, ose null. */
    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    /** A është dikush i kyçur? */
    public static function check(): bool
    {
        return self::user() !== null;
    }

    /** ID-ja e përdoruesit të kyçur, ose null. */
    public static function id(): ?int
    {
        return isset($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null;
    }

    /** Kodi i rolit (klient, mjeshter, admin), ose null për vizitorët. */
    public static function role(): ?string
    {
        return $_SESSION['user']['roli'] ?? null;
    }

    /** A ka përdoruesi njërin nga rolet e dhëna? */
    public static function isRole(string ...$roles): bool
    {
        return in_array(self::role(), $roles, true);
    }

    /** A e lejon roli aktual veprimin (shih PERMISSIONS)? Leja e panjohur kthen false. */
    public static function can(string $permission): bool
    {
        return self::isRole(...(self::PERMISSIONS[$permission] ?? []));
    }

    /** Kthen rrugën e dashboard-it sipas rolit. */
    public static function homePath(): string
    {
        return match (self::role()) {
            self::ROLE_ADMIN     => 'admin/index.php',
            self::ROLE_CRAFTSMAN => 'mjeshter/index.php',
            self::ROLE_CLIENT    => 'klient/index.php',
            default              => 'kycu.php',
        };
    }

    /* ---------------- Kyçja dhe dalja ---------------- */

    /**
     * Verifikon kredencialet. Kthen ['ok' => bool, 'message' => string].
     */
    public static function attempt(string $email, string $password): array
    {
        $row = Database::one(
            'SELECT u.*, r.Kodi AS Roli FROM Perdoruesit u JOIN Rolet r ON r.ID_Roli = u.ID_Roli WHERE u.Email = ? LIMIT 1',
            [mb_strtolower(trim($email))]
        );

        if ($row === null || !password_verify($password, (string) $row['Fjalekalimi'])) {
            Logger::warning('Përpjekje e dështuar kyçjeje', ['email' => mb_substr($email, 0, 120)]);
            return ['ok' => false, 'message' => t('Email ose fjalëkalimi është i pasaktë.')];
        }
        if ($row['Statusi'] !== 'aktiv') {
            Logger::warning('Kyçje e bllokuar (llogari e pezulluar)', ['user_id' => $row['ID_Perdoruesi']]);
            return ['ok' => false, 'message' => t('Llogaria juaj është pezulluar. Kontaktoni administratorin.')];
        }
        // Rifreskon hash-in kur PHP ndryshon algoritmin ose koston e parazgjedhur
        if (password_needs_rehash((string) $row['Fjalekalimi'], PASSWORD_DEFAULT)) {
            Database::execute('UPDATE Perdoruesit SET Fjalekalimi = ? WHERE ID_Perdoruesi = ?', [
                password_hash($password, PASSWORD_DEFAULT), $row['ID_Perdoruesi'],
            ]);
        }

        self::login($row);
        self::bindDatabaseUser();
        Database::execute('UPDATE Perdoruesit SET UltimaHyrje = NOW() WHERE ID_Perdoruesi = ?', [$row['ID_Perdoruesi']]);
        return ['ok' => true, 'message' => t('Mirë se u kthyet!')];
    }

    /** Vendos përdoruesin në sesion pas verifikimit (session_regenerate_id). */
    public static function login(array $row): void
    {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id'      => (int) $row['ID_Perdoruesi'],
            'emri'    => (string) $row['Emri'],
            'mbiemri' => (string) $row['Mbiemri'],
            'email'   => (string) $row['Email'],
            'roli'    => (string) $row['Roli'],
            'avatar'  => $row['Avatari'] ?? null,
        ];
        $_SESSION['_login_at'] = time();
        Logger::info('Kyçje e suksesshme', ['roli' => $row['Roli']]);
    }

    /** Dalja: fshin token-at e remember-me dhe sesionin. */
    public static function logout(): void
    {
        $userId = self::id();
        if ($userId !== null) {
            Database::execute('DELETE FROM RememberTokens WHERE ID_Perdoruesi = ?', [$userId]);
            Logger::info('Dalje nga llogaria');
        }
        setcookie('hf_remember', '', ['expires' => time() - 3600, 'path' => '/', 'httponly' => true, 'samesite' => Security::sameSite(), 'secure' => Security::isHttps()]);
        unset($_COOKIE['hf_remember']);
        Security::destroy();
        Security::startSession();
    }

    /* ---------------- Mbrojtja e faqeve ---------------- */

    /** Kërkon kyçje; përndryshe ridrejton te kycu.php. */
    public static function requireLogin(): void
    {
        if (!self::check()) {
            flash('warning', 'Ju lutemi kyçuni për të vazhduar.');
            $current = (string) ($_SERVER['REQUEST_URI'] ?? '');
            redirect('kycu.php?redirect=' . rawurlencode($current));
        }
    }

    /** Autorizimi sipas roleve. Përdoret në çdo faqe të mbrojtur. */
    public static function requireRole(string ...$roles): void
    {
        self::requireLogin();
        if (!self::isRole(...$roles)) {
            Logger::warning('Përpjekje për akses të paautorizuar', ['kërkuar' => implode(',', $roles)]);
            abortWith(403, t('Nuk keni leje për të hyrë në këtë faqe.'));
        }
    }

    /* ---------------- Remember-me ("Më mbaj të kyçur") ---------------- */

    /** Krijon token remember-me (selector + validator) dhe e ruan si hash në DB. */
    public static function rememberMe(int $userId): void
    {
        $selector = bin2hex(random_bytes(12));
        $validator = bin2hex(random_bytes(32));
        $days = (int) config('app.remember_days', 30);

        Database::execute(
            'INSERT INTO RememberTokens (ID_Perdoruesi, Selector, ValidatorHash, SkadonMe, IP) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL ? DAY), ?)',
            [$userId, $selector, hash('sha256', $validator), $days, $_SERVER['REMOTE_ADDR'] ?? null]
        );
        setcookie('hf_remember', Security::encrypt($selector . ':' . $validator), [
            'expires'  => time() + $days * 86400,
            'path'     => '/',
            'httponly' => true,
            'samesite' => Security::sameSite(),
            'secure'   => Security::isHttps(),
        ]);
    }

    /** Rikthen sesionin nga cookie-ja remember-me nëse është e vlefshme. */
    public static function restoreFromRememberCookie(): void
    {
        if (self::check() || empty($_COOKIE['hf_remember'])) {
            return;
        }
        $plain = Security::decrypt((string) $_COOKIE['hf_remember']);
        if ($plain === null || !str_contains($plain, ':')) {
            setcookie('hf_remember', '', ['expires' => time() - 3600, 'path' => '/']);
            return;
        }
        [$selector, $validator] = explode(':', $plain, 2);
        $row = Database::one(
            'SELECT t.ValidatorHash, u.*, r.Kodi AS Roli FROM RememberTokens t
             JOIN Perdoruesit u ON u.ID_Perdoruesi = t.ID_Perdoruesi
             JOIN Rolet r ON r.ID_Roli = u.ID_Roli
             WHERE t.Selector = ? AND t.SkadonMe > NOW() AND u.Statusi = ? LIMIT 1',
            [$selector, 'aktiv']
        );
        if ($row !== null && hash_equals((string) $row['ValidatorHash'], hash('sha256', $validator))) {
            // Rrotullon token-in pas përdorimit për siguri maksimale
            Database::execute('DELETE FROM RememberTokens WHERE Selector = ?', [$selector]);
            self::login($row);
            self::rememberMe((int) $row['ID_Perdoruesi']);
        } else {
            Database::execute('DELETE FROM RememberTokens WHERE Selector = ?', [$selector]);
            setcookie('hf_remember', '', ['expires' => time() - 3600, 'path' => '/', 'httponly' => true, 'samesite' => Security::sameSite(), 'secure' => Security::isHttps()]);
        }
    }

    /* ---------------- Auditimi ---------------- */

    /**
     * Lidh përdoruesin aktual me sesionin e DB-së (përdoret nga triggerët e historikut).
     */
    public static function bindDatabaseUser(): void
    {
        if (!self::check()) {
            return;
        }
        $pdo = Database::pdo();
        $pdo->exec('SET @homefix_user_id = ' . $pdo->quote((string) $_SESSION['user']['email']));
    }
}
