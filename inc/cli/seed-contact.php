<?php
/**
 * Load the finalized Contact page into Page Builder.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Populate an existing empty Contact page.
 *
 * ## OPTIONS
 *
 * [--dry-run]
 * : Validate the preset, images and CTA destinations without writing.
 *
 * [--apply]
 * : Import the original images and save the editable sections.
 */
function prms_seed_contact( $args, $assoc_args ) {
	$apply = isset( $assoc_args['apply'] );
	if ( $apply === isset( $assoc_args['dry-run'] ) ) {
		WP_CLI::error( 'Specify exactly one of --dry-run or --apply.' );
	}

	$page = get_page_by_path( 'contact', OBJECT, 'page' );
	$jobs = get_page_by_path( 'jobseekers', OBJECT, 'page' );
	$field = function_exists( 'acf_get_field' ) ? acf_get_field( 'field_prms_page_sections' ) : false;
	if ( ! $page || in_array( (int) $page->ID, array( (int) get_option( 'page_on_front' ), (int) get_option( 'page_for_posts' ) ), true ) ||
		! $jobs || 'publish' !== $jobs->post_status ) {
		WP_CLI::error( 'An existing Contact page and a published Jobseekers page are required.' );
	}
	if ( 'flexible_content' !== ( $field['type'] ?? '' ) || ! function_exists( 'update_field' ) ) {
		WP_CLI::error( 'The updated ACF Pro Page Builder group is required.' );
	}

	$page_id = (int) $page->ID;
	$ensure_empty = static function () use ( $page_id ) {
		wp_cache_delete( $page_id, 'post_meta' );
		clean_post_cache( $page_id );
		if ( '' !== trim( get_post_field( 'post_content', $page_id, 'raw' ) ) || prms_homepage_meta( $page_id, '~^_?page_sections(?:_|$)~' ) ) {
			WP_CLI::error( 'Contact already has editor content or Page Builder data. No page content was overwritten.' );
		}
	};
	$ensure_empty();

	$preset = __DIR__ . '/presets/contact.json';
	$rows = is_readable( $preset ) ? json_decode( file_get_contents( $preset ), true ) : null;
	if ( ! is_array( $rows ) || 7 !== count( $rows ) ) {
		WP_CLI::error( 'The seven-section Contact preset could not be loaded.' );
	}

	$definitions = array_column( $field['layouts'], 'sub_fields', 'name' );
	$job_url = get_permalink( $jobs );
	$resolve_link = static function ( $link ) use ( $job_url ) {
		if ( 'jobseekers' === $link['url'] ) {
			$link['url'] = $job_url;
		}
		return $link;
	};
	$get_asset = static function ( $file, $write ) use ( $page_id ) {
		$asset = 'assets/images/contact/' . basename( $file );
		$path  = get_theme_file_path( $asset );
		$valid = is_readable( $path ) && ( 'svg' === pathinfo( $path, PATHINFO_EXTENSION ) ? prms_is_static_svg( $path ) : wp_getimagesize( $path ) );
		if ( ! $valid ) {
			WP_CLI::error( 'Original Contact asset missing or invalid: ' . $file );
		}
		return $write ? prms_import_builder_asset( $page_id, $asset, '', 'contact/' . basename( $file ) ) : 0;
	};

	foreach ( $rows as $index => $row ) {
		$issues = prms_homepage_schema_issues( $row, $definitions[ $row['acf_fc_layout'] ] ?? array() );
		$view   = prms_builder_view( $row );
		$preview = $row;
		$preview['image'] = 0;
		if ( $issues || ! $view || ! prms_builder_view_data( $view[0], $preview ) ) {
			WP_CLI::error( sprintf( 'Invalid Contact row %d. %s', $index + 1, implode( ' ', $issues ) ) );
		}
		if ( isset( $row['image'] ) ) {
			$get_asset( $row['image'], false );
		}
		foreach ( $row['cards'] ?? array() as $card ) {
			$get_asset( $card['icon_image'], false );
		}
		WP_CLI::log( sprintf( '%02d %s — %s', $index + 1, $row['acf_fc_layout'], wp_strip_all_tags( $row['heading'] ?? 'Contact options' ) ) );
	}
	if ( ! $apply ) {
		WP_CLI::success( 'Validated seven Contact sections. No data or attachments were written.' );
		return;
	}

	$keyed = array();
	foreach ( $rows as $row ) {
		if ( isset( $row['image'] ) ) {
			$row['image'] = $get_asset( $row['image'], true );
		}
		foreach ( $row['cards'] ?? array() as $index => $card ) {
			$row['cards'][ $index ]['icon_image'] = $get_asset( $card['icon_image'], true );
			$row['cards'][ $index ]['link'] = $resolve_link( $card['link'] );
		}
		foreach ( array( 'primary_cta', 'secondary_cta' ) as $key ) {
			if ( isset( $row[ $key ] ) ) {
				$row[ $key ] = $resolve_link( $row[ $key ] );
			}
		}
		$row['instance_id'] = wp_generate_uuid4();
		$keyed[] = prms_builder_key_fields( $row, $definitions[ $row['acf_fc_layout'] ] );
	}
	$ensure_empty();
	update_field( $field['key'], wp_slash( $keyed ), $page_id );
	acf_flush_value_cache( $page_id, $field['name'] );
	if ( ! prms_builder_values_match( $keyed, get_field( $field['key'], $page_id, false ) ) ) {
		WP_CLI::error( 'The saved fields did not round-trip. Review Contact before retrying.' );
	}
	WP_CLI::success( 'Saved and verified seven editable Contact sections.' );
}

WP_CLI::add_command( 'prms seed-contact', 'prms_seed_contact' );
