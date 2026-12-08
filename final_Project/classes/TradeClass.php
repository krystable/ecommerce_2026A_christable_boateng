<?php
require_once __DIR__ . '/../core/db_class.php';

/** Trade portal: business accounts, quote requests and product resources. */
class TradeClass extends db_class
{
    public const BUSINESS_TYPES = ['Dealer', 'Retailer', 'Corporate'];
    public const ACCOUNT_STATUSES = ['Pending', 'Approved', 'Rejected'];
    public const RESOURCE_TYPES = ['Manual', 'Brochure', 'Certificate', 'Spec sheet'];

    /* ------------------------- Trade accounts ------------------------- */
    public function get_account_by_customer(int $customerId): ?array
    {
        return $this->fetch_one('SELECT * FROM trade_accounts WHERE customer_id = ?', [$customerId]);
    }

    public function get_account(int $tradeId): ?array
    {
        return $this->fetch_one(
            'SELECT t.*, c.customer_name, c.customer_email FROM trade_accounts t JOIN customer c ON c.customer_id = t.customer_id WHERE t.trade_id = ?',
            [$tradeId]
        );
    }

    /** New application, or a fresh application after a rejection (goes back to Pending). */
    public function save_application(int $customerId, array $d): void
    {
        $this->execute(
            "INSERT INTO trade_accounts (customer_id, business_name, business_type, registration_no, tin, business_phone, business_address, region, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Pending')
             ON DUPLICATE KEY UPDATE business_name = VALUES(business_name), business_type = VALUES(business_type),
                 registration_no = VALUES(registration_no), tin = VALUES(tin), business_phone = VALUES(business_phone),
                 business_address = VALUES(business_address), region = VALUES(region), status = 'Pending',
                 admin_note = NULL, reviewed_at = NULL, created_at = CURRENT_TIMESTAMP",
            [$customerId, $d['business_name'], $d['business_type'], $d['registration_no'], $d['tin'], $d['business_phone'], $d['business_address'], $d['region']]
        );
    }

