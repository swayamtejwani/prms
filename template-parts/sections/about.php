<?php
/**
 * Homepage About PRMS section.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_home_id   = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
$prms_content   = prms_about_defaults();
$prms_has_acf   = $prms_home_id && function_exists( 'get_field' );
$prms_cta_saved = $prms_has_acf && metadata_exists( 'post', $prms_home_id, 'about_cta' );
$prms_img_saved = $prms_has_acf && metadata_exists( 'post', $prms_home_id, 'about_image' );
$prms_image_id  = $prms_img_saved ? absint( get_field( 'about_image', $prms_home_id ) ) : 0;

if ( $prms_has_acf ) {
	foreach ( array_keys( $prms_content ) as $prms_field ) {
		if ( metadata_exists( 'post', $prms_home_id, $prms_field ) ) {
			$prms_value                  = get_field( $prms_field, $prms_home_id );
			$prms_content[ $prms_field ] = is_string( $prms_value ) ? trim( $prms_value ) : '';
		}
	}
}

if ( $prms_cta_saved ) {
	$prms_cta = get_field( 'about_cta', $prms_home_id );
} else {
	$prms_page = get_page_by_path( 'about', OBJECT, array( 'page' ) );
	$prms_cta  = prms_about_default_cta( $prms_page && 'publish' === $prms_page->post_status ? (int) $prms_page->ID : 0 );
}

get_template_part(
	'template-parts/modules/about',
	null,
	array(
		'content' => $prms_content,
		'cta' => $prms_cta,
		'image_id' => $prms_image_id,
		'img_saved' => $prms_img_saved,
	)
);
