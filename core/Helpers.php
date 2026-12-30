<?php
declare(strict_types=1);

/**
 * HOMEFIX - Funksionet ndihmëse, formatimi, validimi i inputeve dhe gabimet.
 */

/** Përjashtim me mesazh të sigurt për përdoruesin (shqip). */
class AppException extends RuntimeException
{
}

/* ---------------- Konfigurimi dhe URL-të ---------------- */

/**
 * Lexon konfigurimin me notacion me pika, p.sh. config('db.host').
 */
function config(string $key, mixed $default = null): mixed
{
    $GLOBALS['HF_CONFIG'] ??= require ROOT_PATH . '/config/config.php';
    $value = $GLOBALS['HF_CONFIG'];
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

/** Ndërton URL relative me document root-in publik (funksionon në XAMPP dhe nën-direktori). */
function url(string $path = ''): string
{
    static $base = null;
    if ($base === null) {
        $docRoot = str_replace('\\', '/', rtrim((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''), '/'));
        $root = str_replace('\\', '/', PUBLIC_PATH);
        $base = ($docRoot !== '' && str_starts_with($root, $docRoot)) ? substr($root, strlen($docRoot)) : '';
    }
    return $base . '/' . ltrim($path, '/');
}

/* ---------------- Dalja, ridrejtimi dhe mesazhet flash ---------------- */

/** Escape për daljen HTML (ndalon XSS). */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Ridrejtim i sigurt dhe ndalim i ekzekutimit. */
function redirect(string $path): never
{
    $location = str_starts_with($path, 'http') ? $path : url($path);
    header('Location: ' . $location);
    exit;
}

/** Shton një mesazh të përkohshëm (flash) në sesion. Teksti në shqip përkthehet kur shfaqet. */
function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'msg' => $message];
}

/** Lexon dhe pastron mesazhet flash, të përkthyera në gjuhën aktive. */
function getFlashes(): array
{
    $messages = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    foreach ($messages as &$message) {
        $message['msg'] = td((string) $message['msg']);
    }
    unset($message);
    return $messages;
}

/* ---------------- Përkthimi ---------------- */

/** Përkthen tekstin e ndërfaqes (shqip → gjuha aktive). Shih Language::translate(). */
function t(string $text, array $vars = []): string
{
    return Language::translate($text, $vars);
}

/** Përkthim me shumës: tn(3, '{n} vlerësim', '{n} vlerësime'). */
function tn(int $count, string $singular, string $plural, array $vars = []): string
{
    return Language::translate($count === 1 ? $singular : $plural, ['n' => $count] + $vars);
}

/** Përkthen tekst që vjen nga DB-ja (kategori, shërbime, statuse, njoftime). Shih Language::translateData(). */
function td(?string $text): string
{
    return Language::translateData($text);
}

/* ---------------- Formatimi: numrat, çmimet dhe datat ---------------- */

/** Numër dhjetor sipas gjuhës: 4,8 (shqip) / 4.8 (anglisht). */
function decimal(float|int|string|null $value, int $decimals = 1): string
{
    return Language::isEnglish()
        ? number_format((float) $value, $decimals, '.', ',')
        : number_format((float) $value, $decimals, ',', '.');
}

/** Formaton çmimin: 25,00 € (shqip) / €25.00 (anglisht). */
function money(float|int|string|null $amount): string
{
    return Language::isEnglish() ? '€' . decimal($amount, 2) : decimal($amount, 2) . ' €';
}

/** Emrat e muajve sipas gjuhës aktive. */
function months(): array
{
    return Language::isEnglish()
        ? ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December']
        : ['janar', 'shkurt', 'mars', 'prill', 'maj', 'qershor', 'korrik', 'gusht', 'shtator', 'tetor', 'nëntor', 'dhjetor'];
}

