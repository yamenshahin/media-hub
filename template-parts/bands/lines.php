<?php
/**
 * Band: lines — a paragraph set as large reading lines: the one on the reading line is in full ink, the others
 * step back (data-reading-list, set by the script; with no JS every line shows in full). Beside them, pinned from
 * 1024px up, one reel with a counter docked on its corner (it counts up the first time it is seen) and a few
 * short lines.
 *
 * $args: see inc/bands.php. Fields: label, heading, lines[] (text), reel (video, poster, poster_at, description),
 * counter (prefix, value, label), points[] (text).
 */

if (!defined('ABSPATH')) {
	exit;
}

$band = $args['band'];
$title_id = $args['id'] . '-title';
$lines = array_values(array_filter(array_column((array) ($band['lines'] ?? []), 'text')));
$points = array_values(array_filter(array_column((array) ($band['points'] ?? []), 'text')));
$counter = (array) ($band['counter'] ?? []);
$birds = ['text-primary-container', 'text-brass']; // the short lines' birds take these colours in turn
?>
<section class="mh-band w-full py-16 lg:py-28" id="<?php echo esc_attr($args['id']); ?>" data-band="lines" data-tone="<?php echo esc_attr($args['tone']); ?>" aria-labelledby="<?php echo esc_attr($title_id); ?>">
	<div class="max-w-[1360px] mx-auto px-4 md:px-8 lg:grid lg:grid-cols-12 lg:gap-x-16">

		<div class="lg:col-span-7">
			<?php if (!empty($band['label'])): ?>
				<p class="font-title-md text-title-md text-secondary"><?php echo esc_html(mh_text($band['label'])); ?></p>
			<?php endif; ?>
			<h2 id="<?php echo esc_attr($title_id); ?>" class="mt-3 font-headline-lg text-headline-lg-mobile text-ink md:text-headline-lg"><?php echo esc_html(mh_text($band['heading'] ?? '')); ?></h2>
			<div class="mh-lines mt-8 lg:mt-14" data-reading-list>
				<?php foreach ($lines as $line): ?>
					<p class="mh-lines__line" data-reading-item><?php echo esc_html(mh_text($line)); ?></p>
				<?php endforeach; ?>
			</div>
		</div>

		<div class="mt-12 lg:col-span-5 lg:mt-0">
			<div class="lg:sticky lg:top-28">
				<div class="relative">
					<?php mh_reel($band['reel'] ?? [], ['class' => 'relative aspect-4/5 overflow-hidden bg-surface-container-high']); ?>
					<?php if (!empty($counter['value'])): ?>
						<div class="absolute start-0 bottom-0 bg-primary-container px-7 py-6 text-on-primary lg:px-9 lg:py-8" data-mh-inview="once">
							<div class="font-display-lg text-display-lg-mobile tabular-nums md:text-display-lg" dir="ltr"><span><?php echo esc_html($counter['prefix'] ?? ''); ?></span><span class="mh-countup"><?php echo esc_html(mh_text($counter['value'])); ?></span></div>
							<p class="mt-1 font-title-md text-title-md text-secondary-fixed"><?php echo esc_html(mh_text($counter['label'] ?? '')); ?></p>
						</div>
					<?php endif; ?>
				</div>
				<?php if ($points): ?>
					<ul class="mt-7 flex flex-col gap-3.5 font-title-lg text-title-lg text-ink">
						<?php foreach ($points as $i => $point): ?>
							<li class="flex items-center gap-3"><?php echo mh_bird('h-3 w-auto shrink-0 ' . $birds[$i % 2]); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html(mh_text($point)); ?></span></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>
		</div>

	</div>
</section>
