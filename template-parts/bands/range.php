<?php
/**
 * Band: range — "one team, every need". The band's tint and the coloured line under the headline follow the
 * group on the reading line (data-group, set by the script). From 1024px up the headline column is pinned while
 * the groups of labelled reels scroll past it; below that each group carries its own heading. The band sets its
 * own tints, so it has no tone option.
 *
 * Each group: three columns (one reel · the lead reel · two reels), mirrored on every second group. Every frame
 * is a reel slot with a label above it; the columns keep a slow opposing float (.mh-drift), asleep while the band
 * is off screen.
 *
 * $args: see inc/bands.php. Fields: headline_1, headline_2, text, button (link),
 * groups[] (name, tiles[4] (label, video, poster, poster_at, description)). A group's four reels are entered in
 * the order they sit on the page, start side first.
 */

if (!defined('ABSPATH')) {
	exit;
}

$band = $args['band'];
$id = $args['id'];
$title_id = $id . '-title';
$button = $band['button'] ?? null;
$groups = array_values(array_filter((array) ($band['groups'] ?? []), static fn($group) => is_array($group) && !empty($group['tiles'])));
if (!$groups) {
	return;
}

// Columns of a group, in page order, with the number of reels each holds. Every second group is mirrored.
$columns = [['side', 'down', 1], ['main', 'steady', 1], ['stack', 'up', 2]];
// The lower frame of the two-reel column alternates between a square and a wide frame from group to group.
$stack_ratios = ['aspect-square', 'aspect-[4/3]', 'aspect-[4/3]', 'aspect-square', 'aspect-square'];
$display = 'font-display-lg lg:text-[length:clamp(2.5rem,4vw,3.5rem)]';
?>
<section class="mh-range w-full py-16 lg:py-0" id="<?php echo esc_attr($id); ?>" data-band="range" aria-labelledby="<?php echo esc_attr($title_id); ?>" data-group="0" data-mh-inview>
	<div class="max-w-[1360px] mx-auto px-4 md:px-8 grid grid-cols-1 gap-x-12 gap-y-10 lg:grid-cols-12">

		<div class="mh-range__head lg:col-span-5">
			<?php // leading 1.3 at every width: at the phone size's own 1.22 these two lines are 2px apart. ?>
			<h2 id="<?php echo esc_attr($title_id); ?>" class="<?php echo esc_attr($display); ?> text-display-lg-mobile leading-[1.3] text-ink md:text-display-lg md:leading-[1.3]"><?php echo esc_html(mh_text($band['headline_1'] ?? '')); ?> <span class="block"><?php echo esc_html(mh_text($band['headline_2'] ?? '')); ?></span></h2>
			<p class="mh-range__cat hidden <?php echo esc_attr($display); ?> font-medium lg:block lg:leading-[1.3]" aria-live="polite"><span class="inline-block" data-range-cat><?php echo esc_html(mh_text($groups[0]['name'] ?? '')); ?></span></p>
			<p class="mt-5 max-w-md font-body-lg text-body-lg text-on-surface-variant"><?php echo esc_html(mh_text($band['text'] ?? '')); ?></p>
			<div class="mt-8 flex flex-wrap items-center gap-x-8 gap-y-5">
				<?php if (is_array($button) && !empty($button['title'])): ?>
					<a class="mh-spark inline-flex items-center gap-2.5 bg-ink px-7 py-3.5 font-label-lg text-label-lg text-surface transition-colors hover:bg-primary-container" <?php echo mh_link_attrs($button); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
						<span><?php echo esc_html($button['title']); ?></span>
						<span aria-hidden="true"><?php echo esc_html(mh_arrow()); ?></span>
					</a>
				<?php endif; ?>
				<ol class="mh-range__steps hidden items-center gap-1.5 lg:flex" aria-label="<?php esc_attr_e('Groups', 'media-hub'); ?>">
					<?php foreach ($groups as $g => $group): ?>
						<li><a class="mh-range__step" href="#<?php echo esc_attr($id . '-' . ($g + 1)); ?>"<?php echo $g === 0 ? ' aria-current="true"' : ''; ?>><span class="sr-only"><?php echo esc_html(mh_text($group['name'] ?? '')); ?></span></a></li>
					<?php endforeach; ?>
				</ol>
			</div>
		</div>

		<div class="mh-range__field lg:col-span-7">
			<?php foreach ($groups as $g => $group): ?>
				<?php
				$name = mh_text($group['name'] ?? '');
				$tiles = array_values(array_filter((array) $group['tiles'], 'is_array'));
				$flip = $g % 2 === 1;
				$next = 0;
				?>
				<div class="mh-range__group" id="<?php echo esc_attr($id . '-' . ($g + 1)); ?>" data-range-group data-range-cat="<?php echo esc_attr($name); ?>">
					<h3 class="mh-range__title font-headline-md text-headline-md"><?php echo esc_html($name); ?></h3>
					<div class="mh-range__cols<?php echo $flip ? ' mh-range__cols--flip' : ''; ?>">
						<?php foreach ($flip ? array_reverse($columns) : $columns as [$kind, $drift, $holds]): ?>
							<div class="mh-range__col mh-range__col--<?php echo esc_attr($kind); ?> mh-drift mh-drift--<?php echo esc_attr($drift); ?>">
								<?php for ($n = 0; $n < $holds && isset($tiles[$next]); $n++, $next++): ?>
									<?php $ratio = $kind === 'stack' && $n === 1 ? $stack_ratios[$g % count($stack_ratios)] : 'aspect-3/4'; ?>
									<figure class="mh-range__tile"><figcaption class="mh-range__tag"><?php echo esc_html(mh_text($tiles[$next]['label'] ?? '')); ?></figcaption><?php mh_reel($tiles[$next], ['class' => 'mh-range__frame ' . $ratio]); ?></figure>
								<?php endfor; ?>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>

	</div>
</section>
