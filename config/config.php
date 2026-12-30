<?php
declare(strict_types=1);

/**
 * HOMEFIX - Konfigurimi qendror i aplikacionit.
 *
 * Sekretet (APP_KEY, fjalëkalimi i DB-së, etj.) NUK shkruhen në kod.
 * Lexohen nga variablat e mjedisit ose nga skedari privat .env.
 */

/**
 * Lexon një skedar .env me fopen() / fgets() / fclose().
 */
$readEnvFile = static function (string $file): array {
    $values = [];
    if (!is_readable($file)) {
        return $values;
    }
    $handle = fopen($file, 'r');
    if ($handle === false) {
        return $values;
    }
    try {
        while (($line = fgets($handle)) !== false) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            if (strlen($value) >= 2 && (($value[0] === '"' && str_ends_with($value, '"')) || ($value[0] === "'" && str_ends_with($value, "'")))) {
                $value = substr($value, 1, -1);
            }
            $values[$key] = $value;
        }
    } finally {
        fclose($handle);
    }
    return $values;
};

$fileEnv = array_merge(
    $readEnvFile(ROOT_PATH . '/.env')
);

/**
 * Prioriteti: variablat e sistemit (getenv / $_ENV) > skedari .env > vlera e paracaktuar.
 */
$env = static function (string $key, string $default = '') use ($fileEnv): string {
    $fromSystem = getenv($key);
    if ($fromSystem !== false && $fromSystem !== '') {
        return (string) $fromSystem;
    }
    if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
        return (string) $_ENV[$key];
    }
    return array_key_exists($key, $fileEnv) ? (string) $fileEnv[$key] : $default;
};

// Mjedisi: APP_ENV=auto zgjedh "local" për hostet lokale dhe "production" për domain-et publike.
// Mjedisi përcakton edhe profilin e databazës (DB_LOCAL_* ose DB_SILLY_*).
$configuredAppEnv = strtolower($env('APP_ENV', 'auto'));
$requestHost = strtolower((string) (parse_url('http://' . (string) ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST) ?: ''));
$isLocalHost = $requestHost === ''
    || in_array($requestHost, ['localhost', '127.0.0.1', '::1'], true)
    || str_ends_with($requestHost, '.localhost')
    || str_ends_with($requestHost, '.local')
    || str_ends_with($requestHost, '.test');
$appEnv = $configuredAppEnv === 'auto'
    ? ($isLocalHost ? 'local' : 'production')
    : $configuredAppEnv;
$databasePrefix = $appEnv === 'production' ? 'DB_SILLY_' : 'DB_LOCAL_';

return [
    'app' => [
        'name'            => 'HOMEFIX',
        'env'             => $appEnv,
        'debug'           => filter_var($env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN),
        'key'             => $env('APP_KEY', ''),
        'timezone'        => $env('APP_TIMEZONE', 'Europe/Belgrade'),
        'session_timeout' => max(300, (int) $env('SESSION_TIMEOUT', '1800')),
        'remember_days'   => 30,
        'cookie_samesite' => $env('COOKIE_SAMESITE', 'Lax'),
        'slogan'          => 'Çdo riparim fillon me mjeshtrin e duhur.', // shfaqet me t()
    ],
    // Profili i zgjedhur, pastaj emrat e vjetër DB_*, pastaj vlerat e XAMPP-it
    'db' => [
        'host'    => $env($databasePrefix . 'HOST', $env('DB_HOST', '127.0.0.1')),
        'port'    => (int) $env($databasePrefix . 'PORT', $env('DB_PORT', '3306')),
        'name'    => $env($databasePrefix . 'NAME', $env('DB_NAME', 'homefix_db')),
        'user'    => $env($databasePrefix . 'USER', $env('DB_USER', 'root')),
        'pass'    => $env($databasePrefix . 'PASSWORD', $env('DB_PASSWORD', $env('DB_PASS', ''))),
        'charset' => 'utf8mb4',
    ],
    // Kufijtë e ngarkimit të imazheve
    'upload' => [
        'max_bytes'  => 2 * 1024 * 1024,
        'extensions' => ['jpg', 'jpeg', 'png', 'webp'],
        'mimes'      => ['image/jpeg', 'image/png', 'image/webp'],
    ],
    'paths' => [
        'logs'    => ROOT_PATH . '/logs',
        'uploads' => PUBLIC_PATH . '/uploads',
        'storage' => ROOT_PATH . '/storage',
    ],
    'pagination' => ['per_page' => 6],
];