/** Ditët e javës (1 = e hënë) sipas gjuhës aktive. */
function weekdays(): array
{
    return Language::isEnglish()
        ? [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday']
        : [1 => 'E hënë', 2 => 'E martë', 3 => 'E mërkurë', 4 => 'E enjte', 5 => 'E premte', 6 => 'E shtunë', 7 => 'E diel'];
}

/** Data sipas gjuhës, p.sh. 12 maj 2026 / 12 May 2026 (me orë opsionale). */
function formatDate(string $date, bool $withTime = false): string
{
    $dt = new DateTimeImmutable($date);
    $text = $dt->format('j') . ' ' . months()[(int) $dt->format('n') - 1] . ' ' . $dt->format('Y');
    return $withTime ? $text . ', ' . $dt->format('H:i') : $text;
}

/** "para 5 minutash" / "5 minutes ago", ... */
function timeAgo(string $datetime): string
{
    $seconds = time() - (int) strtotime($datetime);
    if ($seconds < 60) {
        return t('tani');
    }
    if ($seconds < 3600) {
        return tn(intdiv($seconds, 60), 'para {n} minute', 'para {n} minutash');
    }
    if ($seconds < 86400) {
        return tn(intdiv($seconds, 3600), 'para {n} ore', 'para {n} orësh');
    }
    if ($seconds < 86400 * 30) {
        return tn(intdiv($seconds, 86400), 'para {n} dite', 'para {n} ditësh');
    }
    return formatDate($datetime);
}

/* ---------------- Pamja: statuset, yjet, qytetet, logoja ---------------- */

/** Klasa CSS për statusin e rezervimit. */
function statusClass(string $status): string
{
    return match ($status) {
        'Në pritje'  => 'hf-badge hf-badge-pending',
        'Pranuar'    => 'hf-badge hf-badge-accepted',
        'Në proces'  => 'hf-badge hf-badge-progress',
        'Përfunduar' => 'hf-badge hf-badge-done',
        'Refuzuar'   => 'hf-badge hf-badge-rejected',
        'Anuluar'    => 'hf-badge hf-badge-cancelled',
        default      => 'hf-badge',
    };
}

/** HTML për yjet e vlerësimit (1–5). */
function renderStars(float $rating): string
{
    $html = '<span class="hf-stars" aria-label="' . e(t('Vlerësimi {rating} nga 5', ['rating' => decimal($rating)])) . '">';
    for ($i = 1; $i <= 5; $i++) {
        if ($rating >= $i - 0.25) {
            $icon = 'bi-star-fill';
        } elseif ($rating >= $i - 0.75) {
            $icon = 'bi-star-half';
        } else {
            $icon = 'bi-star';
        }
        $html .= '<i class="bi ' . $icon . '"></i>';
    }
    return $html . '</span>';
}

/** Lista standarde e qyteteve (Kosovë & Shqipëri). */
function allCities(): array
{
    return ['Prishtinë', 'Prizren', 'Gjakovë', 'Pejë', 'Ferizaj', 'Gjilan', 'Mitrovicë', 'Vushtrri', 'Podujevë', 'Suharekë', 'Rahovec', 'Lipjan', 'Malishevë', 'Drenas', 'Skenderaj', 'Deçan', 'Istog', 'Kamenicë', 'Viti', 'Fushë Kosovë', 'Tiranë', 'Durrës', 'Shkodër', 'Vlorë', 'Elbasan', 'Korçë', 'Fier', 'Berat', 'Gjirokastër', 'Lezhë', 'Pogradec', 'Kukës', 'Kavajë'];
}

/** Logo e HOMEFIX: shtëpi me simbol të imët çelësi riparimi (SVG i brendshëm). */
function logo(bool $light = false): string
{
    $wordColor = $light ? '#FFFFFF' : 'var(--hf-navy)';
    return '<a class="hf-logo" href="' . e(url('index.php')) . '" aria-label="' . e(t('HOMEFIX - Ballina')) . '">'
        . '<span class="hf-logo-mark" aria-hidden="true">'
        . '<svg viewBox="0 0 40 40" width="40" height="40" fill="none">'
        . '<rect width="40" height="40" rx="11" fill="' . ($light ? '#1B998B' : '#153B50') . '"/>'
        . '<path d="M8.5 19.5L20 9.5L31.5 19.5" stroke="' . ($light ? '#FFFFFF' : '#1B998B') . '" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>'
        . '<path d="M12.5 18.2V29.5C12.5 30.05 12.95 30.5 13.5 30.5H26.5C27.05 30.5 27.5 30.05 27.5 29.5V18.2" stroke="#FFFFFF" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"/>'
        . '<path d="M22.8 18.8a2.7 2.7 0 0 0-3.5 3.4l-3.1 3.1a1.1 1.1 0 1 0 1.5 1.5l3.1-3.1a2.7 2.7 0 0 0 3.4-3.5l-1.5 1.5-1.4-1.4 1.5-1.5Z" fill="#F2A65A"/>'
        . '</svg></span>'
        . '<span class="hf-logo-word" style="color:' . $wordColor . '">HOME<b>FIX</b></span></a>';
}

/* ---------------- Leximi i kërkesës ---------------- */

/** Lexon të dhënat e POST me filter_input_array (FILTER_DEFAULT + trim). */
function postData(array $spec): array
{
    $data = filter_input_array(INPUT_POST, $spec) ?: [];
    foreach ($data as $key => $value) {
        if (is_string($value)) {
            $data[$key] = trim($value);
        }
    }
    return $data;
}

/** Lexon një parametër GET të filtruar me filter_input. */
function getParam(string $key, int $filter = FILTER_DEFAULT, mixed $options = null): mixed
{
    $value = filter_input(INPUT_GET, $key, $filter, $options ?? 0);
    return $value ?? null;
}

/* ---------------- Validimi ---------------- */

/**
 * Validimi i formularëve. Etiketat jepen në shqip dhe përkthehen bashkë me mesazhin.
 * Rregullat zinxhirohen dhe për çdo fushë mbahet gabimi i fundit. email(), phone() dhe length() i lejojnë
 * vlerat bosh: përdorni required() kur fusha është e detyrueshme.
 */
final class Validator
{
    /** @var array<string, string> fusha => mesazhi */
    private array $errors = [];

    /** Fusha nuk mund të jetë bosh. */
    public function required(string $field, mixed $value, string $label): self
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            $this->errors[$field] = t('Fusha "{label}" është e detyrueshme.', ['label' => t($label)]);
        }
        return $this;
    }

    /** Format i saktë email-i. */
    public function email(string $field, ?string $value, string $label = 'Email'): self
    {
        if ($value !== null && $value !== '' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            $this->errors[$field] = t('{label} nuk është në format të saktë.', ['label' => t($label)]);
        }
        return $this;
    }

    /** Gjatësia e tekstit mes $min dhe $max karaktereve. */
    public function length(string $field, ?string $value, string $label, int $min, int $max): self
    {
        $len = mb_strlen((string) $value);
        if ($value !== null && $value !== '' && ($len < $min || $len > $max)) {
            $this->errors[$field] = t('"{label}" duhet të ketë midis {min} dhe {max} karaktereve.', ['label' => t($label), 'min' => $min, 'max' => $max]);
        }
        return $this;
    }

    /** Numër telefoni: + opsional, shifra, hapësira, kllapa dhe viza (6–25 karaktere). */
    public function phone(string $field, ?string $value): self
    {
        if ($value !== null && $value !== '' && !preg_match('/^\+?[0-9 ()\-]{6,25}$/', $value)) {
            $this->errors[$field] = t('Numri i telefonit nuk është i vlefshëm.');
        }
        return $this;
    }

    /** Të paktën 8 karaktere, me shkronja dhe numra. */
    public function password(string $field, ?string $value): self
    {
        if ($value === null || strlen($value) < 8) {
            $this->errors[$field] = t('Fjalëkalimi duhet të ketë të paktën 8 karaktere.');
        } elseif (!preg_match('/[A-Za-z]/', $value) || !preg_match('/[0-9]/', $value)) {
            $this->errors[$field] = t('Fjalëkalimi duhet të përmbajë shkronja dhe numra.');
        }
        return $this;
    }

    /** Numër i detyrueshëm mes $min dhe $max. */
    public function number(string $field, mixed $value, string $label, float $min, float $max): self
    {
        if ($value === null || $value === '' || !is_numeric($value) || (float) $value < $min || (float) $value > $max) {
            $this->errors[$field] = t('"{label}" duhet të jetë një numër midis {min} dhe {max}.', ['label' => t($label), 'min' => $min, 'max' => $max]);
        }
        return $this;
    }

    /** Vlera duhet të jetë në listë (krahasim i rreptë, edhe tipi). */
    public function inList(string $field, mixed $value, array $allowed, string $label): self
    {
        if (!in_array($value, $allowed, true)) {
            $this->errors[$field] = t('Zgjedhja për "{label}" nuk është e vlefshme.', ['label' => t($label)]);
        }
        return $this;
    }

    /** Data duhet të jetë në formatin Y-m-d dhe jo në të kaluarën. */
    public function futureDate(string $field, ?string $value, string $label = 'Data'): self
    {
        $date = $value ? DateTimeImmutable::createFromFormat('Y-m-d', $value) : false;
        if ($date === false || $date->format('Y-m-d') !== $value) {
            $this->errors[$field] = t('{label} nuk është në formatin e duhur.', ['label' => t($label)]);
        } elseif ($date < new DateTimeImmutable('today')) {
            $this->errors[$field] = t('{label} nuk mund të jetë në të kaluarën.', ['label' => t($label)]);
        }
        return $this;
    }

    /** Ora në formatin HH:MM (24 orë). */
    public function time(string $field, ?string $value, string $label = 'Ora'): self
    {
        if ($value === null || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $value)) {
            $this->errors[$field] = t('{label} nuk është e vlefshme (format HH:MM).', ['label' => t($label)]);
        }
        return $this;
    }

    /** Rregull i lirë: gabim kur $condition është false. */
    public function custom(string $field, bool $condition, string $message): self
    {
        if (!$condition) {
            $this->errors[$field] = t($message);
        }
        return $this;
    }

    /** A kaluan të gjitha rregullat? */
    public function passes(): bool
    {
        return $this->errors === [];
    }

    /** Të gjitha gabimet sipas fushës. */
    public function errors(): array
    {
        return $this->errors;
    }

    /** Gabimi i parë, ose tekst bosh. */
    public function first(): string
    {
        return $this->errors ? array_values($this->errors)[0] : '';
    }
}

