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
</main>
<?php get_footer(); ?>
