<?php
declare(strict_types=1);

/**
 * HOMEFIX - Logjika e administratorit: statistikat (procedurë), CRUD i përdoruesve/kategorive/shërbimeve,
 * aprovimi i mjeshtrave, historiku i ndryshimeve (triggers), raportet (CSV dhe PDF), kontaktet dhe mirëmbajtja e sistemit.
 */
final class Admin
{
    /* ---------------- Statistikat dhe aktiviteti ---------------- */

    /** Statistikat nga sp_statistikat_admin (4 grupe rezultatesh). */
    public static function stats(): array
    {
        $sets = Database::callMulti('sp_statistikat_admin', []);
        return [
            'totali'       => $sets[0][0] ?? [],
            'mujore'       => $sets[1] ?? [],
            'regjistrime'  => $sets[2] ?? [],
            'kategori'     => $sets[3] ?? [],
        ];
    }

    /** Numri i mjeshtrave që presin aprovim (për badge-in e menusë). */
    public static function pendingCount(): int
    {
        return (int) Database::value("SELECT COUNT(*) FROM Mjeshtrit WHERE StatusiAprovimit = 'pritje'");
    }

    /** Ndryshimet e fundit nga historiku (triggers) për dashboard-in. */
    public static function recentActivity(int $limit = 8): array
    {
        return Database::query(
            'SELECT Tabela, Veprimi, ID_Regjistrimit, Perdoruesi, KohaRegjistrimit FROM HistorikuNdryshimeve
             ORDER BY KohaRegjistrimit DESC, ID_Historiku DESC LIMIT ' . (int) $limit
        );
    }

    /* ---------------- Mjeshtrit ---------------- */

    /** Numri i mjeshtrave sipas statusit të aprovimit. */
    public static function craftsmenCounts(): array
    {
        $counts = ['pritje' => 0, 'aprovuar' => 0, 'refuzuar' => 0];
        foreach (Database::query('SELECT StatusiAprovimit AS S, COUNT(*) AS N FROM Mjeshtrit GROUP BY StatusiAprovimit') as $row) {
            $counts[(string) $row['S']] = (int) $row['N'];
        }
        return $counts;
    }

    /**
     * Pasqyra e mjeshtrave për panelin e administratorit, me statistika për secilin.
     */
    public static function craftsmenOverview(string $status = '', string $q = ''): array
    {
        $sql = "SELECT m.ID_Mjeshtri, m.ID_Perdoruesi, m.Profesioni, m.PervojaVite, m.Biografia, m.Foto, m.Verifikuar,
                       m.StatusiAprovimit, m.VleresimiMesatar, m.NumriVleresimeve, m.KrijuarMe,
                       u.Emri, u.Mbiemri, u.Email, u.Telefoni, u.Qyteti, u.Statusi AS LlogariaStatusi,
                       k.Emri AS Kategoria,
                       (SELECT COUNT(*) FROM Rezervimet r WHERE r.ID_Mjeshtri = m.ID_Mjeshtri) AS Rezervime,
                       (SELECT COUNT(*) FROM Rezervimet r WHERE r.ID_Mjeshtri = m.ID_Mjeshtri AND r.Statusi = 'Përfunduar') AS Perfunduara,
                       (SELECT COUNT(*) FROM Sherbimet s WHERE s.ID_Mjeshtri = m.ID_Mjeshtri AND s.Aktiv = 1) AS Sherbime
                FROM Mjeshtrit m
                JOIN Perdoruesit u ON u.ID_Perdoruesi = m.ID_Perdoruesi
                JOIN Kategorite k ON k.ID_Kategoria = m.ID_Kategoria
                WHERE 1 = 1";
        $params = [];
        if (in_array($status, ['pritje', 'aprovuar', 'refuzuar'], true)) {
            $sql .= ' AND m.StatusiAprovimit = ?';
            $params[] = $status;
        }
        if ($q !== '') {
            $sql .= ' AND (u.Emri LIKE ? OR u.Mbiemri LIKE ? OR u.Email LIKE ? OR m.Profesioni LIKE ? OR u.Qyteti LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like, $like, $like);
        }
        return Database::query(
            $sql . " ORDER BY FIELD(m.StatusiAprovimit, 'pritje', 'aprovuar', 'refuzuar'), m.KrijuarMe DESC LIMIT 300",
            $params
        );
    }

