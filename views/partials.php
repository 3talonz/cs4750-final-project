<?php
/** Small view helpers shared by templates. */

function blaze(string $difficulty, bool $label = true): string
{
    $d = in_array($difficulty, DIFFICULTIES, true) ? $difficulty : 'easy';
    return '<span class="blaze blaze-' . $d . '" title="' . ucfirst($d) . '"><i aria-hidden="true"></i>'
        . ($label ? '<span>' . ucfirst($d) . '</span>' : '<span class="sr">' . ucfirst($d) . '</span>') . '</span>';
}

function roundel(int $id, string $difficulty = 'easy', string $size = ''): string
{
    return '<span class="roundel roundel-' . e($difficulty) . ' ' . $size . '" aria-hidden="true">' . $id . '</span>';
}

function tag_list(array $tags): string
{
    if (!$tags) return '';
    $out = '<span class="tags">';
    foreach ($tags as $t) {
        $name = is_array($t) ? $t['name'] : $t;
        $out .= '<span class="tag">#' . e($name) . '</span>';
    }
    return $out . '</span>';
}

function stars(?float $rating, int $count = -1): string
{
    if ($rating === null || $count === 0) return '<span class="stars stars-none">No ratings yet</span>';
    $r = round($rating, 1);
    $full = (int)round($rating);
    $s = str_repeat('★', $full) . str_repeat('☆', 5 - $full);
    return '<span class="stars" title="' . $r . ' out of 5"><span class="stars-glyph" aria-hidden="true">' . $s . '</span> <b>' . number_format($r, 1) . '</b>'
        . ($count > 0 ? ' <span class="muted">(' . $count . ')</span>' : '') . '</span>';
}

function meter(int $done, int $total): string
{
    $pct = $total ? (int)round(100 * $done / $total) : 0;
    return '<span class="meter" role="progressbar" aria-valuenow="' . $pct . '" aria-valuemin="0" aria-valuemax="100">'
        . '<span class="meter-fill" style="width:' . $pct . '%"></span></span>';
}
