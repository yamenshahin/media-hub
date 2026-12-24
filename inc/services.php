<?php
/**
 * Services: what is sold, and the one page every service shares.
 *
 * A service is a post of type mh_service (acf-json/). Its fields hold its text, its packages, its single services and
 * their prices; nothing about it is typed anywhere else. Its page is not composed in the admin: every service wears
 * the same bands in the same order, and a band the service has nothing for is left out (mh_service_bands()). The
 * services page lists the services by group; the groups are entered once, under Site facts.
 *
 * Bands and templates only call the functions below.
 */

if (!defined('ABSPATH')) {
	exit;
}

/** The service groups of Site facts, in their order, by key: key, name, line, tone, reel. */
function mh_service_groups(): array
{
	static $groups = null;
	if ($groups === null) {
		$groups = [];
		foreach ((array) mh_site('service_groups', []) as $row) {
			$key = is_array($row) ? sanitize_key($row['key'] ?? '') : '';
			if ($key === '' || empty($row['name'])) {
				continue;
			}
			$tone = (string) ($row['tone'] ?? '');
			$groups[$key] = [
				'key' => $key,
				'name' => (string) $row['name'],
				'line' => (string) ($row['line'] ?? ''),
				'tone' => in_array($tone, ['sand', 'canvas', 'forest', 'mustard'], true) ? $tone : 'canvas',
				'reel' => ['video' => $row['video'] ?? 0, 'poster' => $row['poster'] ?? 0, 'poster_at' => $row['poster_at'] ?? ''],
			];
		}
	}

	return $groups;
}

// A service's "Group" choice lists the groups of Site facts. Filled in when the field is drawn on the edit screen
// only, so the names never reach acf-json/.
add_filter('acf/prepare_field/key=field_mh_service_group', function ($field) {
	if (is_array($field)) {
		$field['choices'] = array_column(mh_service_groups(), 'name', 'key');
	}

	return $field;
});

/** The address of the services page ('' when none is set), with an optional group's place on it. */
function mh_services_url(string $group = ''): string
{
	$page = (int) mh_site('services_page', 0);
	$url = $page ? (string) get_permalink($page) : '';

	return $url === '' ? '' : $url . ($group !== '' ? '#g-' . $group : '');
}

/** The rows of a repeater as arrays ([] when empty). */
function mh_rows($value): array
{
	return array_values(array_filter(is_array($value) ? $value : [], 'is_array'));
}

