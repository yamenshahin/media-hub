<?php
/**
 * Band: feature_ambient — one project presented on deep forest over a soft moving backdrop: its label, name and
 * line, a few fact lines, one figure with its label, the way to it, its picture (calm zoom under the pointer),
 * and a few phrases drifting along the bottom edge (.mh-marquee). The band keeps its own colours (a video
 * backdrop), so it has no tone option.
 *
 * $args: see inc/bands.php. Fields: label, title, line, facts[] (text), figure_label, figure, button (link),
 * picture, picture_alt, phrases[] (text), video.
 */

if (!defined('ABSPATH')) {
	exit;
}

$band = $args['band'];
$title_id = $args['id'] . '-title';
$facts = array_values(array_filter(array_column((array) ($band['facts'] ?? []), 'text')));
$phrases = array_values(array_filter(array_column((array) ($band['phrases'] ?? []), 'text')));
$button = $band['button'] ?? null;
$video = !empty($band['video']) ? wp_get_attachment_url((int) $band['video']) : '';
$figure = mh_text($band['figure'] ?? '');
$picture = (int) ($band['picture'] ?? 0);
$bird = '<svg class="h-[0.34em] w-auto shrink-0 text-secondary-fixed/60" viewBox="0 0 40 18" fill="currentColor" aria-hidden="true"><use href="#mh-bird"/></svg>';
?>
<?php // The drifting phrases close the band; without them it keeps its own space below. ?>
<section class="relative w-full overflow-hidden bg-forest pt-16 text-white lg:pt-28<?php echo $phrases ? '' : ' pb-16 lg:pb-28'; ?>" id="<?php echo esc_attr($args['id']); ?>" data-band="feature_ambient" aria-labelledby="<?php echo esc_attr($title_id); ?>">
	<?php // Ambient reel slot: mounts only once videos are enabled. ?>
	<div class="absolute inset-0"<?php if ($video): ?> data-video-src="<?php echo esc_url($video); ?>"<?php endif; ?> data-video-style="ambient" aria-hidden="true"></div>
	<div class="relative max-w-[1360px] mx-auto px-4 md:px-8 lg:grid lg:grid-cols-12 lg:items-center lg:gap-x-16">

		<div class="lg:col-span-7">
			<?php if (!empty($band['label'])): ?>
				<p class="font-title-md text-title-md text-secondary-fixed"><?php echo esc_html(mh_text($band['label'])); ?></p>
			<?php endif; ?>
			<h2 id="<?php echo esc_attr($title_id); ?>" class="mt-4 font-display-lg text-display-lg-mobile leading-[1.3] md:text-display-lg md:leading-[1.3] lg:text-[4.75rem]"><?php echo esc_html(mh_text($band['title'] ?? '')); ?></h2>
			<?php if (!empty($band['line'])): ?>
				<p class="mt-4 font-headline-sm text-title-lg text-secondary-fixed lg:text-headline-md"><?php echo esc_html(mh_text($band['line'])); ?></p>
			<?php endif; ?>
			<?php if ($facts): ?>
				<ul class="mt-9 flex flex-col gap-3.5 font-title-lg text-title-lg text-white/90">
					<?php foreach ($facts as $fact): ?>
						<li class="flex items-start gap-3.5"><?php echo mh_bird('mt-[0.55em] h-3 w-auto shrink-0 text-secondary-fixed'); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html(mh_text($fact)); ?></span></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<div class="mt-10 flex flex-wrap items-end gap-x-12 gap-y-8">
				<?php if ($figure !== ''): ?>
					<div>
						<p class="font-label-lg text-label-lg text-white/70"><?php echo esc_html(mh_text($band['figure_label'] ?? '')); ?></p>
						<p class="mt-1 font-display-lg text-[3rem] leading-[1.2] font-bold text-white tabular-nums lg:text-[4rem]"><?php echo esc_html($figure); ?></p>
					</div>
				<?php endif; ?>
				<?php if (is_array($button) && !empty($button['title'])): ?>
					<a class="mh-spark inline-flex items-center gap-2.5 bg-surface-container-lowest px-8 py-4 font-label-lg text-label-lg whitespace-nowrap text-ink transition-colors hover:bg-secondary-fixed" <?php echo mh_link_attrs($button); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
						<span><?php echo esc_html($button['title']); ?></span>
						<?php echo mh_bird('mh-bird h-3 w-auto shrink-0 text-primary-container'); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					</a>
				<?php endif; ?>
			</div>
		</div>

		<?php if ($picture): ?>
			<div class="group mt-12 lg:col-span-5 lg:mt-0">
				<?php mh_picture($picture, ['class' => 'w-full transition-transform duration-700 ease-out group-hover:scale-[1.03]', 'alt' => mh_text($band['picture_alt'] ?? '')]); ?>
			</div>
		<?php endif; ?>

	</div>

	<?php if ($phrases): ?>
		<div class="mh-marquee relative mt-14 pb-10 [--mh-marquee-gap:2rem] [--mh-marquee-time:38s] lg:mt-24 lg:pb-14 lg:[--mh-marquee-gap:3rem]">
			<div class="mh-marquee__track font-display-lg text-headline-lg-mobile font-bold text-white/25 md:text-headline-lg lg:text-[3.25rem]">
				<?php foreach ([false, true] as $repeat): ?>
					<div class="mh-marquee__list"<?php echo $repeat ? ' aria-hidden="true"' : ''; ?>>
						<?php foreach ($phrases as $phrase): ?>
							<span class="whitespace-nowrap"><?php echo esc_html(mh_text($phrase)); ?></span><?php echo $bird; // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<?php endforeach; ?>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endif; ?>
</section>
