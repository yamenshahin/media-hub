<?php
/**
 * The shop behind the cart: WooCommerce, when it is active.
 *
 * The theme keeps its own cart (the header's button and sheet, the order bar, the counters and add buttons) and its
 * own checkout band; the shop plugin keeps the cart itself, takes the order and the payment. Nothing of the plugin's
 * catalogue is shown: a visitor only ever sees a service page.
 *
 * - Products. Everything that can be added to an order (a service's packages, single services and second group)
 *   is mirrored as a hidden, virtual product whose SKU is the row's cart ID and whose price is the row's. Prices are
 *   still entered once, on the service: saving it updates its products (mh_shop_sync_service()). A row's offer price
 *   and dates become the product's scheduled sale. A product has no page of its own: its address leads to its
 *   service page, and products stay out of search and sitemaps.
 * - Cart. The script reads and writes the plugin's cart through its Store API (assets/js/site.js, "Cart"). A line
 *   is always charged at its normal price and the cart gets one discount line (mh_shop_discount()): the larger of
 *   what its offers save (a row's own offer; a page's offer, which is a coupon of the plugin's picked up by adding
 *   from that page) and what the bundle rule of Site facts saves. They never add up.
 * - Checkout. The checkout band posts its own form to the plugin's checkout, which validates, creates the order and
 *   hands it to the payment method; the order-received view reads the order back. A payment method may send the
 *   buyer away to pay: the band follows where the method points, shows a payment that failed when the buyer comes
 *   back (the plugin's queued notices, and the error such a method puts in the checkout's address), and has a
 *   pay-for-order view for an order that already exists (the plugin's order-pay address).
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
 * $source: the service it mirrors; $offer: the row's offer (['price', 'from', 'to'], dates as Y-m-d or ''), which
 * becomes the product's scheduled sale, from the first moment of its first day to the last of its last.
 */
function mh_shop_put_product(string $cart_id, string $name, string $short, float $price, int $source, ?array $offer = null): int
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
	$product->set_sale_price($offer ? (string) $offer['price'] : '');
	$product->set_date_on_sale_from($offer && $offer['from'] !== '' ? $offer['from'] . ' 00:00:00' : '');
	$product->set_date_on_sale_to($offer && $offer['to'] !== '' ? $offer['to'] . ' 23:59:59' : '');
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
			$kept[] = mh_shop_put_product($row['id'], $service['name'] . ': ' . $short, $short, (float) $row['price'], $service_id, $row['offer'] ?? null);
		}
	}
	mh_shop_retire_products($service_id, array_filter($kept));
}

/**
 * Ties a page's offer to the page: the coupon picked on it is limited to the products of the rows its cards pick
 * (every page that carries the same coupon adds its own), and marked as an offer of the theme's, so the cart counts
 * it in the one discount line. A page whose cards pick nothing leaves the coupon alone.
 */
function mh_shop_sync_offer(int $page_id): void
{
	$coupon_id = mh_shop_ready() && function_exists('get_field') ? (int) get_field('offer', $page_id) : 0;
	if (!$coupon_id || get_post_type($coupon_id) !== 'shop_coupon') {
		return;
	}
	$products = [];
	foreach (get_posts(['post_type' => 'page', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => 'offer', 'meta_value' => $coupon_id]) as $id) {
		foreach (mh_page_cards((int) $id) as $card) {
			$product = mh_shop_product_id($card['row']['id']);
			if ($product) {
				$products[$product] = $product;
			}
		}
	}
	if (!$products) {
		return;
	}
	$coupon = new WC_Coupon($coupon_id);
	$coupon->set_product_ids(array_values($products));
	$coupon->update_meta_data('_mh_offer', '1');
	$coupon->save();
}

