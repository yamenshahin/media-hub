<?php
/**
 * Band: packages — up to four flat blocks, one button each: a wide featured block, two blocks side by side and
 * one slim strip. The cart starts empty.
 *
 * .pkg-card: cart wiring (data-pkg-id, data-unit-price; the button adds one unit). .mh-pkg: the picture zooms
 * slightly on hover / focus / touch wake, and a link elsewhere on the page can spotlight the block
 * (data-pkg-spot on the link → data-highlight here).
 *
 * $args: see inc/bands.php. Fields: heading, note, packages[] (package IDs, in the order of the blocks).
 */

if (!defined('ABSPATH')) {
	exit;
}

$band = $args['band'];
$title_id = $args['id'] . '-title';
$packages = mh_packages($band['packages'] ?? []);
if (!$packages) {
	return;
}

$featured = array_shift($packages);
$strip = count($packages) > 2 || count($packages) === 1 ? array_pop($packages) : null;
$pair = $packages; // what is left sits side by side, 7 / 5

$add = __('Add to cart', 'media-hub');
$added = __('Added to cart ✓', 'media-hub');
$card = static function (array $package): string {
	return 'data-pkg-id="' . esc_attr($package['slug']) . '" data-unit-price="' . esc_attr($package['price']) . '" data-highlight="false"' . mh_shop_product_attr($package['slug']);
};
$button = 'add-to-cart min-w-[9rem] font-label-lg text-label-lg whitespace-nowrap transition-colors duration-200';
$pair_cols = ['lg:col-span-7', 'lg:col-span-5'];
$pair_ratios = ['aspect-video', 'aspect-[4/3]'];
?>
<section class="mh-band w-full py-14 lg:py-24" id="<?php echo esc_attr($args['id']); ?>" data-band="packages" data-tone="<?php echo esc_attr($args['tone']); ?>" aria-labelledby="<?php echo esc_attr($title_id); ?>">
	<div class="max-w-[1360px] mx-auto px-4 md:px-8">

		<div class="mb-10">
			<h2 id="<?php echo esc_attr($title_id); ?>" class="font-headline-lg text-headline-lg-mobile md:text-headline-lg text-ink"><?php echo esc_html(mh_text($band['heading'] ?? '')); ?></h2>
			<p class="mt-2 max-w-xl font-body-md text-body-md text-on-surface-variant tabular-nums"><?php echo esc_html(mh_text($band['note'] ?? '')); ?></p>
		</div>

		<?php // Featured: 7/5 split on deep forest. Its button is the band's main button and carries the brand bird; its wording sits in [data-add-label] so the script can swap it without removing the bird. ?>
		<article class="pkg-card mh-pkg mb-8 grid grid-cols-1 overflow-hidden bg-forest text-on-tertiary lg:grid-cols-12" <?php echo $card($featured); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
			<div class="flex flex-col justify-between gap-8 p-8 md:p-12 lg:col-span-7">
				<div>
					<h3 class="pkg-name font-headline-md text-headline-md"><?php echo esc_html($featured['name']); ?></h3>
					<p class="mt-3 max-w-xl font-body-md text-body-md text-on-tertiary/85 tabular-nums"><?php echo esc_html(mh_text($featured['summary'])); ?></p>
				</div>
				<div class="flex flex-wrap items-center justify-between gap-6">
					<span class="font-headline-lg text-headline-lg tabular-nums"><?php echo esc_html(mh_price($featured['price'])); ?></span>
					<button class="<?php echo esc_attr($button); ?> mh-spark group/add inline-flex items-center justify-center gap-2 bg-primary-container px-7 py-3.5 text-on-primary hover:bg-primary data-[state=added]:bg-brass data-[state=added]:text-ink" type="button" data-added-label="<?php echo esc_attr($added); ?>">
						<span data-add-label><?php echo esc_html($add); ?></span>
						<?php echo mh_bird('mh-bird h-3 w-auto shrink-0 text-secondary-fixed group-data-[state=added]/add:text-ink'); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					</button>
				</div>
			</div>
			<div class="relative min-h-[280px] overflow-hidden bg-tertiary lg:col-span-5">
				<?php mh_picture($featured['image'], ['class' => 'mh-pkg__zoom absolute inset-0 size-full object-cover']); ?>
			</div>
		</article>

		<?php // Asymmetric pair on white. ?>
		<?php if ($pair): ?>
			<div class="mb-8 grid grid-cols-1 gap-8 lg:grid-cols-12">
				<?php foreach ($pair as $i => $package): ?>
					<article class="pkg-card mh-pkg flex flex-col bg-surface-container-lowest <?php echo esc_attr($pair_cols[$i % 2]); ?>" <?php echo $card($package); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
						<div class="<?php echo esc_attr($pair_ratios[$i % 2]); ?> overflow-hidden bg-sand">
							<?php mh_picture($package['image'], ['class' => 'mh-pkg__zoom size-full object-cover']); ?>
						</div>
						<div class="flex flex-1 flex-col justify-between gap-6 p-8">
							<div>
								<h3 class="pkg-name font-headline-sm text-headline-sm text-ink"><?php echo esc_html($package['name']); ?></h3>
								<p class="mt-2 font-body-md text-body-md text-on-surface-variant tabular-nums"><?php echo esc_html(mh_text($package['summary'])); ?></p>
							</div>
							<div class="flex flex-wrap items-center justify-between gap-4">
								<span class="font-headline-sm text-headline-sm text-ink tabular-nums"><?php echo esc_html(mh_price($package['price'])); ?></span>
								<button class="<?php echo esc_attr($button); ?> bg-primary-container text-on-primary hover:bg-primary data-[state=added]:bg-forest px-6 py-3" type="button" data-added-label="<?php echo esc_attr($added); ?>"><?php echo esc_html($add); ?></button>
							</div>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<?php // Slim full-width strip on the tone's inner surface. ?>
		<?php if ($strip): ?>
			<article class="pkg-card mh-pkg flex flex-col items-start justify-between gap-6 bg-(--mh-tone-inset) p-6 md:flex-row md:items-center md:p-8" <?php echo $card($strip); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
				<div>
					<h3 class="pkg-name font-headline-sm text-headline-sm text-ink"><?php echo esc_html($strip['name']); ?></h3>
					<p class="mt-1 max-w-2xl font-body-md text-body-md text-on-surface-variant tabular-nums"><?php echo esc_html(mh_text($strip['summary'])); ?></p>
				</div>
				<div class="flex w-full shrink-0 flex-wrap items-center justify-between gap-x-6 gap-y-3 md:w-auto md:justify-end">
					<span class="font-headline-sm text-headline-sm text-ink tabular-nums"><?php echo esc_html(mh_price($strip['price'])); ?></span>
					<button class="<?php echo esc_attr($button); ?> bg-ink px-6 py-3 text-surface hover:bg-primary-container data-[state=added]:bg-forest" type="button" data-added-label="<?php echo esc_attr($added); ?>"><?php echo esc_html($add); ?></button>
				</div>
			</article>
		<?php endif; ?>

	</div>
</section>
