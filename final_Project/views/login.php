<?php
// AI declaration: see controllers/CustomerController.php (accounts).
require_once __DIR__ . '/../core/core.php';

if (is_logged_in()) redirect('views/account/my_account.php');

$pageTitle = 'Log in';
include __DIR__ . '/layout/header.php';
?>

<div class="container page auth">
  <form class="panel form" method="post" action="<?= e(url('actions/login_action.php')) ?>" data-validate novalidate>
    <?= csrf_field() ?>
    <h1>Welcome back</h1>
    <p class="muted">Log in to check out and track your orders.</p>

    <div class="field">
      <label for="customer_email">Email</label>
      <input id="customer_email" name="customer_email" type="email" required data-rule="email" value="<?= old('customer_email') ?>" autocomplete="email" autofocus>
      <small class="field__error"></small>
    </div>
    <div class="field">
      <label for="password">Password</label>
      <div class="password-wrap">
        <input id="password" name="password" type="password" required data-rule="required" autocomplete="current-password">
        <button type="button" class="link-btn" data-toggle-password="password">Show</button>
      </div>
      <small class="field__error"></small>
    </div>

    <button class="btn btn--large btn--block" type="submit">Log in</button>
    <p class="center">New to Hisense Ghana? <a href="<?= e(url('views/register.php')) ?>">Create an account</a></p>
  </form>
</div>

<?php include __DIR__ . '/layout/footer.php'; ?>
