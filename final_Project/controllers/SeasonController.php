<?php
/** Sales season controller. */
require_once __DIR__ . '/../classes/SeasonClass.php';
require_once __DIR__ . '/ProductController.php';

function season_model(): SeasonClass
{
    static $m = null;
    return $m ??= new SeasonClass();
}

function get_all_seasons_ctr(): array        { return season_model()->get_seasons(); }
function get_season_ctr(int $id): ?array     { return season_model()->get_season($id); }
function add_season_ctr(array $d): int       { return season_model()->add_season($d); }
function update_season_ctr(int $id, array $d): bool { return season_model()->update_season($id, $d); }
function set_season_active_ctr(int $id, bool $on): bool { return season_model()->set_active($id, $on); }
function end_season_now_ctr(int $id): bool   { return season_model()->end_now($id); }
function delete_season_ctr(int $id): bool    { return season_model()->delete_season($id); }

/** The live season to feature on the storefront (biggest discount), or null. Cached per request. */
function get_live_season_ctr(): ?array
{
    static $live = false;
    if ($live === false) {
        $all = season_model()->get_live_seasons();
        $live = $all[0] ?? null;
    }
    return $live;
}

/** Human description of what a season covers, e.g. "Air Conditioners" or "Everything". */
function season_scope_label(array $s): string
{
    $parts = array_filter([$s['brand_name'] ?? null, $s['cat_name'] ?? null]);
    return $parts ? implode(' ', $parts) : 'Everything in store';
}

/** Value for an <input type="datetime-local">. */
function datetime_local_value(?string $sqlDate): string
{
    return $sqlDate ? date('Y-m-d\TH:i', strtotime($sqlDate)) : '';
}

/** Validate the season form. Returns [data, errors]. */
function validate_season_input(array $in): array
{
    $d = [
        'name'    => trim((string) ($in['season_name'] ?? '')),
        'tagline' => trim((string) ($in['season_tagline'] ?? '')),
        'pct'     => trim((string) ($in['discount_pct'] ?? '')),
        'cat'     => (int) ($in['season_cat'] ?? 0) ?: null,
        'brand'   => (int) ($in['season_brand'] ?? 0) ?: null,
        'starts'  => trim((string) ($in['starts_at'] ?? '')),
        'ends'    => trim((string) ($in['ends_at'] ?? '')),
        'active'  => !empty($in['is_active']) ? 1 : 0,
    ];
    $errors = [];
    if (mb_strlen($d['name']) < 3 || mb_strlen($d['name']) > 80) $errors[] = 'Season name must be 3–80 characters.';
    if (mb_strlen($d['tagline']) > 140) $errors[] = 'Tagline must be under 140 characters.';
    if (!preg_match('/^\d{1,2}$/', $d['pct']) || (int) $d['pct'] < 1 || (int) $d['pct'] > 90) $errors[] = 'Discount must be a whole number from 1 to 90.';
    if ($d['cat'] !== null && !get_category_ctr($d['cat'])) $errors[] = 'Choose a valid category, or “All categories”.';
    if ($d['brand'] !== null && !get_brand_ctr($d['brand'])) $errors[] = 'Choose a valid brand, or “All brands”.';

    $parse = function (string $v): ?DateTime {
        $dt = DateTime::createFromFormat('Y-m-d\TH:i', $v) ?: DateTime::createFromFormat('Y-m-d H:i:s', $v);
        return $dt ?: null;
    };
    $start = $parse($d['starts']);
    $end   = $parse($d['ends']);
    if (!$start) $errors[] = 'Enter a valid start date and time.';
    if (!$end)   $errors[] = 'Enter a valid end date and time.';
    if ($start && $end && $end <= $start) $errors[] = 'The season must end after it starts.';

    $d['pct']     = (int) $d['pct'];
    $d['tagline'] = $d['tagline'] === '' ? null : $d['tagline'];
    $d['starts']  = $start ? $start->format('Y-m-d H:i:00') : null;
    $d['ends']    = $end ? $end->format('Y-m-d H:i:00') : null;
    return [$d, $errors];
}