    public function get_accounts(string $status = ''): array
    {
        $sql = 'SELECT t.*, c.customer_name, c.customer_email,
                       (SELECT COUNT(*) FROM orders o WHERE o.customer_id = t.customer_id) AS order_count,
                       (SELECT COALESCE(SUM(o.order_amount), 0) FROM orders o WHERE o.customer_id = t.customer_id AND o.order_status <> \'Cancelled\') AS spend
                FROM trade_accounts t JOIN customer c ON c.customer_id = t.customer_id';
        $params = [];
        if ($status !== '') { $sql .= ' WHERE t.status = ?'; $params[] = $status; }
        return $this->fetch_all($sql . " ORDER BY FIELD(t.status, 'Pending', 'Approved', 'Rejected'), t.created_at DESC", $params);
    }

    public function set_account_status(int $tradeId, string $status, ?string $note): bool
    {
        if (!in_array($status, self::ACCOUNT_STATUSES, true)) return false;
        return $this->execute('UPDATE trade_accounts SET status = ?, admin_note = ?, reviewed_at = NOW() WHERE trade_id = ?', [$status, $note, $tradeId]) > 0;
    }

    public function count_accounts_by_status(): array
    {
        return array_column($this->fetch_all('SELECT status, COUNT(*) n FROM trade_accounts GROUP BY status'), 'n', 'status');
    }

    /* ----------------------------- Quotes ----------------------------- */
    /** $items: [[product_id, qty, list_price], ...]. Runs in a transaction. */
    public function create_quote(int $customerId, string $quoteNo, ?string $note, array $items): int
    {
        $this->begin();
        try {
            $this->execute('INSERT INTO quotes (quote_no, customer_id, customer_note) VALUES (?, ?, ?)', [$quoteNo, $customerId, $note]);
            $id = $this->last_id();
            foreach ($items as [$pid, $qty, $price]) {
                $this->execute('INSERT INTO quote_items (quote_id, product_id, qty, list_price) VALUES (?, ?, ?, ?)', [$id, $pid, $qty, (string) $price]);
            }
            $this->commit();
            return $id;
        } catch (Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    private const SELECT_QUOTE = "SELECT q.*, c.customer_name, c.customer_email, t.business_name, t.business_type,
            (SELECT COUNT(*) FROM quote_items i WHERE i.quote_id = q.quote_id) AS line_count,
            (SELECT COALESCE(SUM(i.qty), 0) FROM quote_items i WHERE i.quote_id = q.quote_id) AS unit_count,
            (SELECT COALESCE(SUM(i.qty * i.list_price), 0) FROM quote_items i WHERE i.quote_id = q.quote_id) AS list_total,
            (SELECT SUM(i.qty * i.quoted_price) FROM quote_items i WHERE i.quote_id = q.quote_id) AS quoted_total,
            (SELECT o.order_id FROM orders o WHERE o.quote_id = q.quote_id LIMIT 1) AS order_id
        FROM quotes q
        JOIN customer c ON c.customer_id = q.customer_id
        LEFT JOIN trade_accounts t ON t.customer_id = q.customer_id";

    public function get_quote(int $quoteId, ?int $customerId = null): ?array
    {
        $sql = self::SELECT_QUOTE . ' WHERE q.quote_id = ?';
        $params = [$quoteId];
        if ($customerId !== null) { $sql .= ' AND q.customer_id = ?'; $params[] = $customerId; }
        return $this->fetch_one($sql, $params);
    }

    public function get_quotes(?int $customerId = null, string $status = ''): array
    {
        $where = []; $params = [];
        if ($customerId !== null) { $where[] = 'q.customer_id = ?'; $params[] = $customerId; }
        if ($status !== '')       { $where[] = 'q.status = ?';      $params[] = $status; }
        $sql = self::SELECT_QUOTE . ($where ? ' WHERE ' . implode(' AND ', $where) : '');
        return $this->fetch_all($sql . " ORDER BY FIELD(q.status, 'Requested', 'Quoted', 'Ordered', 'Declined'), q.created_at DESC", $params);
    }

    public function get_quote_items(int $quoteId): array
    {
        return $this->fetch_all(
            'SELECT i.*, p.product_title, p.product_image, p.product_stock, b.brand_name, pp.sale_price AS current_price
             FROM quote_items i
             JOIN products p ON p.product_id = i.product_id
             JOIN brands b ON b.brand_id = p.product_brand
             JOIN product_prices pp ON pp.product_id = p.product_id
             WHERE i.quote_id = ? ORDER BY p.product_title',
            [$quoteId]
        );
    }

    /** Admin prices a quote: $prices = [product_id => unit price]. */
    public function price_quote(int $quoteId, array $prices, string $validUntil, ?string $note): void
    {
        $this->begin();
        try {
            foreach ($prices as $pid => $price) {
                $this->execute('UPDATE quote_items SET quoted_price = ? WHERE quote_id = ? AND product_id = ?', [(string) $price, $quoteId, (int) $pid]);
            }
            $this->execute("UPDATE quotes SET status = 'Quoted', valid_until = ?, admin_note = ?, quoted_at = NOW() WHERE quote_id = ?", [$validUntil, $note, $quoteId]);
            $this->commit();
        } catch (Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    public function set_quote_status(int $quoteId, string $status, ?string $note = null): void
    {
        $this->execute('UPDATE quotes SET status = ?, admin_note = COALESCE(?, admin_note) WHERE quote_id = ?', [$status, $note, $quoteId]);
    }

    public function count_quotes_by_status(): array
    {
        return array_column($this->fetch_all('SELECT status, COUNT(*) n FROM quotes GROUP BY status'), 'n', 'status');
    }

    /* --------------------------- Resources --------------------------- */
    public function get_resources(?int $productId = null): array
    {
        $sql = 'SELECT r.*, p.product_title FROM product_resources r JOIN products p ON p.product_id = r.product_id';
        $params = [];
        if ($productId !== null) { $sql .= ' WHERE r.product_id = ?'; $params[] = $productId; }
        return $this->fetch_all($sql . ' ORDER BY p.product_title, r.resource_type, r.title', $params);
    }

    public function get_resource(int $id): ?array
    {
        return $this->fetch_one('SELECT * FROM product_resources WHERE resource_id = ?', [$id]);
    }

    public function add_resource(int $productId, string $title, string $type, string $path, int $size): int
    {
        $this->execute('INSERT INTO product_resources (product_id, title, resource_type, file_path, file_size) VALUES (?, ?, ?, ?, ?)', [$productId, $title, $type, $path, $size]);
        return $this->last_id();
    }

    public function delete_resource(int $id): bool
    {
        return $this->execute('DELETE FROM product_resources WHERE resource_id = ?', [$id]) > 0;
    }
}
