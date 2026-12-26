<?php
/**
 * Static homepage statistics.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_stats = array(
	array( 12, '+', __( 'Years of Experience', 'prms' ) ),
	array( 1500, '+', __( 'Candidates Recruited', 'prms' ) ),
	array( 50, '+', __( 'Clients', 'prms' ) ),
	array( 30, '+', __( 'Current Job Openings', 'prms' ) ),
);
get_template_part(
	'template-parts/modules/stats',
	null,
	array(
		'stats' => $prms_stats,
	)
);
