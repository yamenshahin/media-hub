<?php
/**
 * A service page. Every service wears the same bands in the same order, built from the service's own fields
 * (inc/services.php, mh_service_bands()); a band the service has nothing for is left out. After the bands come the
 * large viewer its reels open in and the order bar that follows the cart.
 */

if (!defined('ABSPATH')) {
	exit;
}

get_header();

$service = mh_service(get_queried_object_id());
?>

<main id="main">
	<?php mh_render_bands(); ?>
	<?php get_template_part('template-parts/site/viewer'); ?>
	<?php get_template_part('template-parts/site/order-bar', null, ['service' => $service, 'after' => mh_band_id('hero_offer')]); ?>
</main>

<?php
get_footer();
