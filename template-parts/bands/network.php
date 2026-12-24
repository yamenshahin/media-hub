<?php
/**
 * Band: network — a pitch beside the platform rows, on deep forest over an ambient reel. The rows are the
 * platforms entered under Site facts. The band keeps its own colours (a video backdrop), so it has no tone option.
 *
 * Hover / focus / tap makes a row active (data-active): its booking link slides in and the spotlight moves behind
 * it (data-spot-shift = 0–1 across the row, data-spot-hue = degrees of tint; both belong to the design and repeat
 * in the order below). [data-network-console] is the full-width layer the script measures the spotlight against.
 *
 * Two looks: "rows" (plain rows, one booking label) and "console" (a readout on the pitch column names the row
 * under the spotlight, and each booking label carries the platform's "from" price; a highlighted platform gets a
 * gold label).
 *
 * $args: see inc/bands.php. Fields: look, heading, text, video, spot_label, pill_label.
 */

if (!defined('ABSPATH')) {
	exit;
}

$band = $args['band'];
$title_id = $args['id'] . '-title';
$console = ($band['look'] ?? '') === 'console';
$platforms = mh_platforms();
$video = !empty($band['video']) ? wp_get_attachment_url((int) $band['video']) : '';
$pill_label = mh_text($band['pill_label'] ?? '');
$shifts = ['0.3', '0.55', '0.4', '0.65', '0.35', '0.6', '0.45'];
$hues = ['0', '-22', '26', '-34', '14', '38', '-40'];
$first = $platforms[0] ?? ['name' => '', 'audience' => ''];
?>
<section class="relative w-full overflow-hidden bg-forest text-on-tertiary" id="<?php echo esc_attr($args['id']); ?>" data-band="network" aria-labelledby="<?php echo esc_attr($title_id); ?>">
	<div class="relative py-16 lg:py-24" data-network-console>
		<?php // Ambient reel slot (mounts only once videos are enabled) + the spotlight behind the active row. ?>
		<div class="pointer-events-none absolute inset-0"<?php if ($video): ?> data-video-src="<?php echo esc_url($video); ?>"<?php endif; ?> data-video-style="ambient"></div>
		<div class="mh-spotlight" aria-hidden="true"></div>

		<div class="relative max-w-[1360px] mx-auto px-4 md:px-8 grid grid-cols-1 <?php echo $console ? 'items-center' : 'items-start'; ?> gap-10 lg:grid-cols-12 lg:gap-12">
			<div class="lg:col-span-5">
				<?php if ($console): ?>
					<h2 class="mb-4 font-headline-lg text-headline-lg-mobile md:text-headline-lg" id="<?php echo esc_attr($title_id); ?>"><?php echo esc_html(mh_text($band['heading'] ?? '')); ?></h2>
					<p class="mb-6 font-body-lg text-body-lg text-on-tertiary/85">
						<?php echo esc_html(mh_text($band['text'] ?? '')); ?>
					</p>
					<div class="flex items-center gap-3 bg-on-tertiary/5 p-3" aria-live="polite">
						<span class="flex size-10 shrink-0 items-center justify-center bg-primary-container">
							<?php echo mh_bird('h-3 w-auto text-secondary-fixed'); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						</span>
						<div class="min-w-0 overflow-hidden">
							<p class="font-label-sm text-label-sm text-primary-fixed"><?php echo esc_html(mh_text($band['spot_label'] ?? '')); ?></p>
							<p class="font-title-md text-title-md"><span class="inline-block" data-network-spot-name><?php echo esc_html($first['name']); ?></span></p>
							<p class="font-label-md text-label-md text-on-tertiary/70"><span class="inline-block" data-network-spot-audience><?php echo esc_html(mh_text($first['audience'])); ?></span></p>
						</div>
					</div>
				<?php else: ?>
					<h2 id="<?php echo esc_attr($title_id); ?>" class="font-headline-lg text-headline-lg-mobile md:text-headline-lg"><?php echo esc_html(mh_text($band['heading'] ?? '')); ?></h2>
					<p class="mt-4 max-w-md font-body-lg text-body-lg text-on-tertiary/85"><?php echo esc_html(mh_text($band['text'] ?? '')); ?></p>
				<?php endif; ?>
			</div>

			<div class="divide-y border-y <?php echo $console ? 'divide-on-tertiary/20 border-on-tertiary/20' : 'divide-on-tertiary/15 border-on-tertiary/15'; ?> lg:col-span-7">
				<?php foreach ($platforms as $i => $platform): ?>
					<?php // The row leads to the page's packages band and lights the card of its platform's service, when the page has one. ?>
					<?php $link = mh_services_link($platform['service'] !== '' ? [$platform['service']] : []); ?>
					<div class="mh-row flex flex-wrap items-center justify-between gap-x-4 gap-y-2 <?php echo $console ? 'px-2 py-3.5' : 'px-3 py-4'; ?>" data-active="<?php echo $i === 0 ? 'true' : 'false'; ?>"
						data-spot-shift="<?php echo esc_attr($shifts[$i % count($shifts)]); ?>" data-spot-hue="<?php echo esc_attr($hues[$i % count($hues)]); ?>">
						<div class="flex min-w-0 flex-col gap-0.5">
							<span class="font-title-md text-title-md" data-row-name><?php echo esc_html($platform['name']); ?></span>
							<span class="font-label-md text-label-md text-on-tertiary/60 tabular-nums" data-row-audience><?php echo esc_html(mh_text($platform['audience'])); ?></span>
						</div>
						<?php if ($console): ?>
							<?php
							/* translators: 1: booking label, 2: price with currency */
							$label = $platform['from'] !== null ? sprintf(__('%1$s from %2$s', 'media-hub'), $pill_label, mh_price($platform['from'])) : $pill_label;
							$pill = $platform['featured'] ? 'bg-secondary-fixed text-on-secondary-fixed hover:bg-secondary-fixed-dim' : 'bg-primary-container text-on-primary hover:bg-primary';
							?>
							<div class="flex items-center gap-3">
								<a class="mh-row__pill px-3.5 py-1.5 font-label-md text-label-md whitespace-nowrap tabular-nums <?php echo esc_attr($pill); ?>" <?php echo $link; // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php echo esc_html($label); ?></a>
								<span aria-hidden="true"><?php echo esc_html(mh_arrow_out()); ?></span>
							</div>
						<?php else: ?>
							<a class="mh-row__pill inline-flex items-center gap-1.5 bg-primary-container px-4 py-2 font-label-md text-label-md whitespace-nowrap text-on-primary hover:bg-primary" <?php echo $link; // phpcs:ignore WordPress.Security.EscapeOutput ?>><span><?php echo esc_html($pill_label); ?></span><span aria-hidden="true"><?php echo esc_html(mh_arrow()); ?></span></a>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</div>
</section>
