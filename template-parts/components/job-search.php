<?php
/**
 * Job search form shared by the job-search hero.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_search = prms_job_search_input();
$prms_page   = $args['search_page'] && 'publish' === get_post_status( $args['search_page'] ) ? $args['search_page'] : $args['page_id'];
$prms_action = get_permalink( $prms_page );
$prms_icons  = 'assets/images/jobseekers/';
?>
<form class="prms-job-search" action="<?php echo esc_url( $prms_action . '#open-opportunities' ); ?>" method="get" role="search" aria-label="<?php esc_attr_e( 'Find jobs', 'prms' ); ?>">
	<?php if ( ! get_option( 'permalink_structure' ) ) : ?>
		<input type="hidden" name="page_id" value="<?php echo esc_attr( $prms_page ); ?>">
	<?php endif; ?>
	<label class="prms-job-search__field">
		<span class="screen-reader-text"><?php esc_html_e( 'Job title, skills or keyword', 'prms' ); ?></span>
		<img src="<?php echo esc_url( get_theme_file_uri( $prms_icons . 'search.svg' ) ); ?>" alt="">
		<input type="search" name="job_keyword" maxlength="120" placeholder="<?php esc_attr_e( 'Job title, skills or keyword', 'prms' ); ?>" value="<?php echo esc_attr( $prms_search['job_keyword'] ); ?>">
	</label>
	<button type="submit" class="prms-btn prms-btn--primary"><?php esc_html_e( 'Search Jobs', 'prms' ); ?></button>
</form>
