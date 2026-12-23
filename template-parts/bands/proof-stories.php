<?php
/**
 * Band: proof, look "stories" — heading and intro; a wide reel beside the two counters; two reels and the award
 * line; two featured case studies. No buttons. Called from proof.php, which prepares $args.
 */

if (!defined('ABSPATH')) {
	exit;
}

$band = $args['band'];
[$one, $two] = $args['counters'];
$figure = $args['figure'];
$reels = $args['reels'];
$cases = array_values(array_filter(array_map('mh_case', (array) ($band['cases'] ?? []))));
$frame = 'relative overflow-hidden bg-(--mh-tone-inset)';
$picture = 'absolute inset-0 size-full object-cover';
?>
<section class="mh-band w-full py-14 lg:py-24" id="<?php echo esc_attr($args['id']); ?>" data-band="proof" data-tone="<?php echo esc_attr($args['tone']); ?>" aria-labelledby="<?php echo esc_attr($args['title_id']); ?>" data-mh-inview>
	<div class="max-w-[1360px] mx-auto px-4 md:px-8">

		<div class="mb-10">
			<h2 id="<?php echo esc_attr($args['title_id']); ?>" class="font-headline-lg text-headline-lg-mobile md:text-headline-lg text-ink"><?php echo esc_html(mh_text($band['heading'] ?? '')); ?></h2>
			<p class="mt-2 max-w-xl font-body-md text-body-md text-on-surface-variant"><?php echo esc_html(mh_text($band['intro'] ?? '')); ?></p>
		</div>

		<div class="grid grid-cols-1 gap-5 md:grid-cols-12">
			<?php mh_reel($reels[0], ['class' => $frame . ' aspect-[16/10] md:col-span-7', 'img_class' => $picture]); ?>
			<div class="flex flex-col gap-5 md:col-span-5">
				<div class="flex flex-1 flex-col justify-center bg-primary-container p-8 text-on-primary" data-mh-inview="once">
					<div class="font-display-lg text-headline-lg tabular-nums xl:text-display-lg"><?php echo $figure($one); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
					<p class="mt-1 font-body-md text-body-md text-on-primary/90"><?php echo esc_html(mh_text($one['label'] ?? '')); ?></p>
				</div>
				<div class="flex flex-1 flex-col justify-center bg-(--mh-tone-inset) p-8 text-ink" data-mh-inview="once">
					<div class="font-display-lg text-headline-lg text-primary-container tabular-nums xl:text-display-lg"><?php echo $figure($two); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
					<p class="mt-1 font-body-md text-body-md text-on-surface-variant"><?php echo esc_html(mh_text($two['label'] ?? '')); ?></p>
				</div>
			</div>
			<?php mh_reel($reels[1], ['class' => $frame . ' h-72 md:col-span-4', 'img_class' => $picture]); ?>
			<?php mh_reel($reels[2], ['class' => $frame . ' h-72 md:col-span-4', 'img_class' => $picture]); ?>
			<div class="flex flex-col justify-center bg-brass p-8 text-ink md:col-span-4">
				<p class="font-title-lg text-title-lg"><?php echo esc_html($args['award']); ?></p>
			</div>
			<?php if (isset($cases[0])): ?>
				<article class="bg-surface-container-lowest md:col-span-7">
					<div class="aspect-video overflow-hidden bg-sand">
						<?php mh_picture($cases[0]['image'], ['class' => 'size-full object-cover']); ?>
					</div>
					<div class="p-6">
						<h3 class="font-title-lg text-title-lg text-ink"><?php echo esc_html($cases[0]['title']); ?></h3>
						<p class="mt-1 font-body-md text-body-md text-primary-container tabular-nums"><?php echo esc_html(mh_text($cases[0]['result'])); ?></p>
					</div>
				</article>
			<?php endif; ?>
			<?php if (isset($cases[1])): ?>
				<article class="flex flex-col bg-surface-container-lowest md:col-span-5">
					<div class="relative aspect-[4/3] overflow-hidden bg-sand md:aspect-auto md:flex-1">
						<?php mh_picture($cases[1]['image'], ['class' => 'size-full object-cover md:absolute md:inset-0']); ?>
					</div>
					<div class="p-6">
						<h3 class="font-title-lg text-title-lg text-ink"><?php echo esc_html($cases[1]['title']); ?></h3>
						<p class="mt-1 font-body-md text-body-md text-primary-container tabular-nums"><?php echo esc_html(mh_text($cases[1]['result'])); ?></p>
					</div>
				</article>
			<?php endif; ?>
		</div>

	</div>
</section>
