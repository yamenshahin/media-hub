<?php
/**
 * The shop behind the cart: WooCommerce, when it is active.
 *
 * The theme keeps its own cart (the header's button and sheet, the order bar, the counters and add buttons) and its
 * own checkout band; the shop plugin keeps the cart itself, takes the order and the payment. Nothing of the plugin's
 * catalogue is shown: a visitor only ever sees a service page.
 *
 * - Products. Everything that can be added to an order (a service's packages, single services and second group, and
 *   the packages of the packages band) is mirrored as a hidden, virtual product whose SKU is the row's cart ID and
 *   whose price is the row's. Prices are still entered once, on the service or the package: saving it updates its
 *   products (mh_shop_sync_service(), mh_shop_sync_package()). A product has no page of its own: its address leads
 *   to its service page, and products stay out of search and sitemaps.
 * - Cart. The script reads and writes the plugin's cart through its Store API (assets/js/site.js, "Cart"). The
 *   bundle discount of Site facts is applied to the plugin's totals as a negative fee, by the same sum the script
 *   shows.
 * - Checkout. The checkout band posts its own form to the plugin's checkout, which validates, creates the order and
 *   hands it to the payment method; the order-received view reads the order back.
 *
 * Without the plugin none of this runs: the cart lives in the browser and "checkout" writes the order into the
 * page's request form.
 */

if (!defined('ABSPATH')) {
	exit;
}

/** Whether the shop plugin is there. */
function mh_shop_ready(): bool
{
	return function_exists('WC') && class_exists('WooCommerce');
}

add_action('after_setup_theme', function () {
	add_theme_support('woocommerce');
});

// ---------------------------------------------------------------------------
// Products: mirrored from what is sold
// ---------------------------------------------------------------------------

/** The product behind a buyable row, by the row's cart ID (the product's SKU). 0 when there is none. */
function mh_shop_product_id(string $cart_id): int
{
	static $cache = [];
	if ($cart_id === '' || !mh_shop_ready()) {
		return 0;
	}
	if (!isset($cache[$cart_id])) {
		$cache[$cart_id] = (int) wc_get_product_id_by_sku($cart_id);
	}

	return $cache[$cart_id];
}

/** The attribute a buyable block carries so the cart can add its product (empty without the shop). Safe to print. */
function mh_shop_product_attr(string $cart_id): string
{
	$product = mh_shop_product_id($cart_id);

	return $product ? ' data-product-id="' . $product . '"' : '';
}

/**
 * Creates or updates the hidden product behind one buyable row.
 *
 * $name: as an order shows it (the service's name with the row's); $short: as the cart shows it (the row's name);
 * $source: the service or package it mirrors.
 */
function mh_shop_put_product(string $cart_id, string $name, string $short, float $price, int $source): int
{
	if (!mh_shop_ready() || $cart_id === '' || $price <= 0) {
		return 0;
	}
	$id = (int) wc_get_product_id_by_sku($cart_id);
	$product = $id ? wc_get_product($id) : null;
	if (!$product) {
		$product = new WC_Product_Simple();
	}
	$product->set_name($name);
	$product->set_sku($cart_id);
	$product->set_regular_price((string) $price);
	$product->set_sale_price('');
	$product->set_virtual(true);
	$product->set_catalog_visibility('hidden');
	$product->set_reviews_allowed(false);
	$product->set_status('publish');
	$product->update_meta_data('_mh_short_name', $short);
	$product->update_meta_data('_mh_source', $source);

	return (int) $product->save();
}

/** Takes off sale the products that mirror $source and are not in $keep (rows that were removed). */
function mh_shop_retire_products(int $source, array $keep): void
{
	$stale = get_posts([
		'post_type' => 'product',
		'post_status' => 'publish',
		'numberposts' => -1,
		'fields' => 'ids',
		'post__not_in' => $keep ?: [0],
		'meta_key' => '_mh_source',
		'meta_value' => $source,
	]);
	foreach ($stale as $id) {
		wp_update_post(['ID' => $id, 'post_status' => 'draft']);
	}
}

