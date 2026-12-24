<?php
/**
 * Shared sources besides packages: case studies, experts, platforms and departments, recognitions. Each is entered
 * once and read by several bands. Bands only call the functions below.
 */

if (!defined('ABSPATH')) {
	exit;
}

/**
 * One case study (post type mh_case) as a plain array, or null. A case that is already an array (a service's own
 * case studies, inc/services.php) is returned as it is.
 */
function mh_case($id): ?array
{
	if (is_array($id)) {
		return !empty($id['title']) ? $id + ['summary' => '', 'tagline' => '', 'result' => '', 'image' => 0, 'image_alt' => null] : null;
	}
	$post = $id ? get_post((int) $id) : null;
	if (!$post || $post->post_type !== 'mh_case' || $post->post_status !== 'publish') {
		return null;
	}

	return [
		'id' => $post->ID,
		'title' => get_the_title($post),
		'summary' => (string) get_field('summary', $post->ID),
		'tagline' => (string) get_field('tagline', $post->ID),
		'result' => (string) get_field('result', $post->ID),
		'image' => (int) get_post_thumbnail_id($post),
		'image_alt' => null, // the picture's own description
	];
}

/** One expert (post type mh_expert) as a plain array, or null. */
function mh_expert($id): ?array
{
	$post = $id ? get_post((int) $id) : null;
	if (!$post || $post->post_type !== 'mh_expert' || $post->post_status !== 'publish') {
		return null;
	}

	return [
		'id' => $post->ID,
		'name' => get_the_title($post),
		'role' => (string) get_field('role', $post->ID),
		'image' => (int) get_post_thumbnail_id($post),
	];
}

/**
 * Every platform and department entered under Site facts, in the order of that list: key, name, audience, line,
 * link, mark and bird (attachment IDs), followers, views, accounts[] (label, url), service (the slug of the service
 * that sells it, or ''), from (that service's "from" price, or null), featured, in_network.
 */
function mh_platform_rows(): array
{
	static $rows = null;
	if ($rows !== null) {
		return $rows;
	}

	$rows = [];
	foreach ((array) mh_site('platforms', []) as $row) {
		if (!is_array($row) || empty($row['name'])) {
			continue;
		}
		$accounts = [];
		foreach ((array) ($row['accounts'] ?? []) as $account) {
			if (is_array($account) && !empty($account['label']) && !empty($account['url'])) {
				$accounts[] = ['label' => (string) $account['label'], 'url' => (string) $account['url']];
			}
		}
		$in_network = $row['in_network'] ?? true; // rows saved before the switch existed are part of the network
		$rows[] = [
			'key' => (string) ($row['key'] ?? ''),
			'name' => (string) $row['name'],
			'audience' => (string) ($row['audience'] ?? ''),
			'line' => (string) ($row['line'] ?? ''),
			'link' => (string) ($row['link'] ?? ''),
			'mark' => (int) ($row['mark'] ?? 0),
			'bird' => (int) ($row['bird'] ?? 0),
			'followers' => (string) ($row['followers'] ?? ''),
			'views' => (string) ($row['views'] ?? ''),
			'accounts' => $accounts,
			'service' => (string) ($row['service'] ?? ''),
			'from' => mh_services_from([(string) ($row['service'] ?? '')]),
			'featured' => !empty($row['featured']),
			'in_network' => $in_network === null || $in_network === '' || (bool) $in_network,
		];
	}

	return $rows;
}

/** The platforms an advertiser can book: the rows marked "in the network" (the network band; the publish scene when it picks none). */
function mh_platforms(): array
{
	return array_values(array_filter(mh_platform_rows(), static fn($row) => $row['in_network']));
}

/** The rows a band picked by key, in the band's own order (the ledger band). */
function mh_departments($keys): array
{
	$by_key = array_column(mh_platform_rows(), null, 'key');
	$picked = [];
	foreach ((array) $keys as $key) {
		if (is_string($key) && $key !== '' && isset($by_key[$key])) {
			$picked[] = $by_key[$key];
		}
	}

	return $picked;
}

// The ledger band's "Departments" choice and the publish scene's "Platforms" choice list the platforms of Site
// facts. Filled in when the field is drawn on the edit screen only, so the names never reach acf-json/.
foreach (['field_mh_reach_departments', 'field_mh_workflow_publish_platforms'] as $mh_key) {
	add_filter('acf/prepare_field/key=' . $mh_key, function ($field) {
		if (is_array($field)) {
			$field['choices'] = array_filter(array_column(mh_platform_rows(), 'name', 'key'), 'strlen', ARRAY_FILTER_USE_KEY);
		}

		return $field;
	});
}
unset($mh_key);

/**
 * A figure as it is written ("+3.6M") in its parts: prefix, number, suffix, and its value as a number (K, M and B
 * count as thousands, millions and billions). Null when it holds no number.
 */
