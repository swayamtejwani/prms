<?php
/**
 * One published opportunity card.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_job      = $args['job'];
$prms_url      = get_permalink( $prms_job );
$prms_terms    = get_the_terms( $prms_job, 'prms_job_category' );
$prms_location = get_post_meta( $prms_job->ID, 'job_location', true );
$prms_summary  = wp_trim_words( wp_strip_all_tags( $prms_job->post_excerpt ?: $prms_job->post_content ), 24 );
?>
<li class="prms-job-card" data-job-card="<?php echo esc_attr( $prms_job->ID ); ?>">
	<?php if ( is_array( $prms_terms ) ) : ?>
		<p class="prms-job-card__category"><?php echo esc_html( implode( ', ', wp_list_pluck( $prms_terms, 'name' ) ) ); ?></p>
	<?php endif; ?>
	<h3 tabindex="-1"><?php echo esc_html( get_the_title( $prms_job ) ); ?></h3>
	<?php if ( $prms_summary ) : ?><p class="prms-job-card__description"><?php echo esc_html( $prms_summary ); ?></p><?php endif; ?>
	<?php if ( $prms_location ) : ?><p class="prms-job-card__location"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/jobseekers/card-location.svg' ) ); ?>" alt=""><?php echo esc_html( $prms_location ); ?></p><?php endif; ?>
	<div class="prms-job-card__actions">
		<a class="prms-btn prms-btn--text" href="<?php echo esc_url( $prms_url ); ?>"><?php esc_html_e( 'View Details', 'prms' ); ?><span class="screen-reader-text">: <?php echo esc_html( get_the_title( $prms_job ) ); ?></span></a>
		<a class="prms-btn prms-btn--primary" href="<?php echo esc_url( $prms_url ); ?>"><?php esc_html_e( 'Apply Now', 'prms' ); ?><span class="screen-reader-text">: <?php echo esc_html( get_the_title( $prms_job ) ); ?></span></a>
	</div>
</li>
