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

	$legacy  = is_front_page();
	$modules = array();
	if ( is_home() || is_singular( 'post' ) ) {
		$modules += array( 'editorial' => true, 'latest-blogs' => true, 'blog-card' => true );
	}
	if ( is_singular( 'jobs' ) ) {
		$modules['editorial'] = true;
		$modules['jobseekers'] = true;
	}
	if ( ! $legacy && is_page() ) {
		foreach ( prms_builder_rows( get_queried_object_id() ) as $row ) {
			$view = prms_builder_view( $row );
			if ( $view ) {
				foreach ( array_slice( $view, 1 ) as $handle ) {
					$modules[ $handle ] = true;
				}
			}
			if ( 'stats' === ( $view[0] ?? '' ) && ! empty( $row['animate'] ) ) {
				$modules['stats-counter'] = true;
			}
		}
	}

	if ( $legacy || $modules ) {
		prms_enqueue_section_assets( $dependencies, $legacy, $modules );
	}
	if ( isset( $modules['editorial'] ) ) {
		$asset = 'assets/css/sections/editorial.css';
		$editorial_dependencies = isset( $modules['recruitment-process'] ) ? array( 'prms-recruitment-process' ) : $dependencies;
		wp_enqueue_style( 'prms-editorial', get_theme_file_uri( $asset ), $editorial_dependencies, prms_asset_version( $asset ) );
	}
	if ( isset( $modules['digital-editorial'] ) ) {
		$asset = 'assets/css/sections/digital-editorial.css';
		wp_enqueue_style( 'prms-digital-editorial', get_theme_file_uri( $asset ), array( 'prms-editorial' ), prms_asset_version( $asset ) );
	}
	if ( isset( $modules['faq'] ) ) {
		$asset = 'assets/css/sections/faq.css';
		wp_enqueue_style( 'prms-faq', get_theme_file_uri( $asset ), array( 'prms-editorial' ), prms_asset_version( $asset ) );
	}
	if ( isset( $modules['faq-explorer'] ) ) {
		$asset = 'assets/js/faq-explorer.js';
		wp_enqueue_script( 'prms-faq-explorer', get_theme_file_uri( $asset ), array(), prms_asset_version( $asset ), true );
	}
	if ( isset( $modules['contact'] ) ) {
		$asset = 'assets/css/sections/contact.css';
		wp_enqueue_style( 'prms-contact', get_theme_file_uri( $asset ), array( 'prms-editorial' ), prms_asset_version( $asset ) );
	}
	if ( isset( $modules['contact-form'] ) ) {
		$asset = 'assets/js/contact-form.js';
		wp_enqueue_script( 'prms-contact-form', get_theme_file_uri( $asset ), array(), prms_asset_version( $asset ), true );
	}
	if ( is_home() ) {
		$style  = 'assets/css/sections/blog-listing.css';
		$script = 'assets/js/blog-listing.js';
		wp_enqueue_style( 'prms-blog-listing', get_theme_file_uri( $style ), array( 'prms-editorial', 'prms-latest-blogs' ), prms_asset_version( $style ) );
		wp_enqueue_script( 'prms-blog-listing', get_theme_file_uri( $script ), array(), prms_asset_version( $script ), true );
	}
	if ( is_singular( 'post' ) ) {
		$style  = 'assets/css/sections/blog-article.css';
		$script = 'assets/js/blog-article.js';
		wp_enqueue_style( 'prms-blog-article', get_theme_file_uri( $style ), array( 'prms-editorial', 'prms-latest-blogs' ), prms_asset_version( $style ) );
		wp_enqueue_script( 'prms-blog-article', get_theme_file_uri( $script ), array(), prms_asset_version( $script ), true );
	}
	if ( isset( $modules['jobseekers'] ) ) {
		$asset = 'assets/css/sections/jobseekers.css';
		wp_enqueue_style( 'prms-jobseekers', get_theme_file_uri( $asset ), array( 'prms-editorial' ), prms_asset_version( $asset ) );
	}
	if ( isset( $modules['job-directory'] ) ) {
		$asset = 'assets/js/job-directory.js';
		wp_enqueue_script( 'prms-job-directory', get_theme_file_uri( $asset ), array(), prms_asset_version( $asset ), true );
	}
	if ( is_singular( 'jobs' ) ) {
		$style = 'assets/css/sections/job-detail.css';
		$script = 'assets/js/job-application.js';
		wp_enqueue_style( 'prms-job-detail', get_theme_file_uri( $style ), array( 'prms-jobseekers' ), prms_asset_version( $style ) );
		wp_enqueue_script( 'prms-job-application', get_theme_file_uri( $script ), array(), prms_asset_version( $script ), true );
	}

	$script = 'assets/js/main.js';
	wp_enqueue_script( 'prms-main', get_theme_file_uri( $script ), array(), prms_asset_version( $script ), true );

	$navigation = 'assets/js/navigation.js';
	wp_enqueue_script( 'prms-navigation', get_theme_file_uri( $navigation ), array(), prms_asset_version( $navigation ), true );
}
add_action( 'wp_enqueue_scripts', 'prms_enqueue_assets' );

/**
 * Load the legacy homepage assets or the registered builder view dependencies.
 *
 * @param array $dependencies Global stylesheet handles.
 * @param bool  $legacy       Whether to enqueue the legacy homepage bundle.
 * @param array $modules      Builder handles requested by the page.
 */
function prms_enqueue_section_assets( $dependencies, $legacy, $modules ) {
	$styles = array(
		'hero'               => array( 'sections/hero', array() ),
		'trust-strip'        => array( 'sections/trust-strip', array() ),
		'about'              => array( 'sections/about', array() ),
		'services'           => array( 'sections/services', array() ),
		'employer-jobseeker' => array( 'sections/employer-jobseeker', array() ),
		'why-prms'           => array( 'sections/why-prms', array() ),
		'industries'         => array( 'sections/industries', array() ),
		'recruitment-process' => array( 'sections/recruitment-process', array() ),
		'stats'              => array( 'sections/stats', array() ),
		'testimonials'       => array( 'sections/testimonials', array() ),
		'careers-cta'        => array( 'sections/careers-cta', array() ),
		'blog-card'          => array( 'components/blog-card', array() ),
		'latest-blogs'       => array( 'sections/latest-blogs', array( 'prms-blog-card' ) ),
		'final-cta'          => array( 'sections/final-cta', array() ),
		'service-modal'      => array( 'components/service-modal', array( 'prms-services' ) ),
	);

	foreach ( $styles as $handle => list( $file, $required ) ) {
		$asset = 'assets/css/' . $file . '.css';
		wp_register_style( 'prms-' . $handle, get_theme_file_uri( $asset ), $required ?: $dependencies, prms_asset_version( $asset ) );
		if ( $legacy || isset( $modules[ $handle ] ) ) {
			wp_enqueue_style( 'prms-' . $handle );
		}
	}

	$scripts = array(
		'stats-counter' => array( 'stats-counter', array( 'jquery' ) ),
		'service-modal' => array( 'service-modal', array() ),
		'hero'          => array( 'hero-video', array() ),
	);

	foreach ( $scripts as $module => list( $handle, $required ) ) {
		if ( $legacy || isset( $modules[ $module ] ) ) {
			$asset = 'assets/js/' . $handle . '.js';
			wp_enqueue_script( 'prms-' . $handle, get_theme_file_uri( $asset ), $required, prms_asset_version( $asset ), true );
		}
	}
}
