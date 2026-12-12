<?php
// AI declaration: see controllers/SeasonController.php (admin tools, orders, discounts and sales seasons).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/SeasonController.php';

require_admin();
require_post_with_csrf('views/admin/seasons.php');

$id = (int) ($_POST['season_id'] ?? 0);
$season = get_season_ctr($id);
if ($season && delete_season_ctr($id)) {
    flash('success', "Sales season “{$season['season_name']}” deleted.");
} else {
    flash('error', 'Season not found.');
}
redirect('views/admin/seasons.php');
