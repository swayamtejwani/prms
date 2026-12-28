<?php
/**
 * SVG icon uploads limited to static vector markup.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Verify a small, self-contained SVG without scripting or external resources.
 */
function prms_is_static_svg( $file ) {
	if ( ! class_exists( 'DOMDocument' ) || ! is_file( $file ) || filesize( $file ) > 262144 ) {
		return false;
	}
	$xml = new DOMDocument();
	$data = file_get_contents( $file );
	if ( false === $data || ! $xml->loadXML( $data, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING ) || $xml->doctype ||
		'svg' !== $xml->documentElement->localName || ( new DOMXPath( $xml ) )->query( '//processing-instruction()' )->length ) {
		return false;
	}

	$tags = array( 'svg', 'g', 'defs', 'clipPath', 'path', 'rect', 'circle', 'ellipse', 'line', 'polyline', 'polygon', 'title', 'desc' );
	$attributes = array( 'id', 'width', 'height', 'viewBox', 'fill', 'fill-rule', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'stroke-miterlimit', 'stroke-dasharray', 'stroke-dashoffset', 'clip-path', 'clip-rule', 'd', 'points', 'x', 'y', 'x1', 'y1', 'x2', 'y2', 'cx', 'cy', 'r', 'rx', 'ry', 'opacity', 'fill-opacity', 'stroke-opacity', 'preserveAspectRatio', 'overflow', 'transform', 'style' );
	foreach ( $xml->getElementsByTagName( '*' ) as $node ) {
		if ( 'http://www.w3.org/2000/svg' !== $node->namespaceURI || ! in_array( $node->localName, $tags, true ) ) {
			return false;
		}
		foreach ( $node->attributes as $attribute ) {
			$value = trim( $attribute->value );
			if ( $attribute->namespaceURI || ! in_array( $attribute->name, $attributes, true ) ) {
				return false;
			}
			if ( 'style' === $attribute->name ) {
				if ( 'display: block;' !== $value ) {
					return false;
				}
			} elseif ( 'clip-path' === $attribute->name ) {
				if ( ! preg_match( '/^url\(#[a-zA-Z_][a-zA-Z0-9_-]*\)$/D', $value ) ) {
					return false;
				}
			} elseif ( ! preg_match( '/^[a-zA-Z0-9#.,+% ()_-]*$/D', $value ) || preg_match( '/url\s*\(/i', $value ) ) {
				return false;
			}
		}
	}
	return true;
}

/**
 * Allow SVG through WordPress only for users who can upload media.
 */
function prms_svg_upload_mimes( $mimes ) {
	if ( current_user_can( 'upload_files' ) || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
		$mimes['svg'] = 'image/svg+xml';
	}
	return $mimes;
}
add_filter( 'upload_mimes', 'prms_svg_upload_mimes' );

/**
 * Reject unsafe SVG before WordPress moves it into uploads.
 */
function prms_check_svg_upload( $file ) {
	if ( 'svg' === strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) ) && ! prms_is_static_svg( $file['tmp_name'] ) ) {
		$file['error'] = __( 'Upload a static SVG without scripts, external references, or unsupported markup.', 'prms' );
	}
	return $file;
}
add_filter( 'wp_handle_upload_prefilter', 'prms_check_svg_upload' );
add_filter( 'wp_handle_sideload_prefilter', 'prms_check_svg_upload' );

/**
 * Recognize a verified SVG when the server detects it as plain XML.
 */
function prms_svg_file_type( $data, $file, $filename, $mimes ) {
	if ( 'svg' === strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) ) &&
		in_array( 'image/svg+xml', $mimes ?: get_allowed_mime_types(), true ) && prms_is_static_svg( $file ) ) {
		return array( 'ext' => 'svg', 'type' => 'image/svg+xml', 'proper_filename' => false );
	}
	return $data;
}
add_filter( 'wp_check_filetype_and_ext', 'prms_svg_file_type', 10, 4 );

/**
 * Use the attachment URL directly to preserve original SVG geometry.
 */
function prms_builder_icon_url( $id ) {
	return $id && wp_attachment_is_image( $id ) ? wp_get_attachment_url( $id ) : false;
}

/**
 * Map About sector icon keys to the SVGs used in the finalized Figma frame.
 */
function prms_sector_icon_replacements() {
	return array(
		'pharmaceuticals'    => 'biotechnology',
		'retail'             => 'insurance',
		'telecommunications' => 'sector-technology',
		'infrastructure'     => 'sector-building',
		'automotive'         => 'sector-technology',
		'bpo'                => 'sector-factory',
	);
}

/**
 * Resolve an original editorial SVG for both rendering and asset imports.
 */
function prms_editorial_icon_path( $variant, $icon ) {
	if ( ! is_string( $icon ) || ! preg_match( '/^editorial-([a-z-]+)$/D', $icon, $match ) ) {
		return '';
	}

	$name = $match[1];
	if ( 'sector_cards' === $variant ) {
		$name = prms_sector_icon_replacements()[ $name ] ?? $name;
	}
	$path = 'assets/images/editorial/' . $name . '.svg';
	return is_readable( get_theme_file_path( $path ) ) ? $path : '';
}
