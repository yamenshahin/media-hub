<?php
/**
 * Band: related — three services that go with this one, as three tone blocks of unequal width; each is one link to
 * that service's page, with its name and its "from" price. Which three: inc/services.php, mh_service_related().
 *
 * $args: see inc/bands.php. Fields: service, words (related_heading).
 */

if (!defined('ABSPATH')) {
	exit;
}

$service = $args['band']['service'];
$words = (array) ($args['band']['words'] ?? []);
$title_id = $args['id'] . '-title';
$blocks = ['bg-forest p-6 text-on-tertiary lg:col-span-5', 'bg-canvas p-6 text-ink lg:col-span-4', 'bg-mustard p-6 text-ink lg:col-span-3'];
?>
<section class="w-full bg-sand py-14 lg:py-24" id="<?php echo esc_attr($args['id']); ?>" data-band="related" aria-labelledby="<?php echo esc_attr($title_id); ?>">
	<div class="max-w-[1360px] mx-auto px-4 md:px-8">
		<h2 id="<?php echo esc_attr($title_id); ?>" class="font-headline-lg text-headline-lg-mobile text-ink md:text-headline-lg"><?php echo esc_html(mh_text($words['related_heading'] ?? '')); ?></h2>
		<div class="mt-8 grid grid-cols-1 gap-4 lg:mt-12 lg:grid-cols-12 lg:gap-0">
			<?php foreach (mh_service_related($service) as $i => $other): ?>
				<a class="mh-related group flex min-h-[13rem] flex-col justify-between <?php echo esc_attr($blocks[$i]); ?> lg:min-h-[18rem] lg:p-10" href="<?php echo esc_url($other['url']); ?>">
					<span>
						<span class="block font-headline-md text-headline-sm md:text-headline-md"><?php echo esc_html($other['name']); ?></span>
					</span>
					<span class="mt-8 flex items-baseline justify-between gap-4 tabular-nums"><span class="font-title-md text-title-md"><?php echo esc_html(mh_service_from_label($other['from'])); ?></span><span class="mh-related__go" aria-hidden="true"><?php echo esc_html(mh_arrow()); ?></span></span>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
</section>
