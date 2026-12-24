<?php
/**
 * Theme functions and definitions.
 */

if (!defined('ABSPATH')) {
	exit;
}

define('MEDIA_HUB_THEME_VERSION', '1.2.0');

// ---------------------------------------------------------------------------
// Includes
// ---------------------------------------------------------------------------
$theme_inc = get_template_directory() . '/inc';
require_once $theme_inc . '/assets.php';   // the one stylesheet, the one script, fonts, unloaded WordPress styles
require_once $theme_inc . '/site.php';     // site facts (options page), {placeholders} in band text, strokes and breadcrumbs, prices, menus
require_once $theme_inc . '/media.php';    // reel slots (poster now, clip when near the screen), pictures
require_once $theme_inc . '/packages.php'; // packages: the shared source bands and the cart read
require_once $theme_inc . '/sources.php';  // case studies, experts, platforms and departments, recognitions; links that reach into another band; icons
require_once $theme_inc . '/bands.php';    // page bands: the layouts, their tones, the loop that renders a page

// ---------------------------------------------------------------------------
// Setup
// ---------------------------------------------------------------------------
add_action('after_setup_theme', function () {
	// Translations: languages/{locale}.mo (source strings are English, the Arabic site uses ar.mo).
	load_theme_textdomain('media-hub', get_template_directory() . '/languages');

	add_theme_support('title-tag');
	add_theme_support('post-thumbnails');
	add_theme_support('html5', ['search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets']);

	register_nav_menus([
		'primary' => __('Header menu', 'media-hub'),
		'footer' => __('Footer menu', 'media-hub'),
	]);
});

// ACF field groups, post types and options pages are saved to and loaded from acf-json/ (ACF's default folder
// for the active theme, so no path filter is needed). Edit them through ACF and sync; never import them by script.
