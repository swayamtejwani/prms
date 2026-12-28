<?php
/**
 * Service card with progressively enhanced details.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_arrow = get_theme_file_uri( 'assets/icons/service-arrow-right.svg' );
/* translators: 1: button label, 2: service title. */
$prms_label = sprintf( __( '%1$s: %2$s', 'prms' ), $args['label'], $args['title'] );
?>
<article class="prms-service-card">
	<div class="prms-service-card__header">
		<span class="prms-service-icon">
			<img src="<?php echo esc_url( ( $args['icon_url'] ?? false ) ?: get_theme_file_uri( $args['icon'] ) ); ?>" width="20" height="20" alt="">
		</span>
		<span class="prms-service-card__number" aria-hidden="true"><?php echo esc_html( sprintf( '%02d', $args['number'] ) ); ?></span>
	</div>
	<div class="prms-service-card__copy">
		<h3 class="prms-service-card__title"><?php echo esc_html( $args['title'] ); ?></h3>
		<?php if ( '' !== $args['description'] ) : ?>
			<p class="prms-service-card__description"><?php echo esc_html( $args['description'] ); ?></p>
		<?php endif; ?>
	</div>
	<?php if ( $args['popup'] && $args['label'] ) : ?>
		<button class="prms-service-card__control" type="button" aria-label="<?php echo esc_attr( $prms_label ); ?>" aria-haspopup="dialog" aria-controls="<?php echo esc_attr( $args['dialog_id'] ?? 'prms-service-modal' ); ?>" hidden>
			<?php echo esc_html( $args['label'] ); ?>
			<img src="<?php echo esc_url( $prms_arrow ); ?>" width="12" height="12" alt="">
		</button>
		<details class="prms-service-card__fallback">
			<summary class="prms-service-card__control" aria-label="<?php echo esc_attr( $prms_label ); ?>">
				<?php echo esc_html( $args['label'] ); ?>
				<img src="<?php echo esc_url( $prms_arrow ); ?>" width="12" height="12" alt="">
			</summary>
			<div class="prms-service-card__details">
				<?php echo $args['popup']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Filtered by wp_kses_post() in the section template. ?>
			</div>
		</details>
	<?php endif; ?>
</article>
