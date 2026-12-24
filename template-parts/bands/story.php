<?php
/**
 * Band: story — the scroll-down story: solution steps beside one pinned reel.
 *
 * One full-width band whose colour follows the step on the reading line (data-tone, set by the script from each
 * step's data-step-tone). From 1024px up every step is one screen tall, the rail line runs down the start edge
 * with a pinned chip whose animated icon changes per step, and the square reel on the end side stays pinned while
 * its clip cross-fades. Below 1024px nothing is pinned: every step is its own flat band with its icon and its
 * reel inline. The band sets its own colours, so it has no tone option. One per page.
 *
 * With "open with the hero" switched on, the page's hero is the story's first step: headline, sentence, button and the
 * cue down to the steps, on canvas, with the pinned reel and the rail already live on the first screen. Use no
 * separate hero band on such a page.
 *
 * $args: see inc/bands.php. Fields: hero_on, hero (headline, lead, button, cue_label, reel),
 * steps[] (service, headline, accent, text, checks[] (text), reel, button_label, package).
 * Step numbers, icons, step colours and reel backgrounds belong to the design and repeat in the order below.
 */

if (!defined('ABSPATH')) {
	exit;
}

$band = $args['band'];
$steps = array_values(array_filter((array) ($band['steps'] ?? []), 'is_array'));
if (!$steps) {
	return;
}
$count = count($steps);
$hero = !empty($band['hero_on']) && is_array($band['hero'] ?? null) ? $band['hero'] : null;
$hero_id = $args['id'] . '-hero';

$tones = ['emerald', 'mustard', 'forest', 'stone'];
$fills = ['bg-primary', 'bg-stone', 'bg-tertiary', 'bg-mustard']; // the reel slot's ground while its poster loads
$inline_ratios = ['aspect-video', 'aspect-square', 'aspect-square', 'aspect-square'];
// The hero step's icon: the flat bird over two falling chevrons.
$hero_icon = '<g class="mh-ico-float"><use href="#mh-bird" x="6" y="6" width="36" height="16.2" fill="#057338"/></g><path class="mh-ico-blink [--i:0]" d="M17 28l7 6 7-6" fill="none" stroke="#B38A38" stroke-width="3"/><path class="mh-ico-blink [--i:1]" d="M17 36l7 6 7-6" fill="none" stroke="#B38A38" stroke-width="3"/>';

