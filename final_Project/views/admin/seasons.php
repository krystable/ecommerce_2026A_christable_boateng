<?php
// AI declaration: see controllers/SeasonController.php (admin tools, orders, discounts and sales seasons).
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/SeasonController.php';

require_admin();

$editing  = isset($_GET['edit']) ? get_season_ctr((int) $_GET['edit']) : null;
$showForm = $editing || isset($_GET['new']);
$seasons  = $showForm ? [] : get_all_seasons_ctr();
$categories = get_all_categories_ctr();
$brands     = get_all_brands_ctr();

$old = $_SESSION['old'] ?? null;
$val = function (string $field) use ($old, $editing): string {
    if ($old !== null) return (string) ($old[$field] ?? '');
    if ($editing) {
        if ($field === 'starts_at' || $field === 'ends_at') return datetime_local_value($editing[$field]);
        return (string) ($editing[$field] ?? '');
    }
    return match ($field) {
        'starts_at' => date('Y-m-d\TH:00', strtotime('+1 hour')),
        'ends_at'   => date('Y-m-d\T23:59', strtotime('+7 days')),
        default     => '',
    };
};
$isActive = $old !== null ? !empty($old['is_active']) : ($editing ? (bool) $editing['is_active'] : true);

$statusClass = ['Live' => 'is-live', 'Scheduled' => 'is-scheduled', 'Paused' => 'is-paused', 'Ended' => 'is-ended'];
$counts = array_count_values(array_column($seasons, 'status'));

$pageTitle   = 'Admin · Sales seasons';
$adminTab    = 'seasons';
$adminTitle  = $editing ? 'Edit sales season' : (isset($_GET['new']) ? 'New sales season' : 'Sales seasons');
$adminActions = $showForm ? '' : '<a class="btn" href="' . e(url('views/admin/seasons.php', ['new' => 1])) . '">+ New season</a>';
include __DIR__ . '/../layout/header.php';
?>

