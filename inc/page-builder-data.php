<?php
/**
 * Adapt formatted builder data to the shared section views.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Normalize a text value from ACF.
 *
 * @param mixed $value Field value.
 * @return string
 */
function prms_builder_text( $value ) {
	return is_string( $value ) ? trim( $value ) : '';
}

/**
 * Read only valid repeater row arrays.
 *
 * @param mixed $value Field value.
 * @return array
 */
function prms_builder_items( $value ) {
	return is_array( $value ) ? array_values( array_filter( $value, 'is_array' ) ) : array();
}

/**
 * Normalize an ACF link with visible text and a safe URL.
 *
 * @param mixed $value Field value.
 * @return array
 */
function prms_builder_link( $value ) {
	if ( ! is_array( $value ) ) {
		return array();
	}

	$title = prms_builder_text( $value['title'] ?? null );
	$url   = esc_url_raw( prms_builder_text( $value['url'] ?? null ) );
	return '' !== $title && '' !== $url ? array(
		'title'  => $title,
		'url'    => $url,
		'target' => prms_builder_text( $value['target'] ?? null ),
	) : array();
}

/**
 * Normalize each editor-managed heading and description pair.
 *
 * @param mixed $value Repeater.
 * @return array
 */
function prms_builder_copy_rows( $value ) {
	return array_values(
		array_filter(
			array_map(
				static function ( $item ) {
					return array( prms_builder_text( $item['title'] ?? null ), prms_builder_text( $item['description'] ?? null ) );
				},
				prms_builder_items( $value )
			),
			static function ( $copy ) {
				return '' !== $copy[0] || '' !== $copy[1];
			}
		)
	);
}

/**
 * Build the render arguments for one registered view.
 *
 * @param string $view View slug from the registry.
 * @param array  $row  Formatted fields.
 * @return array|null
 */
