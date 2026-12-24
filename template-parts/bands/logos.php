<?php
/**
 * Band: logos — a set of logos as two rows that drift in opposite directions, edge to edge (.mh-marquee, the
 * second row --back). The logos are calm and grey until the pointer is on one. They carry no names, so the rows
 * are hidden from assistive technology and the band is named by its label.
 *
 * $args: see inc/bands.php. Fields: logos[] (attachment IDs; the first half makes the upper row), label.
 */

if (!defined('ABSPATH')) {
	exit;
}

$band = $args['band'];
$logos = array_values(array_filter(array_map('intval', (array) ($band['logos'] ?? []))));
$rows = $logos ? array_chunk($logos, (int) ceil(count($logos) / 2)) : [];
$label = mh_text($band['label'] ?? '');
// Upper row, lower row: the lower one runs the other way, a little slower.
$tracks = [
	'mh-marquee [--mh-marquee-gap:2.5rem] [--mh-marquee-time:70s] lg:[--mh-marquee-gap:4rem]',
	'mh-marquee mh-marquee--back mt-8 [--mh-marquee-gap:2.5rem] [--mh-marquee-time:80s] lg:mt-12 lg:[--mh-marquee-gap:4rem]',
];
?>
<section class="mh-band w-full py-12 lg:py-20" id="<?php echo esc_attr($args['id']); ?>" data-band="logos" data-tone="<?php echo esc_attr($args['tone']); ?>"<?php echo $label !== '' ? ' aria-label="' . esc_attr($label) . '"' : ''; ?>>
	<?php foreach ($rows as $i => $row): ?>
		<div class="<?php echo esc_attr($tracks[$i]); ?>" aria-hidden="true">
			<div class="mh-marquee__track">
				<?php for ($copy = 0; $copy < 2; $copy++): ?>
					<div class="mh-marquee__list"><?php foreach ($row as $logo): ?><?php mh_picture($logo, ['class' => 'mh-marquee__logo', 'alt' => '']); ?><?php endforeach; ?></div>
				<?php endfor; ?>
			</div>
		</div>
	<?php endforeach; ?>
</section>
