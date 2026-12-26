<?php
/**
 * Static homepage client logos and testimonial.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_clients = array(
	array( 'client-cynnent.png', 'Cynnent', 207, 69 ),
	array( 'client-workenlive.png', 'WorkenLive', 515, 152 ),
	array( 'client-edci.png', 'EDCI', 321, 158 ),
	array( 'client-lithoera.png', 'Lithoera', 343, 279 ),
);
foreach ( $prms_clients as &$prms_client ) {
	$prms_client[0] = get_theme_file_uri( 'assets/images/clients/' . $prms_client[0] );
}
unset( $prms_client );

get_template_part(
	'template-parts/modules/testimonials',
	null,
	array(
		'clients' => $prms_clients,
	)
);
