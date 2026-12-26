<?php
/**
 * Homepage Page Builder migration.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Build and compare the proposed homepage Page Builder rows.
 *
 * ## OPTIONS
 *
 * [--dry-run]
 * : Inspect the existing homepage without saving any fields.
 *
 * [--apply]
 * : Back up and save the verified homepage rows.
 *
 * [--source-sha=<sha>]
 * : Legacy metadata fingerprint from the approved dry run.
 *
 * [--candidate-sha=<sha>]
 * : Candidate rows fingerprint from the approved dry run.
 *
 * [--backup-dir=<path>]
 * : Existing private backup directory outside the web root.
 */
function prms_migrate_homepage( $args, $assoc_args ) {
	$apply = isset( $assoc_args['apply'] );
	if ( $apply === isset( $assoc_args['dry-run'] ) ) {
		WP_CLI::error( 'Specify exactly one of --dry-run or --apply.' );
	}

	$page_id = (int) get_option( 'page_on_front' );
	if ( 'page' !== get_option( 'show_on_front' ) || 'page' !== get_post_type( $page_id ) || 'publish' !== get_post_status( $page_id ) ) {
		WP_CLI::error( 'A published static front page is required.' );
	}

	$field = function_exists( 'acf_get_field' ) ? acf_get_field( 'field_prms_page_sections' ) : false;
	if ( ! $field || 'flexible_content' !== $field['type'] || ! class_exists( 'DOMDocument' ) ) {
		WP_CLI::error( 'ACF Pro with the Page Builder group and the PHP DOM extension are required.' );
	}

	$sections = array(
		'hero'                => array( 'hero', 'home_video', '' ),
		'trust-strip'         => array( 'trust_strip', '', '' ),
		'about'               => array( 'split_content', 'about_home', '' ),
		'services'            => array( 'feature_grid', 'service_modal', 'services' ),
		'employer-jobseeker'  => array( 'audience_panels', '', '' ),
		'why-prms'            => array( 'feature_grid', 'editorial_features', 'why-prms' ),
		'industries'           => array( 'feature_grid', 'industry_tiles', 'industries' ),
		'recruitment-process' => array( 'process_steps', '', 'recruitment-process' ),
		'stats'               => array( 'stats', '', 'stats' ),
		'testimonials'        => array( 'client_testimonials', '', 'testimonials' ),
		'careers-cta'         => array( 'split_content', 'careers_resume', 'careers-cta' ),
		'latest-blogs'        => array( 'post_collection', 'latest', 'insights' ),
		'final-cta'           => array( 'call_to_action', 'dark_cards', 'final-cta' ),
	);

	preg_match_all( "~get_template_part\( 'template-parts/sections/([^']+)'~", file_get_contents( get_theme_file_path( 'front-page.php' ) ), $legacy_order );
	if ( array_keys( $sections ) !== $legacy_order[1] ) {
		WP_CLI::error( 'The homepage template order differs from the migration mapping.' );
	}

	$builder_meta = prms_homepage_meta( $page_id, '~^_?page_sections(?:_|$)~' );
	$issues   = array();
	$rows     = array();
	$signatures = array();
	$definitions = array_column( $field['layouts'], 'sub_fields', 'name' );
	$prefixes = '~^_?(?:hero_|trust_items(?:_|$)|about_|services_|employers(?:_|$)|jobseekers(?:_|$)|careers_|final_cta_|prms_(?:trust_strip|services|final_cta_features)_initialized$)~';
	$source_meta = prms_homepage_meta( $page_id, $prefixes );

	WP_CLI::log( sprintf( 'Home #%d | %s | Page Builder destination: %s', $page_id, home_url( '/' ), $builder_meta ? 'occupied' : 'unset' ) );
	foreach ( $sections as $view => list( $layout, $variant, $anchor ) ) {
		$data = array();
		$capture = static function ( $slug, $name, $values ) use ( &$data ) {
			$data = $values;
		};
		$hook = 'get_template_part_template-parts/modules/' . $view;
		add_action( $hook, $capture, 10, 3 );
		ob_start();
		try {
			get_template_part( 'template-parts/sections/' . $view );
		} finally {
			$legacy = ob_get_clean();
			remove_action( $hook, $capture, 10 );
		}

		$row = prms_homepage_candidate( $view, $data, $page_id );
		$row['acf_fc_layout'] = $layout;
		if ( '' !== $variant ) {
			$row['variant'] = $variant;
		}
		$row['anchor'] = $anchor;
		$hash = hash( 'sha256', home_url( '/' ) . '|' . $page_id . '|' . $view );
		$row['instance_id'] = sprintf( '%s-%s-4%s-8%s-%s', substr( $hash, 0, 8 ), substr( $hash, 8, 4 ), substr( $hash, 13, 3 ), substr( $hash, 17, 3 ), substr( $hash, 20, 12 ) );
		$rows[] = $row;

		foreach ( prms_homepage_schema_issues( $row, $definitions[ $layout ] ?? array() ) as $issue ) {
			$issues[] = "$view: $issue";
		}

		$registered = prms_builder_view( $row );
		if ( $view !== ( $registered[0] ?? '' ) ) {
			$issues[] = "$view: renderer mapping differs.";
			continue;
		}

		ob_start();
		prms_render_page_sections( array( prms_homepage_preview_values( $row, $view, $page_id ) ), $page_id );
		$builder = ob_get_clean();
		$source = prms_homepage_signature( $legacy );
		$target = prms_homepage_signature( $builder );
		$signatures[] = $target;
		foreach ( array( 'visible', 'text', 'links', 'media' ) as $part ) {
			if ( $source[ $part ] !== $target[ $part ] ) {
				$issues[] = "$view: rendered $part differs.";
			}
		}
		$required_anchor = in_array( $anchor, array( 'services', 'industries' ), true );
		if ( ( $source['visible'] || $required_anchor ) && $source['anchor'] !== $anchor ) {
			$issues[] = "$view: expected public anchor is missing or differs in the legacy output.";
		}
		if ( $anchor && ( $target['visible'] || $required_anchor ) && $target['anchor'] !== $anchor ) {
			$issues[] = "$view: expected public anchor is missing or differs in the candidate output.";
		}

		$attachment_ids = array_filter( array( 'image' => absint( $row['image'] ?? 0 ), 'video' => absint( $row['video'] ?? 0 ) ) );
		foreach ( $attachment_ids as $type => $id ) {
			$valid = 'image' === $type ? wp_attachment_is_image( $id ) : 'video/mp4' === get_post_mime_type( $id );
			if ( ! $valid || ! wp_get_attachment_url( $id ) ) {
				$issues[] = "$view: invalid $type attachment #$id.";
			}
		}
		WP_CLI::log( sprintf(
			'%02d %s -> %s%s | %s | %d links, %d media references | anchor: %s | attachments: %s | bundle: %s',
			count( $rows ), $view, $layout, $variant ? '/' . $variant : '', $source['visible'] ? 'visible' : 'hidden',
			count( $source['links'] ), count( $source['media'] ), $anchor ? '#' . $anchor : 'none',
			$attachment_ids ? implode( ', ', $attachment_ids ) : 'none',
			implode( ', ', array_filter( array_merge( array( $row['asset_key'] ?? '', $row['video_asset_key'] ?? '' ), array_column( $row['logos'] ?? array(), 'asset_key' ) ) ) ) ?: 'none'
		) );
	}

	$source_sha = hash( 'sha256', serialize( $source_meta ) );
	$candidate_sha = hash( 'sha256', serialize( $rows ) );
	WP_CLI::log( 'Legacy homepage metadata SHA-256: ' . $source_sha );
	WP_CLI::log( 'Candidate SHA-256: ' . $candidate_sha );
	if ( ! $apply && $builder_meta ) {
		$issues[] = 'Existing Page Builder metadata requires review, including explicitly cleared rows.';
	}
	foreach ( $issues as $issue ) {
		WP_CLI::warning( $issue );
	}
	if ( $issues ) {
		WP_CLI::error( 'Preflight found blockers. No migration data was written.' );
	}
	if ( $apply ) {
		if ( ! hash_equals( $source_sha, $assoc_args['source-sha'] ?? '' ) || ! hash_equals( $candidate_sha, $assoc_args['candidate-sha'] ?? '' ) ) {
			WP_CLI::error( 'Supply the two matching fingerprints from the approved dry run. No migration data was written.' );
		}
		prms_homepage_apply( $page_id, $field, $rows, $signatures, $prefixes, $source_meta, $source_sha, $candidate_sha, $assoc_args['backup-dir'] ?? '' );
		return;
	}
	WP_CLI::success( 'Dry run matched the existing section order, visible text, links, media references and public anchors. No migration data was written.' );
}

