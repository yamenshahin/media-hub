<?php
/**
 * Prices: one source for every price a page shows.
 *
 * No price is typed on a page. A price is entered once, on a service's own row (a package or a single service), and
 * a band only names what it shows:
 * - a card names one buyable row (mh_buyable()): the packages band, the sample order of the workflow band, the
 *   destinations of the blueprint band, a case study's link;
 * - a block that stands for several services names them and shows the lowest "from" among them
 *   (mh_services_from()): the story's steps, the panels, the rows of the need menu;
 * - a platform of Site facts names its service and shows that service's "from" (the network band).
 *
 * Offers, two kinds:
 * - a row's own offer price with a first and a last day, for the whole site (mh_row_prices(); mirrored to the row's
 *   product as a scheduled sale by inc/shop.php);
 * - a page's offer (mh_page_offer()): a shop coupon picked on the page, with an end date and limited to the rows the
 *   page's cards pick. On that page those cards show the offer; adding one from that page applies the coupon.
 * Offers are the shop's: without the shop plugin every price is the normal one.
 *
 * The cart's bundle rule is here too. A buyer never gets an offer and the bundle discount together: the cart gives
 * the larger of the two as one discount line (inc/shop.php).
 */

if (!defined('ABSPATH')) {
	exit;
}

// ---------------------------------------------------------------------------
// The bundle rule
// ---------------------------------------------------------------------------

/** The cart's bundle rule: ['min' => units, 'rate' => percent], or null when there is none. */
function mh_bundle_rule(): ?array
{
	$min = (int) mh_site('bundle_min', 0);
	$rate = (float) mh_site('bundle_rate', 0);

	return $min > 0 && $rate > 0 ? ['min' => $min, 'rate' => $rate] : null;
}

/** What a number of units costs together, with the bundle rule applied (same rounding as the cart script). */
function mh_bundle_total(array $prices): float
{
	$total = array_sum($prices);
	$rule = mh_bundle_rule();
	if ($rule && count($prices) >= $rule['min']) {
		$total -= round($total * $rule['rate'] / 100);
	}

	return $total;
}

// ---------------------------------------------------------------------------
// A row's own offer
// ---------------------------------------------------------------------------

/** A stored date as Y-m-d ('' when empty or unreadable). */
function mh_date($value): string
{
	$value = trim((string) $value);
	$time = $value !== '' ? strtotime($value) : false;

	return $time ? gmdate('Y-m-d', $time) : '';
}

/** A day in words, e.g. "31 December 2026", in the site's language (the order of its parts is the translation's). */
function mh_day(string $date): string
{
	$time = $date !== '' ? strtotime($date . ' 12:00:00') : false;

	/* translators: a date as PHP writes it: j = day, F = month in words, Y = year. Change the order for your language. */
	return $time ? wp_date(_x('j F Y', 'date format', 'media-hub'), $time) : '';
}

/**
 * The prices of one row of a service (a package or a single service), from its fields:
 * - price: the normal price, the one the cart charges before any discount;
 * - offer: ['price', 'from', 'to'] when an offer price is entered and lower than the normal price, else null
 *   (the dates are Y-m-d, '' = open);
 * - now: the price to show today (the offer's while it runs, with the shop there to charge it);
 * - until: the offer's last day while it runs, '' otherwise.
 */
function mh_row_prices(array $row): array
{
	$price = (float) ($row['price'] ?? 0);
	$offer_price = (float) ($row['offer_price'] ?? 0);
	$offer = $offer_price > 0 && $offer_price < $price ? ['price' => $offer_price, 'from' => mh_date($row['offer_from'] ?? ''), 'to' => mh_date($row['offer_to'] ?? '')] : null;
	$today = wp_date('Y-m-d');
	$runs = $offer && mh_shop_ready() && ($offer['from'] === '' || $today >= $offer['from']) && ($offer['to'] === '' || $today <= $offer['to']);

	return ['price' => $price, 'offer' => $offer, 'now' => $runs ? $offer['price'] : $price, 'until' => $runs ? $offer['to'] : ''];
}

// ---------------------------------------------------------------------------
// Buyable rows, by cart ID
// ---------------------------------------------------------------------------

/** A service by its slug, or null. */
function mh_service_by_slug(string $slug): ?array
{
	$post = $slug !== '' ? get_page_by_path($slug, OBJECT, 'mh_service') : null;

	return $post ? mh_service($post->ID) : null;
}

