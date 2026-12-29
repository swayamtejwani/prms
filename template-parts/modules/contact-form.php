<?php
/**
 * Contact enquiry form.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

if ( ! $args['instance_id'] ) {
	return;
}
$prms_messages = array(
	'sent'        => __( 'Thank you. Your enquiry has been received.', 'prms' ),
	'invalid'     => __( 'Check your name, email, phone number, interest and message, then try again.', 'prms' ),
	'wait'        => __( 'Please wait a minute before sending another enquiry.', 'prms' ),
	'unavailable' => __( 'Your enquiry could not be saved. Please try again.', 'prms' ),
);
$prms_status = '';
if ( isset( $_GET['prms_form'], $_GET['prms_enquiry'] ) && $args['instance_id'] === $_GET['prms_form'] && is_string( $_GET['prms_enquiry'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only public feedback.
	$prms_status = sanitize_key( wp_unslash( $_GET['prms_enquiry'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only public feedback.
}
$prms_fields = array(
	'name'    => array( __( 'Full Name', 'prms' ), 'text', 'name', __( 'Enter your full name', 'prms' ), 120, true ),
	'email'   => array( __( 'Email Address', 'prms' ), 'email', 'email', 'your.name@company.com', 254, true ),
	'phone'   => array( __( 'Phone Number', 'prms' ), 'tel', 'tel', '+91 00000 00000', 32, false ),
	'company' => array( __( 'Company Name', 'prms' ), 'text', 'organization', __( 'Enter your company name', 'prms' ), 120, false ),
);
?>
<section id="<?php echo esc_attr( $args['section_id'] ); ?>" class="prms-editorial prms-contact-form-section" aria-labelledby="<?php echo esc_attr( $args['heading_id'] ); ?>">
	<div class="prms-container">
		<header class="prms-editorial__header">
			<?php if ( $args['eyebrow'] ) : ?><p class="prms-editorial__eyebrow"><?php echo esc_html( $args['eyebrow'] ); ?></p><?php endif; ?>
			<h2 id="<?php echo esc_attr( $args['heading_id'] ); ?>" class="prms-editorial__heading"><?php echo esc_html( $args['heading'] ); ?></h2>
			<?php if ( $args['description'] ) : ?><p class="prms-editorial__description"><?php echo esc_html( $args['description'] ); ?></p><?php endif; ?>
		</header>
		<form class="prms-contact-form" data-prms-enquiry action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" data-phone-error="<?php esc_attr_e( 'Enter a phone number with 7 to 15 digits. You can include a leading plus sign, spaces, parentheses, periods or hyphens.', 'prms' ); ?>" data-required-error="<?php esc_attr_e( 'Please fill in this field.', 'prms' ); ?>">
			<input type="hidden" name="action" value="prms_enquiry">
			<input type="hidden" name="prms_page" value="<?php echo esc_attr( $args['page_id'] ); ?>">
			<input type="hidden" name="prms_instance" value="<?php echo esc_attr( $args['instance_id'] ); ?>">
			<input type="hidden" name="prms_nonce" value="<?php echo esc_attr( wp_create_nonce( 'prms_enquiry_' . $args['page_id'] . '_' . $args['instance_id'] ) ); ?>">
			<div hidden><label><?php esc_html_e( 'Leave this field empty', 'prms' ); ?><input name="prms_website" tabindex="-1" autocomplete="off"></label></div>
			<?php if ( isset( $prms_messages[ $prms_status ] ) ) : ?>
				<p class="prms-contact-form__notice" role="<?php echo 'sent' === $prms_status ? 'status' : 'alert'; ?>"><?php echo esc_html( $prms_messages[ $prms_status ] ); ?></p>
			<?php endif; ?>
			<?php foreach ( $prms_fields as $prms_key => list( $prms_label, $prms_type, $prms_auto, $prms_placeholder, $prms_max, $prms_required ) ) : ?>
				<label class="prms-contact-form__field">
					<span><?php echo esc_html( $prms_label ); ?><?php if ( $prms_required ) : ?> <span aria-hidden="true">*</span><?php endif; ?></span>
					<input name="<?php echo esc_attr( 'prms_' . $prms_key ); ?>" type="<?php echo esc_attr( $prms_type ); ?>" autocomplete="<?php echo esc_attr( $prms_auto ); ?>" placeholder="<?php echo esc_attr( $prms_placeholder ); ?>" maxlength="<?php echo esc_attr( $prms_max ); ?>" <?php echo $prms_required ? 'required' : ''; ?>>
				</label>
			<?php endforeach; ?>
			<label class="prms-contact-form__field prms-contact-form__wide">
				<span><?php esc_html_e( 'Interested In', 'prms' ); ?> <span aria-hidden="true">*</span></span>
				<select name="prms_interest" required>
					<option value=""><?php esc_html_e( 'Select an interest', 'prms' ); ?></option>
					<?php foreach ( prms_enquiry_interests() as $prms_value => $prms_label ) : ?>
						<option value="<?php echo esc_attr( $prms_value ); ?>"><?php echo esc_html( $prms_label ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label class="prms-contact-form__field prms-contact-form__wide">
				<span><?php esc_html_e( 'Message', 'prms' ); ?> <span aria-hidden="true">*</span></span>
				<textarea name="prms_message" required maxlength="4000" placeholder="<?php esc_attr_e( 'Describe your requirements or questions in detail…', 'prms' ); ?>"></textarea>
			</label>
			<?php if ( $args['privacy'] ) : ?>
				<p class="prms-contact-form__wide"><a href="<?php echo esc_url( $args['privacy']['url'] ); ?>"><?php echo esc_html( $args['privacy']['title'] ); ?></a></p>
			<?php endif; ?>
			<button class="prms-btn prms-btn--primary prms-contact-form__wide" type="submit">
				<?php echo esc_html( $args['submit_label'] ); ?>
				<img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/contact/arrow.svg' ) ); ?>" width="16" height="16" alt="">
			</button>
		</form>
	</div>
</section>
