<?php
// AI declaration: see controllers/OrderController.php (cart, checkout and payment).
require_once __DIR__ . '/../core/core.php';

require_login();

$reason = $_SESSION['payment_error'] ?? 'Your payment could not be completed.';
unset($_SESSION['payment_error']);

$pageTitle = 'Payment not completed';
include __DIR__ . '/layout/header.php';
?>

<div class="container page narrow">
  <div class="panel result result--fail">
    <div class="result__icon" aria-hidden="true">!</div>
    <h1>Payment not completed</h1>
    <p><?= e($reason) ?></p>
    <p class="muted">Your cart has been kept, so you can try again or choose a different payment method.</p>
    <div class="btn-row center">
      <a class="btn" href="<?= e(url('views/payment.php')) ?>">Try again</a>
      <a class="btn btn--ghost" href="<?= e(url('views/cart.php')) ?>">Back to cart</a>
    </div>
  </div>
</div>

<?php include __DIR__ . '/layout/footer.php'; ?>
