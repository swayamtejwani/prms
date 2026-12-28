<?php
/**
 * Shared industries presentation.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_industries = $args['industries'];
?>
<section class="prms-industries" id="<?php echo esc_attr( $args['section_id'] ?? 'industries' ); ?>" <?php if ( ! isset( $args['heading'] ) || '' !== $args['heading'] ) : ?>aria-labelledby="<?php echo esc_attr( $args['heading_id'] ?? 'prms-industries-heading' ); ?>"<?php endif; ?>>
	<div class="prms-container prms-industries__inner">
		<?php if ( ! isset( $args['heading'] ) || $args['heading'] || ! empty( $args['eyebrow'] ) || ! empty( $args['description'] ) ) : ?>
		<header class="prms-services__heading-group">
			<?php if ( ! isset( $args['eyebrow'] ) || '' !== $args['eyebrow'] ) : ?><p class="prms-services__eyebrow prms-industries__eyebrow"><?php echo esc_html( $args['eyebrow'] ?? __( 'Sectors We Empower', 'prms' ) ); ?></p><?php endif; ?>
			<?php if ( ! isset( $args['heading'] ) || '' !== $args['heading'] ) : ?><h2 class="prms-services__heading" id="<?php echo esc_attr( $args['heading_id'] ?? 'prms-industries-heading' ); ?>"><?php echo esc_html( $args['heading'] ?? __( 'Recruitment Expertise Across Industries', 'prms' ) ); ?></h2><?php endif; ?>
			<?php if ( ! empty( $args['description'] ) ) : ?><p><?php echo esc_html( $args['description'] ); ?></p><?php endif; ?>
		</header>
		<?php endif; ?>

		<ul class="prms-industries__list" role="list">
			<?php foreach ( $prms_industries as $prms_industry ) : ?>
				<?php list( $prms_label, $prms_icon, $prms_full_row ) = $prms_industry; ?>
				<li class="prms-industry<?php echo $prms_full_row ? ' prms-industry--full' : ''; ?>">
					<span class="prms-service-icon">
						<img src="<?php echo esc_url( ( $prms_industry[3] ?? false ) ?: get_theme_file_uri( 'assets/icons/' . $prms_icon ) ); ?>" width="20" height="20" alt="">
					</span>
					<span class="prms-industry__title"><?php echo esc_html( $prms_label ); ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
