<?php
declare(strict_types=1);

/**
 * HOMEFIX - Mesazhet, njoftimet, të preferuarit, kontaktet dhe menaxhimi i llogarisë.
 */
final class Social
{
    /* ---------------- Mesazhet ---------------- */

    /** Ruan mesazhin, njofton marrësin dhe kthen ID-në e mesazhit të ri. */
    public static function sendMessage(int $from, int $to, string $text, ?int $rezervimiId = null): int
    {
        $text = trim($text);
        if ($text === '' || mb_strlen($text) > 2000) {
            throw new AppException(t('Mesazhi duhet të ketë midis 1 dhe 2000 karaktereve.'));
        }
        if ($from === $to) {
            throw new AppException(t('Nuk mund t\'i dërgoni mesazh vetes.'));
        }
        if (!(int) Database::value('SELECT COUNT(*) FROM Perdoruesit WHERE ID_Perdoruesi = ?', [$to])) {
            throw new AppException(t('Marrësi i mesazhit nuk u gjet.'));
        }
        $id = Database::insert(
            'INSERT INTO Mesazhet (ID_Derguesi, ID_Marresi, ID_Rezervimi, Permbajtja) VALUES (?, ?, ?, ?)',
            [$from, $to, $rezervimiId, $text]
        );
        self::notify($to, 'mesazh', 'Mesazh i ri', 'Keni marrë një mesazh të ri nga ' . self::userName($from) . '.', 'mesazhet.php?with=' . $from);
        return $id;
    }

    /** Biseda mes dy përdoruesve; shënon të lexuarat dhe kthen mesazhet më të reja se $afterId. */
    public static function conversation(int $me, int $other, int $afterId = 0): array
    {
        Database::execute('UPDATE Mesazhet SET Lexuar = 1 WHERE ID_Marresi = ? AND ID_Derguesi = ? AND Lexuar = 0', [$me, $other]);
        return Database::query(
            'SELECT m.ID_Mesazhi, m.ID_Derguesi, m.ID_Marresi, m.Permbajtja, m.KrijuarMe, m.Lexuar, d.Emri AS DerguesEmri
             FROM Mesazhet m JOIN Perdoruesit d ON d.ID_Perdoruesi = m.ID_Derguesi
             WHERE ((m.ID_Derguesi = ? AND m.ID_Marresi = ?) OR (m.ID_Derguesi = ? AND m.ID_Marresi = ?))
               AND m.ID_Mesazhi > ?
             ORDER BY m.KrijuarMe, m.ID_Mesazhi LIMIT 300',
            [$me, $other, $other, $me, $afterId]
        );
    }

    /**
     * Lista e bisedave: kontaktet me mesazhin e fundit dhe numrin e mesazheve të palexuara.
     */
    public static function contacts(int $me): array
    {
        return Database::query(
            "SELECT u.ID_Perdoruesi, u.Emri, u.Mbiemri, r.Kodi AS Roli,
                    (SELECT x.Permbajtja FROM Mesazhet x
                      WHERE (x.ID_Derguesi = u.ID_Perdoruesi AND x.ID_Marresi = ?) OR (x.ID_Derguesi = ? AND x.ID_Marresi = u.ID_Perdoruesi)
                      ORDER BY x.KrijuarMe DESC, x.ID_Mesazhi DESC LIMIT 1) AS Fundit,
                    (SELECT MAX(x.KrijuarMe) FROM Mesazhet x
                      WHERE (x.ID_Derguesi = u.ID_Perdoruesi AND x.ID_Marresi = ?) OR (x.ID_Derguesi = ? AND x.ID_Marresi = u.ID_Perdoruesi)) AS KohaFundit,
                    (SELECT COUNT(*) FROM Mesazhet x WHERE x.ID_Derguesi = u.ID_Perdoruesi AND x.ID_Marresi = ? AND x.Lexuar = 0) AS PaLexuara
             FROM Perdoruesit u JOIN Rolet r ON r.ID_Roli = u.ID_Roli
             WHERE u.ID_Perdoruesi IN (
                SELECT ID_Derguesi FROM Mesazhet WHERE ID_Marresi = ?
                UNION SELECT ID_Marresi FROM Mesazhet WHERE ID_Derguesi = ?)
             ORDER BY KohaFundit DESC",
            [$me, $me, $me, $me, $me, $me, $me]
        );
    }

