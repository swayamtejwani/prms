<?php
/**
 * Data helpers for individual articles.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Find similar articles and fill remaining slots with the latest posts.
 *
 * @param int $article_id Current post ID.
 * @return WP_Post[]
 */
function prms_blog_related_posts( $article_id ) {
	$source = array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'has_password'        => false,
		'ignore_sticky_posts' => true,
		'orderby'             => array( 'date' => 'DESC', 'ID' => 'DESC' ),
	);
	$categories = array_values( array_diff( wp_get_post_categories( $article_id ), array( (int) get_option( 'default_category' ) ) ) );
	$related = $categories ? get_posts( $source + array(
		'category__in'   => $categories,
		'post__not_in'   => array( $article_id ),
		'posts_per_page' => 3,
	) ) : array();

	if ( count( $related ) < 3 ) {
		$related = array_merge( $related, get_posts( $source + array(
			'post__not_in'   => array_merge( array( $article_id ), wp_list_pluck( $related, 'ID' ) ),
			'posts_per_page' => 3 - count( $related ),
		) ) );
	}
	return $related;
}
