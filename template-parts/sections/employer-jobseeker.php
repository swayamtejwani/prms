<?php
/**
 * Homepage employer and jobseeker section.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_home_id = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
$prms_panels  = array();

foreach ( prms_audience_defaults() as $prms_name => $prms_defaults ) {
	if ( function_exists( 'get_field' ) && prms_audience_is_configured( $prms_home_id, $prms_name ) ) {
		$prms_values = get_field( $prms_name, $prms_home_id );
	} else {
		$prms_page   = get_page_by_path( $prms_defaults['cta_page'], OBJECT, array( 'page' ) );
		$prms_values = prms_audience_initial_values( $prms_defaults, $prms_page && 'publish' === $prms_page->post_status ? (int) $prms_page->ID : 0 );
	}

	$prms_panel = array(
		'eyebrow'     => trim( $prms_values['eyebrow'] ?? '' ),
		'heading'     => trim( $prms_values['heading'] ?? '' ),
		'description' => trim( $prms_values['description'] ?? '' ),
	);
	$prms_link  = $prms_values['cta'] ?? array();
	$prms_url   = esc_url( $prms_link['url'] ?? '' );
	$prms_label = trim( $prms_link['title'] ?? '' );

	if ( '' !== $prms_url && '' !== $prms_label ) {
		$prms_panel['cta'] = array(
			'url'    => $prms_url,
			'title'  => $prms_label,
			'target' => $prms_link['target'] ?? '',
		);
	}

	if ( array_filter( $prms_panel ) ) {
		$prms_panels[ $prms_name ] = $prms_panel;
	}
}

get_template_part(
	'template-parts/modules/employer-jobseeker',
	null,
	array(
		'panels' => $prms_panels,
	)
);
