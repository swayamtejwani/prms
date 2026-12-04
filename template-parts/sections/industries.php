<?php
/**
 * Static homepage Industries section.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_industries = array(
	'automotive'     => array( __( 'Automotive', 'prms' ), 'industry-cpu.svg' ),
	'biotech'        => array( __( 'Biotech', 'prms' ), 'industry-database.svg' ),
	'banking'        => array( __( 'Banking', 'prms' ), 'industry-heart-pulse.svg' ),
	'bpo-kpo'        => array( __( 'BPO & KPO', 'prms' ), 'industry-factory.svg' ),
	'engineering'    => array( __( 'Engineering', 'prms' ), 'industry-shopping-cart.svg' ),
	'fmcg'           => array( __( 'FMCG', 'prms' ), 'industry-graduation-cap.svg' ),
	'insurance'      => array( __( 'Insurance', 'prms' ), 'industry-truck.svg' ),
	'infrastructure' => array( __( 'Infrastructure', 'prms' ), 'industry-building.svg' ),
	'it'             => array( __( 'Information Technology', 'prms' ), 'industry-coffee.svg' ),
	'retail'         => array( __( 'Retail Industry', 'prms' ), 'industry-truck.svg' ),
);
?>
<section class="prms-industries" id="industries" aria-labelledby="prms-industries-heading">
	<div class="prms-container prms-industries__inner">
		<header class="prms-services__heading-group">
			<p class="prms-services__eyebrow prms-industries__eyebrow"><?php esc_html_e( 'Sectors We Empower', 'prms' ); ?></p>
			<h2 class="prms-services__heading" id="prms-industries-heading"><?php esc_html_e( 'Recruitment Expertise Across Industries', 'prms' ); ?></h2>
		</header>

		<ul class="prms-industries__list" role="list">
			<?php foreach ( $prms_industries as $prms_industry => list( $prms_label, $prms_icon ) ) : ?>
				<li class="prms-industry<?php echo 'retail' === $prms_industry ? ' prms-industry--full' : ''; ?>">
					<span class="prms-service-icon">
						<img src="<?php echo esc_url( get_theme_file_uri( 'assets/icons/' . $prms_icon ) ); ?>" width="20" height="20" alt="">
					</span>
					<span class="prms-industry__title"><?php echo esc_html( $prms_label ); ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
