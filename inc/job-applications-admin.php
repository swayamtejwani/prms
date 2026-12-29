<?php
/**
 * Administrator screens, private downloads and notification settings.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

function prms_job_application_menus() {
	$screen = add_submenu_page( 'edit.php?post_type=jobs', __( 'Job Submissions', 'prms' ), __( 'Submissions', 'prms' ), 'manage_options', 'prms-job-submissions', 'prms_job_submissions_screen' );
	if ( $screen ) {
		add_action( 'admin_enqueue_scripts', static function ( $hook ) use ( $screen ) {
			if ( $screen !== $hook ) {
				return;
			}
			$style = 'assets/css/admin/job-submissions.css';
			$script = 'assets/js/job-submissions-admin.js';
			wp_enqueue_style( 'prms-job-submissions', get_theme_file_uri( $style ), array(), prms_asset_version( $style ) );
			wp_enqueue_script( 'prms-job-submissions', get_theme_file_uri( $script ), array(), prms_asset_version( $script ), true );
		} );
	}
	add_submenu_page( 'edit.php?post_type=jobs', __( 'Jobs Settings', 'prms' ), __( 'Settings', 'prms' ), 'manage_options', 'prms-job-settings', 'prms_job_settings_screen' );
}
add_action( 'admin_menu', 'prms_job_application_menus' );

/**
 * Load counts once for the jobs on the current list page.
 *
 * @param int[] $job_ids Visible WordPress job IDs.
 * @return array Counts keyed by job ID.
 */
function prms_job_application_counts( $job_ids ) {
	global $wpdb;
	$job_ids = array_values( array_unique( array_filter( array_map( 'absint', $job_ids ) ) ) );
	if ( ! $job_ids ) {
		return array();
	}

	$placeholders = implode( ', ', array_fill( 0, count( $job_ids ), '%s' ) );
	$rows = $wpdb->get_results( $wpdb->prepare(
		"SELECT m.meta_value AS job_id, COUNT(DISTINCT p.ID) AS total
		FROM {$wpdb->postmeta} AS m
		INNER JOIN {$wpdb->posts} AS p ON p.ID = m.post_id
		WHERE m.meta_key = %s AND p.post_type = %s AND p.post_status = %s
		AND m.meta_value IN ($placeholders)
		GROUP BY m.meta_value",
		array_merge( array( '_prms_job_post', 'prms_application', 'private' ), array_map( 'strval', $job_ids ) )
	), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- A single aggregate for the visible jobs.
	return array_column( $rows, 'total', 'job_id' );
}

function prms_add_job_submissions_column( $columns ) {
	if ( current_user_can( 'manage_options' ) ) {
		$columns['prms_submissions'] = __( 'Submissions', 'prms' );
	}
	return $columns;
}
add_filter( 'manage_jobs_posts_columns', 'prms_add_job_submissions_column' );

function prms_sortable_job_submissions_column( $columns ) {
	if ( current_user_can( 'manage_options' ) ) {
		$columns['prms_submissions'] = array( 'prms_submissions', true );
	}
	return $columns;
}
add_filter( 'manage_edit-jobs_sortable_columns', 'prms_sortable_job_submissions_column' );

/**
 * Sort all matching jobs before WordPress paginates the admin list.
 */
function prms_sort_jobs_by_submissions( $clauses, $query ) {
	if ( ! $query->is_main_query() || 'jobs' !== $query->get( 'post_type' )
		|| 'prms_submissions' !== $query->get( 'orderby' ) || ! current_user_can( 'manage_options' )
		|| 'edit-jobs' !== ( get_current_screen()->id ?? '' ) ) {
		return $clauses;
	}

	global $wpdb;
	$clauses['join'] .= $wpdb->prepare(
		" LEFT JOIN (
			SELECT m.meta_value AS job_id, COUNT(DISTINCT p.ID) AS total
			FROM {$wpdb->postmeta} AS m
			INNER JOIN {$wpdb->posts} AS p ON p.ID = m.post_id
			WHERE m.meta_key = %s AND p.post_type = %s AND p.post_status = %s
			GROUP BY m.meta_value
		) AS prms_application_counts ON prms_application_counts.job_id = CAST({$wpdb->posts}.ID AS CHAR)",
		'_prms_job_post',
		'prms_application',
		'private'
	);
	$order = 'ASC' === strtoupper( (string) $query->get( 'order' ) ) ? 'ASC' : 'DESC';
	$clauses['orderby'] = "COALESCE(prms_application_counts.total, 0) $order, {$wpdb->posts}.post_date DESC, {$wpdb->posts}.ID DESC";
	return $clauses;
}
add_filter( 'posts_clauses', 'prms_sort_jobs_by_submissions', 10, 2 );