function prms_builder_view_data( $view, $row ) {
	$heading     = prms_builder_text( $row['heading'] ?? null );
	$eyebrow     = prms_builder_text( $row['eyebrow'] ?? null );
	$description = prms_builder_text( $row['description'] ?? null );
	$primary     = prms_builder_link( $row['primary_cta'] ?? null );
	$secondary   = prms_builder_link( $row['secondary_cta'] ?? null );
	$image       = absint( $row['image'] ?? 0 );
	$header      = compact( 'heading', 'eyebrow', 'description' );

	switch ( $view ) {
		case 'centered-intro':
			return $heading ? $header : null;

		case 'faq-explorer':
			$categories = array();
			foreach ( prms_builder_items( $row['categories'] ?? null ) as $item ) {
				$key   = sanitize_key( prms_builder_text( $item['key'] ?? null ) );
				$label = prms_builder_text( $item['label'] ?? null );
				if ( '' !== $key && '' !== $label && ! isset( $categories[ $key ] ) ) {
					$categories[ $key ] = $label;
				}
			}
			$questions = array();
			foreach ( prms_builder_items( $row['questions'] ?? null ) as $item ) {
				$question = prms_builder_text( $item['question'] ?? null );
				$answer   = wp_kses_post( prms_builder_text( $item['answer'] ?? null ) );
				$key      = sanitize_key( prms_builder_text( $item['category_key'] ?? null ) );
				if ( '' !== $question && '' !== $answer ) {
					$questions[] = array(
						'question' => $question,
						'answer'   => $answer,
						'category' => isset( $categories[ $key ] ) ? $key : '',
					);
				}
			}
			return $questions ? array(
				'categories'  => $categories,
				'questions'   => $questions,
				'show_search' => ! empty( $row['show_search'] ),
				'placeholder' => prms_builder_text( $row['search_placeholder'] ?? null ),
			) : null;

		case 'editorial-split':
			return $heading ? $header + array(
				'hero'      => 'hero' === $row['acf_fc_layout'],
				'variant'   => $row['variant'],
				'tinted'    => 'tinted' === ( $row['surface'] ?? '' ),
				'left'      => 'left' === ( $row['media_side'] ?? '' ),
				'highlight' => prms_builder_text( $row['heading_highlight'] ?? null ),
				'image'     => $image,
				'callout'   => $row['callout'] ?? array(),
				'highlights'=> prms_builder_items( $row['highlights'] ?? null ),
				'primary'   => $primary,
				'secondary' => $secondary,
				'search_page' => absint( $row['search_destination'] ?? 0 ),
			) + ( 'contact_split' === $row['variant'] ? array( 'tagline' => prms_builder_text( $row['tagline'] ?? null ) ) : array() ) : null;

		case 'contact-options':
			$cards = array_filter( prms_builder_items( $row['cards'] ?? null ), static function ( $card ) {
				return '' !== prms_builder_text( $card['title'] ?? null );
			} );
			return $cards ? $header + array( 'cards' => $cards ) : null;

		case 'contact-form':
			return $heading && 'prms_enquiry' === ( $row['form_key'] ?? '' ) ? $header + array(
				'submit_label' => prms_builder_text( $row['submit_label'] ?? null ) ?: __( 'Send Enquiry', 'prms' ),
				'privacy'      => prms_builder_link( $row['privacy_link'] ?? null ),
			) : null;

		case 'office-information':
			$telephone = prms_builder_text( $row['telephone'] ?? null );
			return $heading ? $header + array(
				'address'   => prms_builder_text( $row['address'] ?? null ),
				'telephone' => $telephone,
				'tel_url'   => preg_replace( '/(?!^\+)[^0-9]/', '', $telephone ),
				'email'     => sanitize_email( prms_builder_text( $row['email'] ?? null ) ),
				'hours'     => prms_builder_items( $row['hours'] ?? null ),
			) : null;

		case 'location-map':
			$directions = prms_builder_link( $row['directions'] ?? null );
			return $directions ? compact( 'image', 'heading', 'directions' ) : null;

		case 'editorial-cards':
			$cards = array_filter( prms_builder_items( $row['cards'] ?? null ), static function ( $card ) {
				return '' !== prms_builder_text( $card['title'] ?? null );
			} );
			return $cards ? $header + array(
				'cards'   => array_values( $cards ),
				'variant' => $row['variant'],
				'action'  => prms_builder_text( $row['action_label'] ?? null ) ?: __( 'Explore Service', 'prms' ),
			) : null;

		case 'consultation':
			return $heading && 'prms_consultation' === ( $row['form_key'] ?? '' ) ? $header + array(
				'form_heading' => prms_builder_text( $row['form_heading'] ?? null ) ?: __( 'Request Consultation', 'prms' ),
				'submit_label' => prms_builder_text( $row['submit_label'] ?? null ) ?: __( 'Send Message', 'prms' ),
				'privacy'      => prms_builder_link( $row['privacy_link'] ?? null ),
				'primary'      => $primary,
				'secondary'    => array(),
			) : null;

		case 'job-directory':
			return $heading ? $header + array(
				'show_categories'   => ! empty( $row['show_categories'] ),
				'category_eyebrow'  => prms_builder_text( $row['category_eyebrow'] ?? '' ),
				'category_heading'  => prms_builder_text( $row['category_heading'] ?? '' ),
				'categories'        => array_filter( array_map( 'absint', (array) ( $row['industries'] ?? array() ) ) ),
				'page_size'         => max( 1, min( 24, absint( $row['page_size'] ?? 6 ) ) ),
				'more_label'        => prms_builder_text( $row['more_label'] ?? '' ) ?: __( 'View All Opportunities', 'prms' ),
			) : null;

		case 'editorial-statement':
			return $heading ? $header + array(
				'variant'   => $row['variant'],
				'image'     => absint( $row['background_image'] ?? 0 ),
				'subtle'    => 'subtle' === ( $row['photo_treatment'] ?? '' ),
				'primary'   => $primary,
				'secondary' => $secondary,
			) + ( in_array( $row['variant'], array( 'support', 'tinted_simple' ), true ) ? array( 'action_icon' => 'assets/images/faq/arrow.svg' ) : array() ) + ( 'contact_trust' === $row['variant'] ? array( 'hide_action_icon' => true ) : array() ) : null;

		case 'hero':
			$video = absint( $row['video'] ?? 0 );
			if ( ! $heading && ! $eyebrow && ! $description && ! $primary && ! $secondary && ! $image && ! $video && empty( $row['tagline'] ) && empty( $row['asset_key'] ) && empty( $row['video_asset_key'] ) ) {
				return null;
			}

			return array(
				'hero'           => array(
					'hero_heading'           => $heading,
					'hero_heading_highlight' => prms_builder_text( $row['heading_highlight'] ?? null ),
					'hero_eyebrow'           => $eyebrow,
					'hero_description'       => $description,
					'hero_tagline'           => prms_builder_text( $row['tagline'] ?? null ),
					'hero_primary_cta'       => $primary,
					'hero_secondary_cta'     => $secondary,
					'hero_image'             => $image,
					'hero_video'             => $video,
				),
				'image_fallback' => 'hero-poster' === ( $row['asset_key'] ?? '' ),
				'video_fallback' => 'hero-video' === ( $row['video_asset_key'] ?? '' ),
			);

		case 'trust-strip':
			return array( 'rows' => prms_builder_items( $row['items'] ?? null ) );

		case 'about':
			return array(
				'content'        => array(
					'about_heading'     => $heading,
					'about_eyebrow'     => $eyebrow,
					'about_description' => $description,
				),
				'cta'            => $primary,
				'image_id'       => $image,
				'img_saved'      => true,
				'image_fallback' => 'about' === ( $row['asset_key'] ?? '' ),
			);

		case 'careers-cta':
			return array(
				'content'  => array(
					'careers_heading'     => $heading,
					'careers_eyebrow'     => $eyebrow,
					'careers_description' => $description,
				),
				'links'    => array_filter( array( 'careers_primary_cta' => $primary, 'careers_secondary_cta' => $secondary ) ),
				'image_id' => $image,
				'fallback' => 'careers' === ( $row['asset_key'] ?? '' ),
			);

		case 'services':
			$cards = array();
			foreach ( prms_builder_items( $row['cards'] ?? null ) as $card ) {
				$card['popup_content'] = $card['modal_content'] ?? '';
				$cards[]               = $card;
			}
			return array(
				'text'        => array(
					'services_heading'   => $heading,
					'services_eyebrow'   => $eyebrow,
					'services_cta_label' => prms_builder_text( $row['action_label'] ?? null ),
				),
				'description' => $description,
				'rows'        => $cards,
			);

		case 'why-prms':
		case 'industries':
			return prms_builder_feature_items( $view, $row, $header );

		case 'employer-jobseeker':
			$panels = array();
			foreach ( array( 'employers', 'jobseekers' ) as $name ) {
				$panel = $row[ $name ] ?? array();
				$data  = array(
					'eyebrow'     => prms_builder_text( $panel['eyebrow'] ?? null ),
					'heading'     => prms_builder_text( $panel['heading'] ?? null ),
					'description' => prms_builder_text( $panel['description'] ?? null ),
					'cta'         => prms_builder_link( $panel['cta'] ?? null ),
				);
				if ( array_filter( $data ) ) {
					$panels[ $name ] = $data;
				}
			}
			return array( 'panels' => $panels );

		case 'recruitment-process':
			$steps = prms_builder_copy_rows( $row['steps'] ?? null );
			return $steps ? $header + array(
				'steps'     => $steps,
				'editorial' => 'editorial' === ( $row['variant'] ?? '' ),
				'connected' => 'connected' === ( $row['variant'] ?? '' ),
			) : null;

		case 'stats':
			$stats = array();
			foreach ( prms_builder_items( $row['items'] ?? null ) as $item ) {
				$value = filter_var( $item['value'] ?? null, FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 0, 'max_range' => 2147483647 ) ) );
				$label = prms_builder_text( $item['label'] ?? null );
				if ( false !== $value && '' !== $label ) {
					$stats[] = array( $value, prms_builder_text( $item['suffix'] ?? null ), $label );
				}
			}
			return $stats ? array(
				'stats'            => $stats,
				'animate'          => ! empty( $row['animate'] ),
				'accessible_label' => prms_builder_text( $row['accessible_label'] ?? null ) ?: __( 'PRMS statistics', 'prms' ),
			) : null;

		case 'testimonials':
			$logos = prms_builder_client_logos( $row['logos'] ?? null );
			$quote = array();
			foreach ( array( 'quote', 'role', 'organization' ) as $key ) {
				$quote[ $key ] = prms_builder_text( $row['testimonial'][ $key ] ?? null );
			}
			return $logos || $quote['quote'] ? $header + array( 'clients' => $logos, 'testimonial' => $quote ) : null;

		case 'latest-blogs':
			$query = prms_latest_posts_query(
				min( 12, max( 1, absint( $row['limit'] ?? 3 ) ) ),
				array_filter( array_map( 'absint', (array) ( $row['categories'] ?? array() ) ) )
			);
			return $header + array( 'insights' => $query );

		case 'final-cta':
			return array(
				'heading' => $heading,
				'desc'    => $description,
				'rows'    => prms_builder_copy_rows( $row['features'] ?? null ),
				'links'   => array_filter( array( 'final_cta_primary' => $primary, 'final_cta_secondary' => $secondary ) ),
			);
	}

	return null;
}

