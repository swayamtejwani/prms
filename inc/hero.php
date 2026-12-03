<?php
/**
 * Homepage hero defaults and content helpers.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Get the finalized text defaults shared by the template and CLI setup.
 *
 * @return array Text keyed by ACF field name.
 */
function prms_hero_defaults() {
	return array(
		'hero_eyebrow'           => __( 'INDIAN WORKFORCE EXCELLENCE', 'prms' ),
		'hero_heading'           => __( 'Transforming HR Solutions for Business Success', 'prms' ),
		'hero_heading_highlight' => __( 'Solutions', 'prms' ),
		'hero_description'       => __( 'Connecting businesses with the right talent through placement, staffing and HR consulting solutions.', 'prms' ),
		'hero_tagline'           => __( 'Placement · Staffing · HR Consulting', 'prms' ),
	);
}

/**
 * Get the default CTA labels and destination page slugs.
 *
 * @return array CTA configuration keyed by ACF field name.
 */
function prms_hero_ctas() {
	return array(
		'hero_primary_cta'   => array( __( 'Hire Talent', 'prms' ), 'contact' ),
		'hero_secondary_cta' => array( __( 'Find a Job', 'prms' ), 'jobseekers' ),
	);
}

/**
 * Find the bundled poster image, when available.
 *
 * @return string Theme-relative asset path or an empty string.
 */
function prms_hero_image_asset() {
	foreach ( array( 'webp', 'jpg', 'jpeg', 'png' ) as $extension ) {
		$asset = 'assets/images/homepage-hero.' . $extension;
		$path  = get_theme_file_path( $asset );

		if ( is_file( $path ) && is_readable( $path ) ) {
			return $asset;
		}
	}

	return '';
}

/**
 * Find the bundled original hero video.
 *
 * @return string Theme-relative path or an empty string.
 */
function prms_hero_video_asset() {
	$asset = 'assets/videos/prms-hero.mp4';
	$path  = get_theme_file_path( $asset );

	return is_file( $path ) && is_readable( $path ) ? $asset : '';
}

/**
 * Build a Link field value for a published internal page.
 *
 * @param string $title Button label.
 * @param int    $page_id Destination page ID.
 * @return array ACF Link value or an empty array.
 */
function prms_hero_page_link( $title, $page_id ) {
	$url = $page_id ? get_permalink( $page_id ) : false;
	return $url ? array( 'title' => $title, 'url' => $url, 'target' => '' ) : array();
}

/**
 * Read hero fields while honoring saved empty values.
 *
 * @param int $page_id Static front page ID, or zero when unset.
 * @return array Hero content keyed by ACF field name.
 */
function prms_get_hero_content( $page_id ) {
	$content = prms_hero_defaults() + array( 'hero_image' => 0, 'hero_video' => 0 );
	$ctas    = prms_hero_ctas();
	$content += array_fill_keys( array_keys( $ctas ), array() );

	foreach ( $content as $name => $default ) {
		if ( $page_id && function_exists( 'get_field' ) && metadata_exists( 'post', $page_id, $name ) ) {
			$value = get_field( $name, $page_id );
			if ( isset( $ctas[ $name ] ) ) {
				$content[ $name ] = is_array( $value ) ? $value : array();
			} else {
				$content[ $name ] = is_scalar( $value ) ? $value : '';
			}
		} elseif ( isset( $ctas[ $name ] ) ) {
			list( $title, $slug ) = $ctas[ $name ];
			$page = get_page_by_path( $slug, OBJECT, array( 'page' ) );

			if ( $page && 'publish' === $page->post_status ) {
				$content[ $name ] = prms_hero_page_link( $title, (int) $page->ID );
			}
		}
	}

	return $content;
}

/**
 * Build an escaped heading with just the first whole matching phrase emphasized.
 *
 * @param string $heading Heading text.
 * @param string $highlight Phrase to highlight.
 * @return string Escaped text with an optional fixed span.
 */
function prms_hero_heading_markup( $heading, $highlight ) {
	$highlight = trim( $highlight );
	if ( '' === $highlight || ! preg_match( '/(?<![\p{L}\p{M}\p{N}_])' . preg_quote( $highlight, '/' ) . '(?![\p{L}\p{M}\p{N}_])/iu', $heading, $matches, PREG_OFFSET_CAPTURE ) ) {
		return esc_html( $heading );
	}

	list( $text, $offset ) = $matches[0];

	return esc_html( substr( $heading, 0, $offset ) )
		. '<span class="prms-hero__highlight">' . esc_html( $text ) . '</span>'
		. esc_html( substr( $heading, $offset + strlen( $text ) ) );
}
