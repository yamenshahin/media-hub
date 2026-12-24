<?php
/**
 * Band: shelves — every service, by group. One block per group (.mh-shelf), each in its group's own tone: a pinned
 * column with the group's number, name, line, how many services it holds and its lowest price (and a reel from
 * 1024px up) beside the group's services as a price list. Every row is one link to that service's page, with its
 * name, the first sentence of its line, what it holds and its "from" price. Rows, not boxes.
 *
 * A bar of the groups is pinned under the header for as long as the groups are on screen; the script marks the group
 * being read (assets/js/site.js, "Group bar"). Each group's block has the ID g-<group key>, which is where the index
 * of the hero and a service page's path lead.
 *
 * Nothing is typed here: the groups come from Site facts → Services, the rows from the services themselves, so the
 * list can never show something a service page does not have. A group without services is left out.
 *
 * $args: see inc/bands.php. Fields: label (the bar's name for screen readers).
 */

if (!defined('ABSPATH')) {
	exit;
}

$band = $args['band'];
$currency = mh_site('currency');
$tones = ['sand' => 'bg-sand text-ink', 'canvas' => 'bg-canvas text-ink', 'forest' => 'bg-forest text-on-tertiary', 'mustard' => 'bg-mustard text-ink'];
$shelves = [];
foreach (mh_service_groups() as $group) {
	$services = mh_services_in($group['key']);
	if ($services) {
		$shelves[] = $group + ['services' => $services];
	}
}
if (!$shelves) {
	return;
}
?>
<div class="mh-store" id="<?php echo esc_attr($args['id']); ?>" data-band="shelves">
	<nav class="mh-groupbar" aria-label="<?php echo esc_attr(mh_text($band['label'] ?? '')); ?>" data-groupbar>
		<div class="mh-groupbar__track max-w-[1360px] mx-auto px-4 md:px-8" data-groupbar-track>
			<?php foreach ($shelves as $i => $shelf): ?>
				<a class="mh-groupbar__link" href="#g-<?php echo esc_attr($shelf['key']); ?>"><span class="mh-groupbar__no" aria-hidden="true"><?php echo esc_html(sprintf('%02d', $i + 1)); ?></span><?php echo esc_html($shelf['name']); ?></a>
			<?php endforeach; ?>
		</div>
	</nav>
	<?php foreach ($shelves as $i => $shelf): ?>
		<?php
		$group_id = 'g-' . $shelf['key'];
		$count = mh_services_count(count($shelf['services']));
		$prices = array_filter(array_column($shelf['services'], 'from'), static fn($from) => $from !== null);
		?>
		<section class="mh-shelf w-full <?php echo esc_attr($tones[$shelf['tone']]); ?> py-14 lg:py-28" id="<?php echo esc_attr($group_id); ?>" aria-labelledby="<?php echo esc_attr($group_id); ?>-title" data-tone="<?php echo esc_attr($shelf['tone']); ?>">
			<div class="max-w-[1360px] mx-auto grid grid-cols-1 gap-10 px-4 md:px-8 lg:grid-cols-12 lg:gap-8">
				<div class="lg:col-span-4">
					<div class="mh-shelf__pin">
						<p class="mh-shelf__no" aria-hidden="true"><?php echo esc_html(sprintf('%02d', $i + 1)); ?></p>
						<h2 id="<?php echo esc_attr($group_id); ?>-title" class="mh-shelf__title mt-3 font-headline-lg text-headline-lg-mobile md:text-headline-lg lg:text-display-lg"><?php echo esc_html($shelf['name']); ?></h2>
						<p class="mh-shelf__lead mt-4 max-w-sm font-body-lg text-body-lg"><?php echo esc_html(mh_text($shelf['line'])); ?></p>
						<?php /* translators: 1: number of services with its word, 2: lowest price with its currency */ ?>
						<p class="mh-shelf__from"><?php echo esc_html($prices ? sprintf(__('%1$s · from %2$s', 'media-hub'), $count, mh_price(min($prices))) : $count); ?></p>
						<?php if (!empty($shelf['reel']['poster']) || !empty($shelf['reel']['video'])): ?>
							<?php mh_reel($shelf['reel'], ['class' => 'mh-shelf__reel', 'decorative' => true]); ?>
						<?php endif; ?>
					</div>
				</div>
				<ul class="mh-shelf__list lg:col-span-8">
					<?php foreach ($shelf['services'] as $k => $service): ?>
						<?php $meta = mh_service_meta($service); ?>
						<li><a class="mh-shelf__row" href="<?php echo esc_url($service['url']); ?>">
							<span class="mh-shelf__num" aria-hidden="true"><?php echo esc_html(sprintf('%02d', $k + 1)); ?></span>
							<span class="mh-shelf__text"><span class="mh-shelf__name"><?php echo esc_html($service['name']); ?></span><span class="mh-shelf__line"><?php echo esc_html(mh_first_sentence(mh_service_text($service['line'], $service))); ?></span><?php if ($meta !== ''): ?><span class="mh-shelf__meta"><?php echo esc_html($meta); ?></span><?php endif; ?></span>
							<?php if ($service['from'] !== null): ?>
								<span class="mh-shelf__price"><span class="mh-shelf__from-label"><?php echo esc_html_x('from', 'before a price', 'media-hub'); ?></span><span class="mh-shelf__amount"><?php echo esc_html(mh_amount($service['from'])); ?></span><span class="mh-shelf__unit"><?php echo esc_html($currency); ?></span></span>
							<?php else: ?>
								<span class="mh-shelf__price"><span class="mh-shelf__from-label"><?php esc_html_e('By quote', 'media-hub'); ?></span></span>
							<?php endif; ?>
							<span class="mh-shelf__go" aria-hidden="true"><?php echo esc_html(mh_arrow()); ?></span>
						</a></li>
					<?php endforeach; ?>
				</ul>
			</div>
		</section>
	<?php endforeach; ?>
</div>
