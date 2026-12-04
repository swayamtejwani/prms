<?php
/**
 * About PRMS defaults shared by the homepage and WP-CLI.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

const PRMS_ABOUT_IMAGE = 'assets/images/homepage-about.jpg';

/**
 * Get the finalized text defaults keyed by field name.
 *
 * @return array About text fields.
 */
function prms_about_defaults() {
	return array(
		'about_eyebrow'     => __( 'Who We Are', 'prms' ),
		'about_heading'     => __( 'Building Teams. Enabling Businesses.', 'prms' ),
		'about_description' => '<p>' . esc_html__( 'PRMS — Your Partner in Placement, Staffing & HR Consulting, is a premier Indian workforce consultancy. Since our inception, we\'ve dedicated ourselves to bridging the gap between dynamic businesses and top-tier professionals. We combine local insights with national reach to design talent solutions that scale.', 'prms' ) . '</p>'
			. '<p>' . esc_html__( 'Our human-first methodology ensures recruitment isn\'t just a transaction, but a catalyst for sustained organizational evolution. Whether it is local contingency hiring or executive leadership placement, we deliver with absolute transparency.', 'prms' ) . '</p>',
	);
}

/**
 * Build the default CTA from the About page permalink.
 *
 * @param int $page_id About page ID.
 * @return array ACF Link data or an empty array.
 */
function prms_about_default_cta( $page_id ) {
	$url = $page_id ? get_permalink( $page_id ) : false;

	return $url ? array(
		'title'  => __( 'Learn More About Us', 'prms' ),
		'url'    => $url,
		'target' => '',
	) : array();
}

/**
 * Get the original About image's description.
 *
 * @return string Image alternative text.
 */
function prms_about_image_alt() {
	return __( 'Business professionals meeting around a conference table.', 'prms' );
}
