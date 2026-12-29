<?php
/**
 * Application form for a published job.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_id      = $args['job_id'];
$prms_title   = get_the_title( $prms_id );
$prms_privacy = get_privacy_policy_url();
?>
<aside id="apply" class="prms-job-application" aria-labelledby="prms-job-application-title">
	<h2 id="prms-job-application-title" tabindex="-1"><?php esc_html_e( 'Apply for this Position', 'prms' ); ?></h2>
	<p><?php printf( esc_html__( 'Submit your application directly for the %s role.', 'prms' ), esc_html( $prms_title ) ); ?></p>
	<form method="post" action="<?php echo esc_url( add_query_arg( 'action', 'prms_apply_for_job', admin_url( 'admin-ajax.php' ) ) ); ?>" enctype="multipart/form-data" data-job-application
		data-file-error="<?php esc_attr_e( 'Choose a PDF, DOC or DOCX document of 5 MB or less.', 'prms' ); ?>"
		data-phone-error="<?php esc_attr_e( 'Enter a valid phone number with 7–15 digits.', 'prms' ); ?>"
		data-network-error="<?php esc_attr_e( 'We could not confirm your application. Please try again.', 'prms' ); ?>">
		<input type="hidden" name="job_id" value="<?php echo esc_attr( $prms_id ); ?>">
		<input type="hidden" name="job_title" value="<?php echo esc_attr( $prms_title ); ?>">
		<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'prms_apply_' . $prms_id ) ); ?>">
		<input type="hidden" name="attempt" value="">
		<div hidden><label><?php esc_html_e( 'Leave this field empty', 'prms' ); ?> <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
		<div class="prms-job-application__fields">
			<label><?php esc_html_e( 'Full Name', 'prms' ); ?> <span aria-hidden="true">*</span><input name="full_name" required autocomplete="name" maxlength="120"></label>
			<label><?php esc_html_e( 'Email Address', 'prms' ); ?> <span aria-hidden="true">*</span><input name="email" type="email" required autocomplete="email" maxlength="254"></label>
			<label><?php esc_html_e( 'Phone Number', 'prms' ); ?> <span aria-hidden="true">*</span><input name="phone" type="tel" required autocomplete="tel" maxlength="30"></label>
			<label><?php esc_html_e( 'Résumé / CV', 'prms' ); ?> <span aria-hidden="true">*</span><input name="resume" type="file" required aria-describedby="prms-job-resume-types" accept=".pdf,.doc,.docx"><small id="prms-job-resume-types"><?php esc_html_e( 'PDF, DOC or DOCX. Maximum 5 MB.', 'prms' ); ?></small></label>
			<label class="prms-job-application__wide"><?php esc_html_e( 'Cover Letter (optional)', 'prms' ); ?><textarea name="cover_letter" rows="4" maxlength="5000"></textarea></label>
		</div>
		<label class="prms-job-application__consent">
			<input name="consent" type="checkbox" value="1" required>
			<span>
				<?php esc_html_e( 'I consent to PRMS using my information to process this application.', 'prms' ); ?>
				<?php if ( $prms_privacy ) : ?><a href="<?php echo esc_url( $prms_privacy ); ?>"><?php esc_html_e( 'Privacy policy', 'prms' ); ?></a><?php endif; ?>
			</span>
		</label>
		<button type="submit" class="prms-btn prms-btn--primary" data-job-submit data-loading="<?php esc_attr_e( 'Sending application…', 'prms' ); ?>" disabled><?php esc_html_e( 'Apply', 'prms' ); ?></button>
		<p class="prms-job-application__status" data-job-application-status role="status" tabindex="-1"></p>
		<noscript><p><?php esc_html_e( 'Enable JavaScript to submit an application.', 'prms' ); ?></p></noscript>
	</form>
</aside>
