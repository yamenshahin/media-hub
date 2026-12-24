<?php
/**
 * Band: document — a policy or a set of terms as numbered questions: the breadcrumb and the title, the opening
 * paragraphs, then one calm reading column. Every answer is open and nothing is dimmed; the question on the
 * reading line takes a white sheet and a brass edge (data-reading-list, set by the script). From 1024px up a
 * pinned rail beside the column shows the current question's number and wording and a progress line; it repeats
 * the column's own text, so it is hidden from assistive technology. A last strip links to the sister document.
 *
 * $args: see inc/bands.php. Fields: title (empty: the page's title), intro (one paragraph per line), items[]
 * (question, answer), sister (link).
 */

if (!defined('ABSPATH')) {
	exit;
}

$band = $args['band'];
$title_id = $args['id'] . '-title';
$title = mh_text($band['title'] ?? '');
$title = $title !== '' ? $title : get_the_title(get_queried_object_id());
$intro = mh_paragraphs($band['intro'] ?? '');
$items = array_values(array_filter((array) ($band['items'] ?? []), static fn($item) => is_array($item) && !empty($item['question'])));
$count = count($items);
$sister = $band['sister'] ?? null;
// The band that opens a page carries the page's own heading.
$heading = $args['is_first'] ? 'h1' : 'h2';
$question = $args['is_first'] ? 'h2' : 'h3';
?>
<article class="mh-band w-full" id="<?php echo esc_attr($args['id']); ?>" data-band="document" data-tone="<?php echo esc_attr($args['tone']); ?>" aria-labelledby="<?php echo esc_attr($title_id); ?>">

	<header class="pt-10 pb-10 lg:pt-16 lg:pb-16">
		<div class="max-w-[1360px] mx-auto px-4 md:px-8">
			<?php mh_breadcrumb(); ?>
			<<?php echo $heading; // phpcs:ignore WordPress.Security.EscapeOutput ?> id="<?php echo esc_attr($title_id); ?>" class="mh-enter mt-5 font-display-lg text-[2.75rem] leading-[1.3] font-bold tracking-[-0.02em] text-ink [--i:1] sm:text-[4rem] lg:text-[length:clamp(4.5rem,7vw,6.5rem)]"><?php echo esc_html($title); ?></<?php echo $heading; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
			<?php if ($intro): ?>
				<div class="mh-doc__intro mh-enter mt-8 flex max-w-3xl flex-col gap-4 font-body-lg text-body-lg text-on-surface-variant [--i:2] lg:mt-10 lg:text-body-xl">
					<?php foreach ($intro as $paragraph): ?>
						<p><?php echo mh_rich($paragraph); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	</header>

	<?php if ($items): ?>
		<div class="pb-16 lg:pb-28">
			<div class="max-w-[1360px] mx-auto px-4 md:px-8 lg:grid lg:grid-cols-12 lg:gap-x-16" data-reading-list>

				<aside class="max-lg:hidden lg:col-span-4" aria-hidden="true">
					<div class="lg:sticky lg:top-32">
						<ol>
							<?php foreach ($items as $i => $item): ?>
								<li class="mh-doc__now" data-reading-mate>
									<p class="flex items-baseline gap-3"><span class="mh-doc__now-num"><?php echo esc_html(sprintf('%02d', $i + 1)); ?></span><span class="font-title-lg text-title-lg text-outline tabular-nums">/ <?php echo (int) $count; ?></span></p>
									<p class="mt-5 font-headline-sm text-headline-sm text-ink"><?php echo esc_html(mh_text($item['question'])); ?></p>
								</li>
							<?php endforeach; ?>
						</ol>
						<div class="mh-doc__progress mt-8"><span></span></div>
					</div>
				</aside>

				<ol class="lg:col-span-8">
					<?php foreach ($items as $i => $item): ?>
						<li class="mh-doc__item" id="<?php echo esc_attr($args['id'] . '-q-' . ($i + 1)); ?>" data-reading-item>
							<span class="mh-doc__num" aria-hidden="true"><?php echo esc_html(sprintf('%02d', $i + 1)); ?></span>
							<<?php echo $question; // phpcs:ignore WordPress.Security.EscapeOutput ?> class="mh-doc__q"><?php echo esc_html(mh_text($item['question'])); ?></<?php echo $question; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
							<p class="mh-doc__a"><?php echo mh_rich($item['answer'] ?? ''); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
						</li>
					<?php endforeach; ?>
				</ol>

			</div>
		</div>
	<?php endif; ?>

	<?php if (is_array($sister) && !empty($sister['title'])): ?>
		<div class="bg-(--mh-tone-inset) py-10 lg:py-14">
			<div class="max-w-[1360px] mx-auto px-4 md:px-8">
				<a class="mh-spark inline-flex items-center gap-4 font-headline-md text-headline-sm text-ink transition-colors hover:text-primary-container lg:text-headline-md" <?php echo mh_link_attrs($sister); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
					<span><?php echo esc_html($sister['title']); ?></span>
					<?php echo mh_bird('mh-bird h-3.5 w-auto shrink-0 text-brass'); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</a>
			</div>
		</div>
	<?php endif; ?>

</article>
