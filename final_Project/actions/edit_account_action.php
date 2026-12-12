<?php
// AI declaration: see controllers/CustomerController.php (accounts).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CustomerController.php';

require_login();
require_post_with_csrf('views/account/edit_account.php');

$id = (int) current_customer_id();
$current = get_customer_ctr($id);
[$data, $errors] = validate_customer_input($_POST, false, $id);

$image = $current['customer_image'];
if (!$errors) {
    try {
        $new = handle_image_upload('customer_image', 'customers');
        if ($new) {
            delete_uploaded_image($image);
            $image = $new;
        }
    } catch (RuntimeException $e) {
        $errors[] = $e->getMessage();
    }
}
if (!$errors && !empty($_POST['remove_image'])) {
    delete_uploaded_image($image);
    $image = null;
}

if ($errors) {
    foreach ($errors as $err) flash('error', $err);
    redirect('views/account/edit_account.php');
}

edit_customer_ctr($id, $data, $image);
$_SESSION['customer_name']  = $data['name'];
$_SESSION['customer_email'] = $data['email'];
flash('success', 'Your profile has been updated.');
redirect('views/account/my_account.php');
