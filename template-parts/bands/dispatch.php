<?php
/**
 * Band: dispatch — "what happens after you order": an interactive dispatch engine set directly on the band.
 *
 * The flow runs input (start side) → licensed hub → outputs (end side). Three inputs (a news item, an event, a
 * video) and four outputs (owned platforms, the press, languages, video); which outputs an input lights is part
 * of the drawing and set below. Each input button names its hub line (data-stage) and its outputs
 * (data-outputs). On desktop the script draws the wires in the <svg> between the real card positions and flies
 * the packets along them; below 1024px the two .mh-vlink connectors carry the flow instead.
 *
 * $args: see inc/bands.php. Fields: heading, intro, inputs[3] (label, stage), hub_title, hub_note,
 * outputs[4] (label, figure).
 */

if (!defined('ABSPATH')) {
	exit;
}

$band = $args['band'];
$title_id = $args['id'] . '-title';
$inputs = array_values(array_filter((array) ($band['inputs'] ?? []), 'is_array'));
$outputs = array_values(array_filter((array) ($band['outputs'] ?? []), 'is_array'));

// The drawing: the inputs in order, each with the outputs it reaches; the outputs in order.
$input_keys = ['news' => 'platforms press languages', 'event' => 'platforms press video', 'video' => 'platforms languages video'];
$output_keys = ['platforms', 'press', 'languages', 'video'];
$first_outputs = explode(' ', reset($input_keys));
$connector = '<div class="mh-vlink lg:hidden" aria-hidden="true"><span class="mh-vlink__dash"></span><span class="mh-packet"></span></div>';
?>
<section class="mh-band w-full py-14 lg:py-24" id="<?php echo esc_attr($args['id']); ?>" data-band="dispatch" data-tone="<?php echo esc_attr($args['tone']); ?>" aria-labelledby="<?php echo esc_attr($title_id); ?>" data-mh-inview>
	<div class="max-w-[1360px] mx-auto px-4 md:px-8">

		<div class="mb-12">
			<h2 id="<?php echo esc_attr($title_id); ?>" class="font-headline-lg text-headline-lg-mobile md:text-headline-lg text-ink"><?php echo esc_html(mh_text($band['heading'] ?? '')); ?></h2>
			<p class="mt-2 max-w-xl font-body-md text-body-md text-on-surface-variant tabular-nums"><?php echo esc_html(mh_text($band['intro'] ?? '')); ?></p>
		</div>

		<div class="relative grid grid-cols-1 items-center gap-3 lg:grid-cols-12 lg:gap-8" data-dispatch-board>

			<svg class="mh-dist__svg pointer-events-none absolute inset-0 hidden size-full lg:block" fill="none" aria-hidden="true">
				<?php foreach (array_keys($input_keys) as $key): ?>
					<path class="mh-wire" data-wire-in="<?php echo esc_attr($key); ?>"/>
				<?php endforeach; ?>
				<?php foreach ($output_keys as $key): ?>
					<path class="mh-wire" data-wire-out="<?php echo esc_attr($key); ?>"/>
				<?php endforeach; ?>
			</svg>
			<div class="mh-dist__packets pointer-events-none absolute inset-0 z-20 hidden lg:block" aria-hidden="true">
				<span class="mh-packet"></span>
				<span class="mh-packet"></span>
				<span class="mh-packet"></span>
				<span class="mh-packet"></span>
				<span class="mh-packet"></span>
			</div>

			<?php // Inputs: the client's payload. ?>
			<div class="relative z-10 flex flex-col items-stretch gap-3 lg:col-span-3 lg:gap-4" role="group" aria-label="<?php esc_attr_e('Choose your content', 'media-hub'); ?>">
				<?php $n = 0; ?>
				<?php foreach ($input_keys as $key => $reaches): ?>
					<?php $input = $inputs[$n] ?? []; ?>
					<button class="dispatch-input w-full bg-(--mh-tone-inset) p-5 text-start font-title-md text-title-md text-ink transition-colors duration-300 aria-[pressed=false]:hover:bg-surface-container-highest aria-pressed:bg-primary-container aria-pressed:text-on-primary" type="button"
						aria-pressed="<?php echo $n === 0 ? 'true' : 'false'; ?>" data-payload="<?php echo esc_attr($key); ?>" data-stage="<?php echo esc_attr(mh_text($input['stage'] ?? '')); ?>" data-outputs="<?php echo esc_attr($reaches); ?>"><?php echo esc_html(mh_text($input['label'] ?? '')); ?></button>
					<?php $n++; ?>
				<?php endforeach; ?>
			</div>

			<?php echo $connector; // phpcs:ignore WordPress.Security.EscapeOutput ?>

			<?php // Hub: the licensed newsroom and studio. ?>
			<div class="relative z-10 flex flex-col items-center justify-center lg:col-span-5 lg:py-6">
				<div class="relative w-full max-w-sm bg-primary-container p-8 text-center text-on-primary" data-dispatch-hub>
					<span class="mh-hub__ring" aria-hidden="true"></span>
					<svg class="mh-hub__bird mx-auto mb-3 h-3.5 w-auto text-secondary-fixed" viewBox="0 0 40 18" fill="currentColor" aria-hidden="true"><use href="#mh-bird"/></svg>
					<h3 class="font-title-lg text-title-lg"><?php echo esc_html(mh_text($band['hub_title'] ?? '')); ?></h3>
					<p class="mt-1 font-label-md text-label-md text-on-primary/75 tabular-nums"><?php echo esc_html(mh_text($band['hub_note'] ?? '')); ?></p>
					<p class="mt-4 overflow-hidden font-label-lg text-label-lg text-primary-fixed" aria-live="polite"><span class="inline-block" data-dispatch-stage><?php echo esc_html(mh_text($inputs[0]['stage'] ?? '')); ?></span></p>
				</div>
			</div>

			<?php echo $connector; // phpcs:ignore WordPress.Security.EscapeOutput ?>

			<?php // Outputs: lit (data-lit) as each packet arrives. ?>
			<div class="relative z-10 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:col-span-4 lg:grid-cols-1">
				<?php foreach ($output_keys as $n => $key): ?>
					<?php $output = $outputs[$n] ?? []; ?>
					<div class="dispatch-output relative flex items-center justify-between gap-3 bg-(--mh-tone-inset)/55 p-5 text-ink/60 transition-[background-color,box-shadow,color] duration-500 data-[lit=true]:bg-(--mh-tone-inset) data-[lit=true]:text-ink data-[lit=true]:shadow-sm"
						data-output="<?php echo esc_attr($key); ?>" data-lit="<?php echo in_array($key, $first_outputs, true) ? 'true' : 'false'; ?>">
						<span class="mh-arrival" aria-hidden="true"></span>
						<span class="font-label-lg text-label-lg"><?php echo esc_html(mh_text($output['label'] ?? '')); ?></span>
						<?php if (!empty($output['figure'])): ?>
							<span class="shrink-0 font-label-md text-label-md text-primary-container tabular-nums"><?php echo esc_html(mh_text($output['figure'])); ?></span>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>

		</div>

	</div>
</section>
