<?php
/**
 * Populate the existing FAQ page with editable Page Builder rows.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Seed the FAQ page.
 *
 * ## OPTIONS
 *
 * [--dry-run]
 * : Validate the starter content without writing.
 *
 * [--apply]
 * : Save the starter content to an empty FAQ page.
 */
function prms_seed_faq( $args, $assoc_args ) {
	$apply = isset( $assoc_args['apply'] );
	if ( $apply === isset( $assoc_args['dry-run'] ) ) {
		WP_CLI::error( 'Specify exactly one of --dry-run or --apply.' );
	}

	$page  = get_page_by_path( 'faq', OBJECT, 'page' );
	$field = function_exists( 'acf_get_field' ) ? acf_get_field( 'field_prms_page_sections' ) : false;
	if ( ! $page || in_array( (int) $page->ID, array( (int) get_option( 'page_on_front' ), (int) get_option( 'page_for_posts' ) ), true ) ) {
		WP_CLI::error( 'An existing FAQ page with the slug faq is required.' );
	}
	if ( 'flexible_content' !== ( $field['type'] ?? '' ) || ! function_exists( 'update_field' ) ) {
		WP_CLI::error( 'The updated ACF Pro Page Builder group is required.' );
	}

	$preset = __DIR__ . '/presets/faq.json';
	$rows   = is_readable( $preset ) ? json_decode( file_get_contents( $preset ), true ) : null;
	if ( ! is_array( $rows ) || 4 !== count( $rows ) ) {
		WP_CLI::error( 'The four-section FAQ preset could not be loaded.' );
	}

	$page_id     = (int) $page->ID;
	$definitions = array_column( $field['layouts'], 'sub_fields', 'name' );
	$keyed       = array();
	foreach ( $rows as $index => $row ) {
		$layout = $row['acf_fc_layout'];
		$view   = prms_builder_view( $row );
		$issues = prms_homepage_schema_issues( $row, $definitions[ $layout ] ?? array() );
		if ( $issues || ! $view || ! prms_builder_view_data( $view[0], $row ) ) {
			WP_CLI::error( sprintf( 'Invalid FAQ row %d. %s', $index + 1, implode( ' ', $issues ) ) );
		}
		foreach ( array( 'primary_cta', 'secondary_cta' ) as $link ) {
			if ( empty( $row[ $link ] ) ) {
				continue;
			}
			$destination = get_page_by_path( $row[ $link ]['url'], OBJECT, 'page' );
			$url         = $destination && 'publish' === $destination->post_status ? get_permalink( $destination ) : false;
			if ( ! $url ) {
				WP_CLI::error( 'A published CTA destination is missing: ' . $row[ $link ]['url'] );
			}
			$row[ $link ]['url'] = $url;
		}
		WP_CLI::log( sprintf( '%02d %s — %s', $index + 1, $layout, $row['heading'] ?? sprintf( '%d questions', count( $row['questions'] ) ) ) );
		$row['instance_id'] = wp_generate_uuid4();
		$keyed[] = prms_builder_key_fields( $row, $definitions[ $layout ] );
	}

	wp_cache_delete( $page_id, 'post_meta' );
	clean_post_cache( $page_id );
	if ( '' !== trim( get_post_field( 'post_content', $page_id, 'raw' ) ) || prms_homepage_meta( $page_id, '~^_?page_sections(?:_|$)~' ) ) {
		WP_CLI::error( 'FAQ already has editor content or Page Builder metadata. No content was overwritten.' );
	}
	if ( ! $apply ) {
		WP_CLI::success( 'Validated four FAQ sections. No data was written.' );
		return;
	}
	update_field( $field['key'], wp_slash( $keyed ), $page_id );
	acf_flush_value_cache( $page_id, $field['name'] );
	if ( ! prms_builder_values_match( $keyed, get_field( $field['key'], $page_id, false ) ) ) {
		WP_CLI::error( 'The saved fields did not round-trip. Review the FAQ page before retrying.' );
	}
	WP_CLI::success( 'Saved and verified four editable FAQ sections.' );
}

WP_CLI::add_command( 'prms seed-faq', 'prms_seed_faq' );
