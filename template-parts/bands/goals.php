<?php
/**
 * Band: goals — "start from your goal", on deep forest: things a visitor may want, set large. Picking one opens the
 * two or three services closest to it, each a link to its page with its "from" price. Native <details> with one
 * name, so one is open at a time and it works without script. From 1024px the open goal's services sit in a light
 * panel beside the list; under that they open under the goal itself. A bird marks the open goal.
 *
 * $args: see inc/bands.php. Fields: heading, text, lead, goals[] (say, picks: service IDs).
 */

if (!defined('ABSPATH')) {
	exit;
}

$band = $args['band'];
$title_id = $args['id'] . '-title';
$bird = '<svg class="mh-goal__bird" viewBox="0 0 40 18" fill="currentColor"><use href="#mh-bird"/></svg>';
$goals = [];
foreach ((array) ($band['goals'] ?? []) as $goal) {
	$picks = array_values(array_filter(array_map('mh_service', (array) ($goal['picks'] ?? []))));
	if (is_array($goal) && !empty($goal['say']) && $picks) {
		$goals[] = ['say' => $goal['say'], 'picks' => $picks];
	}
}
if (!$goals) {
	return;
}
?>
<section class="w-full bg-forest py-14 text-on-tertiary lg:py-24" id="<?php echo esc_attr($args['id']); ?>" data-band="goals" aria-labelledby="<?php echo esc_attr($title_id); ?>">
	<div class="max-w-[1360px] mx-auto px-4 md:px-8">
		<h2 id="<?php echo esc_attr($title_id); ?>" class="mh-goals__title font-headline-lg text-headline-lg-mobile md:text-headline-lg lg:text-display-lg"><?php echo esc_html(mh_text($band['heading'] ?? '')); ?></h2>
		<p class="mt-3 max-w-xl font-body-lg text-body-lg opacity-80"><?php echo esc_html(mh_text($band['text'] ?? '')); ?></p>
		<div class="mh-goals mt-10 lg:mt-14">
			<?php foreach ($goals as $i => $goal): ?>
				<details class="mh-goal" name="<?php echo esc_attr($args['id']); ?>-goal"<?php echo $i === 0 ? ' open' : ''; ?>>
					<summary><span class="mh-goal__no" aria-hidden="true"><span class="mh-goal__digits"><?php echo esc_html(sprintf('%02d', $i + 1)); ?></span><?php echo $bird; // phpcs:ignore WordPress.Security.EscapeOutput ?></span><span class="mh-goal__say"><?php echo esc_html(mh_text($goal['say'])); ?></span><span class="mh-goal__mark" aria-hidden="true"></span></summary>
					<div class="mh-goal__picks">
						<p class="mh-goal__lead"><?php echo esc_html(mh_text($band['lead'] ?? '')); ?></p>
						<?php foreach ($goal['picks'] as $k => $service): ?>
							<a class="mh-goal__pick" style="--k:<?php echo (int) $k; ?>" href="<?php echo esc_url($service['url']); ?>"><span class="mh-goal__name"><?php echo esc_html($service['name']); ?></span><span class="mh-goal__price"><?php echo esc_html(mh_service_from_label($service['from'])); ?></span><span class="mh-goal__go" aria-hidden="true"><?php echo esc_html(mh_arrow()); ?></span></a>
						<?php endforeach; ?>
					</div>
				</details>
			<?php endforeach; ?>
		</div>
	</div>
</section>
