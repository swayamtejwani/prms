<?php
/**
 * Upgrade stored Hero headings and feature grid icons without rewriting rows.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Resolve an original bundled feature icon from a legacy option.
 */
function prms_builder_original_icon( $variant, $icon ) {
	if ( ! is_string( $icon ) || ! preg_match( '/^[a-z][a-z-]+$/D', $icon ) ) {
		return '';
	}
	if ( in_array( $variant, array( 'icon_features', 'sector_cards' ), true ) ) {
		return prms_editorial_icon_path( $variant, $icon );
	}
	$prefixes = array(
		'service_modal'      => 'assets/icons/service-',
		'editorial_features' => 'assets/icons/why-prms-',
		'industry_tiles'     => 'assets/icons/industry-',
	);
	if ( ! isset( $prefixes[ $variant ] ) ) {
		return '';
	}
	$asset = $prefixes[ $variant ] . $icon . '.svg';
	return is_readable( get_theme_file_path( $asset ) ) ? $asset : '';
}

/**
 * Identify an unchanged attachment seeded with an obsolete sector SVG.
 */
function prms_is_obsolete_sector_icon( $key, $attachment ) {
	if ( ! is_string( $key ) || 0 !== strpos( $key, 'editorial-' ) ) {
		return false;
	}
	$name = substr( $key, strlen( 'editorial-' ) );
	if ( ! isset( prms_sector_icon_replacements()[ $name ] ) ) {
		return false;
	}

	$asset = 'assets/images/editorial/' . $name . '.svg';
	if ( 'builder-icon/' . $asset !== get_post_meta( $attachment, '_prms_seed_asset', true ) ) {
		return false;
	}

	$attached = get_attached_file( $attachment );
	$original = get_theme_file_path( $asset );
	return $attached && is_readable( $attached ) && is_readable( $original )
		&& hash_file( 'sha256', $attached ) === hash_file( 'sha256', $original );
}

/**
 * Convert saved Hero highlight words to inline markup and import feature icons.
 *
 * ## OPTIONS
 *
 * [--dry-run]
 * : Validate and list changes without writing.
 *
 * [--apply]
 * : Update only the affected fields on Home and About.
 */
function prms_update_builder_fields( $args, $assoc_args ) {
	$apply = isset( $assoc_args['apply'] );
	if ( $apply === isset( $assoc_args['dry-run'] ) ) {
		WP_CLI::error( 'Specify exactly one of --dry-run or --apply.' );
	}
	$heading = function_exists( 'acf_get_field' ) ? acf_get_field( 'field_prms_pb_hero_heading' ) : false;
	$icon = function_exists( 'acf_get_field' ) ? acf_get_field( 'field_prms_pb_feature_grid_cards_icon_image' ) : false;
	if ( 'wysiwyg' !== ( $heading['type'] ?? '' ) || 'image' !== ( $icon['type'] ?? '' ) ) {
		WP_CLI::error( 'The updated Page Builder field group is required.' );
	}

	$home = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
	$about = get_page_by_path( 'about', OBJECT, 'page' );
	$changes = array();
	foreach ( array_unique( array_filter( array( $home, (int) ( $about->ID ?? 0 ) ) ) ) as $page_id ) {
		$layouts = get_post_meta( $page_id, 'page_sections', true );
		foreach ( is_array( $layouts ) ? $layouts : array() as $index => $layout ) {
			$prefix = 'page_sections_' . $index . '_';
			if ( 'hero' === $layout ) {
				$name = $prefix . 'heading';
				$value = get_post_meta( $page_id, $name, true );
				$highlight = get_post_meta( $page_id, $prefix . 'heading_highlight', true );
				if ( $highlight && $value ) {
					$legacy = acf_get_field( 'field_prms_pb_hero_heading_highlight' );
					$plain  = wp_strip_all_tags( $value ) === $value;
					$markup = $plain ? prms_hero_heading_markup( $value, $highlight ) : $value;
					if ( $plain && false !== strpos( $markup, 'prms-hero__highlight' ) ) {
						$changes[] = array( $page_id, $name, $heading, $value, $markup, false );
					}
					if ( $legacy && ( ! $plain || false !== strpos( $markup, 'prms-hero__highlight' ) ) ) {
						$changes[] = array( $page_id, $prefix . 'heading_highlight', $legacy, $highlight, '', false );
					}
				}
			}
			if ( 'feature_grid' !== $layout ) {
				continue;
			}

			$variant = get_post_meta( $page_id, $prefix . 'variant', true );
			$count   = (int) get_post_meta( $page_id, $prefix . 'cards', true );
			for ( $card = 0; $card < $count; ++$card ) {
				$card_prefix = $prefix . 'cards_' . $card . '_';
				$name = $card_prefix . 'icon_image';
				$key  = get_post_meta( $page_id, $card_prefix . 'icon', true );
				$before = get_post_meta( $page_id, $name, true );
				$replace = $page_id === (int) ( $about->ID ?? 0 ) && 'sector_cards' === $variant
					&& $before && prms_is_obsolete_sector_icon( $key, (int) $before );
				if ( ! $key || ( ! $replace && metadata_exists( 'post', $page_id, $name ) ) ) {
					continue;
				}
				$asset = prms_builder_original_icon( $variant, $key );
				if ( ! $asset || ! prms_is_static_svg( get_theme_file_path( $asset ) ) ) {
					WP_CLI::error( 'Could not verify original icon ' . $key . ' for ' . $name . '.' );
				}
				$changes[] = array( $page_id, $name, $icon, $before, $asset, true );
			}
		}
	}

	foreach ( $changes as list( $page_id, $name, $field, $before, $value, $is_icon ) ) {
		WP_CLI::log( sprintf( 'Page %d — %s%s', $page_id, $name, $is_icon ? ': ' . basename( $value ) : '' ) );
		if ( ! $apply ) {
			continue;
		}
		if ( $is_icon ) {
			$value = prms_import_builder_asset( $page_id, $value );
		}
		wp_cache_delete( $page_id, 'post_meta' );
		if ( $before !== get_post_meta( $page_id, $name, true ) || ( $is_icon && '' === $before && metadata_exists( 'post', $page_id, $name ) ) ) {
			WP_CLI::error( 'Field changed during migration: ' . $name );
		}
		$field['name'] = $name;
		acf_update_value( wp_slash( $value ), $page_id, $field );
		if ( (string) $value !== (string) get_post_meta( $page_id, $name, true ) ) {
			WP_CLI::error( 'Could not verify saved field ' . $name . '.' );
		}
	}
	WP_CLI::success( sprintf( '%d field changes %s.', count( $changes ), $apply ? 'saved and verified' : 'planned, no writes performed' ) );
}

WP_CLI::add_command( 'prms update-builder-fields', 'prms_update_builder_fields' );
