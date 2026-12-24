<?php
/**
 * Band: tiers — a service's ready packages as up to three tone blocks of unequal weight (.mh-tiers): the second is
 * deep forest, wider and raised. The same rows sit on the same lines in all three (subgrid), so they compare across.
 * Rows carry values, and a row a package does not include is dimmed. Under 1024px one package shows at a time,
 * chosen with the switcher on top (radios, no script).
 *
 * Every block is a .pkg-card (data-pkg-id, data-unit-price, .pkg-name, .add-to-cart), so it feeds the site's cart.
 * A row's value: "+" is "included", empty is "not included", anything else is printed as it is.
 *
 * $args: see inc/bands.php. Fields: service (packages, rows, packages_intro, packages_note), words (packages_heading).
 */

if (!defined('ABSPATH')) {
	exit;
}

$service = $args['band']['service'];
$words = (array) ($args['band']['words'] ?? []);
$title_id = $args['id'] . '-title';
$packages = $service['packages'];
$rows = $service['rows'];
$letters = ['a', 'b', 'c'];
$blocks = ['bg-canvas text-ink', 'bg-forest text-on-tertiary', 'bg-mustard text-ink'];
$note = mh_service_text($service['packages_note'], $service);
// The switcher starts on the block that stands out (the second), or on the only one.
$shown = count($packages) > 1 ? 1 : 0;
?>
<section class="w-full bg-sand py-14 lg:py-28" id="<?php echo esc_attr($args['id']); ?>" data-band="tiers" aria-labelledby="<?php echo esc_attr($title_id); ?>">
	<div class="max-w-[1360px] mx-auto px-4 md:px-8">
		<div class="mb-10 lg:mb-20">
			<h2 id="<?php echo esc_attr($title_id); ?>" class="font-headline-lg text-headline-lg-mobile text-ink md:text-headline-lg lg:text-display-lg"><?php echo esc_html(mh_text($words['packages_heading'] ?? '')); ?></h2>
			<p class="mt-3 max-w-xl font-body-lg text-body-lg text-on-surface-variant"><?php echo esc_html(mh_service_text($service['packages_intro'], $service)); ?></p>
		</div>

		<?php // --mh-tier-rows: four lines above the rows, the rows, and the button. ?>
		<div class="mh-tiers" style="--mh-tier-rows: <?php echo count($rows) + 5; ?>">
			<div class="mh-tiers__tabs" role="radiogroup" aria-label="<?php esc_attr_e('Choose the package on show', 'media-hub'); ?>">
				<?php foreach ($packages as $i => $package): ?>
					<label><input class="sr-only" type="radio" name="<?php echo esc_attr($args['id']); ?>-tier" value="<?php echo esc_attr($letters[$i]); ?>"<?php checked($i, $shown); ?>><?php echo esc_html(mh_service_text($package['short_name'], $service)); ?></label>
				<?php endforeach; ?>
			</div>

			<?php foreach ($packages as $i => $package): ?>
				<article class="pkg-card mh-tier <?php echo esc_attr($blocks[$i]); ?>" data-tier="<?php echo esc_attr($letters[$i]); ?>"<?php echo $i === 1 ? ' data-featured' : ''; ?> data-pkg-id="<?php echo esc_attr($package['id']); ?>" data-unit-price="<?php echo esc_attr($package['price']); ?>"<?php echo mh_shop_product_attr($package['id']); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
					<?php if ($package['featured']): ?>
						<p class="mh-tier__tag"><?php esc_html_e('Most requested', 'media-hub'); ?></p>
					<?php else: ?>
						<p class="mh-tier__tag" aria-hidden="true"></p>
					<?php endif; ?>
					<h3 class="pkg-name font-headline-md text-headline-md"><?php echo esc_html(mh_service_text($package['name'], $service)); ?></h3>
					<p class="mh-tier__for"><?php echo esc_html(mh_service_text($package['for_whom'], $service)); ?></p>
					<?php // While the package's offer runs: its offer price, the normal price struck through and the offer's last day. ?>
					<?php $was = $package['now'] < $package['price'] ? $package['price'] : $package['price_before']; ?>
					<p class="mh-tier__price"><span class="mh-tier__num"><?php echo esc_html(mh_amount($package['now'])); ?></span><span class="mh-tier__unit"><?php echo esc_html(mh_site('currency')); ?></span><?php if ($was > $package['now']): ?><s class="mh-tier__was"><?php echo esc_html(mh_amount($was)); ?></s><?php endif; ?><?php if ($package['now'] < $package['price']): ?><span class="mh-tier__until"><?php echo esc_html(mh_offer_line($package['until'])); ?></span><?php endif; ?></p>
					<?php foreach ($rows as $row): ?>
						<?php $cell = $row['cells'][$i] ?? ''; ?>
						<p class="mh-tier__row"<?php echo $cell === '' ? ' data-off' : ''; ?>><span><?php echo esc_html(mh_service_text($row['label'], $service)); ?></span><b><?php echo esc_html($cell === '' ? '—' : ($cell === '+' ? __('Included', 'media-hub') : mh_service_text($cell, $service))); ?></b></p>
					<?php endforeach; ?>
					<button class="add-to-cart mh-tier__add" type="button" data-added-label="<?php esc_attr_e('Added to your order ✓', 'media-hub'); ?>"><?php esc_html_e('Add the package', 'media-hub'); ?></button>
				</article>
			<?php endforeach; ?>
		</div>
		<?php if ($note !== ''): ?>
			<p class="mh-tiers__note mt-8 font-body-md text-body-md text-on-surface-variant lg:mt-14"><?php echo esc_html($note); ?></p>
		<?php endif; ?>
	</div>
</section>
