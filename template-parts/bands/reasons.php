<?php
/**
 * Band: reasons — why here: numbered reasons set large, beside a pinned column with the band's title.
 *
 * $args: see inc/bands.php. Fields: service (reasons: title, text), words (reasons_heading).
 */

if (!defined('ABSPATH')) {
	exit;
}

$service = $args['band']['service'];
$words = (array) ($args['band']['words'] ?? []);
$title_id = $args['id'] . '-title';
?>
<section class="w-full bg-sand py-14 lg:py-28" id="<?php echo esc_attr($args['id']); ?>" data-band="reasons" aria-labelledby="<?php echo esc_attr($title_id); ?>">
	<div class="max-w-[1360px] mx-auto grid grid-cols-1 gap-12 px-4 md:px-8 lg:grid-cols-12 lg:gap-8">
		<div class="lg:col-span-4">
			<div class="lg:sticky lg:top-28">
				<h2 id="<?php echo esc_attr($title_id); ?>" class="font-headline-lg text-headline-lg-mobile text-ink md:text-headline-lg lg:text-display-lg"><?php echo esc_html(mh_text($words['reasons_heading'] ?? '')); ?></h2>
			</div>
		</div>

		<div class="lg:col-span-8">
			<ol class="grid gap-10 lg:gap-14">
				<?php foreach ($service['reasons'] as $i => $reason): ?>
					<li class="mh-reason grid grid-cols-[2.75rem_minmax(0,1fr)] gap-x-4 lg:grid-cols-[3.25rem_minmax(0,1fr)] lg:gap-x-6">
						<span class="pt-1.5 font-display-lg text-[1.125rem] font-bold text-brass tabular-nums lg:pt-3" aria-hidden="true"><?php echo esc_html(sprintf('%02d', $i + 1)); ?></span>
						<div>
							<h3 class="font-headline-md text-headline-sm text-ink md:text-headline-md lg:text-headline-lg"><?php echo esc_html(mh_service_text($reason['title'], $service)); ?></h3>
							<p class="mt-3 max-w-xl font-body-lg text-body-lg text-on-surface-variant"><?php echo esc_html(mh_service_text($reason['text'] ?? '', $service)); ?></p>
						</div>
					</li>
				<?php endforeach; ?>
			</ol>
		</div>
	</div>
</section>
