<?php
/**
 * The large viewer: a native <dialog> a reel opens in (the hero reel and the samples of a service page): the reel
 * big over the dimmed page (not the browser's full screen), with the browser's own controls, a caption, and
 * next / previous for a group. Opened by the buttons mh_zoom_button() prints (assets/js/site.js, "Large viewer").
 */

if (!defined('ABSPATH')) {
	exit;
}

$back = is_rtl() ? '→' : '←';
?>
<dialog class="mh-viewer" data-viewer aria-label="<?php esc_attr_e('Larger view', 'media-hub'); ?>">
	<div class="mh-viewer__stage">
		<video class="mh-viewer__video" playsinline loop controls controlslist="nodownload noremoteplayback" disablepictureinpicture></video>
	</div>
	<div class="mh-viewer__foot">
		<p data-viewer-caption hidden></p>
		<p class="mh-viewer__count" data-viewer-count hidden></p>
	</div>
	<button class="mh-viewer__close" type="button" data-viewer-close aria-label="<?php esc_attr_e('Close', 'media-hub'); ?>">×</button>
	<button class="mh-viewer__nav mh-viewer__nav--prev" type="button" data-viewer-prev aria-label="<?php esc_attr_e('Previous', 'media-hub'); ?>" hidden><?php echo esc_html($back); ?></button>
	<button class="mh-viewer__nav mh-viewer__nav--next" type="button" data-viewer-next aria-label="<?php esc_attr_e('Next', 'media-hub'); ?>" hidden><?php echo esc_html(mh_arrow()); ?></button>
</dialog>
