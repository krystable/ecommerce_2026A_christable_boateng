<?php
require_once __DIR__ . '/../core/db_class.php';

/** Orders, order details and payments. */
class OrderClass extends db_class
{
    /** "Confirmed" is the first status of a cash-on-delivery order; online orders start at "Paid". */
    public const STATUSES = ['Confirmed', 'Paid', 'Processing', 'Out for delivery', 'Delivered', 'Cancelled'];

    public function create_order(int $customerId, string $invoice, float $amount, float $deliveryFee, array $ship,
                                 string $status = 'Paid', string $paymentType = 'Online', ?int $quoteId = null): int
    {
        $this->execute(
            'INSERT INTO orders (customer_id, invoice_no, order_date, order_status, order_amount, delivery_fee,
                                 shipping_name, shipping_phone, shipping_address, shipping_city, shipping_region, payment_type, quote_id)
             VALUES (?, ?, NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$customerId, $invoice, $status, (string) $amount, (string) $deliveryFee,
             $ship['name'], $ship['phone'], $ship['address'], $ship['city'], $ship['region'], $paymentType, $quoteId]
        );
        $id = $this->last_id();
        $this->log_status($id, $status);
        return $id;
    }

    public function log_status(int $orderId, string $status): void
    {
        $this->execute('INSERT INTO order_status_log (order_id, status, changed_at) VALUES (?, ?, NOW())', [$orderId, $status]);
    }

    /** Status history, oldest first. */
    public function get_status_log(int $orderId): array
    {
        return $this->fetch_all('SELECT status, changed_at FROM order_status_log WHERE order_id = ? ORDER BY changed_at, log_id', [$orderId]);
    }

    public function has_payment(int $orderId): bool
    {
        return $this->fetch_one('SELECT 1 FROM payment WHERE order_id = ?', [$orderId]) !== null;
    }

    public function add_order_detail(int $orderId, int $productId, int $qty, float $unitPrice): void
    {
        $this->execute('INSERT INTO orderdetails (order_id, product_id, qty, unit_price) VALUES (?, ?, ?, ?)', [$orderId, $productId, $qty, (string) $unitPrice]);
    }

    public function record_payment(int $customerId, int $orderId, float $amount, string $method, string $reference, string $currency = 'GHS'): int
    {
        $this->execute(
            'INSERT INTO payment (amt, customer_id, order_id, currency, payment_date, payment_method, transaction_ref) VALUES (?, ?, ?, ?, NOW(), ?, ?)',
            [(string) $amount, $customerId, $orderId, $currency, $method, $reference]
        );
        return $this->last_id();
    }

    public function reference_used(string $reference): bool
    {
        return $this->fetch_one('SELECT pay_id FROM payment WHERE transaction_ref = ?', [$reference]) !== null;
    }

    public function get_order(int $orderId, ?int $customerId = null): ?array
    {
        $sql = 'SELECT o.*, c.customer_name, c.customer_email, pay.payment_method, pay.transaction_ref, pay.amt AS paid_amount
                FROM orders o
                JOIN customer c ON c.customer_id = o.customer_id
                LEFT JOIN payment pay ON pay.order_id = o.order_id
                WHERE o.order_id = ?';
        $params = [$orderId];
        if ($customerId !== null) {
            $sql .= ' AND o.customer_id = ?';
            $params[] = $customerId;
        }
        return $this->fetch_one($sql, $params);
    }

    public function get_order_items(int $orderId): array
    {
        return $this->fetch_all(
            'SELECT od.qty, od.unit_price, (od.qty * od.unit_price) AS line_total, p.product_id, p.product_title, p.product_image
             FROM orderdetails od JOIN products p ON p.product_id = od.product_id
             WHERE od.order_id = ?',
            [$orderId]
        );
    }

    public function get_customer_orders(int $customerId): array
    {
        return $this->fetch_all(
            'SELECT o.*, (SELECT COALESCE(SUM(qty),0) FROM orderdetails WHERE order_id = o.order_id) AS item_count
             FROM orders o WHERE o.customer_id = ? ORDER BY o.order_date DESC',
            [$customerId]
        );
    }

    public function get_all_orders(int $limit = 100): array
    {
        return $this->fetch_all(
            'SELECT o.*, c.customer_name, c.customer_email,
                    (SELECT COALESCE(SUM(qty),0) FROM orderdetails WHERE order_id = o.order_id) AS item_count
             FROM orders o JOIN customer c ON c.customer_id = o.customer_id
             ORDER BY o.order_date DESC LIMIT ?',
            [$limit]
        );
    }

    public function update_status(int $orderId, string $status): bool
    {
        if (!in_array($status, self::STATUSES, true)) return false;
        $n = $this->execute('UPDATE orders SET order_status = ? WHERE order_id = ? AND order_status <> ?', [$status, $orderId, $status]);
        if ($n > 0) $this->log_status($orderId, $status);
        return true;
    }

    /** Revenue and units per category (excluding cancelled orders). */
    public function sales_by_category(): array
    {
        return $this->fetch_all(
            "SELECT c.cat_name, SUM(d.qty) AS units, SUM(d.qty * d.unit_price) AS revenue
             FROM orderdetails d
             JOIN orders o     ON o.order_id = d.order_id AND o.order_status <> 'Cancelled'
             JOIN products p   ON p.product_id = d.product_id
             JOIN categories c ON c.cat_id = p.product_cat
             GROUP BY c.cat_id, c.cat_name ORDER BY revenue DESC"
        );
    }

    public function count_by_status(): array
    {
        $rows = $this->fetch_all('SELECT order_status, COUNT(*) n FROM orders GROUP BY order_status');
        return array_column($rows, 'n', 'order_status');
    }

    public function sales_summary(): array
    {
        return $this->fetch_one(
            "SELECT COUNT(*) AS orders, COALESCE(SUM(order_amount),0) AS revenue
             FROM orders WHERE order_status <> 'Cancelled'"
        ) ?? ['orders' => 0, 'revenue' => 0];
    }
}
