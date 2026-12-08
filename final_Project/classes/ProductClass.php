<?php
require_once __DIR__ . '/../core/db_class.php';

/** Product catalogue model: brands, categories and products. */
class ProductClass extends db_class
{
    /* ---------------------------- Brands ---------------------------- */
    public function get_brands(): array
    {
        return $this->fetch_all(
            'SELECT b.brand_id, b.brand_name, COUNT(p.product_id) AS product_count
             FROM brands b LEFT JOIN products p ON p.product_brand = b.brand_id
             GROUP BY b.brand_id ORDER BY b.brand_name'
        );
    }

    public function get_brand(int $id): ?array
    {
        return $this->fetch_one('SELECT * FROM brands WHERE brand_id = ?', [$id]);
    }

    public function brand_name_exists(string $name, ?int $exceptId = null): bool
    {
        return $this->fetch_one('SELECT brand_id FROM brands WHERE brand_name = ? AND brand_id <> ?', [$name, $exceptId ?? 0]) !== null;
    }

    public function add_brand(string $name): int
    {
        $this->execute('INSERT INTO brands (brand_name) VALUES (?)', [$name]);
        return $this->last_id();
    }

    public function update_brand(int $id, string $name): bool
    {
        $this->execute('UPDATE brands SET brand_name = ? WHERE brand_id = ?', [$name, $id]);
        return true;
    }

    public function delete_brand(int $id): bool
    {
        return $this->execute('DELETE FROM brands WHERE brand_id = ?', [$id]) > 0;
    }

    /* -------------------------- Categories -------------------------- */
    public function get_categories(): array
    {
        return $this->fetch_all(
            'SELECT c.cat_id, c.cat_name, COUNT(p.product_id) AS product_count
             FROM categories c LEFT JOIN products p ON p.product_cat = c.cat_id
             GROUP BY c.cat_id ORDER BY c.cat_id'
        );
    }

    public function get_category(int $id): ?array
    {
        return $this->fetch_one('SELECT * FROM categories WHERE cat_id = ?', [$id]);
    }

    public function category_name_exists(string $name, ?int $exceptId = null): bool
    {
        return $this->fetch_one('SELECT cat_id FROM categories WHERE cat_name = ? AND cat_id <> ?', [$name, $exceptId ?? 0]) !== null;
    }

    public function add_category(string $name): int
    {
        $this->execute('INSERT INTO categories (cat_name) VALUES (?)', [$name]);
        return $this->last_id();
    }

    public function update_category(int $id, string $name): bool
    {
        $this->execute('UPDATE categories SET cat_name = ? WHERE cat_id = ?', [$name, $id]);
        return true;
    }

    public function delete_category(int $id): bool
    {
        return $this->execute('DELETE FROM categories WHERE cat_id = ?', [$id]) > 0;
    }

    /* --------------------------- Products --------------------------- */
    /**
     * Product rows carry the price a shopper pays *now*:
     *   product_price      live price (own price, or a live sales-season price if lower)
     *   product_old_price  list price when the live price is below it, else NULL
     *   own_price / own_old_price   the values stored on the product (admin form)
     *   season_id / season_name / season_ends_at   the season that set the price, if any
     */
    private const FROM_PRODUCTS = ' FROM products p
        JOIN product_prices pp ON pp.product_id = p.product_id
        JOIN categories c ON c.cat_id = p.product_cat
        JOIN brands b ON b.brand_id = p.product_brand
        LEFT JOIN product_ratings pr ON pr.product_id = p.product_id';

    private const SELECT_PRODUCT = 'SELECT p.product_id, p.product_cat, p.product_brand, p.product_title, p.product_desc,
            p.product_image, p.product_keywords, p.product_specs, p.product_stock, p.is_featured, p.created_at,
            COALESCE(pr.avg_rating, 0) AS avg_rating, COALESCE(pr.review_count, 0) AS review_count,
            pp.sale_price AS product_price,
            IF(pp.sale_price < pp.list_price, pp.list_price, NULL) AS product_old_price,
            p.product_price AS own_price, p.product_old_price AS own_old_price,
            IF(pp.in_season, pp.season_id, NULL) AS season_id,
            IF(pp.in_season, pp.season_name, NULL) AS season_name,
            IF(pp.in_season, pp.season_ends_at, NULL) AS season_ends_at,
            c.cat_name, b.brand_name' . self::FROM_PRODUCTS;