/**
 * Build image data from original bundled logo assets or Media Library entries.
 *
 * @param mixed $value Logo rows.
 * @return array
 */
function prms_builder_client_logos( $value ) {
	$originals = array(
		'cynnent'    => array( 207, 69 ),
		'workenlive' => array( 515, 152 ),
		'edci'       => array( 321, 158 ),
		'lithoera'   => array( 343, 279 ),
	);
	$logos     = array();
	foreach ( prms_builder_items( $value ) as $item ) {
		$name  = prms_builder_text( $item['label'] ?? null );
		$key   = prms_builder_text( $item['asset_key'] ?? null );
		$id    = absint( $item['image'] ?? 0 );
		$image = $id ? wp_get_attachment_image_src( $id, 'medium_large' ) : false;
		if ( $name && $image ) {
			$logos[] = array( $image[0], $name, $image[1], $image[2] );
		} elseif ( $name && ! $id && isset( $originals[ $key ] ) ) {
			$logos[] = array( get_theme_file_uri( 'assets/images/clients/client-' . $key . '.png' ), $name, ...$originals[ $key ] );
		}
	}
	return $logos;
}

/**
 * Adapt verified feature and industry icon variants.
 *
 * @param string $view   View slug.
 * @param array  $row    Formatted fields.
 * @param array  $header Introductory fields.
 * @return array|null
 */
