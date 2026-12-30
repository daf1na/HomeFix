<?php
declare(strict_types=1);

/**
 * HOMEFIX - Bootstrap (inicializimi qendror i aplikacionit PHP).
 * Çdo faqe publike, panel ose endpoint API përfshin këtë skedar me require_once.
 * Demonstron: require_once, include_once, require (në config()), session, CSRF, auth dhe error handling.
 */

// --- Rrugët kryesore ---
if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', dirname(__DIR__));
}
if (!defined('PUBLIC_PATH')) {
    define('PUBLIC_PATH', ROOT_PATH . '/public');
}

// --- Modulet bazë (require_once: të domosdoshme, ngarkohen vetëm një herë) ---
require_once ROOT_PATH . '/core/Helpers.php';
require_once ROOT_PATH . '/core/Logger.php';
require_once ROOT_PATH . '/core/Database.php';
require_once ROOT_PATH . '/core/Security.php';
require_once ROOT_PATH . '/core/Auth.php';
require_once ROOT_PATH . '/core/Upload.php';
require_once ROOT_PATH . '/core/Menu.php';
require_once ROOT_PATH . '/core/Settings.php';
require_once ROOT_PATH . '/core/Language.php';

// --- Komponentët e ripërdorshëm të pamjes (include_once) ---
include_once ROOT_PATH . '/includes/partials.php';

// --- Logjika e biznesit (modelet) ---
require_once ROOT_PATH . '/models/Craftsmen.php';
require_once ROOT_PATH . '/models/Bookings.php';
require_once ROOT_PATH . '/models/Social.php';
require_once ROOT_PATH . '/models/Admin.php';
require_once ROOT_PATH . '/models/SmartMatch.php';

// --- Koha, header-at dhe trajtimi i gabimeve ---
date_default_timezone_set((string) config('app.timezone', 'Europe/Belgrade'));

// Header-a bazë sigurie për përgjigjet PHP
if (!headers_sent() && PHP_SAPI !== 'cli') {
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

// Gabimet e paparashikuara -> log i sigurt + mesazh miqësor në gjuhën e përdoruesit
set_exception_handler([Helpers::class, 'handleUncaught']);

// Gabimet PHP (warnings/notices) kthehen në ErrorException që të kapen me try/catch
set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

// --- Kërkesa web: sesioni, gjuha, CSRF dhe rikthimi i kyçjes (renditja ka rëndësi) ---
if (PHP_SAPI !== 'cli') {
    Security::startSession();
    Language::initialize();
    // Përdoruesi pranoi vetëm cookie-t e nevojshme: hiqet cookie-ja e preferencave
    if (($_COOKIE['hf_cookie_consent'] ?? '') === 'necessary' && isset($_COOKIE['hf_pref'])) {
        Security::clearPreferences();
    }
    Security::guardCsrf();
    Auth::restoreFromRememberCookie();
    Auth::bindDatabaseUser();
}
