<?php
/**
 * Band: person — one public figure: a label, the name at display size, a line, a few figure lines and a note,
 * beside a picture (calm zoom under the pointer).
 *
 * $args: see inc/bands.php. Fields: label, name, line, figures[] (before, figure, after), note, picture, picture_alt.
 */

if (!defined('ABSPATH')) {
	exit;
}

$band = $args['band'];
$title_id = $args['id'] . '-title';
$figures = array_values(array_filter((array) ($band['figures'] ?? []), static fn($figure) => is_array($figure) && !empty($figure['figure'])));
$picture = (int) ($band['picture'] ?? 0);
$name = mh_text($band['name'] ?? '');
?>
<section class="mh-band w-full py-16 lg:py-28" id="<?php echo esc_attr($args['id']); ?>" data-band="person" data-tone="<?php echo esc_attr($args['tone']); ?>" aria-labelledby="<?php echo esc_attr($title_id); ?>">
	<div class="max-w-[1360px] mx-auto px-4 md:px-8 lg:grid lg:grid-cols-12 lg:items-center lg:gap-x-16">

		<div class="lg:col-span-7">
			<?php if (!empty($band['label'])): ?>
				<p class="font-title-md text-title-md text-(color:--mh-tone-label)"><?php echo esc_html(mh_text($band['label'])); ?></p>
			<?php endif; ?>
			<h2 id="<?php echo esc_attr($title_id); ?>" class="mt-3 font-display-lg text-[3.25rem] leading-[1.3] font-bold tracking-[-0.02em] sm:text-[4.5rem] lg:text-[length:clamp(5rem,8vw,7.5rem)]"><?php echo esc_html($name); ?></h2>
			<?php if (!empty($band['line'])): ?>
				<p class="mt-5 max-w-2xl font-headline-sm text-title-lg text-ink lg:text-headline-md lg:leading-[1.6]"><?php echo esc_html(mh_text($band['line'])); ?></p>
			<?php endif; ?>
			<?php if ($figures): ?>
				<div class="mt-9 flex flex-wrap gap-x-12 gap-y-5 font-title-lg text-title-lg">
					<?php foreach ($figures as $figure): ?>
						<p><?php echo esc_html(mh_text($figure['before'] ?? '')); ?> <strong class="mx-1 font-display-lg text-[2.5rem] leading-none font-bold text-primary-container tabular-nums" dir="ltr"><?php echo esc_html(mh_text($figure['figure'])); ?></strong> <?php echo esc_html(mh_text($figure['after'] ?? '')); ?></p>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<?php if (!empty($band['note'])): ?>
				<p class="mt-3 font-body-md text-body-md text-on-surface-variant"><?php echo esc_html(mh_text($band['note'])); ?></p>
			<?php endif; ?>
		</div>

		<?php if ($picture): ?>
			<div class="group mt-12 lg:col-span-5 lg:mt-0">
				<?php mh_picture($picture, ['class' => 'w-full transition-transform duration-700 ease-out group-hover:scale-[1.03]', 'alt' => mh_text($band['picture_alt'] ?? '') ?: $name]); ?>
			</div>
		<?php endif; ?>

	</div>
</section>
