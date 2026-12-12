<?php
// AI declaration: see controllers/CustomerController.php (accounts).
require_once __DIR__ . '/../../core/core.php';

require_login();

$pageTitle = 'Change password';
include __DIR__ . '/../layout/header.php';
?>

<div class="container page auth">
  <form class="panel form" method="post" action="<?= e(url('actions/change_pass_action.php')) ?>" data-validate novalidate>
    <?= csrf_field() ?>
    <h1>Change password</h1>

    <div class="field">
      <label for="current_password">Current password</label>
      <input id="current_password" name="current_password" type="password" required data-rule="required" autocomplete="current-password">
      <small class="field__error"></small>
    </div>
    <div class="field">
      <label for="new_password">New password</label>
      <input id="new_password" name="new_password" type="password" required data-rule="password" autocomplete="new-password">
      <small class="field__hint">8+ characters with A–Z, a–z, 0–9 and a symbol</small>
      <small class="field__error"></small>
    </div>
    <div class="field">
      <label for="confirm_password">Confirm new password</label>
      <input id="confirm_password" name="confirm_password" type="password" required data-rule="match" data-match="new_password" autocomplete="new-password">
      <small class="field__error"></small>
    </div>

    <div class="btn-row">
      <button class="btn btn--large" type="submit">Update password</button>
      <a class="btn btn--large btn--ghost" href="<?= e(url('views/account/my_account.php')) ?>">Cancel</a>
    </div>
  </form>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
