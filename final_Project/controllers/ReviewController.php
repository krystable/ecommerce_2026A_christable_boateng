<?php
/** Review controller: validation and permission checks for ratings and reviews. */
require_once __DIR__ . '/../classes/ReviewClass.php';
require_once __DIR__ . '/ProductController.php';

function review_model(): ReviewClass
{
    static $m = null;
    return $m ??= new ReviewClass();
}

function get_product_reviews_ctr(int $productId): array          { return review_model()->get_product_reviews($productId); }
function rating_breakdown_ctr(int $productId): array             { return review_model()->breakdown($productId); }
function get_my_review_ctr(int $productId, int $cid): ?array     { return review_model()->get_customer_review($productId, $cid); }
function get_all_reviews_ctr(int $maxRating = 5): array           { return review_model()->get_all_reviews(max(1, min(5, $maxRating))); }
function review_summary_ctr(): array                              { return review_model()->summary(); }

/** Validate a review form. Returns [data, errors]. */
function validate_review_input(array $in): array
{
    $d = [
        'product_id' => (int) ($in['product_id'] ?? 0),
        'rating'     => (int) ($in['rating'] ?? 0),
        'title'      => trim((string) ($in['review_title'] ?? '')),
        'body'       => trim((string) ($in['review_body'] ?? '')),
    ];
    $errors = [];
    if (!get_product_ctr($d['product_id']))                            $errors[] = 'That product no longer exists.';
    if ($d['rating'] < 1 || $d['rating'] > 5)                          $errors[] = 'Choose a rating from 1 to 5 stars.';
    if (mb_strlen($d['title']) < 3 || mb_strlen($d['title']) > 100)    $errors[] = 'Give your review a title of 3–100 characters.';
    if (mb_strlen($d['body']) < 10 || mb_strlen($d['body']) > 2000)    $errors[] = 'Write at least 10 characters (up to 2,000).';
    return [$d, $errors];
}

function save_review_ctr(int $customerId, array $d): void
{
    review_model()->save_review($d['product_id'], $customerId, $d['rating'], $d['title'], $d['body']);
}

/** Customers may delete their own review; admins may delete any. Returns the product id or null. */
function delete_review_ctr(int $reviewId, int $customerId, bool $isAdmin): ?int
{
    $r = review_model()->get_review($reviewId);
    if (!$r || (!$isAdmin && (int) $r['customer_id'] !== $customerId)) return null;
    review_model()->delete_review($reviewId);
    return (int) $r['product_id'];
}
