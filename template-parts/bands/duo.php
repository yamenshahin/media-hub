<?php
/**
 * Band: duo — two flat colour panels edge to edge: the first on deep forest, the second on mustard. Their copy
 * sits on the page's two 1360px lines while each colour runs to the screen edge. Each panel's line drawing draws
 * itself the first time the panel is seen (.mh-draw, data-seen from the script). The two colours are the band's
 * design, so it has no tone option.
 *
 * $args: see inc/bands.php. Fields: panels[2] (drawing (signal | eye), heading, text), label (name for screen readers).
 */

if (!defined('ABSPATH')) {
	exit;
}

$band = $args['band'];
$panels = array_slice(array_values(array_filter((array) ($band['panels'] ?? []), 'is_array')), 0, 2);
$label = mh_text($band['label'] ?? '');

// The drawings, on a 96×96 box. Every shape has pathLength="1" so it can draw itself.
$drawings = [
	'signal' => '<path pathLength="1" d="M14 66a34 34 0 0 1 68 0"/><path pathLength="1" d="M27 66a21 21 0 0 1 42 0"/><path pathLength="1" d="M40 66a8 8 0 0 1 16 0"/><path pathLength="1" d="M48 66v16"/>',
	'eye' => '<path pathLength="1" d="M8 48c11-17 26-26 40-26s29 9 40 26c-11 17-26 26-40 26S19 65 8 48z"/><circle pathLength="1" cx="48" cy="48" r="12"/><path pathLength="1" d="M48 10v6M22 18l4 5M74 18l-4 5"/>',
];
// Start panel, end panel: its side, its colours, the colour of its drawing and of its paragraph.
$sides = [
	['mh-duo__panel--start bg-forest text-white', 'text-secondary-fixed', 'text-white/85'],
	['mh-duo__panel--end bg-mustard text-ink', 'text-primary-container', 'text-ink/85'],
];
?>
<section class="mh-duo w-full" id="<?php echo esc_attr($args['id']); ?>" data-band="duo"<?php echo $label !== '' ? ' aria-label="' . esc_attr($label) . '"' : ''; ?>>

	<?php foreach ($panels as $i => $panel): ?>
		<?php [$side, $ink, $muted] = $sides[$i]; ?>
		<article class="mh-duo__panel <?php echo esc_attr($side); ?>" data-mh-inview="once">
			<svg class="mh-draw size-20 <?php echo esc_attr($ink); ?> lg:size-28" viewBox="0 0 96 96" aria-hidden="true">
				<?php echo $drawings[$panel['drawing'] ?? ''] ?? $drawings[$i ? 'eye' : 'signal']; // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</svg>
			<h2 class="mt-10 font-display-lg text-display-lg-mobile md:text-display-lg lg:mt-16"><?php echo esc_html(mh_text($panel['heading'] ?? '')); ?></h2>
			<p class="mt-5 max-w-xl font-body-lg text-body-lg <?php echo esc_attr($muted); ?> lg:mt-7 lg:text-body-xl"><?php echo esc_html(mh_text($panel['text'] ?? '')); ?></p>
		</article>
	<?php endforeach; ?>

</section>
