<?php
/**
 * Static homepage recruitment process.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_steps = array(
	array( __( 'Understand', 'prms' ), __( 'Understand your role, business and hiring requirements.', 'prms' ) ),
	array( __( 'Source', 'prms' ), __( 'Identify relevant talent through our recruitment network.', 'prms' ) ),
	array( __( 'Evaluate', 'prms' ), __( 'Screen candidates against skills, experience and requirements.', 'prms' ) ),
	array( __( 'Connect', 'prms' ), __( 'Present the right candidates and support the hiring process.', 'prms' ) ),
);
?>
<section class="prms-process" id="recruitment-process" aria-labelledby="prms-process-heading">
	<div class="prms-container prms-process__inner">
		<header class="prms-services__heading-group">
			<p class="prms-services__eyebrow prms-process__eyebrow"><?php esc_html_e( 'The Methodology', 'prms' ); ?></p>
			<h2 class="prms-services__heading" id="prms-process-heading"><?php esc_html_e( 'Our Recruitment Process', 'prms' ); ?></h2>
		</header>

		<ol class="prms-process__steps" role="list">
			<?php foreach ( $prms_steps as $prms_index => list( $prms_title, $prms_description ) ) : ?>
				<li class="prms-process__step">
					<div class="prms-process__sequence" aria-hidden="true"><?php echo esc_html( sprintf( '%02d', $prms_index + 1 ) ); ?></div>
					<div class="prms-process__copy">
						<h3 class="prms-process__title"><?php echo esc_html( $prms_title ); ?></h3>
						<p class="prms-process__description"><?php echo esc_html( $prms_description ); ?></p>
					</div>
				</li>
			<?php endforeach; ?>
		</ol>
	</div>
</section>
