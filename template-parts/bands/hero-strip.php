<?php
/**
 * Band: hero_strip — a centred headline, one sentence, one button and the cue down to the next band; under them
 * a strip of reels that drifts slowly inside the 1360px lines (it stops under the pointer and while the band is
 * off screen). From 1024px up the band fills the first screen (.mh-hero-fit) and the strip takes the height that
 * is left, up to 24rem.
 *
 * $args: see inc/bands.php. Fields: headline, lead, button (link), cue_label, reels[] (video, poster, poster_at, description).
 */

if (!defined('ABSPATH')) {
	exit;
}

$band = $args['band'];
$title_id = $args['id'] . '-title';
$reels = array_values(array_filter((array) ($band['reels'] ?? []), 'is_array'));
$button = $band['button'] ?? null;

// Each frame is as tall as the strip; its ratio sets its width. The ratios repeat in this order.
$ratios = ['aspect-3/4', 'aspect-[4/3]', 'aspect-3/4', 'aspect-square', 'aspect-3/4', 'aspect-[4/3]', 'aspect-3/4', 'aspect-3/4'];
?>
<section class="mh-band mh-hero-fit w-full overflow-x-clip py-12 lg:py-[clamp(1.5rem,4svh,3.5rem)]" id="<?php echo esc_attr($args['id']); ?>"
	data-band="hero_strip" data-tone="<?php echo esc_attr($args['tone']); ?>" aria-labelledby="<?php echo esc_attr($title_id); ?>" data-mh-inview>
	<div class="max-w-[1360px] mx-auto px-4 md:px-8">
		<div class="flex flex-col items-center text-center lg:min-h-0 lg:flex-1 lg:justify-center">

			<?php // md:leading-[1.3]: from 768px up the lines of this headline touch below 1.15. The lg size follows the screen (7svh / 4.6vw, up to 64px). ?>
			<h1 id="<?php echo esc_attr($title_id); ?>" class="mh-enter max-w-5xl font-display-lg text-display-xl-mobile text-balance text-ink md:text-display-lg md:leading-[1.3] lg:text-[length:clamp(2.75rem,min(7svh,4.6vw),4rem)]"><?php echo esc_html(mh_text($band['headline'] ?? '')); ?></h1>
			<p class="mh-enter mt-5 max-w-2xl font-body-lg text-body-lg text-on-surface-variant [--i:1] lg:mt-[clamp(0.75rem,2svh,1.25rem)] lg:text-body-xl"><?php echo esc_html(mh_text($band['lead'] ?? '')); ?></p>
			<div class="mh-enter mt-8 flex flex-wrap items-center justify-center gap-x-7 gap-y-4 [--i:2] lg:mt-[clamp(1rem,3svh,2rem)]">
				<?php if (is_array($button) && !empty($button['title'])): ?>
					<a class="mh-spark inline-flex items-center gap-2.5 bg-primary-container px-8 py-4 font-label-lg text-label-lg text-on-primary transition-colors hover:bg-primary" <?php echo mh_link_attrs($button); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
						<span><?php echo esc_html($button['title']); ?></span>
						<span aria-hidden="true"><?php echo esc_html(mh_arrow()); ?></span>
					</a>
				<?php endif; ?>
				<?php if (!empty($band['cue_label']) && $args['next_id'] !== ''): ?>
					<a class="inline-flex items-center gap-2 font-label-lg text-label-lg text-on-surface-variant transition-colors hover:text-ink" href="#<?php echo esc_attr($args['next_id']); ?>">
						<span><?php echo esc_html(mh_text($band['cue_label'])); ?></span>
						<span class="mh-cue-arrow" aria-hidden="true">↓</span>
					</a>
				<?php endif; ?>
			</div>

			<?php
			// Reel strip (.mh-strip). The track holds the same list twice and slides by exactly one list, so the loop
			// has no seam; the second copy is hidden from assistive technology. Every frame is a reel slot and plays
			// only while it is inside the strip. Under reduced motion the strip stands still and shows one list.
			?>
			<?php if ($reels): ?>
				<div class="mh-strip mh-enter mt-10 h-56 w-full [--i:3] sm:h-64 lg:mt-[clamp(1.25rem,4svh,2.5rem)] lg:h-auto lg:max-h-96 lg:min-h-48 lg:flex-1">
					<div class="mh-strip__track">
						<?php foreach ([false, true] as $copy): ?>
							<div class="mh-strip__list"<?php echo $copy ? ' aria-hidden="true"' : ''; ?>>
								<?php foreach ($reels as $i => $reel): ?>
									<?php mh_reel($reel, [
										'class' => 'mh-strip__tile ' . $ratios[$i % count($ratios)],
										'lazy' => false,
										'priority' => !$copy && $i < 2,
										'decorative' => $copy,
									]); ?>
								<?php endforeach; ?>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endif; ?>

		</div>
	</div>
</section>
