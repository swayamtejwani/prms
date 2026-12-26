<?php
/**
 * Static homepage recruitment process.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_steps = array(
	array( __( 'Understand', 'prms' ), __( 'Understand your role, business and hiring requirements.', 'prms' ) ),
	array( __( 'Source', 'prms' ), __( 'Identify relevant talent through our recruitment network.', 'prms' ) ),
	array( __( 'Evaluate', 'prms' ), __( 'Screen candidates against skills, experience and requirements.', 'prms' ) ),
	array( __( 'Connect', 'prms' ), __( 'Present the right candidates and support the hiring process.', 'prms' ) ),
);
get_template_part(
	'template-parts/modules/recruitment-process',
	null,
	array(
		'steps' => $prms_steps,
	)
);
