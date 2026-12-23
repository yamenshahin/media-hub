<?php
/**
 * Band: talent — a headline with a hand-drawn stroke under one word (drawn the first time it is seen), the
 * showreel card, and two small live scenes (a chat and an editorial review).
 *
 * Showreel card (.mh-cine): at rest the reel loops under a scrim beside the copy panel. The button (data-playing
 * on the card, set by the script) slides the panel away, clears the scrim and docks itself at the bottom as the
 * close control; leaving the screen or Escape returns the card to rest. Below 1024px the reel sits on top and
 * the panel under it.
 *
 * Live scenes: each plays a short loop of steps while it is on screen (data-seq / data-seq-step, run by the
 * script); without JS they show their last frame. Their sentences are fields; they are decoration for assistive
 * technology (aria-hidden).
 *
 * $args: see inc/bands.php. Fields: headline (*word* marks the underlined word), showreel (reel + title, accent,
 * text, credits[]), chat (title, accent, text, room, members, messages[] (from, who, text), placeholder),
 * review (title, accent, text, items[] (text), stamp).
 */

if (!defined('ABSPATH')) {
	exit;
}

$band = $args['band'];
$title_id = $args['id'] . '-title';
$showreel = (array) ($band['showreel'] ?? []);
$chat = (array) ($band['chat'] ?? []);
$review = (array) ($band['review'] ?? []);

// "one *word* here" → the word between asterisks carries the stroke.
$headline = esc_html(mh_text($band['headline'] ?? ''));
$stroke = '<svg viewBox="0 0 100 18" preserveAspectRatio="none" aria-hidden="true"><path pathLength="1" d="M98 7C70 1 32 2 3 8"/><path pathLength="1" d="M82 14C64 10 42 10 22 13"/></svg>';
$headline = preg_replace('/\*([^*]+)\*/u', '<span class="mh-swoosh">$1' . $stroke . '</span>', $headline, 1);

