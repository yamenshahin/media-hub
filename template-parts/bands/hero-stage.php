<?php
/**
 * Band: hero_stage — a 7/5 row (headline · pitch and button) over one full-width showreel. From 1024px up the
 * band fills the first screen (.mh-hero-fit).
 *
 * The stage shows one clip of several tiles at its own ratio (48:19 from 768px, a 3:4 phone cut below) on the
 * band's own colour, and is never cropped: from 1024px up .mh-stage-fit takes the height left in the band and the
 * stage keeps 48:19 inside it (box-wide when that fits, narrower and centred on shorter screens). The frame holds
 * the reel only; the script swaps the phone and wide files with the breakpoint.
 *
 * $args: see inc/bands.php. Fields: headline, lead, button (link), video, video_mobile, poster, poster_mobile, description.
 */

if (!defined('ABSPATH')) {
	exit;
}

$band = $args['band'];
$title_id = $args['id'] . '-title';
$button = $band['button'] ?? null;

$video = !empty($band['video']) ? wp_get_attachment_url((int) $band['video']) : '';
$video_mobile = !empty($band['video_mobile']) ? wp_get_attachment_url((int) $band['video_mobile']) : '';
$poster = !empty($band['poster']) ? wp_get_attachment_image_src((int) $band['poster'], 'full') : false;
$poster_mobile = !empty($band['poster_mobile']) ? wp_get_attachment_image_src((int) $band['poster_mobile'], 'full') : false;
?>
<section class="mh-band mh-hero-fit w-full overflow-x-clip py-12 lg:py-[clamp(1.5rem,4svh,5rem)]" id="<?php echo esc_attr($args['id']); ?>"
	data-band="hero_stage" data-tone="<?php echo esc_attr($args['tone']); ?>" aria-labelledby="<?php echo esc_attr($title_id); ?>" data-mh-inview>
	<div class="@container max-w-[1360px] mx-auto px-4 md:px-8">
		<?php // Upper 7/5 composition. .mh-enter gives the band its one-time staggered rise (--i 0-2: title, pitch, stage). ?>
		<div class="mb-10 grid grid-cols-1 items-end gap-8 lg:mb-[clamp(1.5rem,3svh,3.5rem)] lg:grid-cols-12 lg:gap-12">
			<div class="lg:col-span-7">
				<h1 class="mh-enter font-display-lg text-display-xl-mobile text-balance text-ink md:text-display-lg md:leading-[1.3] lg:text-display-lg-fluid" id="<?php echo esc_attr($title_id); ?>">
					<?php echo esc_html(mh_text($band['headline'] ?? '')); ?>
				</h1>
			</div>
			<?php // The column is a container so the paragraph can read its width: from 1024px up it is 20px wherever that still sets in two lines (3.9cqw) and slides to 18px in a narrower column. ?>
			<div class="@container mh-enter flex flex-col justify-end gap-6 [--i:1] lg:col-span-5 lg:gap-[clamp(0.75rem,2.2svh,1.5rem)]">
				<p class="font-body-lg text-body-lg text-on-surface-variant lg:text-[length:clamp(1.125rem,3.9cqw,1.25rem)] lg:leading-[1.7]">
					<?php echo esc_html(mh_text($band['lead'] ?? '')); ?>
				</p>
				<?php if (is_array($button) && !empty($button['title'])): ?>
					<div class="flex flex-wrap items-center gap-x-6 gap-y-4">
						<a class="inline-flex items-center justify-center gap-2 bg-primary-container px-7 py-3.5 font-label-lg text-label-lg text-on-primary transition-colors hover:bg-primary" <?php echo mh_link_attrs($button); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
							<span><?php echo esc_html($button['title']); ?></span>
							<span aria-hidden="true"><?php echo esc_html(mh_arrow()); ?></span>
						</a>
					</div>
				<?php endif; ?>
			</div>
		</div>

		<div class="mh-stage-fit">
			<div class="mh-enter relative aspect-[3/4] overflow-hidden bg-(--mh-tone-bg) [--i:2] md:aspect-[48/19]"
				<?php if ($video): ?>data-video-src="<?php echo esc_url($video); ?>"<?php endif; ?>
				<?php if ($video_mobile): ?>data-video-src-mobile="<?php echo esc_url($video_mobile); ?>"<?php endif; ?>>
				<?php if ($poster): ?>
					<picture>
						<?php if ($poster_mobile): ?>
							<source media="(max-width: 47.99rem)" srcset="<?php echo esc_url($poster_mobile[0]); ?>">
						<?php endif; ?>
						<img class="absolute inset-0 size-full object-cover" src="<?php echo esc_url($poster[0]); ?>" alt="<?php echo esc_attr(mh_text($band['description'] ?? '')); ?>"
							width="<?php echo (int) $poster[1]; ?>" height="<?php echo (int) $poster[2]; ?>" fetchpriority="high" decoding="async">
					</picture>
				<?php endif; ?>
			</div>
		</div>
	</div>
</section>
