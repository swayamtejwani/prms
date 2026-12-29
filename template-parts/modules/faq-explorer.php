<?php
/**
 * Editable FAQ search, filters and disclosures.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_search_id = $args['heading_id'] . '-search';
$prms_list_id   = $args['heading_id'] . '-questions';
?>
<section id="<?php echo esc_attr( $args['section_id'] ); ?>" class="prms-faq" data-prms-faq aria-label="<?php esc_attr_e( 'Questions and answers', 'prms' ); ?>">
	<?php if ( $args['show_search'] || $args['categories'] ) : ?>
		<div class="prms-faq__filter" data-faq-filter hidden>
			<div class="prms-container">
				<?php if ( $args['show_search'] ) : ?>
					<div class="prms-faq__search">
						<label class="screen-reader-text" for="<?php echo esc_attr( $prms_search_id ); ?>"><?php esc_html_e( 'Search frequently asked questions', 'prms' ); ?></label>
						<img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/faq/search.svg' ) ); ?>" width="20" height="20" alt="">
						<input id="<?php echo esc_attr( $prms_search_id ); ?>" type="search" aria-controls="<?php echo esc_attr( $prms_list_id ); ?>" placeholder="<?php echo esc_attr( $args['placeholder'] ); ?>">
					</div>
				<?php endif; ?>
				<?php if ( $args['categories'] ) : ?>
					<div class="prms-faq__categories" role="group" aria-label="<?php esc_attr_e( 'Question categories', 'prms' ); ?>">
						<button type="button" data-faq-category="" aria-pressed="true" aria-controls="<?php echo esc_attr( $prms_list_id ); ?>"><?php esc_html_e( 'All', 'prms' ); ?></button>
						<?php foreach ( $args['categories'] as $prms_key => $prms_label ) : ?>
							<button type="button" data-faq-category="<?php echo esc_attr( $prms_key ); ?>" aria-pressed="false" aria-controls="<?php echo esc_attr( $prms_list_id ); ?>"><?php echo esc_html( $prms_label ); ?></button>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
		</div>
	<?php endif; ?>
	<div class="prms-container prms-faq__content">
		<p class="screen-reader-text" role="status" data-faq-status></p>
		<div id="<?php echo esc_attr( $prms_list_id ); ?>" class="prms-faq__list">
			<?php foreach ( $args['questions'] as $prms_index => $prms_item ) : ?>
				<details class="prms-faq__item" name="<?php echo esc_attr( $prms_list_id ); ?>" data-faq-item="<?php echo esc_attr( $prms_item['category'] ); ?>" <?php echo 0 === $prms_index ? 'open' : ''; ?>>
					<summary>
						<span><?php echo esc_html( $prms_item['question'] ); ?></span>
						<img class="prms-faq__plus" src="<?php echo esc_url( get_theme_file_uri( 'assets/images/faq/plus.svg' ) ); ?>" width="20" height="20" alt="">
						<img class="prms-faq__chevron" src="<?php echo esc_url( get_theme_file_uri( 'assets/images/faq/chevron-up.svg' ) ); ?>" width="20" height="20" alt="">
					</summary>
					<div class="prms-faq__answer"><?php echo wp_kses_post( $prms_item['answer'] ); ?></div>
				</details>
			<?php endforeach; ?>
		</div>
		<p data-faq-empty hidden><?php esc_html_e( 'No questions match your search.', 'prms' ); ?></p>
	</div>
</section>
