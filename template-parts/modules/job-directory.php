<?php
/**
 * Browse job categories and list current openings.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_input     = prms_job_search_input();
$prms_terms     = $args['show_categories'] ? get_terms( array(
	'taxonomy'   => 'prms_job_category',
	'hide_empty' => true,
	'include'    => $args['categories'],
) ) : array();
$prms_terms     = is_array( $prms_terms ) ? $prms_terms : array();
$prms_selected  = '';
$prms_allowed   = $args['categories'];
foreach ( $prms_terms as $prms_term ) {
	if ( $prms_term->slug === $prms_input['job_category'] ) {
		$prms_selected = $prms_term->slug;
		$prms_allowed  = array( (int) $prms_term->term_id );
		break;
	}
}
$prms_jobs       = prms_job_directory_posts( $prms_input, $prms_allowed );
$prms_show_all   = isset( $_GET['job_view'] ) && 'all' === $_GET['job_view']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public listing, no writes.
$prms_visible    = $prms_show_all ? $prms_jobs : array_slice( $prms_jobs, 0, $args['page_size'] );
$prms_url        = static function ( $category, $keyword, $all = false ) use ( $args ) {
	$query = array_filter(
		array( 'job_category' => rawurlencode( $category ), 'job_keyword' => rawurlencode( $keyword ), 'job_view' => $all ? 'all' : '' ),
		'strlen'
	);
	return add_query_arg( $query, get_permalink( $args['page_id'] ) ) . '#' . $args['section_id'];
};
$prms_count = sprintf( _n( '%s opening found', '%s openings found', count( $prms_jobs ), 'prms' ), number_format_i18n( count( $prms_jobs ) ) );
?>
<div data-job-directory>
	<?php if ( $prms_terms ) : ?>
		<section class="prms-editorial prms-job-categories" aria-labelledby="<?php echo esc_attr( $args['heading_id'] . '-categories' ); ?>">
			<div class="prms-container">
				<header class="prms-editorial__header">
					<?php if ( $args['category_eyebrow'] ) : ?><p class="prms-editorial__eyebrow"><?php echo esc_html( $args['category_eyebrow'] ); ?></p><?php endif; ?>
					<h2 id="<?php echo esc_attr( $args['heading_id'] . '-categories' ); ?>" class="prms-editorial__heading"><?php echo esc_html( $args['category_heading'] ?: __( 'Browse Opportunities by Industry', 'prms' ) ); ?></h2>
				</header>
				<ul class="prms-job-categories__list" role="list">
					<li><a href="<?php echo esc_url( $prms_url( '', $prms_input['job_keyword'] ) ); ?>" data-job-category="" aria-controls="<?php echo esc_attr( $args['section_id'] ); ?>" <?php if ( '' === $prms_selected ) : ?>aria-current="true"<?php endif; ?>><?php esc_html_e( 'All Categories', 'prms' ); ?></a></li>
					<?php foreach ( $prms_terms as $prms_term ) : ?>
						<li><a href="<?php echo esc_url( $prms_url( $prms_term->slug, $prms_input['job_keyword'] ) ); ?>" data-job-category="<?php echo esc_attr( $prms_term->slug ); ?>" aria-controls="<?php echo esc_attr( $args['section_id'] ); ?>" <?php if ( $prms_term->slug === $prms_selected ) : ?>aria-current="true"<?php endif; ?>><?php echo esc_html( $prms_term->name ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</div>
		</section>
	<?php endif; ?>
	<section id="<?php echo esc_attr( $args['section_id'] ); ?>" class="prms-editorial prms-job-results" aria-labelledby="<?php echo esc_attr( $args['heading_id'] ); ?>" data-job-results>
		<div class="prms-container">
			<header class="prms-editorial__header">
				<?php if ( $args['eyebrow'] ) : ?><p class="prms-editorial__eyebrow"><?php echo esc_html( $args['eyebrow'] ); ?></p><?php endif; ?>
				<h2 id="<?php echo esc_attr( $args['heading_id'] ); ?>" class="prms-editorial__heading" tabindex="-1"><?php echo esc_html( $args['heading'] ); ?></h2>
				<?php if ( $args['description'] ) : ?><p class="prms-editorial__description"><?php echo esc_html( $args['description'] ); ?></p><?php endif; ?>
			</header>
			<div data-job-content data-summary="<?php echo esc_attr( $prms_count ); ?>">
				<?php if ( '' !== $prms_selected || '' !== $prms_input['job_keyword'] || $prms_show_all ) : ?>
					<p class="prms-job-results__count"><?php echo esc_html( $prms_count ); ?>
						<?php if ( '' !== $prms_input['job_keyword'] ) : ?><a href="<?php echo esc_url( $prms_url( $prms_selected, '' ) ); ?>"><?php esc_html_e( 'Clear search', 'prms' ); ?></a><?php endif; ?>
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
					<?php if ( count( $prms_visible ) < count( $prms_jobs ) ) : ?>
						<a class="prms-btn prms-btn--text" href="<?php echo esc_url( $prms_url( $prms_selected, $prms_input['job_keyword'], true ) ); ?>" data-job-show-all><?php echo esc_html( $args['more_label'] ); ?><img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/jobseekers/arrow.svg' ) ); ?>" alt=""></a>
					<?php endif; ?>
				</div>
			</div>
			<p class="screen-reader-text" role="status" data-job-status data-loaded="<?php esc_attr_e( 'All matching opportunities are shown.', 'prms' ); ?>" data-error="<?php esc_attr_e( 'Could not load opportunities. Please try again.', 'prms' ); ?>"></p>
		</div>
	</section>
</div>
