<?php
/*
 * AI declaration: Trade portal for dealers and corporate buyers
 *
 * AI Contribution: 40%
 * Independent Contribution: 60%
 *
 * AI-assisted sections:
 * - Suggested the trade account, quote, quote item and resource tables.
 * - Bulk order form with running totals.
 * - Quote pricing screen with the % quick fill.
 * - PDF upload checks.
 * - Styling of the trade pages.
 *
 * Independently developed:
 * - Trade portal requirements, taken from the project brief.
 * - Approval flow (Pending, Approved, Rejected) and the TIN and
 *   registration number rules.
 * - Quote lifecycle: requested, priced, accepted into checkout or
 *   withdrawn, valid for up to 90 days.
 * - Business invoices with the customer's TIN.
 * - Testing every flow.
 *
 * This declaration also covers:
 *   classes/TradeClass.php, actions/apply_trade_action.php,
 *   actions/review_trade_action.php, actions/bulk_order_action.php,
 *   actions/price_quote_action.php, actions/quote_response_action.php,
 *   actions/add_resource_action.php, actions/delete_resource_action.php,
 *   views/trade/index.php, views/trade/nav.php, views/trade/order.php,
 *   views/trade/quote.php, views/trade/quotes.php,
 *   views/trade/resources.php, views/admin/trade.php,
 *   views/admin/quotes.php, views/admin/resources.php
 */
require_once __DIR__ . '/../classes/TradeClass.php';
require_once __DIR__ . '/CartController.php';
require_once __DIR__ . '/OrderController.php';

const QUOTE_MAX_DAYS = 90;
const BULK_MAX_QTY   = 999;

function trade_model(): TradeClass
{
    static $m = null;
    return $m ??= new TradeClass();
}

function trade_business_types(): array { return TradeClass::BUSINESS_TYPES; }
function trade_resource_types(): array { return TradeClass::RESOURCE_TYPES; }

function get_trade_account_ctr(int $customerId): ?array
{
    static $cache = [];
    if (!array_key_exists($customerId, $cache)) $cache[$customerId] = trade_model()->get_account_by_customer($customerId);
    return $cache[$customerId];
}

function is_trade_approved(): bool
{
    if (!is_logged_in()) return false;
    $acc = get_trade_account_ctr((int) current_customer_id());
    return $acc !== null && $acc['status'] === 'Approved';
}

function require_trade(): void
{
    require_login();
    if (!is_trade_approved()) {
        flash('info', 'That page is for approved trade customers. Apply for a trade account below.');
        redirect('views/trade/index.php');
    }
}

function validate_trade_application(array $in): array
{
    $d = [
        'business_name'    => trim((string) ($in['business_name'] ?? '')),
        'business_type'    => (string) ($in['business_type'] ?? ''),
        'registration_no'  => strtoupper(preg_replace('/\s+/', '', (string) ($in['registration_no'] ?? ''))),
        'tin'              => strtoupper(preg_replace('/\s+/', '', (string) ($in['tin'] ?? ''))),
        'business_phone'   => preg_replace('/[\s-]/', '', (string) ($in['business_phone'] ?? '')),
        'business_address' => trim((string) ($in['business_address'] ?? '')),
        'region'           => (string) ($in['region'] ?? ''),
    ];
    $errors = [];
    if (mb_strlen($d['business_name']) < 2 || mb_strlen($d['business_name']) > 120 || !has_letters($d['business_name'], 2)) $errors[] = 'Enter your registered business name.';
    if (!in_array($d['business_type'], trade_business_types(), true))               $errors[] = 'Choose dealer, retailer or corporate buyer.';
    if (!preg_match('/^[A-Z]{2,3}[0-9]{6,12}$/', $d['registration_no']))              $errors[] = 'Enter the Registrar-General number, e.g. CS123456789.';
    if (!preg_match('/^[A-Z][0-9]{10}$/', $d['tin']))                                $errors[] = 'Enter the GRA TIN: a letter and 10 digits, e.g. C0012345678.';
    if (!preg_match('/^(\+233|0)[235][0-9]{8}$/', $d['business_phone']))            $errors[] = 'Enter a valid Ghana business phone number.';
    if (mb_strlen($d['business_address']) < 5 || mb_strlen($d['business_address']) > 255 || !has_letters($d['business_address'], 3)) $errors[] = 'Enter the business address (5–255 characters).';
    if (!in_array($d['region'], ghana_regions(), true))                         $errors[] = 'Choose a region.';
    return [$d, $errors];
}

