<?php
declare(strict_types=1);

/**
 * HOMEFIX - Rezervimet: krijimi (procedurë), statusi (procedurë), vlerësimi, kalendari dhe konfirmimi i skedarit.
 */
final class Bookings
{
    /** Statuset e rezervimit, të njëjta me ENUM-in e kolonës Rezervimet.Statusi. */
    public const STATUSES = ['Në pritje', 'Pranuar', 'Refuzuar', 'Në proces', 'Përfunduar', 'Anuluar'];

    /* ---------------- Krijimi dhe konfirmimi ---------------- */

    /**
     * Krijon rezervimin përmes procedurës sp_krijo_rezervim (OUT parametër),
     * pastaj shkruan skedarin e konfirmimit me fopen/fwrite.
     */
    public static function create(int $klientId, array $d): array
    {
        $id = (int) Database::callWithOut('sp_krijo_rezervim', [
            $klientId,
            (int) $d['mjeshtri'],
            (int) $d['sherbimi'],
            $d['data'],
            $d['ora'] . ':00',
            $d['adresa'],
            $d['qyteti'],
            $d['pershkrimi'],
        ], 'hf_rez');

        $row = self::find($id);
        if ($row === null) {
            throw new AppException(t('Rezervimi nuk u regjistrua. Provoni përsëri.'));
        }
        $file = self::writeConfirmation($row);
        Database::execute('UPDATE Rezervimet SET SkedariKonfirmimit = ? WHERE ID_Rezervimi = ?', [$file, $id]);
        Logger::info('Rezervim i ri u krijua', ['kodi' => $row['Kodi'], 'mjeshtri' => $d['mjeshtri']]);
        return self::find($id) ?? $row;
    }

