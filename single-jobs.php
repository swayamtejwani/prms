<?php
/**
 * Individual job listing.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main class="prms-job-detail">
	<?php while ( have_posts() ) : the_post(); ?>
		<?php
		$prms_id = get_the_ID();
		$prms_info = get_post_meta( $prms_id );
		$prms_terms = get_the_terms( $prms_id, 'prms_job_category' );
		$prms_terms = is_array( $prms_terms ) ? $prms_terms : array();
		$prms_job_date = DateTimeImmutable::createFromFormat( '!Ymd', $prms_info['job_date'][0] ?? '', wp_timezone() );
		$prms_date = $prms_job_date ? wp_date( get_option( 'date_format' ), $prms_job_date->getTimestamp() ) : get_the_date();
		$prms_jobseekers = get_page_by_path( 'jobseekers', OBJECT, 'page' );
		$prms_jobs_url = $prms_jobseekers && 'publish' === $prms_jobseekers->post_status ? get_permalink( $prms_jobseekers ) : get_post_type_archive_link( 'jobs' );
		$prms_available = 'publish' === get_post_status() && ! get_post_field( 'post_password', $prms_id );
		$prms_details = array_filter( array(
			__( 'Location', 'prms' ) => $prms_info['job_location'][0] ?? '',
			__( 'Job Type', 'prms' ) => $prms_info['job_type'][0] ?? '',
			__( 'Industry', 'prms' ) => implode( ', ', wp_list_pluck( $prms_terms, 'name' ) ),
			__( 'Posted', 'prms' )   => $prms_date,
		), 'strlen' );
		?>
		<nav class="prms-job-detail__breadcrumb" aria-label="<?php esc_attr_e( 'Breadcrumb', 'prms' ); ?>">
			<ol class="prms-container" role="list">
				<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'prms' ); ?></a></li>
				<li><a href="<?php echo esc_url( $prms_jobs_url ); ?>"><?php esc_html_e( 'Jobs', 'prms' ); ?></a></li>
				<li aria-current="page"><?php echo esc_html( get_the_title() ); ?></li>
			</ol>
		</nav>
		<header class="prms-job-detail__header">
			<div class="prms-container prms-job-detail__header-inner">
				<div>
					<h1><?php echo esc_html( get_the_title() ); ?></h1>
					<?php if ( ! empty( $prms_info['job_company'][0] ) ) : ?><p><?php echo esc_html( $prms_info['job_company'][0] ); ?></p><?php endif; ?>
					<ul class="prms-job-detail__meta" role="list">
						<?php foreach ( $prms_details as $prms_label => $prms_value ) : ?>
							<li><?php printf( esc_html__( '%1$s: %2$s', 'prms' ), esc_html( $prms_label ), esc_html( $prms_value ) ); ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
				<?php if ( $prms_available ) : ?><a class="prms-btn prms-btn--primary" href="#apply"><?php esc_html_e( 'Apply Now', 'prms' ); ?></a><?php endif; ?>
			</div>
		</header>
		<div class="prms-container prms-job-detail__body">
			<article class="prms-job-detail__copy">
				<h2><?php esc_html_e( 'Job Description', 'prms' ); ?></h2>
				<?php the_content(); ?>
				<?php if ( ! post_password_required() && ! empty( $prms_info['job_requirements'][0] ) ) : ?>
					<h2><?php esc_html_e( 'Required Skills & Qualifications', 'prms' ); ?></h2>
					<?php echo wp_kses_post( wpautop( $prms_info['job_requirements'][0] ) ); ?>
				<?php endif; ?>
			</article>
			<?php if ( $prms_available ) : ?>
				<?php get_template_part( 'template-parts/components/job-application-form', null, array( 'job_id' => $prms_id ) ); ?>
			<?php endif; ?>
		</div>
		<?php
		$prms_related = $prms_terms ? get_posts( array(
			'post_type'      => 'jobs',
			'post_status'    => 'publish',
			'posts_per_page' => 3,
			'has_password'   => false,
			'post__not_in'   => array( $prms_id ),
			'tax_query'      => array( array( 'taxonomy' => 'prms_job_category', 'terms' => wp_list_pluck( $prms_terms, 'term_id' ) ) ),
		) ) : array();
		?>
		<?php if ( $prms_related ) : ?>
			<section class="prms-job-detail__related" aria-labelledby="prms-job-related-title">
				<div class="prms-container">
					<p class="prms-editorial__eyebrow"><?php esc_html_e( 'Recommended Positions', 'prms' ); ?></p>
					<h2 id="prms-job-related-title" class="prms-editorial__heading"><?php esc_html_e( 'Similar Job Openings', 'prms' ); ?></h2>
					<ul class="prms-job-results__list" role="list">
						<?php foreach ( $prms_related as $prms_job ) : ?>
							<?php get_template_part( 'template-parts/components/job-card', null, array( 'job' => $prms_job ) ); ?>
						<?php endforeach; ?>
					</ul>
				</div>
			</section>
		<?php endif; ?>
		<?php $prms_contact = get_page_by_path( 'contact', OBJECT, 'page' ); ?>
		<?php if ( $prms_contact && 'publish' === $prms_contact->post_status ) : ?>
			<section class="prms-job-detail__contact" aria-labelledby="prms-job-contact-title">
				<div class="prms-container">
					<div>
						<p class="prms-editorial__eyebrow"><?php esc_html_e( 'Get in Touch', 'prms' ); ?></p>
						<h2 id="prms-job-contact-title" class="prms-editorial__heading"><?php esc_html_e( 'Let Us Help You Find the Perfect Role', 'prms' ); ?></h2>
						<p><?php esc_html_e( 'Our expert recruiters specialize in matching top talent with leading organizations. Share your career goals with us and we’ll connect you with opportunities that align with your skills and aspirations.', 'prms' ); ?></p>
						<a class="prms-btn prms-btn--primary" href="<?php echo esc_url( get_permalink( $prms_contact ) ); ?>"><?php esc_html_e( 'Contact Us Today', 'prms' ); ?></a>
					</div>
					<img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/job-details/contact.png' ) ); ?>" width="500" height="320" loading="lazy" alt="">
				</div>
			</section>
		<?php endif; ?>
	<?php endwhile; ?>
</main>
<?php get_footer(); ?>
