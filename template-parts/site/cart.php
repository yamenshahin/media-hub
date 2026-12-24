<?php
/**
 * Mini cart sheet (inside the site header).
 *
 * The script clones a line from the <template> for every item added and keeps the sums (assets/js/site.js,
 * "Cart"). The bundle rule comes from Site facts (data-bundle-*).
 *
 * With the shop plugin active (inc/shop.php) the cart is the shop's own: the sheet names the shop's cart address
 * (data-cart-api), the script reads and writes it there, and checkout goes to the shop's checkout. Without it the
 * cart lives in the browser, and checkout hands the cart summary to the page's request form, or to the request
 * page when the page has no form.
 */

if (!defined('ABSPATH')) {
	exit;
}

$currency = mh_site('currency');
$rule = mh_bundle_rule();
$rate = $rule ? rtrim(rtrim(number_format($rule['rate'], 2), '0'), '.') : '';
/* translators: %s: discount in percent */
$discount_label = sprintf(__('Bundle discount (%s%%)', 'media-hub'), $rate);
/* translators: %s: discount in percent */
$hint_one = sprintf(__('Add one more service to unlock %s%% off', 'media-hub'), $rate);
/* translators: %s: discount in percent */
$hint_two = sprintf(__('Add two services to unlock %s%% off the cart', 'media-hub'), $rate);
// The checkout link carries the wording of the cart summary; the script fills in {name}, {qty} and {total}.
/* translators: {name} and {qty} are filled in by the script: keep them as they are. */
$summary_line = __('{name} × {qty}', 'media-hub');
/* translators: {total} is filled in by the script: keep it as it is. %s: currency label. */
$summary_total = sprintf(__('Total: {total} %s', 'media-hub'), $currency);
/* translators: %s: discount in percent */
$summary_discount = sprintf(__('after the %s%% bundle discount', 'media-hub'), $rate);
$checkout_url = mh_shop_checkout_url();
$line_button = 'flex size-6 items-center justify-center bg-surface-container-lowest font-label-lg text-label-lg text-ink transition-colors hover:bg-surface-container-high';
?>
<div class="mh-drawer absolute end-4 top-full w-[min(24rem,calc(100%-2rem))] bg-surface-container-lowest p-4 shadow-xl md:end-8 md:w-[min(24rem,calc(100%-4rem))]"
	id="mini-cart" role="dialog" aria-labelledby="mini-cart-title" data-open="false" inert
	<?php if ($rule): ?>data-bundle-min="<?php echo (int) $rule['min']; ?>" data-bundle-rate="<?php echo esc_attr($rule['rate']); ?>"<?php endif; ?><?php echo mh_shop_cart_attrs(); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<div class="mb-3 flex items-center justify-between gap-3">
		<h2 class="font-title-md text-title-md text-ink" id="mini-cart-title">
			<?php esc_html_e('Cart', 'media-hub'); ?>
			<span class="font-label-md text-label-md text-on-surface-variant tabular-nums">(<span id="mini-cart-qty">0</span>)</span>
		</h2>
		<button class="flex size-8 items-center justify-center bg-sand text-ink transition-colors duration-200 hover:bg-surface-container-high" id="mini-cart-close" type="button"
			aria-label="<?php esc_attr_e('Close the cart', 'media-hub'); ?>">
			<span class="text-[1.125rem] leading-none" aria-hidden="true">×</span>
		</button>
	</div>

	<ul class="flex max-h-[min(17rem,40dvh)] flex-col gap-2 overflow-y-auto overscroll-contain" id="mini-cart-items"></ul>
	<p class="py-6 text-center font-body-sm text-body-sm text-on-surface-variant" id="mini-cart-empty" hidden><?php esc_html_e('Your cart is empty. Pick a package to start.', 'media-hub'); ?></p>

	<div class="mt-3 space-y-1.5 font-body-sm text-body-sm text-on-surface-variant" aria-live="polite">
		<div class="flex items-center justify-between gap-3">
			<span><?php esc_html_e('Subtotal', 'media-hub'); ?></span>
			<span class="tabular-nums"><span id="mini-cart-subtotal">0</span> <?php echo esc_html($currency); ?></span>
		</div>
		<?php // One discount line: the bundle rule's, or an offer's when it is the larger (the shop names it). ?>
		<?php if ($rule || mh_shop_ready()): ?>
			<div class="flex items-center justify-between gap-3 font-label-lg text-label-lg text-primary-container" id="mini-cart-discount-row" hidden>
				<span id="mini-cart-discount-label" data-label="<?php echo esc_attr($discount_label); ?>"><?php echo esc_html($discount_label); ?></span>
				<span class="tabular-nums"><span id="mini-cart-discount">0</span>− <?php echo esc_html($currency); ?></span>
			</div>
			<p class="bg-mustard px-3 py-1.5 font-label-md text-label-md text-ink" id="mini-cart-hint"
				data-hint-1="<?php echo esc_attr($hint_one); ?>"
				data-hint-2="<?php echo esc_attr($hint_two); ?>" hidden></p>
		<?php endif; ?>
		<div class="flex items-baseline justify-between gap-3 pt-1 font-title-md text-title-md text-ink">
			<span><?php esc_html_e('Total', 'media-hub'); ?></span>
			<span class="tabular-nums"><span id="mini-cart-total">0</span> <?php echo esc_html($currency); ?></span>
		</div>
	</div>

	<a class="mh-spark mt-4 flex items-center justify-center gap-2 bg-primary-container px-5 py-3 font-label-lg text-label-lg text-on-primary transition-colors duration-200 hover:bg-primary"
		id="mini-cart-checkout" <?php if ($checkout_url !== ''): ?>href="<?php echo esc_url($checkout_url); ?>"<?php else: ?>href="<?php echo esc_url(mh_band_url('request')); ?>" data-request-type="cart"<?php endif; ?>
		data-summary-line="<?php echo esc_attr($summary_line); ?>"
		data-summary-total="<?php echo esc_attr($summary_total); ?>"
		<?php if ($rule): ?>data-summary-discount="<?php echo esc_attr($summary_discount); ?>"<?php endif; ?>>
		<span><?php esc_html_e('Checkout', 'media-hub'); ?></span>
		<span aria-hidden="true"><?php echo esc_html(mh_arrow()); ?></span>
	</a>

	<template id="mini-cart-line">
		<li class="flex items-start justify-between gap-3 bg-sand p-3">
			<div class="min-w-0">
				<p class="font-label-lg text-label-lg text-ink" data-line-name></p>
				<p class="mt-0.5 font-label-md text-label-md text-on-surface-variant tabular-nums"><span data-line-unit></span> <?php echo esc_html($currency); ?> × <span data-line-qty></span></p>
			</div>
			<div class="flex shrink-0 flex-col items-end gap-1.5">
				<span class="font-label-lg text-label-lg text-ink tabular-nums"><span data-line-total></span> <?php echo esc_html($currency); ?></span>
				<div class="inline-flex items-center gap-1">
					<button class="<?php echo esc_attr($line_button); ?>" type="button" data-action="dec" aria-label="<?php esc_attr_e('Decrease quantity', 'media-hub'); ?>">−</button>
					<span class="min-w-5 text-center font-label-md text-label-md text-ink tabular-nums" data-line-qty></span>
					<button class="<?php echo esc_attr($line_button); ?>" type="button" data-action="inc" aria-label="<?php esc_attr_e('Increase quantity', 'media-hub'); ?>">+</button>
					<button class="ms-1 <?php echo esc_attr($line_button); ?> hover:text-error" type="button" data-action="remove" aria-label="<?php esc_attr_e('Remove from the cart', 'media-hub'); ?>">×</button>
				</div>
			</div>
		</li>
	</template>
</div>
