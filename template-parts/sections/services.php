<?php
/**
 * Dynamic Services cards on the static homepage.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_home = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
$prms_text = prms_services_defaults();
$prms_rows = null;
if ( $prms_home && function_exists( 'get_field' ) ) {
	foreach ( array_keys( $prms_text ) as $prms_field ) {
		if ( metadata_exists( 'post', $prms_home, $prms_field ) ) {
			$prms_value                = get_field( $prms_field, $prms_home );
			$prms_text[ $prms_field ] = is_string( $prms_value ) ? trim( $prms_value ) : '';
		}
	}
	if ( metadata_exists( 'post', $prms_home, 'services_items' ) || metadata_exists( 'post', $prms_home, '_prms_services_initialized' ) ) {
		$prms_rows = get_field( 'services_items', $prms_home ) ?: array();
	}
}

get_template_part(
	'template-parts/modules/services',
	null,
	array(
		'text' => $prms_text,
		'rows' => $prms_rows,
	)
);
