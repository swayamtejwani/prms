<?php
/**
 * Native category navigation, featured article and the insights cards.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

global $wp_query;
$prms_category = (string) $wp_query->get( 'prms_blog_category' );
$prms_featured = (int) $wp_query->get( 'prms_blog_featured' );
$prms_page     = max( 1, (int) $wp_query->get( 'paged' ) );
$prms_terms    = get_categories( array( 'hide_empty' => true ) );
$prms_total    = (int) $wp_query->found_posts + ( $prms_featured ? 1 : 0 );
?>
<div id="blog-posts" data-blog-listing>
	<nav class="prms-container prms-blog-index__filters" aria-label="<?php esc_attr_e( 'Blog categories', 'prms' ); ?>">
		<ul role="list">
			<li><a data-blog-category href="<?php echo esc_url( prms_blog_listing_url() ); ?>" <?php if ( '' === $prms_category ) : ?>aria-current="true"<?php endif; ?>><?php esc_html_e( 'All Posts', 'prms' ); ?></a></li>
			<?php foreach ( $prms_terms as $prms_term ) : ?>
				<li><a data-blog-category href="<?php echo esc_url( prms_blog_listing_url( $prms_term->slug ) ); ?>" <?php if ( $prms_category === $prms_term->slug ) : ?>aria-current="true"<?php endif; ?>><?php echo esc_html( $prms_term->name ); ?></a></li>
			<?php endforeach; ?>
		</ul>
	</nav>
	<div data-blog-content data-count="<?php echo esc_attr( sprintf( _n( '%s article found', '%s articles found', $prms_total, 'prms' ), number_format_i18n( $prms_total ) ) ); ?>">
		<?php if ( $prms_featured ) : ?>
			<?php get_template_part( 'template-parts/components/blog-featured', null, array( 'post_id' => $prms_featured, 'category' => $prms_category ) ); ?>
		<?php endif; ?>
		<?php if ( $wp_query->posts ) : ?>
			<section class="prms-insights prms-blog-index__insights" aria-labelledby="prms-blog-insights-title">
				<div class="prms-container prms-insights__inner">
					<header class="prms-blog-index__heading">
						<p class="prms-editorial__eyebrow"><?php esc_html_e( 'Latest Insights', 'prms' ); ?></p>
						<h2 id="prms-blog-insights-title" class="prms-editorial__heading"><?php esc_html_e( 'HR & Recruitment Insights', 'prms' ); ?></h2>
					</header>
					<div class="prms-insights__cards" data-blog-cards>
						<?php foreach ( $wp_query->posts as $prms_article ) : ?>
							<?php get_template_part( 'template-parts/components/blog-card', null, array( 'post' => $prms_article, 'sizes' => '(max-width: 767px) 90vw, (max-width: 1024px) 46vw, 377px' ) ); ?>
						<?php endforeach; ?>
					</div>
					<div class="prms-blog-index__more" data-blog-more>
						<?php if ( $prms_page < $wp_query->max_num_pages ) : ?>
							<a class="prms-btn prms-btn--outline" data-blog-next href="<?php echo esc_url( prms_blog_listing_url( $prms_category, $prms_page + 1 ) ); ?>"><?php esc_html_e( 'Load More', 'prms' ); ?></a>
						<?php endif; ?>
						<?php if ( $prms_page > 1 ) : ?>
							<a class="prms-blog-index__back" href="<?php echo esc_url( prms_blog_listing_url( $prms_category, $prms_page - 1 ) ); ?>"><?php esc_html_e( 'Previous articles', 'prms' ); ?></a>
						<?php endif; ?>
					</div>
				</div>
			</section>
		<?php elseif ( ! $prms_featured ) : ?>
			<p class="prms-container prms-blog-index__empty"><?php esc_html_e( 'No articles found in this category.', 'prms' ); ?></p>
		<?php endif; ?>
	</div>
	<p class="screen-reader-text" role="status" data-blog-status
		data-loading="<?php esc_attr_e( 'Loading articles…', 'prms' ); ?>"
		data-error="<?php esc_attr_e( 'Could not load articles. Please try again.', 'prms' ); ?>"
		data-more="<?php esc_attr_e( 'More articles loaded.', 'prms' ); ?>"></p>
</div>
