<?php
// AI declaration: see controllers/CustomerController.php (accounts).
require_once __DIR__ . '/../../core/core.php';

require_login();
if (is_admin()) {
    flash('error', 'Administrator accounts can’t be deleted from the storefront.');
    redirect('views/account/my_account.php');
}

$pageTitle = 'Delete account';
include __DIR__ . '/../layout/header.php';
?>

<div class="container page auth">
  <form class="panel form" method="post" action="<?= e(url('actions/delete_account_action.php')) ?>" data-validate data-confirm="Permanently delete your account and order history? This cannot be undone." novalidate>
    <?= csrf_field() ?>
    <h1 class="danger">Delete account</h1>
    <p>This permanently deletes your profile, saved cart and order history. <strong>This can’t be undone.</strong></p>

    <div class="field">
      <label for="password">Your password</label>
      <input id="password" name="password" type="password" required data-rule="required" autocomplete="current-password">
      <small class="field__error"></small>
    </div>
    <div class="field">
      <label for="confirm">Type <strong>DELETE</strong> to confirm</label>
      <input id="confirm" name="confirm" required data-rule="delete" autocomplete="off">
      <small class="field__error"></small>
    </div>

    <div class="btn-row">
      <button class="btn btn--large btn--danger" type="submit">Delete my account</button>
      <a class="btn btn--large btn--ghost" href="<?= e(url('views/account/my_account.php')) ?>">Keep my account</a>
    </div>
  </form>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