    /**
     * Build WHERE clause for listing/search.
     * Filters: cat, brand, q (search), min, max.
     */
    private function build_filters(array $f, array &$params): string
    {
        $where = [];
        if (!empty($f['cat']))   { $where[] = 'p.product_cat = :cat';     $params[':cat'] = (int) $f['cat']; }
        if (!empty($f['brand'])) { $where[] = 'p.product_brand = :brand'; $params[':brand'] = (int) $f['brand']; }
        if (isset($f['min']) && $f['min'] !== '') { $where[] = 'pp.sale_price >= :min'; $params[':min'] = (string) (float) $f['min']; }
        if (isset($f['max']) && $f['max'] !== '') { $where[] = 'pp.sale_price <= :max'; $params[':max'] = (string) (float) $f['max']; }
        if (isset($f['stock_max']) && $f['stock_max'] !== '') { $where[] = 'p.product_stock <= :stock_max'; $params[':stock_max'] = (int) $f['stock_max']; }
        if (!empty($f['deals'])) { $where[] = 'pp.sale_price < pp.list_price'; }
        if (!empty($f['season'])) { $where[] = 'pp.in_season = 1 AND pp.season_id = :season'; $params[':season'] = (int) $f['season']; }
        if (!empty($f['own_discount'])) { $where[] = 'p.product_old_price IS NOT NULL'; }
        if (!empty($f['q'])) {
            $terms = preg_split('/\s+/', trim((string) $f['q']));
            foreach (array_slice($terms, 0, 6) as $i => $term) {
                // Native prepares can't reuse a placeholder, so each column gets its own.
                $like = '%' . addcslashes($term, '%_\\') . '%';
                $cols = ['p.product_title', 'p.product_keywords', 'c.cat_name', 'b.brand_name'];
                $parts = [];
                foreach ($cols as $j => $col) {
                    $parts[] = "$col LIKE :q{$i}_{$j}";
                    $params[":q{$i}_{$j}"] = $like;
                }
                $where[] = '(' . implode(' OR ', $parts) . ')';
            }
        }
        return $where ? ' WHERE ' . implode(' AND ', $where) : '';
    }

    private function order_by(string $sort): string
    {
        return match ($sort) {
            'price_asc'  => ' ORDER BY pp.sale_price ASC',
            'price_desc' => ' ORDER BY pp.sale_price DESC',
            'name'       => ' ORDER BY p.product_title ASC',
            'newest'     => ' ORDER BY p.created_at DESC, p.product_id DESC',
            'stock'      => ' ORDER BY p.product_stock ASC, p.product_title ASC',
            'rating'     => ' ORDER BY COALESCE(pr.avg_rating, 0) DESC, COALESCE(pr.review_count, 0) DESC, p.product_id ASC',
            'discount'   => ' ORDER BY (pp.list_price - pp.sale_price) / pp.list_price DESC, p.product_id ASC',
            default      => ' ORDER BY p.is_featured DESC, p.product_id ASC',
        };
    }

    public function get_products(array $filters = [], string $sort = '', int $limit = 12, int $offset = 0): array
    {
        $params = [];
        $sql = self::SELECT_PRODUCT . $this->build_filters($filters, $params) . $this->order_by($sort) . ' LIMIT :limit OFFSET :offset';
        $params[':limit'] = $limit;
        $params[':offset'] = $offset;
        return $this->fetch_all($sql, $params);
    }

    public function count_products(array $filters = []): int
    {
        $params = [];
        $sql = 'SELECT COUNT(*) n' . self::FROM_PRODUCTS . $this->build_filters($filters, $params);
        return (int) $this->fetch_one($sql, $params)['n'];
    }

    public function get_product(int $id): ?array
    {
        return $this->fetch_one(self::SELECT_PRODUCT . ' WHERE p.product_id = ?', [$id]);
    }

