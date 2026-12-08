<?php
/**
 * Base database class — connection and query helpers only.
 * Every model in classes/ extends this. No HTML is ever produced here.
 */
require_once __DIR__ . '/db_cred.php';

class db_class
{
    private static ?PDO $pdo = null;

    /** Return a shared PDO connection (created once per request). */
    public function db_conn(): PDO
    {
        if (self::$pdo === null) {
            $dsn = 'mysql:host=' . SERVER . ';port=' . DB_PORT . ';dbname=' . DATABASE . ';charset=utf8mb4';
            self::$pdo = new PDO($dsn, USERNAME, PASSWD, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            // Ghana is on UTC all year; keep MySQL's NOW() in step with PHP (Africa/Accra).
            self::$pdo->exec("SET time_zone = '+00:00'");
        }
        return self::$pdo;
    }

    /** Prepare + execute a statement with bound parameters. */
    protected function run(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->db_conn()->prepare($sql);
        foreach ($params as $key => $value) {
            $name = is_int($key) ? $key + 1 : $key;
            $type = is_int($value) ? PDO::PARAM_INT : (is_null($value) ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue($name, $value, $type);
        }
        $stmt->execute();
        return $stmt;
    }

    protected function fetch_one(string $sql, array $params = []): ?array
    {
        $row = $this->run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    protected function fetch_all(string $sql, array $params = []): array
    {
        return $this->run($sql, $params)->fetchAll();
    }

    /** Execute INSERT/UPDATE/DELETE and return affected rows. */
    protected function execute(string $sql, array $params = []): int
    {
        return $this->run($sql, $params)->rowCount();
    }

    protected function last_id(): int
    {
        return (int) $this->db_conn()->lastInsertId();
    }

    public function begin(): void    { $this->db_conn()->beginTransaction(); }
    public function commit(): void   { $this->db_conn()->commit(); }
    public function rollback(): void { if ($this->db_conn()->inTransaction()) $this->db_conn()->rollBack(); }
}
