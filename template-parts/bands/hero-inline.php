<?php
/**
 * Band: hero_inline — one label line and the page's headline, with a reel set inside each of the headline's own
 * lines (.mh-inline-reel: a reel slot the height of the letters that opens once on first paint, then plays). A
 * faint ring of the logo's birds turns slowly behind the end side from 1024px up. Nothing else: no lead
 * paragraph, no button (the header carries the page's action).
 *
 * $args: see inc/bands.php. Fields: label, lines[] (before, after, video, poster, poster_at).
 */

if (!defined('ABSPATH')) {
	exit;
}

$band = $args['band'];
$title_id = $args['id'] . '-title';
$lines = array_values(array_filter((array) ($band['lines'] ?? []), static fn($line) => is_array($line) && (($line['before'] ?? '') . ($line['after'] ?? '')) !== ''));
?>
<section class="mh-band relative w-full overflow-hidden pt-14 pb-16 lg:pt-28 lg:pb-32" id="<?php echo esc_attr($args['id']); ?>" data-band="hero_inline" data-tone="<?php echo esc_attr($args['tone']); ?>" aria-labelledby="<?php echo esc_attr($title_id); ?>">
	<?php echo mh_ring('mh-ghost-ring max-lg:hidden'); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	<div class="relative max-w-[1360px] mx-auto px-4 md:px-8">
		<?php if (!empty($band['label'])): ?>
			<p class="mh-enter font-title-md text-title-md text-secondary"><?php echo esc_html(mh_text($band['label'])); ?></p>
		<?php endif; ?>
		<h1 id="<?php echo esc_attr($title_id); ?>" class="mh-inline-title mh-enter mt-5 font-display-lg text-[2.25rem] font-bold tracking-[-0.02em] text-ink [--i:1] sm:text-[3.5rem] lg:mt-8 lg:text-[length:clamp(4.25rem,6.6vw,6.25rem)]">
			<?php foreach ($lines as $line): ?>
				<span class="mh-inline-title__line"><?php echo esc_html(mh_text($line['before'] ?? '')); ?> <?php mh_reel($line, ['tag' => 'span', 'class' => 'mh-inline-reel', 'decorative' => true, 'priority' => true, 'attrs' => ['aria-hidden' => 'true']]); ?> <?php echo esc_html(mh_text($line['after'] ?? '')); ?></span>
			<?php endforeach; ?>
		</h1>
	</div>
</section>
