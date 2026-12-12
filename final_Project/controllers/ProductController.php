<?php
/*
 * AI declaration: Catalogue: brands, categories and products
 *
 * AI Contribution: 20%
 * Independent Contribution: 80%
 *
 * AI-assisted sections:
 * - Product specifications field and how the specs are read for comparing.
 * - Star ratings and season prices added to the product queries.
 * - Stricter name and title checks (letters required) in the security review.
 * - Styling of the admin brand, category and product pages.
 *
 * Independently developed:
 * - Adding, editing and deleting brands, categories and products,
 *   including delete protection when items are still in use.
 * - Product image upload and validation of prices and stock.
 * - Listing, search, filter, sort and pagination queries.
 * - Structure of the admin pages.
 *
 * This declaration also covers:
 *   classes/ProductClass.php, actions/add_brand_action.php,
 *   actions/update_brand_action.php, actions/delete_brand_action.php,
 *   actions/add_category_action.php, actions/update_category_action.php,
 *   actions/delete_category_action.php, actions/add_product_action.php,
 *   actions/update_product_action.php, actions/delete_product_action.php,
 *   views/admin/brand.php, views/admin/category.php,
 *   views/admin/product.php
 */
require_once __DIR__ . '/../classes/ProductClass.php';

function product_model(): ProductClass
{
    static $m = null;
    return $m ??= new ProductClass();
}

function get_all_brands_ctr(): array            { return product_model()->get_brands(); }
function get_brand_ctr(int $id): ?array         { return product_model()->get_brand($id); }
function add_brand_ctr(string $name): int       { return product_model()->add_brand($name); }
function update_brand_ctr(int $id, string $n): bool { return product_model()->update_brand($id, $n); }
function delete_brand_ctr(int $id): bool        { return product_model()->delete_brand($id); }
function brand_name_taken_ctr(string $n, ?int $except = null): bool { return product_model()->brand_name_exists($n, $except); }

function get_all_categories_ctr(): array        { return product_model()->get_categories(); }
function get_category_ctr(int $id): ?array      { return product_model()->get_category($id); }
function add_category_ctr(string $name): int    { return product_model()->add_category($name); }
function update_category_ctr(int $id, string $n): bool { return product_model()->update_category($id, $n); }
function delete_category_ctr(int $id): bool     { return product_model()->delete_category($id); }
function category_name_taken_ctr(string $n, ?int $except = null): bool { return product_model()->category_name_exists($n, $except); }

function validate_taxonomy_name(string $name): ?string
{
    if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9&\'(),. -]{1,99}$/', $name) || !has_letters($name, 2)) {
        return 'Names must be 2–100 characters, start with a letter or number, and use only letters, numbers, spaces and & . , - \' ( ).';
    }
    return null;
}

function listing_filters(array $q): array
{
    return [
        'cat'   => isset($q['cat'])   ? max(0, (int) $q['cat'])   : 0,
        'brand' => isset($q['brand']) ? max(0, (int) $q['brand']) : 0,
        'q'     => mb_substr(trim((string) ($q['q'] ?? '')), 0, 100),
        'min'   => isset($q['min']) && is_numeric($q['min']) ? (string) max(0, (float) $q['min']) : '',
        'max'   => isset($q['max']) && is_numeric($q['max']) ? (string) max(0, (float) $q['max']) : '',
        'deals' => !empty($q['deals']) ? 1 : 0,
        'season'=> isset($q['season']) ? max(0, (int) $q['season']) : 0,
    ];
}

function listing_sort(?string $sort): string
{
    return in_array($sort, ['price_asc', 'price_desc', 'name', 'newest', 'discount', 'rating'], true) ? $sort : '';
}

function get_products_page_ctr(array $filters, string $sort, int $page, int $perPage = PRODUCTS_PER_PAGE): array
{
    $total = product_model()->count_products($filters);
    $pages = max(1, (int) ceil($total / $perPage));
    $page  = min(max(1, $page), $pages);
    $items = product_model()->get_products($filters, $sort, $perPage, ($page - 1) * $perPage);
    return compact('items', 'total', 'page', 'pages');
}

function get_all_products_ctr(int $limit = 500): array { return product_model()->get_products([], 'newest', $limit, 0); }
function get_product_ctr(int $id): ?array              { return product_model()->get_product($id); }

function get_compare_products_ctr(string $raw): array
{
    $ids = array_slice(product_ids_from(explode(',', $raw)), 0, 4);
    return product_model()->get_products_by_ids($ids);
}

function product_specs(array $p): array
{
    $out = [];
    foreach (preg_split('/\n+/', (string) ($p['product_specs'] ?? '')) as $line) {
        $line = trim($line);
        if ($line === '') continue;
        [$k, $v] = array_pad(explode(':', $line, 2), 2, '');
        if (trim($v) === '') { $out[] = $line; continue; }
        $out[trim($k)] = trim($v);
    }
    return $out;
}

