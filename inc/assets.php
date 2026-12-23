<?php
/**
 * Assets: one stylesheet, one deferred script, self-hosted fonts. WordPress's own block styles are not loaded.
 */

if (!defined('ABSPATH')) {
	exit;
}

function enqueue_theme_assets()
{
	$theme_dir = get_template_directory();
	$theme_uri = get_template_directory_uri();

	// The only stylesheet the theme loads: Tailwind v4 + the theme's own CSS, built from src/input.css.
	$css_path = $theme_dir . '/assets/css/style.min.css';
	if (file_exists($css_path)) {
		wp_enqueue_style('media-hub-main', $theme_uri . '/assets/css/style.min.css', [], filemtime($css_path));
	}

	// Interactions: header sheets, cart, reels, the bands' motion.
	$js_path = $theme_dir . '/assets/js/site.js';
	if (file_exists($js_path)) {
		wp_enqueue_script('media-hub-site', $theme_uri . '/assets/js/site.js', [], filemtime($js_path), ['in_footer' => true, 'strategy' => 'defer']);
	}
}
add_action('wp_enqueue_scripts', 'enqueue_theme_assets', 20);

// The two font files every Arabic page needs for its first screen (headline and text).
add_action('wp_head', function () {
	$fonts_uri = get_template_directory_uri() . '/assets/fonts/';
	foreach (['alexandria-arabic-wght-normal.woff2', 'ibm-plex-sans-arabic-arabic-400-normal.woff2'] as $file) {
		printf('<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url($fonts_uri . $file));
	}
}, 1);

// Reel slots stay posters until <html data-videos="ready"> (assets/js/site.js). One switch for the whole site.
add_filter('language_attributes', function ($output) {
	return apply_filters('media_hub_videos_enabled', true) ? $output . ' data-videos="ready"' : $output;
});

// Pages are PHP templates styled with Tailwind, so WordPress's block library and global styles are not loaded.
// A block that is actually used in post content still brings its own small inline style (WordPress prints those on
// demand), but without the preset colour and font-size variables removed below.
add_action('wp_enqueue_scripts', function () {
	wp_dequeue_style('wp-block-library');
	wp_dequeue_style('wp-block-library-rtl');

	// Deregistered too, so a dependency can't pull them back in.
	wp_deregister_style('wp-block-library');
	wp_deregister_style('wp-block-library-rtl');

	wp_dequeue_style('wp-block-library-theme');
	wp_dequeue_style('global-styles');
	wp_dequeue_style('classic-theme-styles');
	wp_dequeue_style('core-block-supports');
}, 999);

// Global styles (WordPress's preset colour and font-size variables): since WordPress 6.9 a classic theme gets them
// from wp_footer, after the dequeue above has run, and they are moved into <head>. Unhook both places instead.
remove_action('wp_enqueue_scripts', 'wp_enqueue_global_styles');
remove_action('wp_footer', 'wp_enqueue_global_styles', 1);