function mh_figure(string $figure): ?array
{
	if (!preg_match('/^(\D*)(\d[\d.,]*)\s*(.*)$/u', trim($figure), $parts)) {
		return null;
	}
	$scale = ['K' => 1e3, 'M' => 1e6, 'B' => 1e9][strtoupper(substr(trim($parts[3]), 0, 1))] ?? 1;

	return [
		'prefix' => $parts[1],
		'number' => $parts[2],
		'suffix' => $parts[3],
		'value' => (float) str_replace(',', '', $parts[2]) * $scale,
	];
}

/** The recognitions entered under Site facts, in order: label, name, text, photo (attachment ID), photo_alt. */
function mh_awards(): array
{
	$awards = [];
	foreach ((array) mh_site('awards', []) as $row) {
		if (!is_array($row) || (empty($row['text']) && empty($row['label']))) {
			continue;
		}
		$awards[] = [
			'label' => (string) ($row['label'] ?? ''),
			'name' => (string) ($row['name'] ?? ''),
			'text' => (string) ($row['text'] ?? ''),
			'photo' => (int) ($row['photo'] ?? 0),
			'photo_alt' => (string) ($row['photo_alt'] ?? ''),
		];
	}

	return $awards;
}

/**
 * Attributes of a link that reaches into another band: its href plus the hooks the script reads.
 *
 * $action: action (package | request | band), package (the cart ID of a buyable row: the link goes to the page's
 * packages band and lights that row's card), request_note, request_type (key of a request type; empty = the form's
 * default), band (anchor of a band on the page).
 */
function mh_action_attrs($action): string
{
	$action = is_array($action) ? $action : [];
	$kind = $action['action'] ?? (!empty($action['package']) ? 'package' : 'request');

	if ($kind === 'package' && ($row = mh_buyable($action['package'] ?? ''))) {
		return 'href="' . esc_url(mh_band_url('packages')) . '" data-pkg-spot="' . esc_attr($row['id']) . '"';
	}
	if ($kind === 'band' && !empty($action['band'])) {
		return 'href="#' . esc_attr(ltrim((string) $action['band'], '#')) . '"';
	}

	$attrs = 'href="' . esc_url(mh_band_url('request')) . '"';
	if (!empty($action['request_type'])) {
		$attrs .= ' data-request-type="' . esc_attr($action['request_type']) . '"';
	}
	if (!empty($action['request_note'])) {
		$attrs .= ' data-request-note="' . esc_attr(mh_text($action['request_note'])) . '"';
	}

	return $attrs;
}

/** A small inline icon (Material Symbols outlines, Apache 2.0) that takes the text colour. */
function mh_icon(string $name, string $class = ''): string
{
	$paths = [
		'cart' => 'M236-102.21q-21-21.21-21-51T236.21-204q21.21-21 51-21T338-203.79q21 21.21 21 51T337.79-102q-21.21 21-51 21T236-102.21Zm400 0q-21-21.21-21-51T636.21-204q21.21-21 51-21T738-203.79q21 21.21 21 51T737.79-102q-21.21 21-51 21T636-102.21ZM235-741l110 228h288l125-228H235Zm-30-60h589.07q22.97 0 34.95 21 11.98 21-.02 42L694-495q-11 19-28.56 30.5T627-453H324l-56 104h491v60H277q-42 0-60.5-28t.5-63l64-118-152-322H51v-60h117l37 79Zm140 288h288-288Z',
		'check_circle' => 'm421-298 283-283-46-45-237 237-120-120-45 45 165 166Zm59 218q-82 0-155-31.5t-127.5-86Q143-252 111.5-325T80-480q0-83 31.5-156t86-127Q252-817 325-848.5T480-880q83 0 156 31.5T763-763q54 54 85.5 127T880-480q0 82-31.5 155T763-197.5q-54 54.5-127 86T480-80Zm0-60q142 0 241-99.5T820-480q0-142-99-241t-241-99q-141 0-240.5 99T140-480q0 141 99.5 240.5T480-140Zm0-340Z',
		'edit_document' => 'M560-80v-123l221-220q9-9 20-13t22-4q12 0 23 4.5t20 13.5l37 37q9 9 13 20t4 22q0 11-4.5 22.5T902.09-300L683-80H560Zm300-263-37-37 37 37ZM620-140h38l121-122-18-19-19-18-122 121v38ZM220-80q-24 0-42-18t-18-42v-680q0-24 18-42t42-18h340l240 240v116h-60v-76H520v-220H220v680h280v60H220Zm290-400Zm251 199-19-18 37 37-18-19Z',
	];
	if (!isset($paths[$name])) {
		return '';
	}

	return '<svg class="' . esc_attr($class) . '" viewBox="0 -960 960 960" fill="currentColor" aria-hidden="true"><path d="' . $paths[$name] . '"/></svg>';
}
