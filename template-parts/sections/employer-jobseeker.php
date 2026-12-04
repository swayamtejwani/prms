<?php
/**
 * Homepage employer and jobseeker section.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_home_id = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
$prms_panels  = array();

foreach ( prms_audience_defaults() as $prms_name => $prms_defaults ) {
	if ( function_exists( 'get_field' ) && prms_audience_is_configured( $prms_home_id, $prms_name ) ) {
		$prms_values = get_field( $prms_name, $prms_home_id );
	} else {
		$prms_page   = get_page_by_path( $prms_defaults['cta_page'], OBJECT, array( 'page' ) );
		$prms_values = prms_audience_initial_values( $prms_defaults, $prms_page && 'publish' === $prms_page->post_status ? (int) $prms_page->ID : 0 );
	}

	$prms_panel = array(
		'eyebrow'     => trim( $prms_values['eyebrow'] ?? '' ),
		'heading'     => trim( $prms_values['heading'] ?? '' ),
		'description' => trim( $prms_values['description'] ?? '' ),
	);
	$prms_link  = $prms_values['cta'] ?? array();
	$prms_url   = esc_url( $prms_link['url'] ?? '' );
	$prms_label = trim( $prms_link['title'] ?? '' );

	if ( '' !== $prms_url && '' !== $prms_label ) {
		$prms_panel['cta'] = array(
			'url'    => $prms_url,
			'title'  => $prms_label,
			'target' => $prms_link['target'] ?? '',
		);
	}

	if ( array_filter( $prms_panel ) ) {
		$prms_panels[ $prms_name ] = $prms_panel;
	}
}

if ( ! $prms_panels ) {
	return;
}

$prms_arrow = 'assets/icons/hero-arrow-right.svg';
?>
<section class="prms-audience" aria-label="<?php esc_attr_e( 'For Employers and Job Seekers', 'prms' ); ?>">
	<?php foreach ( $prms_panels as $prms_name => $prms_panel ) : ?>
		<?php $prms_employer = 'employers' === $prms_name; ?>
		<div class="prms-audience__panel prms-audience__panel--<?php echo esc_attr( $prms_name ); ?>">
			<div class="prms-audience__content">
				<?php if ( $prms_panel['eyebrow'] || $prms_panel['heading'] || $prms_panel['description'] ) : ?>
					<div class="prms-audience__copy">
						<?php if ( $prms_panel['eyebrow'] ) : ?>
							<p class="prms-audience__eyebrow"><?php echo esc_html( $prms_panel['eyebrow'] ); ?></p>
						<?php endif; ?>
						<?php if ( $prms_panel['heading'] ) : ?>
							<h2 class="prms-audience__heading"><?php echo esc_html( $prms_panel['heading'] ); ?></h2>
						<?php endif; ?>
						<?php if ( $prms_panel['description'] ) : ?>
							<p class="prms-audience__description"><?php echo esc_html( $prms_panel['description'] ); ?></p>
						<?php endif; ?>
					</div>
				<?php endif; ?>

				<?php if ( isset( $prms_panel['cta'] ) ) : ?>
					<?php $prms_cta = $prms_panel['cta']; ?>
					<a class="prms-btn prms-btn--<?php echo $prms_employer ? 'primary' : 'outline'; ?> prms-audience__cta" href="<?php echo esc_url( $prms_cta['url'] ); ?>"
						<?php if ( $prms_cta['target'] ) : ?>
							target="<?php echo esc_attr( $prms_cta['target'] ); ?>"
						<?php endif; ?>
						<?php if ( '_blank' === strtolower( $prms_cta['target'] ) ) : ?>
							rel="noopener noreferrer"
						<?php endif; ?>
					>
						<?php echo esc_html( $prms_cta['title'] ); ?>
						<?php if ( $prms_employer ) : ?>
							<img src="<?php echo esc_url( get_theme_file_uri( $prms_arrow ) ); ?>" width="16" height="16" alt="">
						<?php endif; ?>
					</a>
				<?php endif; ?>
			</div>
		</div>
	<?php endforeach; ?>
</section>