/** Mirrors a service's buyable rows as products. */
function mh_shop_sync_service(int $service_id): void
{
	if (!mh_shop_ready()) {
		return;
	}
	$service = mh_service($service_id);
	$kept = [];
	if ($service) {
		foreach (array_merge($service['packages'], $service['items'], $service['extras']) as $row) {
			$short = mh_service_text($row['name'], $service);
			$kept[] = mh_shop_put_product($row['id'], $service['name'] . ': ' . $short, $short, (float) $row['price'], $service_id);
		}
	}
	mh_shop_retire_products($service_id, array_filter($kept));
}

/** Mirrors a package (the packages band) as a product. */
function mh_shop_sync_package(int $package_id): void
{
	if (!mh_shop_ready()) {
		return;
	}
	$package = mh_package($package_id);
	$kept = $package ? [mh_shop_put_product($package['slug'], $package['name'], $package['name'], (float) $package['price'], $package_id)] : [];
	mh_shop_retire_products($package_id, array_filter($kept));
}

// Saving a service or a package in the admin updates its products.
add_action('acf/save_post', function ($post_id) {
	$type = is_numeric($post_id) ? get_post_type((int) $post_id) : '';
	if ($type === 'mh_service') {
		mh_shop_sync_service((int) $post_id);
	} elseif ($type === 'mh_package') {
		mh_shop_sync_package((int) $post_id);
	}
}, 20);

// Products are never shown as a catalogue: out of search and sitemaps, no archive.
add_filter('woocommerce_register_post_type_product', function ($args) {
	$args['exclude_from_search'] = true;
	$args['has_archive'] = false;

	return $args;
});
add_filter('wp_sitemaps_post_types', function ($types) {
	unset($types['product']);

	return $types;
});
add_filter('wp_sitemaps_taxonomies', function ($taxonomies) {
	foreach (['product_cat', 'product_tag', 'product_brand', 'product_shipping_class'] as $name) {
		unset($taxonomies[$name]);
	}

	return $taxonomies;
});

// A product has no page of its own: its address leads to the page it is sold on. The plugin's shop, category and
// cart pages lead to the services page and the checkout (the cart is the header's sheet).
add_action('template_redirect', function () {
	if (!mh_shop_ready()) {
		return;
	}
	$to = '';
	if (is_product()) {
		$source = (int) get_post_meta(get_queried_object_id(), '_mh_source', true);
		$to = $source && get_post_type($source) === 'mh_service' ? (string) get_permalink($source) : mh_services_url();
	} elseif (is_shop() || is_product_taxonomy()) {
		$to = mh_services_url();
	} elseif (is_cart()) {
		$to = wc_get_checkout_url();
	}
	if ($to !== '' || is_product() || is_shop() || is_product_taxonomy()) {
		wp_safe_redirect($to !== '' ? $to : home_url('/'), 302);
		exit;
	}
}, 5);

// ---------------------------------------------------------------------------
// Cart
// ---------------------------------------------------------------------------

/** The attributes that tie the cart sheet to the shop's cart (empty without the shop). Safe to print. */
function mh_shop_cart_attrs(): string
{
	return mh_shop_ready() ? ' data-cart-api="' . esc_url(rest_url('wc/store/v1/cart')) . '"' : '';
}

/** Where "checkout" leads: the shop's checkout, or '' without the shop (then the order is written into the request form). */
function mh_shop_checkout_url(): string
{
	return mh_shop_ready() ? (string) wc_get_checkout_url() : '';
}

/** The bundle discount as a label: "Multi-service discount (15%)". */
function mh_shop_discount_label(): string
{
	$rule = mh_bundle_rule();
	$rate = $rule ? rtrim(rtrim(number_format($rule['rate'], 2), '0'), '.') : '';

	/* translators: %s: discount in percent */
	return sprintf(__('Multi-service discount (%s%%)', 'media-hub'), $rate);
}

