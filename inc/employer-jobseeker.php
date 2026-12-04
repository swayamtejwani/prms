<?php
/**
 * Employer and jobseeker section defaults.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Get the initial copy and CTA destinations for both audience panels.
 *
 * @return array Defaults by ACF group name.
 */
function prms_audience_defaults() {
	return array(
		'employers'  => array(
			'eyebrow'     => __( 'For Employers', 'prms' ),
			'heading'     => __( 'Find the Right Talent, Faster.', 'prms' ),
			'description' => __( 'From permanent placement to temporary staffing and executive search, PRMS helps you build the workforce your business needs.', 'prms' ),
			'cta_label'   => __( 'Hire Talent', 'prms' ),
			'cta_page'    => 'contact',
		),
		'jobseekers' => array(
			'eyebrow'     => __( 'For Job Seekers', 'prms' ),
			'heading'     => __( 'Find Your Next Career Opportunity.', 'prms' ),
			'description' => __( 'Connect with relevant opportunities across leading organizations and growing businesses.', 'prms' ),
			'cta_label'   => __( 'Find Jobs', 'prms' ),
			'cta_page'    => 'jobseekers',
		),
	);
}

/**
 * Check whether a panel has saved data, including intentionally cleared values.
 *
 * @param int    $home_id Front page ID.
 * @param string $name ACF group name.
 * @return bool Whether the panel is initialized.
 */
function prms_audience_is_configured( $home_id, $name ) {
	if ( ! $home_id ) {
		return false;
	}

	foreach ( array( $name, $name . '_eyebrow', $name . '_heading', $name . '_description', $name . '_cta' ) as $meta_key ) {
		if ( metadata_exists( 'post', $home_id, $meta_key ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Format the defaults for an ACF group value.
 *
 * @param array $defaults Panel defaults.
 * @param int   $page_id CTA destination page ID.
 * @return array Group field values.
 */
function prms_audience_initial_values( $defaults, $page_id ) {
	$url = $page_id ? get_permalink( $page_id ) : false;

	return array(
		'eyebrow'     => $defaults['eyebrow'],
		'heading'     => $defaults['heading'],
		'description' => $defaults['description'],
		'cta'         => $url ? array(
			'title'  => $defaults['cta_label'],
			'url'    => $url,
			'target' => '',
		) : '',
	);
}
