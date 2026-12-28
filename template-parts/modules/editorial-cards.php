<?php
/**
 * Editorial feature, value and sector cards.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_numbered = in_array( $args['variant'], array( 'numbered_values', 'numbered_rows' ), true );
$prms_photo    = 'photo_modal' === $args['variant'];
$prms_list = $prms_numbered ? 'ol' : 'ul';
?>
<section id="<?php echo esc_attr( $args['section_id'] ); ?>" class="prms-editorial prms-editorial-cards prms-editorial-cards--<?php echo esc_attr( $args['variant'] ); ?>" <?php if ( $prms_photo ) : ?>data-prms-service-dialog<?php endif; ?> <?php if ( $args['heading'] ) : ?>aria-labelledby="<?php echo esc_attr( $args['heading_id'] ); ?>"<?php endif; ?>>
	<div class="prms-container prms-editorial-cards__inner">
		<?php if ( $args['heading'] || $args['eyebrow'] || $args['description'] ) : ?>
			<header class="prms-editorial__header">
				<?php if ( $args['eyebrow'] ) : ?><p class="prms-editorial__eyebrow"><?php echo esc_html( $args['eyebrow'] ); ?></p><?php endif; ?>
				<?php if ( $args['heading'] ) : ?><h2 id="<?php echo esc_attr( $args['heading_id'] ); ?>" class="prms-editorial__heading"><?php echo esc_html( $args['heading'] ); ?></h2><?php endif; ?>
				<?php if ( $args['description'] ) : ?><p class="prms-editorial__description"><?php echo esc_html( $args['description'] ); ?></p><?php endif; ?>
			</header>
		<?php endif; ?>
		<<?php echo esc_attr( $prms_list ); ?> class="prms-editorial-cards__list" role="list">
			<?php foreach ( $args['cards'] as $prms_index => $prms_card ) : ?>
				<?php
				if ( $prms_photo ) {
					get_template_part( 'template-parts/components/photo-service-card', null, array( 'card' => $prms_card, 'action' => $args['action'], 'dialog_id' => $args['dialog_id'] ) );
					continue;
				}
				$prms_icon = $prms_card['icon'] ?? '';
				$prms_url  = prms_builder_icon_url( absint( $prms_card['icon_image'] ?? 0 ) );
				$prms_file = prms_editorial_icon_path( $args['variant'], $prms_icon );
				?>
				<li class="prms-editorial-cards__card">
					<?php if ( $prms_numbered ) : ?>
						<span aria-hidden="true" class="prms-editorial-cards__number"><?php echo esc_html( sprintf( '%02d', $prms_index + 1 ) ); ?></span>
					<?php elseif ( $prms_url || $prms_file ) : ?>
						<span class="prms-editorial-cards__icon"><img src="<?php echo esc_url( $prms_url ?: get_theme_file_uri( $prms_file ) ); ?>" loading="lazy" alt=""></span>
					<?php endif; ?>
					<div class="prms-editorial-cards__copy">
						<h3><?php echo esc_html( $prms_card['title'] ); ?></h3>
						<?php if ( ! empty( $prms_card['description'] ) ) : ?><p><?php echo esc_html( $prms_card['description'] ); ?></p><?php endif; ?>
					</div>
				</li>
			<?php endforeach; ?>
		</<?php echo esc_attr( $prms_list ); ?>>
	</div>
	<?php if ( $prms_photo ) : ?>
		<?php get_template_part( 'template-parts/components/service-modal', null, $args ); ?>
	<?php endif; ?>
</section>
