<?php
/**
 * Theme functions and definitions.
 */

if (!defined('ABSPATH')) {
	exit;
}

define('MEDIA_HUB_THEME_VERSION', '1.0.0');

// ---------------------------------------------------------------------------
// Setup
// ---------------------------------------------------------------------------
add_action('after_setup_theme', function () {
	// Translations: languages/{locale}.mo (source strings are English, the Arabic site uses ar.mo).
	load_theme_textdomain('media-hub', get_template_directory() . '/languages');

	add_theme_support('title-tag');
	add_theme_support('post-thumbnails');
	add_theme_support('custom-logo', ['flex-width' => true, 'flex-height' => true]);
	add_theme_support('html5', ['search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets']);

	register_nav_menus([
		'primary' => __('Header menu', 'media-hub'),
		'footer' => __('Footer menu', 'media-hub'),
	]);
});

// ACF field groups, post types and taxonomies are saved to and loaded from acf-json/ (ACF's default folder
// for the active theme, so no path filter is needed). Edit them through ACF and sync, not by hand.

// ---------------------------------------------------------------------------
// Assets
// ---------------------------------------------------------------------------
function enqueue_theme_assets()
{
	$theme_dir = get_template_directory();
	$theme_uri = get_template_directory_uri();

	// The only stylesheet the theme loads: Tailwind v4 + the theme's own CSS, built from src/input.css.
	$css_path = $theme_dir . '/assets/css/style.min.css';
	if (file_exists($css_path)) {
		wp_enqueue_style('media-hub-main', $theme_uri . '/assets/css/style.min.css', [], filemtime($css_path));
	}

	// Header menu toggle.
	$js_path = $theme_dir . '/assets/js/site.js';
	if (file_exists($js_path)) {
		wp_enqueue_script('media-hub-site', $theme_uri . '/assets/js/site.js', [], filemtime($js_path), ['in_footer' => true, 'strategy' => 'defer']);
	}
}
add_action('wp_enqueue_scripts', 'enqueue_theme_assets', 20);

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
