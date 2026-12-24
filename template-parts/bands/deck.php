<?php
/**
 * Band: deck — the recognitions of Site facts, one per card, each card on its own flat tone. From 1024px up every
 * card is a full screen that pins under the header while the next one slides over it, and copy and photograph swap
 * sides from card to card; below that the cards follow each other. The photograph eases back a little while its
 * card is on screen. The band has no tone of its own: the cards wear the tones below in turn.
 *
 * A card's ID is the band's ID and its number (awards-3), so a link can jump to it (the poster hero's picture links).
 *
 * $args: see inc/bands.php. Fields: label (name for screen readers).
 */

if (!defined('ABSPATH')) {
	exit;
}

$band = $args['band'];
$awards = mh_awards();
$tones = ['sand', 'mustard', 'forest', 'stone', 'canvas'];
$label = mh_text($band['label'] ?? '');
?>
<section class="mh-deck w-full" id="<?php echo esc_attr($args['id']); ?>" data-band="deck"<?php echo $label !== '' ? ' aria-label="' . esc_attr($label) . '"' : ''; ?>>

	<?php foreach ($awards as $i => $award): ?>
		<article class="mh-deck__card mh-tone" id="<?php echo esc_attr($args['id'] . '-' . ($i + 1)); ?>" data-tone="<?php echo esc_attr($tones[$i % count($tones)]); ?>" data-mh-inview>
			<div class="mh-deck__inner max-w-[1360px] mx-auto px-4 md:px-8">
				<div class="mh-deck__copy">
					<span class="mh-deck__num" aria-hidden="true"><?php echo esc_html(sprintf('%02d', $i + 1)); ?></span>
					<p class="mh-deck__label"><?php echo esc_html(mh_text($award['label'])); ?></p>
					<h2 class="mh-deck__text"><?php echo esc_html(mh_text($award['text'])); ?></h2>
				</div>
				<div class="mh-deck__frame"><?php mh_picture($award['photo'], ['alt' => mh_text($award['photo_alt']), 'lazy' => $i > 0]); ?></div>
			</div>
		</article>
	<?php endforeach; ?>

</section>
