<?php
/**
 * Queries and navigation for the native posts page.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

function prms_blog_listing_url( $category = '', $page = 1 ) {
	$page_id = (int) get_option( 'page_for_posts' );
	$base    = ( $page_id ? get_permalink( $page_id ) : false ) ?: home_url( '/' );
	$query = array();
	if ( '' !== $category ) {
		$query['blog_category'] = rawurlencode( $category );
	}
	if ( $page > 1 ) {
		$query['blog_page'] = $page;
	}
	return add_query_arg( $query, $base ) . '#blog-posts';
}

function prms_prepare_blog_listing( $query ) {
	if ( is_admin() || ! $query->is_main_query() || ! $query->is_home() ) {
		return;
	}

	$raw_category = $_GET['blog_category'] ?? ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public listing filters.
	$raw_page = $_GET['blog_page'] ?? ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public listing pagination.
	$slug = is_string( $raw_category ) ? sanitize_title( wp_unslash( $raw_category ) ) : '';
	$term = '' !== $slug ? get_term_by( 'slug', $slug, 'category' ) : false;
	$page = is_string( $raw_page ) && ctype_digit( $raw_page ) ? max( 1, (int) $raw_page ) : max( 1, (int) $query->get( 'paged' ) );
	$category = $term ? array( (int) $term->term_id ) : array();

	$source = array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'has_password'        => false,
		'ignore_sticky_posts' => true,
		'category__in'        => $category,
		'orderby'            => array( 'date' => 'DESC', 'ID' => 'DESC' ),
	);
	$featured = get_posts( $source + array( 'posts_per_page' => 1, 'fields' => 'ids' ) );

	foreach ( $source as $key => $value ) {
		$query->set( $key, $value );
	}
	$query->set( 'posts_per_page', 9 );
	$query->set( 'posts_per_archive_page', 9 );
	$query->set( 'paged', $page );
	$query->set( 'post__not_in', $featured ? array( (int) $featured[0] ) : array() );
	$query->set( 'prms_blog_featured', 1 === $page && $featured ? (int) $featured[0] : 0 );
	$query->set( 'prms_blog_category', $term ? $term->slug : '' );
}
add_action( 'pre_get_posts', 'prms_prepare_blog_listing' );