    /** Shkruan konfirmimin e rezervimit si skedar teksti në storage/bookings. */
    private static function writeConfirmation(array $r): string
    {
        $lines = [
            t('HOMEFIX - KONFIRMIMI I REZERVIMIT'),
            str_repeat('=', 40),
            t('Kodi i rezervimit:') . ' ' . $r['Kodi'],
            t('Data e krijimit:') . ' ' . date('d.m.Y H:i'),
            t('Klienti:') . ' ' . $r['KlientEmri'] . ' ' . $r['KlientMbiemri'],
            t('Mjeshtri:') . ' ' . $r['MjeshtriEmri'] . ' ' . $r['MjeshtriMbiemri'] . ' (' . td($r['Profesioni']) . ')',
            t('Shërbimi:') . ' ' . td($r['Sherbimi']),
            t('Data:') . ' ' . t('{date}, ora {time}', ['date' => formatDate($r['DataRezervimit']), 'time' => substr($r['OraRezervimit'], 0, 5)]),
            t('Adresa:') . ' ' . $r['Adresa'] . ', ' . $r['Qyteti'],
            t('Çmimi:') . ' ' . money($r['Cmimi']),
            t('Statusi:') . ' ' . td($r['Statusi']),
            '',
            t('Përshkrimi i problemit:'),
            (string) $r['Pershkrimi'],
        ];
        $path = 'storage/bookings/konfirmim-' . $r['Kodi'] . '.txt';
        $saved = Upload::writeTextFile($path, implode(PHP_EOL, $lines) . PHP_EOL);
        // Ruan edhe një përmbledhje JSON me file_put_contents() për arkivim
        $metaPath = ROOT_PATH . '/storage/bookings/konfirmim-' . $r['Kodi'] . '.json';
        @file_put_contents($metaPath, json_encode([
            'kodi' => $r['Kodi'], 'data' => $r['DataRezervimit'], 'ora' => substr((string) $r['OraRezervimit'], 0, 5),
            'sherbimi' => $r['Sherbimi'], 'cmimi' => (float) $r['Cmimi'], 'statusi' => $r['Statusi'],
            'gjeneruar_me' => date('c'),
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
        return $saved;
    }

    /** Siguron që skedari i konfirmimit ekziston (e gjeneron edhe për rezervimet fillestare). */
    public static function ensureConfirmation(array $row): string
    {
        $existing = (string) ($row['SkedariKonfirmimit'] ?? '');
        if ($existing !== '' && is_file(ROOT_PATH . '/' . $existing)) {
            return $existing;
        }
        $file = self::writeConfirmation($row);
        Database::execute('UPDATE Rezervimet SET SkedariKonfirmimit = ? WHERE ID_Rezervimi = ?', [$file, (int) $row['ID_Rezervimi']]);
        return $file;
    }

    /* ---------------- Leximi ---------------- */

    /** SELECT-i bazë: rezervimi me klientin, mjeshtrin, shërbimin, kategorinë dhe vlerësimin. */
    private static function baseSql(): string
    {
        return "SELECT r.*, cl.ID_Perdoruesi AS KlientId, cl.Emri AS KlientEmri, cl.Mbiemri AS KlientMbiemri,
                       cl.Telefoni AS KlientTelefoni, cl.Email AS KlientEmail,
                       m.ID_Mjeshtri, m.Profesioni, mu.ID_Perdoruesi AS MjeshtriUserId,
                       mu.Emri AS MjeshtriEmri, mu.Mbiemri AS MjeshtriMbiemri, mu.Telefoni AS MjeshtriTelefoni,
                       s.Titulli AS Sherbimi, s.KohezgjatjaOre, k.Emri AS Kategoria, v.Yjet AS Vleresimi
                FROM Rezervimet r
                JOIN Perdoruesit cl ON cl.ID_Perdoruesi = r.ID_Klienti
                JOIN Mjeshtrit m ON m.ID_Mjeshtri = r.ID_Mjeshtri
                JOIN Perdoruesit mu ON mu.ID_Perdoruesi = m.ID_Perdoruesi
                JOIN Sherbimet s ON s.ID_Sherbimi = r.ID_Sherbimi
                JOIN Kategorite k ON k.ID_Kategoria = s.ID_Kategoria
                LEFT JOIN Vleresimet v ON v.ID_Rezervimi = r.ID_Rezervimi";
    }

    /** Një rezervim sipas ID-së, ose null. */
    public static function find(int $id): ?array
    {
        return Database::one(self::baseSql() . ' WHERE r.ID_Rezervimi = ? LIMIT 1', [$id]);
    }

    /** Rezervimet e një klienti, opsionalisht sipas statusit. */
    public static function forClient(int $klientId, ?string $statusi = null): array
    {
        $sql = self::baseSql() . ' WHERE r.ID_Klienti = ?';
        $params = [$klientId];
        if ($statusi) {
            $sql .= ' AND r.Statusi = ?';
            $params[] = $statusi;
        }
        return Database::query($sql . ' ORDER BY r.DataRezervimit DESC, r.OraRezervimit DESC', $params);
    }

    /** Rezervimet e mjeshtrit (kërkesat, procesi, historiku). */
    public static function forCraftsman(int $craftsmanId, ?string $statusi = null): array
    {
        $sql = self::baseSql() . ' WHERE r.ID_Mjeshtri = ?';
        $params = [$craftsmanId];
        if ($statusi) {
            $sql .= ' AND r.Statusi = ?';
            $params[] = $statusi;
        }
        return Database::query($sql . ' ORDER BY FIELD(r.Statusi, "Në pritje", "Pranuar", "Në proces", "Përfunduar", "Refuzuar", "Anuluar"), r.DataRezervimit, r.OraRezervimit', $params);
    }

    /** Të gjitha rezervimet (admin) me filtra opsionale. */
    public static function all(array $f = []): array
    {
        $sql = self::baseSql() . ' WHERE 1 = 1';
        $params = [];
        if (!empty($f['statusi'])) {
            $sql .= ' AND r.Statusi = ?';
            $params[] = $f['statusi'];
        }
        if (!empty($f['q'])) {
            $sql .= ' AND (r.Kodi LIKE ? OR cl.Emri LIKE ? OR mu.Emri LIKE ? OR s.Titulli LIKE ?)';
            $like = '%' . $f['q'] . '%';
            array_push($params, $like, $like, $like, $like);
        }
        return Database::query($sql . ' ORDER BY r.KrijuarMe DESC LIMIT 300', $params);
    }

    /** Numri i kërkesave në pritje për mjeshtrin (badge). */
    public static function pendingForCraftsman(int $userId): int
    {
        return (int) Database::value(
            "SELECT COUNT(*) FROM Rezervimet r JOIN Mjeshtrit m ON m.ID_Mjeshtri = r.ID_Mjeshtri
             WHERE m.ID_Perdoruesi = ? AND r.Statusi = 'Në pritje'",
            [$userId]
        );
    }

    /** Numërimi sipas statusit për kartat e përmbledhjes. */
    public static function countByStatus(array $rows): array
    {
        $counts = array_fill_keys(self::STATUSES, 0);
        foreach ($rows as $row) {
            $counts[$row['Statusi']] = ($counts[$row['Statusi']] ?? 0) + 1;
        }
        return $counts;
    }

    /* ---------------- Statusi dhe shënimet ---------------- */

    /** Ndryshon statusin përmes procedurës sp_perditeso_statusin_rezervimit (me validim në DB). */
    public static function changeStatus(int $rezervimiId, string $statusi, int $userId, string $roli): void
    {
        if (!in_array($statusi, self::STATUSES, true)) {
            throw new AppException(t('Statusi i zgjedhur nuk është i vlefshëm.'));
        }
        Database::execute('CALL sp_perditeso_statusin_rezervimit(?, ?, ?, ?)', [$rezervimiId, $statusi, $userId, $roli]);
        Logger::info('Statusi i rezervimit u ndryshua', ['rezervimi' => $rezervimiId, 'statusi' => $statusi, 'roli' => $roli]);
    }

    /** Shënimi i mjeshtrit për rezervimin. */
    public static function updateNote(int $craftsmanId, int $rezervimiId, string $shenim): void
    {
        $affected = Database::execute(
            'UPDATE Rezervimet SET ShenimMjeshtri = ? WHERE ID_Rezervimi = ? AND ID_Mjeshtri = ?',
            [$shenim !== '' ? $shenim : null, $rezervimiId, $craftsmanId]
        );
        if ($affected === 0 && self::find($rezervimiId) === null) {
            throw new AppException(t('Rezervimi nuk u gjet.'));
        }
    }

    /* ---------------- Kalendari dhe orët e lira ---------------- */

    /** Rezervimet e mjeshtrit në një interval datash (kalendari). */
    public static function calendar(int $craftsmanId, string $from, string $to): array
    {
        return Database::query(
            self::baseSql() . ' WHERE r.ID_Mjeshtri = ? AND r.DataRezervimit BETWEEN ? AND ? AND r.Statusi <> "Anuluar"
             ORDER BY r.DataRezervimit, r.OraRezervimit',
            [$craftsmanId, $from, $to]
        );
    }

    /**
     * Orët e mundshme për një datë: orari javor i mjeshtrit (DateTime + date()),
     * me shënim se cila orë është e zënë nga rezervimet aktive.
     *
     * @return array<int, array{ora: string, lire: bool}>
     */
    public static function slotsFor(int $craftsmanId, string $date): array
    {
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $date);
        if ($dt === false || $dt < new DateTimeImmutable('today')) {
            return [];
        }
        $weekday = (int) $dt->format('N'); // 1 = E hënë ... 7 = E diel
        $hours = Database::one(
            'SELECT OraNises, OraMbarimit FROM Disponueshmeria WHERE ID_Mjeshtri = ? AND DitaJaves = ? AND Aktive = 1',
            [$craftsmanId, $weekday]
        );
        if ($hours === null) {
            return [];
        }
        $booked = array_column(Database::query(
            "SELECT TIME_FORMAT(OraRezervimit, '%H:%i') AS Ora FROM Rezervimet
             WHERE ID_Mjeshtri = ? AND DataRezervimit = ? AND Statusi IN ('Në pritje', 'Pranuar', 'Në proces')",
            [$craftsmanId, $date]
        ), 'Ora');

        $slots = [];
        $start = strtotime($date . ' ' . $hours['OraNises']);
        $end = strtotime($date . ' ' . $hours['OraMbarimit']);
        for ($t = $start; $t + 3600 <= $end; $t += 3600) {
            $hhmm = date('H:i', $t);
            $slots[] = ['ora' => $hhmm, 'lire' => !in_array($hhmm, $booked, true)];
        }
        return $slots;
    }

    /* ---------------- Vlerësimet ---------------- */

    /** Klienti lë vlerësim për një rezervim të përfunduar (vetëm një herë). */
    public static function leaveReview(int $klientId, int $rezervimiId, int $yjet, string $komenti): void
    {
        Database::transaction(static function (PDO $pdo) use ($klientId, $rezervimiId, $yjet, $komenti): void {
            $stmt = $pdo->prepare('SELECT ID_Mjeshtri, Statusi FROM Rezervimet WHERE ID_Rezervimi = ? AND ID_Klienti = ? FOR UPDATE');
            $stmt->execute([$rezervimiId, $klientId]);
            $row = $stmt->fetch();
            if (!$row) {
                throw new AppException(t('Rezervimi nuk u gjet ose nuk ju takon.'));
            }
            if ($row['Statusi'] !== 'Përfunduar') {
                throw new AppException(t('Mund të vlerësoni vetëm rezervimet e përfunduara.'));
            }
            $exists = $pdo->prepare('SELECT COUNT(*) FROM Vleresimet WHERE ID_Rezervimi = ?');
            $exists->execute([$rezervimiId]);
            if ((int) $exists->fetchColumn() > 0) {
                throw new AppException(t('Ky rezervim është vlerësuar tashmë.'));
            }
            $pdo->prepare('INSERT INTO Vleresimet (ID_Rezervimi, ID_Klienti, ID_Mjeshtri, Yjet, Komenti) VALUES (?, ?, ?, ?, ?)')
                ->execute([$rezervimiId, $klientId, $row['ID_Mjeshtri'], $yjet, $komenti !== '' ? $komenti : null]);
            $ownerStmt = $pdo->prepare('SELECT ID_Perdoruesi FROM Mjeshtrit WHERE ID_Mjeshtri = ?');
            $ownerStmt->execute([$row['ID_Mjeshtri']]);
            $ownerId = (int) $ownerStmt->fetchColumn();
            if ($ownerId > 0) {
                $pdo->prepare('INSERT INTO Njoftimet (ID_Perdoruesi, Lloji, Titulli, Permbajtja, Lidhja) VALUES (?, ?, ?, ?, ?)')
                    ->execute([$ownerId, 'vleresim', 'Vlerësim i ri (' . $yjet . ' yje)', 'Keni marrë një vlerësim të ri nga një klient.', 'mjeshter/statistikat.php#vleresimet']);
            }
        });
        Logger::info('Vlerësim i ri u regjistrua', ['rezervimi' => $rezervimiId, 'yjet' => $yjet]);
    }

    /** Rezervimet e përfunduara pa vlerësim (për formularin e vlerësimit). */
    public static function awaitingReview(int $klientId): array
    {
        return array_values(array_filter(
            self::forClient($klientId, 'Përfunduar'),
            static fn(array $r): bool => $r['Vleresimi'] === null
        ));
    }

    /** Vlerësimet e dhëna nga klienti. */
    public static function clientReviews(int $klientId): array
    {
        return Database::query(
            "SELECT v.*, r.Kodi, s.Titulli AS Sherbimi, CONCAT(mu.Emri, ' ', mu.Mbiemri) AS Mjeshtri
             FROM Vleresimet v
             JOIN Rezervimet r ON r.ID_Rezervimi = v.ID_Rezervimi
             JOIN Sherbimet s ON s.ID_Sherbimi = r.ID_Sherbimi
             JOIN Mjeshtrit m ON m.ID_Mjeshtri = v.ID_Mjeshtri
             JOIN Perdoruesit mu ON mu.ID_Perdoruesi = m.ID_Perdoruesi
             WHERE v.ID_Klienti = ? ORDER BY v.KrijuarMe DESC",
            [$klientId]
        );
    }

    /** Vlerësimet e marra nga një mjeshtër. */
    public static function craftsmanReviews(int $craftsmanId): array
    {
        return Craftsmen::reviews($craftsmanId, 100);
    }
}