/**
 * Read a stable snapshot of matching homepage metadata.
 */
function prms_homepage_meta( $page_id, $pattern ) {
	$meta = array_filter(
		get_post_meta( $page_id ),
		static function ( $key ) use ( $pattern ) { return preg_match( $pattern, $key ); },
		ARRAY_FILTER_USE_KEY
	);
	ksort( $meta );
	return $meta;
}

/**
 * Validate mapped names against the registered ACF layout and child fields.
 */
function prms_homepage_schema_issues( $values, $fields ) {
	$issues = array();
	$fields = array_column( $fields, null, 'name' );
	foreach ( $values as $name => $value ) {
		if ( 'acf_fc_layout' === $name ) {
			continue;
		}
		if ( empty( $fields[ $name ]['key'] ) ) {
			$issues[] = 'Unknown field ' . $name . '.';
			continue;
		}
		$field = $fields[ $name ];
		if ( 'select' === $field['type'] && '' !== $value && ! isset( $field['choices'][ $value ] ) ) {
			$issues[] = 'Unknown choice for ' . $name . '.';
		}
		if ( 'repeater' === $field['type'] || 'group' === $field['type'] ) {
			$children = 'group' === $field['type'] ? array( $value ) : $value;
			foreach ( $children as $child ) {
				$issues = array_merge( $issues, prms_homepage_schema_issues( $child, $field['sub_fields'] ?? array() ) );
			}
		}
	}
	return $issues;
}

