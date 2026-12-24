<?php
/**
 * Band: hero_poster — the breadcrumb and the page's title at poster size, with one extra on the end side: a strip
 * of small picture links, one per recognition (each jumps to its card in the page's deck band), or a button.
 *
 * Two looks: "title" (a word or two) and "word" (one short word at the largest size, with two birds circling each
 * other beside it; its line height leaves room for vowel marks).
 *
 * $args: see inc/bands.php. Fields: look, title (empty: the page's title), extra ('' | awards | button), button (link).
 */

if (!defined('ABSPATH')) {
	exit;
}

$band = $args['band'];
$title_id = $args['id'] . '-title';
$word = ($band['look'] ?? '') === 'word';
$title = mh_text($band['title'] ?? '');
$title = $title !== '' ? $title : get_the_title(get_queried_object_id());
$extra = (string) ($band['extra'] ?? '');
$button = $band['button'] ?? null;

// The picture links need the deck they point into.
$deck = $extra === 'awards' ? mh_band_id('deck') : '';
$awards = $deck !== '' ? mh_awards() : [];

// The extra sits on the title's baseline; the taller line of the "word" look needs a larger lift.
$lift = $word ? 'lg:mb-14' : 'lg:mb-9';
$order = $word ? '[--i:3]' : '[--i:2]';
?>
<section class="mh-band w-full pt-10 pb-12 lg:pt-16 lg:pb-20" id="<?php echo esc_attr($args['id']); ?>" data-band="hero_poster" data-tone="<?php echo esc_attr($args['tone']); ?>" aria-labelledby="<?php echo esc_attr($title_id); ?>">
	<div class="max-w-[1360px] mx-auto px-4 md:px-8">
		<?php mh_breadcrumb(); ?>
		<div class="<?php echo $word ? 'mt-2' : 'mt-4 lg:mt-6'; ?> flex flex-col gap-8 lg:flex-row lg:items-end lg:justify-between">

			<?php if ($word): ?>
				<div class="flex items-center gap-6 lg:gap-12">
					<?php // leading 1.7: a word with a tanween mark needs the room. ?>
					<h1 id="<?php echo esc_attr($title_id); ?>" class="mh-enter font-display-lg text-[5rem] leading-[1.7] font-extrabold tracking-[-0.025em] text-ink [--i:1] sm:text-[7rem] lg:text-[length:clamp(8rem,13vw,12rem)]"><?php echo esc_html($title); ?></h1>
					<span class="mh-pair mh-enter [--i:2]" aria-hidden="true">
						<svg class="text-primary-container" viewBox="0 0 40 18" fill="currentColor"><use href="#mh-bird"/></svg>
						<svg class="text-brass" viewBox="0 0 40 18" fill="currentColor"><use href="#mh-bird"/></svg>
					</span>
				</div>
			<?php else: ?>
				<h1 id="<?php echo esc_attr($title_id); ?>" class="mh-enter font-display-lg text-[4rem] leading-[1.3] font-extrabold tracking-[-0.025em] text-ink [--i:1] sm:text-[6rem] lg:text-[length:clamp(7rem,12vw,11rem)]"><?php echo esc_html($title); ?></h1>
			<?php endif; ?>

			<?php if ($awards): ?>
				<ul class="mh-thumbs mh-enter <?php echo esc_attr($order . ' ' . $lift); ?>" aria-label="<?php echo esc_attr($title); ?>">
					<?php foreach ($awards as $i => $award): ?>
						<?php $src = $award['photo'] ? wp_get_attachment_image_url($award['photo'], 'medium') : ''; ?>
						<li><a href="#<?php echo esc_attr($deck . '-' . ($i + 1)); ?>" aria-label="<?php echo esc_attr(mh_text($award['name'] !== '' ? $award['name'] : $award['text'])); ?>"><?php if ($src): ?><img src="<?php echo esc_url($src); ?>" alt="" decoding="async"><?php endif; ?></a></li>
					<?php endforeach; ?>
				</ul>
			<?php elseif ($extra === 'button' && is_array($button) && !empty($button['title'])): ?>
				<a class="mh-spark mh-enter inline-flex items-center gap-3 self-start bg-primary-container px-9 py-5 font-title-md text-title-md whitespace-nowrap text-on-primary transition-colors <?php echo esc_attr($order); ?> hover:bg-primary <?php echo esc_attr($lift); ?> lg:self-auto" <?php echo mh_link_attrs($button); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
					<span><?php echo esc_html($button['title']); ?></span>
					<?php echo mh_bird('mh-bird h-3.5 w-auto shrink-0 text-secondary-fixed'); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</a>
			<?php endif; ?>

		</div>
	</div>
</section>
