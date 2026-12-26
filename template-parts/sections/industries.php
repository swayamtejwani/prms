<?php
/**
 * Static homepage Industries section.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_industries = array(
	'automotive'     => array( __( 'Automotive', 'prms' ), 'industry-cpu.svg' ),
	'biotech'        => array( __( 'Biotech', 'prms' ), 'industry-database.svg' ),
	'banking'        => array( __( 'Banking', 'prms' ), 'industry-heart-pulse.svg' ),
	'bpo-kpo'        => array( __( 'BPO & KPO', 'prms' ), 'industry-factory.svg' ),
	'engineering'    => array( __( 'Engineering', 'prms' ), 'industry-shopping-cart.svg' ),
	'fmcg'           => array( __( 'FMCG', 'prms' ), 'industry-graduation-cap.svg' ),
	'insurance'      => array( __( 'Insurance', 'prms' ), 'industry-truck.svg' ),
	'infrastructure' => array( __( 'Infrastructure', 'prms' ), 'industry-building.svg' ),
	'it'             => array( __( 'Information Technology', 'prms' ), 'industry-coffee.svg' ),
	'retail'         => array( __( 'Retail Industry', 'prms' ), 'industry-truck.svg' ),
);
foreach ( $prms_industries as $prms_key => &$prms_tile ) {
	$prms_tile[] = 'retail' === $prms_key;
}
unset( $prms_tile );

get_template_part(
	'template-parts/modules/industries',
	null,
	array(
		'industries' => $prms_industries,
	)
);
