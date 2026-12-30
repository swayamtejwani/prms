<?php
/**
 * Plugin Name: PRMS Migration Routes and Search Metadata
 * Description: Legacy Wix routes and search metadata for the WordPress replacement site.
 */

defined( 'ABSPATH' ) || exit;

/** Resolve legacy paths before WordPress guesses a redirect for a 404. */
function prms_migration_redirect() {
	$method = $_SERVER['REQUEST_METHOD'] ?? '';
	if ( ! in_array( $method, array( 'GET', 'HEAD' ), true ) ) {
		return;
	}
	$request = $_SERVER['REQUEST_URI'] ?? '';
	$path = strtolower( rtrim( rawurldecode( explode( '?', $request, 2 )[0] ), '/' ) );
	$jobs = array(
		'/jobs/head-of-sales-&-marketing' => 'head-of-sales-marketing',
		'/jobs/business-development-executive/manager-–-academia' => 'business-development-executive-manager-academia',
	);
	$url = '';
	if ( isset( $jobs[ $path ] ) ) {
		$job = get_page_by_path( $jobs[ $path ], OBJECT, 'jobs' );
		if ( $job && 'publish' === $job->post_status ) {
			$url = get_permalink( $job );
		}
	} elseif ( 0 === strpos( $path, '/categories/' ) ) {
		$category = substr( $path, strlen( '/categories/' ) );
		$aliases = array( 'business-' => 'business', 'management-' => 'management', 'marketing-&-communication' => 'marketing-communication' );
		$slug = $aliases[ $category ] ?? $category;
		$known = array( 'business', 'design', 'engineering', 'finance', 'healthcare', 'hr', 'management', 'marketing-communication', 'software-engineering', 'tech' );
		if ( in_array( $slug, $known, true ) && get_term_by( 'slug', $slug, 'prms_job_category' ) ) {
			$page = get_page_by_path( 'jobseekers', OBJECT, 'page' );
			if ( $page && 'publish' === $page->post_status ) {
				$url = add_query_arg( 'job_category', $slug, get_permalink( $page ) );
			}
		}
	}
	if ( $url && wp_safe_redirect( $url, 301, 'PRMS migration' ) ) {
		exit;
	}
}
add_action( 'template_redirect', 'prms_migration_redirect', 1 );

/** Preserve the imported Wix search title on article pages. */
function prms_migration_document_title( $parts ) {
	if ( is_singular( 'post' ) ) {
		$title = trim( wp_strip_all_tags( get_post_meta( get_queried_object_id(), '_prms_wix_seo_title', true ) ) );
		if ( '' !== $title ) {
			return array( 'title' => $title );
		}
	}
	return $parts;
}
add_filter( 'document_title_parts', 'prms_migration_document_title' );

/** Publish escaped descriptions for migrated posts and key site routes. */
function prms_migration_description() {
	$descriptions = array(
		'home' => 'PR Management Solutions connects businesses with talent through recruitment, staffing, payroll and HR consulting services.',
		'about' => 'Meet PR Management Solutions and learn how we help businesses hire, develop and support their workforce.',
		'jobseekers' => 'Explore current job openings from PR Management Solutions and find roles by job category or keyword.',
		'digitalmarketing' => 'Explore PR, brand management, social media, strategic publications and campaign communications from PRMS.',
		'blog' => 'Read PRMS insights on recruitment, workforce management, staffing and career development.',
		'faq' => 'Find answers to common questions about PRMS recruitment, staffing, HR services and jobseeker support.',
		'contact' => 'Contact PR Management Solutions for recruitment, staffing, HR consulting and business enquiries.',
		'privacy-policy' => 'Learn how PR Management Solutions handles information from enquiries, job applications and newsletter signups.',
		'terms-of-service' => 'Read the terms for using the PR Management Solutions website, job listings and enquiry forms.',
		'jobs' => 'Browse published job opportunities from PR Management Solutions.',
	);
	$description = '';
	if ( is_singular( 'post' ) ) {
		$description = get_post_meta( get_queried_object_id(), '_prms_wix_seo_description', true );
	} elseif ( is_singular( 'jobs' ) ) {
		$job = get_queried_object();
		$description = wp_trim_words( wp_strip_all_tags( strip_shortcodes( $job->post_excerpt ?: $job->post_content ), true ), 30, '…' );
	} elseif ( is_front_page() ) {
		$description = $descriptions['home'];
	} elseif ( is_home() ) {
		$description = $descriptions['blog'];
	} elseif ( is_post_type_archive( 'jobs' ) ) {
		$description = $descriptions['jobs'];
	} elseif ( is_page() ) {
		$description = $descriptions[ get_queried_object()->post_name ] ?? '';
	}

	$description = trim( wp_strip_all_tags( $description, true ) );
	if ( '' !== $description ) {
		printf( "<meta name=\"description\" content=\"%s\">\n", esc_attr( $description ) );
	}
}
add_action( 'wp_head', 'prms_migration_description', 2 );
