<?php
/**
 * Band: proof — a media bento: three reels, two reach counters and an award line. Media frames hold the reel
 * only. The one motion: the counters roll up from zero the first time their tile is seen
 * (data-mh-inview="once" + .mh-countup).
 *
 * Three looks, each its own template part (proof-<look>.php):
 *   stories  heading and intro, wide reel + two counters, two reels + the award line, two featured cases
 *   bento    heading for screen readers only, wide reel + counter and award, two reels + the second counter
 *   titled   visible heading, wide reel + counter and award, the second counter + two reels
 *
 * $args: see inc/bands.php. Fields: look, heading, intro, counters[2] (prefix, value, unit, label), reels[3],
 * award, cases[] (case study IDs; "stories" look).
 */

if (!defined('ABSPATH')) {
	exit;
}

$band = $args['band'];
$look = in_array($band['look'] ?? '', ['stories', 'bento', 'titled'], true) ? $band['look'] : 'stories';

$counters = array_values(array_filter((array) ($band['counters'] ?? []), 'is_array'));
// A counter's figure: prefix, the rolling number and, when it has one, a unit set left-to-right with it ("51M").
$figure = static function (array $counter): string {
	$number = '<span class="mh-countup">' . esc_html(mh_text($counter['value'] ?? '')) . '</span>';
	if (!empty($counter['unit'])) {
		$number = '<span class="inline-flex" dir="ltr">' . $number . '<span>' . esc_html($counter['unit']) . '</span></span>';
	}

	return '<span>' . esc_html($counter['prefix'] ?? '') . '</span>' . $number;
};

get_template_part('template-parts/bands/proof', $look, $args + [
	'title_id' => $args['id'] . '-title',
	'counters' => [$counters[0] ?? [], $counters[1] ?? []],
	'figure' => $figure,
	'reels' => array_values(array_filter((array) ($band['reels'] ?? []), 'is_array')) + [[], [], []],
	'award' => mh_text($band['award'] ?? ''),
	'bird' => '<svg class="mh-bird pointer-events-none absolute end-6 -bottom-4 w-40 text-ink opacity-[0.12]" viewBox="0 0 40 18" fill="currentColor" aria-hidden="true"><use href="#mh-bird"/></svg>',
]);
