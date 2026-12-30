<?php
declare(strict_types=1);

/**
 * HOMEFIX - Logjika e mjeshtrave: kërkimi (procedura), profili, shërbimet, disponueshmëria,
 * galeria, vlerësimet, regjistrimi i mjeshtrit dhe statistikat.
 */
final class Craftsmen
{
    /* ---------------- Kategoritë dhe katalogu ---------------- */

    /** Kategoritë aktive (ose të gjitha), të renditura sipas rendit kryesor. */
    public static function categories(bool $onlyActive = true): array
    {
        return Database::query('SELECT * FROM Kategorite' . ($onlyActive ? ' WHERE Aktive = 1' : '') . ' ORDER BY ID_Kategoria ASC');
    }

    /** Kategoria sipas slug-ut, ose null. */
    public static function categoryBySlug(string $slug): ?array
    {
        return Database::one('SELECT * FROM Kategorite WHERE Slug = ? LIMIT 1', [$slug]);
    }

    /** Të gjitha shërbimet aktive të mjeshtrave të aprovuar (për faqen sherbimet.php). */
    public static function publicServices(?int $categoryId = null): array
    {
        $sql = "SELECT s.*, k.Emri AS Kategoria, k.Slug AS KategoriaSlug, k.Ikona,
                       m.ID_Mjeshtri, m.Profesioni, m.Verifikuar, m.VleresimiMesatar,
                       CONCAT(u.Emri, ' ', u.Mbiemri) AS Mjeshtri, u.Qyteti
                FROM Sherbimet s
                JOIN Kategorite k ON k.ID_Kategoria = s.ID_Kategoria
                JOIN Mjeshtrit m ON m.ID_Mjeshtri = s.ID_Mjeshtri
                JOIN Perdoruesit u ON u.ID_Perdoruesi = m.ID_Perdoruesi
                WHERE s.Aktiv = 1 AND k.Aktive = 1 AND m.StatusiAprovimit = 'aprovuar' AND u.Statusi = 'aktiv'";
        $params = [];
        if ($categoryId !== null && $categoryId > 0) {
            $sql .= ' AND s.ID_Kategoria = ?';
            $params[] = $categoryId;
        }
        return Database::query($sql . ' ORDER BY k.ID_Kategoria, s.Cmimi ASC', $params);
    }

    /** Qytetet ku ka mjeshtra të aprovuar (për dropdown-in). */
    public static function cities(): array
    {
        $rows = Database::query(
            "SELECT DISTINCT u.Qyteti FROM Perdoruesit u JOIN Mjeshtrit m ON m.ID_Perdoruesi = u.ID_Perdoruesi
             WHERE m.StatusiAprovimit = 'aprovuar' AND u.Qyteti IS NOT NULL ORDER BY u.Qyteti"
        );
        return array_column($rows, 'Qyteti');
    }

    /* ---------------- Kërkimi ---------------- */

    /**
     * Kërkimi me filtra të kombinuara, renditje dhe paginim (procedurat sp_kerko_mjeshtra / sp_numero_mjeshtra).
     *
     * @param array $f çelësat: q, kategoria, qyteti, cmim_min, cmim_max, vleresim_min, pervoja_min, disponueshem, verifikuar, renditja
     * @return array{rows: array, total: int, pages: int, page: int}
     */
    public static function search(array $f, int $page = 1, ?int $perPage = null): array
    {
        $perPage = $perPage ?? (int) config('pagination.per_page', 6);
        // Filtrat në rendin e parametrave të procedurave; të njëjtët për numërimin dhe për kërkimin
        $base = [
            self::nullIfEmpty($f['q'] ?? null),
            (int) ($f['kategoria'] ?? 0),
            self::nullIfEmpty($f['qyteti'] ?? null),
            self::numOrNull($f['cmim_min'] ?? null),
            self::numOrNull($f['cmim_max'] ?? null),
            self::numOrNull($f['vleresim_min'] ?? null) ?? 0,
            (int) ($f['pervoja_min'] ?? 0),
            !empty($f['disponueshem']) ? 1 : 0,
            !empty($f['verifikuar']) ? 1 : 0,
        ];

        $total = (int) (Database::call('sp_numero_mjeshtra', $base)[0]['Totali'] ?? 0);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $pages);
        $offset = ($page - 1) * $perPage;

        $rows = Database::call('sp_kerko_mjeshtra', array_merge($base, [
            (string) ($f['renditja'] ?? ''),
            $offset,
            $perPage,
        ]));

