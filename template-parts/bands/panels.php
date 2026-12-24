<?php
/**
 * Band: panels — a row of up to four flat colour panels, calm until touched.
 *
 * Shared panel row (.mh-acc / .mh-panel) with data-calm-rest: on desktop all panels rest closed at equal widths,
 * showing number, title and starting price; the one that is hovered, focused or clicked widens to show its 16:9
 * frame, its copy, the price and one link, and the row returns to rest when the pointer leaves. Below 1024px the
 * panels stack: a tap opens one, a second tap folds it. The frames are reel slots that play only while their
 * panel is open. The first panel alone carries a faint moving backdrop at rest, and its frame plays that same
 * clip at full strength. Each link spotlights its package (data-pkg-spot).
 *
 * Two looks: "text" (a paragraph in each panel, a plain link) and "checks" (three check lines beside the frame,
 * a button). With "checks" the intro, when there is one, sits beside the heading.
 *
 * $args: see inc/bands.php. Fields: look, heading, intro, link_label, link_label_extra,
 * panels[] (title, text, checks[] (text), reel, package). Panel colours belong to the design and repeat in order.
 */

if (!defined('ABSPATH')) {
	exit;
}

$band = $args['band'];
$id = $args['id'];
$title_id = $id . '-title';
$checks_look = ($band['look'] ?? '') === 'checks';
$intro = mh_text($band['intro'] ?? '');
$panels = array_values(array_filter((array) ($band['panels'] ?? []), static fn($panel) => is_array($panel) && !empty($panel['title'])));
if (!$panels) {
	return;
}
$heading = 'font-headline-lg text-headline-lg-mobile text-ink md:text-headline-lg';

