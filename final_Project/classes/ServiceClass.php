<?php
require_once __DIR__ . '/../core/db_class.php';

/** After-sales service: warranty registrations and installation bookings. */
class ServiceClass extends db_class
{
    public const WARRANTY_STATUSES = ['Pending', 'Verified', 'Rejected'];
    public const INSTALL_STATUSES  = ['Requested', 'Scheduled', 'Completed', 'Cancelled'];
    public const TIME_SLOTS        = ['Morning' => '8am – 12pm', 'Afternoon' => '12pm – 4pm'];

    /* ---------------------------- Warranty ---------------------------- */
    public function serial_exists(string $serial): bool
    {
        return $this->fetch_one('SELECT 1 FROM warranty_registrations WHERE serial_no = ?', [$serial]) !== null;
    }

    public function register_warranty(int $customerId, int $productId, ?int $orderId, string $serial, string $date, string $from): int
    {
        $this->execute(
            'INSERT INTO warranty_registrations (customer_id, product_id, order_id, serial_no, purchase_date, purchased_from, status)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            // Purchases from this store are verified straight away against the order.
            [$customerId, $productId, $orderId, $serial, $date, $from, $orderId ? 'Verified' : 'Pending']
        );
        return $this->last_id();
    }

    private const SELECT_WARRANTY = 'SELECT w.*, DATE_ADD(w.purchase_date, INTERVAL 2 YEAR) AS expires_on,
            p.product_title, p.product_image, c.customer_name, c.customer_email, o.invoice_no
        FROM warranty_registrations w
        JOIN products p ON p.product_id = w.product_id
        JOIN customer c ON c.customer_id = w.customer_id
        LEFT JOIN orders o ON o.order_id = w.order_id';

    public function get_customer_warranties(int $customerId): array
    {
        return $this->fetch_all(self::SELECT_WARRANTY . ' WHERE w.customer_id = ? ORDER BY w.created_at DESC', [$customerId]);
    }

    public function get_all_warranties(): array
    {
        return $this->fetch_all(self::SELECT_WARRANTY . " ORDER BY FIELD(w.status, 'Pending', 'Verified', 'Rejected'), w.created_at DESC LIMIT 300");
    }

    public function set_warranty_status(int $id, string $status): bool
    {
        if (!in_array($status, self::WARRANTY_STATUSES, true)) return false;
        $this->execute('UPDATE warranty_registrations SET status = ? WHERE warranty_id = ?', [$status, $id]);
        return true;
    }

    /* -------------------------- Installation -------------------------- */
    public function booking_exists(int $orderId, int $productId): bool
    {
        return $this->fetch_one("SELECT 1 FROM installations WHERE order_id = ? AND product_id = ? AND status <> 'Cancelled'", [$orderId, $productId]) !== null;
    }

    public function book_installation(int $customerId, array $d): int
    {
        // A cancelled booking for the same item is replaced by the new one.
        $this->execute("DELETE FROM installations WHERE order_id = ? AND product_id = ? AND status = 'Cancelled'", [$d['order_id'], $d['product_id']]);
        $this->execute(
            'INSERT INTO installations (customer_id, order_id, product_id, preferred_date, time_slot, contact_phone, address, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$customerId, $d['order_id'], $d['product_id'], $d['preferred_date'], $d['time_slot'], $d['contact_phone'], $d['address'], $d['notes']]
        );
        return $this->last_id();
    }

    private const SELECT_INSTALL = 'SELECT i.*, p.product_title, p.product_image, c.customer_name, c.customer_email, o.invoice_no, o.shipping_region
        FROM installations i
        JOIN products p ON p.product_id = i.product_id
        JOIN customer c ON c.customer_id = i.customer_id
        JOIN orders o ON o.order_id = i.order_id';

    public function get_customer_installations(int $customerId): array
    {
        return $this->fetch_all(self::SELECT_INSTALL . ' WHERE i.customer_id = ? ORDER BY i.created_at DESC', [$customerId]);
    }

    public function get_all_installations(): array
    {
        return $this->fetch_all(self::SELECT_INSTALL . " ORDER BY FIELD(i.status, 'Requested', 'Scheduled', 'Completed', 'Cancelled'), i.preferred_date ASC LIMIT 300");
    }

    public function get_installation(int $id): ?array
    {
        return $this->fetch_one('SELECT * FROM installations WHERE install_id = ?', [$id]);
    }

    public function set_installation(int $id, string $status, ?string $date): bool
    {
        if (!in_array($status, self::INSTALL_STATUSES, true)) return false;
        $this->execute('UPDATE installations SET status = ?, scheduled_for = ? WHERE install_id = ?', [$status, $date, $id]);
        return true;
    }

    public function counts(): array
    {
        return $this->fetch_one("SELECT
                (SELECT COUNT(*) FROM warranty_registrations WHERE status = 'Pending') AS warranty_pending,
                (SELECT COUNT(*) FROM warranty_registrations) AS warranty_total,
                (SELECT COUNT(*) FROM installations WHERE status = 'Requested') AS install_requested,
                (SELECT COUNT(*) FROM installations WHERE status = 'Scheduled') AS install_scheduled") ?? [];
    }
}
