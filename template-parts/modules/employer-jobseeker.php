<?php
/**
 * Shared employer-jobseeker presentation.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_panels = $args['panels'];
if ( ! $prms_panels ) {
	return;
}

$prms_arrow = 'assets/icons/hero-arrow-right.svg';
?>
<section class="prms-audience"<?php if ( ! empty( $args['section_id'] ) ) : ?> id="<?php echo esc_attr( $args['section_id'] ); ?>"<?php endif; ?> aria-label="<?php esc_attr_e( 'For Employers and Job Seekers', 'prms' ); ?>">
	<?php foreach ( $prms_panels as $prms_name => $prms_panel ) : ?>
		<?php $prms_employer = 'employers' === $prms_name; ?>
		<div class="prms-audience__panel prms-audience__panel--<?php echo esc_attr( $prms_name ); ?>">
			<div class="prms-audience__content">
				<?php if ( $prms_panel['eyebrow'] || $prms_panel['heading'] || $prms_panel['description'] ) : ?>
					<div class="prms-audience__copy">
						<?php if ( $prms_panel['eyebrow'] ) : ?>
							<p class="prms-audience__eyebrow"><?php echo esc_html( $prms_panel['eyebrow'] ); ?></p>
						<?php endif; ?>
						<?php if ( $prms_panel['heading'] ) : ?>
							<h2 class="prms-audience__heading"><?php echo esc_html( $prms_panel['heading'] ); ?></h2>
						<?php endif; ?>
						<?php if ( $prms_panel['description'] ) : ?>
							<p class="prms-audience__description"><?php echo esc_html( $prms_panel['description'] ); ?></p>
						<?php endif; ?>
					</div>
				<?php endif; ?>

				<?php if ( isset( $prms_panel['cta'] ) ) : ?>
					<?php $prms_cta = $prms_panel['cta']; ?>
					<a class="prms-btn prms-btn--<?php echo $prms_employer ? 'primary' : 'outline'; ?> prms-audience__cta" href="<?php echo esc_url( $prms_cta['url'] ); ?>"
						<?php if ( $prms_cta['target'] ) : ?>
							target="<?php echo esc_attr( $prms_cta['target'] ); ?>"
						<?php endif; ?>
						<?php if ( '_blank' === strtolower( $prms_cta['target'] ) ) : ?>
							rel="noopener noreferrer"
						<?php endif; ?>
					>
						<?php echo esc_html( $prms_cta['title'] ); ?>
						<?php if ( $prms_employer ) : ?>
							<img src="<?php echo esc_url( get_theme_file_uri( $prms_arrow ) ); ?>" width="16" height="16" alt="">
						<?php endif; ?>
					</a>
				<?php endif; ?>
			</div>
		</div>
	<?php endforeach; ?>
</section>
