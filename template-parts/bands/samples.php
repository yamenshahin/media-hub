<?php
/**
 * Band: samples — samples of the work on deep forest, straight after the hero: one rail of frames of different
 * shapes and heights standing on one base line (.mh-samples__rail). The rail is endless (data-rail-loop) and is
 * moved by its two arrows, by a swipe, or by the keyboard once it has focus. Every frame opens in the large viewer,
 * where the frames of the rail are walked as one group.
 *
 * $args: see inc/bands.php. Fields: service (its samples: reel, shape, size, caption), words (heading, line).
 */

if (!defined('ABSPATH')) {
	exit;
}

$service = $args['band']['service'];
$words = (array) ($args['band']['words'] ?? []);
$title_id = $args['id'] . '-title';
$rail_id = $args['id'] . '-rail';
$heading = mh_text($words['samples_heading'] ?? '');
$zoom = mh_zoom_button();
$back = is_rtl() ? '→' : '←';
?>
<section class="w-full overflow-hidden bg-forest py-14 text-on-tertiary lg:py-24" id="<?php echo esc_attr($args['id']); ?>" data-band="samples" aria-labelledby="<?php echo esc_attr($title_id); ?>">
	<div class="max-w-[1360px] mx-auto px-4 md:px-8">
		<h2 id="<?php echo esc_attr($title_id); ?>" class="font-headline-lg text-headline-lg-mobile md:text-headline-lg lg:text-display-lg"><?php echo esc_html($heading); ?></h2>
		<p class="mt-3 max-w-xl font-body-lg text-body-lg opacity-80"><?php echo esc_html(mh_text($words['samples_text'] ?? '')); ?></p>
		<?php // Said once, in words, for the whole rail: every frame opens big. ?>
		<div class="mt-5 flex items-center justify-between gap-4">
			<p class="flex items-center gap-2.5 font-label-lg text-label-lg text-secondary-container">
				<svg class="size-[1.125rem] flex-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="square" aria-hidden="true"><path d="M14 4h6v6M10 20H4v-6M20 4l-7 7M4 20l7-7"/></svg>
				<?php esc_html_e('Press any sample to enlarge it', 'media-hub'); ?>
			</p>
			<?php // The rail's arrows: the way to move it with a mouse, where nothing can be swiped. ?>
			<div class="flex flex-none gap-2" data-rail-controls="<?php echo esc_attr($rail_id); ?>">
				<button class="mh-rail-btn" type="button" data-rail-prev aria-label="<?php esc_attr_e('Previous samples', 'media-hub'); ?>"><?php echo esc_html($back); ?></button>
				<button class="mh-rail-btn" type="button" data-rail-next aria-label="<?php esc_attr_e('Next samples', 'media-hub'); ?>"><?php echo esc_html(mh_arrow()); ?></button>
			</div>
		</div>
	</div>

	<?php /* translators: %s: the band's heading */ ?>
	<div class="mh-samples__rail mt-10 lg:mt-16" id="<?php echo esc_attr($rail_id); ?>" data-rail-loop tabindex="0" role="group" aria-label="<?php echo esc_attr(sprintf(__('%s, scroll sideways', 'media-hub'), $heading)); ?>">
		<div class="mh-samples__track">
			<?php foreach ($service['samples'] as $sample): ?>
				<?php
				$shape = in_array($sample['shape'] ?? '', ['wide', 'square'], true) ? $sample['shape'] : 'tall';
				$caption = mh_text($sample['caption'] ?? '');
				?>
				<figure class="mh-sample" data-shape="<?php echo esc_attr($shape); ?>"<?php echo ($sample['size'] ?? '') === 'small' ? ' data-size="small"' : ''; ?>>
					<?php mh_reel($sample, ['class' => 'mh-sample__frame', 'decorative' => true, 'attrs' => ['data-viewer-group' => $args['id']], 'after' => $zoom]); ?>
					<?php if ($caption !== ''): ?>
						<figcaption><?php echo esc_html($caption); ?></figcaption>
					<?php endif; ?>
				</figure>
			<?php endforeach; ?>
		</div>
	</div>
</section>
