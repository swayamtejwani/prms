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
</main>
<?php get_footer(); ?>
