<?php
/**
 * Local newsletter signup and private administrative entries.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

function prms_register_newsletter_subscriptions() {
	register_post_type( 'prms_newsletter', array(
		'public'       => false,
		'show_ui'      => false,
		'show_in_rest' => false,
		'query_var'    => false,
		'rewrite'      => false,
		'supports'     => array( 'title' ),
		'capabilities' => array_fill_keys( array( 'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'delete_private_posts', 'delete_published_posts', 'delete_others_posts', 'edit_private_posts', 'edit_published_posts', 'create_posts' ), 'manage_options' ),
	) );
}
add_action( 'init', 'prms_register_newsletter_subscriptions' );

function prms_newsletter_post_value( $key ) {
	$value = $_POST[ $key ] ?? ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- The request handler validates the nonce.
	return is_string( $value ) ? trim( wp_unslash( $value ) ) : '';
}

function prms_newsletter_redirect( $status ) {
	$page_id = (int) get_option( 'page_for_posts' );
	$blog    = $page_id ? get_permalink( $page_id ) : home_url( '/' );
	wp_safe_redirect( add_query_arg( 'newsletter', $status, $blog ) . '#newsletter', 303 );
	exit;
}

function prms_save_newsletter_subscription() {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! wp_verify_nonce( prms_newsletter_post_value( 'newsletter_nonce' ), 'prms_newsletter' ) ) {
		prms_newsletter_redirect( 'expired' );
	}
	if ( '' !== prms_newsletter_post_value( 'newsletter_website' ) ) {
		prms_newsletter_redirect( 'subscribed' );
	}

	$email = strtolower( prms_newsletter_post_value( 'email' ) );
	if ( strlen( $email ) > 254 || ! is_email( $email ) ) {
		prms_newsletter_redirect( 'invalid' );
	}
	$lock = 'prms_newsletter_email_' . hash_hmac( 'sha256', $email, wp_salt( 'nonce' ) );
	$existing = get_posts( array(
		'post_type'      => 'prms_newsletter',
		'post_status'    => 'private',
		'title'          => $email,
		'fields'         => 'ids',
		'posts_per_page' => 1,
	) );
	if ( $existing || ! add_option( $lock, '1', '', false ) ) {
		prms_newsletter_redirect( 'subscribed' );
	}

	$id = wp_insert_post( wp_slash( array(
		'post_type'   => 'prms_newsletter',
		'post_status' => 'private',
		'post_title'  => $email,
	) ), true );
	if ( ! $id || is_wp_error( $id ) ) {
		delete_option( $lock );
		prms_newsletter_redirect( 'error' );
	}

	prms_newsletter_redirect( 'subscribed' );
}
add_action( 'admin_post_prms_newsletter_subscribe', 'prms_save_newsletter_subscription' );
add_action( 'admin_post_nopriv_prms_newsletter_subscribe', 'prms_save_newsletter_subscription' );

function prms_newsletter_release_email( $id, $post ) {
	if ( 'prms_newsletter' === $post->post_type ) {
		delete_option( 'prms_newsletter_email_' . hash_hmac( 'sha256', $post->post_title, wp_salt( 'nonce' ) ) );
	}
}
add_action( 'deleted_post', 'prms_newsletter_release_email', 10, 2 );

if ( is_admin() ) {
	require_once __DIR__ . '/admin.php';
}
