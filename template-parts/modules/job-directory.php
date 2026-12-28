<?php
/**
 * Browse job categories and list current openings.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_input     = prms_job_search_input();
$prms_jobs      = prms_job_directory_posts( $prms_input, $args['categories'] );
$prms_show_all  = isset( $_GET['job_view'] ) && 'all' === $_GET['job_view']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public listing, no writes.
$prms_visible   = $prms_show_all ? $prms_jobs : array_slice( $prms_jobs, 0, $args['page_size'] );
$prms_query     = array_map( 'rawurlencode', array_filter( $prms_input, 'strlen' ) ) + array( 'job_view' => 'all' );
$prms_more_url  = add_query_arg( $prms_query, get_permalink( $args['page_id'] ) ) . '#' . $args['section_id'];
$prms_filtering = '' !== $prms_input['job_keyword'] || '' !== $prms_input['job_location'];
$prms_terms     = $args['show_categories'] ? get_terms( array(
	'taxonomy'   => 'prms_job_category',
	'hide_empty' => true,
	'include'    => $args['categories'],
) ) : array();
?>
<?php if ( $prms_terms && ! is_wp_error( $prms_terms ) ) : ?>
	<section class="prms-editorial prms-job-categories" aria-labelledby="<?php echo esc_attr( $args['heading_id'] . '-categories' ); ?>">
		<div class="prms-container">
			<header class="prms-editorial__header">
				<?php if ( $args['category_eyebrow'] ) : ?><p class="prms-editorial__eyebrow"><?php echo esc_html( $args['category_eyebrow'] ); ?></p><?php endif; ?>
				<h2 id="<?php echo esc_attr( $args['heading_id'] . '-categories' ); ?>" class="prms-editorial__heading"><?php echo esc_html( $args['category_heading'] ?: __( 'Browse Opportunities by Industry', 'prms' ) ); ?></h2>
			</header>
			<ul class="prms-job-categories__list" role="list">
				<?php foreach ( $prms_terms as $prms_term ) : ?>
					<?php $prms_url = get_term_link( $prms_term ); ?>
					<?php if ( ! is_wp_error( $prms_url ) ) : ?>
						<li><a href="<?php echo esc_url( $prms_url ); ?>"><?php echo esc_html( $prms_term->name ); ?></a></li>
					<?php endif; ?>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>
<?php endif; ?>
<section id="<?php echo esc_attr( $args['section_id'] ); ?>" class="prms-editorial prms-job-results" aria-labelledby="<?php echo esc_attr( $args['heading_id'] ); ?>" data-job-directory>
	<div class="prms-container">
		<header class="prms-editorial__header">
			<?php if ( $args['eyebrow'] ) : ?><p class="prms-editorial__eyebrow"><?php echo esc_html( $args['eyebrow'] ); ?></p><?php endif; ?>
			<h2 id="<?php echo esc_attr( $args['heading_id'] ); ?>" class="prms-editorial__heading"><?php echo esc_html( $args['heading'] ); ?></h2>
			<?php if ( $args['description'] ) : ?><p class="prms-editorial__description"><?php echo esc_html( $args['description'] ); ?></p><?php endif; ?>
		</header>
		<?php if ( $prms_filtering || $prms_show_all ) : ?>
			<p class="prms-job-results__count"><?php printf( esc_html( _n( '%s opening found', '%s openings found', count( $prms_jobs ), 'prms' ) ), esc_html( number_format_i18n( count( $prms_jobs ) ) ) ); ?>
				<?php if ( $prms_filtering ) : ?><a href="<?php echo esc_url( get_permalink( $args['page_id'] ) . '#' . $args['section_id'] ); ?>"><?php esc_html_e( 'Clear search', 'prms' ); ?></a><?php endif; ?>
			</p>
		<?php endif; ?>
		<?php if ( $prms_visible ) : ?>
			<ul class="prms-job-results__list" data-job-list role="list">
				<?php foreach ( $prms_visible as $prms_job ) : ?>
					<?php get_template_part( 'template-parts/components/job-card', null, array( 'job' => $prms_job ) ); ?>
				<?php endforeach; ?>
			</ul>
		<?php else : ?>
			<p><?php esc_html_e( 'No jobs match your search.', 'prms' ); ?></p>
		<?php endif; ?>
		<div class="prms-job-results__more">
			<p class="screen-reader-text" role="status" data-job-status data-loaded="<?php esc_attr_e( 'All matching opportunities are shown.', 'prms' ); ?>" data-error="<?php esc_attr_e( 'Could not load more opportunities. Please try again.', 'prms' ); ?>"></p>
			<?php if ( count( $prms_visible ) < count( $prms_jobs ) ) : ?>
				<a class="prms-btn prms-btn--text" href="<?php echo esc_url( $prms_more_url ); ?>" data-job-show-all><?php echo esc_html( $args['more_label'] ); ?><img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/jobseekers/arrow.svg' ) ); ?>" alt=""></a>
			<?php endif; ?>
		</div>
	</div>
</section>