    /** Mjeshtrat që presin aprovim. */
    public static function pendingCraftsmen(): array
    {
        return Database::query(
            "SELECT m.ID_Mjeshtri, m.Profesioni, m.PervojaVite, m.Foto, m.KrijuarMe, u.Emri, u.Mbiemri, u.Email, u.Qyteti, k.Emri AS Kategoria
             FROM Mjeshtrit m JOIN Perdoruesit u ON u.ID_Perdoruesi = m.ID_Perdoruesi JOIN Kategorite k ON k.ID_Kategoria = m.ID_Kategoria
             WHERE m.StatusiAprovimit = 'pritje' ORDER BY m.KrijuarMe"
        );
    }

    /** Lista e shkurtër e mjeshtrave (ID, emri, profesioni) për dropdown-et. */
    public static function craftsmenList(): array
    {
        return Database::query(
            "SELECT m.ID_Mjeshtri, CONCAT(u.Emri, ' ', u.Mbiemri) AS Emri, m.Profesioni
             FROM Mjeshtrit m JOIN Perdoruesit u ON u.ID_Perdoruesi = m.ID_Perdoruesi ORDER BY u.Emri, u.Mbiemri"
        );
    }

    /**
     * Aprovon, refuzon ose rikthen në pritje një mjeshtër dhe e njofton.
     * Aprovimi vendos edhe shenjën “i verifikuar”; statuset e tjera e heqin.
     */
    public static function setCraftsmanStatus(int $craftsmanId, string $status): void
    {
        if (!in_array($status, ['aprovuar', 'refuzuar', 'pritje'], true)) {
            throw new AppException(t('Statusi i aprovimit nuk është i vlefshëm.'));
        }
        $owner = Database::one('SELECT ID_Perdoruesi FROM Mjeshtrit WHERE ID_Mjeshtri = ?', [$craftsmanId]);
        if (!$owner) {
            throw new AppException(t('Mjeshtri nuk u gjet.'));
        }
        Database::execute(
            'UPDATE Mjeshtrit SET StatusiAprovimit = ?, Verifikuar = ? WHERE ID_Mjeshtri = ?',
            [$status, $status === 'aprovuar' ? 1 : 0, $craftsmanId]
        );
        $message = match ($status) {
            'aprovuar' => ['Profili u aprovua', 'Profili juaj profesional u aprovua dhe është i dukshëm për klientët.'],
            'refuzuar' => ['Profili nuk u aprovua', 'Na vjen keq, profili juaj nuk u aprovua. Kontaktoni ekipin e HOMEFIX.'],
            default    => ['Statusi u rivendos', 'Profili juaj është rikthyer në pritje të aprovimit.'],
        };
        Social::notify((int) $owner['ID_Perdoruesi'], 'sistem', $message[0], $message[1], 'mjeshter/profili.php');
    }

    /** Vendos ose heq shenjën “i verifikuar” (vetëm për mjeshtrat e aprovuar). */
    public static function setVerified(int $craftsmanId, bool $verified): void
    {
        $row = Database::one('SELECT ID_Perdoruesi, StatusiAprovimit FROM Mjeshtrit WHERE ID_Mjeshtri = ?', [$craftsmanId]);
        if ($row === null) {
            throw new AppException(t('Mjeshtri nuk u gjet.'));
        }
        if ($verified && $row['StatusiAprovimit'] !== 'aprovuar') {
            throw new AppException(t('Vetëm mjeshtrat e aprovuar mund të marrin shenjën e verifikimit.'));
        }
        Database::execute('UPDATE Mjeshtrit SET Verifikuar = ? WHERE ID_Mjeshtri = ?', [$verified ? 1 : 0, $craftsmanId]);
        Social::notify(
            (int) $row['ID_Perdoruesi'],
            'sistem',
            $verified ? 'Profili juaj u verifikua' : 'Verifikimi u hoq',
            $verified ? 'Tani profili juaj shfaq shenjën “I verifikuar”.' : 'Shenja “I verifikuar” u hoq nga profili juaj.',
            'mjeshter/profili.php'
        );
    }