/** Slugs of the published services, longest first (a row's cart ID starts with its service's slug). */
function mh_service_slugs(): array
{
	static $slugs = null;
	if ($slugs === null) {
		$slugs = array_map(static fn($post) => $post->post_name, get_posts(['post_type' => 'mh_service', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => ['menu_order' => 'ASC', 'title' => 'ASC']]));
		usort($slugs, static fn($a, $b) => strlen($b) <=> strlen($a));
	}

	return $slugs;
}

/**
 * One buyable row by its cart ID (the service's slug, a hyphen, the row's key), or null when it is not there.
 * id, name, line, price (normal), now, until, offer, kind (package | item), service (slug), service_name, url.
 */
function mh_buyable($id): ?array
{
	static $cache = [];
	$id = is_string($id) ? trim($id) : '';
	if ($id === '') {
		return null;
	}
	if (array_key_exists($id, $cache)) {
		return $cache[$id];
	}
	$cache[$id] = null;
	foreach (mh_service_slugs() as $slug) {
		if (strpos($id, $slug . '-') !== 0) {
			continue;
		}
		$service = mh_service_by_slug($slug);
		foreach ($service ? ['package' => $service['packages'], 'item' => $service['items']] : [] as $kind => $rows) {
			foreach ($rows as $row) {
				if ($row['id'] === $id) {
					return $cache[$id] = [
						'id' => $id,
						'name' => mh_service_text($row['name'], $service),
						'line' => mh_service_text($kind === 'package' ? $row['for_whom'] : $row['sentence'], $service),
						'price' => $row['price'],
						'now' => $row['now'],
						'until' => $row['until'],
						'offer' => $row['offer'],
						'kind' => $kind,
						'service' => $service['slug'],
						'service_name' => $service['name'],
						'url' => $service['url'],
					];
				}
			}
		}
	}

	return $cache[$id];
}

/** Several rows, in the given order; missing ones are skipped. */
function mh_buyables($ids): array
{
	return array_values(array_filter(array_map('mh_buyable', is_array($ids) ? $ids : [])));
}

/** The lowest "from" price among some services (by slug), or null when none of them has a price. */
function mh_services_from($slugs): ?float
{
	$prices = [];
	foreach (is_array($slugs) ? $slugs : [] as $slug) {
		$service = is_string($slug) ? mh_service_by_slug($slug) : null;
		if ($service && $service['from'] !== null) {
			$prices[] = (float) $service['from'];
		}
	}

	return $prices ? min($prices) : null;
}

/**
 * The cards of the page's packages band (its first one): [['row' => mh_buyable(), 'image' => attachment ID], …].
 * The sample order of the workflow band and every "view the package" link follow these, so they cannot disagree.
 */
function mh_page_cards(?int $post_id = null): array
{
	static $cache = [];
	$post_id = $post_id ?: (int) get_queried_object_id();
	if (isset($cache[$post_id])) {
		return $cache[$post_id];
	}
	$cards = [];
	foreach (mh_page_bands($post_id) as $band) {
		if ($band['layout'] !== 'packages') {
			continue;
		}
		foreach ((array) ($band['fields']['cards'] ?? []) as $card) {
			$row = is_array($card) ? mh_buyable($card['row'] ?? '') : null;
			if ($row) {
				$cards[] = ['row' => $row, 'image' => (int) ($card['image'] ?? 0)];
			}
		}
		break;
	}

	return $cache[$post_id] = $cards;
}

/** The cart ID of the page's card that sells one of these services ('' when no card does). */
function mh_page_card_of($slugs): string
{
	$slugs = array_filter(is_array($slugs) ? $slugs : [$slugs], 'is_string');
	foreach (mh_page_cards() as $card) {
		if (in_array($card['row']['service'], $slugs, true)) {
			return $card['row']['id'];
		}
	}

	return '';
}

/**
 * Attributes of a link to the page's packages band on behalf of some services: the band's address, and the card to
 * light when the page has one of theirs. Safe to print.
 */
function mh_services_link($slugs): string
{
	$card = mh_page_card_of($slugs);

	return 'href="' . esc_url(mh_band_url('packages')) . '"' . ($card !== '' ? ' data-pkg-spot="' . esc_attr($card) . '"' : '');
}

// ---------------------------------------------------------------------------
// A page's offer
// ---------------------------------------------------------------------------

/**
 * The offer a page carries, while it can be used, or null: a shop coupon picked on the page (field "offer").
 * code, type (percent | fixed_product), amount, until (its last day as Y-m-d, '' when it has no end), products (the
 * product IDs it is limited to). Unset, expired, used up, of another kind or without the shop: null.
 */
