<?php
/**
 * Static homepage statistics.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_stats = array(
	array( 12, '+', __( 'Years of Experience', 'prms' ) ),
	array( 1500, '+', __( 'Candidates Recruited', 'prms' ) ),
	array( 50, '+', __( 'Clients', 'prms' ) ),
	array( 30, '+', __( 'Current Job Openings', 'prms' ) ),
);
?>
<section class="prms-stats" id="stats" aria-label="<?php esc_attr_e( 'PRMS statistics', 'prms' ); ?>">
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
