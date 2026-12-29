<?php
/**
 * Administrator-only list of newsletter signups.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

function prms_newsletter_admin_menu() {
	add_submenu_page( 'edit.php', __( 'Newsletter Subscribers', 'prms' ), __( 'Newsletter', 'prms' ), 'manage_options', 'prms-newsletter', 'prms_newsletter_admin_screen' );
}
add_action( 'admin_menu', 'prms_newsletter_admin_menu' );

function prms_newsletter_admin_screen() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have access to newsletter subscriptions.', 'prms' ), '', array( 'response' => 403 ) );
	}

	$requested = $_GET['paged'] ?? ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only listing.
	$page = is_string( $requested ) ? max( 1, absint( $requested ) ) : 1;
	$query = new WP_Query( array(
		'post_type'      => 'prms_newsletter',
		'post_status'    => 'private',
		'posts_per_page' => 20,
		'paged'          => $page,
		'orderby'        => array( 'date' => 'DESC', 'ID' => 'DESC' ),
	) );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Newsletter Subscribers', 'prms' ); ?></h1>
		<table class="widefat striped">
			<thead><tr><th scope="col"><?php esc_html_e( 'Email address', 'prms' ); ?></th><th scope="col"><?php esc_html_e( 'Subscribed', 'prms' ); ?></th></tr></thead>
			<tbody>
				<?php foreach ( $query->posts as $entry ) : ?>
					<tr><td><?php echo esc_html( $entry->post_title ); ?></td><td><?php echo esc_html( get_the_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $entry ) ); ?></td></tr>
				<?php endforeach; ?>
				<?php if ( ! $query->posts ) : ?><tr><td colspan="2"><?php esc_html_e( 'No subscriptions found.', 'prms' ); ?></td></tr><?php endif; ?>
			</tbody>
		</table>
		<?php if ( $query->max_num_pages > 1 ) : ?>
			<nav class="tablenav" aria-label="<?php esc_attr_e( 'Newsletter subscriber pages', 'prms' ); ?>">
				<?php echo wp_kses_post( paginate_links( array( 'base' => admin_url( 'edit.php?page=prms-newsletter' ) . '%_%', 'format' => '&paged=%#%', 'current' => $page, 'total' => $query->max_num_pages ) ) ); ?>
			</nav>
		<?php endif; ?>
	</div>
	<?php
}
