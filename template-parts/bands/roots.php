<?php
/**
 * Band: roots — values drawn as one stem (.mh-roots): each value hangs on it, alternating sides from 1024px up.
 * The stem fills down to the value on the reading line and that value's node wakes with the bird
 * (data-reading-list, set by the script; with no JS the stem is full and every value shows). Below 1024px the stem
 * runs on the start edge and each value stacks beside it. The heading carries a stroke under one word.
 *
 * $args: see inc/bands.php. Fields: heading (*word* marks the underlined word), values[] (name, text).
 */

if (!defined('ABSPATH')) {
	exit;
}

$band = $args['band'];
$title_id = $args['id'] . '-title';
$values = array_values(array_filter((array) ($band['values'] ?? []), static fn($value) => is_array($value) && !empty($value['name'])));
?>
<section class="mh-band w-full py-16 lg:py-28" id="<?php echo esc_attr($args['id']); ?>" data-band="roots" data-tone="<?php echo esc_attr($args['tone']); ?>" aria-labelledby="<?php echo esc_attr($title_id); ?>">
	<div class="max-w-[1360px] mx-auto px-4 md:px-8">
		<?php // leading 1.5: the stroke sits under the word's baseline and needs the room. ?>
		<h2 id="<?php echo esc_attr($title_id); ?>" class="text-center font-display-lg text-display-lg-mobile leading-[1.5] text-ink md:text-display-lg md:leading-[1.5]" data-mh-inview="once"><?php echo mh_stroke($band['heading'] ?? ''); // phpcs:ignore WordPress.Security.EscapeOutput ?></h2>

		<div class="mh-roots mt-14 lg:mt-24" data-reading-list>
			<span class="mh-roots__stem" aria-hidden="true"><span class="mh-roots__fill"></span></span>
			<ol class="mh-roots__list">
				<?php foreach ($values as $i => $value): ?>
					<li class="mh-roots__row" data-reading-item>
						<span class="mh-roots__node" aria-hidden="true"><svg class="h-2.5 w-auto" viewBox="0 0 40 18" fill="currentColor"><use href="#mh-bird"/></svg></span>
						<div class="mh-roots__name">
							<span class="font-label-lg text-label-lg text-secondary tabular-nums"><?php echo esc_html(sprintf('%02d', $i + 1)); ?></span>
							<h3 class="font-display-lg text-display-lg-mobile md:text-display-lg"><?php echo esc_html(mh_text($value['name'])); ?></h3>
						</div>
						<p class="mh-roots__text font-body-lg text-body-lg lg:text-body-xl"><?php echo esc_html(mh_text($value['text'] ?? '')); ?></p>
					</li>
				<?php endforeach; ?>
			</ol>
		</div>
	</div>
</section>
