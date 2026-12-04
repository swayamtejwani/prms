<?php
/**
 * Homepage trust statistics.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_home_id = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
if ( ! $prms_home_id || ! function_exists( 'get_field' ) ) {
	return;
}

$prms_rows = get_field( 'trust_items', $prms_home_id );
if ( ! is_array( $prms_rows ) ) {
	return;
}

$prms_icons = array(
	'calendar-check' => 'assets/icons/trust-calendar-check.svg',
	'building'       => 'assets/icons/trust-building.svg',
	'users'          => 'assets/icons/trust-users.svg',
	'map-pin'        => 'assets/icons/trust-map-pin.svg',
);

$prms_items = array();
foreach ( $prms_rows as $prms_row ) {
	$prms_icon  = $prms_row['icon'] ?? null;
	$prms_label = $prms_row['label'] ?? null;

	if ( is_string( $prms_icon ) && isset( $prms_icons[ $prms_icon ] ) && is_string( $prms_label ) && '' !== trim( $prms_label ) ) {
		$prms_items[] = array( $prms_icons[ $prms_icon ], trim( $prms_label ) );
	}
}

if ( ! $prms_items ) {
	return;
}
?>
<section class="prms-trust-strip" aria-label="<?php esc_attr_e( 'PRMS at a glance', 'prms' ); ?>">
	<ul class="prms-container prms-trust-strip__list" role="list">
		<?php foreach ( $prms_items as list( $prms_icon, $prms_label ) ) : ?>
			<li class="prms-trust-strip__item">
				<span class="prms-trust-strip__icon">
					<img src="<?php echo esc_url( get_theme_file_uri( $prms_icon ) ); ?>" alt="" width="18" height="18">
				</span>
				<span><?php echo esc_html( $prms_label ); ?></span>
			</li>
		<?php endforeach; ?>
	</ul>
</section>