/**
 * Compare visible content without depending on generated ARIA IDs or spacing.
 */
function prms_homepage_signature( $html ) {
	$dom = new DOMDocument();
	$dom->loadHTML( '<!doctype html><html><head><meta charset="utf-8"></head><body>' . $html . '</body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING );
	$xpath = new DOMXPath( $dom );
	$section = $xpath->query( '//section' )->item( 0 );
	$attributes = static function ( $query ) use ( $xpath ) {
		return array_map( static function ( $attribute ) { return $attribute->nodeValue; }, iterator_to_array( $xpath->query( $query ) ) );
	};
	$text = implode( ' ', array_filter( array_map( 'trim', $attributes( '//body//text()[not(ancestor::script or ancestor::style)]' ) ), 'strlen' ) );
	return array(
		'visible' => (bool) $section,
		'anchor'  => $section ? $section->getAttribute( 'id' ) : '',
		'text'    => preg_replace( '/\s+/u', ' ', $text ),
		'links'   => $attributes( '//a/@href | //a/@target' ),
		'media'   => $attributes( '//img/@src | //img/@srcset | //img/@alt | //video/@poster | //video/@src | //source/@src | //*[@data-prms-video-src]/@data-prms-video-src' ),
	);
}

/**
 * Convert the arguments supplied by each legacy homepage adapter.
 */
function prms_homepage_candidate( $view, $data, $page_id ) {
	switch ( $view ) {
		case 'hero':
			$row = prms_homepage_copy_fields( $data['hero'], 'hero_', array( 'heading', 'heading_highlight', 'eyebrow', 'description', 'tagline', 'image', 'video', 'primary_cta', 'secondary_cta' ) );
			$row['heading'] = prms_builder_text( $row['heading'] ) ?: prms_hero_defaults()['hero_heading'];
			$row['asset_key'] = ! wp_get_attachment_image_url( absint( $row['image'] ), 'large' ) && prms_hero_image_asset() ? 'hero-poster' : '';
			$row['video_asset_key'] = ( 'video/mp4' !== get_post_mime_type( absint( $row['video'] ) ) || ! wp_get_attachment_url( absint( $row['video'] ) ) ) && prms_hero_video_asset() ? 'hero-video' : '';
			return $row;

		case 'trust-strip':
			return array( 'items' => prms_builder_items( $data['rows'] ?? null ) );

		case 'about':
			$row = prms_homepage_copy_fields( $data['content'], 'about_', array( 'heading', 'eyebrow', 'description' ) );
			if ( metadata_exists( 'post', $page_id, 'about_description' ) ) {
				$row['description'] = get_post_meta( $page_id, 'about_description', true );
			}
			return $row + array(
				'image'       => $data['image_id'],
				'primary_cta' => $data['cta'],
				'asset_key'   => ( ! $data['img_saved'] || $data['image_id'] ) && ! wp_get_attachment_image_url( $data['image_id'], 'medium_large' ) && is_file( get_theme_file_path( PRMS_ABOUT_IMAGE ) ) ? 'about' : '',
			);

		case 'services':
			$row = prms_homepage_copy_fields( $data['text'], 'services_', array( 'heading', 'eyebrow' ) );
			$row['action_label'] = $data['text']['services_cta_label'];
			$row['cards'] = array();
			foreach ( $data['rows'] ?? prms_service_defaults() as $index => $card ) {
				$meta = 'services_items_' . $index . '_popup_content';
				$row['cards'][] = array(
					'icon'          => $card['icon'],
					'title'         => $card['title'],
					'description'   => $card['description'],
					'modal_content' => isset( $data['rows'] ) && metadata_exists( 'post', $page_id, $meta ) ? get_post_meta( $page_id, $meta, true ) : ( $card['popup_content'] ?? '' ),
				);
			}
			return $row;

		case 'employer-jobseeker':
			$row = array();
			foreach ( array( 'employers', 'jobseekers' ) as $panel ) {
				$row[ $panel ] = $data['panels'][ $panel ] ?? array();
				if ( prms_audience_is_configured( $page_id, $panel ) ) {
					$row[ $panel ] = array();
					foreach ( array( 'eyebrow', 'heading', 'description', 'cta' ) as $name ) {
						$row[ $panel ][ $name ] = get_post_meta( $page_id, $panel . '_' . $name, true );
					}
				}
			}
			return $row;

		case 'why-prms':
			return array(
				'eyebrow' => __( 'Why Choose Us', 'prms' ),
				'heading' => __( 'Why Companies Choose PRMS', 'prms' ),
				'cards'   => array_map( static function ( $item ) { return array_combine( array( 'icon', 'title', 'description' ), $item ); }, $data['features'] ),
			);

		case 'industries':
			return array(
				'eyebrow' => __( 'Sectors We Empower', 'prms' ),
				'heading' => __( 'Recruitment Expertise Across Industries', 'prms' ),
				'cards'   => array_values( array_map(
					static function ( $item ) {
						return array( 'title' => $item[0], 'icon' => substr( $item[1], 9, -4 ), 'full_row' => $item[2] );
					},
					$data['industries']
				) ),
			);

		case 'recruitment-process':
			return array(
				'eyebrow' => __( 'The Methodology', 'prms' ),
				'heading' => __( 'Our Recruitment Process', 'prms' ),
				'steps'   => array_map( static function ( $item ) { return array_combine( array( 'title', 'description' ), $item ); }, $data['steps'] ),
			);

		case 'stats':
			return array(
				'animate' => true,
				'items'   => array_map( static function ( $item ) { return array_combine( array( 'value', 'suffix', 'label' ), $item ); }, $data['stats'] ),
			);

		case 'testimonials':
			return array(
				'eyebrow'     => __( 'Proven Relationships', 'prms' ),
				'heading'     => __( 'Trusted by Businesses Across Industries', 'prms' ),
				'logos'       => array_map(
					static function ( $item ) {
						return array( 'asset_key' => substr( basename( wp_parse_url( $item[0], PHP_URL_PATH ) ), 7, -4 ), 'label' => $item[1] );
					},
					$data['clients']
				),
				'testimonial' => array(
					'quote'        => __( '"PRMS has been our trusted recruitment partner for over 5 years. Their understanding of our industry and commitment to quality talent has been exceptional. They feel less like an external agency and more like an extension of our own leadership team."', 'prms' ),
					'role'         => __( 'Chief Human Resources Officer', 'prms' ),
					'organization' => __( 'Leading Fortune 500 Infrastructure Enterprise', 'prms' ),
				),
			);

		case 'careers-cta':
			$row = prms_homepage_copy_fields( $data['content'] + $data['links'], 'careers_', array( 'heading', 'eyebrow', 'description', 'primary_cta', 'secondary_cta' ) );
			$row['description'] = esc_html( $row['description'] );
			return $row + array( 'image' => $data['image_id'], 'asset_key' => $data['fallback'] && is_file( get_theme_file_path( PRMS_CAREERS_IMAGE ) ) ? 'careers' : '' );

		case 'latest-blogs':
			return array( 'eyebrow' => __( 'Corporate Intelligence', 'prms' ), 'heading' => __( 'HR & Recruitment Insights', 'prms' ), 'limit' => 3 );

		case 'final-cta':
			return array(
				'heading'       => $data['heading'],
				'description'   => $data['desc'],
				'features'      => array_map( static function ( $item ) { return array_combine( array( 'title', 'description' ), $item ); }, $data['rows'] ),
				'primary_cta'   => $data['links']['final_cta_primary'] ?? '',
				'secondary_cta' => $data['links']['final_cta_secondary'] ?? '',
			);
	}
	return array();
}

/**
 * Copy prefixed legacy section fields to their module names.
 */
function prms_homepage_copy_fields( $source, $prefix, $names ) {
	$row = array();
	foreach ( $names as $name ) {
		$row[ $name ] = $source[ $prefix . $name ] ?? '';
	}
	return $row;
}

/**
 * Apply the destination WYSIWYG formatting without saving any metadata.
 */
function prms_homepage_preview_values( $row, $view, $page_id ) {
	if ( in_array( $view, array( 'about', 'careers-cta' ), true ) ) {
		$field = acf_get_field( 'field_prms_pb_split_content_description' );
		$field['name'] = 'prms_migration_' . $view . '_description';
		$row['description'] = acf_format_value( $row['description'], $page_id, $field );
	}
	if ( 'services' === $view ) {
		$field = acf_get_field( 'field_prms_pb_feature_grid_cards_modal_content' );
		foreach ( $row['cards'] as $index => &$card ) {
			// ACF caches formatted values by post ID and field name.
			$field['name'] = 'prms_migration_services_' . $index . '_modal_content';
			$card['modal_content'] = acf_format_value( $card['modal_content'], $page_id, $field );
		}
		unset( $card );
	}
	return $row;
}

/**
 * Back up and save only the builder fields on the existing static front page.
 */
function prms_homepage_apply( $page_id, $field, $rows, $signatures, $source_pattern, $source_meta, $source_sha, $candidate_sha, $backup_dir ) {
	global $wpdb;

	$checkpoint_key = 'prms_homepage_migration_' . $page_id;
	$builder_pattern = '~^_?page_sections(?:_|$)~';
	$lock = 'prms-home-' . substr( hash( 'sha256', DB_NAME . '|' . $wpdb->prefix . '|' . $page_id ), 0, 54 );
	if ( ! function_exists( 'update_field' ) || '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 0)', $lock ) ) ) {
		WP_CLI::error( 'Could not acquire the homepage migration lock. No migration data was written.' );
	}

	try {
		wp_cache_delete( $page_id, 'post_meta' );
		$builder_meta = prms_homepage_meta( $page_id, $builder_pattern );
		$checkpoint = get_option( $checkpoint_key );
		$source_now = prms_homepage_meta( $page_id, $source_pattern );
		if ( $source_meta !== $source_now || (int) get_option( 'page_on_front' ) !== $page_id || 'page' !== get_option( 'show_on_front' ) ) {
			throw new RuntimeException( 'The homepage changed during preflight. Run a fresh dry run.' );
		}

		if ( $checkpoint || $builder_meta ) {
			if (
				'verified' === ( $checkpoint['status'] ?? '' ) &&
				$source_sha === ( $checkpoint['source'] ?? '' ) &&
				$candidate_sha === ( $checkpoint['candidate'] ?? '' ) &&
				hash( 'sha256', serialize( $builder_meta ) ) === ( $checkpoint['saved'] ?? '' )
			) {
				WP_CLI::success( 'All 13 saved rows already match the verified migration. No migration data was written.' );
				return;
			}
			throw new RuntimeException( 'Existing builder data or a pending migration requires review. No rows were overwritten.' );
		}

		$keyed = array();
		$definitions = array_column( $field['layouts'], 'sub_fields', 'name' );
		foreach ( $rows as $row ) {
			$keyed[] = prms_homepage_key_fields( $row, $definitions[ $row['acf_fc_layout'] ] );
		}

		$backup = prms_homepage_backup( $backup_dir, $page_id, array(
			'site'      => home_url( '/' ),
			'page_id'   => $page_id,
			'legacy'    => $source_meta,
			'builder'   => $builder_meta,
			'source'    => $source_sha,
			'candidate' => $candidate_sha,
		) );
		WP_CLI::log( 'Verified private homepage backup: ' . $backup );

		$checkpoint = array( 'status' => 'pending', 'source' => $source_sha, 'candidate' => $candidate_sha, 'backup' => $backup );
		if ( ! add_option( $checkpoint_key, $checkpoint, '', false ) ) {
			throw new RuntimeException( 'Could not record the migration checkpoint. No rows were saved.' );
		}

		update_field( $field['key'], wp_slash( $keyed ), $page_id );
		wp_cache_delete( $page_id, 'post_meta' );
		acf_flush_value_cache( $page_id, $field['name'] );

		$saved = get_field( $field['key'], $page_id, false );
		$formatted = get_field( $field['key'], $page_id );
		if ( ! is_array( $saved ) || count( $saved ) !== count( $keyed ) || ! is_array( $formatted ) || count( $formatted ) !== count( $keyed ) ) {
			throw new RuntimeException( 'The saved builder row count differs from the migration. Review the pending checkpoint and backup.' );
		}

		foreach ( $keyed as $index => $planned ) {
			if ( ! prms_homepage_values_match( $planned, $saved[ $index ] ?? null ) ) {
				throw new RuntimeException( sprintf( 'Saved values differ on row %d. Review the pending checkpoint and backup.', $index + 1 ) );
			}

			ob_start();
			try {
				prms_render_page_sections( array( $formatted[ $index ] ), $page_id );
			} finally {
				$html = ob_get_clean();
			}
			$actual = prms_homepage_signature( $html );
			$expected = $signatures[ $index ];
			// The renderer reserves IDs for the duration of this request.
			// The exact stored anchor was checked above with the raw values.
			unset( $actual['anchor'], $expected['anchor'] );
			if ( $actual !== $expected ) {
				throw new RuntimeException( sprintf( 'Saved row %d renders differently. Review the pending checkpoint and backup.', $index + 1 ) );
			}
			WP_CLI::log( sprintf( 'Verified saved row %02d: %s', $index + 1, $planned['acf_fc_layout'] ) );
		}

		if ( $source_meta !== prms_homepage_meta( $page_id, $source_pattern ) ) {
			throw new RuntimeException( 'Legacy fields changed during migration. Review the pending checkpoint and backup.' );
		}
		$checkpoint['status'] = 'verified';
		$checkpoint['saved'] = hash( 'sha256', serialize( prms_homepage_meta( $page_id, $builder_pattern ) ) );
		if ( ! update_option( $checkpoint_key, $checkpoint, false ) ) {
			throw new RuntimeException( 'Saved rows verified, but the checkpoint could not be finalized.' );
		}
		WP_CLI::log( 'Saved Page Builder metadata SHA-256: ' . $checkpoint['saved'] );
		WP_CLI::success( 'Saved and verified all 13 Page Builder rows. The homepage continues using its current renderer.' );
	} catch ( Throwable $error ) {
		$failure = $error->getMessage();
	} finally {
		$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
	}

	if ( isset( $failure ) ) {
		WP_CLI::error( $failure );
	}
}

