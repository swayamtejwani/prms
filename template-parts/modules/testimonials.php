<?php
/**
 * Shared testimonials presentation.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_clients = $args['clients'];
?>
<section class="prms-testimonials" id="<?php echo esc_attr( $args['section_id'] ?? 'testimonials' ); ?>" <?php if ( ! isset( $args['heading'] ) || '' !== $args['heading'] ) : ?>aria-labelledby="<?php echo esc_attr( $args['heading_id'] ?? 'prms-testimonials-heading' ); ?>"<?php endif; ?>>
	<div class="prms-container prms-testimonials__inner">
		<?php if ( ! isset( $args['heading'] ) || $args['heading'] || ! empty( $args['eyebrow'] ) || ! empty( $args['description'] ) ) : ?>
		<header class="prms-services__heading-group">
			<?php if ( ! isset( $args['eyebrow'] ) || '' !== $args['eyebrow'] ) : ?><p class="prms-services__eyebrow prms-testimonials__eyebrow"><?php echo esc_html( $args['eyebrow'] ?? __( 'Proven Relationships', 'prms' ) ); ?></p><?php endif; ?>
			<?php if ( ! isset( $args['heading'] ) || '' !== $args['heading'] ) : ?><h2 class="prms-services__heading" id="<?php echo esc_attr( $args['heading_id'] ?? 'prms-testimonials-heading' ); ?>"><?php echo esc_html( $args['heading'] ?? __( 'Trusted by Businesses Across Industries', 'prms' ) ); ?></h2><?php endif; ?>
			<?php if ( ! empty( $args['description'] ) ) : ?><p><?php echo esc_html( $args['description'] ); ?></p><?php endif; ?>
		</header>
		<?php endif; ?>

		<?php if ( $prms_clients ) : ?>
		<ul class="prms-testimonials__clients" role="list">
			<?php foreach ( $prms_clients as list( $prms_file, $prms_brand, $prms_width, $prms_height ) ) : ?>
				<li class="prms-testimonials__client" style="--client-image-width: <?php echo esc_attr( $prms_width ); ?>;">
					<img src="<?php echo esc_url( $prms_file ); ?>"
						alt="<?php echo esc_attr( $prms_brand ); ?>" width="<?php echo esc_attr( $prms_width ); ?>" height="<?php echo esc_attr( $prms_height ); ?>" loading="lazy">
				</li>
			<?php endforeach; ?>
		</ul>
		<?php endif; ?>

		<?php if ( ! isset( $args['testimonial'] ) || ! empty( $args['testimonial']['quote'] ) ) : ?>
		<figure class="prms-testimonials__card">
			<img src="<?php echo esc_url( get_theme_file_uri( 'assets/icons/testimonial-quote.svg' ) ); ?>" width="32" height="32" alt="" loading="lazy">
			<blockquote class="prms-testimonials__quote">
				<p><?php echo esc_html( $args['testimonial']['quote'] ?? __( '"PRMS has been our trusted recruitment partner for over 5 years. Their understanding of our industry and commitment to quality talent has been exceptional. They feel less like an external agency and more like an extension of our own leadership team."', 'prms' ) ); ?></p>
			</blockquote>
			<figcaption class="prms-testimonials__attribution">
				<span class="prms-testimonials__role"><?php echo esc_html( $args['testimonial']['role'] ?? __( 'Chief Human Resources Officer', 'prms' ) ); ?></span>
				<span class="prms-testimonials__organization"><?php echo esc_html( $args['testimonial']['organization'] ?? __( 'Leading Fortune 500 Infrastructure Enterprise', 'prms' ) ); ?></span>
			</figcaption>
		</figure>
		<?php endif; ?>
	</div>
</section>
