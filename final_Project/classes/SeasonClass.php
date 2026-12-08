<?php
require_once __DIR__ . '/../core/db_class.php';

/** Sales seasons: time-boxed percentage discounts on all or part of the catalogue. */
class SeasonClass extends db_class
{
    /** Status is worked out in SQL so it always matches the pricing views. */
    private const SELECT_SEASON = "SELECT s.*, c.cat_name, b.brand_name,
            CASE WHEN s.is_active = 0 THEN 'Paused'
                 WHEN NOW() < s.starts_at THEN 'Scheduled'
                 WHEN NOW() >= s.ends_at THEN 'Ended'
                 ELSE 'Live' END AS status,
            (SELECT COUNT(*) FROM products p
              WHERE (s.season_cat IS NULL OR p.product_cat = s.season_cat)
                AND (s.season_brand IS NULL OR p.product_brand = s.season_brand)) AS product_count
        FROM sale_seasons s
        LEFT JOIN categories c ON c.cat_id = s.season_cat
        LEFT JOIN brands b ON b.brand_id = s.season_brand";

    public function get_seasons(): array
    {
        // Live first, then upcoming, then paused, then finished; newest dates first within each.
        return $this->fetch_all(self::SELECT_SEASON . "
            ORDER BY FIELD(status, 'Live', 'Scheduled', 'Paused', 'Ended'), s.starts_at DESC, s.season_id DESC");
    }

    public function get_season(int $id): ?array
    {
        return $this->fetch_one(self::SELECT_SEASON . ' WHERE s.season_id = ?', [$id]);
    }

    /** Live seasons, biggest discount first. */
    public function get_live_seasons(): array
    {
        return $this->fetch_all(self::SELECT_SEASON . "
            WHERE s.is_active = 1 AND s.starts_at <= NOW() AND s.ends_at > NOW()
            ORDER BY s.discount_pct DESC, s.ends_at ASC");
    }

    public function add_season(array $d): int
    {
        $this->execute(
            'INSERT INTO sale_seasons (season_name, season_tagline, discount_pct, season_cat, season_brand, starts_at, ends_at, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$d['name'], $d['tagline'], $d['pct'], $d['cat'], $d['brand'], $d['starts'], $d['ends'], $d['active']]
        );
        return $this->last_id();
    }

    public function update_season(int $id, array $d): bool
    {
        $this->execute(
            'UPDATE sale_seasons SET season_name = ?, season_tagline = ?, discount_pct = ?, season_cat = ?, season_brand = ?,
                    starts_at = ?, ends_at = ?, is_active = ? WHERE season_id = ?',
            [$d['name'], $d['tagline'], $d['pct'], $d['cat'], $d['brand'], $d['starts'], $d['ends'], $d['active'], $id]
        );
        return true;
    }

    public function set_active(int $id, bool $active): bool
    {
        return $this->execute('UPDATE sale_seasons SET is_active = ? WHERE season_id = ?', [$active ? 1 : 0, $id]) > 0;
    }

    /** End a season now (keeps it in the history). */
    public function end_now(int $id): bool
    {
        return $this->execute('UPDATE sale_seasons SET ends_at = GREATEST(starts_at + INTERVAL 1 SECOND, NOW()) WHERE season_id = ? AND ends_at > NOW()', [$id]) > 0;
    }

    public function delete_season(int $id): bool
    {
        return $this->execute('DELETE FROM sale_seasons WHERE season_id = ?', [$id]) > 0;
    }
}
