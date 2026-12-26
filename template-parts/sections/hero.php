<?php
/**
 * Homepage hero with editor-managed content and image.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_home_id    = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
$prms_hero       = prms_get_hero_content( $prms_home_id );
get_template_part(
	'template-parts/modules/hero',
	null,
	array(
		'hero' => $prms_hero,
	)
);
