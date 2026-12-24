<?php
/**
 * Band: cases — one featured case study (narrative beside a wide picture) and two stories under it (7 / 5).
 *
 * Every picture is a clean frame that zooms slightly while its story is hovered or focused. The feature hands
 * off through its text link (it prefills the request form); in the pair the picture itself is the link: it
 * prefills the request form or spotlights a package. Titles sit beside or under the picture, never on it.
 *
 * Two looks: "text_first" (the feature's narrative, then its picture; the two stories carry a title and a short line)
 * and "picture_first" (picture, then narrative; the two stories carry a larger title only).
 *
 * $args: see inc/bands.php. Fields: look, heading, feature (case, result_label, link_label, request_note),
 * pair[2] (case, label, action, package, request_note, band, show_result). Titles, summaries, results and pictures
 * come from the case studies. A feature without a result has no result box; a story alone under the feature takes
 * the full width; with show_result a story prints its result under its line (a service page's own cases).
 */

if (!defined('ABSPATH')) {
	exit;
}

$band = $args['band'];
$title_id = $args['id'] . '-title';
$picture_first = ($band['look'] ?? '') === 'picture_first';
$feature = (array) ($band['feature'] ?? []);
$lead = mh_case($feature['case'] ?? 0);
$pair = array_values(array_filter((array) ($band['pair'] ?? []), 'is_array'));
$heading = 'font-headline-lg text-headline-lg-mobile text-ink md:text-headline-lg';
$zoom = 'absolute inset-0 size-full object-cover transition-transform duration-700 ease-out group-hover/stage:scale-105 group-focus-within/stage:scale-105';
$zoom_flow = 'size-full object-cover transition-transform duration-700 ease-out group-hover/stage:scale-105 group-focus-within/stage:scale-105';
$cols = count($pair) === 1 ? ['lg:col-span-12'] : ['lg:col-span-7', 'lg:col-span-5'];
?>
<section class="mh-band w-full py-14 lg:py-24" id="<?php echo esc_attr($args['id']); ?>" data-band="cases" data-tone="<?php echo esc_attr($args['tone']); ?>" aria-labelledby="<?php echo esc_attr($title_id); ?>">
	<div class="max-w-[1360px] mx-auto px-4 md:px-8">

		<?php if ($picture_first): ?>
			<div class="mb-10">
				<h2 class="<?php echo esc_attr($heading); ?>" id="<?php echo esc_attr($title_id); ?>"><?php echo esc_html(mh_text($band['heading'] ?? '')); ?></h2>
			</div>
		<?php else: ?>
			<h2 class="mb-10 <?php echo esc_attr($heading); ?>" id="<?php echo esc_attr($title_id); ?>">
				<?php echo esc_html(mh_text($band['heading'] ?? '')); ?>
			</h2>
		<?php endif; ?>

		<?php if ($lead): ?>
			<?php
			$link = mh_action_attrs(['action' => 'request', 'request_note' => $feature['request_note'] ?? '']);
			ob_start();
			?>
			<div class="relative min-h-[300px] overflow-hidden bg-surface-container lg:col-span-7">
				<?php mh_picture($lead['image'], ['class' => $zoom, 'alt' => $lead['image_alt']]); ?>
			</div>
			<?php $stage = ob_get_clean(); ?>
			<article class="group/stage <?php echo $pair ? 'mb-8 ' : ''; ?>grid grid-cols-1 overflow-hidden bg-surface-container-lowest lg:grid-cols-12">
				<?php if ($picture_first): ?>
					<?php echo $stage; // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<div class="flex flex-col justify-between gap-6 p-8 md:p-10 lg:col-span-5">
						<div>
							<h3 class="mb-3 font-headline-md text-headline-md text-ink"><?php echo esc_html($lead['title']); ?></h3>
							<p class="mb-5 font-body-md text-body-md text-on-surface-variant"><?php echo esc_html(mh_text($lead['summary'])); ?></p>
							<div class="bg-sand p-4">
								<span class="block font-label-md text-label-md text-on-surface-variant"><?php echo esc_html(mh_text($feature['result_label'] ?? '')); ?></span>
								<span class="font-title-lg text-title-lg text-primary-container tabular-nums"><?php echo esc_html(mh_text($lead['result'])); ?></span>
							</div>
						</div>
						<div class="pt-6">
							<a class="inline-flex items-center gap-2 font-label-lg text-label-lg text-primary-container transition-colors hover:text-primary" <?php echo $link; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
								<span><?php echo esc_html(mh_text($feature['link_label'] ?? '')); ?></span>
								<span aria-hidden="true"><?php echo esc_html(mh_arrow()); ?></span>
							</a>
						</div>
					</div>
				<?php else: ?>
					<div class="flex flex-col justify-between p-8 md:p-10 lg:col-span-5">
						<div>
							<h3 class="mb-4 font-headline-md text-headline-md text-ink"><?php echo esc_html($lead['title']); ?></h3>
							<p class="mb-6 font-body-md text-body-md text-on-surface-variant">
								<?php echo esc_html(mh_text($lead['summary'])); ?>
							</p>
							<?php if ($lead['result'] !== ''): ?>
								<div class="mb-6 bg-sand p-4">
									<span class="block font-label-md text-label-md text-on-surface-variant"><?php echo esc_html(mh_text($feature['result_label'] ?? '')); ?></span>
									<span class="font-title-lg text-title-lg text-primary-container tabular-nums"><?php echo esc_html(mh_text($lead['result'])); ?></span>
								</div>
							<?php endif; ?>
						</div>
						<a class="inline-flex items-center gap-2 self-start font-label-lg text-label-lg text-primary-container hover:text-primary" <?php echo $link; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
							<span><?php echo esc_html(mh_text($feature['link_label'] ?? '')); ?></span>
							<span aria-hidden="true"><?php echo esc_html(mh_arrow()); ?></span>
						</a>
					</div>
					<?php echo $stage; // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php endif; ?>
			</article>
		<?php endif; ?>

		<?php if ($pair): ?>
			<div class="grid grid-cols-1 gap-8 lg:grid-cols-12">
				<?php foreach ($pair as $i => $row): ?>
					<?php
					$case = mh_case($row['case'] ?? 0);
					if (!$case) {
						continue;
					}
					$wide = $i % 2 === 0;
					$col = $cols[$i % count($cols)];
					$link = mh_action_attrs($row) . ' aria-label="' . esc_attr(mh_text(!empty($row['label']) ? $row['label'] : $case['title'])) . '"';
					?>
					<?php if ($picture_first): ?>
						<?php // Picture above at its own ratio (the narrow one fills its card from 1024px up), a title under it. ?>
						<article class="<?php echo $wide ? '' : 'flex flex-col '; ?>overflow-hidden bg-surface-container-lowest <?php echo esc_attr($col); ?>">
							<a class="group/stage relative block <?php echo $wide ? 'aspect-video' : 'aspect-[4/3]'; ?> overflow-hidden bg-surface-container focus-visible:-outline-offset-4<?php echo $wide ? '' : ' lg:aspect-auto lg:flex-1'; ?>" <?php echo $link; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
								<?php mh_picture($case['image'], ['class' => $zoom_flow . ($wide ? '' : ' lg:absolute lg:inset-0')]); ?>
							</a>
							<div class="p-6 md:p-8">
								<h3 class="font-headline-sm text-headline-sm text-ink"><?php echo esc_html($case['title']); ?></h3>
							</div>
						</article>
					<?php else: ?>
						<article class="flex flex-col bg-surface-container-lowest <?php echo esc_attr($col); ?>">
							<a class="group/stage relative block min-h-[280px] flex-1 overflow-hidden bg-surface-container focus-visible:-outline-offset-4" <?php echo $link; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
								<?php mh_picture($case['image'], ['class' => $zoom, 'alt' => $case['image_alt']]); ?>
							</a>
							<div class="p-6">
								<h3 class="font-title-lg text-title-lg text-ink"><?php echo esc_html($case['title']); ?></h3>
								<p class="font-body-sm text-body-sm text-on-surface-variant"><?php echo esc_html(mh_text($case['tagline'])); ?></p>
								<?php if (!empty($row['show_result']) && $case['result'] !== ''): ?>
									<p class="mt-3 font-title-md text-title-md text-primary-container tabular-nums"><?php echo esc_html(mh_text($case['result'])); ?></p>
								<?php endif; ?>
							</div>
						</article>
					<?php endif; ?>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

	</div>
</section>
