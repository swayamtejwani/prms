<?php
/**
 * Static homepage Why PRMS section.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_features = array(
	'experience'   => array(
		__( '12+ Years of Experience', 'prms' ),
		__( 'A proven track record of helping companies scale since 2012.', 'prms' ),
	),
	'industry'     => array(
		__( 'Industry-Specific Expertise', 'prms' ),
		__( 'Expert recruiters aligned to specialized business domains.', 'prms' ),
	),
	'talent'       => array(
		__( 'Quality Talent Network', 'prms' ),
		__( 'Pre-vetted, high-fidelity candidate database ready to deliver.', 'prms' ),
	),
	'recruitment'  => array(
		__( 'Recruitment/Staffing expertise', 'prms' ),
		__( 'We nurture empathetic long-term relations, not transactions.', 'prms' ),
	),
	'hr'           => array(
		__( 'HR solutions', 'prms' ),
		__( 'Meticulous legal and operational compliance across processes.', 'prms' ),
	),
	'partnerships' => array(
		__( 'Long-Term Client Partnerships', 'prms' ),
		__( '94% client retention rate signifying deep strategic trust.', 'prms' ),
	),
);
?>
<section class="prms-why" id="why-prms" aria-labelledby="prms-why-heading">
	<div class="prms-container prms-why__inner">
		<header class="prms-services__heading-group">
			<p class="prms-services__eyebrow"><?php esc_html_e( 'Why Choose Us', 'prms' ); ?></p>
			<h2 class="prms-services__heading" id="prms-why-heading"><?php esc_html_e( 'Why Companies Choose PRMS', 'prms' ); ?></h2>
		</header>

		<ul class="prms-why__features" role="list">
			<?php foreach ( $prms_features as $prms_icon => list( $prms_title, $prms_description ) ) : ?>
				<li class="prms-why__feature">
					<img src="<?php echo esc_url( get_theme_file_uri( 'assets/icons/why-prms-' . $prms_icon . '.svg' ) ); ?>" width="52" height="20" alt="">
					<div class="prms-why__copy">
						<h3 class="prms-why__title"><?php echo esc_html( $prms_title ); ?></h3>
						<p class="prms-why__description"><?php echo esc_html( $prms_description ); ?></p>
					</div>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
