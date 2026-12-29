<?php
/**
 * Centered introductory hero.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_heading_tag = 1 === $args['heading_level'] ? 'h1' : 'h2';
?>
<section id="<?php echo esc_attr( $args['section_id'] ); ?>" class="prms-editorial prms-centered-intro" aria-labelledby="<?php echo esc_attr( $args['heading_id'] ); ?>">
	<div class="prms-container">
		<header class="prms-editorial__header">
			<?php if ( $args['eyebrow'] ) : ?>
				<p class="prms-editorial__eyebrow"><?php echo esc_html( $args['eyebrow'] ); ?></p>
			<?php endif; ?>
			<<?php echo esc_attr( $prms_heading_tag ); ?> id="<?php echo esc_attr( $args['heading_id'] ); ?>" class="prms-editorial__heading"><?php echo prms_hero_rich_heading( $args['heading'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Restricted inline HTML. ?></<?php echo esc_attr( $prms_heading_tag ); ?>>
			<?php if ( $args['description'] ) : ?>
				<p class="prms-editorial__description"><?php echo esc_html( $args['description'] ); ?></p>
			<?php endif; ?>
		</header>
	</div>
</section>
