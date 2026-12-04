<?php
/**
 * Homepage HR and Recruitment Insights.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_insights = new WP_Query(
	array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'has_password'        => false,
		'posts_per_page'      => 3,
		'orderby'             => array( 'date' => 'DESC', 'ID' => 'DESC' ),
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	)
);

if ( ! $prms_insights->posts ) {
	return;
}

update_post_thumbnail_cache( $prms_insights );
?>
<section class="prms-insights" id="insights" aria-labelledby="prms-insights-heading">
	<div class="prms-container prms-insights__inner">
		<header class="prms-services__heading-group">
			<p class="prms-services__eyebrow prms-insights__eyebrow"><?php esc_html_e( 'Corporate Intelligence', 'prms' ); ?></p>
			<h2 class="prms-services__heading" id="prms-insights-heading"><?php esc_html_e( 'HR & Recruitment Insights', 'prms' ); ?></h2>
		</header>

		<div class="prms-insights__cards">
			<?php
			// Pass each result explicitly so the surrounding WordPress loop remains untouched.
			foreach ( $prms_insights->posts as $prms_article ) {
				get_template_part(
					'template-parts/components/blog-card',
					null,
					array(
						'post'  => $prms_article,
						'sizes' => '(max-width: 480px) calc(100vw - 34px), (max-width: 767px) calc(100vw - 42px), (max-width: 1024px) 47vw, (max-width: 1264px) 31vw, 377px',
					)
				);
			}
			?>
		</div>
	</div>
</section>
