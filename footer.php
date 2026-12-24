<?php
/**
 * Site footer: the logo, the phone number and the email, the copyright line with the links under it, and the
 * footer menu. Content on the 1360px lines. A page with a closed header (a landing page) shows its own footer
 * menu and no links under the copyright line; the phone number and the email are in every footer.
 */

if (!defined('ABSPATH')) {
	exit;
}

$closed = mh_closed_header();
$menu = $closed ? $closed['footer_menu'] : mh_menu_items('footer');
$legal = mh_text(mh_site('legal_line'));
$phone = (string) mh_site('phone');
$email = (string) mh_site('email');
$links = [];
foreach ($closed ? [] : (array) mh_site('legal_links', []) as $row) {
	if (is_array($row) && is_array($row['link'] ?? null) && !empty($row['link']['url']) && !empty($row['link']['title'])) {
		$links[] = $row['link'];
	}
}
$quiet = 'text-on-surface-variant transition-colors duration-200 hover:text-primary-container';
?>

	<footer class="w-full bg-canvas py-10">
		<div class="max-w-[1360px] mx-auto px-4 md:px-8 flex flex-col items-start justify-between gap-6 md:flex-row md:items-start">
			<div class="flex flex-col gap-3">
				<?php mh_logo(['class' => 'gap-3 self-start', 'lazy' => true]); ?>
				<?php if ($phone !== '' || $email !== ''): ?>
					<p class="flex flex-wrap gap-x-5 gap-y-1 font-label-lg text-label-lg tabular-nums">
						<?php if ($phone !== ''): ?>
							<a class="<?php echo esc_attr($quiet); ?>" href="<?php echo esc_url('tel:' . preg_replace('/[^0-9+]/', '', $phone)); ?>" dir="ltr"><?php echo esc_html($phone); ?></a>
						<?php endif; ?>
						<?php if ($email !== ''): ?>
							<a class="<?php echo esc_attr($quiet); ?>" href="<?php echo esc_url('mailto:' . $email); ?>" dir="ltr"><?php echo esc_html($email); ?></a>
						<?php endif; ?>
					</p>
				<?php endif; ?>
				<p class="font-body-sm text-body-sm text-on-surface-variant tabular-nums">&copy; <?php echo esc_html(wp_date('Y')); ?> <?php echo esc_html(get_bloginfo('name')); ?><?php echo $legal !== '' ? ' · ' . esc_html($legal) : ''; ?></p>
				<?php if ($links): ?>
					<p class="flex flex-wrap gap-x-5 gap-y-1 font-body-sm text-body-sm">
						<?php foreach ($links as $link): ?>
							<a class="<?php echo esc_attr($quiet); ?>" <?php echo mh_link_attrs($link); // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php echo esc_html($link['title']); ?></a>
						<?php endforeach; ?>
					</p>
				<?php endif; ?>
			</div>

			<?php if ($menu): ?>
				<nav class="flex flex-wrap gap-x-6 gap-y-2 font-label-lg text-label-lg md:pt-5" aria-label="<?php esc_attr_e('Footer menu', 'media-hub'); ?>">
					<?php foreach ($menu as $item): ?>
						<a class="<?php echo esc_attr($quiet); ?>" href="<?php echo esc_url($item['url']); ?>"><?php echo esc_html($item['title']); ?></a>
					<?php endforeach; ?>
				</nav>
			<?php endif; ?>
		</div>
	</footer>

	<?php wp_footer(); ?>
</body>

</html>
