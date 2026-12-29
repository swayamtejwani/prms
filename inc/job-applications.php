<?php
/**
 * Receive and securely store job applications.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

const PRMS_APPLICATION_RESUME_LIMIT = 5 * 1024 * 1024;

function prms_register_job_applications() {
	register_post_type( 'prms_application', array(
		'public'          => false,
		'show_ui'         => false,
		'show_in_rest'    => false,
		'query_var'       => false,
		'rewrite'         => false,
		'supports'        => array( 'title' ),
		'capabilities'    => array_fill_keys( array( 'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'delete_private_posts', 'delete_published_posts', 'delete_others_posts', 'edit_private_posts', 'edit_published_posts', 'create_posts' ), 'manage_options' ),
	) );
}
add_action( 'init', 'prms_register_job_applications' );

function prms_application_post_text( $key, $multiline = false ) {
	$value = $_POST[ $key ] ?? ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- The handler verifies its job-specific nonce.
	if ( ! is_string( $value ) ) {
		return '';
	}
	return $multiline ? sanitize_textarea_field( wp_unslash( $value ) ) : sanitize_text_field( wp_unslash( $value ) );
}

function prms_application_file( $file ) {
	$error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
	if ( in_array( $error, array( UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ), true ) ) {
		return new WP_Error( 'resume_size', __( 'Your résumé must be 5 MB or smaller.', 'prms' ) );
	}
	$tmp = $file['tmp_name'] ?? '';
	if ( UPLOAD_ERR_OK !== $error || ! is_string( $tmp ) || ! is_uploaded_file( $tmp ) || ! is_string( $file['name'] ?? null ) ) {
		return new WP_Error( 'resume_missing', __( 'Upload your résumé as a PDF, DOC or DOCX file.', 'prms' ) );
	}

	$size = filesize( $tmp );
	if ( ! $size || $size > PRMS_APPLICATION_RESUME_LIMIT ) {
		return new WP_Error( 'resume_size', __( 'Your résumé must be a nonempty file of 5 MB or smaller.', 'prms' ) );
	}

	$name = sanitize_file_name( $file['name'] );
	$ext  = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
	$mime = function_exists( 'finfo_open' ) ? ( new finfo( FILEINFO_MIME_TYPE ) )->file( $tmp ) : '';
	$data = file_get_contents( $tmp );
	if ( false === $data || strlen( $data ) !== $size ) {
		return new WP_Error( 'resume_read', __( 'The résumé could not be read. Please try uploading it again.', 'prms' ) );
	}

	$types = array(
		'pdf'  => 'application/pdf',
		'doc'  => 'application/msword',
		'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
	);
	$valid = false;
	if ( 'pdf' === $ext ) {
		$valid = 'application/pdf' === $mime && 0 === strpos( $data, '%PDF-' );
	} elseif ( 'doc' === $ext && in_array( $mime, array( 'application/msword', 'application/x-ole-storage', 'application/CDFV2', 'application/vnd.ms-word' ), true ) ) {
		$valid = 0 === strpos( $data, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1" ) && false !== strpos( $data, "W\0o\0r\0d\0D\0o\0c\0u\0m\0e\0n\0t\0" );
	} elseif ( 'docx' === $ext && in_array( $mime, array( $types['docx'], 'application/zip' ), true ) && class_exists( 'ZipArchive' ) ) {
		$zip = new ZipArchive();
		if ( true === $zip->open( $tmp ) ) {
			$manifest = $zip->getFromName( '[Content_Types].xml', 65536 );
			$valid = is_string( $manifest ) && false !== strpos( $manifest, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml' )
				&& false !== $zip->locateName( 'word/document.xml' ) && false === $zip->locateName( 'word/vbaProject.bin', ZipArchive::FL_NOCASE );
			$zip->close();
		}
	}
	if ( ! $valid ) {
		return new WP_Error( 'resume_type', __( 'Select a valid PDF, DOC or DOCX document.', 'prms' ) );
	}
	return array( 'name' => $name, 'type' => $types[ $ext ], 'data' => base64_encode( $data ) );
}

function prms_application_received() {
	wp_send_json_success( array( 'message' => __( 'Your application was received. Thank you for applying.', 'prms' ) ) );
}

function prms_receive_job_application() {
	$job_id = absint( prms_application_post_text( 'job_id' ) );
	$job    = $job_id ? get_post( $job_id ) : null;
	if ( ! $job || 'jobs' !== $job->post_type || 'publish' !== $job->post_status || '' !== $job->post_password ) {
		wp_send_json_error( array( 'message' => __( 'This job is unavailable. If you selected a large file, check that it is 5 MB or smaller.', 'prms' ) ), 400 );
	}
	if ( ! wp_verify_nonce( prms_application_post_text( 'nonce' ), 'prms_apply_' . $job_id ) ) {
		wp_send_json_error( array( 'message' => __( 'Your form expired. Refresh the job page and try again.', 'prms' ) ), 403 );
	}
	if ( '' !== prms_application_post_text( 'website' ) ) {
		wp_send_json_error( array( 'message' => __( 'The application could not be accepted.', 'prms' ) ), 400 );
	}

	$token = prms_application_post_text( 'attempt' );
	if ( ! preg_match( '/^[a-f0-9]{32}$/D', $token ) ) {
		wp_send_json_error( array( 'message' => __( 'Refresh the job page and try again.', 'prms' ) ), 400 );
	}
	$attempt = 'prms_job_attempt_' . hash( 'sha256', $job_id . ':' . $token );
	$existing = get_posts( array(
		'post_type'      => 'prms_application',
		'post_status'    => 'private',
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'meta_key'       => '_prms_attempt',
		'meta_value'     => $attempt,
	) );
	if ( $existing && get_option( 'prms_job_resume_' . $existing[0] ) ) {
		prms_application_received();
	}

	$name    = prms_application_post_text( 'full_name' );
	$email   = prms_application_post_text( 'email' );
	$phone   = prms_application_post_text( 'phone' );
	$letter  = prms_application_post_text( 'cover_letter', true );
	$digits  = strlen( preg_replace( '/\D/', '', $phone ) );
	if ( '' === $name || strlen( $name ) > 240 || ! is_email( $email ) || ! preg_match( '/^\+?[0-9 .()-]{7,30}$/D', $phone ) ||
		$digits < 7 || $digits > 15 || strlen( $letter ) > 20000 || '1' !== prms_application_post_text( 'consent' ) ) {
		wp_send_json_error( array( 'message' => __( 'Enter your name, a valid email and phone number, and accept the privacy consent. Keep your cover letter within 5,000 characters.', 'prms' ) ), 400 );
	}
	$letter_length = preg_match_all( '/./us', $letter );
	if ( false === $letter_length || $letter_length > 5000 ) {
		wp_send_json_error( array( 'message' => __( 'Keep your cover letter within 5,000 characters.', 'prms' ) ), 400 );
	}

	$ip   = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
	$rate = 'prms_jobs_rate_' . hash_hmac( 'sha256', $ip, wp_salt( 'nonce' ) );
	if ( (int) get_transient( $rate ) >= 8 ) {
		wp_send_json_error( array( 'message' => __( 'Too many applications were submitted recently. Please try again later.', 'prms' ) ), 429 );
	}
	$resume = prms_application_file( $_FILES['resume'] ?? array() ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validate the actual uploaded file.
	if ( is_wp_error( $resume ) ) {
		wp_send_json_error( array( 'message' => $resume->get_error_message() ), 400 );
	}
	if ( ! add_option( $attempt, '1', '', false ) ) {
		wp_send_json_error( array( 'message' => __( 'This application is already being processed. Please wait a moment before retrying.', 'prms' ) ), 409 );
	}

	$job_ref = get_post_meta( $job_id, 'job_id', true ) ?: (string) $job_id;
	$meta    = array(
		'_prms_attempt'    => $attempt,
		'_prms_applicant_name' => $name,
		'_prms_email'      => $email,
		'_prms_phone'      => $phone,
		'_prms_job_post'   => $job_id,
		'_prms_job_title'  => $job->post_title,
		'_prms_job_ref'    => $job_ref,
		'_prms_cover'      => $letter,
		'_prms_consent'    => '1',
		'_prms_resume_name' => $resume['name'],
	);
	$id = wp_insert_post( wp_slash( array( 'post_type' => 'prms_application', 'post_status' => 'private', 'post_title' => $name, 'meta_input' => $meta ) ), true );
	$resume['attempt'] = $attempt;
	if ( is_wp_error( $id ) || ! $id || ! add_option( 'prms_job_resume_' . $id, $resume, '', false ) ) {
		if ( $id && ! is_wp_error( $id ) ) {
			wp_delete_post( $id, true );
		}
		delete_option( $attempt );
		wp_send_json_error( array( 'message' => __( 'We could not save your application. Please try again.', 'prms' ) ), 500 );
	}

	set_transient( $rate, 1 + (int) get_transient( $rate ), HOUR_IN_SECONDS );
	$sent = wp_mail(
		prms_application_recipient(),
		sprintf( __( 'New job application: %s', 'prms' ), sanitize_text_field( $job->post_title ) ),
		sprintf(
			__( "Name: %1\$s\nEmail: %2\$s\nPhone: %3\$s\nJob: %4\$s\nJob ID: %5\$s\n\nCover letter:\n%6\$s\n\nView the application in WordPress:\n%7\$s", 'prms' ),
			$name, $email, $phone, $job->post_title, $job_ref, $letter ?: __( 'None provided', 'prms' ), prms_application_admin_url( $id )
		)
	);
	update_post_meta( $id, '_prms_email_status', $sent ? 'sent' : 'failed' );
	prms_application_received();
}
add_action( 'wp_ajax_prms_apply_for_job', 'prms_receive_job_application' );
add_action( 'wp_ajax_nopriv_prms_apply_for_job', 'prms_receive_job_application' );

function prms_application_recipient() {
	$email = get_option( 'prms_jobs_notification_email', '' );
	return is_email( $email ) ? $email : 'swayam.tejwani@gmail.com';
}

function prms_application_admin_url( $id = 0 ) {
	$url = admin_url( 'edit.php?post_type=jobs&page=prms-job-submissions' );
	return $id ? add_query_arg( 'application', $id, $url ) : $url;
}

function prms_delete_application_resume( $id, $post ) {
	if ( 'prms_application' !== $post->post_type ) {
		return;
	}
	$resume  = get_option( 'prms_job_resume_' . $id, array() );
	$attempt = $resume['attempt'] ?? '';
	delete_option( 'prms_job_resume_' . $id );
	if ( preg_match( '/^prms_job_attempt_[a-f0-9]{64}$/D', $attempt ) ) {
		delete_option( $attempt );
	}
}
add_action( 'deleted_post', 'prms_delete_application_resume', 10, 2 );
