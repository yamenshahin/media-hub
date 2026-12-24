<?php
/**
 * The order bar of a service page: deep forest, fixed to the bottom edge. It comes in once the hero has left the
 * screen (data-after: the hero band's ID). Empty cart: the same item the hero sells, its price and the button that adds
 * it (a .pkg-card, like the hero's block); a service sold by quote shows its name and the way to the order form.
 * Filled cart: number of items, the running total (the bundle discount already taken off when it applies) and
 * "checkout", which presses the cart's own checkout link, so the order is written into the page's order form;
 * "your order" itself opens the cart sheet for review. The bar only mirrors the cart (assets/js/site.js, "Order bar").
 *
 * $args: service (mh_service()), after (ID of the band it waits for).
 */

if (!defined('ABSPATH')) {
	exit;
}

$service = $args['service'] ?? null;
if (!is_array($service)) {
	return;
}
$lead = mh_service_lead($service);
$currency = mh_site('currency');
$rule = mh_bundle_rule();
$rate = $rule ? rtrim(rtrim(number_format($rule['rate'], 2), '0'), '.') : '';
?>
<div class="mh-orderbar" role="region" aria-label="<?php esc_attr_e('Your order', 'media-hub'); ?>" data-order-bar data-state="empty" data-visible="false" data-after="<?php echo esc_attr($args['after'] ?? ''); ?>">
	<div class="mh-orderbar__inner max-w-[1360px] mx-auto px-4 md:px-8">
		<?php if ($lead): ?>
			<div class="pkg-card mh-orderbar__empty" data-pkg-id="<?php echo esc_attr($lead['id']); ?>" data-unit-price="<?php echo esc_attr($lead['price']); ?>"<?php echo mh_shop_product_attr($lead['id']); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
				<p class="pkg-name min-w-0 truncate font-title-md text-title-md"><?php echo esc_html($lead['name']); ?></p>
				<p class="flex items-baseline gap-2 tabular-nums"><span class="font-headline-sm text-headline-sm"><?php echo esc_html(mh_amount($lead['now'])); ?></span><span class="font-label-lg text-label-lg"><?php echo esc_html($currency); ?></span></p>
				<button class="add-to-cart mh-orderbar__btn" type="button" data-added-label="<?php esc_attr_e('Added ✓', 'media-hub'); ?>"><?php esc_html_e('Add to your order', 'media-hub'); ?></button>
			</div>
		<?php else: ?>
			<?php [$buy_url, $buy_label] = mh_service_buy($service); ?>
			<div class="mh-orderbar__empty">
				<p class="min-w-0 truncate font-title-md text-title-md"><?php echo esc_html($service['name']); ?></p>
				<span></span>
				<a class="mh-orderbar__btn" href="<?php echo esc_url($buy_url); ?>"><?php echo esc_html($buy_label); ?></a>
			</div>
		<?php endif; ?>
		<div class="mh-orderbar__filled">
			<button class="flex min-w-0 items-center gap-3 justify-self-start font-title-md text-title-md underline decoration-secondary-container decoration-2 underline-offset-8" type="button" data-order-review aria-label="<?php esc_attr_e('Review the order', 'media-hub'); ?>"><span><?php esc_html_e('Your order', 'media-hub'); ?></span><span class="mh-orderbar__count tabular-nums" data-order-count>0</span></button>
			<?php /* translators: %s: discount in percent */ ?>
			<p class="flex items-baseline gap-2 tabular-nums"><span class="font-label-md text-label-md opacity-75 max-sm:hidden" data-order-note data-note-offer="<?php esc_attr_e('after the offer discount', 'media-hub'); ?>" hidden><?php echo esc_html(sprintf(__('after %s%% off', 'media-hub'), $rate)); ?></span><span class="font-headline-sm text-headline-sm" data-order-total>0</span><span class="font-label-lg text-label-lg"><?php echo esc_html($currency); ?></span></p>
			<button class="mh-orderbar__btn" type="button" data-order-checkout><?php esc_html_e('Checkout', 'media-hub'); ?></button>
		</div>
	</div>
</div>
