<?php
// AI declaration: see controllers/CustomerController.php (accounts).
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/CustomerController.php';

require_login();
$me = get_customer_ctr((int) current_customer_id());

$pageTitle = 'Edit profile';
include __DIR__ . '/../layout/header.php';
?>

<div class="container page auth">
  <form class="panel form" method="post" action="<?= e(url('actions/edit_account_action.php')) ?>" enctype="multipart/form-data" data-validate novalidate>
    <?= csrf_field() ?>
    <h1>Edit profile</h1>

    <div class="profile-photo">
      <img class="avatar avatar--sm" src="<?= e(image_url($me['customer_image'], 'images/customers/default.svg')) ?>" alt="">
      <div class="field">
        <label for="customer_image">Change photo</label>
        <input id="customer_image" name="customer_image" type="file" accept="image/jpeg,image/png,image/webp,image/gif" data-rule="image">
        <small class="field__error"></small>
        <?php if ($me['customer_image']): ?>
          <label class="check"><input type="checkbox" name="remove_image" value="1"> Remove current photo</label>
        <?php endif; ?>
      </div>
    </div>

    <div class="field">
      <label for="customer_name">Full name</label>
      <input id="customer_name" name="customer_name" required data-rule="name" value="<?= old('customer_name', $me['customer_name']) ?>">
      <small class="field__error"></small>
    </div>
    <div class="field">
      <label for="customer_email">Email</label>
      <input id="customer_email" name="customer_email" type="email" required data-rule="email" value="<?= old('customer_email', $me['customer_email']) ?>">
      <small class="field__error"></small>
    </div>
    <div class="field-row">
      <div class="field">
        <label for="customer_country">Country</label>
        <input id="customer_country" name="customer_country" required data-rule="place" value="<?= old('customer_country', $me['customer_country']) ?>">
        <small class="field__error"></small>
      </div>
      <div class="field">
        <label for="customer_city">City / Town</label>
        <input id="customer_city" name="customer_city" required data-rule="place" value="<?= old('customer_city', $me['customer_city']) ?>">
        <small class="field__error"></small>
      </div>
    </div>
    <div class="field">
      <label for="customer_contact">Phone number</label>
      <input id="customer_contact" name="customer_contact" type="tel" required data-rule="phone" value="<?= old('customer_contact', $me['customer_contact']) ?>">
      <small class="field__error"></small>
    </div>

    <div class="btn-row">
      <button class="btn btn--large" type="submit">Save changes</button>
      <a class="btn btn--large btn--ghost" href="<?= e(url('views/account/my_account.php')) ?>">Cancel</a>
    </div>
  </form>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
