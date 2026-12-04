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

		$services = 'assets/css/sections/services.css';
		wp_enqueue_style( 'prms-services', get_theme_file_uri( $services ), $dependencies, prms_asset_version( $services ) );

		$audience = 'assets/css/sections/employer-jobseeker.css';
		wp_enqueue_style( 'prms-employer-jobseeker', get_theme_file_uri( $audience ), $dependencies, prms_asset_version( $audience ) );

		$why_prms = 'assets/css/sections/why-prms.css';
		wp_enqueue_style( 'prms-why', get_theme_file_uri( $why_prms ), array( 'prms-services' ), prms_asset_version( $why_prms ) );

		$industries = 'assets/css/sections/industries.css';
		wp_enqueue_style( 'prms-industries', get_theme_file_uri( $industries ), array( 'prms-services' ), prms_asset_version( $industries ) );

		$process = 'assets/css/sections/recruitment-process.css';
		wp_enqueue_style( 'prms-recruitment-process', get_theme_file_uri( $process ), array( 'prms-services' ), prms_asset_version( $process ) );

		$stats = 'assets/css/sections/stats.css';
		wp_enqueue_style( 'prms-stats', get_theme_file_uri( $stats ), $dependencies, prms_asset_version( $stats ) );

		$testimonials = 'assets/css/sections/testimonials.css';
		wp_enqueue_style( 'prms-testimonials', get_theme_file_uri( $testimonials ), array( 'prms-services' ), prms_asset_version( $testimonials ) );

		$careers = 'assets/css/sections/careers-cta.css';
		wp_enqueue_style( 'prms-careers-cta', get_theme_file_uri( $careers ), array( 'prms-services' ), prms_asset_version( $careers ) );

		$blog_card = 'assets/css/components/blog-card.css';
		wp_enqueue_style( 'prms-blog-card', get_theme_file_uri( $blog_card ), $dependencies, prms_asset_version( $blog_card ) );

		$insights = 'assets/css/sections/latest-blogs.css';
		wp_enqueue_style( 'prms-latest-blogs', get_theme_file_uri( $insights ), array( 'prms-services', 'prms-blog-card' ), prms_asset_version( $insights ) );

		$final_cta = 'assets/css/sections/final-cta.css';
		wp_enqueue_style( 'prms-final-cta', get_theme_file_uri( $final_cta ), $dependencies, prms_asset_version( $final_cta ) );

		$stats_counter = 'assets/js/stats-counter.js';
		wp_enqueue_script( 'prms-stats-counter', get_theme_file_uri( $stats_counter ), array( 'jquery' ), prms_asset_version( $stats_counter ), true );

		$service_modal = 'assets/css/components/service-modal.css';
		wp_enqueue_style( 'prms-service-modal', get_theme_file_uri( $service_modal ), array( 'prms-services' ), prms_asset_version( $service_modal ) );

		$service_script = 'assets/js/service-modal.js';
		wp_enqueue_script( 'prms-service-modal', get_theme_file_uri( $service_script ), array(), prms_asset_version( $service_script ), true );

		$hero_video = 'assets/js/hero-video.js';
		wp_enqueue_script( 'prms-hero-video', get_theme_file_uri( $hero_video ), array(), prms_asset_version( $hero_video ), true );
	}

	$script = 'assets/js/main.js';
	wp_enqueue_script( 'prms-main', get_theme_file_uri( $script ), array(), prms_asset_version( $script ), true );

	$navigation = 'assets/js/navigation.js';
	wp_enqueue_script( 'prms-navigation', get_theme_file_uri( $navigation ), array(), prms_asset_version( $navigation ), true );
}
add_action( 'wp_enqueue_scripts', 'prms_enqueue_assets' );