// The bundle rule of Site facts, applied to the shop's totals by the sum the cart sheet shows: from the unit count
// that earns it, the rate off the subtotal, rounded.
add_action('woocommerce_cart_calculate_fees', function ($cart) {
	$rule = mh_bundle_rule();
	if (!$rule || !is_object($cart)) {
		return;
	}
	$units = 0;
	foreach ($cart->get_cart() as $item) {
		$units += (int) $item['quantity'];
	}
	if ($units < $rule['min']) {
		return;
	}
	$discount = round((float) $cart->get_subtotal() * $rule['rate'] / 100);
	if ($discount > 0) {
		$cart->add_fee(mh_shop_discount_label(), -$discount, false);
	}
});

// The cart sheet shows a row's own name; an order shows the product's full name.
add_action('init', function () {
	if (!function_exists('woocommerce_store_api_register_endpoint_data')) {
		return;
	}
	woocommerce_store_api_register_endpoint_data([
		'endpoint' => 'cart-item',
		'namespace' => 'media-hub',
		'data_callback' => static function ($item) {
			$product = is_array($item) && isset($item['data']) && is_object($item['data']) ? $item['data'] : null;
			$short = $product ? (string) $product->get_meta('_mh_short_name') : '';

			return ['name' => $short !== '' ? $short : ($product ? $product->get_name() : '')];
		},
		'schema_callback' => static function () {
			return ['name' => ['description' => 'The name the cart sheet shows for this line.', 'type' => 'string', 'context' => ['view', 'edit'], 'readonly' => true]];
		},
		'schema_type' => ARRAY_A,
	]);
});

/** A product's name as the cart shows it. */
function mh_shop_short_name($product): string
{
	if (!is_object($product)) {
		return '';
	}
	$short = (string) $product->get_meta('_mh_short_name');

	return $short !== '' ? $short : (string) $product->get_name();
}

/** The cart as the checkout band first prints it: lines (name, unit, qty, total), subtotal, discount, total. */
function mh_shop_cart(): array
{
	$cart = mh_shop_ready() && WC()->cart ? WC()->cart : null;
	$out = ['lines' => [], 'subtotal' => 0.0, 'discount' => 0.0, 'total' => 0.0];
	if (!$cart) {
		return $out;
	}
	$cart->calculate_totals();
	foreach ($cart->get_cart() as $item) {
		$qty = (int) $item['quantity'];
		$unit = (float) $item['data']->get_price();
		$out['lines'][] = ['name' => mh_shop_short_name($item['data']), 'unit' => $unit, 'qty' => $qty, 'total' => $unit * $qty];
	}
	$out['subtotal'] = (float) $cart->get_subtotal();
	$out['discount'] = max(0.0, -(float) $cart->get_fee_total());
	$out['total'] = (float) $cart->get_total('edit');

	return $out;
}

// ---------------------------------------------------------------------------
// Checkout
// ---------------------------------------------------------------------------

// The checkout band has its own empty-cart state.
add_filter('woocommerce_checkout_redirect_empty_cart', '__return_false');

// What the checkout asks for: a full name, a company (optional), a mobile number, an email address, and notes.
add_filter('woocommerce_checkout_fields', function ($fields) {
	$billing = (array) ($fields['billing'] ?? []);
	$keep = [];
	foreach (['billing_first_name' => true, 'billing_company' => false, 'billing_phone' => true, 'billing_email' => true] as $key => $required) {
		if (isset($billing[$key])) {
			$keep[$key] = ['required' => $required] + $billing[$key];
		}
	}
	if (isset($keep['billing_first_name'])) {
		$keep['billing_first_name']['label'] = __('Full name', 'media-hub');
	}
	$fields['billing'] = $keep;
	$fields['shipping'] = [];
	if (isset($fields['order']['order_comments'])) {
		$fields['order'] = ['order_comments' => $fields['order']['order_comments']];
	}

	return $fields;
}, 20);