/* ---------------- Gabimet ---------------- */

/** Faqja e gabimit (404 / 403 / 419 / 500). $message jepet i përkthyer nga thirrësi. */
function abortWith(int $code, string $message): never
{
    http_response_code($code);
    $titles = [403 => t('Akses i ndaluar'), 404 => t('Faqja nuk u gjet'), 419 => t('Sesioni ka skaduar'), 500 => t('Gabim i brendshëm')];
    $title = $titles[$code] ?? t('Gabim');
    echo '<!doctype html><html lang="' . e(Language::current()) . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>' . e($title) . ' - HOMEFIX</title>'
        . '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">'
        . '<link href="' . e(url('assets/css/app.css')) . '" rel="stylesheet"></head>'
        . '<body class="hf-error-page"><main class="container py-5 text-center">'
        . '<div class="hf-error-card mx-auto">' . logo() . '<h1 class="mt-4">' . e($code) . ' · ' . e($title) . '</h1>'
        . '<p class="lead text-secondary">' . e($message) . '</p>'
        . '<a class="btn btn-hf-primary btn-lg mt-3" href="' . e(url('index.php')) . '">' . e(t('Kthehu në ballinë')) . '</a>'
        . '</div></main></body></html>';
    exit;
}

/** Trajtuesi global i gabimeve të pakapura. */
final class Helpers
{
    /** Regjistron gabimin në log dhe shfaq faqen 500; detajet teknike vetëm me APP_DEBUG. */
    public static function handleUncaught(Throwable $e): void
    {
        Logger::error('Gabim i paparashikuar: ' . $e->getMessage(), [
            'file' => $e->getFile() . ':' . $e->getLine(),
            'type' => $e::class,
        ]);
        $message = config('app.debug')
            ? t('Gabim teknik: {message}', ['message' => $e->getMessage()])
            : t('Ndodhi një gabim i papritur. Ekipi teknik u njoftua. Ju lutemi provoni përsëri.');
        abortWith(500, $message);
    }
}
