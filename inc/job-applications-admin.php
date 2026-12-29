<?php
/**
 * Administrator screens, private downloads and notification settings.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

function prms_job_application_menus() {
	add_submenu_page( 'edit.php?post_type=jobs', __( 'Job Submissions', 'prms' ), __( 'Submissions', 'prms' ), 'manage_options', 'prms-job-submissions', 'prms_job_submissions_screen' );
	add_submenu_page( 'edit.php?post_type=jobs', __( 'Jobs Settings', 'prms' ), __( 'Settings', 'prms' ), 'manage_options', 'prms-job-settings', 'prms_job_settings_screen' );
}
add_action( 'admin_menu', 'prms_job_application_menus' );

function prms_require_application_admin() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to access job applications.', 'prms' ), '', array( 'response' => 403 ) );
	}
}

function prms_get_application( $id ) {
	$post = $id ? get_post( $id ) : null;
	if ( ! $post || 'prms_application' !== $post->post_type || 'private' !== $post->post_status ) {
		wp_die( esc_html__( 'Application not found.', 'prms' ), '', array( 'response' => 404 ) );
	}
	return $post;
}

function prms_application_admin_input( $key ) {
	$value = $_GET[ $key ] ?? ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filters.
	return is_string( $value ) ? sanitize_text_field( wp_unslash( $value ) ) : '';
}

function prms_application_action_url( $id, $action ) {
	$action = 'prms_application_' . $action;
	return wp_nonce_url( add_query_arg( array( 'action' => $action, 'application' => $id ), admin_url( 'admin-post.php' ) ), $action . '_' . $id );
}

function prms_job_submissions_screen() {
	prms_require_application_admin();
	$id = absint( prms_application_admin_input( 'application' ) );
	if ( $id ) {
		prms_job_submission_detail( prms_get_application( $id ) );
		return;
	}

	$search = prms_application_admin_input( 'applicant' );
	$job    = prms_application_admin_input( 'job' );
	$order  = 'asc' === prms_application_admin_input( 'order' ) ? 'ASC' : 'DESC';
	$page   = max( 1, absint( prms_application_admin_input( 'paged' ) ) );
	$filter = array( 'relation' => 'AND' );
	if ( '' !== $job ) {
		$filter[] = array(
			'relation' => 'OR',
			array( 'key' => '_prms_job_ref', 'value' => $job, 'compare' => 'LIKE' ),
			array( 'key' => '_prms_job_title', 'value' => $job, 'compare' => 'LIKE' ),
			array( 'key' => '_prms_job_post', 'value' => $job, 'compare' => '=' ),
		);
	}
	if ( '' !== $search ) {
		$filter[] = array(
			'relation' => 'OR',
			array( 'key' => '_prms_applicant_name', 'value' => $search, 'compare' => 'LIKE' ),
			array( 'key' => '_prms_email', 'value' => $search, 'compare' => 'LIKE' ),
		);
	}
	$query = new WP_Query( array(
		'post_type'      => 'prms_application',
		'post_status'    => 'private',
		'posts_per_page' => 20,
		'paged'          => $page,
		'orderby'        => array( 'date' => $order, 'ID' => $order ),
		'meta_query'     => $filter, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Admin search over private applications.
	) );
	$args = array_filter( array( 'applicant' => $search, 'job' => $job, 'order' => strtolower( $order ) ), 'strlen' );
	$base = add_query_arg( array_map( 'rawurlencode', $args ), prms_application_admin_url() );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Job Submissions', 'prms' ); ?></h1>
		<?php if ( '1' === prms_application_admin_input( 'deleted' ) ) : ?>
			<div class="notice notice-success"><p><?php esc_html_e( 'Application and résumé deleted.', 'prms' ); ?></p></div>
		<?php endif; ?>
		<form method="get" action="<?php echo esc_url( admin_url( 'edit.php' ) ); ?>">
			<input type="hidden" name="post_type" value="jobs">
			<input type="hidden" name="page" value="prms-job-submissions">
			<label><?php esc_html_e( 'Applicant name or email', 'prms' ); ?> <input type="search" name="applicant" value="<?php echo esc_attr( $search ); ?>"></label>
			<label><?php esc_html_e( 'Job ID or title', 'prms' ); ?> <input type="search" name="job" value="<?php echo esc_attr( $job ); ?>"></label>
			<label><?php esc_html_e( 'Submission date', 'prms' ); ?>
				<select name="order">
					<option value="desc" <?php selected( $order, 'DESC' ); ?>><?php esc_html_e( 'Newest first', 'prms' ); ?></option>
					<option value="asc" <?php selected( $order, 'ASC' ); ?>><?php esc_html_e( 'Oldest first', 'prms' ); ?></option>
				</select>
			</label>
			<button class="button"><?php esc_html_e( 'Filter', 'prms' ); ?></button>
		</form>
		<table class="widefat striped">
			<thead><tr>
				<?php foreach ( array( __( 'Applicant', 'prms' ), __( 'Email', 'prms' ), __( 'Phone', 'prms' ), __( 'Job title', 'prms' ), __( 'Job ID', 'prms' ), __( 'Submitted', 'prms' ), __( 'Actions', 'prms' ) ) as $heading ) : ?>
					<th scope="col"><?php echo esc_html( $heading ); ?></th>
				<?php endforeach; ?>
			</tr></thead>
			<tbody>
			<?php foreach ( $query->posts as $entry ) : ?>
				<tr>
					<td><a href="<?php echo esc_url( prms_application_admin_url( $entry->ID ) ); ?>"><?php echo esc_html( $entry->post_title ); ?></a></td>
					<?php foreach ( array( '_prms_email', '_prms_phone', '_prms_job_title', '_prms_job_ref' ) as $key ) : ?>
						<td><?php echo esc_html( get_post_meta( $entry->ID, $key, true ) ); ?></td>
					<?php endforeach; ?>
					<td><?php echo esc_html( get_the_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $entry ) ); ?></td>
					<td><a href="<?php echo esc_url( prms_application_admin_url( $entry->ID ) ); ?>"><?php esc_html_e( 'View', 'prms' ); ?></a> |
						<a href="<?php echo esc_url( add_query_arg( 'confirm_delete', '1', prms_application_admin_url( $entry->ID ) ) ); ?>"><?php esc_html_e( 'Delete', 'prms' ); ?></a></td>
				</tr>
			<?php endforeach; ?>
			<?php if ( ! $query->posts ) : ?>
				<tr><td colspan="7"><?php esc_html_e( 'No submissions found.', 'prms' ); ?></td></tr>
			<?php endif; ?>
			</tbody>
		</table>
		<?php if ( $query->max_num_pages > 1 ) : ?>
			<nav class="tablenav" aria-label="<?php esc_attr_e( 'Submissions pagination', 'prms' ); ?>">
				<?php echo wp_kses_post( paginate_links( array( 'base' => $base . '%_%', 'format' => '&paged=%#%', 'current' => $page, 'total' => $query->max_num_pages ) ) ); ?>
			</nav>
		<?php endif; ?>
	</div>
	<?php
}

function prms_job_submission_detail( $entry ) {
	$id = $entry->ID;
	$fields = array(
		__( 'Email address', 'prms' )    => get_post_meta( $id, '_prms_email', true ),
		__( 'Phone number', 'prms' )     => get_post_meta( $id, '_prms_phone', true ),
		__( 'Job title', 'prms' )        => get_post_meta( $id, '_prms_job_title', true ),
		__( 'Job ID', 'prms' )           => get_post_meta( $id, '_prms_job_ref', true ),
		__( 'Submitted', 'prms' )        => get_the_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $entry ),
		__( 'Privacy consent', 'prms' )  => '1' === get_post_meta( $id, '_prms_consent', true ) ? __( 'Accepted', 'prms' ) : __( 'Unavailable', 'prms' ),
		__( 'Notification', 'prms' )     => array(
			'sent'   => __( 'Accepted by WordPress mail transport', 'prms' ),
			'failed' => __( 'Email failed. The application was saved.', 'prms' ),
		)[ get_post_meta( $id, '_prms_email_status', true ) ] ?? __( 'Unavailable', 'prms' ),
	);
	?>
	<div class="wrap">
		<p><a href="<?php echo esc_url( prms_application_admin_url() ); ?>"><?php esc_html_e( 'Back to Submissions', 'prms' ); ?></a></p>
		<h1><?php echo esc_html( $entry->post_title ); ?></h1>
		<dl>
			<?php foreach ( $fields as $label => $value ) : ?>
				<dt><strong><?php echo esc_html( $label ); ?></strong></dt><dd><?php echo esc_html( $value ); ?></dd>
			<?php endforeach; ?>
		</dl>
		<h2><?php esc_html_e( 'Cover letter', 'prms' ); ?></h2>
		<p><?php echo wp_kses( nl2br( esc_html( get_post_meta( $id, '_prms_cover', true ) ?: __( 'None provided.', 'prms' ) ) ), array( 'br' => array() ) ); ?></p>
		<p><a class="button" href="<?php echo esc_url( prms_application_action_url( $id, 'download' ) ); ?>"><?php esc_html_e( 'Download résumé', 'prms' ); ?></a> <?php echo esc_html( get_post_meta( $id, '_prms_resume_name', true ) ); ?></p>
		<?php if ( '1' === prms_application_admin_input( 'confirm_delete' ) ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<p><?php esc_html_e( 'Permanently delete this application and its résumé?', 'prms' ); ?></p>
				<input type="hidden" name="action" value="prms_application_delete">
				<input type="hidden" name="application" value="<?php echo esc_attr( $id ); ?>">
				<?php wp_nonce_field( 'prms_application_delete_' . $id ); ?>
				<button class="button button-secondary"><?php esc_html_e( 'Permanently delete application', 'prms' ); ?></button>
			</form>
		<?php else : ?>
			<p><a href="<?php echo esc_url( add_query_arg( 'confirm_delete', '1', prms_application_admin_url( $id ) ) ); ?>"><?php esc_html_e( 'Delete application', 'prms' ); ?></a></p>
		<?php endif; ?>
	</div>
	<?php
}

function prms_application_download() {
	prms_require_application_admin();
	$id = absint( prms_application_admin_input( 'application' ) );
	check_admin_referer( 'prms_application_download_' . $id );
	prms_get_application( $id );
	$file = get_option( 'prms_job_resume_' . $id );
	$data = is_array( $file ) ? base64_decode( $file['data'], true ) : false;
	if ( ! $data ) {
		wp_die( esc_html__( 'Résumé unavailable.', 'prms' ), '', array( 'response' => 404 ) );
	}
	$name = sanitize_file_name( $file['name'] ) ?: 'resume';
	nocache_headers();
	header( 'Content-Type: application/octet-stream' );
	header( 'X-Content-Type-Options: nosniff' );
	header( 'Content-Disposition: attachment; filename*=UTF-8\'\'' . rawurlencode( $name ) );
	header( 'Content-Length: ' . strlen( $data ) );
	echo $data; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Raw private attachment bytes.
	exit;
}
add_action( 'admin_post_prms_application_download', 'prms_application_download' );

function prms_application_delete() {
	prms_require_application_admin();
	$id = absint( prms_application_post_text( 'application' ) );
	check_admin_referer( 'prms_application_delete_' . $id );
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! wp_delete_post( prms_get_application( $id )->ID, true ) ) {
		wp_die( esc_html__( 'The application could not be deleted.', 'prms' ) );
	}
	wp_safe_redirect( add_query_arg( 'deleted', '1', prms_application_admin_url() ) );
	exit;
}
add_action( 'admin_post_prms_application_delete', 'prms_application_delete' );

function prms_job_settings_screen() {
	prms_require_application_admin();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Jobs Settings', 'prms' ); ?></h1>
		<?php if ( '1' === prms_application_admin_input( 'saved' ) ) : ?>
			<div class="notice notice-success"><p><?php esc_html_e( 'Settings saved.', 'prms' ); ?></p></div>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="prms_save_job_settings">
			<?php wp_nonce_field( 'prms_save_job_settings' ); ?>
			<label for="prms-jobs-email"><?php esc_html_e( 'Application notification email', 'prms' ); ?></label>
			<input class="regular-text" type="email" required id="prms-jobs-email" name="email" value="<?php echo esc_attr( prms_application_recipient() ); ?>">
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

function prms_save_job_settings() {
	prms_require_application_admin();
	check_admin_referer( 'prms_save_job_settings' );
	$email = sanitize_email( prms_application_post_text( 'email' ) );
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! is_email( $email ) ) {
		wp_die( esc_html__( 'Enter a valid notification email address.', 'prms' ), '', array( 'response' => 400 ) );
	}
	update_option( 'prms_jobs_notification_email', $email, false );
	wp_safe_redirect( admin_url( 'edit.php?post_type=jobs&page=prms-job-settings&saved=1' ) );
	exit;
}
add_action( 'admin_post_prms_save_job_settings', 'prms_save_job_settings' );
