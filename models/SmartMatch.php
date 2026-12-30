<?php
declare(strict_types=1);

/**
 * HOMEFIX - SmartMatch: sistem rekomandimi me rregulla (rule-based) në PHP.
 *
 * Hapat:
 *  1) Analiza e përshkrimit (shqip ose anglisht): identifikon kategorinë dhe qytetin (fjalë kyçe + normalizim).
 *  2) Kërkimi i mjeshtrave përmes procedurës sp_kerko_mjeshtra.
 *  3) Pikësimi me peshë: vlerësimi, çmimi, përvoja, disponueshmëria, verifikimi, qyteti.
 *  4) Renditja dhe shpjegimi i arsyeve për secilin rezultat.
 *
 * Gati për AI: setAnalyzer() mund të zëvendësojë analizën me rregulla me një API të jashtme.
 */
final class SmartMatch
{
    /* ---------------- Rregullat dhe peshat ---------------- */

    /** Fjalët kyçe me peshë për çdo kategori (normalizohen pa ë/ç, shkronja të vogla). */
    private const KEYWORDS = [
        'hidraulik'          => ['hidraulik' => 3, 'hidraul' => 2, 'rrjedhj' => 2, 'rrjedh' => 2, 'ujit' => 2, 'uji' => 2, 'uje' => 2, 'tubacion' => 2, 'lavaman' => 2, 'kanalizim' => 2, 'rubinet' => 2, 'sifon' => 2, 'bojler' => 2, 'wc' => 2, 'dush' => 1, 'banj' => 1, 'plumb' => 3, 'leak' => 2, 'pipe' => 2, 'water' => 2, 'drain' => 2, 'faucet' => 2, 'toilet' => 2, 'sink' => 2, 'boiler' => 2, 'shower' => 1, 'bathroom' => 1],
        'elektricist'        => ['elektricist' => 3, 'elektrik' => 2, 'priz' => 2, 'sigures' => 2, 'kabllo' => 2, 'celes' => 2, 'panel' => 2, 'llamb' => 2, 'ndricim' => 2, 'rrym' => 2, 'led' => 2, 'drit' => 1, 'electric' => 3, 'socket' => 2, 'outlet' => 2, 'wiring' => 2, 'wire' => 2, 'fuse' => 2, 'breaker' => 2, 'switch' => 2, 'lighting' => 2, 'lamp' => 2, 'bulb' => 2, 'power' => 1],
        'piktor'             => ['piktor' => 3, 'lyerj' => 2, 'lyej' => 2, 'lyer' => 2, 'boje' => 2, 'boja' => 2, 'ngjyros' => 2, 'fasad' => 2, 'painter' => 3, 'paint' => 3, 'facade' => 2, 'colour' => 1, 'color' => 1],
        'murator'            => ['murator' => 3, 'suvat' => 2, 'pllak' => 2, 'carje' => 2, 'tulla' => 2, 'beton' => 2, 'muratur' => 2, 'mur' => 1, 'mason' => 3, 'plaster' => 2, 'tile' => 2, 'tiling' => 2, 'brick' => 2, 'concrete' => 2, 'crack' => 2, 'wall' => 1],
        'klimatizimi'        => ['klimatiz' => 3, 'kondicioner' => 3, 'kondicion' => 2, 'inverter' => 2, 'ftoh' => 2, 'ngrohj' => 2, 'freon' => 2, 'gaz' => 1, 'klima' => 2, 'air condition' => 3, 'air-condition' => 3, 'hvac' => 3, 'cooling' => 2, 'heating' => 2, 'heat pump' => 2, 'refrigerant' => 2],
        'montues-mobiliesh'  => ['montues' => 3, 'mobili' => 2, 'mobilj' => 2, 'garderob' => 2, 'dollap' => 2, 'ikea' => 2, 'krevat' => 2, 'tavolin' => 2, 'komod' => 2, 'raft' => 2, 'furniture' => 3, 'assembl' => 2, 'wardrobe' => 2, 'closet' => 2, 'cabinet' => 2, 'shelf' => 2, 'shelves' => 2, 'desk' => 1],
        'marangoz'           => ['marangoz' => 3, 'zdrukthtar' => 3, 'druri' => 2, 'drure' => 2, 'dyer' => 2, 'deres' => 2, 'deren' => 2, 'dritare' => 2, 'mentesh' => 2, 'parket' => 2, 'carpent' => 3, 'joiner' => 3, 'wood' => 2, 'door' => 2, 'window' => 2, 'hinge' => 2, 'parquet' => 2, 'floorboard' => 2],
        'renovime'           => ['renovim' => 3, 'renovo' => 3, 'rinovim' => 3, 'rinovo' => 3, 'rikonstruk' => 2, 'renovat' => 3, 'remodel' => 3, 'refurbish' => 3, 'makeover' => 2],
        'pastrim'            => ['pastrim' => 3, 'pastrues' => 3, 'pastro' => 2, 'dezinfekt' => 2, 'pluhur' => 2, 'larje' => 1, 'clean' => 3, 'disinfect' => 2, 'dust' => 2, 'wash' => 1],
    ];

