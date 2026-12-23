<?php
/**
 * Site footer: the logo, the copyright line and the footer menu. Content on the 1360px lines.
 */

if (!defined('ABSPATH')) {
	exit;
}

$menu = mh_menu_items('footer');
$legal = mh_text(mh_site('legal_line'));
?>

	<footer class="w-full bg-canvas py-10">
		<div class="max-w-[1360px] mx-auto px-4 md:px-8 flex flex-col items-start justify-between gap-6 md:flex-row md:items-center">
			<div class="flex flex-col gap-3">
				<?php mh_logo(['class' => 'gap-3 self-start', 'lazy' => true]); ?>
				<p class="font-body-sm text-body-sm text-on-surface-variant tabular-nums">&copy; <?php echo esc_html(wp_date('Y')); ?> <?php echo esc_html(get_bloginfo('name')); ?><?php echo $legal !== '' ? ' · ' . esc_html($legal) : ''; ?></p>
			</div>

			<?php if ($menu): ?>
				<nav class="flex flex-wrap gap-x-6 gap-y-2 font-label-lg text-label-lg" aria-label="<?php esc_attr_e('Footer menu', 'media-hub'); ?>">
					<?php foreach ($menu as $item): ?>
						<a class="text-on-surface-variant transition-colors duration-200 hover:text-primary-container" href="<?php echo esc_url($item['url']); ?>"><?php echo esc_html($item['title']); ?></a>
					<?php endforeach; ?>
				</nav>
			<?php endif; ?>
		</div>
	</footer>

	<?php wp_footer(); ?>
</body>

</html>
