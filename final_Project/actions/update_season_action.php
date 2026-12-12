<?php
// AI declaration: see controllers/SeasonController.php (admin tools, orders, discounts and sales seasons).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/SeasonController.php';

require_admin();
require_post_with_csrf('views/admin/seasons.php');

$id = (int) ($_POST['season_id'] ?? 0);
if (!get_season_ctr($id)) {
    flash('error', 'Season not found.');
    redirect('views/admin/seasons.php');
}
keep_old_input($_POST);

[$data, $errors] = validate_season_input($_POST);
if ($errors) {
    foreach ($errors as $err) flash('error', $err);
    redirect('views/admin/seasons.php', ['edit' => $id]);
}

update_season_ctr($id, $data);
clear_old_input();
flash('success', "Sales season “{$data['name']}” updated.");
redirect('views/admin/seasons.php');
