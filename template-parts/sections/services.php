<?php
/**
 * Dynamic Services cards on the static homepage.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_home = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
$prms_text = prms_services_defaults();
$prms_rows = null;
if ( $prms_home && function_exists( 'get_field' ) ) {
	foreach ( array_keys( $prms_text ) as $prms_field ) {
		if ( metadata_exists( 'post', $prms_home, $prms_field ) ) {
			$prms_value                = get_field( $prms_field, $prms_home );
			$prms_text[ $prms_field ] = is_string( $prms_value ) ? trim( $prms_value ) : '';
		}
	}
	if ( metadata_exists( 'post', $prms_home, 'services_items' ) || metadata_exists( 'post', $prms_home, '_prms_services_initialized' ) ) {
		$prms_rows = get_field( 'services_items', $prms_home ) ?: array();
	}
}

$prms_icons = array(
	'search'      => 'assets/icons/service-search.svg',
	'shield'      => 'assets/icons/service-shield.svg',
	'file-text'   => 'assets/icons/service-file-text.svg',
	'credit-card' => 'assets/icons/service-credit-card.svg',
	'briefcase'   => 'assets/icons/service-briefcase.svg',
	'award'       => 'assets/icons/service-award.svg',
);

$prms_cards = array();
foreach ( (array) ( $prms_rows ?? prms_service_defaults() ) as $prms_row ) {
	$prms_key         = $prms_row['icon'] ?? '';
	$prms_title       = is_string( $prms_row['title'] ?? null ) ? trim( $prms_row['title'] ) : '';
	$prms_description = is_string( $prms_row['description'] ?? null ) ? trim( $prms_row['description'] ) : '';
	if ( ! is_string( $prms_key ) || ! isset( $prms_icons[ $prms_key ] ) || '' === $prms_title || '' === $prms_description ) {
		continue;
	}

	$prms_popup      = is_string( $prms_row['popup_content'] ?? null ) ? wp_kses_post( $prms_row['popup_content'] ) : '';
	$prms_popup_text = html_entity_decode( wp_strip_all_tags( $prms_popup ), ENT_QUOTES, 'UTF-8' );
	$prms_cards[] = array(
		'icon'        => $prms_icons[ $prms_key ],
		'title'       => $prms_title,
		'description' => $prms_description,
		'popup'       => preg_match( '/[^\s\p{Z}]/u', $prms_popup_text ) ? $prms_popup : '',
		'label'       => $prms_text['services_cta_label'],
		'number'      => count( $prms_cards ) + 1,
	);
}

if ( ! $prms_cards ) {
	return;
}
?>
<section id="services" class="prms-services" <?php if ( $prms_text['services_heading'] ) : ?>aria-labelledby="prms-services-heading"<?php else : ?>aria-label="<?php esc_attr_e( 'Services', 'prms' ); ?>"<?php endif; ?>>
	<div class="prms-container prms-services__inner">
		<?php if ( $prms_text['services_eyebrow'] || $prms_text['services_heading'] ) : ?>
			<header class="prms-services__heading-group">
				<?php if ( $prms_text['services_eyebrow'] ) : ?>
					<p class="prms-services__eyebrow"><?php echo esc_html( $prms_text['services_eyebrow'] ); ?></p>
				<?php endif; ?>
				<?php if ( $prms_text['services_heading'] ) : ?>
					<h2 id="prms-services-heading" class="prms-services__heading"><?php echo esc_html( $prms_text['services_heading'] ); ?></h2>
				<?php endif; ?>
			</header>
		<?php endif; ?>
		<div class="prms-services__cards">
			<?php foreach ( $prms_cards as $prms_card ) : ?>
				<?php get_template_part( 'template-parts/components/service-card', null, $prms_card ); ?>
			<?php endforeach; ?>
		</div>
	</div>
	<?php get_template_part( 'template-parts/components/service-modal' ); ?>
</section>
