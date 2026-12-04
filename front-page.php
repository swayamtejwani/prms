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
</main>
<?php get_footer(); ?>
