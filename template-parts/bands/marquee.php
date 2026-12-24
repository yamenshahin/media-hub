<?php
/**
 * Band: marquee — one sentence that never stops moving, edge to edge (.mh-marquee: the track holds its list twice
 * and slides by exactly one list). It stops under the pointer; under reduced motion it stands still as one
 * centred sentence. The sentence is read once: its repeats are hidden from assistive technology.
 *
 * $args: see inc/bands.php. Fields: sentence, label (name for screen readers).
 */

if (!defined('ABSPATH')) {
	exit;
}

$band = $args['band'];
$sentence = mh_text($band['sentence'] ?? '');
$label = mh_text($band['label'] ?? '');
$bird = '<svg class="h-[0.36em] w-auto shrink-0 text-brass" viewBox="0 0 40 18" fill="currentColor" aria-hidden="true"><use href="#mh-bird"/></svg>';
?>
<section class="mh-band w-full py-14 lg:py-24" id="<?php echo esc_attr($args['id']); ?>" data-band="marquee" data-tone="<?php echo esc_attr($args['tone']); ?>"<?php echo $label !== '' ? ' aria-label="' . esc_attr($label) . '"' : ''; ?>>
	<div class="mh-marquee [--mh-marquee-gap:2.25rem] [--mh-marquee-time:46s] lg:[--mh-marquee-gap:3.5rem]">
		<div class="mh-marquee__track font-display-lg text-display-lg-mobile leading-[1.5] text-ink md:text-display-lg md:leading-[1.5] lg:text-[4.5rem]">
			<?php foreach ([false, true] as $repeat): ?>
				<div class="mh-marquee__list"<?php echo $repeat ? ' aria-hidden="true"' : ''; ?>>
					<p class="whitespace-nowrap"><?php echo esc_html($sentence); ?></p>
					<?php echo $bird; // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<p class="whitespace-nowrap text-primary-container"<?php echo $repeat ? '' : ' aria-hidden="true"'; ?>><?php echo esc_html($sentence); ?></p>
					<?php echo $bird; // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>