// The mobile number must have the same shape the request form accepts.
add_action('woocommerce_after_checkout_validation', function ($data, $errors) {
	$pattern = (string) apply_filters('media_hub_mobile_pattern', '(?:\+?966|0)?5\d{8}');
	$mobile = preg_replace('/[\s-]/', '', (string) ($data['billing_phone'] ?? ''));
	if ($mobile !== '' && $pattern !== '' && !preg_match('/^(?:' . $pattern . ')$/', $mobile) && is_object($errors) && !$errors->get_error_message('billing_phone_validation')) {
		$form = (array) mh_site('request', []);
		$errors->add('billing_phone_validation', esc_html(mh_text($form['error_mobile'] ?? __('Enter a valid mobile number.', 'media-hub'))), ['id' => 'billing_phone']);
	}
}, 10, 2);

/** Whether the page being shown is the order-received view of the checkout. */
function mh_shop_is_received(): bool
{
	return mh_shop_ready() && is_checkout() && is_wc_endpoint_url('order-received');
}

/**
 * The order the order-received view shows, or null: the order named in the address, when the key in the address is
 * the order's own. As plain data: ref, lines (name, unit, qty, total), subtotal, discount, total, name, company,
 * mobile, email, payment, notes.
 */
function mh_shop_received_order(): ?array
{
	if (!mh_shop_is_received()) {
		return null;
	}
	$order = wc_get_order(absint(get_query_var('order-received')));
	// phpcs:ignore WordPress.Security.NonceVerification -- the order's own key is the proof.
	$key = isset($_GET['key']) ? wc_clean(wp_unslash($_GET['key'])) : '';
	if (!$order || !is_string($key) || $key === '' || !hash_equals($order->get_order_key(), $key)) {
		return null;
	}

	$lines = [];
	foreach ($order->get_items() as $item) {
		$qty = max(1, (int) $item->get_quantity());
		$total = (float) $item->get_subtotal();
		$product = $item->get_product();
		$lines[] = ['name' => $product ? mh_shop_short_name($product) : $item->get_name(), 'unit' => $total / $qty, 'qty' => $qty, 'total' => $total];
	}
	$discount = 0.0;
	foreach ($order->get_fees() as $fee) {
		$discount += max(0.0, -(float) $fee->get_total());
	}

	return [
		'ref' => '#' . $order->get_order_number(),
		'lines' => $lines,
		'subtotal' => (float) $order->get_subtotal(),
		'discount' => $discount,
		'total' => (float) $order->get_total(),
		'name' => trim($order->get_billing_first_name() . ' ' . $order->get_billing_last_name()),
		'company' => (string) $order->get_billing_company(),
		'mobile' => (string) $order->get_billing_phone(),
		'email' => (string) $order->get_billing_email(),
		'payment' => (string) $order->get_payment_method_title(),
		'notes' => (string) $order->get_customer_note(),
	];
}

// ---------------------------------------------------------------------------
// The plugin's own front end
// ---------------------------------------------------------------------------

// The plugin's stylesheets and scripts are for its own pages. The theme draws the cart and the checkout itself, so
// they load on the account pages only, which are the plugin's own pages in the theme's type and colours.
add_filter('woocommerce_enqueue_styles', function ($styles) {
	return function_exists('is_account_page') && is_account_page() ? $styles : [];
});
add_action('wp_enqueue_scripts', function () {
	if (!mh_shop_ready() || is_account_page()) {
		return;
	}
	foreach (['wc-blocks-style', 'wc-blocks-vendors-style', 'woocommerce-inline', 'brands-styles', 'woocommerce-general', 'woocommerce-layout', 'woocommerce-smallscreen', 'select2'] as $handle) {
		wp_dequeue_style($handle);
	}
	foreach (['woocommerce', 'wc-add-to-cart', 'wc-cart-fragments', 'wc-checkout', 'wc-order-attribution', 'sourcebuster-js', 'jquery-blockui', 'wc-jquery-blockui', 'js-cookie', 'wc-js-cookie', 'selectWoo', 'wc-country-select', 'wc-address-i18n'] as $handle) {
		wp_dequeue_script($handle);
	}
}, 100);