/**
 * Translate editor-facing names into the registered ACF keys recursively.
 */
function prms_homepage_key_fields( $values, $fields ) {
	$keyed = array_intersect_key( $values, array( 'acf_fc_layout' => true ) );
	foreach ( $fields as $field ) {
		$name = $field['name'];
		if ( ! array_key_exists( $name, $values ) ) {
			continue;
		}
		$value = $values[ $name ];
		if ( 'repeater' === $field['type'] ) {
			$value = array_map(
				static function ( $item ) use ( $field ) { return prms_homepage_key_fields( $item, $field['sub_fields'] ); },
				$value
			);
		} elseif ( 'group' === $field['type'] ) {
			$value = prms_homepage_key_fields( $value, $field['sub_fields'] );
		}
		$keyed[ $field['key'] ] = $value;
	}
	return $keyed;
}

/**
 * Compare supplied values with ACF's raw return, which also includes defaults.
 */
function prms_homepage_values_match( $expected, $saved ) {
	if ( is_array( $expected ) ) {
		if ( ! $expected ) {
			return empty( $saved ) || ( is_array( $saved ) && ! array_filter( $saved ) );
		}
		if ( ! is_array( $saved ) || ( isset( $expected[0] ) && count( $expected ) !== count( $saved ) ) ) {
			return false;
		}
		foreach ( $expected as $key => $value ) {
			if ( ! prms_homepage_values_match( $value, $saved[ $key ] ?? null ) ) {
				return false;
			}
		}
		return true;
	}

	return ! is_array( $saved ) && (string) $expected === (string) $saved;
}

