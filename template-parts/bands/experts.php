<?php
/**
 * Band: experts — up to four portraits in a staggered row (every second one sits lower from 1024px up). Each
 * portrait is a link that opens the request form for a session with that expert; hover / focus zooms the clipped
 * photo slightly and turns the name emerald.
 *
 * Two looks: "compact" (fixed-height portraits under a smaller heading; made to sit right above a "compact"
 * closer, with which it shares one block of the page) and "tall" (3:4 portraits under a full heading).
 *
 * $args: see inc/bands.php. Fields: look, heading, experts[] (expert IDs). Names, roles and portraits come from
 * the experts.
 */

if (!defined('ABSPATH')) {
	exit;
}

$band = $args['band'];
$title_id = $args['id'] . '-title';
$tall = ($band['look'] ?? '') === 'tall';
$experts = array_values(array_filter(array_map('mh_expert', (array) ($band['experts'] ?? []))));
if (!$experts) {
	return;
}
$zoom = 'size-full object-cover transition-transform duration-700 ease-out group-hover/expert:scale-[1.04] group-focus-within/expert:scale-[1.04]';
$name = 'text-ink transition-colors duration-300 group-hover/expert:text-primary-container group-focus-within/expert:text-primary-container';
?>
<section class="mh-band w-full <?php echo $tall ? 'pt-14 pb-8 lg:pt-24 lg:pb-12' : 'pt-14 pb-16 lg:pt-24'; ?>" id="<?php echo esc_attr($args['id']); ?>" data-band="experts" data-tone="<?php echo esc_attr($args['tone']); ?>" aria-labelledby="<?php echo esc_attr($title_id); ?>">
	<div class="max-w-[1360px] mx-auto px-4 md:px-8">

		<?php if ($tall): ?>
			<div class="mb-10">
				<h2 class="font-headline-lg text-headline-lg-mobile text-ink md:text-headline-lg" id="<?php echo esc_attr($title_id); ?>"><?php echo esc_html(mh_text($band['heading'] ?? '')); ?></h2>
			</div>
		<?php else: ?>
			<h2 class="mb-8 font-headline-md text-headline-md text-ink" id="<?php echo esc_attr($title_id); ?>"><?php echo esc_html(mh_text($band['heading'] ?? '')); ?></h2>
		<?php endif; ?>

		<div class="grid grid-cols-2 items-start gap-6 lg:grid-cols-4<?php echo $tall ? ' lg:gap-8' : ''; ?>">
			<?php foreach ($experts as $i => $expert): ?>
				<?php
				$role = mh_text($expert['role']);
				/* translators: %s: the expert's role */
				$note = sprintf(__('A consultation session with %s.', 'media-hub'), $role);
				/* translators: %s: the expert's role */
				$label = sprintf(__('Book a session with %s', 'media-hub'), $role);
				?>
				<figure class="group/expert <?php echo $tall ? 'space-y-4' : 'space-y-3'; ?><?php echo $i % 2 === 1 ? ' lg:mt-8' : ''; ?>">
					<a class="block <?php echo $tall ? 'aspect-[3/4]' : 'h-64'; ?> overflow-hidden bg-surface-container" <?php echo mh_action_attrs(['action' => 'request', 'request_note' => $note]); // phpcs:ignore WordPress.Security.EscapeOutput ?> aria-label="<?php echo esc_attr($label); ?>">
						<?php mh_picture($expert['image'], ['class' => $zoom]); ?>
					</a>
					<figcaption>
						<div class="<?php echo $tall ? 'font-title-lg text-title-lg' : 'font-title-md text-title-md'; ?> <?php echo esc_attr($name); ?>"><?php echo esc_html($expert['name']); ?></div>
						<div class="font-body-sm text-body-sm text-on-surface-variant"><?php echo esc_html($role); ?></div>
					</figcaption>
				</figure>
			<?php endforeach; ?>
		</div>

	</div>
</section>