/** One service as a plain array, or null when it does not exist. */
function mh_service($id): ?array
{
	static $cache = [];
	$id = (int) $id;
	if (isset($cache[$id])) {
		return $cache[$id];
	}
	$post = $id ? get_post($id) : null;
	if (!$post || $post->post_type !== 'mh_service' || $post->post_status !== 'publish') {
		return null;
	}
	$f = function_exists('get_fields') ? (array) get_fields($id) : [];
	$slug = $post->post_name;

	$packages = [];
	foreach (array_slice(mh_rows($f['packages'] ?? []), 0, 3) as $row) {
		if (empty($row['name'])) {
			continue;
		}
		$name = (string) $row['name'];
		$packages[] = [
			'id' => $slug . '-' . sanitize_key($row['key'] ?? count($packages) + 1),
			'name' => $name,
			'short_name' => !empty($row['short_name']) ? (string) $row['short_name'] : $name,
			'for_whom' => (string) ($row['for_whom'] ?? ''),
			'price_before' => (float) ($row['price_before'] ?? 0),
			'featured' => !empty($row['featured']),
		] + mh_row_prices($row);
	}
	$rows = [];
	foreach (mh_rows($f['package_rows'] ?? []) as $row) {
		if (!empty($row['label'])) {
			$rows[] = ['label' => (string) $row['label'], 'cells' => [trim((string) ($row['cell_1'] ?? '')), trim((string) ($row['cell_2'] ?? '')), trim((string) ($row['cell_3'] ?? ''))]];
		}
	}

	$items = [];
	foreach (mh_rows($f['items'] ?? []) as $row) {
		if (empty($row['name'])) {
			continue;
		}
		$items[] = [
			'id' => $slug . '-' . sanitize_key($row['key'] ?? count($items) + 1),
			'name' => (string) $row['name'],
			'sentence' => (string) ($row['sentence'] ?? ''),
			'includes' => mh_paragraphs($row['includes'] ?? ''),
			'unit' => (string) ($row['unit'] ?? ''),
		] + mh_row_prices($row);
	}
	$extras = [];
	foreach (mh_rows($f['extras'] ?? []) as $row) {
		if (empty($row['name'])) {
			continue;
		}
		$extras[] = [
			'id' => $slug . '-' . sanitize_key($row['key'] ?? 'x' . (count($extras) + 1)),
			'name' => (string) $row['name'],
			'sentence' => (string) ($row['sentence'] ?? ''),
			'price' => (float) ($row['price'] ?? 0),
			'per' => (string) ($row['per'] ?? ''),
		];
	}

	$questions = [];
	foreach (mh_rows($f['questions'] ?? []) as $row) {
		if (!empty($row['question']) && trim((string) ($row['answer'] ?? '')) !== '') {
			$questions[] = ['question' => (string) $row['question'], 'answer' => (string) $row['answer']];
		}
	}

	$headline = (string) ($f['headline'] ?? '');
	$line = (string) ($f['line'] ?? '');
	$search_title = (string) ($f['search_title'] ?? '');
	$search_description = (string) ($f['search_description'] ?? '');

	// The "from" price is never typed: it is the lowest price a visitor can buy at today (a row's offer price while its
	// offer runs). One exception: when the service's own text says "from {first_service}", the first single service is
	// the service itself and the cheaper rows are add-ons to it.
	$prices = array_filter(array_merge(array_column($items, 'now'), array_column($packages, 'now')), static fn($price) => $price > 0);
	$names_first = $items && strpos($headline . $line . $search_title . $search_description, '{first_service}') !== false;
	$from = !$prices ? null : ($names_first ? $items[0]['now'] : min($prices));

	$shape = ($f['hero_shape'] ?? '') === 'wide' ? 'wide' : 'tall';

	return $cache[$id] = [
		'id' => $id,
		'slug' => $slug,
		'name' => get_the_title($post),
		'url' => (string) get_permalink($post),
		'group' => sanitize_key($f['group'] ?? ''),
		'shape' => $shape,
		'audience' => (string) ($f['audience'] ?? ''),
		'search_title' => $search_title,
		'search_description' => $search_description,
		'related' => array_map('intval', (array) ($f['related'] ?? [])),
		'headline' => $headline,
		'line' => $line,
		'reel' => (array) ($f['reel'] ?? []),
		'film' => (array) ($f['film'] ?? []),
		'samples' => array_values(array_filter(mh_rows($f['samples'] ?? []), static fn($row) => !empty($row['poster']) || !empty($row['video']))),
		'packages_intro' => (string) ($f['packages_intro'] ?? ''),
		'packages' => $packages,
		'rows' => $rows,
		'packages_note' => (string) ($f['packages_note'] ?? ''),
		'items_intro' => (string) ($f['items_intro'] ?? ''),
		'items' => $items,
		'extras_heading' => (string) ($f['extras_heading'] ?? ''),
		'extras_kind' => ($f['extras_kind'] ?? '') === 'banners' ? 'banners' : 'addons',
		'extras' => $extras,
		'reasons' => array_values(array_filter(mh_rows($f['reasons'] ?? []), static fn($row) => !empty($row['title']))),
		'cases' => array_slice(array_values(array_filter(mh_rows($f['cases'] ?? []), static fn($row) => !empty($row['client']))), 0, 3),
		'questions' => $questions,
		'closer' => ['heading_1' => (string) ($f['closer_heading_1'] ?? ''), 'heading_2' => (string) ($f['closer_heading_2'] ?? ''), 'text' => (string) ($f['closer_text'] ?? '')],
		'from' => $from,
		'package_from' => $packages ? min(array_column($packages, 'now')) : null,
		'service_from' => $items ? min(array_column($items, 'now')) : null,
		'first_service' => $items ? $items[0]['now'] : null,
	];
}

/** Every published service, in the order of the admin list (the order field, then the name). */
function mh_services(): array
{
	static $services = null;
	if ($services === null) {
		$ids = get_posts(['post_type' => 'mh_service', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => ['menu_order' => 'ASC', 'title' => 'ASC'], 'fields' => 'ids']);
		$services = array_values(array_filter(array_map('mh_service', $ids)));
	}

	return $services;
}

/** The services of one group, in order. */
function mh_services_in(string $group): array
{
	return array_values(array_filter(mh_services(), static fn($service) => $service['group'] === $group));
}

/**
 * Three other services to show under one: the ones picked on it, then its own group (starting after it), then its
 * nearest neighbours in the list.
 */
