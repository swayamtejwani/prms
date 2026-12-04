<?php
/**
 * Homepage Final CTA.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_home_id = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
$prms_has_acf = function_exists( 'get_field' );
$prms_fields  = prms_final_cta_defaults();
$prms_contact = 0;

if ( $prms_has_acf ) {
	foreach ( array_keys( $prms_fields ) as $prms_field ) {
		$prms_fields[ $prms_field ] = $prms_home_id ? get_field( $prms_field, $prms_home_id ) : null;
	}
} else {
	$prms_page    = get_page_by_path( 'contact', OBJECT, array( 'page' ) );
	$prms_contact = $prms_page && 'publish' === $prms_page->post_status ? (int) $prms_page->ID : 0;
}

$prms_heading = trim( (string) $prms_fields['final_cta_heading'] );
$prms_desc    = trim( (string) $prms_fields['final_cta_description'] );
$prms_rows    = array();
$prms_links   = array();

foreach ( (array) $prms_fields['final_cta_features'] as $prms_row ) {
	if ( ! is_array( $prms_row ) ) {
		continue;
	}

	$prms_title = trim( $prms_row['title'] ?? '' );
	$prms_copy  = trim( $prms_row['description'] ?? '' );
	if ( '' !== $prms_title || '' !== $prms_copy ) {
		$prms_rows[] = array( $prms_title, $prms_copy );
	}
}

foreach ( prms_final_cta_labels() as $prms_field => $prms_label ) {
	$prms_link = $prms_has_acf
		? ( $prms_home_id ? get_field( $prms_field, $prms_home_id ) : null )
		: prms_hero_page_link( $prms_label, $prms_contact );

	if ( is_array( $prms_link ) && ! empty( $prms_link['url'] ) && '' !== esc_url( $prms_link['url'] ) && '' !== trim( $prms_link['title'] ?? '' ) ) {
		$prms_links[ $prms_field ] = $prms_link;
	}
}

if ( '' === $prms_heading && '' === $prms_desc && ! $prms_rows && ! $prms_links ) {
	return;
}
?>
<section id="final-cta" class="prms-final-cta"
	<?php if ( '' !== $prms_heading ) : ?>
		aria-labelledby="prms-final-cta-heading"
	<?php else : ?>
		aria-label="<?php esc_attr_e( 'Work with PRMS', 'prms' ); ?>"
	<?php endif; ?>
>
	<div class="prms-container prms-final-cta__inner">
		<?php if ( '' !== $prms_heading || '' !== $prms_desc ) : ?>
			<div class="prms-final-cta__intro">
				<?php if ( '' !== $prms_heading ) : ?>
					<h2 id="prms-final-cta-heading" class="prms-final-cta__heading"><?php echo esc_html( $prms_heading ); ?></h2>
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
