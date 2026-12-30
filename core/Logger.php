<?php
declare(strict_types=1);

/**
 * HOMEFIX - Regjistrimi i ngjarjeve (log) me fopen/fwrite dhe lexim me fgets.
 * Të dhënat e ndjeshme (fjalëkalime, token-a) maskohen automatikisht.
 */
final class Logger
{
    /** Çelësat e kontekstit që maskohen me *** (krahasim i pjesshëm, pa dallim shkronjash). */
    private const SENSITIVE_KEYS = ['password', 'fjalekalimi', 'token', 'secret', 'csrf', '_csrf', 'validator'];

    /* ---------------- Shkrimi ---------------- */

    /** Ngjarje e zakonshme. */
    public static function info(string $message, array $context = []): void
    {
        self::write('info', $message, $context);
    }

    /** Situatë e dyshimtë që nuk e ndal faqen. */
    public static function warning(string $message, array $context = []): void
    {
        self::write('warning', $message, $context);
    }

    /** Gabim që duhet shqyrtuar. */
    public static function error(string $message, array $context = []): void
    {
        self::write('error', $message, $context);
    }

    /** Shkruan një rresht në logs/app.log me fopen('a') + fwrite + flock. */
    public static function write(string $level, string $message, array $context = []): void
    {
        $dir = (string) config('paths.logs');
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $context = self::sanitize($context);
        $context['ip'] = $_SERVER['REMOTE_ADDR'] ?? 'cli';
        $context['uri'] = $_SERVER['REQUEST_URI'] ?? 'cli';
        if (!empty($_SESSION['user']['id'])) {
            $context['user_id'] = $_SESSION['user']['id'];
        }

        $line = sprintf(
            "[%s] %s: %s %s\n",
            date('Y-m-d H:i:s'),
            strtoupper($level),
            $message,
            json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );

        $handle = @fopen($dir . '/app.log', 'a');
        if ($handle === false) {
            return; // Nuk ndërpresim faqen për shkak të logut.
        }
        if (flock($handle, LOCK_EX)) {
            fwrite($handle, $line);
            fflush($handle);
            flock($handle, LOCK_UN);
        }
        fclose($handle);
    }

    /** Heq çelësat e ndjeshëm nga konteksti. */
    public static function sanitize(array $context): array
    {
        foreach ($context as $key => $value) {
            foreach (self::SENSITIVE_KEYS as $sensitive) {
                if (stripos((string) $key, $sensitive) !== false) {
                    $context[$key] = '***';
                    continue 2;
                }
            }
            if (is_array($value)) {
                $context[$key] = self::sanitize($value);
            }
        }
        return $context;
    }

    /* ---------------- Leximi ---------------- */

    /**
     * Lexon log-un me fopen/fgets. Mban vetëm rreshtat e fundit (buffer rrotullues).
     * "total" numëron rreshtat që përputhen me filtrat; "errors" numëron gabimet në të gjithë skedarin.
     *
     * @return array{lines: array<int,array{data:string,niveli:string,mesazhi:string,koha:string}>, total: int, size: int, errors: int}
     */
    public static function read(int $maxLines = 200, ?string $level = null, ?string $search = null): array
    {
        $file = config('paths.logs') . '/app.log';
        $result = ['lines' => [], 'total' => 0, 'size' => 0, 'errors' => 0];
        if (!is_readable($file)) {
            return $result;
        }
        $result['size'] = (int) filesize($file);

        $handle = fopen($file, 'r');
        if ($handle === false) {
            return $result;
        }
        $buffer = [];
        try {
            while (($line = fgets($handle)) !== false) {
                $line = rtrim($line, "\r\n");
                if ($line === '') {
                    continue;
                }
                if (str_contains($line, '] ERROR:')) {
                    $result['errors']++;
                }
                if ($level !== null && $level !== '' && !str_contains($line, '] ' . strtoupper($level) . ':')) {
                    continue;
                }
                if ($search !== null && $search !== '' && mb_stripos($line, $search) === false) {
                    continue;
                }
                $result['total']++;
                $buffer[] = self::parseLine($line);
                if (count($buffer) > $maxLines) {
                    array_shift($buffer);
                }
            }
        } finally {
            fclose($handle);
        }
        $result['lines'] = array_reverse($buffer);
        return $result;
    }

    /** Ndan një rresht "[koha] NIVELI: mesazhi" në pjesë. */
    private static function parseLine(string $line): array
    {
        if (preg_match('/^\[(.+?)\] (\w+): (.*)$/u', $line, $m)) {
            return ['data' => $m[1], 'niveli' => strtolower($m[2]), 'mesazhi' => $m[3], 'koha' => $m[1]];
        }
        return ['data' => '', 'niveli' => 'info', 'mesazhi' => $line, 'koha' => ''];
    }
}
