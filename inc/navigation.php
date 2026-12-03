<?php
/**
 * Handle the homepage Services link in the primary navigation.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Identify a custom link to the Services section of the homepage.
 *
 * @param WP_Post  $item Menu item.
 * @param stdClass $args Menu arguments.
 * @return bool Whether to use hash-based state for this link.
 */
function prms_is_services_section_link( $item, $args ) {
	if ( 'primary' !== ( $args->theme_location ?? '' ) || ! is_front_page() || 'custom' !== $item->type ) {
		return false;
	}

	if ( '#services' === $item->url ) {
		return true;
	}

	$url  = wp_parse_url( $item->url );
	$home = wp_parse_url( home_url( '/' ) );

	return 'services' === ( $url['fragment'] ?? '' )
		&& ( ! isset( $url['host'] ) || strtolower( $url['host'] ) === strtolower( $home['host'] ?? '' ) )
		&& untrailingslashit( $url['path'] ?? '/' ) === untrailingslashit( $home['path'] ?? '/' )
		&& ( $url['query'] ?? '' ) === ( $home['query'] ?? '' );
}

/**
 * Drop page-current classes from the Services anchor before rendering.
 *
 * @param string[] $classes Menu item classes.
 * @param WP_Post  $item Menu item.
 * @param stdClass $args Menu arguments.
 * @return string[] Menu item classes.
 */
function prms_services_menu_classes( $classes, $item, $args ) {
	if ( ! prms_is_services_section_link( $item, $args ) ) {
		return $classes;
	}

	return array_diff(
		$classes,
		array( 'current-menu-item', 'current-menu-parent', 'current-menu-ancestor', 'current_page_item', 'current_page_parent', 'current_page_ancestor' )
	);
}
add_filter( 'nav_menu_css_class', 'prms_services_menu_classes', 10, 3 );

/**
 * Mark the Services link for hash updates and clear its page-current state.
 *
 * @param array    $atts Link attributes.
 * @param WP_Post  $item Menu item.
 * @param stdClass $args Menu arguments.
 * @return array Link attributes.
 */
function prms_services_menu_link_attributes( $atts, $item, $args ) {
	if ( prms_is_services_section_link( $item, $args ) ) {
		unset( $atts['aria-current'] );
		$atts['data-prms-services-link'] = 'true';
	}

	return $atts;
}
add_filter( 'nav_menu_link_attributes', 'prms_services_menu_link_attributes', 10, 3 );
