<?php
/**
 * Homepage trust statistics.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_home_id = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
if ( ! $prms_home_id || ! function_exists( 'get_field' ) ) {
	return;
}

$prms_rows = get_field( 'trust_items', $prms_home_id );
if ( ! is_array( $prms_rows ) ) {
	return;
}

get_template_part(
	'template-parts/modules/trust-strip',
	null,
	array(
		'rows' => $prms_rows,
	)
);
