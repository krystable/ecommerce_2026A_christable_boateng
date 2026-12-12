<?php
// AI declaration: see controllers/CustomerController.php (accounts).
require_once __DIR__ . '/../core/core.php';

if (is_logged_in()) redirect('views/account/my_account.php');

$pageTitle = 'Create an account';
include __DIR__ . '/layout/header.php';
?>

<div class="container page auth">
  <form class="panel form" method="post" action="<?= e(url('actions/register_action.php')) ?>" enctype="multipart/form-data" data-validate novalidate>
    <?= csrf_field() ?>
    <h1>Create your account</h1>
    <p class="muted">Track orders, save your delivery details and check out faster.</p>

    <div class="field">
      <label for="customer_name">Full name</label>
      <input id="customer_name" name="customer_name" required data-rule="name" value="<?= old('customer_name') ?>" autocomplete="name">
      <small class="field__error"></small>
    </div>
    <div class="field">
      <label for="customer_email">Email</label>
      <input id="customer_email" name="customer_email" type="email" required data-rule="email" value="<?= old('customer_email') ?>" autocomplete="email">
      <small class="field__error"></small>
    </div>
    <div class="field-row">
      <div class="field">
        <label for="password">Password</label>
        <input id="password" name="password" type="password" required data-rule="password" autocomplete="new-password">
        <small class="field__hint">8+ characters with A–Z, a–z, 0–9 and a symbol</small>
        <small class="field__error"></small>
      </div>
      <div class="field">
        <label for="confirm_password">Confirm password</label>
        <input id="confirm_password" name="confirm_password" type="password" required data-rule="match" data-match="password" autocomplete="new-password">
        <small class="field__error"></small>
      </div>
    </div>
    <div class="field-row">
      <div class="field">
        <label for="customer_country">Country</label>
        <input id="customer_country" name="customer_country" required data-rule="place" value="<?= old('customer_country', 'Ghana') ?>" autocomplete="country-name">
        <small class="field__error"></small>
      </div>
      <div class="field">
        <label for="customer_city">City / Town</label>
        <input id="customer_city" name="customer_city" required data-rule="place" value="<?= old('customer_city') ?>" autocomplete="address-level2">
        <small class="field__error"></small>
      </div>
    </div>
    <div class="field">
      <label for="customer_contact">Phone number</label>
      <input id="customer_contact" name="customer_contact" type="tel" required data-rule="phone" value="<?= old('customer_contact') ?>" placeholder="024 412 3456" autocomplete="tel">
      <small class="field__error"></small>
    </div>
    <div class="field">
      <label for="customer_image">Profile photo <span class="muted">(optional)</span></label>
      <input id="customer_image" name="customer_image" type="file" accept="image/jpeg,image/png,image/webp,image/gif" data-rule="image">
      <small class="field__error"></small>
    </div>

    <button class="btn btn--large btn--block" type="submit">Create account</button>
    <p class="center">Already have an account? <a href="<?= e(url('views/login.php')) ?>">Log in</a></p>
  </form>
</div>

<?php include __DIR__ . '/layout/footer.php'; ?>