function mh_page_offer(?int $post_id = null): ?array
{
	static $cache = [];
	$post_id = $post_id ?: (int) get_queried_object_id();
	if (array_key_exists($post_id, $cache)) {
		return $cache[$post_id];
	}
	$cache[$post_id] = null;
	$coupon_id = $post_id && mh_shop_ready() && function_exists('get_field') && get_post_type($post_id) === 'page' ? (int) get_field('offer', $post_id) : 0;
	if (!$coupon_id || get_post_type($coupon_id) !== 'shop_coupon' || get_post_status($coupon_id) !== 'publish') {
		return null;
	}
	$coupon = new WC_Coupon($coupon_id);
	$expires = $coupon->get_date_expires();
	$limit = (int) $coupon->get_usage_limit();
	if (
		!in_array($coupon->get_discount_type(), ['percent', 'fixed_product'], true)
		|| (float) $coupon->get_amount() <= 0
		|| ($expires && $expires->getTimestamp() <= time())
		|| ($limit > 0 && (int) $coupon->get_usage_count() >= $limit)
	) {
		return null;
	}

	return $cache[$post_id] = [
		'id' => $coupon_id,
		'code' => (string) $coupon->get_code(),
		'type' => (string) $coupon->get_discount_type(),
		'amount' => (float) $coupon->get_amount(),
		// The shop ends a coupon at the first moment of its expiry date: the last day it works is the day before.
		'until' => $expires ? wp_date('Y-m-d', $expires->getTimestamp() - 1) : '',
		'products' => array_map('intval', (array) $coupon->get_product_ids()),
	];
}

/** What a price becomes under an offer (a percentage off, or a sum off each unit), never below zero. */
function mh_offer_price(array $offer, float $price): float
{
	$off = $offer['type'] === 'percent' ? round($price * $offer['amount'] / 100) : $offer['amount'];

	return max(0.0, $price - $off);
}

/**
 * What a card shows for a row on this page: ['price' => to show, 'was' => the normal price when an offer runs (else
 * 0), 'until' => the offer's last day (Y-m-d or ''), 'code' => the page offer's coupon when it is the one shown].
 * A row with its own offer and a page offer shows the lower price of the two.
 */
function mh_card_price(array $row, ?array $offer = null): array
{
	$out = ['price' => $row['now'], 'was' => $row['now'] < $row['price'] ? $row['price'] : 0.0, 'until' => $row['until'], 'code' => ''];
	$product = $offer ? mh_shop_product_id($row['id']) : 0;
	if ($offer && $product && in_array($product, $offer['products'], true)) {
		$price = mh_offer_price($offer, (float) $row['price']);
		if ($price < $out['price']) {
			$out = ['price' => $price, 'was' => (float) $row['price'], 'until' => $offer['until'], 'code' => $offer['code']];
		} else {
			$out['code'] = $offer['code']; // still applied on adding: the cart works out the larger discount itself
		}
	}

	return $out;
}

/** The small line under an offer price: "Offer ends on 31 December 2026", or "Limited offer" when it has no end. */
function mh_offer_line(string $until): string
{
	/* translators: %s: a date, e.g. 31 December 2026 */
	return $until !== '' ? sprintf(__('Offer ends on %s', 'media-hub'), mh_day($until)) : __('Limited-time offer', 'media-hub');
}

// The choices of the fields that pick a row or services are filled in when the field is drawn on the edit screen
// only, so no name of a service ever reaches acf-json/.
foreach (['field_mh_packages_cards_row', 'field_mh_workflow_cart_rows', 'field_mh_blueprint_nodes_package', 'field_mh_cases_pair_package'] as $mh_key) {
	add_filter('acf/prepare_field/key=' . $mh_key, function ($field) {
		if (is_array($field)) {
			$choices = [];
			foreach (mh_services() as $service) {
				foreach (array_merge($service['packages'], $service['items']) as $row) {
					$choices[$service['name']][$row['id']] = mh_service_text($row['name'], $service) . ' · ' . mh_price($row['price']);
				}
			}
			$field['choices'] = $choices;
		}

		return $field;
	});
}
foreach (['field_mh_story_steps_services', 'field_mh_panels_panels_services', 'field_mh_hero_menu_rows_services', 'field_mh_site_platforms_service'] as $mh_key) {
	add_filter('acf/prepare_field/key=' . $mh_key, function ($field) {
		if (is_array($field)) {
			$field['choices'] = array_column(mh_services(), 'name', 'slug');
		}

		return $field;
	});
}
unset($mh_key);
