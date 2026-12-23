<?php
/**
 * Packages: the shared source the bands and the cart read (name, summary, price, "from" price, picture).
 *
 * Today a package is a post of type mh_package (acf-json/). Bands only ever call the functions below, so the
 * source behind them can change (for example to shop products) without touching a band.
 */

if (!defined('ABSPATH')) {
	exit;
}

/** One package as a plain array, or null when it does not exist. */
function mh_package($id): ?array
{
	$post = $id ? get_post((int) $id) : null;
	if (!$post || $post->post_type !== 'mh_package' || $post->post_status !== 'publish') {
		return null;
	}
	$price = (float) get_field('price', $post->ID);
	$from = (float) get_field('price_from', $post->ID);
	$short = (string) get_field('short_name', $post->ID);

	return [
		'id' => $post->ID,
		'slug' => $post->post_name, // the id the cart and "view the package" links use
		'name' => get_the_title($post),
		'short_name' => $short !== '' ? $short : get_the_title($post),
		'summary' => (string) get_field('summary', $post->ID),
		'price' => $price,
		'price_from' => $from > 0 ? $from : $price,
		'image' => (int) get_post_thumbnail_id($post),
	];
}

/** Several packages, in the given order; missing ones are skipped. */
function mh_packages($ids): array
{
	return array_values(array_filter(array_map('mh_package', is_array($ids) ? $ids : [])));
}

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