// One flat animated icon per step: a news sheet sending a signal, a megaphone, a camera, four brand swatches.
$icons = [
	'<rect x="14" y="16" width="28" height="27" fill="#057338"/><rect x="18" y="21" width="20" height="5" fill="#f7f9f2"/><rect x="18" y="30" width="20" height="2.5" fill="#f7f9f2" opacity=".7"/><rect x="25" y="35.5" width="13" height="2.5" fill="#f7f9f2" opacity=".7"/><rect x="14" y="10" width="4" height="4" fill="#B38A38"/><path class="mh-ico-wave [--i:0]" d="M10 12a6 6 0 0 1 6-6" fill="none" stroke="#B38A38" stroke-width="3"/><path class="mh-ico-wave [--i:1]" d="M4 12A12 12 0 0 1 16 0" fill="none" stroke="#B38A38" stroke-width="3"/>',
	'<g class="mh-ico-nod"><path d="M44 18h-9L19 9v30l16-9h9z" fill="#057338"/><rect x="34" y="30" width="6" height="10" fill="#057338"/></g><path class="mh-ico-wave [--i:0]" d="M13 18v12" fill="none" stroke="#B38A38" stroke-width="3"/><path class="mh-ico-wave [--i:1]" d="M6 12v24" fill="none" stroke="#B38A38" stroke-width="3"/>',
	'<rect x="16" y="17" width="28" height="23" fill="#057338"/><path d="M16 24 4 17v23l12-7z" fill="#B38A38"/><rect class="mh-ico-spin" x="22" y="5" width="9" height="9" fill="#B38A38"/><rect x="35" y="7" width="7" height="7" fill="#057338"/><rect class="mh-ico-blink [--i:0]" x="34" y="22" width="5" height="5" fill="#ffdea6"/>',
	'<rect class="mh-ico-swatch [--i:0]" x="6" y="6" width="17" height="17" fill="#057338"/><rect class="mh-ico-swatch [--i:1]" x="25" y="6" width="17" height="17" fill="#B38A38"/><rect class="mh-ico-swatch [--i:2]" x="25" y="25" width="17" height="17" fill="#123832"/><rect class="mh-ico-swatch [--i:3]" x="6" y="25" width="17" height="17" fill="#eec068"/>',
];
?>
<div class="mh-story w-full" data-band="story" data-tone="<?php echo esc_attr($hero ? 'canvas' : $tones[0]); ?>" data-step="0" data-mh-inview>
	<div class="max-w-[1360px] mx-auto px-4 md:px-8">
		<div class="mh-story__grid">

			<?php // Rail (1024px up): hairline + progress fill + pinned icon chip. The icons are stacked; the script shows the active step's icon and copies each one into its step's inline chip for the stacked layout. ?>
			<div class="mh-story__rail" aria-hidden="true">
				<span class="mh-story__line"></span>
				<span class="mh-story__line-fill"></span>
				<div class="mh-story__marker">
					<div class="mh-story__chip">
						<?php if ($hero): ?>
							<svg class="mh-story__icon" data-story-icon data-active="true" viewBox="0 0 48 48"><?php echo $hero_icon; // phpcs:ignore WordPress.Security.EscapeOutput ?></svg>
						<?php endif; ?>
						<?php foreach ($steps as $i => $step): ?>
							<svg class="mh-story__icon" data-story-icon data-active="<?php echo $i === 0 && !$hero ? 'true' : 'false'; ?>" viewBox="0 0 48 48"><?php echo $icons[$i % count($icons)]; // phpcs:ignore WordPress.Security.EscapeOutput ?></svg>
						<?php endforeach; ?>
					</div>
				</div>
			</div>

			<div class="mh-story__content">
				<?php // Step headlines keep leading 1.3 from 768px up: at the tablet size's own 1.2 the two lines of a headline touch. ?>
				<?php if ($hero): ?>
					<?php $hero_button = $hero['button'] ?? null; ?>
					<section class="mh-story__step" id="<?php echo esc_attr($hero_id); ?>" aria-labelledby="<?php echo esc_attr($hero_id); ?>-title" data-story-step data-step-tone="canvas">
						<span class="mh-story__chip mh-story__chip--inline" data-story-icon-slot aria-hidden="true"></span>
						<?php // The lg size follows the screen (7.8svh / 3.9vw) so the headline still fits the first screen. ?>
						<h1 id="<?php echo esc_attr($hero_id); ?>-title" class="font-display-lg text-display-xl-mobile md:text-display-lg md:leading-[1.3] lg:text-[length:clamp(2.5rem,min(7.8svh,3.9vw),3.5rem)] text-balance"><?php echo esc_html(mh_text($hero['headline'] ?? '')); ?></h1>
						<p class="mh-story__muted mt-5 max-w-xl font-body-lg text-body-lg lg:text-body-xl"><?php echo esc_html(mh_text($hero['lead'] ?? '')); ?></p>
						<div class="mt-8 flex flex-wrap items-center gap-x-7 gap-y-4">
							<?php if (is_array($hero_button) && !empty($hero_button['title'])): ?>
								<a class="mh-spark mh-story__cta inline-flex items-center gap-2.5 px-8 py-4 font-label-lg text-label-lg" <?php echo mh_link_attrs($hero_button); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
									<span><?php echo esc_html($hero_button['title']); ?></span>
									<span aria-hidden="true"><?php echo esc_html(mh_arrow()); ?></span>
								</a>
							<?php endif; ?>
							<?php if (!empty($hero['cue_label'])): ?>
								<a class="mh-story__cue inline-flex items-center gap-2 font-label-lg text-label-lg" href="#<?php echo esc_attr($args['id']); ?>">
									<span><?php echo esc_html(mh_text($hero['cue_label'])); ?></span>
									<span class="mh-ico-float" aria-hidden="true">↓</span>
								</a>
							<?php endif; ?>
						</div>
						<?php mh_reel($hero['reel'] ?? [], ['class' => 'mh-story__inline-fig aspect-square bg-sand', 'lazy' => false]); ?>
					</section>
				<?php endif; ?>
				<section id="<?php echo esc_attr($args['id']); ?>" aria-label="<?php esc_attr_e('Solutions', 'media-hub'); ?>">
					<?php foreach ($steps as $i => $step): ?>
						<?php
						// The step stands for some services: it shows the lowest "from" among them, never a typed price.
						$services = array_values(array_filter((array) ($step['services'] ?? []), 'is_string'));
						$from = mh_services_from($services);
						$checks = array_filter(array_column((array) ($step['checks'] ?? []), 'text'));
						?>
						<article class="mh-story__step" data-story-step data-step-tone="<?php echo esc_attr($tones[$i % count($tones)]); ?>">
							<span class="mh-story__chip mh-story__chip--inline" data-story-icon-slot aria-hidden="true"></span>
							<p class="mh-story__muted font-label-lg text-label-lg tabular-nums"><?php echo esc_html(sprintf('%02d / %02d', $i + 1, $count)); ?><?php echo !empty($step['service']) ? ' · ' . esc_html(mh_text($step['service'])) : ''; ?></p>
							<h2 class="mt-3 font-headline-lg text-headline-lg-mobile md:text-headline-lg md:leading-[1.3] lg:text-[length:clamp(2.25rem,3.4vw,2.875rem)]"><?php echo esc_html(mh_text($step['headline'] ?? '')); ?> <span class="mh-story__accent block"><?php echo esc_html(mh_text($step['accent'] ?? '')); ?></span></h2>
							<p class="mh-story__muted mt-4 max-w-xl font-body-lg text-body-lg"><?php echo esc_html(mh_text($step['text'] ?? '')); ?></p>
							<?php mh_reel($step['reel'] ?? [], ['class' => 'mh-story__inline-fig ' . $inline_ratios[$i % count($inline_ratios)] . ' ' . $fills[$i % count($fills)]]); ?>
							<?php if ($checks): ?>
								<ul class="mt-7 flex flex-col gap-3.5 font-title-md text-title-md">
									<?php foreach (array_values($checks) as $n => $check): ?>
										<li class="flex items-start gap-3" style="--i:<?php echo (int) $n; ?>"><svg class="mh-check" viewBox="0 0 22 22" aria-hidden="true"><?php echo mh_check_path(); // phpcs:ignore WordPress.Security.EscapeOutput ?></svg><span><?php echo esc_html(mh_text($check)); ?></span></li>
									<?php endforeach; ?>
								</ul>
							<?php endif; ?>
							<?php if ($from !== null && !empty($step['button_label'])): ?>
								<div class="mt-8 flex flex-wrap items-center gap-x-6 gap-y-3">
									<?php // The button scrolls to the packages band and pulses the card that sells one of the step's services (data-pkg-spot). ?>
									<a class="mh-spark mh-story__cta inline-flex items-center gap-2.5 px-7 py-3.5 font-label-lg text-label-lg" <?php echo mh_services_link($services); // phpcs:ignore WordPress.Security.EscapeOutput ?>><span><?php echo esc_html(mh_text($step['button_label'])); ?></span><span aria-hidden="true"><?php echo esc_html(mh_arrow()); ?></span></a>
									<?php /* translators: %s: price with currency */ ?>
									<span class="font-title-md text-title-md tabular-nums"><?php echo esc_html(sprintf(__('From %s', 'media-hub'), mh_price($from))); ?></span>
								</div>
							<?php endif; ?>
						</article>
					<?php endforeach; ?>
				</section>
			</div>

			<?php // Pinned reel (1024px up): stacked reel slots, one per step. data-active decides which one shows and plays; data-video-gate="closed" keeps a slot's file from being requested until its step (or the step before it) takes the reading line. ?>
			<div class="mh-story__stage-col">
				<div class="mh-story__stage-sticky">
					<div class="mh-story__stage">
						<?php if ($hero): ?>
							<?php mh_reel($hero['reel'] ?? [], ['class' => 'mh-story__fig bg-sand', 'attrs' => ['data-story-fig' => true, 'data-active' => 'true']]); ?>
						<?php endif; ?>
						<?php foreach ($steps as $i => $step): ?>
							<?php $first = $i === 0 && !$hero; ?>
							<?php mh_reel($step['reel'] ?? [], [
								'class' => 'mh-story__fig ' . $fills[$i % count($fills)],
								'attrs' => ['data-story-fig' => true, 'data-active' => $first ? 'true' : 'false'] + ($first ? [] : ['data-video-gate' => 'closed']),
							]); ?>
						<?php endforeach; ?>
					</div>
				</div>
			</div>

		</div>
	</div>
</div>
