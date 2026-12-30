<?php
declare(strict_types=1);

/**
 * HOMEFIX - Lidhja PDO me MySQL.
 * Të gjitha pyetjet përdorin PDO prepared statements (mbrojtje nga SQL Injection).
 * Gabimet PDOException përkthehen në AppException me mesazh miqësor në shqip.
 */
final class Database
{
    /** Lidhja e vetme e kërkesës; krijohet kur përdoret për herë të parë. */
    private static ?PDO $pdo = null;

    /* ---------------- Lidhja ---------------- */

    /** Kthen lidhjen PDO (e hap herën e parë, me zonën kohore të PHP-së). */
    public static function pdo(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }
        $db = config('db');
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $db['host'], $db['port'], $db['name'], $db['charset']);
        try {
            self::$pdo = new PDO($dsn, $db['user'], $db['pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci, time_zone = '" . date('P') . "'",
            ]);
        } catch (PDOException $e) {
            Logger::error('Lidhja me bazën e të dhënave dështoi', ['gabimi' => $e->getMessage()]);
            throw new AppException(t('Lidhja me bazën e të dhënave dështoi. Ju lutemi provoni më vonë.'), 0, $e);
        }
        return self::$pdo;
    }

    /* ---------------- Pyetjet ---------------- */

    /** Të gjithë rreshtat. */
    public static function query(string $sql, array $params = []): array
    {
        return self::guard(static function () use ($sql, $params): array {
            $stmt = self::pdo()->prepare($sql);
            self::bind($stmt, $params);
            $stmt->execute();
            return $stmt->fetchAll();
        });
    }

    /** Një rresht ose null. */
    public static function one(string $sql, array $params = []): ?array
    {
        $rows = self::query($sql, $params);
        return $rows[0] ?? null;
    }

    /** Vlera e një kolone të vetme. */
    public static function value(string $sql, array $params = []): mixed
    {
        $row = self::one($sql, $params);
        return $row ? reset($row) : null;
    }

    /** INSERT/UPDATE/DELETE: kthen numrin e rreshtave të prekur. */
    public static function execute(string $sql, array $params = []): int
    {
        return self::guard(static function () use ($sql, $params): int {
            $stmt = self::pdo()->prepare($sql);
            self::bind($stmt, $params);
            $stmt->execute();
            return $stmt->rowCount();
        });
    }

    /** INSERT që kthen ID-në e rreshtit të ri. */
    public static function insert(string $sql, array $params = []): int
    {
        return self::guard(static function () use ($sql, $params): int {
            $stmt = self::pdo()->prepare($sql);
            self::bind($stmt, $params);
            $stmt->execute();
            return (int) self::pdo()->lastInsertId();
        });
    }

    /* ---------------- Procedurat e ruajtura ---------------- */

    /** Thirr një procedurë të ruajtur dhe kthen rreshtat e rezultatit të parë. */
    public static function call(string $procedure, array $params = []): array
    {
        return self::callMulti($procedure, $params)[0] ?? [];
    }

    /**
     * Thirr një procedurë që kthen disa grupe rezultatesh (nextRowset()).
     *
     * @return array<int, array> lista e grupeve të rezultateve
     */
    public static function callMulti(string $procedure, array $params = []): array
    {
        $placeholders = implode(',', array_fill(0, count($params), '?'));
        $sql = "CALL {$procedure}({$placeholders})";
        return self::guard(static function () use ($sql, $params): array {
            $stmt = self::pdo()->prepare($sql);
            self::bind($stmt, $params);
            $stmt->execute();
            $sets = [];
            do {
                if ($stmt->columnCount() > 0) {
                    $sets[] = $stmt->fetchAll();
                }
            } while ($stmt->nextRowset());
            $stmt->closeCursor();
            return $sets;
        });
    }

    /**
     * Procedurë me parametër OUT: sp_krijo_rezervim(..., @hf_out) dhe lexim i @hf_out.
     */
    public static function callWithOut(string $procedure, array $params, string $outVar): mixed
    {
        $placeholders = implode(',', array_fill(0, count($params), '?'));
        self::guard(static function () use ($procedure, $placeholders, $params, $outVar): void {
            $stmt = self::pdo()->prepare("CALL {$procedure}({$placeholders}, @{$outVar})");
            self::bind($stmt, $params);
            $stmt->execute();
            $stmt->closeCursor();
        });
        return self::value("SELECT @{$outVar}");
    }

    /* ---------------- Transaksionet ---------------- */

    /** Transaksion me rikthim automatik në rast gabimi. */
    public static function transaction(callable $callback): mixed
    {
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $result = $callback($pdo);
            $pdo->commit();
            return $result;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw self::translate($e);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /* ---------------- Ndihmës dhe gabimet ---------------- */

    /** Lidh parametrat (?) sipas tipit të vlerës: numër, null ose tekst. */
    private static function bind(PDOStatement $stmt, array $params): void
    {
        foreach (array_values($params) as $index => $value) {
            $type = match (true) {
                is_int($value), is_bool($value) => PDO::PARAM_INT,
                $value === null                 => PDO::PARAM_NULL,
                default                         => PDO::PARAM_STR,
            };
            $stmt->bindValue($index + 1, $value, $type);
        }
    }

    /** Ekzekuton një veprim me try/catch/finally dhe përkthen PDOException. */
    private static function guard(callable $action): mixed
    {
        try {
            return $action();
        } catch (PDOException $e) {
            throw self::translate($e);
        } finally {
            // Mbyllja e lidhjes bëhet automatikisht në fund të kërkesës.
        }
    }

    /** Përkthen gabimet e DB në mesazhe të kuptueshme (SIGNAL nga procedurat ruhen si të tilla). */
    public static function translate(PDOException $e): AppException
    {
        $sqlState = (string) ($e->errorInfo[0] ?? '');
        $driverCode = (int) ($e->errorInfo[1] ?? 0);

        if ($sqlState === '45000') {
            // Mesazhi i SIGNAL nga procedura e ruajtur (p.sh. konflikt orari)
            return new AppException(td((string) ($e->errorInfo[2] ?? 'Veprimi nuk u krye.')), 0, $e);
        }

        $message = match ($driverCode) {
            1062 => t('Ky regjistrim ekziston tashmë (duplikat).'),
            1451, 1452 => t('Veprimi nuk mund të kryhet sepse të dhënat janë të lidhura me regjistrime të tjera.'),
            default => t('Ndodhi një gabim gjatë përpunimit të të dhënave. Ju lutemi provoni përsëri.'),
        };
        Logger::error('Gabim i bazës së të dhënave', ['kodi' => $driverCode, 'sqlstate' => $sqlState, 'gabimi' => $e->getMessage()]);
        return new AppException($message, $driverCode, $e);
    }
}
