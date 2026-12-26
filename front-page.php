<?php
/**
 * Static homepage.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main>
	<?php if ( prms_homepage_uses_builder( get_queried_object_id() ) ) : ?>
		<?php
		$prms_home_id = get_queried_object_id();
		prms_render_page_sections( prms_builder_rows( $prms_home_id ), $prms_home_id, wp_strip_all_tags( get_the_title( $prms_home_id ) ) );
		?>
	<?php else : ?>
		<?php get_template_part( 'template-parts/sections/hero' ); ?>
		<?php get_template_part( 'template-parts/sections/trust-strip' ); ?>
		<?php get_template_part( 'template-parts/sections/about' ); ?>
		<?php get_template_part( 'template-parts/sections/services' ); ?>
		<?php get_template_part( 'template-parts/sections/employer-jobseeker' ); ?>
		<?php get_template_part( 'template-parts/sections/why-prms' ); ?>
		<?php get_template_part( 'template-parts/sections/industries' ); ?>
		<?php get_template_part( 'template-parts/sections/recruitment-process' ); ?>
		<?php get_template_part( 'template-parts/sections/stats' ); ?>
		<?php get_template_part( 'template-parts/sections/testimonials' ); ?>
		<?php get_template_part( 'template-parts/sections/careers-cta' ); ?>
		<?php get_template_part( 'template-parts/sections/latest-blogs' ); ?>
		<?php get_template_part( 'template-parts/sections/final-cta' ); ?>
	<?php endif; ?>
</main>
<?php get_footer(); ?>
