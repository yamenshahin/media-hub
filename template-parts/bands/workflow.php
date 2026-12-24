<?php
/**
 * Band: workflow — five chapters beside one panel of looping interface scenes, on a faint grid.
 *
 * The chapter on the reading line is lit and the rest dim. From 1024px up the scene panel on the end side is
 * pinned and shows the lit chapter's scene; below that the script moves each scene into its own chapter. Each
 * scene plays a short loop of steps (data-seq / data-seq-step); without JS the scenes show their last frame.
 *
 * The five scenes are drawn here and belong to their chapters: a cart, a brief form, a draft under review, the
 * platforms going live, a report. Their sentences are fields; package names and prices come from the packages,
 * platform names from Site facts (the publish chapter picks which, and in what order), and the cart's own words
 * from the theme.
 *
 * $args: see inc/bands.php. Fields: headline_1, headline_2 and one group per chapter (cart, brief, review, publish,
 * report), each with title, accent, text and its scene's fields.
 */

if (!defined('ABSPATH')) {
	exit;
}

$band = $args['band'];
$title_id = $args['id'] . '-title';
$t = static fn(string $chapter, string $key): string => mh_text($band[$chapter][$key] ?? '');

$chapters = ['cart', 'brief', 'review', 'publish', 'report'];
$accents = ['text-primary-container', 'text-brass', 'text-tertiary', 'text-primary-container', 'text-brass'];

// Scene 1: a sample order. Its rows are the ones picked for it or, when none is picked, the first three cards of
// this page's packages band, so the scene cannot disagree with the cards. Its total follows the cart's own rule:
// the normal prices, less the larger of what the offers save (a row's own, or this page's) and what the bundle
// rule saves.
$cart_rows = mh_buyables($band['cart']['rows'] ?? []);
if (!$cart_rows) {
	$cart_rows = array_slice(array_column(mh_page_cards(), 'row'), 0, 3);
}
$cart_prices = array_column($cart_rows, 'price');
$rule = mh_bundle_rule();
$page_offer = mh_page_offer();
$cart_offers = array_sum($cart_prices) - array_sum(array_map(static fn($row) => mh_card_price($row, $page_offer)['price'], $cart_rows));
$cart_bundle = array_sum($cart_prices) - mh_bundle_total($cart_prices);
$bundled = $cart_bundle > 0 && $cart_bundle > $cart_offers;
$cart_total = array_sum($cart_prices) - max($cart_offers, $cart_bundle);
// Scene 2: the choices of the third answer. Scene 4: the platforms. Scene 5: the link rows.
$picks = array_values(array_filter((array) ($band['brief']['picks'] ?? []), static fn($pick) => is_array($pick) && !empty($pick['text'])));
// Scene 4: the platforms the band picked, in its own order; when it picked none, the ones of the network.
$platforms = array_column(mh_departments($band['publish']['platforms'] ?? []) ?: mh_platforms(), 'name');
$links = array_values(array_filter(array_column((array) ($band['report']['links'] ?? []), 'text')));

