<?php
/**
 * Validate and deliver PRMS consultation enquiries.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Read a scalar POST value without accepting array inputs.
 */
function prms_consultation_value( $name ) {
	return isset( $_POST[ $name ] ) && is_string( $_POST[ $name ] ) ? wp_unslash( $_POST[ $name ] ) : '';
}

/**
 * Deliver a consultation to the configured WordPress administrator address.
 */
function prms_submit_consultation() {
	$page_id  = absint( prms_consultation_value( 'prms_page' ) );
	$instance = prms_builder_instance_token( prms_consultation_value( 'prms_instance' ) );
	$nonce    = prms_consultation_value( 'prms_nonce' );

	if ( ! $instance || 'page' !== get_post_type( $page_id ) || 'publish' !== get_post_status( $page_id ) ||
		! wp_verify_nonce( $nonce, 'prms_consultation_' . $page_id . '_' . $instance ) ) {
		wp_die( esc_html__( 'The form expired. Return to the page and try again.', 'prms' ), '', array( 'response' => 403 ) );
	}

	$row = null;
	foreach ( prms_builder_rows( $page_id ) as $candidate ) {
		if ( 'form_section' === $candidate['acf_fc_layout'] && 'consultation' === ( $candidate['variant'] ?? '' ) &&
			'prms_consultation' === ( $candidate['form_key'] ?? '' ) && $instance === ( $candidate['instance_id'] ?? '' ) ) {
			$row = $candidate;
			break;
		}
	}
	if ( ! $row ) {
		wp_die( esc_html__( 'This form is no longer available.', 'prms' ), '', array( 'response' => 404 ) );
	}

	$name    = sanitize_text_field( prms_consultation_value( 'prms_name' ) );
	$email   = sanitize_email( prms_consultation_value( 'prms_email' ) );
	$phone   = sanitize_text_field( prms_consultation_value( 'prms_phone' ) );
	$company = sanitize_text_field( prms_consultation_value( 'prms_company' ) );
	$message = sanitize_textarea_field( prms_consultation_value( 'prms_message' ) );
	$target  = sanitize_email( get_option( 'admin_email' ) );
	$key     = 'prms_consult_' . substr( hash( 'sha256', strtolower( $email ) ), 0, 32 );
	$status  = 'invalid';

	if ( '' !== prms_consultation_value( 'prms_website' ) ) {
		$status = 'sent';
	} elseif ( '' !== $name && is_email( $email ) && '' !== $message &&
		strlen( $name ) <= 480 && strlen( $phone ) <= 200 && strlen( $company ) <= 480 && strlen( $message ) <= 16000 ) {
		$status = 'unavailable';
		if ( is_email( $target ) && ! get_transient( $key ) ) {
			set_transient( $key, true, MINUTE_IN_SECONDS );
			$body = sprintf( "Name: %s\nEmail: %s\nPhone: %s\nCompany: %s\n\n%s", $name, $email, $phone, $company, $message );
			if ( wp_mail( $target, __( 'New PRMS consultation request', 'prms' ), $body, array( 'Reply-To: ' . $email ) ) ) {
				$status = 'sent';
			} else {
				delete_transient( $key );
			}
		}
	}

	$anchor = prms_builder_anchor( $row['anchor'] ?? '', $row, $page_id ) ?: 'prms-pb-' . $instance;
	$url = add_query_arg( array( 'prms_consultation' => $status, 'prms_form' => $instance ), get_permalink( $page_id ) );
	wp_safe_redirect( $url . '#' . $anchor, 303 );
	exit;
}
add_action( 'admin_post_prms_consultation', 'prms_submit_consultation' );
add_action( 'admin_post_nopriv_prms_consultation', 'prms_submit_consultation' );
