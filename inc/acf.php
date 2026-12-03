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