    /** Qytetet dhe alias-et e tyre (normalizuar). */
    private const CITIES = [
        'Prishtinë' => ['prishtin', 'pristin'],
        'Prizren'   => ['prizren'],
        'Gjakovë'   => ['gjakov'],
        'Pejë'      => ['peje', 'peja', 'pejes'],
        'Ferizaj'   => ['ferizaj'],
        'Gjilan'    => ['gjilan'],
        'Mitrovicë' => ['mitrovic'],
        'Tiranë'    => ['tiran'],
        'Durrës'    => ['durres', 'durrs'],
        'Shkodër'   => ['shkod'],
        'Vlorë'     => ['vlor'],
    ];

    /** Peshat e kriterit (shuma = 100). */
    private const WEIGHTS = [
        'vleresim'      => 30,
        'cmim'          => 20,
        'pervoja'       => 15,
        'disponueshem'  => 15,
        'verifikuar'    => 10,
        'qyteti'        => 10,
    ];

    /* ---------------- Analiza e tekstit ---------------- */

    /** Hook për AI të jashtme: fn(string $text): array{kategoria_slug?:string, qyteti?:string} */
    private static $externalAnalyzer = null;

    /** Vendos (ose heq me null) analizuesin e jashtëm që zëvendëson rregullat. */
    public static function setAnalyzer(?callable $analyzer): void
    {
        self::$externalAnalyzer = $analyzer;
    }

    /** Shkronja të vogla pa ë/ç, që krahasimi të mos varet nga shkrimi. */
    public static function normalize(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');
        return strtr($text, ['ë' => 'e', 'ç' => 'c', 'Ë' => 'e', 'Ç' => 'c']);
    }

    /** Analiza e përshkrimit: kategoria + qyteti. */
    public static function analyze(string $text): array
    {
        if (self::$externalAnalyzer !== null) {
            // Analizuesi i jashtëm, nëse është vendosur
            $external = (self::$externalAnalyzer)($text);
            $slug = $external['kategoria_slug'] ?? null;
            return [
                'kategoria' => $slug ? Craftsmen::categoryBySlug($slug) : null,
                'qyteti' => $external['qyteti'] ?? null,
                'pikët' => [],
                'burimi' => 'AI e jashtme', // përkthehet në pamje me t()
            ];
        }

        // Kategoria: mblidhen peshat e fjalëve kyçe që gjenden në tekst; fiton shuma më e madhe
        $norm = self::normalize($text);
        $scores = [];
        $matched = [];
        foreach (self::KEYWORDS as $slug => $words) {
            foreach ($words as $word => $weight) {
                $needle = self::normalize((string) $word);
                if ($needle !== '' && str_contains($norm, $needle)) {
                    $scores[$slug] = ($scores[$slug] ?? 0) + (int) $weight;
                    $matched[] = (string) $word;
                }
            }
        }
        arsort($scores);
        $bestSlug = $scores === [] ? null : array_key_first($scores);

        // Qyteti: alias-i i parë që gjendet në tekst
        $city = null;
        foreach (self::CITIES as $name => $aliases) {
            foreach ($aliases as $alias) {
                if (str_contains($norm, $alias)) {
                    $city = $name;
                    break 2;
                }
            }
        }

        return [
            'kategoria' => $bestSlug ? Craftsmen::categoryBySlug($bestSlug) : null,
            'qyteti'    => $city,
            'pikët'     => $scores,
            'fjalët'    => array_values(array_unique($matched)),
            'burimi'    => 'Rregulla (PHP)', // përkthehet në pamje me t()
        ];
    }

    /* ---------------- Kërkimi dhe renditja ---------------- */