/**
 * Write and verify an exclusively created private backup of the scoped metadata.
 */
function prms_homepage_backup( $directory, $page_id, $snapshot ) {
	$directory = '' !== $directory && '/' === $directory[0] ? realpath( $directory ) : false;
	$web_root = realpath( ABSPATH );
	if ( ! $directory || ! is_dir( $directory ) || ! is_writable( $directory ) ||
		( fileperms( $directory ) & 0077 ) ||
		0 === strpos( $directory . '/', rtrim( $web_root, '/' ) . '/' ) ||
		preg_match( '~(?:^|/)(?:public_html|htdocs|www)(?:/|$)~', $directory )
	) {
		throw new RuntimeException( 'Use an existing writable backup directory with mode 0700 outside the web root.' );
	}

	$backup = $directory . '/prms-home-' . $page_id . '-' . gmdate( 'Ymd-His' ) . '-' . bin2hex( random_bytes( 6 ) ) . '.json';
	$contents = wp_json_encode( $snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
	if ( false === $contents ) {
		throw new RuntimeException( 'Could not encode the homepage backup.' );
	}
	$mode = umask( 0077 );
	try {
		$handle = fopen( $backup, 'xb' );
		if ( ! $handle ) {
			throw new RuntimeException( 'Could not create the homepage backup.' );
		}
		try {
			$written = fwrite( $handle, $contents );
		} finally {
			fclose( $handle );
		}
	} finally {
		umask( $mode );
	}

	if ( strlen( $contents ) !== $written || ( fileperms( $backup ) & 0077 ) || file_get_contents( $backup ) !== $contents ) {
		throw new RuntimeException( 'Could not verify the homepage backup. No rows were saved.' );
	}
	return $backup;
}

WP_CLI::add_command( 'prms migrate-homepage', 'prms_migrate_homepage' );

/**
 * Switch the verified staging homepage between its supported renderers.
 *
 * ## OPTIONS
 *
 * <renderer>
 * : The renderer to use.
 * ---
 * options:
 *   - builder
 *   - legacy
 * ---
 */
function prms_set_homepage_renderer( $args ) {
	if ( 'https://prms.swayamtejwani.com/' !== home_url( '/' ) ) {
		WP_CLI::error( 'This cutover command is scoped to PRMS staging.' );
	}

	$option = 'prms_homepage_builder';
	if ( 'legacy' === $args[0] ) {
		delete_option( $option );
		if ( false !== get_option( $option ) ) {
			WP_CLI::error( 'Could not clear the homepage renderer selection.' );
		}
		WP_CLI::success( 'Staging Home uses the legacy renderer. Page Builder rows are still saved.' );
		return;
	}
	if ( 'builder' !== $args[0] ) {
		WP_CLI::error( 'Choose builder or legacy.' );
	}

	$page_id = (int) get_option( 'page_on_front' );
	$field = function_exists( 'acf_get_field' ) ? acf_get_field( 'field_prms_page_sections' ) : false;
	if ( 'page' !== get_option( 'show_on_front' ) || 'page' !== get_post_type( $page_id ) ||
		'publish' !== get_post_status( $page_id ) || 'flexible_content' !== ( $field['type'] ?? '' ) ) {
		WP_CLI::error( 'A published static Home and the registered Page Builder group are required.' );
	}
	if ( prms_homepage_uses_builder( $page_id ) ) {
		WP_CLI::success( 'Staging Home already uses the Page Builder renderer.' );
		return;
	}

	$checkpoint = get_option( 'prms_homepage_migration_' . $page_id );
	$builder_meta = prms_homepage_meta( $page_id, '~^_?page_sections(?:_|$)~' );
	if ( 'verified' !== ( $checkpoint['status'] ?? '' ) ||
		hash( 'sha256', serialize( $builder_meta ) ) !== ( $checkpoint['saved'] ?? '' ) ||
		13 !== count( prms_builder_rows( $page_id ) ) ) {
		WP_CLI::error( 'The 13 saved rows must match the verified staging migration before cutover.' );
	}

	update_option( $option, array( 'page_id' => $page_id, 'site' => home_url( '/' ) ), false );
	if ( ! prms_homepage_uses_builder( $page_id ) ) {
		WP_CLI::error( 'Could not verify the Page Builder renderer selection.' );
	}
	WP_CLI::success( 'Staging Home uses Page Builder. The legacy renderer is available for rollback.' );
}

WP_CLI::add_command( 'prms homepage-renderer', 'prms_set_homepage_renderer' );
