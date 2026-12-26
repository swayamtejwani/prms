<?php
/**
 * Static homepage Why PRMS section.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_features = array(
	'experience'   => array(
		__( '12+ Years of Experience', 'prms' ),
		__( 'A proven track record of helping companies scale since 2012.', 'prms' ),
	),
	'industry'     => array(
		__( 'Industry-Specific Expertise', 'prms' ),
		__( 'Expert recruiters aligned to specialized business domains.', 'prms' ),
	),
	'talent'       => array(
		__( 'Quality Talent Network', 'prms' ),
		__( 'Pre-vetted, high-fidelity candidate database ready to deliver.', 'prms' ),
	),
	'recruitment'  => array(
		__( 'Recruitment/Staffing expertise', 'prms' ),
		__( 'We nurture empathetic long-term relations, not transactions.', 'prms' ),
	),
	'hr'           => array(
		__( 'HR solutions', 'prms' ),
		__( 'Meticulous legal and operational compliance across processes.', 'prms' ),
	),
	'partnerships' => array(
		__( 'Long-Term Client Partnerships', 'prms' ),
		__( '94% client retention rate signifying deep strategic trust.', 'prms' ),
	),
);
$prms_features = array_map( static function ( $icon, $copy ) { return array( $icon, ...$copy ); }, array_keys( $prms_features ), $prms_features );

get_template_part(
	'template-parts/modules/why-prms',
	null,
	array(
		'features' => $prms_features,
	)
);
