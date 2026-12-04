<?php
/**
 * Load the front-end design system.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Use the asset modification time when available.
 *
 * @param string $asset Theme-relative asset path.
 * @return string Asset or theme version.
 */
function prms_asset_version( $asset ) {
	$path  = get_theme_file_path( $asset );
	$mtime = is_file( $path ) && is_readable( $path ) ? filemtime( $path ) : false;

	return false === $mtime ? wp_get_theme()->get( 'Version' ) : (string) $mtime;
}

/**
 * Enqueue the PRMS front-end assets in cascade order.
 */
function prms_enqueue_assets() {
	$dependencies = array();

	foreach ( array( 'variables', 'reset', 'typography', 'layout', 'components', 'responsive', 'header', 'footer' ) as $layer ) {
		$handle = 'prms-' . $layer;
		$asset  = 'assets/css/' . $layer . '.css';

		wp_enqueue_style( $handle, get_theme_file_uri( $asset ), $dependencies, prms_asset_version( $asset ) );

		$dependencies = array( $handle );
	}

	if ( is_front_page() ) {
		$hero = 'assets/css/sections/hero.css';
		wp_enqueue_style( 'prms-hero', get_theme_file_uri( $hero ), $dependencies, prms_asset_version( $hero ) );

		$trust_strip = 'assets/css/sections/trust-strip.css';
		wp_enqueue_style( 'prms-trust-strip', get_theme_file_uri( $trust_strip ), $dependencies, prms_asset_version( $trust_strip ) );

		$about = 'assets/css/sections/about.css';
		wp_enqueue_style( 'prms-about', get_theme_file_uri( $about ), $dependencies, prms_asset_version( $about ) );

		$hero_video = 'assets/js/hero-video.js';
		wp_enqueue_script( 'prms-hero-video', get_theme_file_uri( $hero_video ), array(), prms_asset_version( $hero_video ), true );
	}

	$script = 'assets/js/main.js';
	wp_enqueue_script( 'prms-main', get_theme_file_uri( $script ), array(), prms_asset_version( $script ), true );

	$navigation = 'assets/js/navigation.js';
	wp_enqueue_script( 'prms-navigation', get_theme_file_uri( $navigation ), array(), prms_asset_version( $navigation ), true );
}
add_action( 'wp_enqueue_scripts', 'prms_enqueue_assets' );
