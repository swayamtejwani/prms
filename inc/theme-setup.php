<?php
/**
 * Register theme features and menus.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Set up PRMS theme features.
 */
function prms_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support(
		'custom-logo',
		array(
			'width'       => 140,
			'height'      => 50,
			'flex-width'  => true,
			'flex-height' => true,
		)
	);
	add_theme_support(
		'html5',
		array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' )
	);
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'automatic-feed-links' );

	register_nav_menus(
		array(
			'primary'          => __( 'Primary Menu', 'prms' ),
			'footer'           => __( 'Footer Menu', 'prms' ),
			'footer_services'  => __( 'Footer Services', 'prms' ),
			'footer_company'   => __( 'Footer Company', 'prms' ),
			'footer_resources' => __( 'Footer Resources', 'prms' ),
		)
	);
}
add_action( 'after_setup_theme', 'prms_setup' );
