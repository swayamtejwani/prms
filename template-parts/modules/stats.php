<?php
/**
 * Shared stats presentation.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_stats = $args['stats'];
?>
<section class="prms-stats" id="<?php echo esc_attr( $args['section_id'] ?? 'stats' ); ?>" aria-label="<?php echo esc_attr( $args['accessible_label'] ?? __( 'PRMS statistics', 'prms' ) ); ?>"<?php if ( $args['animate'] ?? true ) : ?> data-prms-stats<?php endif; ?>>
	<ul class="prms-container prms-stats__list" role="list">
		<?php foreach ( $prms_stats as list( $prms_value, $prms_suffix, $prms_label ) ) : ?>
			<?php $prms_total = $prms_value . $prms_suffix; ?>
			<li class="prms-stats__item">
				<span class="screen-reader-text"><?php echo esc_html( $prms_total ); ?></span>
				<span class="prms-stats__number" aria-hidden="true">
					<span class="prms-stats__reserve"><?php echo esc_html( $prms_total ); ?></span>
					<span class="prms-stats__display"><span data-prms-counter="<?php echo esc_attr( $prms_value ); ?>"><?php echo esc_html( $prms_value ); ?></span><?php echo esc_html( $prms_suffix ); ?></span>
				</span>
				<span class="prms-stats__label"><?php echo esc_html( $prms_label ); ?></span>
			</li>
		<?php endforeach; ?>
	</ul>
</section>