    /**
     * Rregullat e bisedave: klientët flasin vetëm me mjeshtrat (dhe anasjelltas);
     * administratori mund të komunikojë me të gjithë.
     */
    public static function canMessage(string $roleA, string $roleB): bool
    {
        if ($roleA === Auth::ROLE_ADMIN || $roleB === Auth::ROLE_ADMIN) {
            return true;
        }
        $allowed = [Auth::ROLE_CLIENT, Auth::ROLE_CRAFTSMAN];
        return $roleA !== $roleB && in_array($roleA, $allowed, true) && in_array($roleB, $allowed, true);
    }

    /** Përdoruesit me të cilët mund të fillohet një bisedë e re. */
    public static function messageableUsers(int $me, string $role): array
    {
        if ($role === Auth::ROLE_ADMIN) {
            return Database::query(
                "SELECT u.ID_Perdoruesi, u.Emri, u.Mbiemri, r.Emri AS RoliEmri
                 FROM Perdoruesit u JOIN Rolet r ON r.ID_Roli = u.ID_Roli
                 WHERE u.ID_Perdoruesi <> ? AND u.Statusi = 'aktiv' ORDER BY r.ID_Roli, u.Emri",
                [$me]
            );
        }
        if ($role === Auth::ROLE_CLIENT) {
            return Database::query(
                "SELECT u.ID_Perdoruesi, u.Emri, u.Mbiemri, m.Profesioni AS RoliEmri
                 FROM Perdoruesit u JOIN Mjeshtrit m ON m.ID_Perdoruesi = u.ID_Perdoruesi
                 WHERE m.StatusiAprovimit = 'aprovuar' AND u.Statusi = 'aktiv' ORDER BY u.Emri"
            );
        }
        return Database::query(
            "SELECT DISTINCT u.ID_Perdoruesi, u.Emri, u.Mbiemri, 'Klient' AS RoliEmri
             FROM Perdoruesit u
             JOIN Rezervimet rz ON rz.ID_Klienti = u.ID_Perdoruesi
             JOIN Mjeshtrit m ON m.ID_Mjeshtri = rz.ID_Mjeshtri
             WHERE m.ID_Perdoruesi = ? ORDER BY u.Emri",
            [$me]
        );
    }

    /** Numri i mesazheve të palexuara (për badge-in e menusë). */
    public static function unreadMessages(int $me): int
    {
        return (int) Database::value('SELECT COUNT(*) FROM Mesazhet WHERE ID_Marresi = ? AND Lexuar = 0', [$me]);
    }

    /** Të gjitha mesazhet (për administratorin, vetëm lexim). */
    public static function allMessages(int $limit = 100): array
    {
        return Database::query(
            "SELECT m.*, CONCAT(d.Emri, ' ', d.Mbiemri) AS Derguesi, CONCAT(p.Emri, ' ', p.Mbiemri) AS Marresi
             FROM Mesazhet m JOIN Perdoruesit d ON d.ID_Perdoruesi = m.ID_Derguesi JOIN Perdoruesit p ON p.ID_Perdoruesi = m.ID_Marresi
             ORDER BY m.KrijuarMe DESC LIMIT " . (int) $limit
        );
    }

    /* ---------------- Njoftimet ---------------- */

    /** Krijon një njoftim. $lloji: rezervim, mesazh, sistem ose vleresim; $lidhja është rrugë relative. */
    public static function notify(int $userId, string $lloji, string $titulli, ?string $permbajtja = null, ?string $lidhja = null): void
    {
        Database::insert(
            'INSERT INTO Njoftimet (ID_Perdoruesi, Lloji, Titulli, Permbajtja, Lidhja) VALUES (?, ?, ?, ?, ?)',
            [$userId, $lloji, $titulli, $permbajtja, $lidhja]
        );
    }

