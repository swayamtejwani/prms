<?php
/**
 * Shared editorial button pair.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

if ( ! $args['primary'] && ! $args['secondary'] ) {
	return;
}
?>
<div class="prms-editorial__actions">
	<?php foreach ( array( 'primary', 'secondary' ) as $prms_action ) : ?>
		<?php
		$prms_link = $args[ $prms_action ];
		if ( ! $prms_link ) {
			continue;
		}
		?>
		<a class="prms-btn prms-btn--<?php echo 'primary' === $prms_action ? 'primary' : 'outline'; ?>" href="<?php echo esc_url( $prms_link['url'] ); ?>"
			<?php if ( $prms_link['target'] ) : ?>target="<?php echo esc_attr( $prms_link['target'] ); ?>"<?php endif; ?>
			<?php if ( '_blank' === strtolower( $prms_link['target'] ) ) : ?>rel="noopener noreferrer"<?php endif; ?>>
			<?php echo esc_html( $prms_link['title'] ); ?>
			<?php if ( 'primary' === $prms_action && empty( $args['hide_action_icon'] ) ) : ?><img src="<?php echo esc_url( get_theme_file_uri( $args['action_icon'] ?? 'assets/images/editorial/arrow-right.svg' ) ); ?>" width="16" height="16" alt=""><?php endif; ?>
		</a>
	<?php endforeach; ?>
</div>