    /* ---------------- Klientët dhe përdoruesit ---------------- */

    /** Pasqyra e klientëve me aktivitetin e secilit. */
    public static function clientsOverview(string $q = ''): array
    {
        $sql = "SELECT u.ID_Perdoruesi, u.Emri, u.Mbiemri, u.Email, u.Telefoni, u.Qyteti, u.Statusi, u.UltimaHyrje, u.KrijuarMe,
                       (SELECT COUNT(*) FROM Rezervimet r WHERE r.ID_Klienti = u.ID_Perdoruesi) AS Rezervime,
                       (SELECT COUNT(*) FROM Rezervimet r WHERE r.ID_Klienti = u.ID_Perdoruesi AND r.Statusi IN ('Në pritje', 'Pranuar', 'Në proces')) AS Aktive,
                       (SELECT COALESCE(SUM(r.Cmimi), 0) FROM Rezervimet r WHERE r.ID_Klienti = u.ID_Perdoruesi AND r.Statusi = 'Përfunduar') AS Shpenzuar,
                       (SELECT COUNT(*) FROM Vleresimet v WHERE v.ID_Klienti = u.ID_Perdoruesi) AS Vleresime
                FROM Perdoruesit u WHERE u.ID_Roli = 1";
        $params = [];
        if ($q !== '') {
            $sql .= ' AND (u.Emri LIKE ? OR u.Mbiemri LIKE ? OR u.Email LIKE ? OR u.Qyteti LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like, $like);
        }
        return Database::query($sql . ' ORDER BY u.KrijuarMe DESC LIMIT 300', $params);
    }

    /** Përdoruesit me filtra roli dhe kërkim. */
    public static function users(string $roli = '', string $q = ''): array
    {
        $sql = "SELECT u.*, r.Kodi AS Roli, r.Emri AS RoliEmri, m.StatusiAprovimit, m.ID_Mjeshtri
                FROM Perdoruesit u JOIN Rolet r ON r.ID_Roli = u.ID_Roli LEFT JOIN Mjeshtrit m ON m.ID_Perdoruesi = u.ID_Perdoruesi
                WHERE 1 = 1";
        $params = [];
        if ($roli !== '') {
            $sql .= ' AND r.Kodi = ?';
            $params[] = $roli;
        }
        if ($q !== '') {
            $sql .= ' AND (u.Emri LIKE ? OR u.Mbiemri LIKE ? OR u.Email LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like);
        }
        return Database::query($sql . ' ORDER BY u.KrijuarMe DESC LIMIT 300', $params);
    }