    /** Njoftimet e fundit të përdoruesit. */
    public static function notifications(int $userId, int $limit = 10): array
    {
        return Database::query(
            'SELECT * FROM Njoftimet WHERE ID_Perdoruesi = ? ORDER BY KrijuarMe DESC, ID_Njoftimi DESC LIMIT ' . (int) $limit,
            [$userId]
        );
    }

    /** Numri i njoftimeve të palexuara (zilja në header). */
    public static function unreadNotifications(int $userId): int
    {
        return (int) Database::value('SELECT COUNT(*) FROM Njoftimet WHERE ID_Perdoruesi = ? AND Lexuar = 0', [$userId]);
    }

    /** Shënon një ose të gjitha njoftimet si të lexuara. */
    public static function markNotificationsRead(int $userId, ?int $notificationId = null): void
    {
        if ($notificationId) {
            Database::execute('UPDATE Njoftimet SET Lexuar = 1 WHERE ID_Njoftimi = ? AND ID_Perdoruesi = ?', [$notificationId, $userId]);
            return;
        }
        Database::execute('UPDATE Njoftimet SET Lexuar = 1 WHERE ID_Perdoruesi = ? AND Lexuar = 0', [$userId]);
    }

    /* ---------------- Të preferuarit ---------------- */

    /** Shton ose heq mjeshtrin nga të preferuarit. Kthen true nëse u shtua. */
    public static function toggleFavorite(int $klientId, int $mjeshtriId): bool
    {
        $exists = (int) Database::value('SELECT COUNT(*) FROM TePreferuarit WHERE ID_Klienti = ? AND ID_Mjeshtri = ?', [$klientId, $mjeshtriId]);
        if ($exists) {
            Database::execute('DELETE FROM TePreferuarit WHERE ID_Klienti = ? AND ID_Mjeshtri = ?', [$klientId, $mjeshtriId]);
            return false;
        }
        Database::insert('INSERT INTO TePreferuarit (ID_Klienti, ID_Mjeshtri) VALUES (?, ?)', [$klientId, $mjeshtriId]);
        return true;
    }

    /** Mjeshtrat e preferuar të klientit, me të dhënat e kartelës. */
    public static function favorites(int $klientId): array
    {
        return Database::query(
            "SELECT m.ID_Mjeshtri, m.Profesioni, m.VleresimiMesatar, m.NumriVleresimeve, m.PervojaVite, m.Foto, m.Verifikuar,
                    CONCAT(u.Emri, ' ', u.Mbiemri) AS EmriPlote, u.Qyteti, tp.KrijuarMe,
                    (SELECT MIN(s.Cmimi) FROM Sherbimet s WHERE s.ID_Mjeshtri = m.ID_Mjeshtri AND s.Aktiv = 1) AS CmimiNisjes
             FROM TePreferuarit tp
             JOIN Mjeshtrit m ON m.ID_Mjeshtri = tp.ID_Mjeshtri
             JOIN Perdoruesit u ON u.ID_Perdoruesi = m.ID_Perdoruesi
             WHERE tp.ID_Klienti = ? ORDER BY tp.KrijuarMe DESC",
            [$klientId]
        );
    }

    /** Vetëm ID-të e mjeshtrave të preferuar (për të shënuar zemrat). */
    public static function favoriteIds(int $klientId): array
    {
        return array_map('intval', array_column(
            Database::query('SELECT ID_Mjeshtri FROM TePreferuarit WHERE ID_Klienti = ?', [$klientId]),
            'ID_Mjeshtri'
        ));
    }

    /* ---------------- Kontaktet ---------------- */

    /** Ruan një mesazh nga formulari publik i kontaktit. */
    public static function submitContact(array $d): void
    {
        Database::insert(
            'INSERT INTO Kontaktet (Emri, Email, Telefoni, Subjekti, Mesazhi) VALUES (?, ?, ?, ?, ?)',
            [$d['emri'], $d['email'], $d['telefoni'] ?: null, $d['subjekti'] ?: null, $d['mesazhi']]
        );
    }

