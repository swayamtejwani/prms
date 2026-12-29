<?php
/**
 * Shared Page Builder registry, row retrieval and rendering.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Check the explicit renderer selection for this site's static homepage.
 *
 * @param int $page_id Queried page ID.
 * @return bool
 */
function prms_homepage_uses_builder( $page_id ) {
	$selection = get_option( 'prms_homepage_builder' );
	if ( ! $page_id || ! is_array( $selection ) || ! function_exists( 'acf_get_field' ) ) {
		return false;
	}

	$field = acf_get_field( 'field_prms_page_sections' );
	return 'page' === get_option( 'show_on_front' )
		&& (int) get_option( 'page_on_front' ) === (int) $page_id
		&& (int) ( $selection['page_id'] ?? 0 ) === (int) $page_id
		&& ( $selection['site'] ?? '' ) === home_url( '/' )
		&& 'flexible_content' === ( $field['type'] ?? '' );
}

/**
 * Map supported layout variants to shared views and existing asset handles.
 *
 * @return array
 */
function prms_builder_registry() {
	return array(
		'hero'                => array(
			'home_video'      => array( 'hero', 'hero' ),
			'split_editorial' => array( 'editorial-split', 'editorial' ),
			'job_search'      => array( 'editorial-split', 'editorial', 'jobseekers' ),
			'centered_intro'  => array( 'centered-intro', 'editorial', 'faq' ),
			'contact_split'   => array( 'editorial-split', 'editorial', 'contact' ),
		),
		'trust_strip'         => array( '' => array( 'trust-strip', 'trust-strip' ) ),
		'split_content'       => array(
			'about_home'     => array( 'about', 'about' ),
			'careers_resume' => array( 'careers-cta', 'careers-cta' ),
			'editorial'      => array( 'editorial-split', 'editorial' ),
			'text_columns'   => array( 'editorial-split', 'editorial', 'digital-editorial' ),
			'service_detail' => array( 'editorial-split', 'editorial', 'digital-editorial' ),
			'resume_dark'    => array( 'editorial-split', 'editorial', 'jobseekers' ),
		),
		'feature_grid'        => array(
			'service_modal'      => array( 'services', 'services', 'service-modal' ),
			'editorial_features' => array( 'why-prms', 'why-prms' ),
			'industry_tiles'    => array( 'industries', 'industries' ),
			'icon_features'     => array( 'editorial-cards', 'editorial' ),
			'numbered_values'   => array( 'editorial-cards', 'editorial' ),
			'sector_cards'      => array( 'editorial-cards', 'editorial' ),
			'photo_modal'       => array( 'editorial-cards', 'editorial', 'digital-editorial', 'service-modal' ),
			'numbered_rows'     => array( 'editorial-cards', 'editorial', 'digital-editorial' ),
			'job_benefits'      => array( 'editorial-cards', 'editorial', 'jobseekers' ),
			'guidance_cards'    => array( 'editorial-cards', 'editorial', 'jobseekers' ),
			'contact_options'   => array( 'contact-options', 'editorial', 'contact' ),
		),
		'audience_panels'      => array( '' => array( 'employer-jobseeker', 'employer-jobseeker' ) ),
		'process_steps'        => array(
			''          => array( 'recruitment-process', 'recruitment-process' ),
			'default'   => array( 'recruitment-process', 'recruitment-process' ),
			'editorial' => array( 'recruitment-process', 'recruitment-process', 'editorial' ),
			'connected' => array( 'recruitment-process', 'recruitment-process', 'editorial', 'digital-editorial' ),
		),
		'stats'                => array( '' => array( 'stats', 'stats' ) ),
		'client_testimonials'  => array( '' => array( 'testimonials', 'testimonials' ) ),
		'post_collection'     => array( 'latest' => array( 'latest-blogs', 'latest-blogs' ) ),
		'call_to_action'      => array(
			'dark_cards'      => array( 'final-cta', 'final-cta' ),
			'statement'       => array( 'editorial-statement', 'editorial' ),
			'photo_statement' => array( 'editorial-statement', 'editorial' ),
			'simple_dark'     => array( 'editorial-statement', 'editorial' ),
			'simple_light'    => array( 'editorial-statement', 'editorial' ),
			'support'         => array( 'editorial-statement', 'editorial', 'faq' ),
			'tinted_simple'   => array( 'editorial-statement', 'editorial', 'faq' ),
			'contact_trust'   => array( 'editorial-statement', 'editorial', 'contact' ),
		),
		'job_directory'       => array( 'openings' => array( 'job-directory', 'editorial', 'jobseekers', 'job-directory' ) ),
		'job_preview'         => array(),
		'faq_explorer'         => array( '' => array( 'faq-explorer', 'editorial', 'faq', 'faq-explorer' ) ),
		'form_section'         => array(
			'consultation' => array( 'consultation', 'editorial', 'digital-editorial' ),
			'enquiry'      => array( 'contact-form', 'editorial', 'contact', 'contact-form' ),
		),
		'office_information'   => array( '' => array( 'office-information', 'editorial', 'contact' ) ),
		'location_map'         => array( '' => array( 'location-map', 'editorial', 'contact' ) ),
	);
}

