<?php
/**
 * Homepage HR and Recruitment Insights.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_insights = prms_latest_posts_query();

get_template_part(
	'template-parts/modules/latest-blogs',
	null,
	array(
		'insights' => $prms_insights,
	)
);
