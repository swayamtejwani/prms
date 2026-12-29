<?php
/**
 * Private Contact enquiries and email notifications.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

function prms_register_enquiries() {
	register_post_type( 'prms_enquiry', array(
		'labels'       => array(
			'name'          => __( 'Contact Enquiries', 'prms' ),
			'singular_name' => __( 'Contact Enquiry', 'prms' ),
			'all_items'     => __( 'Submissions', 'prms' ),
			'edit_item'     => __( 'View submission', 'prms' ),
		),
		'public'       => false,
		'show_ui'      => true,
		'show_in_rest' => false,
		'query_var'    => false,
		'rewrite'      => false,
		'supports'     => false,
		'menu_icon'    => 'dashicons-email-alt',
		'map_meta_cap' => false,
		'capabilities' => array_fill_keys( array(
			'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts',
			'publish_posts', 'read_private_posts', 'delete_posts', 'delete_private_posts',
			'delete_published_posts', 'delete_others_posts', 'edit_private_posts', 'edit_published_posts',
		), 'manage_options' ) + array( 'create_posts' => 'do_not_allow' ),
	) );
}
add_action( 'init', 'prms_register_enquiries' );

function prms_enquiry_interests() {
	return array(
		'hiring'    => __( 'Hiring / Recruitment Solutions', 'prms' ),
		'staffing'  => __( 'Temporary or Contract Staffing', 'prms' ),
		'hr'        => __( 'HR Consulting or Payroll', 'prms' ),
		'marketing' => __( 'Digital Marketing and Communications', 'prms' ),
		'career'    => __( 'Career or Job Application Support', 'prms' ),
		'partner'   => __( 'Partnerships or Corporate Training', 'prms' ),
		'general'   => __( 'General Enquiry', 'prms' ),
	);
}

function prms_enquiry_recipient() {
	return get_option( 'prms_enquiry_email', 'swayam.tejwani@gmail.com' );
}

/**
 * Return all recipients, or an empty list if any entry is invalid.
 *
 * @param mixed $value Comma-separated notification addresses.
 * @return string[]
 */
function prms_enquiry_parse_recipients( $value ) {
	if ( ! is_string( $value ) || preg_match( '/[\r\n]/', $value ) ) {
		return array();
	}

	$addresses = array_map( 'trim', explode( ',', $value ) );
	foreach ( $addresses as $address ) {
		if ( strlen( $address ) > 254 || ! is_email( $address ) ) {
			return array();
		}
	}

	return array_values( array_unique( $addresses ) );
}

function prms_validate_enquiry( $data ) {
	$phone = $data['phone'];
	$digits = strlen( preg_replace( '/[^0-9]/', '', $phone ) );
	return '' !== $data['name'] && strlen( $data['name'] ) <= 480 &&
		is_email( $data['email'] ) && strlen( $data['email'] ) <= 254 &&
		strlen( $data['company'] ) <= 480 && '' !== $data['message'] && strlen( $data['message'] ) <= 16000 &&
		isset( prms_enquiry_interests()[ $data['interest'] ] ) &&
		( '' === $phone || ( strlen( $phone ) <= 32 && $digits >= 7 && $digits <= 15 && preg_match( '/^\+?[0-9() .-]+$/D', $phone ) ) );
}

function prms_submit_enquiry() {
	$page_id  = absint( prms_consultation_value( 'prms_page' ) );
	$instance = prms_builder_instance_token( prms_consultation_value( 'prms_instance' ) );
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! $instance || 'page' !== get_post_type( $page_id ) ||
		'publish' !== get_post_status( $page_id ) || post_password_required( $page_id ) ||
		! wp_verify_nonce( prms_consultation_value( 'prms_nonce' ), 'prms_enquiry_' . $page_id . '_' . $instance ) ) {
		wp_die( esc_html__( 'The form expired. Reload the Contact page and try again.', 'prms' ), '', array( 'response' => 403 ) );
	}

	$form = null;
	foreach ( prms_builder_rows( $page_id ) as $row ) {
		if ( 'form_section' === $row['acf_fc_layout'] && 'enquiry' === ( $row['variant'] ?? '' ) &&
			'prms_enquiry' === ( $row['form_key'] ?? '' ) && $instance === ( $row['instance_id'] ?? '' ) ) {
			$form = $row;
			break;
		}
	}
	if ( ! $form ) {
		wp_die( esc_html__( 'This enquiry form is unavailable.', 'prms' ), '', array( 'response' => 404 ) );
	}

	$data = array(
		'name'     => sanitize_text_field( prms_consultation_value( 'prms_name' ) ),
		'email'    => trim( prms_consultation_value( 'prms_email' ) ),
		'phone'    => sanitize_text_field( prms_consultation_value( 'prms_phone' ) ),
		'company'  => sanitize_text_field( prms_consultation_value( 'prms_company' ) ),
		'interest' => prms_consultation_value( 'prms_interest' ),
		'message'  => sanitize_textarea_field( prms_consultation_value( 'prms_message' ) ),
	);
	$status = 'invalid';
	if ( '' !== prms_consultation_value( 'prms_website' ) ) {
		$status = 'sent';
	} elseif ( prms_validate_enquiry( $data ) ) {
		$data['email'] = sanitize_email( $data['email'] );
		$key = 'prms_enquiry_' . md5( strtolower( $data['email'] ) );
		$status = 'wait';
		if ( ! get_transient( $key ) ) {
			set_transient( $key, true, MINUTE_IN_SECONDS );
			$status = prms_store_enquiry( $data ) ? 'sent' : 'unavailable';
			if ( 'unavailable' === $status ) {
				delete_transient( $key );
			}
		}
	}

	$anchor = prms_builder_anchor( $form['anchor'] ?? '', $form, $page_id ) ?: 'prms-pb-' . $instance;
	$url = add_query_arg( array( 'prms_enquiry' => $status, 'prms_form' => $instance ), get_permalink( $page_id ) );
	wp_safe_redirect( $url . '#' . $anchor, 303 );
	exit;
}
add_action( 'admin_post_prms_enquiry', 'prms_submit_enquiry' );
add_action( 'admin_post_nopriv_prms_enquiry', 'prms_submit_enquiry' );

function prms_store_enquiry( $data ) {
	$id = wp_insert_post( wp_slash( array(
		'post_type'    => 'prms_enquiry',
		'post_status'  => 'private',
		'post_title'   => $data['name'] . ' — ' . $data['email'],
		'meta_input'   => array( '_prms_enquiry' => $data, '_prms_enquiry_interest' => $data['interest'] ),
	) ), true );
	if ( is_wp_error( $id ) || ! $id ) {
		return false;
	}

	$interest = prms_enquiry_interests()[ $data['interest'] ];
	$link = admin_url( 'post.php?post=' . $id . '&action=edit' );
	$body = sprintf( "Name: %s\nEmail: %s\nPhone: %s\nCompany: %s\nInterested in: %s\n\n%s\n\nView submission: %s", $data['name'], $data['email'], $data['phone'], $data['company'], $interest, $data['message'], $link );
	$recipients = prms_enquiry_parse_recipients( prms_enquiry_recipient() );
	$sent = $recipients && wp_mail( $recipients, __( 'New PRMS contact enquiry', 'prms' ), $body, array( 'Reply-To: ' . $data['email'] ) );
	update_post_meta( $id, '_prms_enquiry_mail', $sent ? 'accepted' : 'failed' );
	return true;
}