/**
 * Read formatted rows for a specific page. Share them across enqueue and render.
 *
 * @param int $page_id WordPress page ID.
 * @return array
 */
function prms_builder_rows( $page_id ) {
	static $cache = array();

	if ( ! $page_id || ! function_exists( 'get_field' ) ) {
		return array();
	}

	if ( ! isset( $cache[ $page_id ] ) ) {
		$rows              = get_field( 'page_sections', $page_id );
		$cache[ $page_id ] = is_array( $rows ) ? array_values( array_filter( $rows, 'is_array' ) ) : array();
	}

	return $cache[ $page_id ];
}

/**
 * Get the registered view for a row, or an empty array for a deferred variant.
 *
 * @param array $row Formatted ACF row.
 * @return array
 */
function prms_builder_view( $row ) {
	$registry = prms_builder_registry();
	return $registry[ $row['acf_fc_layout'] ?? '' ][ $row['variant'] ?? '' ] ?? array();
}

/**
 * Render supported rows in order. Return whether any section was rendered.
 *
 * @param array $rows Formatted rows.
 * @param int   $page_id Page that owns the rows.
 * @param string $page_title Accessible page title when no rendered Hero provides one.
 * @return bool
 */
function prms_render_page_sections( $rows, $page_id, $page_title = '' ) {
	static $used_ids = array();
	$rendered       = false;
	$has_h1         = false;
	$sections       = array();

	foreach ( $rows as $row ) {
		$view = prms_builder_view( $row );
		if ( ! $view ) {
			continue;
		}

		$instance = prms_builder_instance_token( $row['instance_id'] ?? '' );
		$base     = $instance ? 'prms-pb-' . $instance : wp_unique_id( 'prms-pb-row-' );
		while ( isset( $used_ids[ $base ] ) ) {
			$base = wp_unique_id( 'prms-pb-row-' );
		}
		$used_ids[ $base ] = true;

		$anchor = prms_builder_anchor( $row['anchor'] ?? '', $row, $page_id );
		if ( '' === $anchor || isset( $used_ids[ $anchor ] ) ) {
			$anchor = $base;
		}

		$args = prms_builder_view_data( $view[0], $row );
		if ( null === $args ) {
			continue;
		}

		$args += array(
			'section_id'      => $anchor,
			'heading_id'      => $base . '-title',
			'video_id'        => $base . '-video',
			'dialog_id'       => $base . '-dialog',
			'dialog_title_id' => $base . '-dialog-title',
			'priority'        => ! $rendered && 'hero' === $row['acf_fc_layout'] ? 'high' : 'auto',
			'heading_level'   => ! $has_h1 && 'hero' === $row['acf_fc_layout'] && ! empty( $row['heading'] ) ? 1 : 2,
			'page_id'         => $page_id,
			'instance_id'     => $instance,
		);

		ob_start();
		get_template_part( 'template-parts/modules/' . $view[0], null, $args );
		$html = ob_get_clean();
		if ( '' === trim( $html ) ) {
			continue;
		}

		$sections[]         = $html;
		$used_ids[ $anchor ] = true;
		$has_h1             = $has_h1 || 1 === $args['heading_level'];
		$rendered           = true;
	}

	if ( $rendered && ! $has_h1 && '' !== $page_title ) {
		echo '<h1 class="screen-reader-text">' . esc_html( $page_title ) . '</h1>';
	}
	foreach ( $sections as $html ) {
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the allowlisted view.
	}

	return $rendered;
}

