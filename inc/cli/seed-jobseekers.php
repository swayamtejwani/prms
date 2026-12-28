<?php
/**
 * Populate the existing Jobseekers page with the approved Page Builder preset.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Preview or populate the existing empty Jobseekers page.
 *
 * ## OPTIONS
 *
 * [--dry-run]
 * : Validate rows, assets and links without writing.
 *
 * [--apply]
 * : Import the photos and icons and populate the existing page.
 */
function prms_seed_jobseekers( $args, $options ) {
	$apply = isset( $options['apply'] );
	if ( $apply === isset( $options['dry-run'] ) ) {
		WP_CLI::error( 'Specify exactly one of --dry-run or --apply.' );
	}

	$page    = get_page_by_path( 'jobseekers', OBJECT, 'page' );
	$contact = get_page_by_path( 'contact', OBJECT, 'page' );
	$field   = function_exists( 'acf_get_field' ) ? acf_get_field( 'field_prms_page_sections' ) : false;
	if ( ! $page || 'publish' !== $page->post_status || (int) $page->ID === (int) get_option( 'page_on_front' ) || ! $contact || 'publish' !== $contact->post_status ) {
		WP_CLI::error( 'The existing published Jobseekers and Contact pages are required.' );
	}
	if ( 'flexible_content' !== ( $field['type'] ?? '' ) || ! function_exists( 'update_field' ) ) {
		WP_CLI::error( 'The updated ACF Page Builder group is required.' );
	}

	$page_id = (int) $page->ID;
	$occupied = static function () use ( $page_id ) {
		return '' !== trim( get_post_field( 'post_content', $page_id, 'raw' ) ) || prms_homepage_meta( $page_id, '~^_?page_sections(?:_|$)~' );
	};
	if ( $occupied() ) {
		WP_CLI::error( 'Jobseekers already has editor content or Page Builder metadata.' );
	}

	$preset = __DIR__ . '/presets/jobseekers.json';
	$rows = is_readable( $preset ) ? json_decode( file_get_contents( $preset ), true ) : null;
	if ( ! is_array( $rows ) || 6 !== count( $rows ) ) {
		WP_CLI::error( 'The six-row Jobseekers preset is required.' );
	}

	$definitions = array_column( $field['layouts'], 'sub_fields', 'name' );
	$asset_folder = 'assets/images/jobseekers/';
	$assets = array();
	foreach ( $rows as $index => $row ) {
		$issues = prms_homepage_schema_issues( $row, $definitions[ $row['acf_fc_layout'] ] ?? array() );
		if ( $issues || ! prms_builder_view( $row ) ) {
			WP_CLI::error( sprintf( 'Invalid Jobseekers preset row %d. %s', $index + 1, implode( ' ', $issues ) ) );
		}
		$assets = array_merge( $assets, array( $row['image'] ?? '' ), array_column( $row['cards'] ?? array(), 'image' ), array_column( $row['cards'] ?? array(), 'icon_image' ) );
		WP_CLI::log( sprintf( '%02d %s / %s — %s', $index + 1, $row['acf_fc_layout'], $row['variant'], wp_strip_all_tags( $row['heading'] ) ) );
	}

	foreach ( array_filter( $assets ) as $filename ) {
		$path = get_theme_file_path( $asset_folder . basename( $filename ) );
		if ( ! is_readable( $path ) || ( 'svg' === pathinfo( $path, PATHINFO_EXTENSION ) ? ! prms_is_static_svg( $path ) : ! wp_getimagesize( $path ) ) ) {
			WP_CLI::error( 'Missing or invalid Jobseekers artwork: ' . $filename );
		}
	}
	if ( ! $apply ) {
		WP_CLI::success( 'Six Jobseekers rows validated. No page fields or attachments were written.' );
		return;
	}

	$alt = array(
		'hero.png'          => __( 'Colleagues meeting around a table.', 'prms' ),
		'resume.png'        => __( 'A professional holding a folder in an office.', 'prms' ),
		'profile.png'       => __( 'A desk with paperwork and a laptop.', 'prms' ),
		'opportunities.png' => __( 'A professional reviewing opportunities on a laptop.', 'prms' ),
		'network.png'       => __( 'A group of professionals talking together.', 'prms' ),
	);
	$import = static function ( $filename ) use ( $page_id, $asset_folder, $alt ) {
		return prms_import_builder_asset( $page_id, $asset_folder . basename( $filename ), $alt[ $filename ] ?? '', 'jobseekers/' . $filename );
	};

	$keyed = array();
	foreach ( $rows as $row ) {
		if ( 'job_search' === $row['variant'] ) {
			$row['search_destination'] = $page_id;
		}
		foreach ( array( 'primary_cta', 'secondary_cta' ) as $cta ) {
			if ( 'contact' === ( $row[ $cta ]['url'] ?? '' ) ) {
				$row[ $cta ]['url'] = get_permalink( $contact );
			}
		}
		if ( isset( $row['image'] ) ) {
			$row['image'] = $import( $row['image'] );
		}
		foreach ( $row['cards'] ?? array() as $index => $card ) {
			foreach ( array( 'image', 'icon_image' ) as $name ) {
				if ( isset( $card[ $name ] ) ) {
					$row['cards'][ $index ][ $name ] = $import( $card[ $name ] );
				}
			}
		}
		$row['instance_id'] = wp_generate_uuid4();
		$keyed[] = prms_builder_key_fields( $row, $definitions[ $row['acf_fc_layout'] ] );
	}

	clean_post_cache( $page_id );
	if ( $occupied() ) {
		WP_CLI::error( 'Jobseekers was edited during seeding. Its page fields were not overwritten.' );
	}
	update_field( $field['key'], wp_slash( $keyed ), $page_id );
	acf_flush_value_cache( $page_id, $field['name'] );
	if ( ! prms_builder_values_match( $keyed, get_field( $field['key'], $page_id, false ) ) ) {
		WP_CLI::error( 'The saved Jobseekers fields did not round-trip.' );
	}
	WP_CLI::success( 'Saved and verified all six editable Jobseekers rows.' );
}
WP_CLI::add_command( 'prms seed-jobseekers', 'prms_seed_jobseekers' );
