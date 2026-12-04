<?php
/**
 * Careers CTA defaults for homepage rendering and WP-CLI setup.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

const PRMS_CAREERS_IMAGE = 'assets/images/homepage-careers.jpg';

/**
 * Get the finalized text defaults by ACF field name.
 *
 * @return array Careers text fields.
 */
function prms_careers_defaults() {
	return array(
		'careers_eyebrow'     => __( 'Careers at PRMS', 'prms' ),
		'careers_heading'     => __( 'Your Next Opportunity Could Be Closer Than You Think', 'prms' ),
		'careers_description' => __( 'Join hands with India\'s fastest-growing enterprises and premier MNCs. We offer career-defining roles across diverse specialized industries, paired with complete transparent advisory support through every step.', 'prms' ),
	);
}

/**
 * Get the default button labels.
 *
 * @return array Labels keyed by ACF field name.
 */
function prms_careers_ctas() {
	return array(
		'careers_primary_cta'   => __( 'Browse Open Positions', 'prms' ),
		'careers_secondary_cta' => __( 'Submit Your Resume', 'prms' ),
	);
}

/**
 * Get the original careers image's description.
 *
 * @return string Image alternative text.
 */
function prms_careers_image_alt() {
	return __( 'Professionals collaborating around a table in a modern office.', 'prms' );
}
