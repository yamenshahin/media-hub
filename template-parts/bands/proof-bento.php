<?php
/**
 * Band: proof, look "bento" — an asymmetric media bento with its heading for screen readers only: a 7/5 top row
 * (wide reel · first counter over the award tile) and a 4/5/3 bottom row (two reels · second counter). The award
 * tile carries a bird watermark and a sheen on hover. Called from proof.php, which prepares $args.
 */

if (!defined('ABSPATH')) {
	exit;
}

$band = $args['band'];
[$one, $two] = $args['counters'];
$figure = $args['figure'];
$reels = $args['reels'];
$frame = 'relative overflow-hidden bg-surface-container';
$picture = 'absolute inset-0 size-full object-cover';
?>
<section class="mh-band w-full py-14 lg:py-24" id="<?php echo esc_attr($args['id']); ?>" data-band="proof" data-tone="<?php echo esc_attr($args['tone']); ?>" aria-labelledby="<?php echo esc_attr($args['title_id']); ?>" data-mh-inview>
	<div class="max-w-[1360px] mx-auto px-4 md:px-8">

		<h2 class="sr-only" id="<?php echo esc_attr($args['title_id']); ?>"><?php echo esc_html(mh_text($band['heading'] ?? '')); ?></h2>

		<div class="grid grid-cols-1 gap-6 md:grid-cols-12">
			<?php mh_reel($reels[0], ['class' => $frame . ' min-h-[340px] md:col-span-7', 'img_class' => $picture]); ?>
			<div class="flex flex-col gap-6 md:col-span-5">
				<div class="flex flex-1 flex-col justify-center bg-primary-container p-8 text-on-primary" data-mh-inview="once">
					<div class="my-2 font-display-lg text-headline-lg tabular-nums xl:text-display-lg"><?php echo $figure($one); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
					<span class="font-body-md text-body-md"><?php echo esc_html(mh_text($one['label'] ?? '')); ?></span>
				</div>
				<div class="mh-spark flex flex-col justify-center bg-brass p-8 text-ink">
					<?php echo $args['bird']; // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<div>
						<p class="font-title-lg text-title-lg"><?php echo esc_html($args['award']); ?></p>
					</div>
				</div>
			</div>
			<?php mh_reel($reels[1], ['class' => $frame . ' h-64 md:col-span-4', 'img_class' => $picture]); ?>
			<?php mh_reel($reels[2], ['class' => $frame . ' h-64 md:col-span-5', 'img_class' => $picture]); ?>
			<div class="flex flex-col justify-center bg-(--mh-tone-inset) p-6 md:col-span-3" data-mh-inview="once">
				<div class="font-headline-lg text-headline-lg text-primary-container tabular-nums"><?php echo $figure($two); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
				<span class="mt-1 font-body-md text-body-md text-on-surface-variant"><?php echo esc_html(mh_text($two['label'] ?? '')); ?></span>
			</div>
		</div>

	</div>
</section>
