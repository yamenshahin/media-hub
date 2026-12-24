<?php
/**
 * Reel slots and pictures.
 *
 * A reel is an array with video (attachment ID), poster (attachment ID), poster_at (seconds, optional) and
 * description. Its slot shows the poster frame; the script mounts the clip over it the first time the slot nears
 * the screen and plays it only while it is on screen (assets/js/site.js, "Progressive reels").
 */

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Prints one reel slot.
 *
 * $args: class (slot classes), img_class, lazy (poster loads lazily), priority (poster is part of the first screen),
 *        decorative (empty alt: a repeated copy), attrs (extra attributes on the slot, name => value; true = bare),
 *        tag (the slot's element: span for a slot set inside a line of text), after (markup printed inside the slot,
 *        after the poster: already safe).
 */
function mh_reel($reel, array $args = []): void
{
	$reel = is_array($reel) ? $reel : [];
	$args += ['class' => '', 'img_class' => 'size-full object-cover', 'lazy' => true, 'priority' => false, 'decorative' => false, 'attrs' => [], 'tag' => 'div', 'after' => ''];
	$tag = $args['tag'] === 'span' ? 'span' : 'div';

	$attrs = $args['attrs'];
	$video = !empty($reel['video']) ? wp_get_attachment_url((int) $reel['video']) : '';
	if ($video) {
		$attrs['data-video-src'] = $video;
		if (!empty($reel['poster_at'])) {
			$attrs['data-video-poster-at'] = (string) (float) $reel['poster_at'];
		}
	}

	$html = '';
	foreach ($attrs as $name => $value) {
		$html .= ' ' . esc_attr($name) . ($value === true ? '' : '="' . esc_attr($value) . '"');
	}

	echo '<' . $tag . ' class="' . esc_attr($args['class']) . '"' . $html . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
	mh_picture(!empty($reel['poster']) ? (int) $reel['poster'] : 0, [
		'class' => $args['img_class'],
		'alt' => $args['decorative'] ? '' : mh_text($reel['description'] ?? ''),
		'lazy' => $args['lazy'],
		'priority' => $args['priority'],
	]);
	echo $args['after'] . '</' . $tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
}

/**
 * The button that opens a reel in the large viewer (template-parts/site/viewer.php): it covers the reel's frame and
 * shows a small mark in the corner. Goes inside the reel slot (mh_reel()'s "after").
 */
function mh_zoom_button(): string
{
	return '<button class="mh-zoom" type="button" data-viewer-open aria-label="' . esc_attr__('Larger view', 'media-hub') . '"><span class="mh-zoom__chip" aria-hidden="true">'
		. '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="square"><path d="M14 4h6v6M10 20H4v-6M20 4l-7 7M4 20l7-7"/></svg></span></button>';
}

/**
 * Prints an <img> for an attachment at its full size. $args: class, alt (falls back to the attachment's own), lazy,
 * priority, attrs (extra attributes, name => value; true = bare).
 */
function mh_picture(int $attachment_id, array $args = []): void
{
	$args += ['class' => '', 'alt' => null, 'lazy' => true, 'priority' => false, 'attrs' => []];
	$src = $attachment_id ? wp_get_attachment_image_src($attachment_id, 'full') : false;
	if (!$src) {
		return;
	}
	$alt = $args['alt'] ?? (string) get_post_meta($attachment_id, '_wp_attachment_image_alt', true);
	$extra = '';
	foreach ($args['attrs'] as $name => $value) {
		$extra .= ' ' . esc_attr($name) . ($value === true ? '' : '="' . esc_attr($value) . '"');
	}

	printf(
		'<img class="%s" src="%s" alt="%s" width="%d" height="%d"%s decoding="async"%s%s>',
		esc_attr($args['class']),
		esc_url($src[0]),
		esc_attr($alt),
		(int) $src[1],
		(int) $src[2],
		$args['lazy'] && !$args['priority'] ? ' loading="lazy"' : '',
		$args['priority'] ? ' fetchpriority="high"' : '',
		$extra // phpcs:ignore WordPress.Security.EscapeOutput
	);
}
