<?php
/**
 * Fallback template: used for every page that has no more specific template yet.
 */

if (!defined('ABSPATH')) {
	exit;
}

get_header();
?>

<main id="content" class="mx-auto w-full max-w-site px-5 py-10 lg:px-8">
	<?php if (have_posts()): ?>
		<?php while (have_posts()): the_post(); ?>
			<article <?php post_class('mb-10'); ?>>
				<?php if (is_singular()): ?>
					<h1 class="mb-6 text-3xl font-semibold"><?php the_title(); ?></h1>
					<div class="entry-content">
						<?php the_content(); ?>
					</div>
				<?php else: ?>
					<h2 class="mb-2 text-xl font-semibold">
						<a class="hover:underline" href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
					</h2>
					<div class="entry-content">
						<?php the_excerpt(); ?>
					</div>
				<?php endif; ?>
			</article>
		<?php endwhile; ?>

		<?php the_posts_pagination(); ?>
	<?php else: ?>
		<p><?php esc_html_e('Nothing found.', 'media-hub'); ?></p>
	<?php endif; ?>
</main>

<?php
get_footer();
