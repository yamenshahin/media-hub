<?php
/**
 * Site header: document head, skip link, logo and the header menu.
 */

if (!defined('ABSPATH')) {
	exit;
}
?>
<!doctype html>
<html <?php language_attributes(); ?>>

<head>
	<meta charset="<?php bloginfo('charset'); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>

<body <?php body_class('bg-white text-neutral-900 antialiased'); ?>>
	<?php wp_body_open(); ?>

	<a class="sr-only focus:not-sr-only focus:absolute focus:start-4 focus:top-4 focus:z-50 focus:rounded focus:bg-white focus:px-4 focus:py-2 focus:shadow"
		href="#content">
		<?php esc_html_e('Skip to content', 'media-hub'); ?>
	</a>

	<header class="border-b border-neutral-200">
		<div class="mx-auto flex w-full max-w-site flex-wrap items-center justify-between gap-x-6 gap-y-2 px-5 py-4 lg:px-8">
			<div class="site-branding">
				<?php if (has_custom_logo()): ?>
					<?php the_custom_logo(); ?>
				<?php else: ?>
					<a class="text-xl font-semibold" href="<?php echo esc_url(home_url('/')); ?>" rel="home">
						<?php bloginfo('name'); ?>
					</a>
				<?php endif; ?>
			</div>

			<?php if (has_nav_menu('primary')): ?>
				<?php // Small screens: the button opens the menu (assets/js/site.js). Without JavaScript the menu is always shown. ?>
				<button type="button"
					class="inline-flex size-10 items-center justify-center rounded hover:bg-neutral-100 md:hidden noscript:hidden"
					data-menu-toggle aria-controls="site-nav" aria-expanded="false"
					aria-label="<?php esc_attr_e('Menu', 'media-hub'); ?>">
					<svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
						stroke-linecap="round" aria-hidden="true">
						<path d="M4 7h16M4 12h16M4 17h16" />
					</svg>
				</button>

				<nav id="site-nav" class="site-nav hidden w-full md:block md:w-auto noscript:block"
					aria-label="<?php esc_attr_e('Main menu', 'media-hub'); ?>">
					<?php
					// One level for now: dropdowns come with the header design.
					wp_nav_menu([
						'theme_location' => 'primary',
						'container' => false,
						'fallback_cb' => false,
						'depth' => 1,
					]);
					?>
				</nav>
			<?php endif; ?>
		</div>
	</header>