function prms_builder_feature_items( $view, $row, $header ) {
	$features = array();
	foreach ( prms_builder_items( $row['cards'] ?? null ) as $item ) {
		$title = prms_builder_text( $item['title'] ?? null );
		$copy  = prms_builder_text( $item['description'] ?? null );
		$icon  = prms_builder_text( $item['icon'] ?? null );
		$url   = prms_builder_icon_url( absint( $item['icon_image'] ?? 0 ) );
		if ( '' === $title ) {
			continue;
		}

		if ( 'why-prms' === $view ) {
			$allowed    = array( 'experience', 'industry', 'talent', 'recruitment', 'hr', 'partnerships' );
			$features[] = array( in_array( $icon, $allowed, true ) ? $icon : '', $title, $copy, $url );
		} elseif ( $url || in_array( $icon, array( 'cpu', 'database', 'heart-pulse', 'factory', 'shopping-cart', 'graduation-cap', 'truck', 'building', 'coffee' ), true ) ) {
			$features[] = array( $title, 'industry-' . $icon . '.svg', ! empty( $item['full_row'] ), $url );
		}
	}
	return $features ? $header + array( ( 'why-prms' === $view ? 'features' : 'industries' ) => $features ) : null;
}

/**
 * Fetch the latest publicly accessible articles without altering the main loop.
 *
 * @param int   $limit Maximum post count.
 * @param array $categories Optional category IDs.
 * @return WP_Query
 */
function prms_latest_posts_query( $limit = 3, $categories = array() ) {
	$args = array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'has_password'        => false,
		'posts_per_page'      => $limit,
		'orderby'             => array( 'date' => 'DESC', 'ID' => 'DESC' ),
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	);
	if ( $categories ) {
		$args['category__in'] = $categories;
	}
	$query = new WP_Query( $args );
	if ( $query->posts ) {
		update_post_thumbnail_cache( $query );
	}
	return $query;
}
