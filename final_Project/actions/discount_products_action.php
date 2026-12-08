<?php
/** Bulk markdown: apply a % off to selected products, or remove their discount. */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';

require_admin();
require_post_with_csrf('views/admin/product.php');

// Return to the same filtered product list.
parse_str((string) ($_POST['return'] ?? ''), $back);
$back = array_intersect_key($back, array_flip(['q', 'cat', 'brand', 'sort', 'low', 'discounted']));

$ids  = product_ids_from((array) ($_POST['product_ids'] ?? []));
$mode = (string) ($_POST['mode'] ?? '');

if (!$ids) {
    flash('error', 'Tick at least one product first.');
    redirect('views/admin/product.php', $back);
}

if ($mode === 'clear') {
    $n = clear_discount_ctr($ids);
    flash('success', $n ? "Removed the discount from $n product" . ($n === 1 ? '' : 's') . '; they are back at their list price.' : 'None of the selected products had a discount to remove.');
} elseif ($mode === 'apply') {
    $pct = (string) ($_POST['percent'] ?? '');
    if (!preg_match('/^\d{1,2}$/', $pct) || (int) $pct < 1 || (int) $pct > 90) {
        flash('error', 'Enter a discount between 1 and 90 percent.');
        redirect('views/admin/product.php', $back);
    }
    $n = apply_discount_ctr($ids, (int) $pct);
    flash('success', "$n product" . ($n === 1 ? '' : 's') . " now {$pct}% off the list price.");
} else {
    flash('error', 'Choose whether to apply or remove a discount.');
}
redirect('views/admin/product.php', $back);
