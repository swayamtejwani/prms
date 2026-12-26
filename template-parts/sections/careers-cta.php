<?php
/**
 * Homepage Careers CTA section.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_home_id = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
$prms_has_acf = function_exists( 'get_field' );
$prms_content = prms_careers_defaults();
$prms_links   = array();

foreach ( array_keys( $prms_content ) as $prms_field ) {
	if ( $prms_has_acf && $prms_home_id && metadata_exists( 'post', $prms_home_id, $prms_field ) ) {
		$prms_value                  = get_field( $prms_field, $prms_home_id );
		$prms_content[ $prms_field ] = is_string( $prms_value ) ? trim( $prms_value ) : '';
	}
}

$prms_jobseekers_id = null;
foreach ( prms_careers_ctas() as $prms_field => $prms_label ) {
	if ( $prms_has_acf && $prms_home_id && metadata_exists( 'post', $prms_home_id, $prms_field ) ) {
		$prms_link = get_field( $prms_field, $prms_home_id );
	} else {
		if ( null === $prms_jobseekers_id ) {
			$prms_page          = get_page_by_path( 'jobseekers', OBJECT, array( 'page' ) );
			$prms_jobseekers_id = $prms_page && 'publish' === $prms_page->post_status ? (int) $prms_page->ID : 0;
		}
		$prms_link = prms_hero_page_link( $prms_label, $prms_jobseekers_id );
	}

	if ( ! is_array( $prms_link ) || empty( $prms_link['url'] ) || '' === esc_url( $prms_link['url'] ) || '' === trim( $prms_link['title'] ?? '' ) ) {
		continue;
	}

	$prms_links[ $prms_field ] = $prms_link;
}

$prms_image_id = $prms_has_acf && $prms_home_id ? absint( get_field( 'careers_image', $prms_home_id ) ) : 0;
$prms_fallback = ! $prms_has_acf;

get_template_part(
	'template-parts/modules/careers-cta',
	null,
	array(
		'content' => $prms_content,
		'links' => $prms_links,
		'image_id' => $prms_image_id,
		'fallback' => $prms_fallback,
	)
);
