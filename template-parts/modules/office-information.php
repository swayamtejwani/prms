<?php
/**
 * Editable address, direct contact and business hours.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;
?>
<section id="<?php echo esc_attr( $args['section_id'] ); ?>" class="prms-editorial prms-office" aria-labelledby="<?php echo esc_attr( $args['heading_id'] ); ?>">
	<div class="prms-container prms-office__inner">
		<div class="prms-editorial-split__copy">
			<?php if ( $args['eyebrow'] ) : ?><p class="prms-editorial__eyebrow"><?php echo esc_html( $args['eyebrow'] ); ?></p><?php endif; ?>
			<h2 id="<?php echo esc_attr( $args['heading_id'] ); ?>" class="prms-editorial__heading"><?php echo esc_html( $args['heading'] ); ?></h2>
			<div class="prms-editorial__description"><?php echo wp_kses_post( $args['description'] ); ?></div>
		</div>
		<?php if ( $args['address'] || $args['telephone'] || $args['email'] || $args['hours'] ) : ?>
			<div class="prms-office__details">
				<?php if ( $args['address'] ) : ?>
					<div class="prms-office__row">
						<span class="prms-contact-icon"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/contact/pin.svg' ) ); ?>" width="16" height="16" alt=""></span>
						<div><h3><?php esc_html_e( 'Office Address', 'prms' ); ?></h3><address><?php echo nl2br( esc_html( $args['address'] ) ); ?></address></div>
					</div>
				<?php endif; ?>
				<?php if ( $args['telephone'] || $args['email'] ) : ?>
					<div class="prms-office__row">
						<span class="prms-contact-icon"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/contact/phone.svg' ) ); ?>" width="16" height="16" alt=""></span>
						<div><h3><?php esc_html_e( 'Direct Contact', 'prms' ); ?></h3>
							<?php if ( $args['tel_url'] ) : ?><p><?php esc_html_e( 'Phone:', 'prms' ); ?> <a href="<?php echo esc_url( 'tel:' . $args['tel_url'] ); ?>"><?php echo esc_html( $args['telephone'] ); ?></a></p><?php endif; ?>
							<?php if ( $args['email'] ) : ?><p><?php esc_html_e( 'Email:', 'prms' ); ?> <a href="<?php echo esc_url( 'mailto:' . $args['email'] ); ?>"><?php echo esc_html( $args['email'] ); ?></a></p><?php endif; ?>
						</div>
					</div>
				<?php endif; ?>
				<?php if ( $args['hours'] ) : ?>
					<div class="prms-office__row">
						<span class="prms-contact-icon"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/contact/clock.svg' ) ); ?>" width="16" height="16" alt=""></span>
						<div><h3><?php esc_html_e( 'Business Hours', 'prms' ); ?></h3>
							<?php foreach ( $args['hours'] as $prms_hours ) : ?>
								<p><?php echo esc_html( ( $prms_hours['label'] ?? '' ) . ': ' . ( $prms_hours['time_range'] ?? '' ) ); ?></p>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>
</section>
