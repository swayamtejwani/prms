<?php
/**
 * Final CTA content defaults.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Get the initial copy and feature rows by ACF field name.
 *
 * @return array Final CTA field values.
 */
function prms_final_cta_defaults() {
	return array(
		'final_cta_heading'     => __( 'Let\'s Build Your Dream Team Together', 'prms' ),
		'final_cta_description' => __( 'From permanent placement to flexible staffing and HR consulting, PRMS helps businesses build the workforce they need to grow.', 'prms' ),
		'final_cta_features'    => array(
			array(
				'title'       => __( 'Collaborative Approach', 'prms' ),
				'description' => __( 'Working closely with you, we\'ll ensure that the candidates we find not only meet your requirements but also align with your company culture.', 'prms' ),
			),
			array(
				'title'       => __( 'Efficiency & Quality', 'prms' ),
				'description' => __( 'We prioritize efficiency without compromising on quality, delivering top-notch candidates without wasting your time.', 'prms' ),
			),
			array(
				'title'       => __( 'Long-term Success', 'prms' ),
				'description' => __( 'Our goal is to help you build a team that will contribute to your business\'s long-term success and growth.', 'prms' ),
			),
		),
	);
}

/**
 * Get the initial Contact button labels by ACF field name.
 *
 * @return array Button labels.
 */
function prms_final_cta_labels() {
	return array(
		'final_cta_primary'   => __( 'Hire Talent', 'prms' ),
		'final_cta_secondary' => __( 'Talk to an HR Expert', 'prms' ),
	);
}
