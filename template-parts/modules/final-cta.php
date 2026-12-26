<?php
/**
 * Shared final-cta presentation.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_heading = $args['heading'];
$prms_desc = $args['desc'];
$prms_rows = $args['rows'];
$prms_links = $args['links'];
if ( '' === $prms_heading && '' === $prms_desc && ! $prms_rows && ! $prms_links ) {
	return;
}
?>
<section id="<?php echo esc_attr( $args['section_id'] ?? 'final-cta' ); ?>" class="prms-final-cta"
	<?php if ( '' !== $prms_heading ) : ?>
		aria-labelledby="<?php echo esc_attr( $args['heading_id'] ?? 'prms-final-cta-heading' ); ?>"
	<?php else : ?>
		aria-label="<?php esc_attr_e( 'Work with PRMS', 'prms' ); ?>"
	<?php endif; ?>
>
	<div class="prms-container prms-final-cta__inner">
		<?php if ( '' !== $prms_heading || '' !== $prms_desc ) : ?>
			<div class="prms-final-cta__intro">
				<?php if ( '' !== $prms_heading ) : ?>
					<h2 id="<?php echo esc_attr( $args['heading_id'] ?? 'prms-final-cta-heading' ); ?>" class="prms-final-cta__heading"><?php echo esc_html( $prms_heading ); ?></h2>
				<?php endif; ?>
				<?php if ( '' !== $prms_desc ) : ?>
					<p class="prms-final-cta__description"><?php echo esc_html( $prms_desc ); ?></p>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<?php if ( $prms_rows ) : ?>
			<ul class="prms-final-cta__features" role="list">
				<?php foreach ( $prms_rows as list( $prms_title, $prms_copy ) ) : ?>
					<li class="prms-final-cta__feature">
						<?php if ( '' !== $prms_title ) : ?>
							<h3 class="prms-final-cta__feature-title"><?php echo esc_html( $prms_title ); ?></h3>
						<?php endif; ?>
						<?php if ( '' !== $prms_copy ) : ?>
							<p class="prms-final-cta__feature-description"><?php echo esc_html( $prms_copy ); ?></p>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<?php if ( $prms_links ) : ?>
			<div class="prms-final-cta__actions">
				<?php foreach ( $prms_links as $prms_field => $prms_link ) : ?>
					<?php
					$prms_primary = 'final_cta_primary' === $prms_field;
					$prms_target  = $prms_link['target'] ?? '';
					?>
					<a class="prms-btn prms-btn--<?php echo $prms_primary ? 'primary' : 'outline'; ?> prms-final-cta__button" href="<?php echo esc_url( $prms_link['url'] ); ?>"
						<?php if ( $prms_target ) : ?>
							target="<?php echo esc_attr( $prms_target ); ?>"
						<?php endif; ?>
						<?php if ( '_blank' === strtolower( $prms_target ) ) : ?>
							rel="noopener noreferrer"
						<?php endif; ?>
					>
						<span><?php echo esc_html( trim( $prms_link['title'] ) ); ?></span>
						<?php if ( $prms_primary ) : ?>
							<img class="prms-btn__icon" src="<?php echo esc_url( get_theme_file_uri( 'assets/icons/hero-arrow-right.svg' ) ); ?>" width="16" height="16" alt="">
						<?php endif; ?>
					</a>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
</section>
