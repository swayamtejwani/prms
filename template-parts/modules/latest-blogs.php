<?php
/**
 * Shared latest-blogs presentation.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_insights = $args['insights'];
if ( ! $prms_insights->posts ) {
	return;
}

?>
<section class="prms-insights" id="<?php echo esc_attr( $args['section_id'] ?? 'insights' ); ?>" <?php if ( ! isset( $args['heading'] ) || '' !== $args['heading'] ) : ?>aria-labelledby="<?php echo esc_attr( $args['heading_id'] ?? 'prms-insights-heading' ); ?>"<?php endif; ?>>
	<div class="prms-container prms-insights__inner">
		<?php if ( ! isset( $args['heading'] ) || $args['heading'] || ! empty( $args['eyebrow'] ) || ! empty( $args['description'] ) ) : ?>
		<header class="prms-services__heading-group">
			<?php if ( ! isset( $args['eyebrow'] ) || '' !== $args['eyebrow'] ) : ?><p class="prms-services__eyebrow prms-insights__eyebrow"><?php echo esc_html( $args['eyebrow'] ?? __( 'Corporate Intelligence', 'prms' ) ); ?></p><?php endif; ?>
			<?php if ( ! isset( $args['heading'] ) || '' !== $args['heading'] ) : ?><h2 class="prms-services__heading" id="<?php echo esc_attr( $args['heading_id'] ?? 'prms-insights-heading' ); ?>"><?php echo esc_html( $args['heading'] ?? __( 'HR & Recruitment Insights', 'prms' ) ); ?></h2><?php endif; ?>
			<?php if ( ! empty( $args['description'] ) ) : ?><p><?php echo esc_html( $args['description'] ); ?></p><?php endif; ?>
		</header>
		<?php endif; ?>

		<div class="prms-insights__cards">
			<?php
			// Pass each result explicitly so the surrounding WordPress loop remains untouched.
			foreach ( $prms_insights->posts as $prms_article ) {
				get_template_part(
					'template-parts/components/blog-card',
					null,
					array(
						'post'  => $prms_article,
						'sizes' => '(max-width: 480px) calc(100vw - 34px), (max-width: 767px) calc(100vw - 42px), (max-width: 1024px) 47vw, (max-width: 1264px) 31vw, 377px',
					)
				);
			}
			?>
		</div>
	</div>
</section>
