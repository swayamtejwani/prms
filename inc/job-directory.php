<?php
/**
 * Public job search and Page Builder view data.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

function prms_job_search_input() {
	$input = array();
	foreach ( array( 'job_keyword', 'job_location' ) as $name ) {
		$value = $_GET[ $name ] ?? ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public search, no writes.
		$input[ $name ] = is_string( $value ) ? sanitize_text_field( wp_html_excerpt( wp_unslash( $value ), 120 ) ) : '';
	}
	return $input;
}

function prms_public_job_posts() {
	static $posts;
	if ( null === $posts ) {
		$posts = get_posts(
			array(
				'post_type'      => 'jobs',
				'post_status'    => 'publish',
				'has_password'   => false,
				'posts_per_page' => -1,
				'orderby'        => array( 'date' => 'DESC', 'ID' => 'DESC' ),
			)
		);
	}
	return $posts;
}

function prms_job_search_locations() {
	$locations = array();
	foreach ( prms_public_job_posts() as $post ) {
		$location = trim( get_post_meta( $post->ID, 'job_location', true ) );
		if ( '' !== $location ) {
			$locations[] = $location;
		}
	}
	$locations = array_unique( $locations );
	natcasesort( $locations );
	return $locations;
}

function prms_job_directory_posts( $input, $terms ) {
	$keywords = preg_split( '/\s+/u', remove_accents( $input['job_keyword'] ), -1, PREG_SPLIT_NO_EMPTY );
	$results  = array();

	foreach ( prms_public_job_posts() as $post ) {
		$location = trim( get_post_meta( $post->ID, 'job_location', true ) );
		if ( '' !== $input['job_location'] && 0 !== strcasecmp( $location, $input['job_location'] ) ) {
			continue;
		}
		if ( $terms && ! has_term( $terms, 'prms_job_category', $post ) ) {
			continue;
		}
		if ( $keywords ) {
			$fields = array( $post->post_title, $post->post_content, $post->post_excerpt );
			foreach ( array( 'job_id', 'job_location', 'job_type', 'job_date', 'job_requirements', 'job_company' ) as $field ) {
				$fields[] = get_post_meta( $post->ID, $field, true );
			}
			$content = remove_accents( html_entity_decode( wp_strip_all_tags( implode( ' ', $fields ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
			foreach ( $keywords as $keyword ) {
				if ( false === stripos( $content, $keyword ) ) {
					continue 2;
				}
			}
		}
		$results[] = $post;
	}
	return $results;
}