function mh_service_related(array $service, int $count = 3): array
{
	$all = mh_services();
	$picks = [];
	$add = static function (?array $other) use (&$picks, $service, $count) {
		if ($other && $other['id'] !== $service['id'] && !isset($picks[$other['id']]) && count($picks) < $count) {
			$picks[$other['id']] = $other;
		}
	};

	foreach ($service['related'] as $id) {
		$add(mh_service($id));
	}
	$group = mh_services_in($service['group']);
	$at = array_search($service['id'], array_column($group, 'id'), true);
	if ($at !== false) {
		foreach (array_merge(array_slice($group, $at + 1), array_slice($group, 0, $at)) as $other) {
			$add($other);
		}
	}
	$here = (int) array_search($service['id'], array_column($all, 'id'), true);
	$near = array_keys($all);
	usort($near, static fn($a, $b) => (abs($a - $here) <=> abs($b - $here)) ?: ($a <=> $b));
	foreach ($near as $index) {
		$add($all[$index]);
	}

	return array_values($picks);
}

/** A service's text with its own price words filled in, then the site's {placeholders}. Not escaped. */
function mh_service_text($text, array $service): string
{
	$text = (string) $text;
	if (strpos($text, '{') === false) {
		return $text;
	}
	$words = [];
	foreach (['package_from', 'service_from', 'first_service'] as $name) {
		if ($service[$name] !== null) {
			$words['{' . $name . '}'] = mh_amount($service[$name]);
		}
	}

	return mh_text(strtr($text, $words));
}

/** The first sentence of a text (all of it when it has no sentence end). */
function mh_first_sentence(string $text): string
{
	$text = trim($text);

	return preg_match('/^(.+?[.\x{061F}!?])(?=\s|$)/us', $text, $match) ? $match[1] : $text;
}

/** "from 1,500 SAR", or the words for a service without a price. */
function mh_service_from_label(?float $from): string
{
	/* translators: %s: price with its currency, e.g. 1,500 SAR */
	return $from !== null ? sprintf(__('From %s', 'media-hub'), mh_price($from)) : __('By quote', 'media-hub');
}

/** What a service holds, for its row in the services list: "3 packages · 8 single services · 5 banners · audience". */
function mh_service_meta(array $service): string
{
	$bits = [];
	$packages = count($service['packages']);
	$items = count($service['items']);
	if ($packages) {
		/* translators: %s: number of packages */
		$bits[] = sprintf(_n('%s package', '%s packages', $packages, 'media-hub'), number_format_i18n($packages));
	}
	// One item and nothing else (a course seat): the count would say nothing.
	if ($items && ($packages || $items > 1)) {
		/* translators: %s: number of single services */
		$bits[] = sprintf(_n('%s single service', '%s single services', $items, 'media-hub'), number_format_i18n($items));
	}
	if ($service['extras'] && $service['extras_kind'] === 'banners') {
		$banners = count($service['extras']);
		/* translators: %s: number of banner sizes */
		$bits[] = sprintf(_n('%s banner', '%s banners', $banners, 'media-hub'), number_format_i18n($banners));
	}
	if ($service['audience'] !== '') {
		$bits[] = mh_text($service['audience']);
	}

	return implode(' · ', $bits);
}

/** "8 services", in the site's language. */
function mh_services_count(int $count): string
{
	/* translators: %s: number of services */
	return sprintf(_n('%s service', '%s services', $count, 'media-hub'), number_format_i18n($count));
}

/**
 * The bands of a service page, in the shape mh_page_bands() returns. Every service wears the same bands in the
 * same order; a band the service has nothing for is left out.
 */
