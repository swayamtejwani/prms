<?php
/**
 * One-time seeding of the editable About page.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Seed the existing About page from the finalized Figma content.
 *
 * ## OPTIONS
 *
 * [--dry-run]
 * : Preview the ten rows and validate prerequisites without importing or saving.
 *
 * [--apply]
 * : Import the original assets and save the ten rows to an empty About page.
 */
function prms_seed_about( $args, $assoc_args ) {
	$apply = isset( $assoc_args['apply'] );
	if ( $apply === isset( $assoc_args['dry-run'] ) ) {
		WP_CLI::error( 'Specify exactly one of --dry-run or --apply.' );
	}

	$page  = get_page_by_path( 'about', OBJECT, 'page' );
	$field = function_exists( 'acf_get_field' ) ? acf_get_field( 'field_prms_page_sections' ) : false;
	if ( ! $page || 'publish' !== $page->post_status || (int) get_option( 'page_on_front' ) === (int) $page->ID ) {
		WP_CLI::error( 'An existing published About page separate from Home is required.' );
	}
	if ( 'flexible_content' !== ( $field['type'] ?? '' ) || ! function_exists( 'update_field' ) ) {
		WP_CLI::error( 'The ACF Pro Page Builder group is required.' );
	}

	$page_id = (int) $page->ID;
	$pattern = '~^_?page_sections(?:_|$)~';
	if ( '' !== trim( $page->post_content ) || prms_homepage_meta( $page_id, $pattern ) ) {
		WP_CLI::error( 'About already has editor content or Page Builder metadata. No content was overwritten.' );
	}

	$preset = __DIR__ . '/presets/about.json';
	$rows   = is_readable( $preset ) ? json_decode( file_get_contents( $preset ), true ) : null;
	if ( ! is_array( $rows ) || 10 !== count( $rows ) ) {
		WP_CLI::error( 'The ten-row About preset could not be loaded.' );
	}

	$alt_text = array(
		'about-hero.png'       => __( 'Business professionals in a meeting around a conference table.', 'prms' ),
		'about-team.png'       => __( 'A group of colleagues standing together in an office lobby.', 'prms' ),
		'about-vision.png'     => '',
		'about-philosophy.png' => '',
	);
	$definitions = array_column( $field['layouts'], 'sub_fields', 'name' );
	foreach ( $rows as $index => &$row ) {
		$issues = prms_homepage_schema_issues( $row, $definitions[ $row['acf_fc_layout'] ] ?? array() );
		if ( $issues || ! prms_builder_view( $row ) ) {
			WP_CLI::error( sprintf( 'Invalid About preset row %d. %s', $index + 1, implode( ' ', $issues ) ) );
		}

		foreach ( array( 'primary_cta', 'secondary_cta' ) as $name ) {
			if ( ! isset( $row[ $name ] ) ) {
				continue;
			}
			$destination = get_page_by_path( $row[ $name ]['page'], OBJECT, 'page' );
			$url = $destination && 'publish' === $destination->post_status ? get_permalink( $destination ) : false;
			if ( ! $url ) {
				WP_CLI::error( 'An About CTA destination is missing: ' . $row[ $name ]['page'] );
			}
			$row[ $name ] = array( 'title' => $row[ $name ]['title'], 'url' => $url, 'target' => '' );
		}

		foreach ( array( 'image', 'background_image' ) as $name ) {
			if ( ! isset( $row[ $name ] ) ) {
				continue;
			}
			$filename = $row[ $name ];
			if ( ! array_key_exists( $filename, $alt_text ) || ! is_readable( get_theme_file_path( 'assets/images/editorial/' . $filename ) ) ) {
				WP_CLI::error( 'An original About photo is missing: ' . $filename );
			}
		}

		WP_CLI::log( sprintf( '%02d %s / %s — %s', $index + 1, $row['acf_fc_layout'], $row['variant'], $row['heading'] ) );
	}
	unset( $row );

	if ( ! $apply ) {
		WP_CLI::success( 'Ten About rows validated. No page fields or attachments were written.' );
		return;
	}

	$keyed = array();
	foreach ( $rows as $row ) {
		foreach ( array( 'image', 'background_image' ) as $name ) {
			if ( isset( $row[ $name ] ) ) {
				$row[ $name ] = prms_import_builder_asset( $page_id, 'assets/images/editorial/' . $row[ $name ], $alt_text[ $row[ $name ] ], 'about-page/' . $row[ $name ] );
			}
		}
		foreach ( $row['cards'] ?? array() as $index => $card ) {
			$asset = prms_builder_original_icon( $row['variant'], $card['icon'] ?? '' );
			if ( $asset ) {
				$row['cards'][ $index ]['icon_image'] = prms_import_builder_asset( $page_id, $asset );
			}
		}
		$row['instance_id'] = wp_generate_uuid4();
		$keyed[] = prms_builder_key_fields( $row, $definitions[ $row['acf_fc_layout'] ] );
	}

	wp_cache_delete( $page_id, 'post_meta' );
	if ( '' !== trim( get_post_field( 'post_content', $page_id, 'raw' ) ) || prms_homepage_meta( $page_id, $pattern ) ) {
		WP_CLI::error( 'About was edited during seeding. No page fields were overwritten.' );
	}
	update_field( $field['key'], wp_slash( $keyed ), $page_id );
	acf_flush_value_cache( $page_id, $field['name'] );
	if ( ! prms_builder_values_match( $keyed, get_field( $field['key'], $page_id, false ) ) ) {
		WP_CLI::error( 'The About fields did not round-trip. Review the page before retrying.' );
	}
	WP_CLI::success( 'Saved and verified all ten editable About sections.' );
}

/**
 * Reuse or import an original builder asset as a Media Library attachment.
 */
function prms_import_builder_asset( $page_id, $asset, $alt = '', $marker = '' ) {
	$filename = basename( $asset );
	$marker   = $marker ?: 'builder-icon/' . $asset;
	$existing = get_posts( array(
		'post_type'      => 'attachment',
		'post_status'    => 'inherit',
		'post_mime_type' => 'image',
		'meta_key'       => '_prms_seed_asset',
		'meta_value'     => $marker,
		'fields'         => 'ids',
		'posts_per_page' => 1,
	) );
	if ( $existing && is_file( get_attached_file( $existing[0] ) ) ) {
		return (int) $existing[0];
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$temp = wp_tempnam( $filename );
	if ( ! $temp ) {
		WP_CLI::error( 'Could not allocate a temporary file for ' . $filename );
	}

	$attachment = false;
	try {
		if ( copy( get_theme_file_path( $asset ), $temp ) ) {
			$attachment = media_handle_sideload(
				array( 'name' => $filename, 'tmp_name' => $temp, 'error' => 0, 'size' => filesize( $temp ) ),
				$page_id,
				null,
				array( 'meta_input' => array( '_prms_seed_asset' => $marker, '_wp_attachment_image_alt' => $alt ) )
			);
		}
	} finally {
		if ( is_file( $temp ) ) {
			wp_delete_file( $temp );
		}
	}

	if ( ! is_int( $attachment ) || $attachment <= 0 ) {
		WP_CLI::error( 'Could not import the original About photo: ' . $filename );
	}
	return $attachment;
}

WP_CLI::add_command( 'prms seed-about', 'prms_seed_about' );
