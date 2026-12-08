<?php
/** Service controller: warranty registration and installation booking rules. */
require_once __DIR__ . '/../classes/ServiceClass.php';
require_once __DIR__ . '/OrderController.php';

const WARRANTY_YEARS = 2;

function service_model(): ServiceClass
{
    static $m = null;
    return $m ??= new ServiceClass();
}

function install_time_slots(): array      { return ServiceClass::TIME_SLOTS; }
function install_statuses(): array        { return ServiceClass::INSTALL_STATUSES; }
function warranty_statuses(): array       { return ServiceClass::WARRANTY_STATUSES; }

/** Products that need a technician: TVs (wall mounting), ACs, washing machines, cookers and dishwashers. */
function is_installable(string $title, string $catName = ''): bool
{
    return (bool) preg_match('/\b(tv|television|laser|air condition|washing|washer|cooker|dishwasher)/i', $title . ' ' . $catName);
}

/** Order items (from get_order_items_ctr) that can be installed. */
function installable_items_ctr(array $items): array
{
    return array_values(array_filter($items, fn($i) => is_installable((string) $i['product_title'])));
}

/** Free for split ACs and TVs 65" and above; others pay the technician's call-out fee. */
function installation_fee_label(string $title): string
{
    if (preg_match('/air condition/i', $title)) return 'Free installation';
    if (preg_match('/(\d{2,3})"/', $title, $m) && (int) $m[1] >= 65) return 'Free wall mounting';
    return 'GH₵ 150 call-out fee, paid to the technician';
}

/**
 * Items the customer bought (non-cancelled orders) for the warranty and
 * installation forms: each with order_id, invoice_no, product_id, title, installable, booked.
 */
function service_items_ctr(int $customerId): array
{
    $out = [];
    foreach (get_customer_orders_ctr($customerId) as $o) {
        if ($o['order_status'] === 'Cancelled') continue;
        foreach (get_order_items_ctr((int) $o['order_id']) as $i) {
            $out[] = [
                'order_id' => (int) $o['order_id'], 'invoice_no' => $o['invoice_no'], 'order_date' => $o['order_date'],
                'order_status' => $o['order_status'], 'address' => $o['shipping_address'] . ', ' . $o['shipping_city'],
                'phone' => $o['shipping_phone'], 'product_id' => (int) $i['product_id'], 'product_title' => $i['product_title'],
                'installable' => is_installable((string) $i['product_title']),
                'booked' => service_model()->booking_exists((int) $o['order_id'], (int) $i['product_id']),
            ];
        }
    }
    return $out;
}

/* ---------------------------- Warranty ---------------------------- */
/** Validate a warranty registration. Returns [data, errors]. */
function validate_warranty_input(int $customerId, array $in): array
{
    $source = (string) ($in['source'] ?? 'order');
    $d = [
        'serial'   => strtoupper(preg_replace('/\s+/', '', (string) ($in['serial_no'] ?? ''))),
        'order_id' => null,
        'product_id' => 0,
        'date'     => (string) ($in['purchase_date'] ?? ''),
        'from'     => trim((string) ($in['purchased_from'] ?? '')),
    ];
    $errors = [];
    if ($source === 'order') {
        // "orderId:productId" from the list of the customer's own purchases.
        [$oid, $pid] = array_map('intval', array_pad(explode(':', (string) ($in['order_item'] ?? '')), 2, 0));
        $order = get_order_ctr($oid, $customerId);
        $match = $order ? array_filter(get_order_items_ctr($oid), fn($i) => (int) $i['product_id'] === $pid) : [];
        if (!$order || !$match || $order['order_status'] === 'Cancelled') {
            $errors[] = 'Choose a product from your orders.';
        } else {
            $d['order_id'] = $oid;
            $d['product_id'] = $pid;
            $d['date'] = date('Y-m-d', strtotime($order['order_date']));
            $d['from'] = 'Hisense Ghana online store';
        }
    } else {
        $d['product_id'] = (int) ($in['product_id'] ?? 0);
        if (!get_product_ctr($d['product_id'])) $errors[] = 'Choose the product you bought.';
        $dt = DateTime::createFromFormat('Y-m-d', $d['date']);
        if (!$dt || $dt->format('Y-m-d') !== $d['date'] || $d['date'] > date('Y-m-d')) {
            $errors[] = 'Enter the purchase date (not in the future).';
        } elseif ($d['date'] < date('Y-m-d', strtotime('-' . WARRANTY_YEARS . ' years'))) {
            $errors[] = 'Products bought more than ' . WARRANTY_YEARS . ' years ago are out of warranty.';
        }
        if (mb_strlen($d['from']) < 3 || mb_strlen($d['from']) > 100) $errors[] = 'Enter the shop or dealer you bought from.';
    }
    if (!preg_match('/^[A-Z0-9-]{8,30}$/', $d['serial'])) {
        $errors[] = 'Enter the serial number from the label on the product (8–30 letters and numbers).';
    } elseif (service_model()->serial_exists($d['serial'])) {
        $errors[] = 'That serial number is already registered. Contact us if this is your product.';
    }
    return [$d, $errors];
}