/**
 * Accept only persistent UUIDs generated for builder rows.
 *
 * @param mixed $value Stored instance identifier.
 * @return string
 */
function prms_builder_instance_token( $value ) {
	return is_string( $value ) && wp_is_uuid( $value, 4 ) ? strtolower( $value ) : '';
}

/**
 * Normalize an anchor and reserve the canonical Home fragments.
 *
 * @param mixed $value Editor-provided anchor.
 * @param array $row Row context.
 * @param int   $page_id Owning page ID.
 * @return string
 */
function prms_builder_anchor( $value, $row, $page_id ) {
	if ( ! is_string( $value ) ) {
		return '';
	}

	$anchor = strtolower( trim( $value ) );
	if ( ! preg_match( '/^[a-z][a-z0-9-]{0,79}$/D', $anchor ) || 0 === strpos( $anchor, 'prms-' ) || in_array( $anchor, array( 'wpadminbar', 'wp-toolbar' ), true ) ) {
		return '';
	}

	$canonical = array( 'services' => 'service_modal', 'industries' => 'industry_tiles' );
	if ( isset( $canonical[ $anchor ] ) && ( (int) get_option( 'page_on_front' ) !== (int) $page_id || 'feature_grid' !== ( $row['acf_fc_layout'] ?? '' ) || $canonical[ $anchor ] !== ( $row['variant'] ?? '' ) ) ) {
		return '';
	}

	return $anchor;
}

/**
 * Assign and deduplicate row IDs on a real builder field save.
 *
 * @param mixed $value   ACF input.
 * @return mixed
 */
function prms_builder_save_instances( $value ) {
	if ( ! is_array( $value ) ) {
		return $value;
	}

	$registry = prms_builder_registry();
	$seen     = array();
	foreach ( $value as &$row ) {
		$layout = $row['acf_fc_layout'] ?? '';
		if ( ! isset( $registry[ $layout ] ) ) {
			continue;
		}

		$key   = 'field_prms_pb_' . $layout . '_instance_id';
		$id    = prms_builder_instance_token( $row[ $key ] ?? $row['instance_id'] ?? '' );
		$id    = $id && ! isset( $seen[ $id ] ) ? $id : wp_generate_uuid4();
		$seen[ $id ] = true;
		$row[ $key ] = $id;

		// Replacing a bundled fallback with an attachment makes a later clear explicit.
		if ( in_array( $layout, array( 'hero', 'split_content' ), true ) ) {
			$prefix = 'field_prms_pb_' . $layout . '_';
			if ( ! empty( $row[ $prefix . 'image' ] ?? $row['image'] ?? 0 ) ) {
				$row[ $prefix . 'asset_key' ] = '';
			}
			if ( 'hero' === $layout && ! empty( $row[ $prefix . 'video' ] ?? $row['video'] ?? 0 ) ) {
				$row[ $prefix . 'video_asset_key' ] = '';
			}
		}
	}
	unset( $row );

	return $value;
}
add_filter( 'acf/update_value/key=field_prms_page_sections', 'prms_builder_save_instances' );