    /** Several products by id, in the order given (used by compare). */
    public function get_products_by_ids(array $ids): array
    {
        if (!$ids) return [];
        $in = implode(',', array_fill(0, count($ids), '?'));
        $rows = $this->fetch_all(self::SELECT_PRODUCT . " WHERE p.product_id IN ($in)", $ids);
        $byId = array_column($rows, null, 'product_id');
        return array_values(array_filter(array_map(fn($id) => $byId[$id] ?? null, $ids)));
    }

    public function get_featured(int $limit = 8): array
    {
        return $this->fetch_all(self::SELECT_PRODUCT . ' WHERE p.is_featured = 1 ORDER BY p.product_id LIMIT ?', [$limit]);
    }

    public function get_related(int $productId, int $catId, int $limit = 4): array
    {
        return $this->fetch_all(self::SELECT_PRODUCT . ' WHERE p.product_cat = ? AND p.product_id <> ? ORDER BY RAND() LIMIT ?', [$catId, $productId, $limit]);
    }

    public function add_product(array $d): int
    {
        $this->execute(
            'INSERT INTO products (product_cat, product_brand, product_title, product_price, product_old_price, product_desc, product_image, product_keywords, product_specs, product_stock, is_featured)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$d['cat'], $d['brand'], $d['title'], (string) $d['price'], $d['old_price'] === null ? null : (string) $d['old_price'], $d['desc'], $d['image'], $d['keywords'], $d['specs'], $d['stock'], $d['featured']]
        );
        return $this->last_id();
    }

    public function update_product(int $id, array $d): bool
    {
        $this->execute(
            'UPDATE products SET product_cat = ?, product_brand = ?, product_title = ?, product_price = ?, product_old_price = ?, product_desc = ?,
                    product_image = ?, product_keywords = ?, product_specs = ?, product_stock = ?, is_featured = ?
             WHERE product_id = ?',
            [$d['cat'], $d['brand'], $d['title'], (string) $d['price'], $d['old_price'] === null ? null : (string) $d['old_price'], $d['desc'], $d['image'], $d['keywords'], $d['specs'], $d['stock'], $d['featured'], $id]
        );
        return true;
    }

    /**
     * Mark products down by a percentage of their list price. The list price
     * becomes the "was" price, so a second markdown never compounds.
     */
    public function apply_discount(array $ids, int $percent): int
    {
        if (!$ids) return 0;
        $in = implode(',', array_fill(0, count($ids), '?'));
        $pdo = $this->db_conn();
        $pdo->beginTransaction();
        try {
            $this->execute("UPDATE products SET product_old_price = COALESCE(product_old_price, product_price) WHERE product_id IN ($in)", $ids);
            $n = $this->execute(
                // Whole cedis, unless rounding would wipe out a small discount.
                "UPDATE products SET product_price = IF(ROUND(product_old_price * (100 - ?) / 100, 0) BETWEEN 1 AND product_old_price - 0.01,
                                                        ROUND(product_old_price * (100 - ?) / 100, 0),
                                                        ROUND(product_old_price * (100 - ?) / 100, 2))
                 WHERE product_id IN ($in)",
                array_merge([$percent, $percent, $percent], $ids)
            );
            $pdo->commit();
            return $n;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /** Put products back to their list price and drop the "was" price. */
    public function clear_discount(array $ids): int
    {
        if (!$ids) return 0;
        $in = implode(',', array_fill(0, count($ids), '?'));
        // MySQL applies SET left to right, so the price is restored before the old price is cleared.
        return $this->execute(
            "UPDATE products SET product_price = COALESCE(product_old_price, product_price), product_old_price = NULL
             WHERE product_id IN ($in) AND product_old_price IS NOT NULL",
            $ids
        );
    }

    public function delete_product(int $id): bool
    {
        return $this->execute('DELETE FROM products WHERE product_id = ?', [$id]) > 0;
    }

    public function product_has_orders(int $id): bool
    {
        return $this->fetch_one('SELECT 1 FROM orderdetails WHERE product_id = ? LIMIT 1', [$id]) !== null;
    }

    /** Reduce stock; returns false if not enough stock is left. */
    public function reduce_stock(int $id, int $qty): bool
    {
        return $this->execute('UPDATE products SET product_stock = product_stock - ? WHERE product_id = ? AND product_stock >= ?', [$qty, $id, $qty]) > 0;
    }
}
