<?php
/**
 * Register the PRMS job records and categories.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

function prms_register_jobs() {
	register_post_type(
		'jobs',
		array(
			'labels' => array(
				'name'          => __( 'Jobs', 'prms' ),
				'singular_name' => __( 'Job', 'prms' ),
			),
			'public'        => true,
			'show_in_rest'  => true,
			'has_archive'   => 'jobs',
			'rewrite'       => array( 'slug' => 'jobs', 'with_front' => false ),
			'supports'      => array( 'title', 'editor', 'revisions', 'page-attributes' ),
			'menu_icon'     => 'dashicons-businessperson',
		)
	);

	register_taxonomy(
		'prms_job_category',
		'jobs',
		array(
			'labels' => array(
				'name'          => __( 'Job Categories', 'prms' ),
				'singular_name' => __( 'Job Category', 'prms' ),
			),
			'public'            => true,
			'hierarchical'      => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'rewrite'           => array( 'slug' => 'job-category', 'with_front' => false ),
		)
	);
}
add_action( 'init', 'prms_register_jobs' );
