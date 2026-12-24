<?php
/**
 * Page bands.
 *
 * A band is one finished section of a page. A page is a list of bands: the rows of its Flexible Content field
 * "bands" (acf-json/group_mh_page_bands.json), one layout per band. A service page is the one exception: its list
 * of bands is the same for every service and is built from the service's own fields (inc/services.php). In the admin bands can be added, removed and
 * reordered, nothing else. Each band is its own template part in template-parts/bands/ and receives its content
 * as an array, so it can sit anywhere on any page: its own background (tone), its own motion, no page-wide IDs.
 *
 * A template part gets these $args:
 *   band     the row's field values
 *   id       the band's element ID: its anchor field, or band-N
 *   tone     the background tone to wear ('' for a band that sets its own colours)
 *   index    position on the page, from 0;  is_first / is_last
 *   next_id  ID of the band after it ('' for the last)
 *   has_form whether this band prints the page's one request form
 *   prev     layout name of the band before it ('' for the first)
 */

if (!defined('ABSPATH')) {
	exit;
}

/**
 * The layouts and the tones each may wear; the first tone is its default. No tones: the band's colours are part
 * of its motion. request: the band holds the request form (one form per page).
 */
function mh_band_layouts(): array
{
	return [
		'hero_strip' => ['tones' => ['canvas', 'sand']],
		'hero_wall' => ['tones' => ['canvas', 'sand']],
		'hero_menu' => ['tones' => ['canvas', 'sand']],
		'hero_stage' => ['tones' => ['canvas', 'sand']],
		'story' => ['tones' => []],
		'talent' => ['tones' => ['canvas', 'sand']],
		'range' => ['tones' => []],
		'workflow' => ['tones' => ['canvas', 'sand']],
		'packages' => ['tones' => ['sand', 'canvas']],
		'panels' => ['tones' => ['sand', 'canvas']],
		'proof' => ['tones' => ['canvas', 'sand']],
		'dispatch' => ['tones' => ['canvas', 'sand']],
		'blueprint' => ['tones' => ['canvas', 'sand']],
		'cases' => ['tones' => ['sand', 'canvas']],
		'network' => ['tones' => []], // a video backdrop on deep forest
		'experts' => ['tones' => ['canvas', 'sand']],
		'consultation' => ['tones' => ['emerald', 'sand', 'canvas'], 'request' => true],
		'closer_split' => ['tones' => ['canvas', 'sand'], 'request' => true],

		// Inner pages.
		'hero_inline' => ['tones' => ['canvas', 'sand']],
		'hero_poster' => ['tones' => ['canvas', 'sand']],
		'hero_drawing' => ['tones' => ['canvas', 'sand']],
		'lines' => ['tones' => ['sand', 'canvas']],
		'duo' => ['tones' => []], // two panels, each its own colour
		'marquee' => ['tones' => ['canvas', 'sand']],
		'roots' => ['tones' => ['sand', 'canvas']],
		'honors' => ['tones' => ['canvas', 'sand']],
		'logos' => ['tones' => ['sand', 'canvas']],
		'deck' => ['tones' => []], // every card wears its own tone
		'feature_ambient' => ['tones' => []], // a video backdrop on deep forest
		'reach' => ['tones' => ['canvas', 'sand']],
		'person' => ['tones' => ['mustard', 'sand', 'canvas']],
		'doors' => ['tones' => []], // every prompt wears its own tone
		'form' => ['tones' => ['canvas', 'sand']],
		'map' => ['tones' => ['sand', 'canvas']],
		'document' => ['tones' => ['canvas', 'sand']],
		'closer_statement' => ['tones' => ['emerald', 'forest']],

		// The services page.
		'hero_index' => ['tones' => ['canvas', 'sand']],
		'goals' => ['tones' => []], // deep forest, with a light panel
		'shelves' => ['tones' => []], // every group wears its own tone
		'checkout' => ['tones' => []], // the shop's checkout: canvas beside a deep forest order panel

		// A service page (inc/services.php): the same bands for every service, fed from the service itself, so they
		// are not offered in a page's Flexible Content field.
		'hero_offer' => ['tones' => ['canvas']],
		'samples' => ['tones' => []], // deep forest
		'tiers' => ['tones' => ['sand']],
		'menu' => ['tones' => ['canvas']],
		'reasons' => ['tones' => ['sand']],
		'faq' => ['tones' => ['canvas']],
		'related' => ['tones' => ['sand']],
	];
}

