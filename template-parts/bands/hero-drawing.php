<?php
/**
 * Band: hero_drawing — a label line and the page's headline; under them the headline's own picture: a bridge
 * that draws itself once (.mh-draw, data-seen from the script), one span per department, with the brand bird
 * crossing it from the start side to the end side.
 *
 * $args: see inc/bands.php. Fields: label, headline, spans (2–12, empty: 8).
 */

if (!defined('ABSPATH')) {
	exit;
}

$band = $args['band'];
$title_id = $args['id'] . '-title';
$spans = (int) ($band['spans'] ?? 0);
$spans = $spans >= 2 && $spans <= 12 ? $spans : 8;

// The bridge on a 1200×170 box: the deck, one arch per span, and a pier under every joint.
$n = static fn(float $value): string => rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
$width = 1200 / $spans;
$arches = 'M0 150' . str_repeat('a' . $n($width / 2) . ' 104 0 0 1 ' . $n($width) . ' 0', $spans);
$piers = '';
for ($joint = 1; $joint < $spans; $joint++) {
	$piers .= 'M' . $n($width * $joint) . ' 150v18';
}
?>
<section class="mh-band w-full overflow-x-clip pt-14 pb-12 lg:pt-24 lg:pb-20" id="<?php echo esc_attr($args['id']); ?>" data-band="hero_drawing" data-tone="<?php echo esc_attr($args['tone']); ?>" aria-labelledby="<?php echo esc_attr($title_id); ?>">
	<div class="max-w-[1360px] mx-auto px-4 md:px-8">
		<?php if (!empty($band['label'])): ?>
			<p class="mh-enter font-title-md text-title-md text-secondary"><?php echo esc_html(mh_text($band['label'])); ?></p>
		<?php endif; ?>
		<h1 id="<?php echo esc_attr($title_id); ?>" class="mh-enter mt-5 max-w-5xl font-display-lg text-[2.5rem] leading-[1.36] font-bold tracking-[-0.02em] text-balance text-ink [--i:1] sm:text-[3.5rem] lg:mt-8 lg:text-[length:clamp(4rem,6vw,5.75rem)]"><?php echo esc_html(mh_text($band['headline'] ?? '')); ?></h1>

		<div class="mh-arches mh-enter mt-10 [--i:2] lg:mt-16" data-mh-inview="once" aria-hidden="true">
			<svg class="mh-draw text-primary-container" viewBox="0 0 1200 170">
				<path pathLength="1" d="M0 150H1200"/>
				<path pathLength="1" d="<?php echo esc_attr($arches); ?>"/>
				<path pathLength="1" d="<?php echo esc_attr($piers); ?>"/>
			</svg>
			<svg class="mh-arches__bird" viewBox="0 0 40 18" fill="currentColor"><use href="#mh-bird"/></svg>
		</div>
	</div>
</section>
