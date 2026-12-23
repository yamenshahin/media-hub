<?php
/**
 * Band: hero_wall — one headline, one sentence, one button; beside them a wall of clean reel frames in three
 * columns. From 1024px up the band fills the first screen (.mh-hero-fit) and the wall runs its full height.
 *
 * Each frame holds its reel only. The three columns keep a slow opposing float (.mh-drift), which sleeps while
 * the band is off screen. Below 1024px: five frames at fixed ratios. From 1024px up the frames share the wall's
 * height (the first number of each frame's flex value is its share; the basis is 0px, not 0%, so a frame's
 * picture never sets its height); the middle column is set in from the top and bottom and gains a sixth frame.
 *
 * $args: see inc/bands.php. Fields: headline, lead, button (link), reels[] (up to six, in column order: two, two, two).
 */

if (!defined('ABSPATH')) {
	exit;
}

$band = $args['band'];
$title_id = $args['id'] . '-title';
$button = $band['button'] ?? null;
$reels = array_values(array_filter((array) ($band['reels'] ?? []), 'is_array'));

// Column by column: its float, any extra classes, and for each of its two frames the ratio below 1024px and
// the share of the column's height above it. The fourth frame only shows from 1024px up.
$frame = 'relative overflow-hidden bg-(--mh-tone-inset) lg:min-h-0';
$columns = [
	['mh-drift--down', '', ['aspect-3/4 lg:aspect-auto lg:flex-[4_1_0px]', 'aspect-square lg:aspect-auto lg:flex-[3_1_0px]']],
	['mh-drift--steady', ' lg:py-[5svh]', ['aspect-3/5 lg:aspect-auto lg:flex-[1_1_0px]', 'hidden lg:block lg:flex-[1_1_0px]']],
	['mh-drift--up', '', ['aspect-square lg:aspect-auto lg:flex-[3_1_0px]', 'aspect-3/4 lg:aspect-auto lg:flex-[4_1_0px]']],
];
$next = 0;
?>
<section class="mh-band mh-hero-fit w-full overflow-x-clip py-12 lg:py-[clamp(2rem,5svh,4.5rem)]" id="<?php echo esc_attr($args['id']); ?>"
	data-band="hero_wall" data-tone="<?php echo esc_attr($args['tone']); ?>" aria-labelledby="<?php echo esc_attr($title_id); ?>" data-mh-inview>
	<div class="max-w-[1360px] mx-auto px-4 md:px-8">
		<div class="grid grid-cols-1 items-center gap-10 lg:flex-1 lg:grid-cols-12 lg:items-stretch lg:gap-12">

			<div class="lg:col-span-6 lg:self-center xl:col-span-5">
				<?php // md:leading-[1.3]: from 768px up the lines of this headline touch below 1.15. The lg size is 56px on normal screens and only gets smaller on very short or narrow ones. ?>
				<h1 id="<?php echo esc_attr($title_id); ?>" class="font-display-lg text-display-xl-mobile md:text-display-lg md:leading-[1.3] lg:text-[length:clamp(2.75rem,min(7.8svh,4.4vw),3.5rem)] text-balance text-ink"><?php echo esc_html(mh_text($band['headline'] ?? '')); ?></h1>
				<p class="mt-5 max-w-xl font-body-lg text-body-lg text-on-surface-variant lg:text-body-xl"><?php echo esc_html(mh_text($band['lead'] ?? '')); ?></p>
				<?php if (is_array($button) && !empty($button['title'])): ?>
					<div class="mt-8">
						<a class="mh-spark inline-flex items-center gap-2.5 bg-primary-container px-8 py-4 font-label-lg text-label-lg text-on-primary transition-colors hover:bg-primary" <?php echo mh_link_attrs($button); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
							<span><?php echo esc_html($button['title']); ?></span>
							<span aria-hidden="true"><?php echo esc_html(mh_arrow()); ?></span>
						</a>
					</div>
				<?php endif; ?>
			</div>

			<div class="grid grid-cols-3 items-center gap-3 sm:gap-4 lg:col-span-6 lg:items-stretch xl:col-span-7">
				<?php foreach ($columns as [$drift, $extra, $frames]): ?>
					<div class="mh-drift <?php echo esc_attr($drift); ?> flex flex-col gap-3 sm:gap-4<?php echo esc_attr($extra); ?>">
						<?php foreach ($frames as $classes): ?>
							<?php if (isset($reels[$next])): ?>
								<?php mh_reel($reels[$next], ['class' => $frame . ' ' . $classes, 'lazy' => $next > 0, 'priority' => $next === 0]); ?>
							<?php endif; ?>
							<?php $next++; ?>
						<?php endforeach; ?>
					</div>
				<?php endforeach; ?>
			</div>

		</div>
	</div>
</section>