// Per panel, in order: the panel's colours, how faint its number is, the ground of its frame, the colour of its
// check marks and the look of its button ("checks" look).
$styles = [
	['isolate bg-primary-container text-on-primary', 'opacity-60', 'bg-primary', 'text-primary-fixed', 'bg-surface-container-lowest text-primary-container hover:bg-primary-fixed'],
	['bg-mustard text-ink', 'opacity-50', 'bg-stone', 'text-primary-container', 'bg-ink text-surface hover:bg-primary-container'],
	['bg-forest text-on-tertiary', 'opacity-50', 'bg-tertiary', 'text-primary-fixed', 'bg-surface-container-lowest text-forest hover:bg-primary-fixed'],
	['bg-stone text-ink', 'opacity-50', 'bg-mustard', 'text-primary-container', 'bg-ink text-surface hover:bg-primary-container'],
];
?>
<section class="mh-band w-full py-14 lg:py-24" id="<?php echo esc_attr($id); ?>" data-band="panels" data-tone="<?php echo esc_attr($args['tone']); ?>" aria-labelledby="<?php echo esc_attr($title_id); ?>" data-mh-inview>
	<div class="max-w-[1360px] mx-auto px-4 md:px-8">

		<?php if (!$checks_look): ?>
			<div class="mb-10">
				<h2 id="<?php echo esc_attr($title_id); ?>" class="<?php echo esc_attr($heading); ?>"><?php echo esc_html(mh_text($band['heading'] ?? '')); ?></h2>
				<?php if ($intro !== ''): ?>
					<p class="mt-2 max-w-xl font-body-md text-body-md text-on-surface-variant"><?php echo esc_html($intro); ?></p>
				<?php endif; ?>
			</div>
		<?php elseif ($intro !== ''): ?>
			<div class="mb-8 flex flex-col justify-between gap-4 md:flex-row md:items-end">
				<div>
					<h2 class="<?php echo esc_attr($heading); ?>" id="<?php echo esc_attr($title_id); ?>"><?php echo esc_html(mh_text($band['heading'] ?? '')); ?></h2>
				</div>
				<p class="max-w-md font-body-md text-body-md text-on-surface-variant"><?php echo esc_html($intro); ?></p>
			</div>
		<?php else: ?>
			<h2 class="mb-8 <?php echo esc_attr($heading); ?>" id="<?php echo esc_attr($title_id); ?>">
				<?php echo esc_html(mh_text($band['heading'] ?? '')); ?>
			</h2>
		<?php endif; ?>

		<div class="mh-acc" data-calm-rest="true">
			<?php foreach ($panels as $i => $panel): ?>
				<?php
				[$colours, $faint, $ground, $check, $button] = $styles[$i % count($styles)];
				$body_id = $id . '-panel-' . ($i + 1);
				// The panel stands for some services: it shows the lowest "from" among them, never a typed price.
				$services = array_values(array_filter((array) ($panel['services'] ?? []), 'is_string'));
				$lowest = mh_services_from($services);
				/* translators: %s: price with currency */
				$from = $lowest !== null ? sprintf(__('From %s', 'media-hub'), mh_price($lowest)) : '';
				$link = $lowest !== null ? mh_services_link($services) : '';
				$lines = array_values(array_filter(array_column((array) ($panel['checks'] ?? []), 'text')));
				?>
				<article class="mh-panel <?php echo esc_attr($colours); ?>" data-panel="<?php echo (int) $i + 1; ?>" data-open="false">
					<?php if ($i === 0): ?>
						<?php // Resting visual: the only panel that breathes before it is touched (a reel slot). ?>
						<?php mh_reel($panel['reel'] ?? [], ['class' => 'pointer-events-none absolute inset-0 -z-10 overflow-hidden opacity-25', 'decorative' => true, 'attrs' => ['aria-hidden' => 'true']]); ?>
					<?php endif; ?>
					<?php if ($checks_look): ?>
						<div class="flex items-center justify-between gap-3">
							<span class="font-title-md text-title-md tabular-nums <?php echo esc_attr($faint); ?>"><?php echo esc_html(sprintf('%02d', $i + 1)); ?></span>
						</div>
					<?php else: ?>
						<span class="font-title-md text-title-md tabular-nums <?php echo esc_attr($faint); ?>"><?php echo esc_html(sprintf('%02d', $i + 1)); ?></span>
					<?php endif; ?>
					<h3 class="mt-3 pb-4 font-title-lg text-title-md xl:text-title-lg">
						<button class="accordion-trigger mh-panel__title" type="button" aria-expanded="false" aria-controls="<?php echo esc_attr($body_id); ?>"><?php echo esc_html(mh_text($panel['title'])); ?></button>
					</h3>
					<div class="mh-panel__collapse">
						<div class="mh-panel__clip">
							<?php if ($checks_look): ?>
								<div class="mh-panel__body grid grid-cols-1 items-center gap-4 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2" id="<?php echo esc_attr($body_id); ?>">
									<?php mh_reel($panel['reel'] ?? [], ['class' => 'relative aspect-video overflow-hidden ' . $ground]); ?>
									<ul class="space-y-2.5 font-body-sm text-body-sm">
										<?php foreach ($lines as $line): ?>
											<li class="flex items-start gap-2"><?php echo mh_icon('check_circle', 'mt-0.5 size-[18px] shrink-0 ' . $check); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html(mh_text($line)); ?></span></li>
										<?php endforeach; ?>
									</ul>
								</div>
							<?php else: ?>
								<div class="mh-panel__body flex flex-col gap-4" id="<?php echo esc_attr($body_id); ?>">
									<?php mh_reel($panel['reel'] ?? [], ['class' => 'relative aspect-video overflow-hidden ' . $ground]); ?>
									<p class="font-body-md text-body-md"><?php echo esc_html(mh_text($panel['text'] ?? '')); ?></p>
								</div>
							<?php endif; ?>
						</div>
					</div>
					<?php if ($lowest !== null): ?>
						<div class="mt-auto pt-4">
							<div class="mh-panel__foot">
								<div class="mh-panel__foot-row mh-panel__foot-row--closed">
									<span class="font-label-lg text-label-lg tabular-nums"><?php echo esc_html($from); ?></span>
									<?php if ($checks_look): ?>
										<span class="font-label-lg text-label-lg" aria-hidden="true"><?php echo esc_html(mh_arrow_out()); ?></span>
									<?php endif; ?>
								</div>
								<div class="mh-panel__foot-row mh-panel__foot-row--open">
									<?php if ($checks_look): ?>
										<span class="font-title-md text-title-md tabular-nums max-[22.5rem]:text-label-lg"><span class="max-sm:hidden"><?php echo esc_html(_x('Starts', 'before "from <price>"', 'media-hub')); ?> </span><?php echo esc_html($from); ?></span>
										<a class="inline-flex items-center gap-1.5 px-3 py-2 sm:px-4 font-label-lg text-label-lg transition-colors <?php echo esc_attr($button); ?>" <?php echo $link; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
											<span><?php echo esc_html(mh_text($band['link_label'] ?? '')); ?><?php if (!empty($band['link_label_extra'])): ?><span class="max-sm:hidden"> <?php echo esc_html(mh_text($band['link_label_extra'])); ?></span><?php endif; ?></span>
											<span<?php echo empty($band['link_label_extra']) ? ' class="max-[22.5rem]:hidden"' : ''; ?> aria-hidden="true"><?php echo esc_html(mh_arrow_out()); ?></span>
										</a>
									<?php else: ?>
										<span class="font-title-md text-title-md tabular-nums"><?php echo esc_html($from); ?></span>
										<a class="inline-flex items-center gap-1.5 font-label-lg text-label-lg underline-offset-4 hover:underline" <?php echo $link; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
											<span><?php echo esc_html(mh_text($band['link_label'] ?? '')); ?></span>
											<span aria-hidden="true"><?php echo esc_html(mh_arrow()); ?></span>
										</a>
									<?php endif; ?>
								</div>
							</div>
						</div>
					<?php endif; ?>
				</article>
			<?php endforeach; ?>
		</div>

	</div>
</section>
