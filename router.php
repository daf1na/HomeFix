<?php
declare(strict_types=1);

/**
 * HOMEFIX - Router për serverin e integruar të PHP-së (php -S 127.0.0.1:8080 -t public router.php).
 * Zbaton të njëjtat rregulla sigurie dhe URL-sh të pastra si .htaccess në Apache/XAMPP.
 */

$uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
$path = rawurldecode((string) (parse_url($uri, PHP_URL_PATH) ?? '/'));
$root = __DIR__ . '/public';

// Parandalon path traversal dhe null bytes
if (str_contains($path, "\0") || str_contains($path, '..')) {
    http_response_code(400);
    echo (($_COOKIE['hf_lang'] ?? '') === 'en') ? 'Invalid request.' : 'Kërkesë e pavlefshme.';
    return true;
}

$trimmed = ltrim($path, '/');

// Bllokon skedarët e fshehur (.env, .htaccess, .git, .next, etj.)
foreach (explode('/', $trimmed) as $segment) {
    if ($segment !== '' && str_starts_with($segment, '.')) {
        http_response_code(403);
        echo 'Akses i ndaluar.';
        return true;
    }
}

// Bllokon dosjet e brendshme dhe skedarët e konfigurimit / runtime-it
$blockedPrefixes = [
    'config/', 'core/', 'models/', 'includes/', 'database/',
    'logs/', 'storage/', 'scripts/', 'src/', 'node_modules/',
];
foreach ($blockedPrefixes as $prefix) {
    if ($trimmed === rtrim($prefix, '/') || str_starts_with($trimmed, $prefix)) {
        http_response_code(403);
        echo 'Akses i ndaluar.';
        return true;
    }
}

$blockedFiles = [
    'router.php', 'composer.json', 'composer.lock', 'package.json', 'package-lock.json',
    'tsconfig.json', 'next.config.ts', 'next-env.d.ts', 'eslint.config.mjs',
    'postcss.config.mjs', 'drizzle.config.json', 'README.md',
];
if (in_array($trimmed, $blockedFiles, true) || preg_match('/\.(sql|log|ini|md|ts|tsx|mjs|sh)$/i', $trimmed)) {
    http_response_code(403);
    echo 'Akses i ndaluar.';
    return true;
}

// Mos ekzekuto kurrë PHP brenda uploads/
if (str_starts_with($trimmed, 'uploads/') && preg_match('/\.(php|phtml|phar|pl|py|cgi|sh)$/i', $trimmed)) {
    http_response_code(403);
    echo 'Akses i ndaluar.';
    return true;
}

// Endpoint i shpejtë i shëndetit për serverin PHP
if ($path === '/api/php-health.php' || $path === '/__php_health') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => true, 'php' => PHP_VERSION]);
    return true;
}

// Favicon SVG i thjeshtë që të mos ketë 404 në konsolë
if ($path === '/favicon.ico') {
    header('Content-Type: image/svg+xml');
    header('Cache-Control: public, max-age=86400');
    echo '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40"><rect width="40" height="40" rx="10" fill="#1B998B"/><path d="M9 19.5 20 10l11 9.5M12.5 18.5V30h15V18.5" fill="none" stroke="#fff" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    return true;
}

$target = $root . '/' . $trimmed;

// Skedarët statikë (CSS, JS, imazhe, ngarkime) shërbehen direkt nga php -S
if ($trimmed !== '' && is_file($target) && !str_ends_with(strtolower($trimmed), '.php')) {
    return false;
}

// Direktori me index.php (/, /klient/, /mjeshter/, /admin/)
if ($trimmed === '' || is_dir($target)) {
    $indexFile = rtrim($target, '/') . '/index.php';
    if (is_file($indexFile)) {
        $_SERVER['SCRIPT_FILENAME'] = $indexFile;
        $_SERVER['SCRIPT_NAME'] = '/' . ltrim(($trimmed === '' ? '' : rtrim($trimmed, '/') . '/') . 'index.php', '/');
        $_SERVER['PHP_SELF'] = $_SERVER['SCRIPT_NAME'];
        chdir(dirname($indexFile));
        require $indexFile;
        return true;
    }
}

// Skedar PHP i drejtpërdrejtë
if (is_file($target) && str_ends_with(strtolower($trimmed), '.php')) {
    $_SERVER['SCRIPT_FILENAME'] = $target;
    $_SERVER['SCRIPT_NAME'] = '/' . $trimmed;
    $_SERVER['PHP_SELF'] = $_SERVER['SCRIPT_NAME'];
    chdir(dirname($target));
    require $target;
    return true;
}

// URL të pastra pa .php (p.sh. /kerko -> /kerko.php, /admin/historiku -> /admin/historiku.php)
if ($trimmed !== '' && is_file($target . '.php')) {
    $phpFile = $target . '.php';
    $_SERVER['SCRIPT_FILENAME'] = $phpFile;
    $_SERVER['SCRIPT_NAME'] = '/' . $trimmed . '.php';
    $_SERVER['PHP_SELF'] = $_SERVER['SCRIPT_NAME'];
    chdir(dirname($phpFile));
    require $phpFile;
    return true;
}

// Faqja 404 (në gjuhën e përdoruesit)
require_once __DIR__ . '/config/bootstrap.php';
abortWith(404, t('Faqja që po kërkoni nuk ekziston ose është zhvendosur.'));