function apply_trade_ctr(int $customerId, array $d): ?string
{
    $acc = trade_model()->get_account_by_customer($customerId);
    if ($acc && $acc['status'] === 'Approved') return 'Your trade account is already approved.';
    if ($acc && $acc['status'] === 'Pending')  return 'Your application is already waiting for review.';
    trade_model()->save_application($customerId, $d);
    return null;
}

function get_trade_accounts_ctr(string $status = ''): array
{
    return trade_model()->get_accounts(in_array($status, TradeClass::ACCOUNT_STATUSES, true) ? $status : '');
}
function trade_account_counts_ctr(): array { return trade_model()->count_accounts_by_status(); }

function review_trade_account_ctr(int $tradeId, string $status, string $note): bool
{
    $note = mb_substr(trim($note), 0, 255);
    return trade_model()->set_account_status($tradeId, $status, $note === '' ? null : $note);
}

function bulk_lines_from(array $raw): array
{
    $lines = [];
    foreach ($raw as $pid => $qty) {
        $pid = (int) $pid;
        $qty = (int) $qty;
        if ($pid > 0 && $qty > 0) $lines[$pid] = min($qty, BULK_MAX_QTY);
    }
    return array_map(null, array_keys($lines), array_values($lines));
}

function bulk_add_to_cart_ctr(array $lines): array
{
    $added = 0; $problems = [];
    foreach ($lines as [$pid, $qty]) {
        [$ok, $msg] = add_to_cart_ctr($pid, $qty);
        if ($ok && !str_starts_with($msg, 'Only')) { $added++; continue; }
        if ($ok) $added++;
        $problems[] = $msg;
    }
    return [$added, $problems];
}

function quote_status(array $q): string
{
    if ($q['status'] === 'Quoted' && $q['valid_until'] && $q['valid_until'] < date('Y-m-d')) return 'Expired';
    return $q['status'];
}

function request_quote_ctr(int $customerId, array $lines, string $note): int
{
    if (!$lines) throw new RuntimeException('Enter a quantity for at least one product.');
    if (count($lines) > 40) throw new RuntimeException('A quote can have up to 40 products.');
    $items = [];
    foreach ($lines as [$pid, $qty]) {
        $p = get_product_ctr($pid);
        if (!$p) throw new RuntimeException('One of the products is no longer available.');
        $items[] = [$pid, $qty, (float) $p['product_price']];
    }
    $note = mb_substr(trim($note), 0, 1000);
    $quoteNo = 'QT-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
    return trade_model()->create_quote($customerId, $quoteNo, $note === '' ? null : $note, $items);
}

function get_quote_ctr(int $quoteId, ?int $customerId = null): ?array { return trade_model()->get_quote($quoteId, $customerId); }
function get_quote_items_ctr(int $quoteId): array                     { return trade_model()->get_quote_items($quoteId); }
function get_my_quotes_ctr(int $customerId): array                    { return trade_model()->get_quotes($customerId); }
function get_all_quotes_ctr(string $status = ''): array               { return trade_model()->get_quotes(null, $status); }
function quote_counts_ctr(): array                                    { return trade_model()->count_quotes_by_status(); }

