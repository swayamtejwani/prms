<?php
/**
 * Editor rules for the Page Builder field.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Remove legacy homepage panels from the editor while Page Builder owns Home.
 *
 * @param string  $post_type Post type being edited.
 * @param WP_Post $post      Post being edited.
 */
function prms_hide_legacy_homepage_meta_boxes( $post_type, $post ) {
	if ( 'page' !== $post_type || ! prms_homepage_uses_builder( $post->ID ) ) {
		return;
	}

	$groups = array( 'about', 'careers', 'employer_jobseeker', 'final_cta', 'hero', 'services', 'trust_strip' );
	foreach ( $groups as $group ) {
		foreach ( array( 'normal', 'side', 'advanced', 'acf_after_title' ) as $context ) {
			remove_meta_box( 'acf-group_prms_homepage_' . $group, $post_type, $context );
		}
	}
}
add_action( 'add_meta_boxes', 'prms_hide_legacy_homepage_meta_boxes', 20, 2 );

/**
 * Check cross-field constraints when the editor saves builder rows.
 *
 * @param bool|string $valid Current validation result.
 * @param mixed       $value Submitted rows.
 * @return bool|string
 */
function prms_builder_validate_rows( $valid, $value ) {
	if ( true !== $valid || ! is_array( $value ) ) {
		return $valid;
	}

	$anchors = array();
	$page_id = (int) acf_get_form_data( 'post_id' );
	if ( ! $page_id && wp_doing_ajax() ) {
		// ACF serializes the form ID, but its validation endpoint does not restore the form store.
		$submitted_id = acf_maybe_get_POST( '_acf_post_id' ) ?: acf_maybe_get_POST( 'post_ID' );
		if ( is_scalar( $submitted_id ) && ctype_digit( (string) $submitted_id ) && current_user_can( 'edit_post', (int) $submitted_id ) ) {
			$page_id = (int) $submitted_id;
		}
	}
	foreach ( $value as $index => $row ) {
		if ( 'acfcloneindex' === $index || ! is_array( $row ) || empty( $row['acf_fc_layout'] ) ) {
			continue;
		}

		$layout = $row['acf_fc_layout'];
		$prefix = 'field_prms_pb_' . $layout . '_';
		$anchor = prms_builder_text( $row[ $prefix . 'anchor' ] ?? null );
		$variant = $row[ $prefix . 'variant' ] ?? '';
		if ( '' !== $anchor ) {
			$normalized = prms_builder_anchor( $anchor, array( 'acf_fc_layout' => $layout, 'variant' => $variant ), $page_id );
			if ( '' === $normalized || isset( $anchors[ $normalized ] ) ) {
				return __( 'Section anchors must be valid and unique. The Services and Industries anchors are reserved for their Home sections.', 'prms' );
			}
			$anchors[ $normalized ] = true;
		}

		switch ( $layout ) {
			case 'feature_grid':
				if ( in_array( $variant, array( 'service_modal', 'industry_tiles' ), true ) ) {
					foreach ( prms_builder_items( $row[ $prefix . 'cards' ] ?? null ) as $card ) {
						if ( empty( $card[ $prefix . 'cards_icon_image' ] ) && empty( $card[ $prefix . 'cards_icon' ] ) ) {
							return __( 'Service modal cards and industry tiles each require an icon.', 'prms' );
						}
					}
				}
				break;

			case 'audience_panels':
				if ( ! array_filter( (array) ( $row[ $prefix . 'employers' ] ?? array() ) ) && ! array_filter( (array) ( $row[ $prefix . 'jobseekers' ] ?? array() ) ) ) {
					return __( 'Enter content for at least one audience panel.', 'prms' );
				}
				break;

			case 'client_testimonials':
				$logos = prms_builder_items( $row[ $prefix . 'logos' ] ?? null );
				foreach ( $logos as $logo ) {
					if ( empty( $logo[ $prefix . 'logos_image' ] ) === empty( $logo[ $prefix . 'logos_asset_key' ] ) ) {
						return __( 'Choose a Media Library image or one original asset for each client logo.', 'prms' );
					}
				}
				if ( ! $logos && empty( $row[ $prefix . 'testimonial' ][ $prefix . 'testimonial_quote' ] ) ) {
					return __( 'Add a client logo or a testimonial quote.', 'prms' );
				}
				break;

			case 'call_to_action':
				if ( ! in_array( $variant, array( 'statement', 'photo_statement' ), true )
					&& ! array_filter( array_intersect_key( $row, array_fill_keys( array( $prefix . 'heading', $prefix . 'description', $prefix . 'eyebrow', $prefix . 'features' ), true ) ) )
					&& ! prms_builder_link( $row[ $prefix . 'primary_cta' ] ?? null )
					&& ! prms_builder_link( $row[ $prefix . 'secondary_cta' ] ?? null ) ) {
					return __( 'Add copy or a link to the call to action, or remove the empty row.', 'prms' );
				}
				break;

			case 'faq_explorer':
				$keys = array();
				foreach ( prms_builder_items( $row[ $prefix . 'categories' ] ?? null ) as $category ) {
					$key = prms_builder_text( $category[ $prefix . 'categories_key' ] ?? null );
					if ( '' === $key || isset( $keys[ $key ] ) ) {
						return __( 'FAQ category keys must be unique within the section.', 'prms' );
					}
					$keys[ $key ] = true;
				}
				foreach ( prms_builder_items( $row[ $prefix . 'questions' ] ?? null ) as $question ) {
					$key = prms_builder_text( $question[ $prefix . 'questions_category_key' ] ?? null );
					if ( $keys && ! isset( $keys[ $key ] ) ) {
						return __( 'Choose an existing category for each question in a categorized FAQ section.', 'prms' );
					}
				}
				break;
		}
	}

	return $valid;
}
add_filter( 'acf/validate_value/key=field_prms_page_sections', 'prms_builder_validate_rows', 10, 2 );

/**
 * Keep the Hero heading toolbar limited to inline formatting.
 */
function prms_heading_editor_toolbar( $toolbars ) {
	$toolbars['PRMS Heading'] = array( 1 => array( 'styleselect', 'bold', 'italic', 'undo', 'redo', 'removeformat' ) );
	return $toolbars;
}
add_filter( 'acf/fields/wysiwyg/toolbars', 'prms_heading_editor_toolbar' );

/**
 * Keep the saved value in the FAQ select until its row options are initialized.
 *
 * @param array $field ACF field configuration.
 * @return array
 */
function prms_builder_prepare_faq_category( $field ) {
	$value = prms_builder_text( $field['value'] ?? null );
	if ( '' !== $value ) {
		$field['choices'][ $value ] = $value;
	}
	return $field;
}
add_filter( 'acf/prepare_field/key=field_prms_pb_faq_explorer_questions_category_key', 'prms_builder_prepare_faq_category' );

/**
 * Load the builder's editor controls with ACF's input script.
 */
function prms_builder_editor_assets() {
	$screen = get_current_screen();
	if ( ! $screen || 'post' !== $screen->base || 'page' !== $screen->post_type ) {
		return;
	}

	$asset = 'assets/js/page-builder-editor.js';
	wp_enqueue_script( 'prms-page-builder-editor', get_theme_file_uri( $asset ), array( 'acf-input' ), prms_asset_version( $asset ), true );
}
add_action( 'acf/input/admin_enqueue_scripts', 'prms_builder_editor_assets' );
