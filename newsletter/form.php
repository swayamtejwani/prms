<?php
/**
 * Newsletter signup in the Blog layout.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_status = $_GET['newsletter'] ?? ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only feedback after submission.
$prms_messages = array(
	'subscribed' => __( 'Thank you for subscribing.', 'prms' ),
	'invalid'    => __( 'Enter a valid email address and try again.', 'prms' ),
	'expired'    => __( 'The form expired. Please try again.', 'prms' ),
	'error'      => __( 'We could not save your subscription. Please try again.', 'prms' ),
);
?>
<section id="newsletter" class="prms-blog-newsletter" aria-labelledby="prms-blog-newsletter-title">
	<div class="prms-container">
		<h2 id="prms-blog-newsletter-title" class="prms-editorial__heading"><?php esc_html_e( 'Stay Ahead of the Workforce', 'prms' ); ?></h2>
		<p><?php esc_html_e( 'Subscribe to our newsletter to receive weekly insights, career guidance, and HR industry updates directly in your inbox.', 'prms' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="prms_newsletter_subscribe">
			<?php wp_nonce_field( 'prms_newsletter', 'newsletter_nonce', false ); ?>
			<div hidden><label><?php esc_html_e( 'Leave this field blank', 'prms' ); ?><input name="newsletter_website" tabindex="-1" autocomplete="off"></label></div>
			<label for="prms-newsletter-email" class="screen-reader-text"><?php esc_html_e( 'Email address', 'prms' ); ?></label>
			<input id="prms-newsletter-email" type="email" name="email" required maxlength="254" autocomplete="email" placeholder="<?php esc_attr_e( 'Enter your work email address', 'prms' ); ?>">
			<button class="prms-btn prms-btn--primary" type="submit"><?php esc_html_e( 'Subscribe', 'prms' ); ?></button>
		</form>
		<?php if ( is_string( $prms_status ) && isset( $prms_messages[ $prms_status ] ) ) : ?>
			<p role="status" class="prms-blog-newsletter__status"><?php echo esc_html( $prms_messages[ $prms_status ] ); ?></p>
		<?php endif; ?>
	</div>
</section>
