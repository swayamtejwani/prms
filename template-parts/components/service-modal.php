<?php
/**
 * Shared service details dialog.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;
?>
<dialog class="prms-service-modal" id="<?php echo esc_attr( $args['dialog_id'] ?? 'prms-service-modal' ); ?>" aria-labelledby="<?php echo esc_attr( $args['dialog_title_id'] ?? 'prms-service-modal-title' ); ?>">
	<div class="prms-service-modal__surface">
		<header class="prms-service-modal__header">
			<div class="prms-service-modal__heading">
				<span class="prms-service-icon" data-service-modal-icon></span>
				<h2 data-service-modal-title id="<?php echo esc_attr( $args['dialog_title_id'] ?? 'prms-service-modal-title' ); ?>"></h2>
			</div>
			<button class="prms-service-modal__close" type="button" aria-label="<?php esc_attr_e( 'Close service details', 'prms' ); ?>" autofocus>
				<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">
					<path d="m6 6 12 12M18 6 6 18"/>
				</svg>
			</button>
		</header>
		<div class="prms-service-modal__body" data-service-modal-body></div>
	</div>
</dialog>
