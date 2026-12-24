<?php
/**
 * Band: hero_index — a lean hero for the services page: a label, the headline, one line, and the index of the
 * service groups, which is the hero's picture. Each index row jumps to its group in the shelves band. No video.
 *
 * Two quiet bird marks drift beside the headline (.mh-flit); a bird takes the place of a row's number while the row
 * is pointed at or focused (src/css/bands/hero-index.css).
 *
 * $args: see inc/bands.php. Fields: label, headline, lead ({services}: the number of services, with its word),
 * index_label. The groups and their counts come from Site facts → Services and from the services themselves.
 */

if (!defined('ABSPATH')) {
	exit;
}

$band = $args['band'];
$title_id = $args['id'] . '-title';
$lead = str_replace('{services}', mh_services_count(count(mh_services())), mh_text($band['lead'] ?? ''));
$bird = '<svg class="mh-index__bird" viewBox="0 0 40 18" fill="currentColor"><use href="#mh-bird"/></svg>';
$n = 0;
?>
<section class="mh-band relative w-full overflow-hidden pt-10 pb-14 lg:pt-20 lg:pb-24" id="<?php echo esc_attr($args['id']); ?>" data-band="hero_index" data-tone="<?php echo esc_attr($args['tone']); ?>" aria-labelledby="<?php echo esc_attr($title_id); ?>">
	<div class="max-w-[1360px] mx-auto grid grid-cols-1 gap-10 px-4 md:px-8 lg:grid-cols-12 lg:items-end lg:gap-8">
		<div class="relative lg:col-span-5">
			<svg class="mh-flit pointer-events-none absolute end-2 top-0 w-7 text-brass/45 md:end-10 md:-top-9 md:w-9" style="--r:-12deg" viewBox="0 0 40 18" fill="currentColor" aria-hidden="true"><use href="#mh-bird"/></svg>
			<svg class="mh-flit pointer-events-none absolute -end-2 -bottom-10 hidden w-7 text-primary-container/35 md:block" style="--r:12deg;--d:-3.5s" viewBox="0 0 40 18" fill="currentColor" aria-hidden="true"><use href="#mh-bird"/></svg>
			<p class="mh-enter font-label-lg text-label-lg text-secondary"><?php echo esc_html(mh_text($band['label'] ?? '')); ?></p>
			<h1 id="<?php echo esc_attr($title_id); ?>" class="mh-enter mt-4 font-display-lg text-[2.75rem] font-bold tracking-[-0.02em] text-ink [--i:1] sm:text-[3.5rem] lg:mt-6 lg:text-[length:clamp(3rem,5vw,4.5rem)]"><?php echo esc_html(mh_text(!empty($band['headline']) ? $band['headline'] : get_the_title(get_queried_object_id()))); ?></h1>
			<p class="mh-enter mt-5 max-w-md font-body-lg text-body-lg text-on-surface-variant [--i:2]"><?php echo esc_html($lead); ?></p>
		</div>
		<nav class="mh-index lg:col-span-7" aria-label="<?php echo esc_attr(mh_text($band['index_label'] ?? '')); ?>">
			<?php foreach (mh_service_groups() as $group): ?>
				<?php
				$count = count(mh_services_in($group['key']));
				if (!$count) {
					continue;
				}
				$n++;
				?>
				<a class="mh-index__row mh-enter" style="--i:<?php echo (int) $n + 2; ?>" href="#g-<?php echo esc_attr($group['key']); ?>"><span class="mh-index__no" aria-hidden="true"><span class="mh-index__digits"><?php echo esc_html(sprintf('%02d', $n)); ?></span><?php echo $bird; // phpcs:ignore WordPress.Security.EscapeOutput ?></span><span class="mh-index__name"><?php echo esc_html($group['name']); ?></span><span class="mh-index__count"><?php echo esc_html(mh_services_count($count)); ?></span><span class="mh-index__go" aria-hidden="true">↓</span></a>
			<?php endforeach; ?>
		</nav>
	</div>
</section>
