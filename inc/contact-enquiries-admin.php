<?php
/**
 * Administrator tools for Contact enquiries.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

function prms_enquiry_admin_menu() {
	add_submenu_page( 'edit.php?post_type=prms_enquiry', __( 'Enquiry Settings', 'prms' ), __( 'Settings', 'prms' ), 'manage_options', 'prms-enquiry-settings', 'prms_enquiry_settings' );
}
add_action( 'admin_menu', 'prms_enquiry_admin_menu' );

function prms_enquiry_register_settings() {
	register_setting( 'prms_enquiry_settings', 'prms_enquiry_email', array(
		'type'              => 'string',
		'sanitize_callback' => 'prms_enquiry_validate_recipient',
	) );
}
add_action( 'admin_init', 'prms_enquiry_register_settings' );

function prms_enquiry_validate_recipient( $value ) {
	$recipients = prms_enquiry_parse_recipients( $value );
	if ( $recipients ) {
		return implode( ', ', $recipients );
	}
	add_settings_error( 'prms_enquiry_email', 'invalid_email', __( 'Enter valid notification email addresses separated by commas. The previous recipients were kept.', 'prms' ) );
	return prms_enquiry_recipient();
}

function prms_enquiry_settings() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have access to enquiry settings.', 'prms' ), '', array( 'response' => 403 ) );
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Contact Enquiry Settings', 'prms' ); ?></h1>
		<?php settings_errors(); ?>
		<form method="post" action="options.php">
			<?php settings_fields( 'prms_enquiry_settings' ); ?>
			<table class="form-table"><tr>
				<th scope="row"><label for="prms-enquiry-email"><?php esc_html_e( 'Notification emails', 'prms' ); ?></label></th>
				<td>
					<input class="regular-text" id="prms-enquiry-email" name="prms_enquiry_email" type="email" multiple required aria-describedby="prms-enquiry-email-help" value="<?php echo esc_attr( prms_enquiry_recipient() ); ?>">
					<p class="description" id="prms-enquiry-email-help"><?php esc_html_e( 'Separate multiple email addresses with commas.', 'prms' ); ?></p>
				</td>
			</tr></table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

function prms_enquiry_columns( $columns ) {
	return array(
		'cb'       => $columns['cb'],
		'title'    => __( 'Name and email', 'prms' ),
		'phone'    => __( 'Phone', 'prms' ),
		'company'  => __( 'Company', 'prms' ),
		'interest' => __( 'Interested in', 'prms' ),
		'date'     => __( 'Submitted', 'prms' ),
	);
}
add_filter( 'manage_prms_enquiry_posts_columns', 'prms_enquiry_columns' );

function prms_enquiry_column( $column, $id ) {
	$data = get_post_meta( $id, '_prms_enquiry', true );
	if ( 'interest' === $column ) {
		echo esc_html( prms_enquiry_interests()[ $data['interest'] ?? '' ] ?? '—' );
	} else {
		echo esc_html( ( $data[ $column ] ?? '' ) ?: '—' );
	}
}
add_action( 'manage_prms_enquiry_posts_custom_column', 'prms_enquiry_column', 10, 2 );

function prms_enquiry_interest_filter( $post_type, $which ) {
	if ( 'prms_enquiry' !== $post_type || 'top' !== $which ) {
		return;
	}
	$current = prms_enquiry_requested_interest();
	?>
	<label class="screen-reader-text" for="prms-interest-filter"><?php esc_html_e( 'Filter by interest', 'prms' ); ?></label>
	<select id="prms-interest-filter" name="prms_interest">
		<option value=""><?php esc_html_e( 'All interests', 'prms' ); ?></option>
		<?php foreach ( prms_enquiry_interests() as $key => $label ) : ?>
			<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $current, $key ); ?>><?php echo esc_html( $label ); ?></option>
		<?php endforeach; ?>
	</select>
	<?php
}
add_action( 'restrict_manage_posts', 'prms_enquiry_interest_filter', 10, 2 );

function prms_enquiry_requested_interest() {
	$value = $_GET['prms_interest'] ?? ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filter.
	return is_string( $value ) ? sanitize_key( wp_unslash( $value ) ) : '';
}

function prms_enquiry_filter_query( $query ) {
	if ( ! is_admin() || ! $query->is_main_query() || 'prms_enquiry' !== $query->get( 'post_type' ) ) {
		return;
	}
	$interest = prms_enquiry_requested_interest();
	if ( isset( prms_enquiry_interests()[ $interest ] ) ) {
		$query->set( 'meta_key', '_prms_enquiry_interest' );
		$query->set( 'meta_value', $interest );
	}
}
add_action( 'pre_get_posts', 'prms_enquiry_filter_query' );

function prms_enquiry_row_actions( $actions, $post ) {
	if ( 'prms_enquiry' === $post->post_type ) {
		unset( $actions['inline hide-if-no-js'] );
		if ( isset( $actions['edit'] ) ) {
			$actions['edit'] = '<a href="' . esc_url( get_edit_post_link( $post->ID, 'raw' ) ) . '">' . esc_html__( 'View submission', 'prms' ) . '</a>';
		}
	}
	return $actions;
}
add_filter( 'post_row_actions', 'prms_enquiry_row_actions', 10, 2 );

function prms_enquiry_bulk_actions( $actions ) {
	unset( $actions['edit'] );
	return $actions;
}
add_filter( 'bulk_actions-edit-prms_enquiry', 'prms_enquiry_bulk_actions' );

function prms_enquiry_meta_boxes() {
	remove_meta_box( 'submitdiv', 'prms_enquiry', 'side' );
	add_meta_box( 'prms-enquiry-details', __( 'Submission details', 'prms' ), 'prms_enquiry_detail', 'prms_enquiry', 'normal', 'high' );
}
add_action( 'add_meta_boxes_prms_enquiry', 'prms_enquiry_meta_boxes' );

function prms_enquiry_detail( $post ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$data = get_post_meta( $post->ID, '_prms_enquiry', true );
	$mail = get_post_meta( $post->ID, '_prms_enquiry_mail', true );
	$rows = array(
		__( 'Full name', 'prms' ) => $data['name'] ?? '',
		__( 'Email', 'prms' ) => $data['email'] ?? '',
		__( 'Phone', 'prms' ) => $data['phone'] ?? '',
		__( 'Company', 'prms' ) => $data['company'] ?? '',
		__( 'Interested in', 'prms' ) => prms_enquiry_interests()[ $data['interest'] ?? '' ] ?? '',
		__( 'Submitted', 'prms' ) => get_the_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $post ),
		__( 'Notification', 'prms' ) => 'accepted' === $mail ? __( 'Accepted by WordPress mail transport', 'prms' ) : __( 'Delivery not confirmed', 'prms' ),
	);
	?>
	<table class="widefat striped"><tbody>
		<?php foreach ( $rows as $label => $value ) : ?>
			<tr><th scope="row"><?php echo esc_html( $label ); ?></th><td><?php echo esc_html( $value ?: '—' ); ?></td></tr>
		<?php endforeach; ?>
	</tbody></table>
	<h3><?php esc_html_e( 'Message', 'prms' ); ?></h3>
	<p><?php echo nl2br( esc_html( $data['message'] ?? '' ) ); ?></p>
	<p><a class="button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=prms_enquiry' ) ); ?>"><?php esc_html_e( 'Back to Submissions', 'prms' ); ?></a>
	<?php $delete = get_delete_post_link( $post->ID ); ?>
	<?php if ( $delete ) : ?><a class="button" href="<?php echo esc_url( $delete ); ?>"><?php esc_html_e( 'Delete submission', 'prms' ); ?></a><?php endif; ?></p>
	<?php
}
