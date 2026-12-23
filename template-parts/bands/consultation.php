<?php
/**
 * Band: consultation — the closer: one message, one button, and the page's quick-request sheet.
 *
 * Every colour that has to read on the background comes from the band's tone (--mh-tone-*), so the band can wear
 * emerald, sand or canvas. The sheet itself is white on every tone. When another band on the page already holds
 * the request form, this one only links to it (one form per page).
 *
 * Two looks: "display" (a two-line display heading, the second line in the tone's accent) and "compact" (a
 * one-line heading with smaller copy and less space under the band).
 *
 * $args: see inc/bands.php. Fields: look, heading_1, heading_2, text, button_label.
 */

if (!defined('ABSPATH')) {
	exit;
}

$band = $args['band'];
$title_id = $args['id'] . '-title';
$compact = ($band['look'] ?? '') === 'compact';
$button = 'bg-(--mh-tone-cta-bg) px-8 py-4 font-label-lg text-label-lg whitespace-nowrap text-(color:--mh-tone-cta-fg) transition-colors hover:bg-(--mh-tone-cta-hover)';
?>
<?php // data-spy="early": the last band of a page is too short for the reading line to reach, so its menu link lights up as soon as it rises into view. ?>
<section class="mh-band w-full py-14 <?php echo $compact ? 'lg:py-20' : 'lg:py-24'; ?>" id="<?php echo esc_attr($args['id']); ?>" data-band="consultation" data-tone="<?php echo esc_attr($args['tone']); ?>" aria-labelledby="<?php echo esc_attr($title_id); ?>"<?php echo $args['is_last'] ? ' data-spy="early"' : ''; ?>>
	<div class="max-w-[1360px] mx-auto px-4 md:px-8">

		<div class="flex flex-col items-start justify-between gap-6 lg:flex-row lg:items-end">
			<div>
				<?php if ($compact): ?>
					<h2 id="<?php echo esc_attr($title_id); ?>" class="font-headline-lg text-headline-lg-mobile md:text-headline-lg"><?php echo esc_html(trim(mh_text($band['heading_1'] ?? '') . ' ' . mh_text($band['heading_2'] ?? ''))); ?></h2>
					<p class="mt-2 max-w-xl font-body-md text-body-md text-(color:--mh-tone-muted)"><?php echo esc_html(mh_text($band['text'] ?? '')); ?></p>
				<?php else: ?>
					<h2 id="<?php echo esc_attr($title_id); ?>" class="font-display-lg text-display-lg-mobile leading-[1.3] md:text-display-lg md:leading-[1.3]"><?php echo esc_html(mh_text($band['heading_1'] ?? '')); ?> <span class="block font-medium text-(color:--mh-tone-accent)"><?php echo esc_html(mh_text($band['heading_2'] ?? '')); ?></span></h2>
					<p class="mt-4 max-w-xl font-body-lg text-body-lg text-(color:--mh-tone-muted)"><?php echo esc_html(mh_text($band['text'] ?? '')); ?></p>
				<?php endif; ?>
			</div>
			<?php if ($args['has_form']): ?>
				<button type="button" aria-expanded="false" aria-controls="request-panel" data-request-open class="<?php echo esc_attr($button); ?>"><?php echo esc_html(mh_text($band['button_label'] ?? '')); ?></button>
			<?php else: ?>
				<a href="<?php echo esc_url(mh_band_url('request')); ?>" class="<?php echo esc_attr($button); ?>"><?php echo esc_html(mh_text($band['button_label'] ?? '')); ?></a>
			<?php endif; ?>
		</div>

		<?php if ($args['has_form']): ?>
			<?php get_template_part('template-parts/site/request-form'); ?>
		<?php endif; ?>

	</div>
</section>