function star_parts(float $rating): array
{
    $full = (int) floor($rating);
    $half = ($rating - $full) >= 0.5 ? 1 : 0;
    return [$full, $half, 5 - $full - $half];
}

function get_featured_products_ctr(int $n = 8): array  { return product_model()->get_featured($n); }

function admin_products_ctr(array $q): array
{
    $f = [
        'q'         => mb_substr(trim((string) ($q['q'] ?? '')), 0, 100),
        'cat'       => max(0, (int) ($q['cat'] ?? 0)),
        'brand'     => max(0, (int) ($q['brand'] ?? 0)),
        'stock_max' => !empty($q['low']) ? LOW_STOCK_LEVEL : '',
        'deals'     => !empty($q['discounted']) ? 1 : 0,
    ];
    $sort = in_array($q['sort'] ?? '', ['price_asc', 'price_desc', 'name', 'newest', 'stock'], true) ? $q['sort'] : 'newest';
    return [$f, $sort, product_model()->get_products($f, $sort, 500, 0)];
}
function count_products_ctr(array $f = []): int { return product_model()->count_products($f); }
function low_stock_products_ctr(int $n = 6): array { return product_model()->get_products(['stock_max' => LOW_STOCK_LEVEL], 'stock', $n, 0); }

function get_deal_products_ctr(int $n = 8): array      { return product_model()->get_products(['deals' => 1], 'discount', $n, 0); }

function get_category_products_ctr(int $cat, int $n = 8): array { return product_model()->get_products(['cat' => $cat], '', $n, 0); }

function discount_percent(array $p): int
{
    $old = (float) ($p['product_old_price'] ?? 0);
    $now = (float) $p['product_price'];
    return $old > $now ? (int) round(($old - $now) / $old * 100) : 0;
}
function get_related_products_ctr(int $id, int $cat): array { return product_model()->get_related($id, $cat); }
function delete_product_ctr(int $id): bool             { return product_model()->delete_product($id); }
function product_has_orders_ctr(int $id): bool         { return product_model()->product_has_orders($id); }

function validate_product_input(array $in): array
{
    $d = [
        'cat'      => (int) ($in['product_cat'] ?? 0),
        'brand'    => (int) ($in['product_brand'] ?? 0),
        'title'    => trim((string) ($in['product_title'] ?? '')),
        'price'    => trim((string) ($in['product_price'] ?? '')),
        'old_price'=> trim((string) ($in['product_old_price'] ?? '')),
        'desc'     => trim((string) ($in['product_desc'] ?? '')),
        'keywords' => trim((string) ($in['product_keywords'] ?? '')),
        'specs'    => trim(str_replace("\r\n", "\n", (string) ($in['product_specs'] ?? ''))),
        'stock'    => trim((string) ($in['product_stock'] ?? '0')),
        'featured' => !empty($in['is_featured']) ? 1 : 0,
        'image'    => null,
    ];
    $errors = [];
    if (!get_category_ctr($d['cat'])) $errors[] = 'Choose a category.';
    if (!get_brand_ctr($d['brand']))  $errors[] = 'Choose a brand.';
    if (mb_strlen($d['title']) < 3 || mb_strlen($d['title']) > 200 || !has_letters($d['title'], 3)) $errors[] = 'Title must be 3–200 characters.';
    if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $d['price']) || (float) $d['price'] <= 0) $errors[] = 'Enter a valid price, e.g. 4599.00';
    if ($d['old_price'] !== '' && (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $d['old_price']) || (float) $d['old_price'] <= (float) $d['price'])) $errors[] = 'The “was” price must be higher than the selling price, or left empty.';
    if (!preg_match('/^\d{1,6}$/', $d['stock'])) $errors[] = 'Stock must be a whole number.';
    if (mb_strlen($d['desc']) > 5000)  $errors[] = 'Description is too long.';
    if (mb_strlen($d['keywords']) > 255) $errors[] = 'Keywords must be under 255 characters.';
    if (mb_strlen($d['specs']) > 3000) $errors[] = 'Specifications must be under 3,000 characters.';
    $d['specs'] = $d['specs'] === '' ? null : $d['specs'];
    $d['price'] = (float) $d['price'];
    $d['old_price'] = $d['old_price'] === '' ? null : (float) $d['old_price'];
    $d['stock'] = (int) $d['stock'];
    return [$d, $errors];
}

function add_product_ctr(array $d): int              { return product_model()->add_product($d); }
function update_product_ctr(int $id, array $d): bool { return product_model()->update_product($id, $d); }

function product_ids_from(array $raw): array
{
    return array_values(array_unique(array_filter(array_map('intval', $raw), fn($id) => $id > 0)));
}
function apply_discount_ctr(array $ids, int $percent): int { return product_model()->apply_discount($ids, $percent); }
function clear_discount_ctr(array $ids): int               { return product_model()->clear_discount($ids); }
