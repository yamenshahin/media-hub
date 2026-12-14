<?php
/**
 * Site footer: copyright line and the footer menu.
 */

if (!defined('ABSPATH')) {
	exit;
}
?>

	<footer class="border-t border-neutral-200">
		<div class="mx-auto flex w-full max-w-site flex-wrap items-center justify-between gap-4 px-5 py-6 text-sm text-neutral-600 lg:px-8">
			<p>&copy; <?php echo esc_html(wp_date('Y')); ?> <?php bloginfo('name'); ?></p>

			<?php if (has_nav_menu('footer')): ?>
				<nav class="footer-nav" aria-label="<?php esc_attr_e('Footer menu', 'media-hub'); ?>">
					<?php
					wp_nav_menu([
						'theme_location' => 'footer',
						'container' => false,
						'fallback_cb' => false,
						'depth' => 1,
					]);
					?>
				</nav>
			<?php endif; ?>
		</div>
	</footer>

	<?php wp_footer(); ?>
</body>

</html>
