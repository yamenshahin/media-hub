<?php
/**
 * Band: reach — the departments picked from Site facts as a ledger (.mh-reach), in the order they were picked: one
 * wide row each with the department's mark, name and line (together one link to its own page), its two figures
 * (the first counts up once) and its accounts. Every link opens in a new tab. Under the pointer the name takes the
 * brand colour and the department's own bird steps in beside it and flutters a little. Under a row with figures, a
 * bar as long as its share of the largest audience grows the first time the row is seen (--mh-reach, data-seen
 * from the script). A department without figures has none and no bar; one without a mark shows the site ring, and
 * one without a bird the flat bird.
 *
 * $args: see inc/bands.php. Fields: heading, departments[] (keys of Site facts platforms), followers_label, views_label.
 */

if (!defined('ABSPATH')) {
	exit;
}

$band = $args['band'];
$title_id = $args['id'] . '-title';
$departments = mh_departments($band['departments'] ?? []);
$followers_label = mh_text($band['followers_label'] ?? '');
$views_label = mh_text($band['views_label'] ?? '');

// Each department's audience as a number, and the largest of them: the full length of a bar.
$audiences = [];
foreach ($departments as $i => $department) {
	$audiences[$i] = mh_figure($department['followers']);
}
$largest = max(array_merge([0], array_map(static fn($figure) => $figure['value'] ?? 0, array_filter($audiences))));
?>
<section class="mh-band w-full py-16 lg:py-28" id="<?php echo esc_attr($args['id']); ?>" data-band="reach" data-tone="<?php echo esc_attr($args['tone']); ?>" aria-labelledby="<?php echo esc_attr($title_id); ?>">
	<div class="max-w-[1360px] mx-auto px-4 md:px-8">
		<h2 id="<?php echo esc_attr($title_id); ?>" class="font-display-lg text-display-lg-mobile text-ink md:text-display-lg"><?php echo esc_html(mh_text($band['heading'] ?? '')); ?></h2>

		<ol class="mh-reach mt-8 lg:mt-14">
			<?php foreach ($departments as $i => $department): ?>
				<?php
				$audience = $audiences[$i];
				$share = $audience && $largest > 0 ? $audience['value'] / $largest : 0;
				$has_figures = $audience || $department['views'] !== '';
				$tag = $department['link'] !== '' ? 'a' : 'div';
				?>
				<li class="mh-reach__row"<?php if ($share > 0): ?> style="--mh-reach: <?php echo esc_attr((string) (float) sprintf('%.3g', $share)); ?>" data-mh-inview="once" data-mark-seen<?php endif; ?>>
					<<?php echo $tag; // phpcs:ignore WordPress.Security.EscapeOutput ?> class="mh-reach__id"<?php if ($tag === 'a'): ?> href="<?php echo esc_url($department['link']); ?>" target="_blank" rel="noopener"<?php endif; ?>>
						<?php if ($department['mark']): ?>
							<?php mh_picture($department['mark'], ['class' => 'mh-reach__logo', 'alt' => '']); ?>
						<?php else: ?>
							<?php echo mh_ring('mh-reach__logo p-1'); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<?php endif; ?>
						<div>
							<h3 class="mh-reach__name"><?php echo esc_html($department['name']); ?><?php if ($department['bird']): ?><?php mh_picture($department['bird'], ['class' => 'mh-reach__go', 'alt' => '', 'lazy' => false, 'attrs' => ['aria-hidden' => 'true']]); ?><?php else: ?><svg class="mh-reach__go" viewBox="0 0 40 18" fill="currentColor" aria-hidden="true"><use href="#mh-bird"/></svg><?php endif; ?></h3>
							<?php if ($department['line'] !== ''): ?>
								<p class="mh-reach__about"><?php echo esc_html(mh_text($department['line'])); ?></p>
							<?php endif; ?>
						</div>
					</<?php echo $tag; // phpcs:ignore WordPress.Security.EscapeOutput ?>>

					<?php if ($has_figures): ?>
						<dl class="mh-reach__figures">
							<?php if ($audience): ?>
								<div><dt><?php echo esc_html($followers_label); ?></dt><dd dir="ltr"><?php echo esc_html($audience['prefix']); ?><span class="mh-countup"><?php echo esc_html($audience['number']); ?></span><?php echo esc_html($audience['suffix']); ?></dd></div>
							<?php endif; ?>
							<?php if ($department['views'] !== ''): ?>
								<div><dt><?php echo esc_html($views_label); ?></dt><dd dir="ltr"><?php echo esc_html($department['views']); ?></dd></div>
							<?php endif; ?>
						</dl>
					<?php else: ?>
						<?php // Keeps the row's three columns in place. ?>
						<div class="mh-reach__figures" aria-hidden="true"></div>
					<?php endif; ?>

					<ul class="mh-reach__links">
						<?php foreach ($department['accounts'] as $account): ?>
							<li><a href="<?php echo esc_url($account['url']); ?>" target="_blank" rel="noopener"><?php echo esc_html($account['label']); ?></a></li>
						<?php endforeach; ?>
					</ul>
					<span class="mh-reach__bar" aria-hidden="true"><?php echo $share > 0 ? '<span></span>' : ''; ?></span>
				</li>
			<?php endforeach; ?>
		</ol>
	</div>
</section>
