<?php
/**
 * Seed the editable Digital Marketing page from the approved preset.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Populate the existing Digital Marketing page.
 *
 * ## OPTIONS
 *
 * [--dry-run]
 * : Validate the preset, links and bundled assets without writing.
 *
 * [--apply]
 * : Import photos and save the Page Builder rows to the empty page.
 */
function prms_seed_digital_marketing( $args, $assoc_args ) {
	$apply = isset( $assoc_args['apply'] );
	if ( $apply === isset( $assoc_args['dry-run'] ) ) {
		WP_CLI::error( 'Specify exactly one of --dry-run or --apply.' );
	}

	$page = get_page_by_path( 'digitalmarketing', OBJECT, 'page' ) ?: get_page_by_path( 'digital-marketing', OBJECT, 'page' );
	$field = function_exists( 'acf_get_field' ) ? acf_get_field( 'field_prms_page_sections' ) : false;
	if ( ! $page || 'publish' !== $page->post_status || (int) $page->ID === (int) get_option( 'page_on_front' ) ) {
		WP_CLI::error( 'The existing published Digital Marketing page is required.' );
	}
	if ( 'flexible_content' !== ( $field['type'] ?? '' ) || ! function_exists( 'update_field' ) ) {
		WP_CLI::error( 'The updated ACF Pro Page Builder group is required.' );
	}

	$page_id = (int) $page->ID;
	$pattern = '~^_?page_sections(?:_|$)~';
	if ( '' !== trim( $page->post_content ) || prms_homepage_meta( $page_id, $pattern ) ) {
		WP_CLI::error( 'Digital Marketing already has editor content or Page Builder metadata. No content was overwritten.' );
	}

	$preset = __DIR__ . '/presets/digital-marketing.json';
	$rows = is_readable( $preset ) ? json_decode( file_get_contents( $preset ), true ) : null;
	$contact = get_page_by_path( 'contact', OBJECT, 'page' );
	$contact_url = $contact && 'publish' === $contact->post_status ? get_permalink( $contact ) : false;
	if ( ! is_array( $rows ) || 9 !== count( $rows ) || ! $contact_url ) {
		WP_CLI::error( 'The nine-row preset and a published Contact page are required.' );
	}

	$definitions = array_column( $field['layouts'], 'sub_fields', 'name' );
	foreach ( $rows as $index => $row ) {
		$issues = prms_homepage_schema_issues( $row, $definitions[ $row['acf_fc_layout'] ] ?? array() );
		if ( $issues || ! prms_builder_view( $row ) ) {
			WP_CLI::error( sprintf( 'Invalid Digital Marketing preset row %d. %s', $index + 1, implode( ' ', $issues ) ) );
		}

		foreach ( array_filter( array_merge( array( $row['image'] ?? '', $row['background_image'] ?? '' ), array_column( $row['cards'] ?? array(), 'image' ) ) ) as $photo ) {
			$path = get_theme_file_path( 'assets/images/digital-marketing/' . basename( $photo ) );
			if ( ! is_readable( $path ) || ! wp_getimagesize( $path ) ) {
				WP_CLI::error( 'An original Digital Marketing photo is missing: ' . $photo );
			}
		}
		WP_CLI::log( sprintf( '%02d %s / %s — %s', $index + 1, $row['acf_fc_layout'], $row['variant'], wp_strip_all_tags( $row['heading'] ) ) );
	}

	if ( ! $apply ) {
		WP_CLI::success( 'Nine Digital Marketing rows validated. No page fields or attachments were written.' );
		return;
	}

	$import = static function ( $file, $alt = '' ) use ( $page_id ) {
		return prms_import_builder_asset( $page_id, 'assets/images/digital-marketing/' . basename( $file ), $alt, 'digital-marketing/' . $file );
	};
	$alt_text = array(
		'hero.png'        => __( 'A marketing professional working at a laptop.', 'prms' ),
		'pr-team.png'     => __( 'A speaker addressing reporters at a press event.', 'prms' ),
		'social-team.png' => __( 'A smartphone on a tripod recording at a restaurant table.', 'prms' ),
	);
	$keyed = array();
	foreach ( $rows as $row ) {
		if ( isset( $row['primary_cta'] ) ) {
			$row['primary_cta'] = array( 'title' => $row['primary_cta']['title'], 'url' => $contact_url, 'target' => '' );
		}
		if ( isset( $row['image'] ) ) {
			$row['image'] = $import( $row['image'], $alt_text[ $row['image'] ] ?? '' );
		}
		if ( isset( $row['background_image'] ) ) {
			$row['background_image'] = $import( $row['background_image'] );
		}
		foreach ( $row['cards'] ?? array() as $index => $card ) {
			if ( isset( $card['image'] ) ) {
				$row['cards'][ $index ]['image'] = $import( $card['image'] );
			}
		}
		$row['instance_id'] = wp_generate_uuid4();
		$keyed[] = prms_builder_key_fields( $row, $definitions[ $row['acf_fc_layout'] ] );
	}

	wp_cache_delete( $page_id, 'post_meta' );
	clean_post_cache( $page_id );
	if ( '' !== trim( get_post_field( 'post_content', $page_id, 'raw' ) ) || prms_homepage_meta( $page_id, $pattern ) ) {
		WP_CLI::error( 'Digital Marketing was edited during seeding. No page fields were overwritten.' );
	}
	update_field( $field['key'], wp_slash( $keyed ), $page_id );
	acf_flush_value_cache( $page_id, $field['name'] );
	if ( ! prms_builder_values_match( $keyed, get_field( $field['key'], $page_id, false ) ) ) {
		WP_CLI::error( 'The saved fields did not round-trip. Review the page before retrying.' );
	}
	WP_CLI::success( 'Saved and verified all nine editable Digital Marketing sections.' );
}
WP_CLI::add_command( 'prms seed-digital-marketing', 'prms_seed_digital_marketing' );
