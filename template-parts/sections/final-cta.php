<?php
/**
 * Homepage Final CTA.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_home_id = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
$prms_has_acf = function_exists( 'get_field' );
$prms_fields  = prms_final_cta_defaults();
$prms_contact = 0;

if ( $prms_has_acf ) {
	foreach ( array_keys( $prms_fields ) as $prms_field ) {
		$prms_fields[ $prms_field ] = $prms_home_id ? get_field( $prms_field, $prms_home_id ) : null;
	}
} else {
	$prms_page    = get_page_by_path( 'contact', OBJECT, array( 'page' ) );
	$prms_contact = $prms_page && 'publish' === $prms_page->post_status ? (int) $prms_page->ID : 0;
}

$prms_heading = trim( (string) $prms_fields['final_cta_heading'] );
$prms_desc    = trim( (string) $prms_fields['final_cta_description'] );
$prms_rows    = array();
$prms_links   = array();

foreach ( (array) $prms_fields['final_cta_features'] as $prms_row ) {
	if ( ! is_array( $prms_row ) ) {
		continue;
	}

	$prms_title = trim( $prms_row['title'] ?? '' );
	$prms_copy  = trim( $prms_row['description'] ?? '' );
	if ( '' !== $prms_title || '' !== $prms_copy ) {
		$prms_rows[] = array( $prms_title, $prms_copy );
	}
}

foreach ( prms_final_cta_labels() as $prms_field => $prms_label ) {
	$prms_link = $prms_has_acf
		? ( $prms_home_id ? get_field( $prms_field, $prms_home_id ) : null )
		: prms_hero_page_link( $prms_label, $prms_contact );

	if ( is_array( $prms_link ) && ! empty( $prms_link['url'] ) && '' !== esc_url( $prms_link['url'] ) && '' !== trim( $prms_link['title'] ?? '' ) ) {
		$prms_links[ $prms_field ] = $prms_link;
	}
}

get_template_part(
	'template-parts/modules/final-cta',
	null,
	array(
		'heading' => $prms_heading,
		'desc' => $prms_desc,
		'rows' => $prms_rows,
		'links' => $prms_links,
	)
);