function register_warranty_ctr(int $customerId, array $d): int
{
    return service_model()->register_warranty($customerId, $d['product_id'], $d['order_id'], $d['serial'], $d['date'], $d['from']);
}

function get_my_warranties_ctr(int $customerId): array { return service_model()->get_customer_warranties($customerId); }
function get_all_warranties_ctr(): array               { return service_model()->get_all_warranties(); }
function set_warranty_status_ctr(int $id, string $s): bool { return service_model()->set_warranty_status($id, $s); }

/* -------------------------- Installation -------------------------- */
/** Validate an installation booking. Returns [data, errors]. */
function validate_installation_input(int $customerId, array $in): array
{
    [$oid, $pid] = array_map('intval', array_pad(explode(':', (string) ($in['order_item'] ?? '')), 2, 0));
    $d = [
        'order_id'       => $oid,
        'product_id'     => $pid,
        'preferred_date' => (string) ($in['preferred_date'] ?? ''),
        'time_slot'      => (string) ($in['time_slot'] ?? ''),
        'contact_phone'  => preg_replace('/[\s-]/', '', (string) ($in['contact_phone'] ?? '')),
        'address'        => trim((string) ($in['address'] ?? '')),
        'notes'          => trim((string) ($in['notes'] ?? '')),
    ];
    $errors = [];
    $order = get_order_ctr($oid, $customerId);
    $item  = $order ? array_values(array_filter(get_order_items_ctr($oid), fn($i) => (int) $i['product_id'] === $pid)) : [];
    if (!$order || !$item || $order['order_status'] === 'Cancelled') {
        $errors[] = 'Choose an item from your orders.';
    } elseif (!is_installable((string) $item[0]['product_title'])) {
        $errors[] = 'That product does not need installation.';
    } elseif (service_model()->booking_exists($oid, $pid)) {
        $errors[] = 'Installation for that item is already booked.';
    }
    $dt = DateTime::createFromFormat('Y-m-d', $d['preferred_date']);
    $min = date('Y-m-d', strtotime('+2 days'));
    $max = date('Y-m-d', strtotime('+60 days'));
    if (!$dt || $dt->format('Y-m-d') !== $d['preferred_date'] || $d['preferred_date'] < $min || $d['preferred_date'] > $max) {
        $errors[] = 'Choose a date from ' . date('j M', strtotime($min)) . ' to ' . date('j M Y', strtotime($max)) . '.';
    } elseif ($dt->format('N') === '7') {
        $errors[] = 'Technicians do not work on Sundays. Choose another day.';
    }
    if (!array_key_exists($d['time_slot'], install_time_slots())) $errors[] = 'Choose a morning or afternoon visit.';
    if (!preg_match('/^(\+233|0)[235][0-9]{8}$/', $d['contact_phone'])) $errors[] = 'Enter a Ghana phone number for the technician.';
    if (mb_strlen($d['address']) < 5 || mb_strlen($d['address']) > 255) $errors[] = 'Enter the installation address (5–255 characters).';
    if (mb_strlen($d['notes']) > 500) $errors[] = 'Notes must be under 500 characters.';
    $d['notes'] = $d['notes'] === '' ? null : $d['notes'];
    return [$d, $errors];
}

function book_installation_ctr(int $customerId, array $d): int { return service_model()->book_installation($customerId, $d); }
function get_my_installations_ctr(int $customerId): array      { return service_model()->get_customer_installations($customerId); }
function get_all_installations_ctr(): array                    { return service_model()->get_all_installations(); }
function service_counts_ctr(): array                           { return service_model()->counts(); }

/** Customer cancels their own booking (only before the visit). */
function cancel_installation_ctr(int $id, int $customerId): bool
{
    $b = service_model()->get_installation($id);
    if (!$b || (int) $b['customer_id'] !== $customerId || !in_array($b['status'], ['Requested', 'Scheduled'], true)) return false;
    return service_model()->set_installation($id, 'Cancelled', $b['scheduled_for']);
}

/** Admin sets status and, for Scheduled, the confirmed visit date. Returns an error or null. */
function update_installation_ctr(int $id, string $status, string $date): ?string
{
    $b = service_model()->get_installation($id);
    if (!$b) return 'Booking not found.';
    if (!in_array($status, install_statuses(), true)) return 'Invalid status.';
    $date = $date === '' ? null : $date;
    if ($date !== null) {
        $dt = DateTime::createFromFormat('Y-m-d', $date);
        if (!$dt || $dt->format('Y-m-d') !== $date) return 'Enter a valid visit date.';
    }
    if ($status === 'Scheduled' && $date === null) $date = $b['preferred_date'];
    service_model()->set_installation($id, $status, $date);
    return null;
}
