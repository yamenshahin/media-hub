<?php
/**
 * Site header: document head, skip link, the brand marks, and the sticky bar with the logo, the header menu,
 * the cart button, the main button and the phone menu. The bar's content sits on the 1360px lines.
 */

if (!defined('ABSPATH')) {
	exit;
}

// Two headers: the site header (the menu of pages; its button sells), or a page's own closed header (a landing page).
$closed = mh_closed_header();
$menu = $closed ? $closed['menu'] : mh_menu_items('primary');
$button = $closed ? $closed['button'] : mh_header_button();
$drawer_link = 'mh-drawer-link flex items-center justify-between gap-4 py-3.5 text-ink transition-colors hover:text-primary-container aria-[current=location]:text-primary-container aria-[current=page]:text-primary-container aria-[current=true]:text-primary-container';
?>
<!doctype html>
<html <?php language_attributes(); ?>>

<head>
	<meta charset="<?php bloginfo('charset'); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="#f7f9f2">
	<?php wp_head(); ?>
</head>

<body <?php body_class('mh-sharp bg-canvas font-body-md text-body-md text-ink antialiased selection:bg-primary-container selection:text-on-primary'); ?>>
	<?php wp_body_open(); ?>

	<a class="sr-only focus:not-sr-only focus:fixed focus:start-4 focus:top-4 focus:z-[60] focus:bg-ink focus:px-5 focus:py-2.5 focus:font-label-lg focus:text-label-lg focus:text-surface"
		href="#main"><?php esc_html_e('Skip to content', 'media-hub'); ?></a>

	<?php
	// Brand marks (flat fills only). #mh-bird: the single bird on a 40×18 box. #mh-ring-bird: the same bird placed at
	// the 12 o'clock slot of the 64×64 logo ring; the ring is 8 copies of it in 45° steps (mh_ring()).
	?>
	<svg class="absolute size-0 overflow-hidden" aria-hidden="true" focusable="false">
		<defs>
			<symbol id="mh-bird" viewBox="0 0 40 18">
				<path d="M0 0H12C16.5.3 19.6 4.5 20 10H10C5 10 .8 4.2 0 0ZM40 0H28C23.5.3 20.4 4.5 20 10H30C35 10 39.2 4.2 40 0ZM20 10.3 25 18H15Z"/>
			</symbol>
			<path id="mh-ring-bird" transform="translate(30.8 8.8) rotate(135) scale(.5875) translate(-20 -6)" d="M0 0H12C16.5.3 19.6 4.5 20 10H10C5 10 .8 4.2 0 0ZM40 0H28C23.5.3 20.4 4.5 20 10H30C35 10 39.2 4.2 40 0ZM20 10.3 25 18H15Z"/>
		</defs>
	</svg>

	<header class="group/header sticky top-0 z-50 w-full bg-canvas/90 backdrop-blur-md transition-[background-color,box-shadow] duration-300 data-[scrolled=true]:bg-surface-container-lowest data-[scrolled=true]:shadow-xs"
		id="site-header" data-scrolled="false">
		<div class="relative max-w-[1360px] mx-auto px-4 md:px-8 flex h-[4.75rem] items-center justify-between gap-1.5 sm:gap-4">

			<?php mh_logo(['class' => 'shrink-0 gap-2 sm:gap-3', 'ring' => 'size-15 sm:size-16', 'wordmark' => 'h-8 sm:h-11']); ?>

			<?php if ($menu): ?>
				<?php // aria-current marks the page you are on; a link into this page is marked by the script as its band is read. ?>
				<nav class="hidden items-center gap-5 font-label-lg text-label-lg lg:flex xl:gap-8" id="primary-nav"
					aria-label="<?php esc_attr_e('Main menu', 'media-hub'); ?>">
					<?php foreach ($menu as $item): ?>
						<a class="mh-nav-link mh-nav-link--calm" href="<?php echo esc_url($item['url']); ?>"<?php echo $item['current'] !== '' ? ' aria-current="' . esc_attr($item['current']) . '"' : ''; ?>><?php echo esc_html($item['title']); ?></a>
					<?php endforeach; ?>
				</nav>
			<?php endif; ?>

			<div class="flex shrink-0 items-center gap-2 sm:gap-3">
				<?php // Cart: not shown while the cart is empty (data-hide-empty); it appears with the first item. ?>
				<button class="relative flex bg-sand p-2.5 text-ink transition-colors duration-200 hover:bg-surface-container-high" id="cart-btn" type="button"
					aria-label="<?php esc_attr_e('Cart', 'media-hub'); ?>" aria-haspopup="dialog" aria-expanded="false" aria-controls="mini-cart" data-hide-empty="true" hidden>
					<?php echo mh_icon('cart', 'size-[22px]'); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<span class="absolute -end-1.5 -top-1.5 flex size-5 items-center justify-center bg-primary-container font-label-sm text-label-sm text-on-primary tabular-nums"
						id="cart-count" aria-live="polite">0</span>
				</button>

				<?php if (is_array($button) && !empty($button['title'])): ?>
					<a class="mh-spark hidden items-center gap-2 bg-primary-container px-6 py-2.5 font-label-lg text-label-lg whitespace-nowrap text-on-primary transition-colors duration-200 hover:bg-primary sm:inline-flex"
						<?php echo mh_link_attrs($button); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
						<span><?php echo esc_html($button['title']); ?></span>
						<?php echo mh_bird(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					</a>
				<?php endif; ?>

				<?php if ($menu || $button): ?>
					<button class="flex size-[2.625rem] items-center justify-center bg-sand text-ink transition-colors duration-200 hover:bg-surface-container-high lg:hidden"
						id="nav-toggle" type="button" aria-expanded="false" aria-controls="mobile-nav"
						aria-label="<?php esc_attr_e('Open the menu', 'media-hub'); ?>"
						data-label-open="<?php esc_attr_e('Open the menu', 'media-hub'); ?>" data-label-close="<?php esc_attr_e('Close the menu', 'media-hub'); ?>">
						<span class="mh-menu-bars" aria-hidden="true"></span>
					</button>
				<?php endif; ?>
			</div>

			<?php // Phone menu sheet (below 1024px). ?>
			<div class="mh-drawer absolute inset-x-4 top-full bg-surface-container-lowest p-4 shadow-xl md:inset-x-8 lg:hidden" id="mobile-nav" data-open="false" inert>
				<nav class="flex flex-col font-title-md text-title-md" aria-label="<?php esc_attr_e('Phone menu', 'media-hub'); ?>">
					<?php foreach ($menu as $item): ?>
						<a class="<?php echo esc_attr($drawer_link); ?>" href="<?php echo esc_url($item['url']); ?>"<?php echo $item['current'] !== '' ? ' aria-current="' . esc_attr($item['current']) . '"' : ''; ?>><span><?php echo esc_html($item['title']); ?></span><span aria-hidden="true"><?php echo esc_html(mh_arrow()); ?></span></a>
					<?php endforeach; ?>
				</nav>
				<?php if (is_array($button) && !empty($button['title'])): ?>
					<a class="mh-spark mt-3 flex items-center justify-center gap-2 bg-primary-container px-6 py-3 font-label-lg text-label-lg text-on-primary transition-colors duration-200 hover:bg-primary"
						<?php echo mh_link_attrs($button); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
						<span><?php echo esc_html($button['title']); ?></span>
						<?php echo mh_bird(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					</a>
				<?php endif; ?>
			</div>

			<?php get_template_part('template-parts/site/cart'); ?>

		</div>
	</header>
