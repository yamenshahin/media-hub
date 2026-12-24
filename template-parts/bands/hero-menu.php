<?php
/**
 * Band: hero_menu — an editorial pitch (7 columns) beside a numbered hairline "what do you need" menu (5), and
 * an authority line that closes the band. No video. From 1024px up the band fills the first screen
 * (.mh-hero-fit): the 7/5 row centres in the height and the authority line sits on the bottom edge.
 *
 * The menu sits directly on the band, so its edge is on the page line. The hovered / focused row lights up (flat
 * bird + emerald title); while the menu is idle the current row (data-current, kept by the script) stays lit.
 * Each row carries its turnaround and deliverable in data-*; the script shows them in the live line under the
 * menu. Hand-off: a row with a package opens the matching panel of the page's panels band (data-open-panel; on a
 * page without one it spotlights its package instead); a row without one opens the request form.
 *
 * $args: see inc/bands.php. Fields: headline, lead, button (link), menu_label, menu_hint,
 * rows[] (title, turnaround, outcome, services, price_text, request_type, request_note), facts[] (text).
 */

if (!defined('ABSPATH')) {
	exit;
}

$band = $args['band'];
$title_id = $args['id'] . '-title';
$button = $band['button'] ?? null;
$rows = array_values(array_filter((array) ($band['rows'] ?? []), static fn($row) => is_array($row) && !empty($row['title'])));
$facts = array_values(array_filter(array_column((array) ($band['facts'] ?? []), 'text')));
$panels_id = mh_band_id('panels');
$bird = '<svg class="mh-need-row__bird" viewBox="0 0 40 18" fill="currentColor" aria-hidden="true"><use href="#mh-bird"/></svg>';
?>
<section class="mh-band mh-hero-fit w-full overflow-x-clip py-12 lg:pt-[clamp(2rem,5svh,5rem)] lg:pb-[clamp(1.5rem,3.5svh,3rem)]" id="<?php echo esc_attr($args['id']); ?>"
	data-band="hero_menu" data-tone="<?php echo esc_attr($args['tone']); ?>" aria-labelledby="<?php echo esc_attr($title_id); ?>">
	<div class="max-w-[1360px] mx-auto px-4 md:px-8">
		<div class="grid grid-cols-1 items-start gap-10 lg:flex-1 lg:grid-cols-12 lg:items-center lg:gap-12">

			<div class="relative lg:col-span-7">
				<?php // Quiet negative-space bird marks. ?>
				<svg class="pointer-events-none absolute end-12 -top-5 hidden w-9 -rotate-12 text-brass/45 md:block" viewBox="0 0 40 18" fill="currentColor" aria-hidden="true"><use href="#mh-bird"/></svg>
				<svg class="pointer-events-none absolute end-2 bottom-2 hidden w-7 rotate-12 text-primary-container/35 md:block" viewBox="0 0 40 18" fill="currentColor" aria-hidden="true"><use href="#mh-bird"/></svg>

				<?php // leading-[1.68] at every width: with its vowel marks this headline's lines run into each other below a line height of 1.55 (see --text-display-xl-fluid). ?>
				<h1 class="mh-enter mb-6 lg:mb-[clamp(1rem,3svh,1.5rem)] font-display-xl text-display-xl-mobile leading-[1.68] text-balance text-ink md:text-display-lg lg:text-display-xl-fluid" id="<?php echo esc_attr($title_id); ?>">
					<?php echo esc_html(mh_text($band['headline'] ?? '')); ?>
				</h1>
				<p class="mh-enter mb-8 max-w-2xl [--i:1] font-body-lg text-body-lg text-on-surface-variant lg:mb-[clamp(1.25rem,4svh,2rem)] lg:text-body-xl">
					<?php echo esc_html(mh_text($band['lead'] ?? '')); ?>
				</p>
				<?php if (is_array($button) && !empty($button['title'])): ?>
					<div class="mh-enter flex flex-wrap items-center gap-x-6 gap-y-4 [--i:2]">
						<a class="inline-flex items-center justify-center bg-primary-container px-7 py-3.5 font-label-lg text-label-lg text-on-primary transition-colors hover:bg-primary" <?php echo mh_link_attrs($button); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
							<?php echo esc_html($button['title']); ?>
						</a>
					</div>
				<?php endif; ?>
			</div>

			<div class="mh-enter [--i:2] lg:col-span-5">
				<div class="mb-4 flex items-center justify-between gap-3">
					<span class="font-label-lg text-label-lg text-on-surface-variant"><?php echo esc_html(mh_text($band['menu_label'] ?? '')); ?></span>
					<span class="font-label-md text-label-md text-secondary"><?php echo esc_html(mh_text($band['menu_hint'] ?? '')); ?></span>
				</div>
				<nav class="mh-need-menu divide-y divide-ink/15 border-y border-ink/15" aria-label="<?php echo esc_attr(mh_text($band['menu_label'] ?? '')); ?>">
					<?php foreach ($rows as $i => $row): ?>
						<?php
						// A row stands for some services: it shows the lowest "from" among them, never a typed price.
						$services = array_values(array_filter((array) ($row['services'] ?? []), 'is_string'));
						$lowest = mh_services_from($services);
						if ($lowest !== null && $panels_id !== '') {
							$link = 'href="#' . esc_attr($panels_id) . '" data-open-panel="' . ($i + 1) . '"';
						} elseif ($lowest !== null) {
							$link = mh_services_link($services);
						} else {
							$link = mh_action_attrs(['action' => 'request', 'request_type' => $row['request_type'] ?? '', 'request_note' => $row['request_note'] ?? '']);
						}
						?>
						<a class="mh-need-row" <?php echo $link; // phpcs:ignore WordPress.Security.EscapeOutput ?> data-row="<?php echo esc_attr(sprintf('%02d', $i + 1)); ?>" data-current="<?php echo $i === 0 ? 'true' : 'false'; ?>"
							data-turnaround="<?php echo esc_attr(mh_text($row['turnaround'] ?? '')); ?>" data-outcome="<?php echo esc_attr(mh_text($row['outcome'] ?? '')); ?>">
							<span class="flex min-w-0 items-center gap-3">
								<?php echo $bird; // phpcs:ignore WordPress.Security.EscapeOutput ?>
								<span class="mh-need-row__title font-title-md text-title-md"><span class="tabular-nums"><?php echo esc_html(sprintf('%02d', $i + 1)); ?></span> <?php echo esc_html(mh_text($row['title'])); ?></span>
							</span>
							<?php if ($lowest !== null): ?>
								<?php /* translators: %s: price with currency */ ?>
								<span class="mh-need-row__price shrink-0 font-label-lg text-label-lg tabular-nums"><?php echo esc_html(sprintf(__('From %s', 'media-hub'), mh_price($lowest))); ?></span>
							<?php else: ?>
								<span class="mh-need-row__price shrink-0 font-label-lg text-label-lg"><?php echo esc_html(mh_text($row['price_text'] ?? '')); ?></span>
							<?php endif; ?>
						</a>
					<?php endforeach; ?>
				</nav>
				<?php // Live outcome + turnaround of the current row (filled from the row's data-*). ?>
				<?php if ($rows): ?>
					<p class="mt-4 flex min-h-11 items-center gap-2.5 font-body-sm text-body-sm text-on-surface-variant xl:min-h-6" aria-live="polite">
						<span class="shrink-0 font-label-lg text-label-lg text-primary-container tabular-nums" data-need-turnaround><?php echo esc_html(mh_text($rows[0]['turnaround'] ?? '')); ?></span>
						<span class="min-w-0" data-need-outcome><?php echo esc_html(mh_text($rows[0]['outcome'] ?? '')); ?></span>
					</p>
				<?php endif; ?>
			</div>

		</div>

		<?php // Authority line: plain text, no rule. From 1024px up it sits on the band's bottom edge. ?>
		<?php if ($facts): ?>
			<div class="mh-enter mt-12 flex flex-wrap items-center justify-between gap-x-6 gap-y-3 [--i:3] font-label-lg text-label-lg text-on-surface-variant lg:mt-[clamp(1.5rem,4svh,3rem)]">
				<?php foreach ($facts as $i => $fact): ?>
					<?php if ($i > 0): ?>
						<span class="hidden text-outline-variant md:inline" aria-hidden="true">·</span>
					<?php endif; ?>
					<div class="tabular-nums"><?php echo esc_html(mh_text($fact)); ?></div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
</section>
