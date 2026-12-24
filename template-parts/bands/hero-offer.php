<?php
/**
 * Band: hero_offer — the hero of a service page: where am I, the outcome headline, one line, one named item at its
 * own price with the button that adds it to the order, a link to the rest, and the service's main video.
 *
 * Two shapes, by data-shape (a setting of the service): "tall" (a tall reel beside the text) and "wide" (a wide
 * video shown whole beside the price, the band fitted to the first screen; src/css/bands/hero-offer.css). Under
 * 1024px either one follows the text, so the price and the buttons come first. Each reel opens in the large viewer.
 *
 * The hero sells: the item is worked out, never typed (mh_service_lead(): the most requested package, the middle
 * one when none is marked, the main single service when there are no packages), so the price shown is the price of
 * what the button adds. The block is a .pkg-card like every buyable block, so the cart script needs nothing of its
 * own for it. The second link goes to the packages, or to the single services when there are several and no
 * packages. A service sold by quote keeps one button to the order form. The hero carries no consultation link: that
 * is offered in the page's closing band.
 *
 * $args: see inc/bands.php. Fields: service (mh_service()).
 */

if (!defined('ABSPATH')) {
	exit;
}

$service = $args['band']['service'];
$title_id = $args['id'] . '-title';
$lead = mh_service_lead($service);
$more = mh_service_more($service);
$spark = 'mh-spark bg-primary-container px-8 py-4 font-label-lg text-label-lg text-on-primary transition-colors duration-200 hover:bg-primary';
$groups = mh_service_groups();
$group = $groups[$service['group']] ?? null;
$services_url = mh_services_url();
$services_page = (int) mh_site('services_page', 0);
$zoom = mh_zoom_button();
?>
<section class="group/offer relative w-full overflow-hidden bg-canvas pt-10 pb-14 lg:pt-20 lg:pb-24" id="<?php echo esc_attr($args['id']); ?>" data-band="hero_offer" data-shape="<?php echo esc_attr($service['shape']); ?>" aria-labelledby="<?php echo esc_attr($title_id); ?>">
	<div class="mh-offer__grid max-w-[1360px] mx-auto grid grid-cols-1 items-end gap-10 px-4 md:px-8 lg:grid-cols-12 lg:gap-8">
		<div class="mh-offer__text lg:col-span-7">
			<nav class="mh-enter font-label-lg text-label-lg text-on-surface-variant" aria-label="<?php esc_attr_e('Breadcrumb', 'media-hub'); ?>">
				<?php if ($services_url !== ''): ?>
					<a class="transition-colors duration-200 hover:text-ink" href="<?php echo esc_url($services_url); ?>"><?php echo esc_html(get_the_title($services_page)); ?></a>
					<?php if ($group): ?>
						<span class="mx-2 text-outline-variant" aria-hidden="true">/</span>
						<a class="text-secondary transition-colors duration-200 hover:text-ink" href="<?php echo esc_url(mh_services_url($group['key'])); ?>"><?php echo esc_html($group['name']); ?></a>
					<?php endif; ?>
				<?php endif; ?>
			</nav>
			<h1 id="<?php echo esc_attr($title_id); ?>" class="mh-enter mt-6 font-display-lg text-[2.5rem] font-bold tracking-[-0.02em] text-ink [--i:1] sm:text-[3.5rem] lg:mt-8 lg:text-[length:clamp(2.75rem,4.6vw,4rem)]"><?php echo esc_html(mh_service_text($service['headline'], $service)); ?></h1>
			<p class="mh-enter mt-5 max-w-xl font-body-lg text-body-lg text-on-surface-variant [--i:2]"><?php echo esc_html(mh_service_text($service['line'], $service)); ?></p>

			<?php if ($lead): ?>
				<div class="pkg-card mh-offer__buy mh-enter mt-9 flex flex-wrap items-end gap-x-10 gap-y-6 [--i:3] lg:mt-12" data-pkg-id="<?php echo esc_attr($lead['id']); ?>" data-unit-price="<?php echo esc_attr($lead['price']); ?>"<?php echo mh_shop_product_attr($lead['id']); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
					<p class="text-ink tabular-nums">
						<span class="pkg-name block font-title-md text-title-md text-ink"><?php echo esc_html($lead['name']); ?></span>
						<span class="mt-1 flex items-baseline gap-2">
							<span class="font-display-lg text-[3rem] leading-none font-bold tracking-[-0.02em] lg:text-[4rem]"><?php echo esc_html(mh_amount($lead['price'])); ?></span>
							<span class="font-title-md text-title-md"><?php echo esc_html(mh_site('currency')); ?></span>
						</span>
					</p>
					<div class="flex flex-wrap items-center gap-x-6 gap-y-3">
						<button class="add-to-cart mh-offer__add <?php echo esc_attr($spark); ?>" type="button" data-added-label="<?php esc_attr_e('Added to your order ✓', 'media-hub'); ?>"><?php esc_html_e('Add to your order', 'media-hub'); ?></button>
						<?php if ($more): ?>
							<a class="font-label-lg text-label-lg text-ink underline decoration-brass decoration-2 underline-offset-8 transition-colors duration-200 hover:text-primary-container" href="<?php echo esc_url($more[0]); ?>"><?php echo esc_html($more[1]); ?></a>
						<?php endif; ?>
					</div>
				</div>
			<?php else: ?>
				<?php [$buy_url, $buy_label] = mh_service_buy($service); ?>
				<div class="mh-offer__buy mh-enter mt-9 flex flex-wrap items-end gap-x-10 gap-y-6 [--i:3] lg:mt-12">
					<div class="flex flex-wrap items-center gap-x-6 gap-y-3">
						<a class="<?php echo esc_attr($spark); ?>" href="<?php echo esc_url($buy_url); ?>"><?php echo esc_html($buy_label); ?></a>
					</div>
				</div>
			<?php endif; ?>
		</div>

		<?php // The reel shows on every screen. Under 1024px it comes after the text, so the price and the buttons are still first. ?>
		<?php if (!empty($service['reel']['poster']) || !empty($service['reel']['video'])): ?>
			<div class="mh-enter [--i:2] lg:col-span-5 lg:col-start-8 group-data-[shape=wide]/offer:hidden">
				<?php mh_reel($service['reel'], ['class' => 'mh-offer__reel relative aspect-[3/4] w-full max-w-[26rem] overflow-hidden bg-sand lg:ms-auto', 'priority' => true, 'decorative' => true, 'after' => $zoom]); ?>
			</div>
		<?php endif; ?>
		<?php // Wide shape only: the wide video, whole and uncropped. Hidden in the tall shape. Under 1024px a plain 16:9 block under the text. ?>
		<?php if (!empty($service['film']['poster']) || !empty($service['film']['video'])): ?>
			<div class="mh-offer__stage mh-enter hidden [--i:2]">
				<?php mh_reel($service['film'], ['class' => 'mh-offer__film relative overflow-hidden bg-sand', 'lazy' => false, 'decorative' => true, 'after' => $zoom]); ?>
			</div>
		<?php endif; ?>
	</div>
</section>
