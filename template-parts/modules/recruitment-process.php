<?php
/**
 * Shared recruitment-process presentation.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_steps = $args['steps'];
$prms_connected = ! empty( $args['connected'] );
?>
<section class="prms-process<?php if ( ! empty( $args['editorial'] ) ) : ?> prms-process--editorial<?php endif; ?><?php if ( $prms_connected ) : ?> prms-process--connected<?php endif; ?>" id="<?php echo esc_attr( $args['section_id'] ?? 'recruitment-process' ); ?>" <?php if ( ! isset( $args['heading'] ) || '' !== $args['heading'] ) : ?>aria-labelledby="<?php echo esc_attr( $args['heading_id'] ?? 'prms-process-heading' ); ?>"<?php endif; ?>>
	<div class="prms-container prms-process__inner">
		<?php if ( ! isset( $args['heading'] ) || $args['heading'] || ! empty( $args['eyebrow'] ) || ! empty( $args['description'] ) ) : ?>
		<header class="prms-services__heading-group">
			<?php if ( ! isset( $args['eyebrow'] ) || '' !== $args['eyebrow'] ) : ?><p class="prms-services__eyebrow prms-process__eyebrow"><?php echo esc_html( $args['eyebrow'] ?? __( 'The Methodology', 'prms' ) ); ?></p><?php endif; ?>
			<?php if ( ! isset( $args['heading'] ) || '' !== $args['heading'] ) : ?><h2 class="prms-services__heading" id="<?php echo esc_attr( $args['heading_id'] ?? 'prms-process-heading' ); ?>"><?php echo esc_html( $args['heading'] ?? __( 'Our Recruitment Process', 'prms' ) ); ?></h2><?php endif; ?>
			<?php if ( ! empty( $args['description'] ) ) : ?><p><?php echo esc_html( $args['description'] ); ?></p><?php endif; ?>
		</header>
		<?php endif; ?>

		<ol class="prms-process__steps" role="list">
			<?php foreach ( $prms_steps as $prms_index => list( $prms_title, $prms_description ) ) : ?>
				<li class="prms-process__step">
					<div class="prms-process__sequence" aria-hidden="true"><?php echo esc_html( sprintf( '%02d', $prms_index + 1 ) ); ?><?php if ( $prms_connected && $prms_index < count( $prms_steps ) - 1 ) : ?><span class="prms-process__connector"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/digital-marketing/process-chevron.svg' ) ); ?>" alt=""></span><?php endif; ?></div>
					<div class="prms-process__copy">
						<h3 class="prms-process__title"><?php echo esc_html( $prms_title ); ?></h3>
						<p class="prms-process__description"><?php echo esc_html( $prms_description ); ?></p>
					</div>
				</li>
			<?php endforeach; ?>
		</ol>
	</div>
</section>