    /**
     * Ekzekuton SmartMatch: analizë + kërkim + renditje.
     *
     * @return array{analysis: array, results: array, qyteti: ?string, fallback: bool}
     */
    public static function run(string $text, ?string $qytetiOverride = null): array
    {
        $analysis = self::analyze($text);
        $city = $qytetiOverride ?: $analysis['qyteti'];
        $categoryId = $analysis['kategoria']['ID_Kategoria'] ?? 0;

        // Kandidatët; nëse në qytet nuk ka asnjë, kërkohet pa filtrin e qytetit (fallback)
        $filters = ['kategoria' => $categoryId, 'qyteti' => $city, 'renditja' => ''];
        $candidates = Craftsmen::search($filters, 1, 40)['rows'];
        $fallback = false;
        if ($candidates === [] && $city) {
            $candidates = Craftsmen::search(['kategoria' => $categoryId], 1, 40)['rows'];
            $fallback = true;
        }
        if ($candidates === []) {
            return ['analysis' => $analysis, 'results' => [], 'qyteti' => $city, 'fallback' => false];
        }

        // Kufijtë e çmimit, për ta krahasuar secilin mjeshtër me të tjerët
        $prices = array_filter(array_map(static fn(array $c): float => (float) $c['CmimiNisjes'], $candidates));
        $minP = $prices ? min($prices) : 0.0;
        $maxP = $prices ? max($prices) : 0.0;

        $results = [];
        foreach ($candidates as $c) {
            $parts = [];
            $reasons = [];

            // Vlerësimi: 5 yje = 100 pikë
            $rating = (float) $c['VleresimiMesatar'];
            $parts['vleresim'] = $rating / 5 * 100;
            if ($rating >= 4.5) {
                $reasons[] = t('Vlerësim shumë i lartë ({rating} / 5)', ['rating' => decimal($rating)]);
            } elseif ($rating >= 4) {
                $reasons[] = t('Vlerësim i mirë ({rating} / 5)', ['rating' => decimal($rating)]);
            }

            // Çmimi: më i ulëti = 100, më i larti = 0; pa çmim = 50
            $price = (float) $c['CmimiNisjes'];
            $span = max($maxP - $minP, 1.0);
            $parts['cmim'] = $price > 0 ? (1 - ($price - $minP) / $span) * 100 : 50;
            if ($price > 0 && $price <= $minP + $span * 0.25) {
                $reasons[] = t('Çmim i konkurrueshëm (nga {price})', ['price' => money($price)]);
            }

            // Përvoja: 15 vite ose më shumë = 100
            $years = (int) $c['PervojaVite'];
            $parts['pervoja'] = min($years, 15) / 15 * 100;
            if ($years >= 10) {
                $reasons[] = t('Përvojë e gjatë ({n} vite)', ['n' => $years]);
            }

            // Disponueshmëria: 100 nëse ka orar pune, përndryshe 0
            $parts['disponueshem'] = !empty($c['EshteDisponueshem']) ? 100 : 0;
            if (!empty($c['EshteDisponueshem'])) {
                $reasons[] = t('Ka orar pune të disponueshëm');
            }

            // Verifikimi: 100 i verifikuar, 40 i paverifikuar
            $parts['verifikuar'] = !empty($c['Verifikuar']) ? 100 : 40;
            if (!empty($c['Verifikuar'])) {
                $reasons[] = t('Mjeshtër i verifikuar');
            }

            // Qyteti: 100 i njëjti, 40 tjetër, 70 kur qyteti nuk dihet
            $parts['qyteti'] = ($city && $c['Qyteti'] === $city) ? 100 : ($city ? 40 : 70);
            if ($city && $c['Qyteti'] === $city) {
                $reasons[] = t('Ndodhet në {city}', ['city' => $city]);
            }

            // Shuma e peshuar (0–100)
            $total = 0.0;
            foreach (self::WEIGHTS as $key => $weight) {
                $total += ($parts[$key] ?? 0) * $weight;
            }
            $score = round($total / array_sum(self::WEIGHTS), 1);

            $results[] = $c + ['Pikët' => $score, 'Arsyet' => $reasons, 'Detajet' => $parts];
        }

        // 6 mjeshtrat me më shumë pikë
        usort($results, static fn(array $a, array $b): int => $b['Pikët'] <=> $a['Pikët']);

        return ['analysis' => $analysis, 'results' => array_slice($results, 0, 6), 'qyteti' => $city, 'fallback' => $fallback];
    }
}
