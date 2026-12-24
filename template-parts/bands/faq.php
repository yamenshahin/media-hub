<?php
/**
 * Band: faq — the service's own questions: native <details>, one open at a time (same name), the plus turns into a
 * cross. The pinned column carries the title and the way to the order form.
 *
 * $args: see inc/bands.php. Fields: service (questions: question, answer), words (faq_heading, faq_text,
 * faq_link_label).
 */

if (!defined('ABSPATH')) {
	exit;
}

$service = $args['band']['service'];
$words = (array) ($args['band']['words'] ?? []);
$title_id = $args['id'] . '-title';
?>
<section class="w-full bg-canvas py-14 lg:py-28" id="<?php echo esc_attr($args['id']); ?>" data-band="faq" aria-labelledby="<?php echo esc_attr($title_id); ?>">
	<div class="max-w-[1360px] mx-auto grid grid-cols-1 gap-10 px-4 md:px-8 lg:grid-cols-12 lg:gap-8">
		<div class="lg:col-span-4">
			<div class="lg:sticky lg:top-28">
				<h2 id="<?php echo esc_attr($title_id); ?>" class="font-headline-lg text-headline-lg-mobile text-ink md:text-headline-lg lg:text-display-lg"><?php echo esc_html(mh_text($words['faq_heading'] ?? '')); ?></h2>
				<?php if (!empty($words['faq_link_label'])): ?>
					<p class="mt-4 max-w-sm font-body-lg text-body-lg text-on-surface-variant"><?php echo esc_html(mh_text($words['faq_text'] ?? '')); ?> <a class="text-ink underline decoration-brass decoration-2 underline-offset-8 transition-colors duration-200 hover:text-primary-container" href="<?php echo esc_url(mh_band_url('request')); ?>"><?php echo esc_html(mh_text($words['faq_link_label'])); ?></a></p>
				<?php endif; ?>
			</div>
		</div>
		<div class="lg:col-span-8">
			<?php foreach ($service['questions'] as $i => $question): ?>
				<details class="mh-faq__item" name="<?php echo esc_attr($args['id']); ?>-question"<?php echo $i === 0 ? ' open' : ''; ?>>
					<summary><span class="font-headline-sm text-title-lg text-ink md:text-headline-sm"><?php echo esc_html(mh_service_text($question['question'], $service)); ?></span></summary>
					<p><?php echo esc_html(mh_service_text($question['answer'], $service)); ?></p>
				</details>
			<?php endforeach; ?>
		</div>
	</div>
</section>
