<?php
/**
 * Band: menu — a service's single services as a numbered menu (.mh-menu): one row each, with its sentence, its
 * price, a − 1 + counter and its add button. The row's price follows the counter and takes the cart's bundle
 * discount from the unit count that earns it (assets/js/site.js, "Package blocks"). A second, lighter group in the
 * same menu holds what is added on top (add-ons, or the banner sizes of a platform's own site): no number, no counter.
 *
 * Every row is a .pkg-card, so it feeds the site's cart. The bundle rule itself is the cart's (Site facts).
 *
 * $args: see inc/bands.php. Fields: service (items, items_intro, extras, extras_heading), words (menu_heading,
 * menu_heading_alone: the heading on a page that has no packages above this band).
 */

if (!defined('ABSPATH')) {
	exit;
}

$service = $args['band']['service'];
$words = (array) ($args['band']['words'] ?? []);
$title_id = $args['id'] . '-title';
$currency = mh_site('currency');
$heading = !$service['packages'] && !empty($words['menu_heading_alone']) ? $words['menu_heading_alone'] : ($words['menu_heading'] ?? '');
$rule = mh_bundle_rule();
$rate = $rule ? rtrim(rtrim(number_format($rule['rate'], 2), '0'), '.') : '';
$add = __('Add', 'media-hub');
$added = __('Added ✓', 'media-hub');
?>
<section class="w-full bg-canvas py-14 lg:py-28" id="<?php echo esc_attr($args['id']); ?>" data-band="menu" aria-labelledby="<?php echo esc_attr($title_id); ?>">
	<div class="max-w-[1360px] mx-auto grid grid-cols-1 gap-10 px-4 md:px-8 lg:grid-cols-12 lg:gap-8">
		<div class="lg:col-span-4">
			<div class="lg:sticky lg:top-28">
				<h2 id="<?php echo esc_attr($title_id); ?>" class="font-headline-lg text-headline-lg-mobile text-ink md:text-headline-lg lg:text-display-lg"><?php echo esc_html(mh_text($heading)); ?></h2>
				<p class="mt-4 max-w-sm font-body-lg text-body-lg text-on-surface-variant"><?php echo esc_html(mh_service_text($service['items_intro'], $service)); ?></p>
				<?php if ($rule): ?>
					<?php /* translators: 1: discount in percent, 2: number of services that earns it */ ?>
					<p class="mt-6 inline-flex items-baseline gap-2 bg-mustard px-4 py-2 font-label-lg text-label-lg text-ink tabular-nums"><?php echo esc_html(sprintf(__('%1$s%% off automatically from %2$s services up', 'media-hub'), $rate, $rule['min'])); ?></p>
				<?php endif; ?>
			</div>
		</div>

		<div class="lg:col-span-8">
			<ol class="mh-menu">
				<?php foreach ($service['items'] as $i => $item): ?>
					<?php $on_offer = isset($item['now']) && $item['now'] < $item['price']; ?>
					<li class="pkg-card mh-item" data-pkg-id="<?php echo esc_attr($item['id']); ?>" data-unit-price="<?php echo esc_attr($item['price']); ?>"<?php echo $on_offer ? ' data-price-now="' . esc_attr($item['now']) . '"' : ''; ?><?php echo mh_shop_product_attr($item['id']); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
						<span class="mh-item__no" aria-hidden="true"><?php echo esc_html(sprintf('%02d', $i + 1)); ?></span>
						<div class="mh-item__text">
							<h3 class="pkg-name font-headline-sm text-headline-sm text-ink"><?php echo esc_html(mh_service_text($item['name'], $service)); ?></h3>
							<p><?php echo esc_html(mh_service_text($item['sentence'], $service)); ?></p>
							<?php if ($item['includes']): ?>
								<p class="mh-item__includes"><?php echo esc_html(mh_service_text(implode(' · ', $item['includes']), $service)); ?></p>
							<?php endif; ?>
						</div>
						<p class="mh-item__price"><span class="pkg-price"><?php echo esc_html(mh_amount($on_offer ? $item['now'] : $item['price'])); ?></span><span class="mh-item__unit"><?php echo esc_html($currency); ?></span><?php if ($item['unit'] !== ''): ?><span class="mh-item__per"><?php echo esc_html(mh_text($item['unit'])); ?></span><?php endif; ?><span class="pkg-price-was mh-item__was" data-active="<?php echo $on_offer ? 'true' : 'false'; ?>"<?php echo $on_offer ? '' : ' aria-hidden="true"'; ?>><span class="pkg-price-was__value"><?php echo $on_offer ? esc_html(mh_amount($item['price'])) : ''; ?></span></span><?php if ($on_offer): ?><span class="mh-item__until"><?php echo esc_html(mh_offer_line($item['until'])); ?></span><?php endif; ?></p>
						<div class="mh-item__qty" role="group" aria-label="<?php esc_attr_e('Quantity', 'media-hub'); ?>">
							<button class="qty-minus" type="button" aria-label="<?php esc_attr_e('Decrease quantity', 'media-hub'); ?>">−</button>
							<span class="qty-val" aria-live="polite">1</span>
							<button class="qty-plus" type="button" aria-label="<?php esc_attr_e('Increase quantity', 'media-hub'); ?>">+</button>
						</div>
						<button class="add-to-cart mh-item__add" type="button" data-added-label="<?php echo esc_attr($added); ?>"><?php echo esc_html($add); ?></button>
					</li>
				<?php endforeach; ?>
			</ol>

			<?php if ($service['extras']): ?>
				<h3 class="mt-12 font-title-md text-title-md text-secondary lg:mt-16"><?php echo esc_html(mh_service_text($service['extras_heading'], $service)); ?></h3>
				<ul class="mh-menu mh-menu--extras mt-4">
					<?php foreach ($service['extras'] as $item): ?>
						<li class="pkg-card mh-item" data-pkg-id="<?php echo esc_attr($item['id']); ?>" data-unit-price="<?php echo esc_attr($item['price']); ?>"<?php echo mh_shop_product_attr($item['id']); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
							<div class="mh-item__text">
								<h4 class="pkg-name font-title-lg text-title-lg text-ink"><?php echo esc_html(mh_service_text($item['name'], $service)); ?></h4>
								<p><?php echo esc_html(mh_service_text($item['sentence'], $service)); ?></p>
							</div>
							<p class="mh-item__price"><span><?php echo esc_html(mh_amount($item['price'])); ?></span><span class="mh-item__unit"><?php echo esc_html($currency); ?></span><?php if ($item['per'] !== ''): ?><span class="mh-item__per"><?php echo esc_html(mh_text($item['per'])); ?></span><?php endif; ?></p>
							<button class="add-to-cart mh-item__add" type="button" data-added-label="<?php echo esc_attr($added); ?>"><?php echo esc_html($add); ?></button>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
	</div>
</section>
