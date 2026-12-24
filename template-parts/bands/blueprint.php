<?php
/**
 * Band: blueprint — the route of an order as a diagram: input (start side) → licensed hub (centre) → the
 * destinations in two columns (end side; an odd last one takes the full row), and one button under it.
 *
 * Desktop: the script draws the .mh-wire curves (one in, one per destination) between the facing edges of the real boxes and redraws them
 * on resize; they march start → centre → end and sleep while the band is off screen. Hover / focus on a node
 * lights its route (data-on), turns its title emerald and steps the hub ring 45°. Below 1024px two vertical
 * connectors carry the flow instead. Every node is a link: to a package, to the request form, or to another band.
 *
 * Two looks, which differ only in the size of the hub: "large" and "small".
 *
 * $args: see inc/bands.php. Fields: look, heading, input (title, text, request_note), hub_label, hub_note,
 * nodes[3–4] (title, action, package, request_note, band), button (link).
 */

if (!defined('ABSPATH')) {
	exit;
}

$band = $args['band'];
$title_id = $args['id'] . '-title';
$small = ($band['look'] ?? '') === 'small';
$input = (array) ($band['input'] ?? []);
$nodes = array_values(array_filter((array) ($band['nodes'] ?? []), static fn($node) => is_array($node) && !empty($node['title'])));
$button = $band['button'] ?? null;
$lit = 'text-ink transition-colors duration-300 group-hover/node:text-primary-container group-focus-visible/node:text-primary-container';
$connector = '<div class="mh-vlink lg:hidden" aria-hidden="true"><span class="mh-vlink__dash"></span></div>';
?>
<section class="mh-band w-full py-14 lg:py-24" id="<?php echo esc_attr($args['id']); ?>" data-band="blueprint" data-tone="<?php echo esc_attr($args['tone']); ?>" aria-labelledby="<?php echo esc_attr($title_id); ?>" data-mh-inview>
	<div class="max-w-[1360px] mx-auto px-4 md:px-8">

		<div class="mb-12">
			<h2 class="font-headline-lg text-headline-lg-mobile text-ink md:text-headline-lg" id="<?php echo esc_attr($title_id); ?>">
				<?php echo esc_html(mh_text($band['heading'] ?? '')); ?>
			</h2>
		</div>

		<div class="relative grid grid-cols-1 items-center gap-2 lg:grid-cols-12 lg:gap-8" data-bp-board>
			<svg class="mh-bp__svg pointer-events-none absolute inset-0 hidden size-full overflow-visible lg:block" fill="none" aria-hidden="true">
				<path class="mh-wire" data-bp-wire="in" data-on="false"/>
				<?php foreach ($nodes as $n => $node): ?>
					<path class="mh-wire" data-bp-wire="<?php echo (int) $n + 1; ?>" data-on="false"/>
				<?php endforeach; ?>
			</svg>

			<?php // Input node. ?>
			<a class="group/node relative z-10 block bg-(--mh-tone-inset) p-6 text-center lg:col-span-3" <?php echo mh_action_attrs(['action' => 'request', 'request_note' => $input['request_note'] ?? '']); // phpcs:ignore WordPress.Security.EscapeOutput ?> data-bp-node="in">
				<?php echo mh_icon('edit_document', 'mb-2 inline-block size-[32px] align-baseline text-primary-container'); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<h3 class="mb-1 font-title-lg text-title-lg <?php echo esc_attr($lit); ?>"><?php echo esc_html(mh_text($input['title'] ?? '')); ?></h3>
				<p class="font-body-sm text-body-sm text-on-surface-variant"><?php echo esc_html(mh_text($input['text'] ?? '')); ?></p>
			</a>

			<?php echo $connector; // phpcs:ignore WordPress.Security.EscapeOutput ?>

			<?php // Licensed newsroom hub: a flat square block with the brand ring. ?>
			<div class="relative z-10 flex flex-col items-center justify-center lg:col-span-4">
				<div class="flex <?php echo $small ? 'size-56 p-6' : 'size-64 p-8'; ?> flex-col items-center justify-center bg-primary-container text-center text-on-primary" data-bp-hub>
					<span class="mb-3 flex size-16 items-center justify-center bg-surface-container-lowest">
						<?php echo mh_ring('mh-bp__ring size-12'); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					</span>
					<span class="font-title-md text-title-md"><?php echo esc_html(mh_text($band['hub_label'] ?? '')); ?></span>
					<span class="mt-1 font-label-md text-label-md text-on-primary-container tabular-nums"><?php echo esc_html(mh_text($band['hub_note'] ?? '')); ?></span>
				</div>
			</div>

			<?php echo $connector; // phpcs:ignore WordPress.Security.EscapeOutput ?>

			<?php // Destinations. ?>
			<ol class="relative z-10 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:col-span-5">
				<?php foreach ($nodes as $n => $node): ?>
					<?php // An odd last destination takes the full row from the two-column width up. ?>
					<li<?php echo ($n === count($nodes) - 1 && count($nodes) % 2 === 1) ? ' class="sm:col-span-2"' : ''; ?>>
						<a class="group/node block h-full bg-(--mh-tone-inset) p-5" <?php echo mh_action_attrs($node); // phpcs:ignore WordPress.Security.EscapeOutput ?> data-bp-node="<?php echo (int) $n + 1; ?>">
							<span class="flex items-center justify-between font-label-md text-label-md text-primary-container"><span class="tabular-nums"><?php echo esc_html(sprintf('%02d', $n + 1)); ?></span><span aria-hidden="true"><?php echo esc_html(mh_arrow_out()); ?></span></span>
							<h3 class="mt-1 font-title-md text-title-md <?php echo esc_attr($lit); ?> tabular-nums"><?php echo esc_html(mh_text($node['title'])); ?></h3>
						</a>
					</li>
				<?php endforeach; ?>
			</ol>
		</div>

		<?php if (is_array($button) && !empty($button['title'])): ?>
			<div class="mt-12">
				<a class="inline-flex items-center gap-2 bg-primary-container px-8 py-3.5 font-label-lg text-label-lg text-on-primary transition-colors hover:bg-primary" <?php echo mh_link_attrs($button); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
					<span><?php echo esc_html($button['title']); ?></span>
					<span aria-hidden="true"><?php echo esc_html(mh_arrow()); ?></span>
				</a>
			</div>
		<?php endif; ?>

	</div>
</section>
