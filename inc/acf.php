<?php
/**
 * Register PRMS theme settings.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the theme options page when ACF Pro is active.
 */
function prms_register_theme_settings() {
	if ( ! function_exists( 'acf_add_options_page' ) ) {
		return;
	}

	acf_add_options_page(
		array(
			'page_title' => __( 'Theme Settings', 'prms' ),
			'menu_title' => __( 'Theme Settings', 'prms' ),
			'menu_slug'  => 'prms-theme-settings',
			'capability' => 'manage_options',
			'redirect'   => false,
		)
	);
}
add_action( 'acf/init', 'prms_register_theme_settings' );

/**
 * Get configured header button links with usable URLs.
 *
 * @return array Header links keyed by button variant.
 */
function prms_get_header_links() {
	if ( ! function_exists( 'acf_add_options_page' ) || ! function_exists( 'get_field' ) ) {
		return array();
	}

	$fields = array(
		'outline' => array( 'header_find_job_link', __( 'Find a Job', 'prms' ) ),
		'primary' => array( 'header_hire_talent_link', __( 'Hire Talent', 'prms' ) ),
	);
	$links  = array();

	foreach ( $fields as $variant => list( $field, $default_title ) ) {
		$link = get_field( $field, 'option' );

		if ( ! is_array( $link ) || empty( $link['url'] ) || '' === esc_url( $link['url'] ) ) {
			continue;
		}

		$title             = trim( $link['title'] ?? '' );
		$links[ $variant ] = array(
			'url'    => $link['url'],
			'title'  => '' !== $title ? $title : $default_title,
			'target' => $link['target'] ?? '',
		);
	}

	return $links;
}

/**
 * Get the finalized defaults shared by the footer and site setup.
 *
 * @return array Defaults keyed by ACF field name.
 */
function prms_footer_defaults() {
	return array(
		'footer_description'         => __( 'PRMS — Your Partner in Placement, Staffing & HR Consulting.', 'prms' ),
		'footer_services_heading'    => __( 'Services', 'prms' ),
		'footer_company_heading'     => __( 'Company', 'prms' ),
		'footer_resources_heading'   => __( 'Resources', 'prms' ),
		'footer_show_scam_alert'     => true,
		'footer_scam_alert_message'  => __( 'SCAM ALERT: PRMS never charges candidates for job placements. Beware of recruitment scams or individuals fraudulently asking for payments under our brand. Report suspicious activity.', 'prms' ),
		'footer_email'               => 'info@prms.co.in',
		'footer_copyright'           => __( '© {year} PR Management Solutions. All rights reserved.', 'prms' ),
	);
}

/**
 * Read footer settings with safe fallbacks when ACF Pro is unavailable.
 *
 * @return array Footer settings keyed by ACF field name.
 */
function prms_get_footer_settings() {
	$settings = prms_footer_defaults() + array(
		'footer_logo'             => 0,
		'footer_linkedin_url'     => '',
		'footer_twitter_url'      => '',
		'footer_facebook_url'     => '',
		'footer_developer_credit' => null,
	);

	if ( ! function_exists( 'acf_add_options_page' ) || ! function_exists( 'get_field' ) ) {
		return $settings;
	}

	foreach ( $settings as $name => $default ) {
		if ( 'footer_show_scam_alert' === $name ) {
			// ACF can return false for both an unset switch and a saved off state.
			$stored            = get_option( 'options_' . $name, null );
			$settings[ $name ] = null === $stored ? $default : (bool) $stored;
			continue;
		}

		$value = get_field( $name, 'option' );
		if ( ( is_scalar( $value ) && '' !== trim( (string) $value ) ) || ( is_array( $value ) && 'footer_developer_credit' === $name ) ) {
			$settings[ $name ] = $value;
		}
	}

	return $settings;
}
