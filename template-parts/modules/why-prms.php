<?php
/**
 * Shared why-prms presentation.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_features = $args['features'];
?>
<section class="prms-why" id="<?php echo esc_attr( $args['section_id'] ?? 'why-prms' ); ?>" <?php if ( ! isset( $args['heading'] ) || '' !== $args['heading'] ) : ?>aria-labelledby="<?php echo esc_attr( $args['heading_id'] ?? 'prms-why-heading' ); ?>"<?php endif; ?>>
	<div class="prms-container prms-why__inner">
		<?php if ( ! isset( $args['heading'] ) || $args['heading'] || ! empty( $args['eyebrow'] ) || ! empty( $args['description'] ) ) : ?>
		<header class="prms-services__heading-group">
			<?php if ( ! isset( $args['eyebrow'] ) || '' !== $args['eyebrow'] ) : ?><p class="prms-services__eyebrow"><?php echo esc_html( $args['eyebrow'] ?? __( 'Why Choose Us', 'prms' ) ); ?></p><?php endif; ?>
			<?php if ( ! isset( $args['heading'] ) || '' !== $args['heading'] ) : ?><h2 class="prms-services__heading" id="<?php echo esc_attr( $args['heading_id'] ?? 'prms-why-heading' ); ?>"><?php echo esc_html( $args['heading'] ?? __( 'Why Companies Choose PRMS', 'prms' ) ); ?></h2><?php endif; ?>
			<?php if ( ! empty( $args['description'] ) ) : ?><p><?php echo esc_html( $args['description'] ); ?></p><?php endif; ?>
		</header>
		<?php endif; ?>

		<ul class="prms-why__features" role="list">
			<?php foreach ( $prms_features as $prms_feature ) : ?>
				<?php list( $prms_icon, $prms_title, $prms_description ) = $prms_feature; ?>
				<li class="prms-why__feature">
					<?php if ( ! empty( $prms_feature[3] ) || $prms_icon ) : ?><img src="<?php echo esc_url( ( $prms_feature[3] ?? false ) ?: get_theme_file_uri( 'assets/icons/why-prms-' . $prms_icon . '.svg' ) ); ?>" width="52" height="20" alt=""><?php endif; ?>
					<div class="prms-why__copy">
						<h3 class="prms-why__title"><?php echo esc_html( $prms_title ); ?></h3>
						<p class="prms-why__description"><?php echo esc_html( $prms_description ); ?></p>
					</div>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