    /** Krijon një përdorues të ri nga paneli i administratorit (klient ose admin). */
    public static function createUser(array $d): int
    {
        if (Social::emailExists($d['email'])) {
            throw new AppException(t('Ky email është i regjistruar tashmë.'));
        }
        $roleId = match ($d['roli']) {
            'admin' => 3,
            default => 1,
        };
        return Database::insert(
            'INSERT INTO Perdoruesit (ID_Roli, Emri, Mbiemri, Email, Telefoni, Fjalekalimi, Qyteti, Statusi) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$roleId, $d['emri'], $d['mbiemri'], mb_strtolower($d['email']), $d['telefoni'] ?: null,
                password_hash($d['fjalekalimi'], PASSWORD_DEFAULT), $d['qyteti'] ?: null, 'aktiv']
        );
    }

    /** Përditëson të dhënat bazë të një përdoruesi. */
    public static function updateUser(int $id, array $d): void
    {
        if (self::emailTaken($d['email'], $id)) {
            throw new AppException(t('Ky email është i përdorur nga një llogari tjetër.'));
        }
        Database::execute(
            'UPDATE Perdoruesit SET Emri = ?, Mbiemri = ?, Email = ?, Telefoni = ?, Qyteti = ?, Statusi = ? WHERE ID_Perdoruesi = ?',
            [$d['emri'], $d['mbiemri'], mb_strtolower($d['email']), $d['telefoni'] ?: null, $d['qyteti'] ?: null, $d['statusi'], $id]
        );
    }

    /** A përdoret email-i nga një llogari tjetër? */
    private static function emailTaken(string $email, int $exceptId): bool
    {
        return (int) Database::value('SELECT COUNT(*) FROM Perdoruesit WHERE Email = ? AND ID_Perdoruesi <> ?', [mb_strtolower($email), $exceptId]) > 0;
    }

    /** Kalon llogarinë aktiv ↔ pezulluar dhe kthen statusin e ri (jo për vetë administratorin). */
    public static function toggleUserStatus(int $id, int $adminId): string
    {
        if ($id === $adminId) {
            throw new AppException(t('Nuk mund ta pezulloni llogarinë tuaj.'));
        }
        Database::execute(
            "UPDATE Perdoruesit SET Statusi = IF(Statusi = 'aktiv', 'pezulluar', 'aktiv') WHERE ID_Perdoruesi = ?",
            [$id]
        );
        return (string) Database::value('SELECT Statusi FROM Perdoruesit WHERE ID_Perdoruesi = ?', [$id]);
    }

    /** Fshin llogarinë dhe të dhënat e lidhura (ON DELETE CASCADE). Administratorët nuk fshihen. */
    public static function deleteUser(int $id, int $adminId): void
    {
        if ($id === $adminId) {
            throw new AppException(t('Nuk mund ta fshini llogarinë tuaj.'));
        }
        $role = Database::value('SELECT ID_Roli FROM Perdoruesit WHERE ID_Perdoruesi = ?', [$id]);
        if ((int) $role === 3) {
            throw new AppException(t('Llogaritë e administratorëve nuk mund të fshihen nga ky panel.'));
        }
        Database::execute('DELETE FROM Perdoruesit WHERE ID_Perdoruesi = ?', [$id]);
    }

    /* ---------------- Kategoritë ---------------- */

    /** Të gjitha kategoritë me numrin e mjeshtrave dhe të shërbimeve. */
    public static function categories(): array
    {
        return Database::query(
            'SELECT k.*, (SELECT COUNT(*) FROM Mjeshtrit m WHERE m.ID_Kategoria = k.ID_Kategoria) AS Mjeshtra,
                    (SELECT COUNT(*) FROM Sherbimet s WHERE s.ID_Kategoria = k.ID_Kategoria) AS Sherbime
             FROM Kategorite k ORDER BY k.Emri'
        );
    }

    /** Krijon ($id = null) ose përditëson një kategori; slug-u gjenerohet nga emri. */
    public static function saveCategory(array $d, ?int $id): void
    {
        $slug = self::slugify($d['emri']);
        if ($id) {
            Database::execute(
                'UPDATE Kategorite SET Emri = ?, Slug = ?, Ikona = ?, Pershkrimi = ?, Aktive = ? WHERE ID_Kategoria = ?',
                [$d['emri'], $slug, $d['ikona'], $d['pershkrimi'] ?: null, $d['aktive'], $id]
            );
            return;
        }
        Database::insert(
            'INSERT INTO Kategorite (Emri, Slug, Ikona, Pershkrimi, Aktive) VALUES (?, ?, ?, ?, ?)',
            [$d['emri'], $slug, $d['ikona'], $d['pershkrimi'] ?: null, $d['aktive']]
        );
    }

    /** Fshin kategorinë; nëse është në përdorim, DB refuzon (FK) dhe kthehet mesazh në shqip. */
    public static function deleteCategory(int $id): void
    {
        Database::execute('DELETE FROM Kategorite WHERE ID_Kategoria = ?', [$id]);
    }

    /** Gjeneron slug nga emri (pa diakritikë). */
    public static function slugify(string $text): string
    {
        $text = strtr(mb_strtolower($text, 'UTF-8'), ['ë' => 'e', 'ç' => 'c']);
        $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
        return trim($text, '-') ?: 'kategori';
    }

    /* ---------------- Shërbimet ---------------- */

    /** Shërbimet e të gjithë mjeshtrave, nga më të rejat. */
    public static function services(): array
    {
        return Database::query(
            "SELECT s.*, k.Emri AS Kategoria, CONCAT(u.Emri, ' ', u.Mbiemri) AS Mjeshtri
             FROM Sherbimet s JOIN Kategorite k ON k.ID_Kategoria = s.ID_Kategoria
             JOIN Mjeshtrit m ON m.ID_Mjeshtri = s.ID_Mjeshtri JOIN Perdoruesit u ON u.ID_Perdoruesi = m.ID_Perdoruesi
             ORDER BY s.KrijuarMe DESC LIMIT 300"
        );
    }

    /** Krijon ose përditëson një shërbim nga paneli i administratorit. */
    public static function saveService(array $d, ?int $id): void
    {
        if ($id) {
            Database::execute(
                'UPDATE Sherbimet SET ID_Mjeshtri = ?, ID_Kategoria = ?, Titulli = ?, Pershkrimi = ?, Cmimi = ?, KohezgjatjaOre = ?, Aktiv = ? WHERE ID_Sherbimi = ?',
                [$d['mjeshtri'], $d['kategoria'], $d['titulli'], $d['pershkrimi'] ?: null, $d['cmimi'], $d['kohezgjatja'], $d['aktiv'], $id]
            );
            return;
        }
        Database::insert(
            'INSERT INTO Sherbimet (ID_Mjeshtri, ID_Kategoria, Titulli, Pershkrimi, Cmimi, KohezgjatjaOre, Aktiv) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$d['mjeshtri'], $d['kategoria'], $d['titulli'], $d['pershkrimi'] ?: null, $d['cmimi'], $d['kohezgjatja'], $d['aktiv']]
        );
    }

    /** Aktivizon ose çaktivizon një shërbim. */
    public static function toggleService(int $id): void
    {
        Database::execute('UPDATE Sherbimet SET Aktiv = 1 - Aktiv WHERE ID_Sherbimi = ?', [$id]);
    }

    /** Fshin shërbimin; nëse ka rezervime, vetëm e çaktivizon. Kthen përshkrimin e veprimit. */
    public static function deleteService(int $id): string
    {
        $hasBookings = (int) Database::value('SELECT COUNT(*) FROM Rezervimet WHERE ID_Sherbimi = ?', [$id]) > 0;
        if ($hasBookings) {
            Database::execute('UPDATE Sherbimet SET Aktiv = 0 WHERE ID_Sherbimi = ?', [$id]);
            return 'çaktivizuar (ka rezervime)';
        }
        Database::execute('DELETE FROM Sherbimet WHERE ID_Sherbimi = ?', [$id]);
        return 'fshirë';
    }

    /* ---------------- Rezervimet dhe vlerësimet ---------------- */

    /** Fshin rezervimin (triggeri e regjistron fshirjen në historik). */
    public static function deleteBooking(int $id): void
    {
        Database::execute('DELETE FROM Rezervimet WHERE ID_Rezervimi = ?', [$id]);
    }

    /** Të gjitha vlerësimet me klientin, mjeshtrin dhe kodin e rezervimit. */
    public static function reviews(): array
    {
        return Database::query(
            "SELECT v.*, r.Kodi, CONCAT(cl.Emri, ' ', cl.Mbiemri) AS Klienti, CONCAT(mu.Emri, ' ', mu.Mbiemri) AS Mjeshtri
             FROM Vleresimet v
             JOIN Rezervimet r ON r.ID_Rezervimi = v.ID_Rezervimi
             JOIN Perdoruesit cl ON cl.ID_Perdoruesi = v.ID_Klienti
             JOIN Mjeshtrit m ON m.ID_Mjeshtri = v.ID_Mjeshtri
             JOIN Perdoruesit mu ON mu.ID_Perdoruesi = m.ID_Perdoruesi
             ORDER BY v.KrijuarMe DESC LIMIT 300"
        );
    }

    /** Fshin vlerësimin; mesatarja e mjeshtrit rillogaritet nga triggeri. */
    public static function deleteReview(int $id): void
    {
        Database::execute('DELETE FROM Vleresimet WHERE ID_Vleresimi = ?', [$id]);
    }

    /* ---------------- Historiku (triggers) ---------------- */

    /**
     * Historiku i ndryshimeve me filtra dhe paginim.
     *
     * @return array{rows: array, total: int, pages: int, page: int}
     */
    public static function history(string $tabela = '', string $veprimi = '', int $page = 1, int $perPage = 20): array
    {
        $where = ' WHERE 1 = 1';
        $params = [];
        if ($tabela !== '') {
            $where .= ' AND Tabela = ?';
            $params[] = $tabela;
        }
        if ($veprimi !== '') {
            $where .= ' AND Veprimi = ?';
            $params[] = $veprimi;
        }
        $total = (int) Database::value('SELECT COUNT(*) FROM HistorikuNdryshimeve' . $where, $params);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $pages);
        $rows = Database::query(
            'SELECT * FROM HistorikuNdryshimeve' . $where . ' ORDER BY KohaRegjistrimit DESC, ID_Historiku DESC LIMIT '
            . (int) $perPage . ' OFFSET ' . (int) (($page - 1) * $perPage),
            $params
        );
        return ['rows' => $rows, 'total' => $total, 'pages' => $pages, 'page' => $page];
    }

    /** Tabelat që kanë të paktën një ndryshim në historik (për filtrin). */
    public static function historyTables(): array
    {
        return array_column(Database::query('SELECT DISTINCT Tabela FROM HistorikuNdryshimeve ORDER BY Tabela'), 'Tabela');
    }

    /* ---------------- Raportet ---------------- */

    /** Të dhënat mujore për raportin (12 muajt e fundit). */
    public static function monthlyReport(): array
    {
        return Database::query(
            "SELECT DATE_FORMAT(DataRezervimit, '%Y-%m') AS Muaji, COUNT(*) AS Rezervime,
                    SUM(Statusi = 'Përfunduar') AS Perfunduara,
                    COALESCE(SUM(CASE WHEN Statusi = 'Përfunduar' THEN Cmimi END), 0) AS TeArdhurat
             FROM Rezervimet GROUP BY Muaji ORDER BY Muaji DESC LIMIT 12"
        );
    }

    /** Mjeshtrat më aktivë (rezervime dhe vlerësim). */
    public static function topCraftsmen(int $limit = 10): array
    {
        return Database::query(
            "SELECT m.ID_Mjeshtri, CONCAT(u.Emri, ' ', u.Mbiemri) AS Emri, k.Emri AS Kategoria, m.VleresimiMesatar,
                    m.NumriVleresimeve, COUNT(r.ID_Rezervimi) AS Rezervime,
                    COALESCE(SUM(CASE WHEN r.Statusi = 'Përfunduar' THEN r.Cmimi END), 0) AS Te_ardhurat
             FROM Mjeshtrit m JOIN Perdoruesit u ON u.ID_Perdoruesi = m.ID_Perdoruesi JOIN Kategorite k ON k.ID_Kategoria = m.ID_Kategoria
             LEFT JOIN Rezervimet r ON r.ID_Mjeshtri = m.ID_Mjeshtri
             GROUP BY m.ID_Mjeshtri, u.Emri, u.Mbiemri, k.Emri, m.VleresimiMesatar, m.NumriVleresimeve
             ORDER BY Rezervime DESC, m.VleresimiMesatar DESC LIMIT " . (int) $limit
        );
    }

    /**
     * Eksporton rezervimet si CSV në storage/reports me fopen/fputcsv.
     */
    public static function exportBookingsCsv(): string
    {
        $rows = Bookings::all([]);
        $relative = 'storage/reports/rezervimet-' . date('Ymd-His') . '.csv';
        $full = ROOT_PATH . '/' . $relative;
        if (!is_dir(dirname($full))) {
            mkdir(dirname($full), 0775, true);
        }
        $handle = fopen($full, 'w');
        if ($handle === false) {
            throw new AppException(t('Raporti nuk mund të krijohet.'));
        }
        try {
            fwrite($handle, "\xEF\xBB\xBF"); // BOM për Excel me UTF-8
            fputcsv($handle, array_map('t', ['Kodi', 'Klienti', 'Mjeshtri', 'Shërbimi', 'Data', 'Ora', 'Qyteti', 'Çmimi', 'Statusi']));
            foreach ($rows as $r) {
                fputcsv($handle, [
                    $r['Kodi'], $r['KlientEmri'] . ' ' . $r['KlientMbiemri'], $r['MjeshtriEmri'] . ' ' . $r['MjeshtriMbiemri'],
                    td($r['Sherbimi']), $r['DataRezervimit'], substr((string) $r['OraRezervimit'], 0, 5), $r['Qyteti'],
                    number_format((float) $r['Cmimi'], 2, '.', ''), td($r['Statusi']),
                ]);
            }
        } finally {
            fclose($handle);
        }
        Logger::info('Raporti CSV u eksportua', ['skedari' => $relative, 'rreshta' => count($rows)]);
        return $relative;
    }

    /**
     * Eksporton rezervimet si PDF në storage/reports.
     * PDF-ja ndërtohet me dorë (objektet, xref, trailer), pa biblioteka të jashtme.
     */
    public static function exportBookingsPdf(): string
    {
        // 1) Rreshtat e raportit si tekst i thjeshtë
        $rows = Bookings::all([]);
        $lines = [
            t('HOMEFIX - RAPORTI I REZERVIMEVE'),
            t('Gjeneruar:') . ' ' . date('d.m.Y H:i'),
            t('Rezervime gjithsej:') . ' ' . count($rows),
            str_repeat('-', 78),
            ''
        ];
        foreach ($rows as $r) {
            $lines[] = t('Kodi:') . ' ' . ($r['Kodi'] ?? '');
            $lines[] = t('Klienti:') . ' ' . ($r['KlientEmri'] ?? '') . ' ' . ($r['KlientMbiemri'] ?? '');
            $lines[] = t('Mjeshtri:') . ' ' . ($r['MjeshtriEmri'] ?? '') . ' ' . ($r['MjeshtriMbiemri'] ?? '');
            $lines[] = t('Shërbimi:') . ' ' . td($r['Sherbimi'] ?? '');
            $lines[] = t('Data/Ora:') . ' ' . ($r['DataRezervimit'] ?? '') . ' ' . substr((string) ($r['OraRezervimit'] ?? ''), 0, 5);
            $lines[] = t('Qyteti:') . ' ' . ($r['Qyteti'] ?? '') . ' | ' . t('Çmimi:') . ' ' . decimal((float) ($r['Cmimi'] ?? 0), 2) . ' EUR | ' . t('Statusi:') . ' ' . td($r['Statusi'] ?? '');
            $lines[] = '';
            $lines[] = str_repeat('-', 78);
            $lines[] = '';
        }

        // 2) Ndarja në faqe me nga 42 rreshta
        $pages = array_chunk($lines, 42);
        if ($pages === [])
            $pages = [[t('HOMEFIX - RAPORTI I REZERVIMEVE'), t('Nuk ka rezervime.')]];

        // 3) Objektet PDF: 1 = katalogu, 2 = lista e faqeve, 3 dhe 4 = fontet,
        //    pastaj nga dy për çdo faqe (faqja dhe përmbajtja e saj)
        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>'
        ];
        $kids = [];
        foreach ($pages as $i => $pageLines) {
            $pageId = 5 + $i * 2;
            $streamId = $pageId + 1;
            $kids[] = $pageId . ' 0 R';
            $stream = "BT\n/F1 10 Tf\n50 790 Td\n18 TL\n";
            foreach ($pageLines as $line) {
                $isTitle = str_starts_with((string) $line, 'HOMEFIX -');
                $isCode = str_starts_with((string) $line, t('Kodi:'));
                // Fontet bazë të PDF-së përdorin Windows-1252; \ ( ) duhen shënuar me \
                $line = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', (string) $line) ?: '';
                $line = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $line);
                // Titulli dhe kodi i rezervimit me shkronja të trasha
                if ($isTitle)
                    $stream .= "/F2 18 Tf\n";
                elseif ($isCode)
                    $stream .= "/F2 14 Tf\n";
                else
                    $stream .= "/F1 10 Tf\n";
                $stream .= '(' . $line . ") Tj\nT*\n";
            }
            $stream .= 'ET';
            $objects[$pageId] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ' . $streamId . ' 0 R >>';
            $objects[$streamId] = '<< /Length ' . strlen($stream) . ">>\nstream\n" . $stream . "\nendstream";
        }
        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($kids) . ' >>';
        ksort($objects);

        // 4) Shkrimi i objekteve; pozicioni (offset) i secilit duhet për tabelën xref
        $pdf = "%PDF-1.4\n%HOMEFIX\n";
        $offsets = [0];
        foreach ($objects as $id => $obj) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id . " 0 obj\n" . $obj . "\nendobj\n";
        }

        // 5) Tabela xref dhe fundi i skedarit
        $xref = strlen($pdf);
        $max = max(array_keys($objects));
        $pdf .= "xref\n0 " . ($max + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= $max; $i++)
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i] ?? 0);
        $pdf .= 'trailer << /Size ' . ($max + 1) . " /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF";

        // 6) Ruajtja në storage/reports
        $relative = 'storage/reports/rezervimet-' . date('Ymd-His') . '.pdf';
        $full = ROOT_PATH . '/' . $relative;
        if (!is_dir(dirname($full)))
            mkdir(dirname($full), 0775, true);
        if (file_put_contents($full, $pdf) === false)
            throw new AppException(t('Raporti PDF nuk mund të krijohet.'));
        Logger::info('Raporti PDF u eksportua', ['skedari' => $relative, 'rreshta' => count($rows)]);
        return $relative;
    }

    /* ---------------- Kontaktet ---------------- */

    /** Mesazhet nga formulari publik i kontaktit, të palexuarat të parat. */
    public static function contacts(): array
    {
        return Database::query('SELECT * FROM Kontaktet ORDER BY Statusi ASC, KrijuarMe DESC LIMIT 200');
    }

    /** Shënon mesazhin e kontaktit si të lexuar. */
    public static function markContactRead(int $id): void
    {
        Database::execute("UPDATE Kontaktet SET Statusi = 'E lexuar' WHERE ID_Kontakti = ?", [$id]);
    }

    /** Fshin mesazhin e kontaktit. */
    public static function deleteContact(int $id): void
    {
        Database::execute('DELETE FROM Kontaktet WHERE ID_Kontakti = ?', [$id]);
    }

    /* ---------------- Sistemi ---------------- */

    /** Informacione teknike për faqen e cilësimeve (PHP, MySQL, ekstensione, leje dosjesh). */
    public static function systemInfo(): array
    {
        $extensions = [];
        foreach (['pdo_mysql', 'openssl', 'fileinfo', 'mbstring', 'gd', 'json', 'session', 'filter'] as $ext) {
            $extensions[$ext] = extension_loaded($ext);
        }
        $dirs = [];
        foreach (['uploads' => 'uploads', 'storage' => 'storage', 'logs' => 'logs'] as $label => $key) {
            $path = (string) config('paths.' . $key);
            $dirs[$label] = is_dir($path) && is_writable($path);
        }
        $logFile = (string) config('paths.logs') . '/app.log';
        return [
            'php'        => PHP_VERSION,
            'mysql'      => (string) Database::value('SELECT VERSION()'),
            'timezone'   => date_default_timezone_get(),
            'env'        => (string) config('app.env'),
            'debug'      => (bool) config('app.debug'),
            'timeout'    => (int) config('app.session_timeout'),
            'https'      => Security::isHttps(),
            'extensions' => $extensions,
            'dirs'       => $dirs,
            'log_size'   => is_file($logFile) ? (int) filesize($logFile) : 0,
            'tokens'     => (int) Database::value('SELECT COUNT(*) FROM RememberTokens WHERE SkadonMe > NOW()'),
            'expired'    => (int) Database::value('SELECT COUNT(*) FROM RememberTokens WHERE SkadonMe <= NOW()'),
        ];
    }

    /** Mirëmbajtja: fshin token-at e skaduar dhe njoftimet e vjetra të lexuara. */
    public static function cleanup(): array
    {
        return [
            'tokena'    => Database::execute('DELETE FROM RememberTokens WHERE SkadonMe < NOW()'),
            'njoftime'  => Database::execute('DELETE FROM Njoftimet WHERE Lexuar = 1 AND KrijuarMe < DATE_SUB(NOW(), INTERVAL 30 DAY)'),
        ];
    }
}