$credits = array_filter(array_column((array) ($showreel['credits'] ?? []), 'text'));
$messages = array_values(array_filter((array) ($chat['messages'] ?? []), static fn($message) => is_array($message) && !empty($message['text'])));
$items = array_values(array_filter(array_column((array) ($review['items'] ?? []), 'text')));
$pins = ['end-3 top-3', 'start-6 top-[42%]', 'bottom-4 start-10']; // where the review's numbered pins sit on the draft
$scene_title = 'font-headline-md text-headline-md text-ink md:text-headline-lg md:leading-[1.3]';
$scene_text = 'mt-3 max-w-lg font-body-lg text-body-lg text-on-surface-variant';
?>
<section class="mh-band w-full py-16 lg:py-28" id="<?php echo esc_attr($args['id']); ?>" data-band="talent" data-tone="<?php echo esc_attr($args['tone']); ?>" aria-labelledby="<?php echo esc_attr($title_id); ?>">
	<div class="max-w-[1360px] mx-auto px-4 md:px-8">

		<?php // leading 1.5: the stroke sits under the word's baseline and needs the room. ?>
		<h2 id="<?php echo esc_attr($title_id); ?>" class="mx-auto max-w-4xl text-center font-display-lg text-display-lg-mobile leading-[1.5] text-balance text-ink md:text-display-lg md:leading-[1.5]" data-mh-inview="once"><?php echo $headline; // phpcs:ignore WordPress.Security.EscapeOutput ?></h2>

		<div class="mh-cine mt-10 bg-forest text-on-tertiary lg:mt-14" data-playing="false" data-mh-inview>
			<?php mh_reel($showreel, ['class' => 'mh-cine__reel bg-tertiary']); ?>
			<span class="mh-cine__scrim" aria-hidden="true"></span>
			<div class="mh-cine__panel">
				<h3 class="font-headline-md text-headline-md text-balance md:text-headline-lg md:leading-[1.3]"><?php echo esc_html(mh_text($showreel['title'] ?? '')); ?> <span class="block font-medium text-secondary-fixed"><?php echo esc_html(mh_text($showreel['accent'] ?? '')); ?></span></h3>
				<p class="mt-4 max-w-lg font-body-lg text-body-lg text-on-tertiary/85"><?php echo esc_html(mh_text($showreel['text'] ?? '')); ?></p>
				<?php if ($credits): ?>
					<ul class="mt-6 flex max-w-lg flex-wrap gap-x-5 gap-y-2.5 font-label-lg text-label-lg">
						<?php foreach ($credits as $credit): ?>
							<li class="inline-flex items-center gap-1.5"><svg class="size-4 text-primary-fixed" viewBox="0 0 22 22" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M5 11.5l4 4L17 7"/></svg><?php echo esc_html(mh_text($credit)); ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>
			<button class="mh-cine__play font-label-lg text-label-lg" type="button" aria-pressed="false" data-cine-toggle
				data-label-play="<?php esc_attr_e('Watch the reel', 'media-hub'); ?>" data-label-pause="<?php esc_attr_e('Close the reel', 'media-hub'); ?>">
				<span class="mh-cine__glyph" aria-hidden="true"></span>
				<span data-cine-label><?php esc_html_e('Watch the reel', 'media-hub'); ?></span>
			</button>
		</div>

		<div class="mt-5 grid grid-cols-1 gap-5 lg:grid-cols-12">

			<article class="flex flex-col gap-8 bg-stone p-6 sm:p-10 lg:col-span-7">
				<div>
					<h3 class="<?php echo esc_attr($scene_title); ?>"><?php echo esc_html(mh_text($chat['title'] ?? '')); ?> <span class="block font-medium text-primary"><?php echo esc_html(mh_text($chat['accent'] ?? '')); ?></span></h3>
					<p class="<?php echo esc_attr($scene_text); ?>"><?php echo esc_html(mh_text($chat['text'] ?? '')); ?></p>
				</div>
				<div class="mh-chat mt-auto bg-surface-container-lowest" data-seq data-seq-pace="1300" data-seq-hold="3400" aria-hidden="true">
					<div class="flex items-center justify-between gap-3 bg-ink px-4 py-3 text-surface">
						<span class="font-label-lg text-label-lg"><?php echo esc_html(mh_text($chat['room'] ?? '')); ?></span>
						<span class="font-label-md text-label-md opacity-70"><?php echo esc_html(mh_text($chat['members'] ?? '')); ?></span>
					</div>
					<div class="mh-chat__thread px-4 pb-1">
						<?php foreach ($messages as $n => $message): ?>
							<div class="mh-chat__msg" data-seq-step="<?php echo (int) $n + 1; ?>">
								<?php if (($message['from'] ?? '') === 'team'): ?>
									<div class="mh-chat__in mh-chat__in--team"><span class="mh-chat__who"><?php echo esc_html(mh_text($message['who'] ?? '')); ?></span><p class="mh-chat__bubble"><?php echo esc_html(mh_text($message['text'])); ?></p></div>
								<?php else: ?>
									<div class="mh-chat__in"><p class="mh-chat__bubble mh-chat__bubble--me"><?php echo esc_html(mh_text($message['text'])); ?></p></div>
								<?php endif; ?>
							</div>
						<?php endforeach; ?>
					</div>
					<div class="flex items-center gap-3 px-4 pb-4 pt-2">
						<span class="flex-1 bg-sand px-3 py-2 font-body-sm text-body-sm text-outline"><?php echo esc_html(mh_text($chat['placeholder'] ?? '')); ?></span>
						<span class="flex size-9 shrink-0 items-center justify-center bg-primary-container text-on-primary"><?php echo esc_html(mh_arrow()); ?></span>
					</div>
				</div>
			</article>

			<article class="flex flex-col gap-8 bg-tertiary-fixed p-6 sm:p-10 lg:col-span-5">
				<div>
					<h3 class="<?php echo esc_attr($scene_title); ?>"><?php echo esc_html(mh_text($review['title'] ?? '')); ?> <span class="block font-medium text-tertiary"><?php echo esc_html(mh_text($review['accent'] ?? '')); ?></span></h3>
					<p class="<?php echo esc_attr($scene_text); ?>"><?php echo esc_html(mh_text($review['text'] ?? '')); ?></p>
				</div>
				<div class="mh-review mt-auto grid grid-cols-1 items-center gap-4 sm:grid-cols-[minmax(0,1fr)_auto]" data-seq data-seq-pace="900" data-seq-hold="3000" aria-hidden="true">
					<div class="relative bg-surface-container-lowest p-4">
						<span class="block h-3 w-4/5 bg-ink"></span>
						<span class="mt-2 block h-3 w-1/2 bg-ink"></span>
						<span class="mt-4 block aspect-video bg-sand"></span>
						<span class="mt-4 block h-1.5 bg-ink/15"></span>
						<span class="mt-2 block h-1.5 bg-ink/15"></span>
						<span class="mt-2 block h-1.5 w-2/3 bg-ink/15"></span>
						<?php foreach ($items as $n => $item): ?>
							<?php if (isset($pins[$n])): ?>
								<span class="mh-review__pin <?php echo esc_attr($pins[$n]); ?>" data-seq-step="<?php echo (int) $n + 1; ?>"><?php echo (int) $n + 1; ?></span>
							<?php endif; ?>
						<?php endforeach; ?>
						<span class="mh-review__stamp font-label-lg text-label-lg" data-seq-step="<?php echo count($items) + 1; ?>"><?php echo esc_html(mh_text($review['stamp'] ?? '')); ?></span>
					</div>
					<ul class="flex flex-col gap-2 font-label-lg text-label-lg text-ink">
						<?php foreach ($items as $n => $item): ?>
							<li class="mh-review__item" data-seq-step="<?php echo (int) $n + 1; ?>"><span class="mh-review__box"><svg viewBox="0 0 22 22" aria-hidden="true"><?php echo mh_check_path(); // phpcs:ignore WordPress.Security.EscapeOutput ?></svg></span><?php echo esc_html(mh_text($item)); ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
			</article>

		</div>

	</div>
</section>