/** A page's bands, ready to render: layout, id, tone and field values for each row that has a template. */
function mh_page_bands(?int $post_id = null): array
{
	static $cache = [];
	$post_id = $post_id ?: (int) get_queried_object_id();
	if (isset($cache[$post_id])) {
		return $cache[$post_id];
	}

	// A service page is not composed in the admin: its bands follow from the service (inc/services.php).
	if ($post_id && get_post_type($post_id) === 'mh_service') {
		return $cache[$post_id] = mh_service_bands($post_id);
	}

	$layouts = mh_band_layouts();
	$rows = $post_id && function_exists('get_field') ? get_field('bands', $post_id) : [];
	$bands = [];
	$used = [];
	foreach (is_array($rows) ? $rows : [] as $row) {
		$layout = $row['acf_fc_layout'] ?? '';
		if (!isset($layouts[$layout])) {
			continue;
		}

		$position = count($bands) + 1;
		$id = strtolower(trim(preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) ($row['anchor'] ?? '')), '-'));
		if ($id === '' || isset($used[$id])) {
			$id = 'band-' . $position;
		}
		$used[$id] = true;

		$tones = $layouts[$layout]['tones'];
		$tone = (string) ($row['tone'] ?? '');
		if (!in_array($tone, $tones, true)) {
			$tone = $tones[0] ?? '';
		}

		$bands[] = ['layout' => $layout, 'id' => $id, 'tone' => $tone, 'fields' => $row];
	}

	return $cache[$post_id] = $bands;
}

/** ID of the first band of a kind on the current page ('' when the page has none). $kind: a layout name, or 'request'. */
function mh_band_id(string $kind): string
{
	$layouts = mh_band_layouts();
	foreach (mh_page_bands() as $band) {
		if ($band['layout'] === $kind || ($kind === 'request' && !empty($layouts[$band['layout']]['request']))) {
			return $band['id'];
		}
	}

	return '';
}

/**
 * Where a link that reaches into another band goes: that band on this page, or the fallback when the page has none
 * (the request page set under Site facts).
 */
function mh_band_url(string $kind): string
{
	$id = mh_band_id($kind);
	if ($id !== '') {
		return '#' . $id;
	}
	$fallback = mh_site('request_link');

	return is_array($fallback) && !empty($fallback['url']) ? $fallback['url'] : home_url('/');
}

/** Prints a page's bands in order. */
function mh_render_bands(?int $post_id = null): void
{
	$bands = mh_page_bands($post_id);
	$form_band = mh_band_id('request');
	$last = count($bands) - 1;
	foreach ($bands as $index => $band) {
		get_template_part('template-parts/bands/' . str_replace('_', '-', $band['layout']), null, [
			'band' => $band['fields'],
			'id' => $band['id'],
			'tone' => $band['tone'],
			'index' => $index,
			'is_first' => $index === 0,
			'is_last' => $index === $last,
			'next_id' => $index < $last ? $bands[$index + 1]['id'] : '',
			'has_form' => $band['id'] === $form_band,
			'prev' => $index > 0 ? $bands[$index - 1]['layout'] : '',
		]);
	}
}

/** The check mark that draws itself (story steps, review checklist). */
function mh_check_path(): string
{
	return '<path pathLength="1" d="M6 11.5l3.5 3.5L16 8"/>';
}
