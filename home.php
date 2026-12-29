<?php
/**
 * Blog posts index.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main class="prms-blog-index">
	<?php get_template_part( 'template-parts/sections/blog-hero' ); ?>
	<?php get_template_part( 'template-parts/sections/blog-feed' ); ?>
	<?php require get_theme_file_path( 'newsletter/form.php' ); ?>
	<?php $prms_contact = get_page_by_path( 'contact', OBJECT, 'page' ); ?>
	<?php if ( $prms_contact && 'publish' === $prms_contact->post_status ) : ?>
		<section class="prms-editorial prms-editorial-statement" aria-labelledby="prms-blog-contact-title">
			<div class="prms-container prms-editorial-statement__inner">
				<header class="prms-editorial__header">
					<h2 id="prms-blog-contact-title" class="prms-editorial__heading"><?php esc_html_e( 'Looking for the Right Talent?', 'prms' ); ?></h2>
					<p class="prms-editorial__description"><?php esc_html_e( 'Partner with PRMS to find talent matching your criteria or let our specialized consulting teams scale your recruitment pipeline.', 'prms' ); ?></p>
				</header>
				<a class="prms-btn prms-btn--primary" href="<?php echo esc_url( get_permalink( $prms_contact ) ); ?>"><?php esc_html_e( 'Talk to PRMS', 'prms' ); ?></a>
			</div>
		</section>
	<?php endif; ?>
</main>
<?php get_footer(); ?>
