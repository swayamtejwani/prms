<?php
/**
 * Site identity, primary navigation and editor-managed calls to action.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_has_menu  = has_nav_menu( 'primary' );
$prms_links     = prms_get_header_links();
$prms_logo_path = 'assets/images/prms-logo.png';
?>
<header class="prms-header" data-prms-header data-submenu-label="<?php esc_attr_e( 'Toggle submenu for %s', 'prms' ); ?>">
	<div class="prms-container prms-header__inner">
		<div class="prms-header__brand">
			<?php if ( has_custom_logo() ) : ?>
				<?php the_custom_logo(); ?>
			<?php elseif ( is_file( get_theme_file_path( $prms_logo_path ) ) ) : ?>
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>">
					<img src="<?php echo esc_url( get_theme_file_uri( $prms_logo_path ) ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" width="140" height="50">
				</a>
			<?php else : ?>
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></a>
			<?php endif; ?>
		</div>

		<?php if ( $prms_has_menu || $prms_links ) : ?>
			<button class="prms-header__toggle" type="button" aria-label="<?php esc_attr_e( 'Menu', 'prms' ); ?>" aria-controls="prms-header-panel" aria-expanded="false" hidden>
				<span class="prms-header__hamburger" aria-hidden="true"></span>
			</button>

			<div class="prms-header__panel" id="prms-header-panel">
				<?php if ( $prms_has_menu ) : ?>
					<nav class="prms-header__nav" aria-label="<?php esc_attr_e( 'Primary navigation', 'prms' ); ?>">
						<?php
						wp_nav_menu(
							array(
								'theme_location' => 'primary',
								'container'      => false,
								'menu_class'     => 'prms-header__menu',
								'fallback_cb'    => false,
							)
						);
						?>
					</nav>
				<?php endif; ?>

				<?php if ( $prms_links ) : ?>
					<div class="prms-header__actions">
						<?php foreach ( $prms_links as $prms_variant => $prms_link ) : ?>
							<a class="prms-btn prms-btn--<?php echo esc_attr( $prms_variant ); ?>"
								href="<?php echo esc_url( $prms_link['url'] ); ?>"
								<?php if ( '' !== $prms_link['target'] ) : ?>
									target="<?php echo esc_attr( $prms_link['target'] ); ?>"
								<?php endif; ?>
								<?php if ( '_blank' === strtolower( $prms_link['target'] ) ) : ?>
									rel="noopener noreferrer"
								<?php endif; ?>
							><?php echo esc_html( $prms_link['title'] ); ?></a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>
</header>