    /* ---------------- Llogaria ---------------- */

    /** Përdoruesi me kodin e rolit, ose null. */
    public static function user(int $userId): ?array
    {
        return Database::one(
            'SELECT u.*, r.Kodi AS Roli FROM Perdoruesit u JOIN Rolet r ON r.ID_Roli = u.ID_Roli WHERE u.ID_Perdoruesi = ? LIMIT 1',
            [$userId]
        );
    }

    /** Emri i plotë i përdoruesit. */
    public static function userName(int $userId): string
    {
        $row = Database::one('SELECT Emri, Mbiemri FROM Perdoruesit WHERE ID_Perdoruesi = ?', [$userId]);
        return $row ? $row['Emri'] . ' ' . $row['Mbiemri'] : 'Përdorues';
    }

    /** A është i regjistruar email-i? $exceptUserId përjashton një llogari nga kontrolli. */
    public static function emailExists(string $email, ?int $exceptUserId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM Perdoruesit WHERE Email = ?';
        $params = [mb_strtolower($email)];
        if ($exceptUserId) {
            $sql .= ' AND ID_Perdoruesi <> ?';
            $params[] = $exceptUserId;
        }
        return (int) Database::value($sql, $params) > 0;
    }

    /** Regjistron klientin e ri. */
    public static function createClient(array $d): int
    {
        $id = Database::insert(
            'INSERT INTO Perdoruesit (ID_Roli, Emri, Mbiemri, Email, Telefoni, Fjalekalimi, Qyteti) VALUES (1, ?, ?, ?, ?, ?, ?)',
            [$d['emri'], $d['mbiemri'], mb_strtolower($d['email']), $d['telefoni'] ?: null,
                password_hash($d['fjalekalimi'], PASSWORD_DEFAULT), $d['qyteti'] ?: null]
        );
        self::notify($id, 'sistem', 'Mirë se erdhët në HOMEFIX', 'Filloni duke kërkuar mjeshtrin e duhur për ju.', 'kerko.php');
        return $id;
    }

    /** Përditëson të dhënat bazë të llogarisë. */
    public static function updateAccount(int $userId, array $d): void
    {
        Database::execute(
            'UPDATE Perdoruesit SET Emri = ?, Mbiemri = ?, Telefoni = ?, Qyteti = ? WHERE ID_Perdoruesi = ?',
            [$d['emri'], $d['mbiemri'], $d['telefoni'] ?: null, $d['qyteti'] ?: null, $userId]
        );
    }

    /** Vendos foton e re të profilit dhe kthen rrugën e së vjetrës (që thirrësi ta fshijë). */
    public static function setAvatar(int $userId, string $path): ?string
    {
        $old = Database::value('SELECT Avatari FROM Perdoruesit WHERE ID_Perdoruesi = ?', [$userId]);
        Database::execute('UPDATE Perdoruesit SET Avatari = ? WHERE ID_Perdoruesi = ?', [$path, $userId]);
        return $old ? (string) $old : null;
    }

    /** Ndryshon fjalëkalimin pas verifikimit të të vjetrit dhe fshin token-at remember-me. */
    public static function changePassword(int $userId, string $current, string $new): void
    {
        $hash = (string) Database::value('SELECT Fjalekalimi FROM Perdoruesit WHERE ID_Perdoruesi = ?', [$userId]);
        if (!password_verify($current, $hash)) {
            throw new AppException(t('Fjalëkalimi aktual nuk është i saktë.'));
        }
        Database::execute('UPDATE Perdoruesit SET Fjalekalimi = ? WHERE ID_Perdoruesi = ?', [password_hash($new, PASSWORD_DEFAULT), $userId]);
        Database::execute('DELETE FROM RememberTokens WHERE ID_Perdoruesi = ?', [$userId]);
        Logger::info('Fjalëkalimi u ndryshua');
    }
}
