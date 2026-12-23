<?php
/**
 * Fallback template: used for every view that has no more specific template yet.
 */

if (!defined('ABSPATH')) {
	exit;
}

get_header();
?>

<main id="main" class="max-w-[1360px] mx-auto px-4 py-14 md:px-8 lg:py-24">
	<?php if (have_posts()): ?>
		<?php while (have_posts()): the_post(); ?>
			<article <?php post_class('mb-12'); ?>>
				<?php if (is_singular()): ?>
					<h1 class="font-display-lg text-display-lg-mobile leading-[1.3] text-ink md:text-display-lg md:leading-[1.3]"><?php the_title(); ?></h1>
					<div class="entry-content mt-8 max-w-3xl font-body-lg text-body-lg text-on-surface-variant">
						<?php the_content(); ?>
					</div>
				<?php else: ?>
					<h2 class="font-headline-md text-headline-md text-ink">
						<a class="transition-colors hover:text-primary-container" href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
					</h2>
					<div class="entry-content mt-2 max-w-3xl text-on-surface-variant">
						<?php the_excerpt(); ?>
					</div>
				<?php endif; ?>
			</article>
		<?php endwhile; ?>

		<?php the_posts_pagination(); ?>
	<?php else: ?>
		<p class="font-body-lg text-body-lg text-on-surface-variant"><?php esc_html_e('Nothing found.', 'media-hub'); ?></p>
	<?php endif; ?>
</main>

<?php
get_footer();
