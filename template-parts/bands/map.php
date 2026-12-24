<?php
/**
 * Band: map — a heading over one wide sharp frame holding a map of the address, toned down to the page's palette
 * and loaded only when it comes near the screen. The map is an embedded Google Maps frame: the one request a page
 * makes to another site, and only on a page that carries this band.
 *
 * $args: see inc/bands.php. Fields: heading, address (what the map looks up), zoom (1–20, empty: 18), frame_title.
 */

if (!defined('ABSPATH')) {
	exit;
}

$band = $args['band'];
$title_id = $args['id'] . '-title';
$address = trim(mh_text($band['address'] ?? ''));
$zoom = (int) ($band['zoom'] ?? 0);
$zoom = $zoom >= 1 && $zoom <= 20 ? $zoom : 18;
$heading = mh_text($band['heading'] ?? '');
$frame_title = mh_text($band['frame_title'] ?? '');
$src = $address !== '' ? 'https://maps.google.com/maps?q=' . rawurlencode($address) . '&t=m&z=' . $zoom . '&output=embed&iwloc=near' : '';
?>
<section class="mh-band w-full py-14 lg:py-24" id="<?php echo esc_attr($args['id']); ?>" data-band="map" data-tone="<?php echo esc_attr($args['tone']); ?>" aria-labelledby="<?php echo esc_attr($title_id); ?>">
	<div class="max-w-[1360px] mx-auto px-4 md:px-8">
		<h2 id="<?php echo esc_attr($title_id); ?>" class="font-display-lg text-display-lg-mobile text-ink md:text-display-lg"><?php echo esc_html($heading); ?></h2>
		<?php if ($src !== ''): ?>
			<div class="relative mt-8 aspect-[4/3] overflow-hidden bg-surface-container-high sm:aspect-[16/9] lg:mt-12 lg:aspect-[21/8]">
				<iframe class="absolute inset-0 size-full border-0 [filter:grayscale(1)_contrast(0.92)_sepia(0.18)]" src="<?php echo esc_url($src); ?>" title="<?php echo esc_attr($frame_title !== '' ? $frame_title : $heading); ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
			</div>
		<?php endif; ?>
	</div>
</section>
