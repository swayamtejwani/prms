<?php
/**
 * Native WordPress pages with optional Page Builder sections.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main>
	<?php
	while ( have_posts() ) :
		the_post();
		$prms_page = get_the_ID();

		if ( ! prms_render_page_sections( prms_builder_rows( $prms_page ), $prms_page, wp_strip_all_tags( get_the_title( $prms_page ) ) ) ) :
			?>
			<article class="prms-container">
				<h1><?php the_title(); ?></h1>
				<?php the_content(); ?>
			</article>
			<?php
		endif;
	endwhile;
	?>
</main>
<?php get_footer(); ?>
