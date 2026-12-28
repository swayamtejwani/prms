<?php
/**
 * Import Wix Jobs CSV exports into PRMS.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

class PRMS_Import_Jobs {
	private const COLUMNS = array( 'ID', 'Owner', 'Created Date', 'Updated Date', 'Job Title', 'Jobs (Job Title)', 'Job Description', 'Location', 'Date', 'Requirements', 'Order', 'Type', 'Category', 'Company', 'Job Id' );
	private const ID_KEY = '_prms_wix_job_id';
	private const SOURCES = array(
		'Owner'            => '_prms_wix_owner',
		'Updated Date'     => '_prms_wix_updated_date',
		'Created Date'     => '_prms_wix_created_date',
		'Jobs (Job Title)' => '_prms_wix_job_path',
		'Category'         => '_prms_wix_category_reference',
		'Company'          => '_prms_wix_company_reference',
	);
	private const FIELDS = array(
		'id'           => 'Job Id',
		'location'     => 'Location',
		'type'         => 'Type',
		'date'         => 'Date',
		'requirements' => 'Requirements',
		'company'      => 'Company',
	);

	/**
	 * Import or preview an export.
	 *
	 * ## OPTIONS
	 *
	 * <csv>
	 * : Local path to the Jobs CSV export.
	 *
	 * [--dry-run]
	 * : Preview the import without database or filesystem writes.
	 *
	 * [--apply]
	 * : Create draft jobs and update jobs already matched by Wix ID.
	 *
	 * [--map=<file>]
	 * : JSON object containing categories and companies keyed by Wix reference ID.
	 *
	 * [--format=<format>]
	 * : Output a table or CSV. Redirect destinations are proposed until published.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - csv
	 * ---
	 */
	public function __invoke( $args, $options ) {
		$apply = isset( $options['apply'] );
		if ( $apply === isset( $options['dry-run'] ) ) {
			WP_CLI::error( 'Specify exactly one of --dry-run or --apply.' );
		}

		try {
			$rows = $this->read_csv( $args[0] );
			$map  = $this->read_map( $options['map'] ?? '' );
			$this->check_schema();
			if ( $apply ) {
				if ( ! add_option( 'prms_jobs_import_lock', time(), '', false ) ) {
					throw new RuntimeException( 'A Jobs import already holds the lock.' );
				}
				try {
					$report = $this->process( $rows, $map, true );
				} finally {
					delete_option( 'prms_jobs_import_lock' );
				}
			} else {
				$report = $this->process( $rows, $map, false );
			}
		} catch ( RuntimeException $error ) {
			WP_CLI::error( $error->getMessage() );
		}

		WP_CLI\Utils\format_items( $options['format'] ?? 'table', $report, array( 'record', 'wix_id', 'title', 'old_path', 'new_path', 'redirect', 'status', 'notes' ) );
		$counts = array_count_values( array_column( $report, 'status' ) );
		fwrite( STDERR, sprintf(
			"%s: %d records; %d %s, %d %s, %d skipped, %d unchanged, %d failed.\n",
			$apply ? 'Import' : 'Dry run',
			count( $report ),
			$counts['created'] ?? 0,
			$apply ? 'created' : 'to create',
			$counts['updated'] ?? 0,
			$apply ? 'updated' : 'to update',
			$counts['skipped'] ?? 0,
			$counts['unchanged'] ?? 0,
			$counts['failed'] ?? 0
		) );
		if ( ! empty( $counts['failed'] ) ) {
			WP_CLI::halt( 1 );
		}
	}

	private function read_csv( $path ) {
		if ( ! is_file( $path ) || ! is_readable( $path ) ) {
			throw new RuntimeException( 'Provide a readable local Jobs CSV file.' );
		}

		$handle = fopen( $path, 'rb' );
		if ( false === $handle ) {
			throw new RuntimeException( 'Could not open the Jobs CSV file.' );
		}

		try {
			// Skip the UTF-8 BOM before parsing a potentially quoted first header.
			if ( "\xEF\xBB\xBF" !== fread( $handle, 3 ) ) {
				rewind( $handle );
			}
			$header = fgetcsv( $handle, 0, ',', '"', '' );
			$header = array_map( 'trim', $header ?: array() );
			if ( array_diff( self::COLUMNS, $header ) || count( $header ) !== count( array_unique( $header ) ) ) {
				throw new RuntimeException( 'The CSV has missing or repeated column names.' );
			}

			$rows = array();
			while ( false !== ( $values = fgetcsv( $handle, 0, ',', '"', '' ) ) ) {
				if ( array( null ) === $values ) {
					$rows[] = array();
				} else {
					$rows[] = count( $values ) === count( $header ) ? array_combine( $header, array_map( 'trim', $values ) ) : null;
				}
			}
			if ( ! feof( $handle ) || ! $rows ) {
				throw new RuntimeException( 'The CSV could not be read completely or has no records.' );
			}
			return $rows;
		} finally {
			fclose( $handle );
		}
	}

	private function read_map( $path ) {
		$map = array( 'categories' => array(), 'companies' => array() );
		if ( '' === $path ) {
			return $map;
		}
		$data = is_file( $path ) && is_readable( $path ) ? json_decode( file_get_contents( $path ) ) : null;
		if ( ! is_object( $data ) || array_diff( array_keys( (array) $data ), array_keys( $map ) ) ) {
			throw new RuntimeException( 'The mapping must be a JSON object with categories and/or companies.' );
		}
		foreach ( $data as $group => $entries ) {
			if ( ! is_object( $entries ) ) {
				throw new RuntimeException( 'Each mapping group must be an object keyed by Wix reference ID.' );
			}
			foreach ( $entries as $id => $label ) {
				if ( ! wp_is_uuid( $id ) || ! is_string( $label ) || '' === sanitize_text_field( $label ) || wp_is_uuid( trim( $label ) ) ) {
					throw new RuntimeException( 'Each mapping entry needs a Wix UUID and a readable label.' );
				}
				$map[ $group ][ strtolower( $id ) ] = sanitize_text_field( $label );
			}
		}
		return $map;
	}

	private function check_schema() {
		if ( ! post_type_exists( 'jobs' ) || ! taxonomy_exists( 'prms_job_category' ) || ! function_exists( 'acf_get_field' ) || ! function_exists( 'update_field' ) ) {
			throw new RuntimeException( 'Load the PRMS Jobs backend and ACF before running the importer.' );
		}
		foreach ( array_keys( self::FIELDS ) as $field ) {
			$definition = acf_get_field( 'field_prms_job_' . $field );
			if ( 'job_' . $field !== ( $definition['name'] ?? '' ) ) {
				throw new RuntimeException( 'Missing PRMS Jobs ACF field: job_' . $field );
			}
		}
	}

	private function process( $rows, $map, $apply ) {
		$report   = array();
		$reserved = array();
		$post_ids = array();
		$states   = array_values( get_post_stati() );
		$existing = get_posts( array(
			'post_type'        => 'jobs',
			'post_status'      => $states,
			'numberposts'      => -1,
			'suppress_filters' => true,
		) );
		foreach ( $existing as $post ) {
			foreach ( get_post_meta( $post->ID, self::ID_KEY ) as $id ) {
				$post_ids[ strtolower( $id ) ][ $post->ID ] = $post;
			}
			if ( '' !== $post->post_name ) {
				$reserved[ $post->post_name ][ $post->ID ] = true;
			}
		}

		$wix_ids = array_count_values( array_map( 'strtolower', array_column( array_filter( $rows, 'is_array' ), 'ID' ) ) );
		$job_ids = array_count_values( array_column( array_filter( $rows, 'is_array' ), 'Job Id' ) );
		$orders  = array_count_values( array_column( array_filter( $rows, 'is_array' ), 'Order' ) );
		foreach ( $rows as $index => $row ) {
			$item = array(
				'record'   => $index + 1,
				'wix_id'   => sanitize_text_field( $row['ID'] ?? '' ),
				'title'    => sanitize_text_field( $row['Job Title'] ?? '' ),
				'old_path' => '',
				'new_path' => '',
				'redirect' => '',
				'status'   => 'skipped',
				'notes'    => '',
			);
			try {
				if ( null === $row ) {
					throw new RuntimeException( 'Incorrect CSV column count.' );
				}
				if ( ! array_filter( array_diff_key( $row, array_flip( array( 'ID', 'Owner', 'Created Date', 'Updated Date' ) ) ), 'strlen' ) ) {
					$item['notes'] = 'Empty job record.';
				} else {
					$item = $this->process_job( $row, $item, $map, $apply, $post_ids, $reserved, $wix_ids, $job_ids, $orders );
				}
			} catch ( RuntimeException $error ) {
				$item['status'] = 'failed';
				$item['notes']  = $error->getMessage();
			}
			$report[] = $item;
		}
		return $report;
	}

	private function process_job( $row, $item, $map, $apply, $post_ids, &$reserved, $wix_ids, $job_ids, $orders ) {
		$id = strtolower( $row['ID'] );
		if ( ! wp_is_uuid( $id ) || $wix_ids[ $id ] > 1 ) {
			throw new RuntimeException( 'Missing, invalid or duplicate Wix record ID.' );
		}

		$content = $this->clean_html( $row['Job Description'] );
		$created = $this->parse_date( $row['Created Date'] );
		$date    = '' === $row['Date'] ? null : $this->parse_date( $row['Date'] );
		$order   = filter_var( $row['Order'], FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 0, 'max_range' => 2147483647 ) ) );
		if ( '' === $item['title'] || '' === trim( wp_strip_all_tags( $content ) ) || ! $created || ( '' !== $row['Date'] && ! $date ) || ( '' !== $row['Order'] && false === $order ) ) {
			throw new RuntimeException( 'Missing title or description, invalid date, or invalid order.' );
		}

		$path = $row['Jobs (Job Title)'];
		if ( '' !== $path && ! preg_match( '~^/jobs/([^\s/?#]+)/*$~uD', $path, $match ) ) {
			throw new RuntimeException( 'Unrecognized Wix job path.' );
		}
		$matches = $post_ids[ $id ] ?? array();
		if ( count( $matches ) > 1 ) {
			throw new RuntimeException( 'More than one WordPress job has this Wix ID.' );
		}
		$existing = reset( $matches );
		if ( $existing && in_array( $existing->post_status, array( 'trash', 'auto-draft' ), true ) ) {
			throw new RuntimeException( 'The matching job is in Trash or is an auto-draft.' );
		}
		$post_id = $existing ? $existing->ID : 0;
		$slug    = sanitize_title( isset( $match[1] ) ? str_replace( '/', '-', rawurldecode( $match[1] ) ) : $item['title'] );
		$slug    = '' !== $slug ? _truncate_post_slug( $slug, 200 ) : 'wix-' . $id;
		if ( $existing && '' !== $existing->post_name && ! in_array( $existing->post_status, array( 'draft', 'pending' ), true ) ) {
			$slug = $existing->post_name;
		} else {
			$slug = $this->available_slug( $slug, $post_id, $reserved );
		}
		$reserved[ $slug ][ $post_id ?: $id ] = true;

		$item['old_path'] = $path;
		$item['new_path'] = user_trailingslashit( '/jobs/' . $slug, 'single' );
		$item['redirect'] = '' === $path ? '' : ( rtrim( $path, '/' ) === rtrim( $item['new_path'], '/' ) ? 'no' : '301' );

		$notes = array();
		if ( '' !== $row['Job Id'] && $job_ids[ $row['Job Id'] ] > 1 ) {
			$notes[] = 'Shared business Job ID: ' . sanitize_text_field( $row['Job Id'] );
		}
		if ( '' !== $row['Order'] && $orders[ $row['Order'] ] > 1 ) {
			$notes[] = 'Shared order: ' . $order;
		}
		$requirements = $this->clean_html( $row['Requirements'] );
		if ( '' === trim( wp_strip_all_tags( $requirements ) ) ) {
			$notes[] = 'No requirements';
		}

		$category = $this->resolve_reference( $row['Category'], $map['categories'], 'category', $notes );
		$company  = $this->resolve_reference( $row['Company'], $map['companies'], 'company', $notes );
		$post     = array(
			'post_type'     => 'jobs',
			'post_title'    => $item['title'],
			'post_status'   => $existing ? $existing->post_status : 'draft',
			'post_content'  => $content,
			'post_name'     => $slug,
			'post_date_gmt' => $created->format( 'Y-m-d H:i:s' ),
			'post_date'     => get_date_from_gmt( $created->format( 'Y-m-d H:i:s' ) ),
			'menu_order'    => (int) $order,
		);
		if ( $existing && ! in_array( $existing->post_status, array( 'draft', 'pending' ), true ) ) {
			// A published or scheduled job keeps its editorial dates.
			unset( $post['post_date_gmt'], $post['post_date'] );
		}
		$meta = array( self::ID_KEY => $id );
		foreach ( self::SOURCES as $column => $key ) {
			// Keep percent-encoded characters in the already validated legacy URL path.
			$meta[ $key ] = 'Jobs (Job Title)' === $column ? $path : sanitize_text_field( $row[ $column ] );
		}
		$fields = array(
			'id'           => sanitize_text_field( $row['Job Id'] ),
			'location'     => sanitize_text_field( $row['Location'] ),
			'type'         => sanitize_text_field( $row['Type'] ),
			'date'         => $date ? $date->format( 'Ymd' ) : '',
			'requirements' => $requirements,
			'company'      => $company,
		);
		if ( $post_id && '' === $company ) {
			unset( $fields['company'] );
		}

		$term = '' !== $category ? get_term_by( 'name', $category, 'prms_job_category' ) : false;
		$needs_term = '' !== $category && ( ! $term || ! has_term( (int) $term->term_id, 'prms_job_category', $post_id ) );
		$post_changed = ! $existing || array_diff_assoc( $post, array_intersect_key( (array) $existing, $post ) );
		$meta = array_filter( $meta, static function ( $value, $key ) use ( $post_id ) {
			return ! $post_id || get_post_meta( $post_id, $key, true ) !== $value;
		}, ARRAY_FILTER_USE_BOTH );
		$fields = array_filter( $fields, static function ( $value, $field ) use ( $post_id ) {
			return ! $post_id || get_post_meta( $post_id, 'job_' . $field, true ) !== $value
				|| get_post_meta( $post_id, '_job_' . $field, true ) !== 'field_prms_job_' . $field;
		}, ARRAY_FILTER_USE_BOTH );

		$item['status'] = $post_id ? 'unchanged' : 'created';
		if ( $post_id && ( $post_changed || $meta || $fields || $needs_term ) ) {
			$item['status'] = 'updated';
		}
		if ( $apply && 'unchanged' !== $item['status'] ) {
			$this->save_job( $post_id, $post, $post_changed, $meta, $fields, $needs_term ? $category : '', $term );
		}
		$item['notes'] = implode( '; ', $notes );
		return $item;
	}

	private function available_slug( $base, $post_id, $reserved ) {
		$slug = wp_unique_post_slug( $base, $post_id, 'publish', 'jobs', 0 );
		for ( $suffix = 2; array_diff_key( $reserved[ $slug ] ?? array(), array( $post_id => true ) ); ++$suffix ) {
			$slug = wp_unique_post_slug( _truncate_post_slug( $base, 199 - strlen( (string) $suffix ) ) . '-' . $suffix, $post_id, 'publish', 'jobs', 0 );
		}
		return $slug;
	}

	private function resolve_reference( $reference, $map, $label, &$notes ) {
		if ( ! wp_is_uuid( $reference ) ) {
			return sanitize_text_field( $reference );
		}
		$key = strtolower( $reference );
		if ( ! isset( $map[ $key ] ) ) {
			$notes[] = 'Unmapped ' . $label . ' ' . $key;
		}
		return $map[ $key ] ?? '';
	}

	private function parse_date( $value ) {
		$format = 'Y-m-d\TH:i:s\Z';
		$date   = DateTimeImmutable::createFromFormat( '!' . $format, $value, new DateTimeZone( 'UTC' ) );
		return $date && $date->format( $format ) === $value ? $date : null;
	}

	private function clean_html( $html ) {
		$allowed = wp_kses_allowed_html( 'post' );
		unset( $allowed['script'], $allowed['style'], $allowed['iframe'] );
		foreach ( $allowed as &$attributes ) {
			unset( $attributes['class'], $attributes['style'], $attributes['data-*'] );
		}
		unset( $attributes );
		$html = preg_replace( '~<(script|style|iframe)\b[^>]*>.*?</\1\s*>~is', '', $html );
		return trim( wp_kses( $html, $allowed ) );
	}

	private function save_job( $post_id, $post, $post_changed, $meta, $fields, $category, $term ) {
		if ( $post_changed ) {
			if ( $post_id ) {
				$post['ID'] = $post_id;
			}
			$post['meta_input'] = $meta;
			$result = $post_id ? wp_update_post( wp_slash( $post ), true ) : wp_insert_post( wp_slash( $post ), true );
			if ( ! $result || is_wp_error( $result ) ) {
				throw new RuntimeException( is_wp_error( $result ) ? $result->get_error_message() : 'WordPress could not save the job.' );
			}
			$post_id = $result;
			$saved   = get_post( $post_id );
			if ( ! $saved || $saved->post_name !== $post['post_name'] || $saved->post_status !== $post['post_status'] ) {
				throw new RuntimeException( 'WordPress saved a different slug or status. Review the job before rerunning.' );
			}
		}
		foreach ( $meta as $key => $value ) {
			if ( ! $post_changed ) {
				update_post_meta( $post_id, $key, wp_slash( $value ) );
			}
			if ( get_post_meta( $post_id, $key, true ) !== $value ) {
				throw new RuntimeException( 'Could not verify metadata key ' . $key . '. Review the job and rerun.' );
			}
		}
		foreach ( $fields as $field => $value ) {
			$key  = 'field_prms_job_' . $field;
			$name = 'job_' . $field;
			update_field( $key, wp_slash( $value ), $post_id );
			if ( (string) get_post_meta( $post_id, $name, true ) !== $value || get_post_meta( $post_id, '_' . $name, true ) !== $key ) {
				throw new RuntimeException( 'Could not verify ACF field ' . $name . '. Review the job and rerun.' );
			}
		}
		if ( '' !== $category ) {
			$created = $term ? (int) $term->term_id : wp_insert_term( $category, 'prms_job_category' );
			if ( is_wp_error( $created ) && 'term_exists' === $created->get_error_code() ) {
				$created = (int) $created->get_error_data();
			}
			if ( is_wp_error( $created ) ) {
				throw new RuntimeException( $created->get_error_message() );
			}
			$term_id = is_array( $created ) ? (int) $created['term_id'] : $created;
			$result  = wp_add_object_terms( $post_id, $term_id, 'prms_job_category' );
			if ( is_wp_error( $result ) ) {
				throw new RuntimeException( $result->get_error_message() );
			}
		}
	}
}

WP_CLI::add_command( 'prms import-jobs', 'PRMS_Import_Jobs' );
