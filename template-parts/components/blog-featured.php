<?php
/**
 * The first post in the selected blog feed.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_id      = $args['post_id'];
$prms_title   = get_the_title( $prms_id );
$prms_url     = get_permalink( $prms_id );
$prms_image   = get_the_post_thumbnail( $prms_id, 'large', array( 'loading' => 'eager', 'sizes' => '(max-width: 767px) 90vw, 570px' ) );
$prms_terms   = get_the_category( $prms_id );
$prms_badge   = '';
foreach ( $prms_terms as $prms_term ) {
	if ( $prms_term->slug === $args['category'] ) {
		$prms_badge = $prms_term->name;
		break;
	}
	if ( '' === $prms_badge && (int) $prms_term->term_id !== (int) get_option( 'default_category' ) ) {
		$prms_badge = $prms_term->name;
	}
}
$prms_copy    = strip_shortcodes( get_post_field( 'post_content', $prms_id, 'raw' ) );
$prms_excerpt = wp_trim_words( wp_strip_all_tags( get_post_field( 'post_excerpt', $prms_id, 'raw' ) ) ?: $prms_copy, 45, '…' );
$prms_minutes = max( 1, (int) ceil( str_word_count( wp_strip_all_tags( $prms_copy ) ) / 200 ) );
$prms_author  = get_the_author_meta( 'display_name', (int) get_post_field( 'post_author', $prms_id ) );
?>
<article class="prms-container prms-blog-featured" aria-labelledby="prms-blog-featured-title">
	<?php if ( $prms_image ) : ?>
		<a class="prms-blog-featured__image" href="<?php echo esc_url( $prms_url ); ?>" aria-label="<?php echo esc_attr( $prms_title ); ?>">
			<?php echo $prms_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress generated attachment markup. ?>
		</a>
	<?php endif; ?>
	<div class="prms-blog-featured__copy">
		<?php if ( '' !== $prms_badge ) : ?><p class="prms-blog-featured__category"><?php echo esc_html( $prms_badge ); ?></p><?php endif; ?>
		<h2 id="prms-blog-featured-title"><a href="<?php echo esc_url( $prms_url ); ?>"><?php echo esc_html( $prms_title ); ?></a></h2>
		<?php if ( $prms_excerpt ) : ?><p><?php echo esc_html( $prms_excerpt ); ?></p><?php endif; ?>
		<ul class="prms-blog-featured__meta" role="list">
			<?php if ( $prms_author ) : ?><li><?php echo esc_html( $prms_author ); ?></li><?php endif; ?>
			<li><time datetime="<?php echo esc_attr( get_the_date( DATE_W3C, $prms_id ) ); ?>"><?php echo esc_html( get_the_date( '', $prms_id ) ); ?></time></li>
			<li><?php printf( esc_html__( '%s min read', 'prms' ), esc_html( number_format_i18n( $prms_minutes ) ) ); ?></li>
		</ul>
		<a class="prms-blog-card__more" href="<?php echo esc_url( $prms_url ); ?>"><?php esc_html_e( 'Read Article', 'prms' ); ?><img src="<?php echo esc_url( get_theme_file_uri( 'assets/icons/blog-arrow-right.svg' ) ); ?>" width="14" height="14" alt=""></a>
	</div>
</article>
