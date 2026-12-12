<?php
// AI declaration: see controllers/SeasonController.php (admin tools, orders, discounts and sales seasons).
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/ReviewController.php';

require_admin();

$low     = !empty($_GET['low']);
$reviews = get_all_reviews_ctr($low ? 2 : 5);
$sum     = review_summary_ctr();

$pageTitle  = 'Admin · Reviews';
$adminTab   = 'reviews';
$adminTitle = 'Ratings & reviews';
include __DIR__ . '/../layout/header.php';
?>

<div class="container page admin">
  <?php include __DIR__ . '/../layout/admin_nav.php'; ?>

  <div class="kpis kpis--seasons">
    <div class="kpi"><span>Reviews</span><strong><?= (int) $sum['total'] ?></strong></div>
    <div class="kpi"><span>Average rating</span><strong><?= e(number_format((float) $sum['average'], 1)) ?> ★</strong></div>
    <a class="kpi" href="<?= e(url('views/admin/reviews.php', ['low' => 1])) ?>"><span>1–2 star reviews</span><strong><?= (int) $sum['low'] ?></strong><small>Follow up with these customers</small></a>
    <a class="kpi" href="<?= e(url('views/all_products.php', ['sort' => 'rating'])) ?>" target="_blank" rel="noopener"><span>Top rated</span><strong>View ↗</strong></a>
  </div>

  <div class="panel">
    <div class="panel__head">
      <h2><?= $low ? 'Low ratings' : 'All reviews' ?></h2>
      <?php if ($low): ?><a href="<?= e(url('views/admin/reviews.php')) ?>">Show all</a><?php endif; ?>
    </div>
    <?php if (!$reviews): ?>
      <p class="muted">No reviews here.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="table table--cards">
          <thead><tr><th>Rating</th><th>Review</th><th>Product</th><th>Customer</th><th class="num"></th></tr></thead>
          <tbody>
            <?php foreach ($reviews as $r): ?>
              <tr>
                <td data-label="Rating"><?= stars_html((float) $r['rating']) ?></td>
                <td data-label="Review" class="table__title"><strong><?= e($r['review_title']) ?></strong><span class="muted small"><?= e(mb_strimwidth($r['review_body'], 0, 140, '…')) ?></span></td>
                <td data-label="Product"><a href="<?= e(url('views/single_product.php', ['id' => $r['product_id']])) ?>#reviews" target="_blank" rel="noopener"><?= e($r['product_title']) ?></a></td>
                <td data-label="Customer"><span class="cell-stack"><?= e($r['customer_name']) ?><span class="muted small"><?= e(date('j M Y', strtotime($r['created_at']))) ?><?= $r['verified'] ? ' · verified buyer' : '' ?></span></span></td>
                <td class="num actions">
                  <form method="post" action="<?= e(url('actions/delete_review_action.php')) ?>" data-confirm="Delete this review? Only remove reviews that break the rules (spam, abuse, personal data).">
                    <?= csrf_field() ?>
                    <input type="hidden" name="review_id" value="<?= (int) $r['review_id'] ?>">
                    <button class="btn btn--small btn--danger-ghost" type="submit">Delete</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
