<?php
// AI declaration: see core/core.php (core setup, database connection and security helpers).
require_once __DIR__ . '/db_cred.php';

// Pricing and rating queries used as subqueries (written in the code instead of database views,
// because the live server does not allow CREATE VIEW).
// Live season: the active season with the biggest discount that matches the product's category and brand.
// The shopper pays the lower of the product's own price and the season price.
const SQL_PRODUCT_PRICES = '(SELECT px.product_id,
        COALESCE(px.product_old_price, px.product_price) AS list_price,
        LEAST(px.product_price,
              COALESCE(ROUND(COALESCE(px.product_old_price, px.product_price) * (100 - sx.discount_pct) / 100, 0), px.product_price)) AS sale_price,
        (sx.season_id IS NOT NULL
         AND ROUND(COALESCE(px.product_old_price, px.product_price) * (100 - sx.discount_pct) / 100, 0) < px.product_price) AS in_season,
        sx.season_id, sx.season_name, sx.discount_pct AS season_pct, sx.ends_at AS season_ends_at
    FROM (SELECT p0.*,
                 (SELECT s0.season_id FROM sale_seasons s0
                   WHERE s0.is_active = 1 AND s0.starts_at <= NOW() AND s0.ends_at > NOW()
                     AND (s0.season_cat IS NULL OR s0.season_cat = p0.product_cat)
                     AND (s0.season_brand IS NULL OR s0.season_brand = p0.product_brand)
                   ORDER BY s0.discount_pct DESC, s0.season_id ASC LIMIT 1) AS live_season_id
          FROM products p0) px
    LEFT JOIN sale_seasons sx ON sx.season_id = px.live_season_id)';

// Average star rating and number of reviews for each product.
const SQL_PRODUCT_RATINGS = '(SELECT product_id, ROUND(AVG(rating), 1) AS avg_rating, COUNT(*) AS review_count
    FROM reviews GROUP BY product_id)';

class db_class
{
    private static ?PDO $pdo = null;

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
