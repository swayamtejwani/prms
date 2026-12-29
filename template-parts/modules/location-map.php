<?php
/**
 * Static map illustration and directions.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_link = $args['directions'];
?>
<section id="<?php echo esc_attr( $args['section_id'] ); ?>" class="prms-contact-map" aria-label="<?php esc_attr_e( 'Office directions', 'prms' ); ?>">
	<div class="prms-container">
		<?php if ( $args['image'] && wp_attachment_is_image( $args['image'] ) ) : ?>
			<div class="prms-contact-map__illustration">
				<?php echo wp_get_attachment_image( $args['image'], 'full', false, array( 'alt' => '', 'loading' => 'lazy' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress-generated image. ?>
				<?php if ( $args['heading'] ) : ?>
					<h2><img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/contact/pin.svg' ) ); ?>" width="16" height="16" alt=""><?php echo esc_html( $args['heading'] ); ?></h2>
				<?php endif; ?>
			</div>
		<?php endif; ?>
		<a href="<?php echo esc_url( $prms_link['url'] ); ?>" <?php if ( '_blank' === $prms_link['target'] ) : ?>target="_blank" rel="noopener noreferrer"<?php endif; ?>><?php echo esc_html( $prms_link['title'] ); ?></a>
	</div>
</section>
