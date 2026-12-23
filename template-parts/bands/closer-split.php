<?php
/**
 * Band: closer_split — the two-pane closer (shop · book a consultation) and the page's quick-request sheet.
 *
 * Conversion closer (.mh-split --75): the panes rest at 7:5 from 1024px and the hovered / focused one widens a
 * little without re-wrapping its copy (the padding sits on the inner wrapper so the panes themselves split
 * exactly 7:5). The sheet under it opens from the consultation button and from every link to this band; such a
 * hand-off lands on the sheet itself, so the whole form is on screen.
 *
 * Two looks: "compact" (smaller titles; no space above, made to sit right under a "compact" experts band, with
 * which it shares one block of the page) and "large" (the shop pane carries the band's heading; the band has its
 * own space above and below).
 *
 * $args: see inc/bands.php. Fields: look, shop (title, text, button (link)), request (title, text, button_label).
 */

if (!defined('ABSPATH')) {
	exit;
}

$band = $args['band'];
$title_id = $args['id'] . '-title';
$large = ($band['look'] ?? '') === 'large';
$shop = (array) ($band['shop'] ?? []);
$request = (array) ($band['request'] ?? []);
$button = $shop['button'] ?? null;
$cta = 'inline-flex items-center gap-2 self-start px-7 py-3.5 font-label-lg text-label-lg whitespace-nowrap transition-colors';
$request_cta = $cta . ' bg-ink text-surface hover:bg-primary-container aria-expanded:bg-primary-container';
?>
<section class="mh-band w-full <?php echo $large ? 'pt-8 pb-14 lg:pt-12 lg:pb-24' : 'pb-14 lg:pb-24'; ?>" id="<?php echo esc_attr($args['id']); ?>" data-band="closer_split" data-tone="<?php echo esc_attr($args['tone']); ?>" aria-labelledby="<?php echo esc_attr($title_id); ?>"<?php echo $args['is_last'] ? ' data-spy="early"' : ''; ?>>
	<div class="max-w-[1360px] mx-auto px-4 md:px-8">

		<div class="mh-split mh-split--75 overflow-hidden">
			<div class="mh-split__pane flex flex-col bg-primary-container text-on-primary">
				<div class="flex flex-1 flex-col justify-between gap-8 p-8 sm:p-12">
					<div class="mh-split__inner">
						<?php if ($large): ?>
							<h2 class="mb-4 font-headline-lg text-headline-lg-mobile md:text-headline-lg" id="<?php echo esc_attr($title_id); ?>"><?php echo esc_html(mh_text($shop['title'] ?? '')); ?></h2>
							<p class="font-body-lg text-body-lg text-on-primary/90"><?php echo esc_html(mh_text($shop['text'] ?? '')); ?></p>
						<?php else: ?>
							<h3 class="mb-3 font-headline-md text-headline-md" id="<?php echo esc_attr($title_id); ?>"><?php echo esc_html(mh_text($shop['title'] ?? '')); ?></h3>
							<p class="font-body-md text-body-md text-on-primary/90"><?php echo esc_html(mh_text($shop['text'] ?? '')); ?></p>
						<?php endif; ?>
					</div>
					<?php if (is_array($button) && !empty($button['title'])): ?>
						<a class="<?php echo esc_attr($cta); ?> bg-surface-container-lowest text-primary-container hover:bg-primary-fixed" <?php echo mh_link_attrs($button); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
							<?php if ($large): ?>
								<span><?php echo esc_html($button['title']); ?></span>
								<span aria-hidden="true"><?php echo esc_html(mh_arrow()); ?></span>
							<?php else: ?>
								<?php echo esc_html($button['title']); ?>
							<?php endif; ?>
						</a>
					<?php endif; ?>
				</div>
			</div>
			<div class="mh-split__pane flex flex-col bg-(--mh-tone-inset) text-ink">
				<div class="flex flex-1 flex-col justify-between gap-8 p-8 sm:p-12">
					<div class="mh-split__inner">
						<h3 class="<?php echo $large ? 'mb-4' : 'mb-3'; ?> font-headline-md text-headline-md"><?php echo esc_html(mh_text($request['title'] ?? '')); ?></h3>
						<p class="font-body-md text-body-md text-on-surface-variant"><?php echo esc_html(mh_text($request['text'] ?? '')); ?></p>
					</div>
					<?php if ($args['has_form']): ?>
						<button class="<?php echo esc_attr($request_cta); ?>" type="button" aria-expanded="false" aria-controls="request-panel" data-request-open><?php echo esc_html(mh_text($request['button_label'] ?? '')); ?></button>
					<?php else: ?>
						<a class="<?php echo esc_attr($request_cta); ?>" href="<?php echo esc_url(mh_band_url('request')); ?>"><?php echo esc_html(mh_text($request['button_label'] ?? '')); ?></a>
					<?php endif; ?>
				</div>
			</div>
		</div>

		<?php if ($args['has_form']): ?>
			<?php get_template_part('template-parts/site/request-form', null, ['variant' => 'boxed', 'sheet_class' => 'mt-5 bg-surface-container-lowest p-6 text-ink sm:p-10', 'scroll' => 'panel']); ?>
		<?php endif; ?>

	</div>
</section>
