<?php
/**
 * Split editorial CTA and consultation form.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_page = $args['page_id'];
$prms_instance = $args['instance_id'];
$prms_form_title = $args['heading_id'] . '-form';
$prms_status = '';
if ( isset( $_GET['prms_form'], $_GET['prms_consultation'] ) && is_string( $_GET['prms_form'] ) && is_string( $_GET['prms_consultation'] )
	&& $prms_instance === sanitize_key( wp_unslash( $_GET['prms_form'] ) ) ) {
	$prms_status = sanitize_key( wp_unslash( $_GET['prms_consultation'] ) );
}
$prms_fields = array(
	'name'    => array( __( 'Full Name', 'prms' ), __( 'Enter your name', 'prms' ), 'text', 'name', 120, true ),
	'email'   => array( __( 'Email Address', 'prms' ), 'you@company.com', 'email', 'email', 254, true ),
	'phone'   => array( __( 'Phone', 'prms' ), __( 'Phone Number', 'prms' ), 'tel', 'tel', 50, false ),
	'company' => array( __( 'Company', 'prms' ), __( 'Company Name', 'prms' ), 'text', 'organization', 120, false ),
);
?>
<section id="<?php echo esc_attr( $args['section_id'] ); ?>" class="prms-editorial prms-consultation" aria-labelledby="<?php echo esc_attr( $args['heading_id'] ); ?>">
	<div class="prms-container prms-consultation__inner">
		<div class="prms-consultation__intro">
			<?php if ( $args['eyebrow'] ) : ?><p class="prms-editorial__eyebrow"><?php echo esc_html( $args['eyebrow'] ); ?></p><?php endif; ?>
			<h2 id="<?php echo esc_attr( $args['heading_id'] ); ?>" class="prms-editorial__heading"><?php echo esc_html( $args['heading'] ); ?></h2>
			<?php if ( $args['description'] ) : ?><p class="prms-editorial__description"><?php echo esc_html( $args['description'] ); ?></p><?php endif; ?>
			<?php get_template_part( 'template-parts/components/editorial-actions', null, $args ); ?>
		</div>
		<form class="prms-consultation__form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" aria-labelledby="<?php echo esc_attr( $prms_form_title ); ?>">
			<h3 id="<?php echo esc_attr( $prms_form_title ); ?>"><?php echo esc_html( $args['form_heading'] ); ?></h3>
			<?php if ( 'sent' === $prms_status ) : ?>
				<p role="status"><?php esc_html_e( 'Thank you. Your consultation request has been sent.', 'prms' ); ?></p>
			<?php elseif ( in_array( $prms_status, array( 'invalid', 'unavailable' ), true ) ) : ?>
				<p role="alert"><?php echo 'invalid' === $prms_status ? esc_html__( 'Enter a name, valid email address and message, then try again.', 'prms' ) : esc_html__( 'Your message could not be sent. Try again shortly or use the Contact page.', 'prms' ); ?></p>
			<?php endif; ?>
			<input type="hidden" name="action" value="prms_consultation">
			<input type="hidden" name="prms_page" value="<?php echo esc_attr( $prms_page ); ?>">
			<input type="hidden" name="prms_instance" value="<?php echo esc_attr( $prms_instance ); ?>">
			<?php wp_nonce_field( 'prms_consultation_' . $prms_page . '_' . $prms_instance, 'prms_nonce', false ); ?>
			<div hidden><label><?php esc_html_e( 'Leave this field empty', 'prms' ); ?> <input name="prms_website" type="text" tabindex="-1" autocomplete="off"></label></div>
			<div class="prms-consultation__fields">
				<?php foreach ( $prms_fields as $prms_name => list( $prms_label, $prms_placeholder, $prms_type, $prms_autocomplete, $prms_max, $prms_required ) ) : ?>
					<label class="prms-consultation__field<?php if ( in_array( $prms_name, array( 'phone', 'company' ), true ) ) : ?> prms-consultation__field--half<?php endif; ?>">
						<span><?php echo esc_html( $prms_label ); ?></span>
						<input name="prms_<?php echo esc_attr( $prms_name ); ?>" type="<?php echo esc_attr( $prms_type ); ?>" placeholder="<?php echo esc_attr( $prms_placeholder ); ?>" autocomplete="<?php echo esc_attr( $prms_autocomplete ); ?>" maxlength="<?php echo esc_attr( $prms_max ); ?>" <?php if ( $prms_required ) : ?>required<?php endif; ?>>
					</label>
				<?php endforeach; ?>
				<label class="prms-consultation__field">
					<span><?php esc_html_e( 'Message', 'prms' ); ?></span>
					<textarea name="prms_message" rows="4" maxlength="4000" placeholder="<?php esc_attr_e( 'Tell us about your brand goals…', 'prms' ); ?>" required></textarea>
				</label>
			</div>
			<?php if ( $args['privacy'] ) : ?><a href="<?php echo esc_url( $args['privacy']['url'] ); ?>"><?php echo esc_html( $args['privacy']['title'] ); ?></a><?php endif; ?>
			<button type="submit" class="prms-btn prms-btn--primary"><?php echo esc_html( $args['submit_label'] ); ?></button>
		</form>
	</div>
</section>