function prms_render_job_submissions_column( $column, $job_id ) {
	if ( 'prms_submissions' !== $column || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	global $wp_query;
	static $counts;
	if ( null === $counts ) {
		$counts = prms_job_application_counts( array_merge( array( $job_id ), wp_list_pluck( $wp_query->posts ?? array(), 'ID' ) ) );
	}
	$count = (int) ( $counts[ $job_id ] ?? 0 );
	$url   = add_query_arg( 'job_post', $job_id, prms_application_admin_url() );
	$label = sprintf( _n( '%1$s submission for %2$s', '%1$s submissions for %2$s', $count, 'prms' ), number_format_i18n( $count ), get_the_title( $job_id ) );
	?>
	<a href="<?php echo esc_url( $url ); ?>" aria-label="<?php echo esc_attr( $label ); ?>"><?php echo esc_html( number_format_i18n( $count ) ); ?></a>
	<?php
}
add_action( 'manage_jobs_posts_custom_column', 'prms_render_job_submissions_column', 10, 2 );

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

/**
 * Include historical titles even when the original job was renamed or removed.
 */
function prms_application_job_titles() {
	global $wpdb;
	return $wpdb->get_col( $wpdb->prepare(
		"SELECT DISTINCT m.meta_value
		FROM {$wpdb->postmeta} AS m
		INNER JOIN {$wpdb->posts} AS p ON p.ID = m.post_id
		WHERE m.meta_key = %s AND p.post_type = %s AND p.post_status = %s AND m.meta_value <> ''
		ORDER BY m.meta_value",
		'_prms_job_title',
		'prms_application',
		'private'
	) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Select distinct job titles without loading all application records.
}

function prms_application_bulk_ids( $values ) {
	$values = is_array( $values ) ? array_slice( $values, 0, 20 ) : array();
	$ids    = array();
	foreach ( $values as $value ) {
		if ( is_string( $value ) && ctype_digit( $value ) && (int) $value > 0 ) {
			$ids[] = (int) $value;
		}
	}
	$ids = array_values( array_unique( $ids ) );
	sort( $ids, SORT_NUMERIC );
	return $ids;
}

function prms_application_bulk_records( $values ) {
	$ids = prms_application_bulk_ids( $values );
	return $ids ? get_posts( array(
		'post_type'      => 'prms_application',
		'post_status'    => 'private',
		'post__in'       => $ids,
		'posts_per_page' => count( $ids ),
		'orderby'        => 'ID',
		'order'          => 'ASC',
	) ) : array();
}

function prms_job_submissions_confirm_bulk( $entries ) {
	$ids = wp_list_pluck( $entries, 'ID' );
	?>
	<div class="wrap prms-submissions prms-submissions--detail">
		<p><a href="<?php echo esc_url( prms_application_admin_url() ); ?>"><?php esc_html_e( 'Back to Submissions', 'prms' ); ?></a></p>
		<h1><?php esc_html_e( 'Confirm bulk deletion', 'prms' ); ?></h1>
		<section class="prms-submissions__card prms-submissions__danger">
			<?php if ( $entries ) : ?>
				<p><?php esc_html_e( 'These applications and their resumes will be permanently deleted.', 'prms' ); ?></p>
				<ul>
					<?php foreach ( $entries as $entry ) : ?>
						<li><?php echo esc_html( $entry->post_title . ' — ' . get_post_meta( $entry->ID, '_prms_job_title', true ) ); ?></li>
					<?php endforeach; ?>
				</ul>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="prms_application_bulk_delete">
					<input type="hidden" name="bulk_operation" value="confirm">
					<?php foreach ( $ids as $id ) : ?><input type="hidden" name="applications[]" value="<?php echo esc_attr( $id ); ?>"><?php endforeach; ?>
					<?php wp_nonce_field( 'prms_application_bulk_confirm_' . implode( ',', $ids ) ); ?>
					<button class="button prms-submissions__delete"><?php esc_html_e( 'Permanently delete selected applications', 'prms' ); ?></button>
					<a class="button" href="<?php echo esc_url( prms_application_admin_url() ); ?>"><?php esc_html_e( 'Cancel', 'prms' ); ?></a>
				</form>
			<?php else : ?>
				<p><?php esc_html_e( 'No selected applications are available for deletion.', 'prms' ); ?></p>
			<?php endif; ?>
		</section>
	</div>
	<?php
}

function prms_application_bulk_delete() {
	prms_require_application_admin();
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
		wp_die( esc_html__( 'Submit the bulk action from the Submissions screen.', 'prms' ), '', array( 'response' => 405 ) );
	}
	$ids = prms_application_bulk_ids( $_POST['applications'] ?? array() ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Numeric IDs are normalized and bound to the confirmation nonce below.
	$operation = prms_application_post_text( 'bulk_operation' );
	if ( 'delete' === $operation ) {
		check_admin_referer( 'prms_application_bulk_delete' );
		$url = $ids ? add_query_arg( 'confirm_bulk', rawurlencode( implode( ',', $ids ) ), prms_application_admin_url() ) : add_query_arg( 'failed', '1', prms_application_admin_url() );
		wp_safe_redirect( $url );
		exit;
	}
	if ( 'confirm' !== $operation || ! $ids ) {
		wp_die( esc_html__( 'No supported bulk action was selected.', 'prms' ), '', array( 'response' => 400 ) );
	}
	check_admin_referer( 'prms_application_bulk_confirm_' . implode( ',', $ids ) );
	$deleted = 0;
	foreach ( prms_application_bulk_records( array_map( 'strval', $ids ) ) as $entry ) {
		if ( wp_delete_post( $entry->ID, true ) ) {
			++$deleted;
		}
	}
	wp_safe_redirect( add_query_arg( array( 'deleted' => $deleted, 'failed' => count( $ids ) - $deleted ), prms_application_admin_url() ) );
	exit;
}
add_action( 'admin_post_prms_application_bulk_delete', 'prms_application_bulk_delete' );

function prms_job_submissions_screen() {
	prms_require_application_admin();
	$id = absint( prms_application_admin_input( 'application' ) );
	if ( $id ) {
		prms_job_submission_detail( prms_get_application( $id ) );
		return;
	}
	$bulk = prms_application_admin_input( 'confirm_bulk' );
	if ( '' !== $bulk ) {
		prms_job_submissions_confirm_bulk( prms_application_bulk_records( explode( ',', $bulk ) ) );
		return;
	}

	$search = prms_application_admin_input( 'applicant' );
	$job    = prms_application_admin_input( 'job' );
	$job_post = absint( prms_application_admin_input( 'job_post' ) );
	if ( preg_match( '/^post:([1-9][0-9]*)$/D', $job, $match ) ) {
		$job_post = (int) $match[1];
		$job      = '';
	} elseif ( 0 === strpos( $job, 'title:' ) ) {
		$job = substr( $job, strlen( 'title:' ) );
	}
	$order  = 'asc' === prms_application_admin_input( 'order' ) ? 'ASC' : 'DESC';
	$page   = max( 1, absint( prms_application_admin_input( 'paged' ) ) );
	$filter = array( 'relation' => 'AND' );
	if ( $job_post ) {
		$filter[] = array( 'key' => '_prms_job_post', 'value' => (string) $job_post, 'compare' => '=' );
	} elseif ( '' !== $job ) {
		$filter[] = array( 'key' => '_prms_job_title', 'value' => $job, 'compare' => '=' );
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
	$args = array_filter( array( 'applicant' => $search, 'job' => $job_post || '' === $job ? '' : 'title:' . $job, 'job_post' => $job_post ? (string) $job_post : '', 'order' => strtolower( $order ) ), 'strlen' );
	$base = add_query_arg( array_map( 'rawurlencode', $args ), prms_application_admin_url() );
	$sort = add_query_arg( 'order', 'ASC' === $order ? 'desc' : 'asc', $base );
	$deleted = absint( prms_application_admin_input( 'deleted' ) );
	$failed = absint( prms_application_admin_input( 'failed' ) );
	?>
	<div class="wrap prms-submissions">
		<h1><?php esc_html_e( 'Job Submissions', 'prms' ); ?></h1>
		<?php if ( $deleted ) : ?>
			<div class="notice notice-success"><p><?php printf( esc_html( _n( '%s application and its resume deleted.', '%s applications and their resumes deleted.', $deleted, 'prms' ) ), esc_html( number_format_i18n( $deleted ) ) ); ?></p></div>
		<?php endif; ?>
		<?php if ( $failed ) : ?><div class="notice notice-warning"><p><?php esc_html_e( 'Some selected applications were unavailable or could not be deleted.', 'prms' ); ?></p></div><?php endif; ?>
		<form class="prms-submissions__filters" method="get" action="<?php echo esc_url( admin_url( 'edit.php' ) ); ?>">
			<input type="hidden" name="post_type" value="jobs">
			<input type="hidden" name="page" value="prms-job-submissions">
			<label><?php esc_html_e( 'Applicant name or email', 'prms' ); ?> <input type="search" name="applicant" value="<?php echo esc_attr( $search ); ?>"></label>
			<input type="hidden" name="order" value="<?php echo esc_attr( strtolower( $order ) ); ?>">
			<label><?php esc_html_e( 'Job title', 'prms' ); ?>
				<select name="job">
					<option value=""><?php esc_html_e( 'All job titles', 'prms' ); ?></option>
					<?php if ( $job_post ) : ?>
						<option value="<?php echo esc_attr( 'post:' . $job_post ); ?>" selected><?php echo esc_html( 'jobs' === get_post_type( $job_post ) ? get_the_title( $job_post ) : __( 'Selected job', 'prms' ) ); ?></option>
					<?php endif; ?>
					<?php foreach ( prms_application_job_titles() as $title ) : ?>
						<option value="<?php echo esc_attr( 'title:' . $title ); ?>" <?php selected( $job_post ? '' : $job, $title ); ?>><?php echo esc_html( $title ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<button class="button"><?php esc_html_e( 'Filter', 'prms' ); ?></button>
			<?php if ( '' !== $search || '' !== $job || $job_post ) : ?><a href="<?php echo esc_url( prms_application_admin_url() ); ?>"><?php esc_html_e( 'Clear filters', 'prms' ); ?></a><?php endif; ?>
		</form>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-prms-submissions-bulk>
		<input type="hidden" name="action" value="prms_application_bulk_delete">
		<?php wp_nonce_field( 'prms_application_bulk_delete' ); ?>
		<?php if ( $query->posts ) : ?>
			<div class="prms-submissions__bulk">
				<label class="screen-reader-text" for="prms-application-bulk"><?php esc_html_e( 'Bulk actions', 'prms' ); ?></label>
				<select id="prms-application-bulk" name="bulk_operation" required>
					<option value=""><?php esc_html_e( 'Bulk actions', 'prms' ); ?></option>
					<option value="delete"><?php esc_html_e( 'Delete', 'prms' ); ?></option>
				</select>
				<button class="button"><?php esc_html_e( 'Apply', 'prms' ); ?></button>
			</div>
		<?php endif; ?>
		<div class="prms-submissions__table">
		<table class="widefat striped">
			<thead><tr>
				<td class="prms-submissions__checkbox"><?php if ( $query->posts ) : ?><input type="checkbox" data-prms-select-all aria-label="<?php esc_attr_e( 'Select all submissions on this page', 'prms' ); ?>" hidden><?php endif; ?></td>
				<?php foreach ( array( __( 'Applicant', 'prms' ), __( 'Email', 'prms' ), __( 'Phone', 'prms' ), __( 'Job title', 'prms' ) ) as $heading ) : ?>
					<th scope="col"><?php echo esc_html( $heading ); ?></th>
				<?php endforeach; ?>
				<th scope="col" aria-sort="<?php echo 'ASC' === $order ? 'ascending' : 'descending'; ?>">
					<a href="<?php echo esc_url( $sort ); ?>"><?php esc_html_e( 'Submission date', 'prms' ); ?> <span aria-hidden="true"><?php echo 'ASC' === $order ? '↑' : '↓'; ?></span></a>
				</th>
				<th scope="col"><?php esc_html_e( 'Actions', 'prms' ); ?></th>
			</tr></thead>
			<tbody>
			<?php foreach ( $query->posts as $entry ) : ?>
				<tr>
					<td class="prms-submissions__checkbox"><input type="checkbox" name="applications[]" value="<?php echo esc_attr( $entry->ID ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Select submission from %s', 'prms' ), $entry->post_title ) ); ?>"></td>
					<th scope="row"><strong><a href="<?php echo esc_url( prms_application_admin_url( $entry->ID ) ); ?>"><?php echo esc_html( $entry->post_title ); ?></a></strong></th>
					<?php foreach ( array( '_prms_email', '_prms_phone', '_prms_job_title' ) as $key ) : ?>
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
		</div>
		</form>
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
	<div class="wrap prms-submissions prms-submissions--detail">
		<p><a href="<?php echo esc_url( prms_application_admin_url() ); ?>"><?php esc_html_e( 'Back to Submissions', 'prms' ); ?></a></p>
		<h1><?php echo esc_html( $entry->post_title ); ?></h1>
		<section class="prms-submissions__card">
			<h2><?php esc_html_e( 'Application details', 'prms' ); ?></h2>
		<dl class="prms-submissions__details">
			<?php foreach ( $fields as $label => $value ) : ?>
				<div><dt><?php echo esc_html( $label ); ?></dt><dd><?php echo esc_html( $value ); ?></dd></div>
			<?php endforeach; ?>
		</dl>
		</section>
		<section class="prms-submissions__card">
		<h2><?php esc_html_e( 'Cover letter', 'prms' ); ?></h2>
		<p><?php echo wp_kses( nl2br( esc_html( get_post_meta( $id, '_prms_cover', true ) ?: __( 'None provided.', 'prms' ) ) ), array( 'br' => array() ) ); ?></p>
		</section>
		<section class="prms-submissions__card">
			<h2><?php esc_html_e( 'Resume', 'prms' ); ?></h2>
			<p class="prms-submissions__file"><a class="button button-primary" href="<?php echo esc_url( prms_application_action_url( $id, 'download' ) ); ?>"><?php esc_html_e( 'Download resume', 'prms' ); ?></a> <span><?php echo esc_html( get_post_meta( $id, '_prms_resume_name', true ) ); ?></span></p>
		</section>
		<?php if ( '1' === prms_application_admin_input( 'confirm_delete' ) ) : ?>
			<form class="prms-submissions__card prms-submissions__danger" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<p><?php esc_html_e( 'Permanently delete this application and its resume?', 'prms' ); ?></p>
				<input type="hidden" name="action" value="prms_application_delete">
				<input type="hidden" name="application" value="<?php echo esc_attr( $id ); ?>">
				<?php wp_nonce_field( 'prms_application_delete_' . $id ); ?>
				<button class="button prms-submissions__delete"><?php esc_html_e( 'Permanently delete application', 'prms' ); ?></button>
				<a class="button" href="<?php echo esc_url( prms_application_admin_url( $id ) ); ?>"><?php esc_html_e( 'Cancel', 'prms' ); ?></a>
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
		wp_die( esc_html__( 'Resume unavailable.', 'prms' ), '', array( 'response' => 404 ) );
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