function mh_service_bands(int $id): array
{
	$service = mh_service($id);
	if (!$service) {
		return [];
	}
	$words = (array) mh_site('service_page', []);
	$word = static fn(string $key): string => (string) ($words[$key] ?? '');
	$fields = ['service' => $service, 'words' => $words];
	$bands = [['layout' => 'hero_offer', 'id' => 'offer', 'tone' => 'canvas', 'fields' => $fields]];

	if ($service['samples']) {
		$bands[] = ['layout' => 'samples', 'id' => 'samples', 'tone' => '', 'fields' => $fields];
	}
	if ($service['packages']) {
		$bands[] = ['layout' => 'tiers', 'id' => 'packages', 'tone' => 'sand', 'fields' => $fields];
	}
	if ($service['items']) {
		$bands[] = ['layout' => 'menu', 'id' => 'menu', 'tone' => 'canvas', 'fields' => $fields];
	}
	if ($service['reasons']) {
		$bands[] = ['layout' => 'reasons', 'id' => 'reasons', 'tone' => 'sand', 'fields' => $fields];
	}
	if ($service['cases']) {
		// The case studies band every page shares, fed with this service's own cases: the first is the feature.
		$case = static fn(array $row): array => [
			'title' => (string) $row['client'],
			'summary' => (string) ($row['line'] ?? ''),
			'tagline' => (string) ($row['line'] ?? ''),
			'result' => (string) ($row['result'] ?? ''),
			'image' => (int) ($row['picture'] ?? 0),
			'image_alt' => (string) ($row['picture_alt'] ?? ''),
		];
		$note = static fn(array $row): string => str_replace('{client}', (string) $row['client'], $word('cases_request_note'));
		$cases = $service['cases'];
		$first = array_shift($cases);
		$bands[] = ['layout' => 'cases', 'id' => 'cases', 'tone' => 'sand', 'fields' => [
			'look' => 'text_first',
			'heading' => $word('cases_heading'),
			'feature' => ['case' => $case($first), 'result_label' => $word('cases_result_label'), 'link_label' => $word('cases_link_label'), 'request_note' => $note($first)],
			'pair' => array_map(static fn(array $row): array => [
				'case' => $case($row),
				'label' => $row['client'] . ': ' . $word('cases_link_label'),
				'action' => 'request',
				'request_note' => $note($row),
				'show_result' => true,
			], $cases),
		]];
	}
	if ($service['questions']) {
		$bands[] = ['layout' => 'faq', 'id' => 'faq', 'tone' => 'canvas', 'fields' => $fields];
	}
	if (mh_service_related($service)) {
		$bands[] = ['layout' => 'related', 'id' => 'related', 'tone' => 'sand', 'fields' => $fields];
	}

	$closer = $service['closer'];
	$own = $closer['heading_1'] !== '';
	$bands[] = ['layout' => 'consultation', 'id' => 'consultation', 'tone' => 'emerald', 'fields' => [
		'look' => 'display',
		'heading_1' => mh_service_text($own ? $closer['heading_1'] : $word('closer_heading_1'), $service),
		'heading_2' => mh_service_text($own ? $closer['heading_2'] : $word('closer_heading_2'), $service),
		'text' => mh_service_text($closer['text'] !== '' ? $closer['text'] : $word('closer_text'), $service),
		'button_label' => $word('closer_button'),
	]];

	return $bands;
}

/**
 * What a service's hero sells: one named item at its own price, which the hero's button (and the empty order bar's)
 * adds to the order at once. The package marked most requested; the middle package when none is marked; on a
 * service without packages, the single service behind its "from" price. Null for a service sold by quote.
 * ['id' => the item's cart ID, 'name', 'price' (normal, what the cart charges before any discount), 'now' (what it
 * costs today), 'until' (its offer's last day, or '')].
 */
function mh_service_lead(array $service): ?array
{
	$packages = $service['packages'];
	$pick = null;
	foreach ($packages as $package) {
		if ($package['featured']) {
			$pick = $package;
			break;
		}
	}
	if (!$pick && $packages) {
		$pick = $packages[min(1, count($packages) - 1)];
	}
	if ($pick && $pick['price'] > 0) {
		return ['id' => $pick['id'], 'name' => mh_service_text($pick['name'], $service), 'price' => $pick['price'], 'now' => $pick['now'], 'until' => $pick['until']];
	}
	if ($service['from'] !== null) {
		foreach ($service['items'] as $item) {
			if (abs($item['now'] - $service['from']) < 0.005) {
				return ['id' => $item['id'], 'name' => mh_service_text($item['name'], $service), 'price' => $item['price'], 'now' => $item['now'], 'until' => $item['until']];
			}
		}
	}

	return null;
}

/**
 * The hero's second link, [address, words] or null: to the packages; to the single services when there are several
 * and no packages; none when the service sells one thing.
 */
function mh_service_more(array $service): ?array
{
	if ($service['packages']) {
		return ['#packages', __('Choose your package', 'media-hub')];
	}

	return count($service['items']) > 1 ? ['#menu', __('Choose your service', 'media-hub')] : null;
}

/** Where a service's own way in leads and what it says: its packages, else its single services, else the order form. */
function mh_service_buy(array $service): array
{
	if ($service['packages']) {
		return ['#packages', __('Choose your package', 'media-hub')];
	}
	if ($service['items']) {
		return ['#menu', __('Choose your service', 'media-hub')];
	}

	return ['#consultation', __('Request a quote', 'media-hub')];
}

// A service's own title and description for search engines and shared links.
add_filter('document_title_parts', function ($parts) {
	if (is_singular('mh_service') && ($service = mh_service(get_queried_object_id())) && $service['search_title'] !== '') {
		$parts['title'] = mh_service_text($service['search_title'], $service);
	}

	return $parts;
});

add_action('wp_head', function () {
	if (is_singular('mh_service') && ($service = mh_service(get_queried_object_id())) && $service['search_description'] !== '') {
		printf('<meta name="description" content="%s">' . "\n", esc_attr(mh_service_text($service['search_description'], $service)));
	}
}, 2);
