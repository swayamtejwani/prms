<?php
/**
 * Static homepage client logos and testimonial.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_clients = array(
	array( 'client-cynnent.png', 'Cynnent', 207, 69 ),
	array( 'client-workenlive.png', 'WorkenLive', 515, 152 ),
	array( 'client-edci.png', 'EDCI', 321, 158 ),
	array( 'client-lithoera.png', 'Lithoera', 343, 279 ),
);
?>
<section class="prms-testimonials" id="testimonials" aria-labelledby="prms-testimonials-heading">
	<div class="prms-container prms-testimonials__inner">
		<header class="prms-services__heading-group">
			<p class="prms-services__eyebrow prms-testimonials__eyebrow"><?php esc_html_e( 'Proven Relationships', 'prms' ); ?></p>
			<h2 class="prms-services__heading" id="prms-testimonials-heading"><?php esc_html_e( 'Trusted by Businesses Across Industries', 'prms' ); ?></h2>
		</header>

		<ul class="prms-testimonials__clients" role="list">
			<?php foreach ( $prms_clients as list( $prms_file, $prms_brand, $prms_width, $prms_height ) ) : ?>
				<li class="prms-testimonials__client" style="--client-image-width: <?php echo esc_attr( $prms_width ); ?>;">
					<img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/clients/' . $prms_file ) ); ?>"
						alt="<?php echo esc_attr( $prms_brand ); ?>" width="<?php echo esc_attr( $prms_width ); ?>" height="<?php echo esc_attr( $prms_height ); ?>" loading="lazy">
				</li>
			<?php endforeach; ?>
		</ul>

		<figure class="prms-testimonials__card">
			<img src="<?php echo esc_url( get_theme_file_uri( 'assets/icons/testimonial-quote.svg' ) ); ?>" width="32" height="32" alt="" loading="lazy">
			<blockquote class="prms-testimonials__quote">
				<p><?php esc_html_e( '"PRMS has been our trusted recruitment partner for over 5 years. Their understanding of our industry and commitment to quality talent has been exceptional. They feel less like an external agency and more like an extension of our own leadership team."', 'prms' ); ?></p>
			</blockquote>
			<figcaption class="prms-testimonials__attribution">
				<span class="prms-testimonials__role"><?php esc_html_e( 'Chief Human Resources Officer', 'prms' ); ?></span>
				<span class="prms-testimonials__organization"><?php esc_html_e( 'Leading Fortune 500 Infrastructure Enterprise', 'prms' ); ?></span>
			</figcaption>
		</figure>
	</div>
</section>