<div class="container page admin">
  <?php include __DIR__ . '/../layout/admin_nav.php'; ?>

  <?php if ($showForm): ?>
    <form class="panel form form--wide" method="post" action="<?= e(url($editing ? 'actions/update_season_action.php' : 'actions/add_season_action.php')) ?>" data-validate novalidate>
      <?= csrf_field() ?>
      <div class="panel__head">
        <h2><?= $editing ? e($editing['season_name']) : 'Season details' ?></h2>
        <a href="<?= e(url('views/admin/seasons.php')) ?>">← Back to seasons</a>
      </div>
      <?php if ($editing): ?><input type="hidden" name="season_id" value="<?= (int) $editing['season_id'] ?>"><?php endif; ?>

      <div class="field-row">
        <div class="field">
          <label for="season_name">Season name</label>
          <input id="season_name" name="season_name" required data-rule="required" maxlength="80" list="season-ideas" value="<?= e($val('season_name')) ?>" placeholder="e.g. Black Friday">
          <datalist id="season-ideas">
            <option value="Black Friday"><option value="Christmas Sale"><option value="New Year Sale"><option value="Independence Day Sale">
            <option value="Easter Sale"><option value="Back to School"><option value="Harmattan Cool-Down"><option value="Mid-Year Sale">
          </datalist>
          <small class="field__error"></small>
        </div>
        <div class="field">
          <label for="discount_pct">Discount (%)</label>
          <input id="discount_pct" name="discount_pct" type="number" min="1" max="90" step="1" required data-rule="required" inputmode="numeric" value="<?= e($val('discount_pct')) ?>" placeholder="15">
          <small class="field__hint">Taken off each product’s list price.</small>
          <small class="field__error"></small>
        </div>
      </div>
      <div class="field">
        <label for="season_tagline">Tagline <span class="muted">(optional, shown in the store banner)</span></label>
        <input id="season_tagline" name="season_tagline" maxlength="140" value="<?= e($val('season_tagline')) ?>" placeholder="e.g. Store-wide savings for one weekend only.">
      </div>
      <div class="field-row">
        <div class="field">
          <label for="season_cat">Applies to category</label>
          <select id="season_cat" name="season_cat">
            <option value="">All categories</option>
            <?php foreach ($categories as $c): ?>
              <option value="<?= (int) $c['cat_id'] ?>" <?= $val('season_cat') === (string) $c['cat_id'] ? 'selected' : '' ?>><?= e($c['cat_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="season_brand">Applies to brand</label>
          <select id="season_brand" name="season_brand">
            <option value="">All brands</option>
            <?php foreach ($brands as $b): ?>
              <option value="<?= (int) $b['brand_id'] ?>" <?= $val('season_brand') === (string) $b['brand_id'] ? 'selected' : '' ?>><?= e($b['brand_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="field-row">
        <div class="field">
          <label for="starts_at">Starts</label>
          <input id="starts_at" name="starts_at" type="datetime-local" required data-rule="required" value="<?= e($val('starts_at')) ?>">
          <small class="field__error"></small>
        </div>
        <div class="field">
          <label for="ends_at">Ends</label>
          <input id="ends_at" name="ends_at" type="datetime-local" required data-rule="required" value="<?= e($val('ends_at')) ?>">
          <small class="field__error"></small>
        </div>
      </div>
      <label class="check"><input type="checkbox" name="is_active" value="1" <?= $isActive ? 'checked' : '' ?>> Switched on (prices change automatically between the start and end times)</label>
      <p class="note">If a product already has its own discount, shoppers get whichever price is lower. If two seasons overlap, the bigger discount wins.</p>

      <div class="btn-row">
        <button class="btn btn--large" type="submit"><?= $editing ? 'Save changes' : 'Create season' ?></button>
        <a class="btn btn--large btn--ghost" href="<?= e(url('views/admin/seasons.php')) ?>">Cancel</a>
      </div>
    </form>

  <?php else: ?>
    <div class="kpis kpis--seasons">
      <?php foreach (['Live' => 'Live now', 'Scheduled' => 'Coming up', 'Paused' => 'Paused', 'Ended' => 'Finished'] as $k => $label): ?>
        <div class="kpi"><span><?= $label ?></span><strong><?= (int) ($counts[$k] ?? 0) ?></strong></div>
      <?php endforeach; ?>
    </div>

    <div class="panel">
      <?php if (!$seasons): ?>
        <div class="empty">
          <h3>No sales seasons yet</h3>
          <p>Create one for Black Friday, Christmas or any promotion. Prices change on their own when it starts and go back when it ends.</p>
          <a class="btn" href="<?= e(url('views/admin/seasons.php', ['new' => 1])) ?>">+ New season</a>
        </div>
      <?php else: ?>
      <div class="table-wrap">
        <table class="table table--cards">
          <thead><tr><th>Season</th><th>Applies to</th><th class="num">Discount</th><th>Runs</th><th>Status</th><th class="num">Actions</th></tr></thead>
          <tbody>
            <?php foreach ($seasons as $s): $sid = (int) $s['season_id']; ?>
              <tr>
                <td data-label="Season" class="table__title">
                  <strong><?= e($s['season_name']) ?></strong>
                  <?php if ($s['season_tagline']): ?><span class="muted small"><?= e($s['season_tagline']) ?></span><?php endif; ?>
                </td>
                <td data-label="Applies to"><span class="cell-stack"><?= e(season_scope_label($s)) ?><span class="muted small"><?= (int) $s['product_count'] ?> product<?= (int) $s['product_count'] === 1 ? '' : 's' ?></span></span></td>
                <td data-label="Discount" class="num"><span class="tag tag--sale"><?= (int) $s['discount_pct'] ?>% off</span></td>
                <td data-label="Runs" class="small"><span class="cell-stack"><span class="season-dates"><?= e(date('j M Y, H:i', strtotime($s['starts_at']))) ?></span><span class="season-dates muted">to <?= e(date('j M Y, H:i', strtotime($s['ends_at']))) ?></span></span></td>
                <td data-label="Status"><span class="season-pill <?= $statusClass[$s['status']] ?>"><?= e($s['status']) ?></span></td>
                <td class="num actions">
                  <?php if ($s['status'] === 'Live'): ?>
                    <a class="btn btn--small btn--ghost" href="<?= e(url('views/all_products.php', ['season' => $sid])) ?>" target="_blank" rel="noopener">View</a>
                  <?php endif; ?>
                  <a class="btn btn--small btn--outline" href="<?= e(url('views/admin/seasons.php', ['edit' => $sid])) ?>">Edit</a>
                  <?php if ($s['status'] !== 'Ended'): ?>
                    <form method="post" action="<?= e(url('actions/season_state_action.php')) ?>">
                      <?= csrf_field() ?>
                      <input type="hidden" name="season_id" value="<?= $sid ?>">
                      <?php if ($s['is_active']): ?>
                        <button class="btn btn--small btn--outline" type="submit" name="op" value="pause">Pause</button>
                      <?php else: ?>
                        <button class="btn btn--small btn--outline" type="submit" name="op" value="resume">Switch on</button>
                      <?php endif; ?>
                    </form>
                  <?php endif; ?>
                  <?php if ($s['status'] === 'Live'): ?>
                    <form method="post" action="<?= e(url('actions/season_state_action.php')) ?>" data-confirm="End “<?= e($s['season_name']) ?>” now? Prices go back to normal straight away.">
                      <?= csrf_field() ?>
                      <input type="hidden" name="season_id" value="<?= $sid ?>">
                      <button class="btn btn--small btn--outline" type="submit" name="op" value="end">End now</button>
                    </form>
                  <?php endif; ?>
                  <form method="post" action="<?= e(url('actions/delete_season_action.php')) ?>" data-confirm="Delete “<?= e($s['season_name']) ?>”? This cannot be undone.">
                    <?= csrf_field() ?>
                    <input type="hidden" name="season_id" value="<?= $sid ?>">
                    <button class="btn btn--small btn--danger-ghost" type="submit">Delete</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
