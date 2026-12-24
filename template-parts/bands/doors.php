<?php
/**
 * Band: doors — a few prompts as wide strips, each on its own flat tone and each ending in its own way to act: a
 * text link (down to a band of this page, or on to another page), a button, or the direct ways of Site facts
 * (phone, WhatsApp, email). Nothing else on them. The band has no tone of its own: every prompt wears one
 * (class mh-tone), so its colours come from that tone's variables.
 *
 * $args: see inc/bands.php. Fields: label (name for screen readers), doors[] (question, text, tone, action
 * (link | button | contact), link, label_phone, label_whatsapp, label_email).
 */

if (!defined('ABSPATH')) {
	exit;
}

$band = $args['band'];
$doors = array_values(array_filter((array) ($band['doors'] ?? []), static fn($door) => is_array($door) && !empty($door['question'])));
$tones = ['sand', 'mustard', 'forest', 'canvas', 'stone'];
$label = mh_text($band['label'] ?? '');

$phone = (string) mh_site('phone');
$email = (string) mh_site('email');
$whatsapp = preg_replace('/\D+/', '', (string) mh_site('whatsapp', $phone));
// A lighter shade of the tone's own text colour, for a link that should not shout.
$soft = 'text-[color-mix(in_oklab,var(--mh-tone-fg)_80%,transparent)] decoration-[color-mix(in_oklab,var(--mh-tone-fg)_40%,transparent)]';
$figure = 'font-display-lg text-[1.625rem] leading-[1.4] font-bold text-(color:--mh-tone-fg) transition-colors hover:text-(color:--mh-tone-label)';
?>
<section class="w-full" id="<?php echo esc_attr($args['id']); ?>" data-band="doors"<?php echo $label !== '' ? ' aria-label="' . esc_attr($label) . '"' : ''; ?>>

	<?php foreach ($doors as $i => $door): ?>
		<?php
		$tone = in_array($door['tone'] ?? '', $tones, true) ? $door['tone'] : $tones[$i % 3];
		$dark = $tone === 'forest';
		$action = (string) ($door['action'] ?? 'link');
		$link = $door['link'] ?? null;
		$has_link = is_array($link) && !empty($link['title']) && !empty($link['url']);
		?>
		<article class="mh-tone w-full py-12 lg:py-20" data-tone="<?php echo esc_attr($tone); ?>">
			<div class="max-w-[1360px] mx-auto px-4 md:px-8 lg:grid lg:grid-cols-12 lg:items-start lg:gap-x-16">
				<div class="lg:col-span-6">
					<span class="font-label-lg text-label-lg text-(color:--mh-tone-label) tabular-nums" aria-hidden="true"><?php echo esc_html(sprintf('%02d', $i + 1)); ?></span>
					<h2 class="mt-3 font-display-lg text-[2rem] leading-[1.45] font-bold tracking-[-0.015em] text-balance lg:text-[3rem] lg:leading-[1.4]"><?php echo esc_html(mh_text($door['question'])); ?></h2>
				</div>
				<div class="mt-5 lg:col-span-6 lg:mt-9">
					<p class="max-w-xl font-body-lg text-body-lg text-(color:--mh-tone-muted) lg:text-body-xl"><?php echo esc_html(mh_text($door['text'] ?? '')); ?></p>

					<?php if ($action === 'contact'): ?>
						<dl class="mt-8 grid gap-6 sm:grid-cols-2">
							<?php if ($phone !== ''): ?>
								<div>
									<dt class="font-label-lg text-label-lg text-(color:--mh-tone-label)"><?php echo esc_html(mh_text($door['label_phone'] ?? '')); ?></dt>
									<dd class="mt-1.5 flex flex-wrap items-center gap-x-5 gap-y-2">
										<a class="<?php echo esc_attr($figure); ?> tabular-nums" href="<?php echo esc_url('tel:' . preg_replace('/[^\d+]+/', '', $phone)); ?>" dir="ltr"><?php echo esc_html($phone); ?></a>
										<?php if ($whatsapp !== '' && !empty($door['label_whatsapp'])): ?>
											<a class="font-label-lg text-label-lg <?php echo esc_attr($soft); ?> underline underline-offset-4 transition-colors hover:text-(color:--mh-tone-fg)" href="<?php echo esc_url('https://wa.me/' . $whatsapp); ?>" target="_blank" rel="noopener"><?php echo esc_html(mh_text($door['label_whatsapp'])); ?></a>
										<?php endif; ?>
									</dd>
								</div>
							<?php endif; ?>
							<?php if ($email !== ''): ?>
								<div>
									<dt class="font-label-lg text-label-lg text-(color:--mh-tone-label)"><?php echo esc_html(mh_text($door['label_email'] ?? '')); ?></dt>
									<dd class="mt-1.5"><a class="<?php echo esc_attr($figure); ?>" href="<?php echo esc_url('mailto:' . $email); ?>" dir="ltr"><?php echo esc_html($email); ?></a></dd>
								</div>
							<?php endif; ?>
						</dl>
					<?php elseif ($action === 'button' && $has_link): ?>
						<a class="mh-spark mt-7 inline-flex items-center gap-2.5 bg-(--mh-tone-cta-bg) px-7 py-4 font-label-lg text-label-lg whitespace-nowrap text-(color:--mh-tone-cta-fg) transition-colors hover:bg-(--mh-tone-cta-hover)" <?php echo mh_link_attrs($link); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
							<span><?php echo esc_html($link['title']); ?></span>
							<?php echo mh_bird('mh-bird h-3 w-auto shrink-0 ' . ($dark ? 'text-primary-container' : 'text-secondary-fixed')); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						</a>
					<?php elseif ($has_link): ?>
						<?php // A link into this page points down and nods; a link to another page points forward. ?>
						<a class="mt-7 inline-flex items-center gap-2 font-label-lg text-label-lg transition-colors <?php echo $dark ? 'text-secondary-fixed hover:text-white' : 'text-primary-container hover:text-primary'; ?>" <?php echo mh_link_attrs($link); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
							<span><?php echo esc_html($link['title']); ?></span>
							<?php if (strpos(mh_local_url($link['url']), '#') === 0): ?>
								<span class="mh-cue-arrow" aria-hidden="true">↓</span>
							<?php else: ?>
								<span aria-hidden="true"><?php echo esc_html(mh_arrow()); ?></span>
							<?php endif; ?>
						</a>
					<?php endif; ?>
				</div>
			</div>
		</article>
	<?php endforeach; ?>

</section>