function price_quote_ctr(int $quoteId, array $rawPrices, string $validUntil, string $note): array
{
    $quote = get_quote_ctr($quoteId);
    if (!$quote) return ['Quote not found.'];
    if (!in_array($quote['status'], ['Requested', 'Quoted'], true)) return ['This quote can no longer be changed.'];
    $errors = []; $prices = [];
    foreach (get_quote_items_ctr($quoteId) as $item) {
        $raw = trim((string) ($rawPrices[$item['product_id']] ?? ''));
        if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $raw) || (float) $raw <= 0) {
            $errors[] = 'Enter a unit price for “' . $item['product_title'] . '”.';
            continue;
        }
        $prices[(int) $item['product_id']] = (float) $raw;
    }
    $d = DateTime::createFromFormat('Y-m-d', $validUntil);
    if (!$d || $d->format('Y-m-d') !== $validUntil || $validUntil < date('Y-m-d') || $validUntil > date('Y-m-d', strtotime('+' . QUOTE_MAX_DAYS . ' days'))) {
        $errors[] = 'The quote must be valid from today for up to ' . QUOTE_MAX_DAYS . ' days.';
    }
    if ($errors) return $errors;
    $note = mb_substr(trim($note), 0, 1000);
    trade_model()->price_quote($quoteId, $prices, $validUntil, $note === '' ? null : $note);
    return [];
}

function decline_quote_ctr(int $quoteId, string $note): bool
{
    $q = get_quote_ctr($quoteId);
    if (!$q || !in_array($q['status'], ['Requested', 'Quoted'], true)) return false;
    $note = mb_substr(trim($note), 0, 1000);
    trade_model()->set_quote_status($quoteId, 'Declined', $note === '' ? null : $note);
    return true;
}

function withdraw_quote_ctr(int $quoteId, int $customerId): bool
{
    $q = get_quote_ctr($quoteId, $customerId);
    if (!$q || !in_array($q['status'], ['Requested', 'Quoted'], true)) return false;
    trade_model()->set_quote_status($quoteId, 'Withdrawn');
    return true;
}

function payable_quote_ctr(int $quoteId, int $customerId): array
{
    $q = get_quote_ctr($quoteId, $customerId);
    if (!$q) throw new RuntimeException('Quote not found.');
    if (quote_status($q) === 'Expired') throw new RuntimeException('This quote has expired. Request a new one.');
    if ($q['status'] !== 'Quoted') throw new RuntimeException('This quote is not ready to order.');
    $items = get_quote_items_ctr($quoteId);
    foreach ($items as $i) {
        if ((int) $i['qty'] > (int) $i['product_stock']) {
            throw new RuntimeException('Only ' . $i['product_stock'] . ' of “' . $i['product_title'] . '” are in stock. Contact us to adjust the quote.');
        }
    }
    return [$q, $items];
}

function mark_quote_ordered_ctr(int $quoteId): void { trade_model()->set_quote_status($quoteId, 'Ordered'); }

function get_product_resources_ctr(int $productId): array { return trade_model()->get_resources($productId); }
function get_all_resources_ctr(): array                   { return trade_model()->get_resources(); }

function add_resource_ctr(array $in): ?string
{
    $pid   = (int) ($in['product_id'] ?? 0);
    $title = trim((string) ($in['title'] ?? ''));
    $type  = (string) ($in['resource_type'] ?? '');
    if (!get_product_ctr($pid)) return 'Choose a product.';
    if (mb_strlen($title) < 3 || mb_strlen($title) > 120 || !has_letters($title, 3)) return 'Give the file a title of 3–120 characters.';
    if (!in_array($type, trade_resource_types(), true)) return 'Choose a file type.';
    try {
        [$path, $size] = handle_pdf_upload('resource_file');
    } catch (RuntimeException $e) {
        return $e->getMessage();
    }
    trade_model()->add_resource($pid, $title, $type, $path, $size);
    return null;
}

function delete_resource_ctr(int $id): bool
{
    $r = trade_model()->get_resource($id);
    if (!$r) return false;
    trade_model()->delete_resource($id);
    delete_uploaded_pdf($r['file_path']);
    return true;
}
