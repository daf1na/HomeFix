<?php
declare(strict_types=1);

/**
 * HOMEFIX - SmartMatch: sistem rekomandimi me rregulla (rule-based) në PHP.
 *
 * Hapat:
 *  1) Analiza e përshkrimit në shqip: identifikon kategorinë dhe qytetin (fjalë kyçe + normalizim).
 *  2) Kërkimi i mjeshtrave përmes procedurës sp_kerko_mjeshtra.
 *  3) Pikësimi me peshë: vlerësimi, çmimi, përvoja, disponueshmëria, verifikimi, qyteti.
 *  4) Renditja dhe shpjegimi i arsyeve për secilin rezultat.
 *
 * Gati për AI: setAnalyzer() mund të zëvendësojë analizën me rregulla me një API të jashtme.
 */
final class SmartMatch
{
    /** Fjalët kyçe me peshë për çdo kategori (normalizohen pa ë/ç, shkronja të vogla). */
    private const KEYWORDS = [
        'hidraulik'          => ['hidraulik' => 3, 'hidraul' => 2, 'rrjedhj' => 2, 'rrjedh' => 2, 'ujit' => 2, 'uji' => 2, 'uje' => 2, 'tubacion' => 2, 'lavaman' => 2, 'kanalizim' => 2, 'rubinet' => 2, 'sifon' => 2, 'bojler' => 2, 'wc' => 2, 'dush' => 1, 'banj' => 1],
        'elektricist'        => ['elektricist' => 3, 'elektrik' => 2, 'priz' => 2, 'sigures' => 2, 'kabllo' => 2, 'celes' => 2, 'panel' => 2, 'llamb' => 2, 'ndricim' => 2, 'rrym' => 2, 'led' => 2, 'drit' => 1],
        'piktor'             => ['piktor' => 3, 'lyerj' => 2, 'lyej' => 2, 'lyer' => 2, 'boje' => 2, 'boja' => 2, 'ngjyros' => 2, 'fasad' => 2],
        'murator'            => ['murator' => 3, 'suvat' => 2, 'pllak' => 2, 'carje' => 2, 'tulla' => 2, 'beton' => 2, 'muratur' => 2, 'mur' => 1],
        'klimatizimi'        => ['klimatiz' => 3, 'kondicioner' => 3, 'kondicion' => 2, 'inverter' => 2, 'ftoh' => 2, 'ngrohj' => 2, 'freon' => 2, 'gaz' => 1, 'klima' => 2],
        'montues-mobiliesh'  => ['montues' => 3, 'mobili' => 2, 'mobilj' => 2, 'garderob' => 2, 'dollap' => 2, 'ikea' => 2, 'krevat' => 2, 'tavolin' => 2, 'komod' => 2, 'raft' => 2],
        'marangoz'           => ['marangoz' => 3, 'zdrukthtar' => 3, 'druri' => 2, 'drure' => 2, 'dyer' => 2, 'deres' => 2, 'deren' => 2, 'dritare' => 2, 'mentesh' => 2, 'parket' => 2],
        'renovime'           => ['renovim' => 3, 'renovo' => 3, 'rinovim' => 3, 'rinovo' => 3, 'rikonstruk' => 2],
        'pastrim'            => ['pastrim' => 3, 'pastrues' => 3, 'pastro' => 2, 'dezinfekt' => 2, 'pluhur' => 2, 'larje' => 1],
    ];

    /** Qytetet dhe alias-et e tyre (normalizuar). */
    private const CITIES = [
        'Prishtinë' => ['prishtin'],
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

    /** Hook për AI të jashtme: fn(string $text): array{kategoria_slug?:string, qyteti?:string} */
    private static $externalAnalyzer = null;

    public static function setAnalyzer(?callable $analyzer): void
    {
        self::$externalAnalyzer = $analyzer;
    }

    public static function normalize(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');
        return strtr($text, ['ë' => 'e', 'ç' => 'c', 'Ë' => 'e', 'Ç' => 'c']);
    }

    /** Analiza e përshkrimit: kategoria + qyteti. */
    public static function analyze(string $text): array
    {
        if (self::$externalAnalyzer !== null) {
            $external = (self::$externalAnalyzer)($text);
            $slug = $external['kategoria_slug'] ?? null;
            return [
                'kategoria' => $slug ? Craftsmen::categoryBySlug($slug) : null,
                'qyteti' => $external['qyteti'] ?? null,
                'pikët' => [],
                'burimi' => 'AI e jashtme',
            ];
        }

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
            'burimi'    => 'Rregulla (PHP)',
        ];
    }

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

        $prices = array_filter(array_map(static fn(array $c): float => (float) $c['CmimiNisjes'], $candidates));
        $minP = $prices ? min($prices) : 0.0;
        $maxP = $prices ? max($prices) : 0.0;

        $results = [];
        foreach ($candidates as $c) {
            $parts = [];
            $reasons = [];

            $rating = (float) $c['VleresimiMesatar'];
            $parts['vleresim'] = $rating / 5 * 100;
            if ($rating >= 4.5) {
                $reasons[] = 'Vlerësim shumë i lartë (' . number_format($rating, 1, ',', '') . ' / 5)';
            } elseif ($rating >= 4) {
                $reasons[] = 'Vlerësim i mirë (' . number_format($rating, 1, ',', '') . ' / 5)';
            }

            $price = (float) $c['CmimiNisjes'];
            $span = max($maxP - $minP, 1.0);
            $parts['cmim'] = $price > 0 ? (1 - ($price - $minP) / $span) * 100 : 50;
            if ($price > 0 && $price <= $minP + $span * 0.25) {
                $reasons[] = 'Çmim i konkurrueshëm (nga ' . money($price) . ')';
            }

            $years = (int) $c['PervojaVite'];
            $parts['pervoja'] = min($years, 15) / 15 * 100;
            if ($years >= 10) {
                $reasons[] = "Përvojë e gjatë ($years vite)";
            }

            $parts['disponueshem'] = !empty($c['EshteDisponueshem']) ? 100 : 0;
            if (!empty($c['EshteDisponueshem'])) {
                $reasons[] = 'Ka orar pune të disponueshëm';
            }

            $parts['verifikuar'] = !empty($c['Verifikuar']) ? 100 : 40;
            if (!empty($c['Verifikuar'])) {
                $reasons[] = 'Mjeshtër i verifikuar';
            }

            $parts['qyteti'] = ($city && $c['Qyteti'] === $city) ? 100 : ($city ? 40 : 70);
            if ($city && $c['Qyteti'] === $city) {
                $reasons[] = 'Ndodhet në ' . $city;
            }

            $total = 0.0;
            foreach (self::WEIGHTS as $key => $weight) {
                $total += ($parts[$key] ?? 0) * $weight;
            }
            $score = round($total / array_sum(self::WEIGHTS), 1);

            $results[] = $c + ['Pikët' => $score, 'Arsyet' => $reasons, 'Detajet' => $parts];
        }

        usort($results, static fn(array $a, array $b): int => $b['Pikët'] <=> $a['Pikët']);

        return ['analysis' => $analysis, 'results' => array_slice($results, 0, 6), 'qyteti' => $city, 'fallback' => $fallback];
    }
}
