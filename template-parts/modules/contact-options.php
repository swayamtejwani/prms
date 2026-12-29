<?php
/**
 * Contact audience cards.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;
?>
<section id="<?php echo esc_attr( $args['section_id'] ); ?>" class="prms-editorial prms-contact-options" aria-labelledby="<?php echo esc_attr( $args['heading_id'] ); ?>">
	<div class="prms-container">
		<h2 id="<?php echo esc_attr( $args['heading_id'] ); ?>" class="screen-reader-text"><?php echo esc_html( $args['heading'] ?: __( 'Contact options', 'prms' ) ); ?></h2>
		<ul class="prms-contact-options__cards" role="list">
			<?php foreach ( $args['cards'] as $prms_card ) : ?>
				<li class="prms-contact-options__card">
					<div class="prms-contact-options__top">
						<?php $prms_icon = prms_builder_icon_url( absint( $prms_card['icon_image'] ?? 0 ) ); ?>
						<?php if ( $prms_icon ) : ?>
							<span class="prms-contact-icon"><img src="<?php echo esc_url( $prms_icon ); ?>" width="20" height="20" alt=""></span>
						<?php endif; ?>
						<span><?php echo esc_html( $prms_card['eyebrow'] ?? '' ); ?></span>
					</div>
					<h3><?php echo esc_html( $prms_card['title'] ); ?></h3>
					<p><?php echo esc_html( $prms_card['description'] ?? '' ); ?></p>
					<?php $prms_link = prms_builder_link( $prms_card['link'] ?? null ); ?>
					<?php if ( $prms_link ) : ?>
						<a class="prms-btn prms-btn--outline" href="<?php echo esc_url( $prms_link['url'] ); ?>" <?php if ( '_blank' === $prms_link['target'] ) : ?>target="_blank" rel="noopener noreferrer"<?php endif; ?>><?php echo esc_html( $prms_link['title'] ); ?></a>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
