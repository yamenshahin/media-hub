<?php
/**
 * Pages (the front page included): the page's bands in order, each from its own template part
 * (inc/bands.php). A page without bands shows its editor content instead.
 */

if (!defined('ABSPATH')) {
	exit;
}

get_header();

$has_bands = (bool) mh_page_bands();
?>

<main id="main">
	<?php if ($has_bands): ?>
		<?php mh_render_bands(); ?>
	<?php else: ?>
		<?php while (have_posts()): the_post(); ?>
			<article <?php post_class('max-w-[1360px] mx-auto px-4 py-14 md:px-8 lg:py-24'); ?>>
				<h1 class="font-display-lg text-display-lg-mobile leading-[1.3] text-ink md:text-display-lg md:leading-[1.3]"><?php the_title(); ?></h1>
				<div class="entry-content mt-8 max-w-3xl font-body-lg text-body-lg text-on-surface-variant">
					<?php the_content(); ?>
				</div>
			</article>
		<?php endwhile; ?>
	<?php endif; ?>
</main>

<?php
get_footer();