        return ['rows' => $rows, 'total' => $total, 'pages' => $pages, 'page' => $page];
    }

    /** Mjeshtrat më të vlerësuar për ballinën. */
    public static function recommended(int $limit = 6): array
    {
        return self::search(['renditja' => 'vleresim', 'verifikuar' => 1], 1, $limit)['rows'];
    }

    /* ---------------- Profili ---------------- */

    /** Profili publik i mjeshtrit (vetëm i aprovuar) ose i çdo mjeshtri (për dashboard). */
    public static function profile(int $id, bool $publicOnly = true): ?array
    {
        $sql = self::profileSql() . ' WHERE m.ID_Mjeshtri = ?' . ($publicOnly ? " AND m.StatusiAprovimit = 'aprovuar'" : '') . ' LIMIT 1';
        return Database::one($sql, [$id]);
    }

    /** Profili profesional sipas ID-së së përdoruesit, ose null. */
    public static function profileByUserId(int $userId): ?array
    {
        return Database::one(self::profileSql() . ' WHERE m.ID_Perdoruesi = ? LIMIT 1', [$userId]);
    }

    /** SELECT-i bazë: mjeshtri me llogarinë, kategorinë, çmimin fillestar dhe numrat përmbledhës. */
    private static function profileSql(): string
    {
        return "SELECT m.*, u.Emri, u.Mbiemri, CONCAT(u.Emri, ' ', u.Mbiemri) AS EmriPlote, u.Email, u.Telefoni, u.Qyteti,
                       u.ID_Perdoruesi AS UserId, u.Avatari, k.ID_Kategoria, k.Emri AS Kategoria, k.Slug AS KategoriaSlug,
                       (SELECT COUNT(*) FROM Rezervimet r WHERE r.ID_Mjeshtri = m.ID_Mjeshtri AND r.Statusi = 'Përfunduar') AS PunePerfunduara,
                       (SELECT MIN(s.Cmimi) FROM Sherbimet s WHERE s.ID_Mjeshtri = m.ID_Mjeshtri AND s.Aktiv = 1) AS CmimiNisjes,
                       (SELECT COUNT(*) FROM TePreferuarit tp WHERE tp.ID_Mjeshtri = m.ID_Mjeshtri) AS Preferime
                FROM Mjeshtrit m
                JOIN Perdoruesit u ON u.ID_Perdoruesi = m.ID_Perdoruesi
                JOIN Kategorite k ON k.ID_Kategoria = m.ID_Kategoria";
    }

    /** Regjistron mjeshtrin e ri: përdorues + profil mjeshtri (në transaksion). */
    public static function register(array $d, ?string $fotoPath, ?string $portofoliPath): int
    {
        return (int) Database::transaction(static function (PDO $pdo) use ($d, $fotoPath, $portofoliPath): int {
            $stmt = $pdo->prepare(
                // 1) Llogaria e përdoruesit (roli 2 = mjeshtër)
                'INSERT INTO Perdoruesit (ID_Roli, Emri, Mbiemri, Email, Telefoni, Fjalekalimi, Qyteti) VALUES (2, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $d['emri'], $d['mbiemri'], mb_strtolower($d['email']), $d['telefoni'],
                password_hash($d['fjalekalimi'], PASSWORD_DEFAULT), $d['qyteti'],
            ]);
            $userId = (int) $pdo->lastInsertId();

            $stmt = $pdo->prepare(
                // 2) Profili profesional, në pritje të aprovimit
                'INSERT INTO Mjeshtrit (ID_Perdoruesi, ID_Kategoria, Profesioni, Biografia, PervojaVite, Adresa, Foto, Cover, Verifikuar, StatusiAprovimit)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, \'pritje\')'
            );
            $stmt->execute([
                $userId, $d['kategoria'], $d['profesioni'], $d['biografia'], $d['pervoja'], $d['adresa'],
                $fotoPath, $portofoliPath,
            ]);
            $craftsmanId = (int) $pdo->lastInsertId();

            $stmt = $pdo->prepare(
                // 3) Shërbimi kryesor
                'INSERT INTO Sherbimet (ID_Mjeshtri, ID_Kategoria, Titulli, Pershkrimi, Cmimi, KohezgjatjaOre) VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$craftsmanId, $d['kategoria'], $d['sherbimi_titulli'], 'Shërbim i ofruar nga ' . $d['profesioni'], $d['cmimi'], 1.0]);

            // 4) Fotoja e parë e portofolit, nëse u ngarkua
            if ($portofoliPath) {
                $pdo->prepare('INSERT INTO Galeria (ID_Mjeshtri, Titulli, Pershkrimi, Skedari) VALUES (?, ?, ?, ?)')
                    ->execute([$craftsmanId, 'Punë e kryer', 'Pamje nga puna e mëparshme.', $portofoliPath]);
            }
            return $craftsmanId;
        });
    }

    /** Përditëson të dhënat e profilit (përdoruesi + mjeshtri) në transaksion. */
    public static function saveProfile(int $userId, int $craftsmanId, array $d): void
    {
        Database::transaction(static function (PDO $pdo) use ($userId, $craftsmanId, $d): void {
            $pdo->prepare('UPDATE Perdoruesit SET Emri = ?, Mbiemri = ?, Telefoni = ?, Qyteti = ? WHERE ID_Perdoruesi = ?')
                ->execute([$d['emri'], $d['mbiemri'], $d['telefoni'], $d['qyteti'], $userId]);
            $pdo->prepare('UPDATE Mjeshtrit SET ID_Kategoria = ?, Profesioni = ?, Biografia = ?, PervojaVite = ?, Adresa = ? WHERE ID_Mjeshtri = ?')
                ->execute([$d['kategoria'], $d['profesioni'], $d['biografia'], $d['pervoja'], $d['adresa'], $craftsmanId]);
        });
    }

    /**
     * Vendos foton e profilit ($column = Foto) ose kopertinën (Cover) dhe kthen rrugën e së vjetrës.
     * Fotoja e profilit kopjohet edhe te avatari i llogarisë.
     */
    public static function setImage(int $craftsmanId, string $column, string $path): ?string
    {
        if (!in_array($column, ['Foto', 'Cover'], true)) {
            throw new AppException(t('Fusha e imazhit nuk është e vlefshme.'));
        }
        $old = Database::value("SELECT $column FROM Mjeshtrit WHERE ID_Mjeshtri = ?", [$craftsmanId]);
        Database::execute("UPDATE Mjeshtrit SET $column = ? WHERE ID_Mjeshtri = ?", [$path, $craftsmanId]);
        if ($column === 'Foto') {
            Database::execute(
                'UPDATE Perdoruesit u JOIN Mjeshtrit m ON m.ID_Perdoruesi = u.ID_Perdoruesi SET u.Avatari = ? WHERE m.ID_Mjeshtri = ?',
                [$path, $craftsmanId]
            );
        }
        return $old ? (string) $old : null;
    }

    /** Kthen emrin e mjeshtrit (për njoftime). */
    public static function displayName(int $craftsmanId): string
    {
        $row = Database::one(
            'SELECT CONCAT(u.Emri, " ", u.Mbiemri) AS Emri FROM Mjeshtrit m JOIN Perdoruesit u ON u.ID_Perdoruesi = m.ID_Perdoruesi WHERE m.ID_Mjeshtri = ?',
            [$craftsmanId]
        );
        return (string) ($row['Emri'] ?? 'Mjeshtër');
    }

    /* ---------------- Shërbimet ---------------- */

    /** Shërbimet e mjeshtrit sipas çmimit; $onlyActive = false i kthen edhe joaktivet. */
    public static function services(int $mjeshtriId, bool $onlyActive = true): array
    {
        return Database::query(
            'SELECT s.*, k.Emri AS Kategoria FROM Sherbimet s JOIN Kategorite k ON k.ID_Kategoria = s.ID_Kategoria
             WHERE s.ID_Mjeshtri = ?' . ($onlyActive ? ' AND s.Aktiv = 1' : '') . ' ORDER BY s.Cmimi',
            [$mjeshtriId]
        );
    }

    /** Një shërbim sipas ID-së, ose null. */
    public static function service(int $serviceId): ?array
    {
        return Database::one('SELECT * FROM Sherbimet WHERE ID_Sherbimi = ? LIMIT 1', [$serviceId]);
    }

    /** Krijon ose përditëson një shërbim me kontroll pronësie. */
    public static function saveService(int $craftsmanId, array $d, ?int $serviceId): void
    {
        if ($serviceId) {
            $owned = Database::value('SELECT COUNT(*) FROM Sherbimet WHERE ID_Sherbimi = ? AND ID_Mjeshtri = ?', [$serviceId, $craftsmanId]);
            if (!$owned) {
                throw new AppException(t('Ky shërbim nuk ju takon.'));
            }
            Database::execute(
                'UPDATE Sherbimet SET ID_Kategoria = ?, Titulli = ?, Pershkrimi = ?, Cmimi = ?, KohezgjatjaOre = ?, Aktiv = ?
                 WHERE ID_Sherbimi = ? AND ID_Mjeshtri = ?',
                [$d['kategoria'], $d['titulli'], $d['pershkrimi'], $d['cmimi'], $d['kohezgjatja'], $d['aktiv'], $serviceId, $craftsmanId]
            );
            return;
        }
        Database::insert(
            'INSERT INTO Sherbimet (ID_Mjeshtri, ID_Kategoria, Titulli, Pershkrimi, Cmimi, KohezgjatjaOre, Aktiv) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$craftsmanId, $d['kategoria'], $d['titulli'], $d['pershkrimi'], $d['cmimi'], $d['kohezgjatja'], $d['aktiv']]
        );
    }

    /** Fshin shërbimin nëse nuk ka rezervime; përndryshe e çaktivizon (ruajtja e historikut). */
    public static function deleteService(int $craftsmanId, int $serviceId): string
    {
        $owned = Database::value('SELECT COUNT(*) FROM Sherbimet WHERE ID_Sherbimi = ? AND ID_Mjeshtri = ?', [$serviceId, $craftsmanId]);
        if (!$owned) {
            throw new AppException(t('Ky shërbim nuk ju takon.'));
        }
        $hasBookings = (int) Database::value('SELECT COUNT(*) FROM Rezervimet WHERE ID_Sherbimi = ?', [$serviceId]) > 0;
        if ($hasBookings) {
            Database::execute('UPDATE Sherbimet SET Aktiv = 0 WHERE ID_Sherbimi = ?', [$serviceId]);
            return 'çaktivizuar';
        }
        Database::execute('DELETE FROM Sherbimet WHERE ID_Sherbimi = ? AND ID_Mjeshtri = ?', [$serviceId, $craftsmanId]);
        return 'fshirë';
    }

    /* ---------------- Disponueshmëria ---------------- */

    /** Orari javor i mjeshtrit (DitaJaves: 1 = e hënë ... 7 = e diel). */
    public static function availability(int $mjeshtriId): array
    {
        return Database::query('SELECT * FROM Disponueshmeria WHERE ID_Mjeshtri = ? ORDER BY DitaJaves', [$mjeshtriId]);
    }

    /**
     * Ruan orarin javor. $days: [dita => ['aktive' => bool, 'nga' => 'HH:MM', 'deri' => 'HH:MM']]
     */
    public static function saveAvailability(int $craftsmanId, array $days): void
    {
        Database::transaction(static function (PDO $pdo) use ($craftsmanId, $days): void {
            $stmt = $pdo->prepare(
                'INSERT INTO Disponueshmeria (ID_Mjeshtri, DitaJaves, OraNises, OraMbarimit, Aktive)
                 VALUES (?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE OraNises = VALUES(OraNises), OraMbarimit = VALUES(OraMbarimit), Aktive = VALUES(Aktive)'
            );
            foreach ($days as $dita => $cfg) {
                $stmt->execute([$craftsmanId, (int) $dita, $cfg['nga'] . ':00', $cfg['deri'] . ':00', $cfg['aktive'] ? 1 : 0]);
            }
        });
    }

    /* ---------------- Galeria (portofoli) ---------------- */

    /** Fotot e portofolit, nga më të rejat. */
    public static function gallery(int $mjeshtriId): array
    {
        return Database::query('SELECT * FROM Galeria WHERE ID_Mjeshtri = ? ORDER BY KrijuarMe DESC', [$mjeshtriId]);
    }

    /** Shton një foto në portofol dhe kthen ID-në e saj. */
    public static function addGallery(int $craftsmanId, string $titulli, string $pershkrimi, string $path): int
    {
        return Database::insert(
            'INSERT INTO Galeria (ID_Mjeshtri, Titulli, Pershkrimi, Skedari) VALUES (?, ?, ?, ?)',
            [$craftsmanId, $titulli, $pershkrimi, $path]
        );
    }

    /** Fshin foton nga DB dhe nga disku, me kontroll pronësie. */
    public static function deleteGallery(int $craftsmanId, int $galleryId): void
    {
        $row = Database::one('SELECT Skedari FROM Galeria WHERE ID_Galeria = ? AND ID_Mjeshtri = ?', [$galleryId, $craftsmanId]);
        if ($row === null) {
            throw new AppException(t('Fotoja nuk u gjet ose nuk ju takon.'));
        }
        Database::execute('DELETE FROM Galeria WHERE ID_Galeria = ? AND ID_Mjeshtri = ?', [$galleryId, $craftsmanId]);
        Upload::deleteUpload((string) $row['Skedari']);
    }

    /* ---------------- Vlerësimet dhe statistikat ---------------- */

    /** Vlerësimet e një mjeshtri. */
    public static function reviews(int $mjeshtriId, int $limit = 10): array
    {
        return Database::query(
            "SELECT v.*, CONCAT(u.Emri, ' ', LEFT(u.Mbiemri, 1), '.') AS Klienti, r.Kodi, s.Titulli AS Sherbimi
             FROM Vleresimet v
             JOIN Perdoruesit u ON u.ID_Perdoruesi = v.ID_Klienti
             JOIN Rezervimet r ON r.ID_Rezervimi = v.ID_Rezervimi
             JOIN Sherbimet s ON s.ID_Sherbimi = r.ID_Sherbimi
             WHERE v.ID_Mjeshtri = ? ORDER BY v.KrijuarMe DESC LIMIT " . (int) $limit,
            [$mjeshtriId]
        );
    }

    /** Vlerësimet më të fundit për seksionin e testimonialeve. */
    public static function latestReviews(int $limit = 6): array
    {
        return Database::query(
            "SELECT v.Yjet, v.Komenti, v.KrijuarMe, CONCAT(u.Emri, ' ', LEFT(u.Mbiemri, 1), '.') AS Klienti,
                    m.Profesioni, mu.Emri AS MjeshtriEmri, mu.Mbiemri AS MjeshtriMbiemri, m.ID_Mjeshtri
             FROM Vleresimet v
             JOIN Perdoruesit u ON u.ID_Perdoruesi = v.ID_Klienti
             JOIN Mjeshtrit m ON m.ID_Mjeshtri = v.ID_Mjeshtri
             JOIN Perdoruesit mu ON mu.ID_Perdoruesi = m.ID_Perdoruesi
             WHERE v.Komenti IS NOT NULL AND v.Komenti <> ''
             ORDER BY v.KrijuarMe DESC LIMIT " . (int) $limit
        );
    }

    /** Statistikat dinamike për ballinën (nga DB). */
    public static function platformStats(): array
    {
        return Database::one(
            "SELECT (SELECT COUNT(*) FROM Mjeshtrit WHERE StatusiAprovimit = 'aprovuar') AS Mjeshtra,
                    (SELECT COUNT(*) FROM Perdoruesit WHERE ID_Roli = 1) AS Klienta,
                    (SELECT COUNT(*) FROM Rezervimet WHERE Statusi = 'Përfunduar') AS Perfunduara,
                    (SELECT COALESCE(ROUND(AVG(Yjet), 1), 0) FROM Vleresimet) AS Mesatarja"
        ) ?? ['Mjeshtra' => 0, 'Klienta' => 0, 'Perfunduara' => 0, 'Mesatarja' => 0];
    }

    /**
     * Statistikat e mjeshtrit nga procedura sp_statistikat_mjeshtri (4 grupe rezultatesh).
     */
    public static function stats(int $craftsmanId): array
    {
        $sets = Database::callMulti('sp_statistikat_mjeshtri', [$craftsmanId]);
        return [
            'totali'   => $sets[0][0] ?? ['Totali' => 0, 'NePritje' => 0, 'Pranuara' => 0, 'NeProces' => 0, 'Perfunduara' => 0, 'Refuzuara' => 0, 'Anuluara' => 0, 'TeArdhurat' => 0],
            'mujore'   => $sets[1] ?? [],
            'vleresime' => $sets[2] ?? [],
            'sherbime' => $sets[3] ?? [],
        ];
    }

    /* ---------------- Ndihmës ---------------- */

    /** Teksti bosh kthehet në null (procedurat e lexojnë null si "pa filtër"). */
    private static function nullIfEmpty(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : $value;
        return ($value === null || $value === '') ? null : (string) $value;
    }

    /** Numër pozitiv, ose null kur vlera mungon, nuk është numër ose është 0. */
    private static function numOrNull(mixed $value): ?float
    {
        return (is_numeric($value) && (float) $value > 0) ? (float) $value : null;
    }
}
