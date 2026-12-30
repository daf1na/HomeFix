<?php
declare(strict_types=1);

/**
 * HOMEFIX - Cilësimet e platformës që ndryshohen nga administratori (kontakti publik dhe rrjetet sociale).
 * Ruhen në storage/settings.json (file_put_contents me LOCK_EX) dhe lexohen me file_get_contents.
 * Dosja storage/ është e bllokuar nga uebi, pra skedari nuk është i aksesueshëm publikisht.
 */
final class Settings
{
    /** Vlerat e lexuara gjatë kësaj kërkese. */
    private static ?array $cache = null;

    /** Vlerat e paracaktuara kur nuk ka ende konfigurim të ruajtur. */
    public static function defaults(): array
    {
        return [
            'adresa'    => 'Rr. Agim Ramadani, Prishtinë',
            'telefoni'  => '+383 38 200 300',
            'email'     => 'info@homefix.al',
            'orari'     => 'E hënë – E shtunë, 08:00 – 18:00',
            'facebook'  => 'https://www.facebook.com/',
            'instagram' => 'https://www.instagram.com/',
            'linkedin'  => 'https://www.linkedin.com/',
            'youtube'   => 'https://www.youtube.com/',
        ];
    }

    /** Rruga e skedarit JSON. */
    private static function file(): string
    {
        return (string) config('paths.storage') . '/settings.json';
    }

    /** Të gjitha cilësimet (të paracaktuarat + ato të ruajturat). */
    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        $values = self::defaults();
        $file = self::file();
        if (is_readable($file)) {
            $json = file_get_contents($file);
            $stored = $json !== false ? json_decode($json, true) : null;
            if (is_array($stored)) {
                foreach (array_keys($values) as $key) {
                    if (isset($stored[$key]) && is_string($stored[$key])) {
                        $values[$key] = $stored[$key];
                    }
                }
            }
        }
        return self::$cache = $values;
    }

    /** Vlera e një cilësimi. */
    public static function get(string $key, string $default = ''): string
    {
        return self::all()[$key] ?? $default;
    }

    /** Numri i telefonit i pastruar për lidhjen tel: (vetëm shifra dhe +). */
    public static function phoneHref(): string
    {
        return 'tel:' . preg_replace('/[^0-9+]/', '', self::get('telefoni'));
    }

    /** Ruan cilësimet në mënyrë atomike (skedar i përkohshëm + rename). */
    public static function save(array $input): void
    {
        $data = self::defaults();
        foreach (array_keys($data) as $key) {
            $data[$key] = isset($input[$key]) ? trim((string) $input[$key]) : '';
        }
        $file = self::file();
        $dir = dirname($file);
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new AppException(t('Dosja e ruajtjes nuk mund të krijohet. Kontrolloni lejet e dosjes storage/.'));
        }
        $tmp = $file . '.tmp';
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        if ($json === false || @file_put_contents($tmp, $json, LOCK_EX) === false) {
            throw new AppException(t('Cilësimet nuk u ruajtën. Kontrolloni lejet e shkrimit në dosjen storage/.'));
        }
        if (!@rename($tmp, $file)) {
            @unlink($tmp);
            throw new AppException(t('Cilësimet nuk u ruajtën. Provoni përsëri.'));
        }
        self::$cache = null;
        Logger::info('Cilësimet e platformës u përditësuan');
    }

    /** Rikthen vlerat e paracaktuara duke fshirë skedarin e ruajtur. */
    public static function reset(): void
    {
        $file = self::file();
        if (is_file($file) && !@unlink($file)) {
            throw new AppException(t('Vlerat e paracaktuara nuk u rikthyen. Kontrolloni lejet e dosjes storage/.'));
        }
        self::$cache = null;
        Logger::info('Cilësimet e platformës u rikthyen te vlerat e paracaktuara');
    }

    /** Skedari ekziston, pra janë ndryshuar vlerat e paracaktuara. */
    public static function isCustomized(): bool
    {
        return is_file(self::file());
    }
}
