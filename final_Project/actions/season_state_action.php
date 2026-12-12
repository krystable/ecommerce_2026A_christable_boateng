<?php
// AI declaration: see controllers/SeasonController.php (admin tools, orders, discounts and sales seasons).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/SeasonController.php';

require_admin();
require_post_with_csrf('views/admin/seasons.php');

$id = (int) ($_POST['season_id'] ?? 0);
$season = get_season_ctr($id);
$op = (string) ($_POST['op'] ?? '');

if (!$season) {
    flash('error', 'Season not found.');
} elseif ($op === 'pause') {
    set_season_active_ctr($id, false);
    flash('success', "“{$season['season_name']}” is paused; prices are back to normal.");
} elseif ($op === 'resume') {
    set_season_active_ctr($id, true);
    flash('success', "“{$season['season_name']}” is switched on again.");
} elseif ($op === 'end') {
    end_season_now_ctr($id)
        ? flash('success', "“{$season['season_name']}” has ended.")
        : flash('error', 'That season has already ended.');
} else {
    flash('error', 'Unknown action.');
}
redirect('views/admin/seasons.php');
