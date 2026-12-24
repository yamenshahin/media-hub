<?php
/**
 * Band: honors — the recognitions of Site facts as a list beside one pinned frame: the row on the reading line, or
 * under the pointer or holding focus, is the current one and its photograph shows in the frame
 * (data-reading-list="hover" + data-reading-mate, set by the script). Below 1024px there is no frame and each row
 * carries its own photograph. With no JS the first photograph shows and no row is marked.
 *
 * $args: see inc/bands.php. Fields: heading.
 */

if (!defined('ABSPATH')) {
	exit;
}

$band = $args['band'];
$title_id = $args['id'] . '-title';
$awards = mh_awards();
?>
<section class="mh-band w-full py-16 lg:py-28" id="<?php echo esc_attr($args['id']); ?>" data-band="honors" data-tone="<?php echo esc_attr($args['tone']); ?>" aria-labelledby="<?php echo esc_attr($title_id); ?>">
	<div class="max-w-[1360px] mx-auto px-4 md:px-8 lg:grid lg:grid-cols-12 lg:gap-x-16" data-reading-list="hover">

		<?php // The pinned frame repeats the rows' photographs, so its copies are decoration. ?>
		<div class="max-lg:hidden lg:order-2 lg:col-span-5">
			<div class="relative aspect-[5/4] overflow-hidden bg-(--mh-tone-inset) lg:sticky lg:top-32">
				<?php foreach ($awards as $award): ?>
					<?php mh_picture($award['photo'], ['class' => 'mh-honors__photo', 'alt' => '', 'attrs' => ['data-reading-mate' => true]]); ?>
				<?php endforeach; ?>
			</div>
		</div>

		<div class="lg:col-span-7">
			<h2 id="<?php echo esc_attr($title_id); ?>" class="font-display-lg text-display-lg-mobile text-ink md:text-display-lg"><?php echo esc_html(mh_text($band['heading'] ?? '')); ?></h2>
			<ol class="mh-honors mt-8 lg:mt-12">
				<?php foreach ($awards as $award): ?>
					<li class="mh-honors__row" data-reading-item>
						<div class="relative mb-5 aspect-[4/3] overflow-hidden bg-(--mh-tone-inset) lg:hidden"><?php mh_picture($award['photo'], ['class' => 'size-full origin-[50%_30%] scale-[1.2] object-cover', 'alt' => mh_text($award['photo_alt'])]); ?></div>
						<p class="mh-honors__label"><?php echo esc_html(mh_text($award['label'])); ?></p>
						<p class="mh-honors__text"><?php echo esc_html(mh_text($award['text'])); ?></p>
					</li>
				<?php endforeach; ?>
			</ol>
		</div>

	</div>
</section>
