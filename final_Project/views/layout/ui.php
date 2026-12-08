<?php
/** Small presentation helpers shared by views. No SQL here. */

/** Star rating as accessible markup, e.g. ★★★★☆ with a screen-reader label. */
function stars_html(float $rating, string $extraClass = ''): string
{
    [$full, $half, $empty] = star_parts($rating);
    $html = '<span class="stars ' . e($extraClass) . '" role="img" aria-label="Rated ' . e(number_format($rating, 1)) . ' out of 5">';
    $html .= str_repeat('<i class="star star--full"></i>', $full);
    $html .= str_repeat('<i class="star star--half"></i>', $half);
    $html .= str_repeat('<i class="star"></i>', $empty);
    return $html . '</span>';
}

/** Lower-case, dash-separated CSS modifier from a status label. */
function status_class(string $status): string
{
    return 'status status--' . strtolower(preg_replace('/[^a-z0-9]+/i', '-', $status));
}