$swap = static function (string $off, string $on): string {
	return '<span>' . esc_html($off) . '</span><span>' . esc_html($on) . '</span>';
};
$add = __('Add to cart', 'media-hub');
$added = _x('Added ✓', 'short label in a demo scene', 'media-hub');
?>
<section class="mh-band mh-flow w-full py-16 lg:py-28" id="<?php echo esc_attr($args['id']); ?>" data-band="workflow" data-tone="<?php echo esc_attr($args['tone']); ?>" aria-labelledby="<?php echo esc_attr($title_id); ?>" data-mh-inview>
	<div class="max-w-[1360px] mx-auto px-4 md:px-8">

		<h2 id="<?php echo esc_attr($title_id); ?>" class="mx-auto max-w-4xl text-center font-display-lg text-display-lg-mobile leading-[1.3] text-balance text-ink md:text-display-lg md:leading-[1.3]"><?php echo esc_html(mh_text($band['headline_1'] ?? '')); ?> <span class="block font-medium text-primary-container"><?php echo esc_html(mh_text($band['headline_2'] ?? '')); ?></span></h2>

		<div class="mt-10 grid grid-cols-1 gap-x-16 lg:mt-6 lg:grid-cols-12">

			<div class="lg:col-span-5">
				<?php foreach ($chapters as $i => $chapter): ?>
					<article class="mh-flow__chapter" data-flow-chapter data-active="<?php echo $i === 0 ? 'true' : 'false'; ?>">
						<span class="font-label-lg text-label-lg text-on-surface-variant tabular-nums"><?php echo esc_html(sprintf('%02d', $i + 1)); ?></span>
						<h3 class="mt-2 font-headline-md text-headline-md text-ink md:text-headline-lg md:leading-[1.3]"><?php echo esc_html($t($chapter, 'title')); ?> <span class="font-medium <?php echo esc_attr($accents[$i]); ?>"><?php echo esc_html($t($chapter, 'accent')); ?></span></h3>
						<p class="mt-3 max-w-md font-body-lg text-body-lg text-on-surface-variant tabular-nums"><?php echo esc_html($t($chapter, 'text')); ?></p>
						<div class="mh-flow__slot" data-flow-slot></div>
					</article>
				<?php endforeach; ?>
			</div>

			<div class="mh-flow__stage-col lg:col-span-7" aria-hidden="true">
				<div class="mh-flow__stage" data-flow-stage>

					<?php // Scene 1 · packages: the services go into the cart, then the bundle line shows. The bar is last in the markup (shown first) so its counter can count the rows. ?>
					<div class="mh-flow__scene" data-flow-scene data-active="true" data-seq data-seq-pace="800">
						<div class="mh-mock">
							<div class="mh-mock__win">
								<ul class="flex flex-col gap-2 p-4">
									<?php foreach ($cart_rows as $n => $package): ?>
										<li class="mh-mock__row" data-seq-step="<?php echo (int) $n + 1; ?>"><span class="font-label-lg text-label-lg text-ink"><?php echo esc_html($package['name']); ?></span><span class="ms-auto font-label-md text-label-md text-on-surface-variant tabular-nums"><?php echo esc_html(mh_price($package['price'])); ?></span><span class="mh-mock__btn mh-swap"><?php echo $swap($add, $added); // phpcs:ignore WordPress.Security.EscapeOutput ?></span></li>
									<?php endforeach; ?>
								</ul>
								<div class="mh-seq-fade flex flex-wrap items-center justify-between gap-3 px-4 pb-4" data-seq-step="<?php echo count($cart_rows) + 1; ?>">
									<?php if ($bundled): ?>
										<?php /* translators: 1: discount in percent, 2: number of services */ ?>
										<span class="bg-mustard px-2.5 py-1 font-label-md text-label-md text-ink tabular-nums"><?php echo esc_html(sprintf(__('%1$s%% off %2$s services', 'media-hub'), mh_amount($rule['rate']), count($cart_rows))); ?></span>
									<?php elseif ($cart_offers > 0): ?>
										<span class="bg-mustard px-2.5 py-1 font-label-md text-label-md text-ink tabular-nums"><?php esc_html_e('Offer discount', 'media-hub'); ?></span>
									<?php endif; ?>
									<?php /* translators: %s: price with currency */ ?>
									<span class="font-title-md text-title-md text-ink tabular-nums"><?php echo esc_html(sprintf(__('Total %s', 'media-hub'), mh_price($cart_total))); ?></span>
								</div>
								<div class="mh-mock__bar"><span><?php echo esc_html($t('cart', 'bar_title')); ?></span><span class="mh-mock__cart"><?php echo esc_html(_x('Cart', 'short label in a demo scene', 'media-hub')); ?></span></div>
							</div>
						</div>
					</div>

					<?php // Scene 2 · brief: three answers fill in, then the brief is sent. ?>
					<div class="mh-flow__scene" data-flow-scene data-active="false" data-seq data-seq-pace="950">
						<div class="mh-mock">
							<div class="mh-mock__win">
								<div class="flex flex-col gap-3.5 p-4">
									<div data-seq-step="1"><span class="font-label-md text-label-md text-on-surface-variant"><?php echo esc_html($t('brief', 'q1')); ?></span><span class="mh-mock__field"><span class="mh-type"><?php echo esc_html($t('brief', 'a1')); ?></span></span></div>
									<div data-seq-step="2"><span class="font-label-md text-label-md text-on-surface-variant"><?php echo esc_html($t('brief', 'q2')); ?></span><span class="mh-mock__field"><span class="mh-type tabular-nums"><?php echo esc_html($t('brief', 'a2')); ?></span></span></div>
									<div data-seq-step="3"><span class="font-label-md text-label-md text-on-surface-variant"><?php echo esc_html($t('brief', 'q3')); ?></span><span class="mt-1.5 flex flex-wrap gap-2"><?php foreach ($picks as $pick): ?><span class="mh-mock__pick<?php echo !empty($pick['idle']) ? ' mh-mock__pick--idle' : ''; ?>"><?php echo esc_html(mh_text($pick['text'])); ?></span><?php endforeach; ?></span></div>
									<span class="mh-mock__btn mh-swap self-start" data-seq-step="4"><?php echo $swap($t('brief', 'send_label'), $t('brief', 'sent_label')); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
								</div>
								<div class="mh-mock__bar"><span><?php echo esc_html($t('brief', 'bar_title')); ?></span><span class="opacity-60"><?php echo esc_html($t('brief', 'bar_note')); ?></span></div>
							</div>
						</div>
					</div>

					<?php // Scene 3 · review: a note arrives, the draft moves to version 2, the client approves. ?>
					<div class="mh-flow__scene" data-flow-scene data-active="false" data-seq data-seq-pace="1100">
						<div class="mh-mock">
							<div class="mh-mock__win">
								<div class="p-4">
									<span class="block h-3 w-4/5 bg-ink"></span>
									<span class="mh-mock__mark mt-2 block h-3 w-3/5" data-seq-step="2"></span>
									<div class="mt-4 grid grid-cols-[5.5rem_minmax(0,1fr)] gap-3">
										<span class="aspect-square bg-sand"></span>
										<div class="flex flex-col gap-2 pt-1"><span class="h-1.5 bg-ink/15"></span><span class="h-1.5 bg-ink/15"></span><span class="h-1.5 bg-ink/15"></span><span class="h-1.5 w-2/3 bg-ink/15"></span></div>
									</div>
									<p class="mh-seq-fade mt-4 bg-mustard px-3 py-2 font-label-lg text-label-lg text-ink" data-seq-step="1"><?php echo esc_html($t('review', 'note')); ?></p>
									<div class="mt-4 flex flex-wrap items-center justify-between gap-3">
										<span class="font-label-md text-label-md text-on-surface-variant"><?php echo esc_html($t('review', 'rounds')); ?></span>
										<span class="mh-mock__btn mh-swap" data-seq-step="3"><?php echo $swap($t('review', 'approve_label'), $t('review', 'approved_label')); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
									</div>
								</div>
								<div class="mh-mock__bar"><span><?php echo esc_html($t('review', 'bar_title')); ?></span><span class="mh-swap" data-seq-step="2"><?php echo $swap($t('review', 'version_1'), $t('review', 'version_2')); // phpcs:ignore WordPress.Security.EscapeOutput ?></span></div>
							</div>
						</div>
					</div>

					<?php // Scene 4 · publishing: the platforms go live one after the other. ?>
					<div class="mh-flow__scene" data-flow-scene data-active="false" data-seq data-seq-pace="420" data-seq-hold="2600">
						<div class="mh-mock">
							<div class="mh-mock__win">
								<ul class="flex flex-col gap-1.5 p-4">
									<?php foreach ($platforms as $n => $platform): ?>
										<li class="mh-mock__pub" data-seq-step="<?php echo (int) $n + 1; ?>"><span><?php echo esc_html($platform); ?></span><span class="mh-swap ms-auto"><?php echo $swap($t('publish', 'pending_label'), $t('publish', 'done_label')); // phpcs:ignore WordPress.Security.EscapeOutput ?></span></li>
									<?php endforeach; ?>
								</ul>
								<div class="mh-mock__bar"><span><?php echo esc_html($t('publish', 'bar_title')); ?></span><span class="mh-mock__count tabular-nums" dir="ltr"></span></div>
							</div>
						</div>
					</div>

					<?php // Scene 5 · report: the chart rises, the reach figure lands, the links list in. ?>
					<div class="mh-flow__scene" data-flow-scene data-active="false" data-seq data-seq-pace="800">
						<div class="mh-mock">
							<div class="mh-mock__win">
								<div class="grid grid-cols-[minmax(0,1fr)_auto] items-end gap-5 p-4">
									<div>
										<p class="mh-seq-fade font-display-lg text-[2.5rem] leading-none font-bold text-primary-container tabular-nums" data-seq-step="2"><span dir="ltr"><?php echo esc_html($t('report', 'figure')); ?></span></p>
										<p class="mt-1.5 font-label-md text-label-md text-on-surface-variant tabular-nums"><?php echo esc_html($t('report', 'caption')); ?></p>
										<ul class="mt-4 flex flex-col gap-1.5 font-label-md text-label-md text-ink" data-seq-step="3">
											<?php foreach ($links as $n => $link): ?>
												<li class="mh-seq-fade flex items-center justify-between gap-3 bg-canvas px-3 py-2" style="--i:<?php echo (int) $n; ?>"><span><?php echo esc_html(mh_text($link)); ?></span><span aria-hidden="true"><?php echo esc_html(mh_arrow_out()); ?></span></li>
											<?php endforeach; ?>
										</ul>
									</div>
									<div class="mh-mock__bars" data-seq-step="1">
										<span class="mh-mock__bar-col h-[30%] [--i:0]"></span>
										<span class="mh-mock__bar-col h-[46%] [--i:1]"></span>
										<span class="mh-mock__bar-col h-[40%] [--i:2]"></span>
										<span class="mh-mock__bar-col h-[68%] [--i:3]"></span>
										<span class="mh-mock__bar-col mh-mock__bar-col--peak h-full [--i:4]"></span>
										<span class="mh-mock__bar-col h-[82%] [--i:5]"></span>
									</div>
								</div>
								<div class="mh-mock__bar"><span><?php echo esc_html($t('report', 'bar_title')); ?></span><span class="opacity-60 tabular-nums"><?php echo esc_html($t('report', 'bar_note')); ?></span></div>
							</div>
						</div>
					</div>

				</div>
			</div>

		</div>
	</div>
</section>
