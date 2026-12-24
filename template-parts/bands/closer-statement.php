<?php
/**
 * Band: closer_statement — the page's last statement at display size, with a stroke under one word (drawn the first
 * time it is seen), and two ways to act: a button and a text link. A dark band: it wears emerald or deep forest.
 *
 * Two looks: "full" (the statement beside a short line and a list of lines, the actions under them) and "compact"
 * (the statement and the actions on one row).
 *
 * $args: see inc/bands.php. Fields: look, statement (*word* marks the underlined word), intro, lines[] (text),
 * button (link), link (link).
 */

if (!defined('ABSPATH')) {
	exit;
}

$band = $args['band'];
$title_id = $args['id'] . '-title';
$compact = ($band['look'] ?? '') === 'compact';
$statement = mh_stroke($band['statement'] ?? '', true);
$lines = array_values(array_filter(array_column((array) ($band['lines'] ?? []), 'text')));
$button = $band['button'] ?? null;
$link = $band['link'] ?? null;

ob_start();
?>
<div class="<?php echo $compact ? '' : 'mt-10 '; ?>flex flex-wrap items-center gap-x-7 gap-y-4">
	<?php if (is_array($button) && !empty($button['title'])): ?>
		<a class="mh-spark inline-flex items-center gap-2.5 bg-(--mh-tone-cta-bg) px-8 py-4 font-label-lg text-label-lg whitespace-nowrap text-(color:--mh-tone-cta-fg) transition-colors hover:bg-(--mh-tone-cta-hover)" <?php echo mh_link_attrs($button); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
			<span><?php echo esc_html($button['title']); ?></span>
			<?php echo mh_bird('mh-bird h-3 w-auto shrink-0 text-primary-container'); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</a>
	<?php endif; ?>
	<?php if (is_array($link) && !empty($link['title'])): ?>
		<a class="inline-flex items-center gap-2 font-label-lg text-label-lg text-(color:--mh-tone-muted) transition-colors hover:text-(color:--mh-tone-fg)" <?php echo mh_link_attrs($link); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
			<span><?php echo esc_html($link['title']); ?></span>
			<span aria-hidden="true"><?php echo esc_html(mh_arrow()); ?></span>
		</a>
	<?php endif; ?>
</div>
<?php
$actions = ob_get_clean();
?>
<?php // leading 1.5: the stroke sits under the word's baseline and needs the room. ?>
<?php if ($compact): ?>
	<section class="mh-band w-full py-14 lg:py-20" id="<?php echo esc_attr($args['id']); ?>" data-band="closer_statement" data-tone="<?php echo esc_attr($args['tone']); ?>" aria-labelledby="<?php echo esc_attr($title_id); ?>"<?php echo $args['is_last'] ? ' data-spy="early"' : ''; ?>>
		<div class="max-w-[1360px] mx-auto px-4 md:px-8 flex flex-col items-start justify-between gap-9 lg:flex-row lg:items-center">
			<h2 id="<?php echo esc_attr($title_id); ?>" class="font-display-lg text-[2.75rem] leading-[1.5] font-bold tracking-[-0.02em] sm:text-[3.5rem] lg:text-[4.75rem]" data-mh-inview="once"><?php echo $statement; // phpcs:ignore WordPress.Security.EscapeOutput ?></h2>
			<?php echo $actions; // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</div>
	</section>
<?php else: ?>
	<section class="mh-band w-full py-16 lg:py-28" id="<?php echo esc_attr($args['id']); ?>" data-band="closer_statement" data-tone="<?php echo esc_attr($args['tone']); ?>" aria-labelledby="<?php echo esc_attr($title_id); ?>"<?php echo $args['is_last'] ? ' data-spy="early"' : ''; ?>>
		<div class="max-w-[1360px] mx-auto px-4 md:px-8 lg:grid lg:grid-cols-12 lg:items-end lg:gap-x-16">

			<div class="lg:col-span-6" data-mh-inview="once">
				<h2 id="<?php echo esc_attr($title_id); ?>" class="font-display-lg text-[3rem] leading-[1.5] font-bold tracking-[-0.02em] sm:text-[4rem] lg:text-[length:clamp(4.5rem,7vw,6.5rem)]"><?php echo $statement; // phpcs:ignore WordPress.Security.EscapeOutput ?></h2>
			</div>

			<div class="mt-10 lg:col-span-6 lg:mt-0">
				<?php if (!empty($band['intro'])): ?>
					<p class="font-title-lg text-title-lg text-(color:--mh-tone-label)"><?php echo esc_html(mh_text($band['intro'])); ?></p>
				<?php endif; ?>
				<?php if ($lines): ?>
					<ul class="mt-5 flex flex-col gap-4 font-headline-sm text-title-lg lg:text-headline-sm">
						<?php foreach ($lines as $line): ?>
							<li class="flex items-start gap-3.5"><?php echo mh_bird('mt-[0.55em] h-3 w-auto shrink-0 text-(color:--mh-tone-label)'); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html(mh_text($line)); ?></span></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
				<?php echo $actions; // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</div>

		</div>
	</section>
<?php endif; ?>
