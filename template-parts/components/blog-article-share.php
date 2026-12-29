<?php
/**
 * Share actions for a published article.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_url = rawurlencode( $args['url'] );
$prms_links = array(
	array( 'https://www.facebook.com/sharer/sharer.php?u=' . $prms_url, 'f', __( 'Share on Facebook', 'prms' ) ),
	array( 'https://twitter.com/intent/tweet?url=' . $prms_url . '&text=' . rawurlencode( $args['title'] ), 'X', __( 'Share on X', 'prms' ) ),
	array( 'https://www.linkedin.com/sharing/share-offsite/?url=' . $prms_url, 'in', __( 'Share on LinkedIn', 'prms' ) ),
);
?>
<div class="prms-article__share" role="group" aria-label="<?php esc_attr_e( 'Share this article', 'prms' ); ?>">
	<?php foreach ( $prms_links as list( $prms_href, $prms_symbol, $prms_label ) ) : ?>
		<a href="<?php echo esc_url( $prms_href ); ?>" aria-label="<?php echo esc_attr( $prms_label ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $prms_symbol ); ?></a>
	<?php endforeach; ?>
	<button type="button" aria-label="<?php esc_attr_e( 'Copy article link', 'prms' ); ?>" data-article-copy hidden
		data-copied="<?php esc_attr_e( 'Article link copied.', 'prms' ); ?>"
		data-select="<?php esc_attr_e( 'Select and copy the article link.', 'prms' ); ?>">
		<img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/blog/article/copy-link.svg' ) ); ?>" alt="">
	</button>
	<input type="url" value="<?php echo esc_url( $args['url'] ); ?>" readonly aria-label="<?php esc_attr_e( 'Article link', 'prms' ); ?>" data-article-link hidden>
	<span class="screen-reader-text" role="status" data-article-share-status></span>
</div>
