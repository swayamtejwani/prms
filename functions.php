<?php
/**
 * PRMS theme bootstrap.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/inc/theme-setup.php';
require_once __DIR__ . '/inc/blog-listing.php';
require_once __DIR__ . '/inc/blog-article.php';
require_once __DIR__ . '/newsletter/newsletter.php';
require_once __DIR__ . '/inc/blog-listing.php';
require_once __DIR__ . '/newsletter/newsletter.php';
require_once __DIR__ . '/inc/enqueue.php';
require_once __DIR__ . '/inc/svg-icons.php';
require_once __DIR__ . '/inc/svg-icons.php';
require_once __DIR__ . '/inc/acf.php';
require_once __DIR__ . '/inc/jobs.php';
require_once __DIR__ . '/inc/job-applications.php';
if ( is_admin() ) {
	require_once __DIR__ . '/inc/job-applications-admin.php';
}
require_once __DIR__ . '/inc/job-directory.php';
require_once __DIR__ . '/inc/job-directory.php';
require_once __DIR__ . '/inc/jobs.php';
require_once __DIR__ . '/inc/navigation.php';
require_once __DIR__ . '/inc/hero.php';
require_once __DIR__ . '/inc/about.php';
require_once __DIR__ . '/inc/services.php';
require_once __DIR__ . '/inc/employer-jobseeker.php';
require_once __DIR__ . '/inc/careers.php';
require_once __DIR__ . '/inc/page-builder.php';
require_once __DIR__ . '/inc/page-builder-data.php';
require_once __DIR__ . '/inc/page-builder-editor.php';
require_once __DIR__ . '/inc/contact-enquiries.php';
if ( is_admin() ) {
	require_once __DIR__ . '/inc/contact-enquiries-admin.php';
}
require_once __DIR__ . '/inc/consultation.php';
require_once __DIR__ . '/inc/consultation.php';
require_once __DIR__ . '/inc/final-cta.php';

if ( defined( 'WP_CLI' ) && WP_CLI && class_exists( 'WP_CLI' ) ) {
	require_once __DIR__ . '/inc/cli/setup.php';
	require_once __DIR__ . '/inc/cli/import-jobs.php';
	require_once __DIR__ . '/inc/cli/seed-jobseekers.php';
	require_once __DIR__ . '/inc/cli/seed-jobseekers.php';
	require_once __DIR__ . '/inc/cli/import-jobs.php';
	require_once __DIR__ . '/inc/cli/migrate-homepage.php';
	require_once __DIR__ . '/inc/cli/seed-about.php';
	require_once __DIR__ . '/inc/cli/seed-faq.php';
	require_once __DIR__ . '/inc/cli/seed-contact.php';
	require_once __DIR__ . '/inc/cli/seed-digital-marketing.php';
	require_once __DIR__ . '/inc/cli/seed-digital-marketing.php';
	require_once __DIR__ . '/inc/cli/update-builder-fields.php';
	require_once __DIR__ . '/inc/cli/migrate-homepage.php';
}