// Saving a service in the admin updates its products; saving a page ties its offer to its cards.
add_action('acf/save_post', function ($post_id) {
	$type = is_numeric($post_id) ? get_post_type((int) $post_id) : '';
	if ($type === 'mh_service') {
		mh_shop_sync_service((int) $post_id);
	} elseif ($type === 'page') {
		mh_shop_sync_offer((int) $post_id);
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

/** The offers a cart has picked up and can still use: the applied coupons that are page offers and have not ended. */
function mh_shop_cart_offers($cart): array
{
	$offers = [];
	foreach (is_object($cart) ? (array) $cart->get_applied_coupons() : [] as $code) {
		$coupon = new WC_Coupon($code);
		$expires = $coupon->get_date_expires();
		if (
			$coupon->get_id()
			&& $coupon->get_meta('_mh_offer')
			&& in_array($coupon->get_discount_type(), ['percent', 'fixed_product'], true)
			&& $coupon->get_product_ids()
			&& !($expires && $expires->getTimestamp() <= time())
		) {
			$offers[] = $coupon;
		}
	}

	return $offers;
}

/**
 * The one discount a cart gets: ['amount', 'label', 'kind' (offer | bundle | '')].
 *
 * Two sums are worked out on the normal prices and the larger one wins; they never add up:
 * - what the offers save: for each line, the larger of its row's own offer (the product's sale, while it runs) and
 *   a page's offer the buyer picked up that covers it, times the units;
 * - what the bundle rule saves: from the unit count that earns it, the rate off the normal subtotal, rounded.
 */
function mh_shop_discount($cart): array
{
	$none = ['amount' => 0.0, 'label' => '', 'kind' => ''];
	if (!is_object($cart)) {
		return $none;
	}
	$offers = mh_shop_cart_offers($cart);
	$units = 0;
	$normal = 0.0;
	$saved = 0.0;
	foreach ($cart->get_cart() as $item) {
		$product = $item['data'] ?? null;
		if (!is_object($product)) {
			continue;
		}
		$qty = (int) $item['quantity'];
		$price = (float) $product->get_regular_price('edit');
		$units += $qty;
		$normal += $price * $qty;
		$off = $product->is_on_sale('edit') ? max(0.0, $price - (float) $product->get_sale_price('edit')) : 0.0;
		foreach ($offers as $coupon) {
			if (in_array($product->get_id(), array_map('intval', $coupon->get_product_ids()), true)) {
				$off = max($off, $coupon->get_discount_type() === 'percent' ? round($price * (float) $coupon->get_amount() / 100) : min($price, (float) $coupon->get_amount()));
			}
		}
		$saved += $off * $qty;
	}
	$rule = mh_bundle_rule();
	$bundle = $rule && $units >= $rule['min'] ? round($normal * $rule['rate'] / 100) : 0.0;
	$saved = round($saved);
	if ($saved <= 0 && $bundle <= 0) {
		return $none;
	}

	return $saved >= $bundle
		? ['amount' => (float) $saved, 'label' => __('Offer discount', 'media-hub'), 'kind' => 'offer']
		: ['amount' => (float) $bundle, 'label' => mh_shop_discount_label(), 'kind' => 'bundle'];
}

// A mirrored product is always charged at its normal price: what its offer takes off is part of the cart's one
// discount line, never a lower line price as well. This runs after the plugin's own handling of a scheduled sale
// (which would hand out the sale price here), and it reads the dates as they are now, so an offer ends on time.
add_filter('woocommerce_product_get_price', function ($price, $product) {
	return is_object($product) && $product->get_meta('_mh_source') ? $product->get_regular_price('edit') : $price;
}, 1000, 2);

// A page's offer takes nothing off by itself: it is counted in the one discount line instead.
add_filter('woocommerce_coupon_get_discount_amount', function ($discount, $discounting_amount, $cart_item, $single, $coupon) {
	return is_object($coupon) && $coupon->get_meta('_mh_offer') ? 0 : $discount;
}, 20, 5);

// The one discount line, on the shop's totals (the cart sheet, the checkout and the order read it from there).
add_action('woocommerce_cart_calculate_fees', function ($cart) {
	$discount = mh_shop_discount($cart);
	if ($discount['amount'] > 0) {
		$cart->add_fee($discount['label'], -$discount['amount'], false);
	}
});

// The cart sheet shows a row's own name; an order shows the product's full name.
add_action('init', function () {
	if (!function_exists('woocommerce_store_api_register_endpoint_data')) {
		return;
	}
	// The cart's one discount, with its name, for the sheet, the order bar and the checkout.
	woocommerce_store_api_register_endpoint_data([
		'endpoint' => 'cart',
		'namespace' => 'media-hub',
		'data_callback' => static function () {
			$discount = mh_shop_discount(WC()->cart);

			return ['discount' => (float) $discount['amount'], 'label' => (string) $discount['label'], 'kind' => (string) $discount['kind']];
		},
		'schema_callback' => static function () {
			return [
				'discount' => ['description' => 'The cart\'s one discount.', 'type' => 'number', 'context' => ['view', 'edit'], 'readonly' => true],
				'label' => ['description' => 'The name of that discount.', 'type' => 'string', 'context' => ['view', 'edit'], 'readonly' => true],
				'kind' => ['description' => 'offer, bundle, or empty.', 'type' => 'string', 'context' => ['view', 'edit'], 'readonly' => true],
			];
		},
		'schema_type' => ARRAY_A,
	]);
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

/** The cart as the checkout band first prints it: lines (name, unit, qty, total), subtotal, discount and its name, total. */
function mh_shop_cart(): array
{
	$cart = mh_shop_ready() && WC()->cart ? WC()->cart : null;
	$out = ['lines' => [], 'subtotal' => 0.0, 'discount' => 0.0, 'discount_label' => mh_shop_discount_label(), 'total' => 0.0];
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
	$discount = mh_shop_discount($cart);
	if ($discount['label'] !== '') {
		$out['discount_label'] = $discount['label'];
	}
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

// The form asks for one full name. An order keeps it as a first and a last name (everything after the first word),
// and takes the shop's own country, so a payment method that passes the buyer's details on has real values. The pages
// keep showing the name as one.
add_filter('woocommerce_checkout_posted_data', function ($data) {
	if (!is_array($data)) {
		return $data;
	}
	$name = trim(preg_replace('/\s+/u', ' ', (string) ($data['billing_first_name'] ?? '')));
	if ($name !== '' && empty($data['billing_last_name'])) {
		$parts = explode(' ', $name, 2);
		$data['billing_first_name'] = $parts[0];
		$data['billing_last_name'] = $parts[1] ?? '';
	}
	if (empty($data['billing_country'])) {
		$data['billing_country'] = WC()->countries->get_base_country();
	}

	return $data;
});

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

/** Whether the page being shown is the pay-for-order view of the checkout (the plugin's order-pay address). */
function mh_shop_is_pay(): bool
{
	return mh_shop_ready() && is_checkout() && is_wc_endpoint_url('order-pay');
}

/** The order an address of the checkout names (endpoint order-received or order-pay), when the address carries the order's own key. */
function mh_shop_order_from_address(string $endpoint)
{
	$order = wc_get_order(absint(get_query_var($endpoint)));
	// phpcs:ignore WordPress.Security.NonceVerification -- the order's own key is the proof.
	$key = isset($_GET['key']) ? wc_clean(wp_unslash($_GET['key'])) : '';

	return $order && is_string($key) && $key !== '' && hash_equals($order->get_order_key(), $key) ? $order : null;
}

/**
 * The order the order-received view shows, or null: the order named in the address, when the key in the address is
 * the order's own. As plain data: ref, lines (name, unit, qty, total), subtotal, discount, total, name, company,
 * mobile, email, payment, notes.
 */
function mh_shop_received_order(): ?array
{
	$order = mh_shop_is_received() ? mh_shop_order_from_address('order-received') : null;

	return $order ? mh_shop_order_data($order) : null;
}

/**
 * The pay-for-order view's order: ['order' => plain data as above, 'id', 'key', 'can_pay' => whether it can be paid
 * here and now, 'message' => why not (the plugin's own words)], or null when the address names no order of its own.
 */
function mh_shop_pay_order(): ?array
{
	$order = mh_shop_is_pay() ? mh_shop_order_from_address('order-pay') : null;
	if (!$order) {
		return null;
	}
	$message = '';
	if (!current_user_can('pay_for_order', $order->get_id())) {
		// An order that belongs to an account is paid by its owner.
		$message = __('Please log in to your account below to continue to the payment form.', 'woocommerce');
	} elseif (!$order->needs_payment()) {
		/* translators: %s: order status */
		$message = sprintf(__('This order&rsquo;s status is &ldquo;%s&rdquo;&mdash;it cannot be paid for. Please contact us if you need assistance.', 'woocommerce'), wc_get_order_status_name($order->get_status()));
	}

	return ['order' => mh_shop_order_data($order), 'id' => $order->get_id(), 'key' => $order->get_order_key(), 'can_pay' => $message === '', 'message' => wp_strip_all_tags(html_entity_decode($message, ENT_QUOTES, 'UTF-8'))];
}

/** An order as plain data for the band's views. */
function mh_shop_order_data($order): array
{
	$lines = [];
	foreach ($order->get_items() as $item) {
		$qty = max(1, (int) $item->get_quantity());
		$total = (float) $item->get_subtotal();
		$product = $item->get_product();
		$lines[] = ['name' => $product ? mh_shop_short_name($product) : $item->get_name(), 'unit' => $total / $qty, 'qty' => $qty, 'total' => $total];
	}
	$discount = 0.0;
	$discount_label = '';
	foreach ($order->get_fees() as $fee) {
		if ((float) $fee->get_total() < 0) {
			$discount += -(float) $fee->get_total();
			$discount_label = $discount_label !== '' ? $discount_label : (string) $fee->get_name();
		}
	}

	return [
		'ref' => '#' . $order->get_order_number(),
		'status' => (string) $order->get_status(),
		'lines' => $lines,
		'subtotal' => (float) $order->get_subtotal(),
		'discount' => $discount,
		'discount_label' => $discount_label !== '' ? $discount_label : mh_shop_discount_label(),
		'total' => (float) $order->get_total(),
		'name' => trim($order->get_billing_first_name() . ' ' . $order->get_billing_last_name()),
		'company' => (string) $order->get_billing_company(),
		'mobile' => (string) $order->get_billing_phone(),
		'email' => (string) $order->get_billing_email(),
		'payment' => (string) $order->get_payment_method_title(),
		'notes' => (string) $order->get_customer_note(),
	];
}

/**
 * What the checkout has to tell the buyer when the page opens: [['text' => , 'error' => bool], …].
 *
 * Two sources. The plugin's queued notices (a payment method that could not start, a refused pay-for-order); they
 * are taken off the queue here. And a payment that failed somewhere else: a method that sends the buyer away to pay
 * brings them back to the checkout with the reason in the address. The address is read as plain words only: no
 * markup, no links, and no more than a few lines.
 */
function mh_shop_checkout_messages(): array
{
	$messages = [];
	if (!mh_shop_ready()) {
		return $messages;
	}
	if (function_exists('wc_get_notices') && WC()->session) {
		foreach ((array) wc_get_notices() as $type => $notices) {
			foreach ((array) $notices as $notice) {
				$text = trim(wp_strip_all_tags(html_entity_decode((string) (is_array($notice) ? ($notice['notice'] ?? '') : $notice), ENT_QUOTES, 'UTF-8')));
				if ($text !== '') {
					$messages[] = ['text' => $text, 'error' => $type === 'error'];
				}
			}
		}
		wc_clear_notices();
	}

	// The names such methods use for the reason in the address.
	$names = (array) apply_filters('media_hub_payment_error_params', ['gatewayerror', 'payment_error']);
	foreach ($names as $name) {
		// phpcs:ignore WordPress.Security.NonceVerification -- shown as plain words, changes nothing.
		$raw = isset($_GET[$name]) && is_string($_GET[$name]) ? sanitize_text_field(wp_unslash($_GET[$name])) : '';
		$text = trim(preg_replace('#(?:https?:)?//\S+|www\.\S+#iu', '', $raw));
		if ($text !== '') {
			$messages[] = ['text' => function_exists('mb_substr') ? mb_substr($text, 0, 300) : substr($text, 0, 300), 'error' => true];
			break;
		}
	}

	return $messages;
}

/**
 * The payment methods the shop offers, as the band's rows: id, name, note, logo (the method's own picture as an
 * address, '' when it has none), wallet (true for a method that only works on a device with Apple Pay: its row
 * stays hidden until the script finds the device has it). $order_id: the order being paid for, when there is one.
 */
function mh_shop_payment_rows(int $order_id = 0): array
{
	$rows = [];
	if (!mh_shop_ready() || !WC()->payment_gateways()) {
		return $rows;
	}
	foreach (WC()->payment_gateways()->get_available_payment_gateways() as $gateway) {
		$logo = '';
		if (preg_match('/<img[^>]+src=["\']([^"\']+)["\']/i', (string) $gateway->get_icon(), $match)) {
			$logo = html_entity_decode($match[1], ENT_QUOTES, 'UTF-8');
		}
		$rows[] = [
			'id' => (string) $gateway->id,
			'name' => wp_strip_all_tags((string) $gateway->get_title()),
			'note' => trim(wp_strip_all_tags((string) $gateway->get_description())),
			'logo' => $logo,
			'wallet' => (bool) preg_match('/apple[-_ ]?pay/i', (string) $gateway->id),
		];
	}

	return $rows;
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
