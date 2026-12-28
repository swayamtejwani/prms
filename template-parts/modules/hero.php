<?php
/**
 * Shared hero presentation.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

$prms_hero       = $args['hero'];
$prms_heading_tag = 1 === ( $args['heading_level'] ?? 1 ) ? 'h1' : 'h2';
$prms_heading    = trim( (string) $prms_hero['hero_heading'] );
$prms_video_id   = absint( $prms_hero['hero_video'] );
$prms_video      = $prms_video_id && 'video/mp4' === get_post_mime_type( $prms_video_id ) ? wp_get_attachment_url( $prms_video_id ) : '';
$prms_video_file = $prms_video || ( isset( $args['section_id'] ) && empty( $args['video_fallback'] ) ) ? '' : prms_hero_video_asset();
$prms_video      = $prms_video ?: ( $prms_video_file ? get_theme_file_uri( $prms_video_file ) : '' );
$prms_image_id   = absint( $prms_hero['hero_image'] );
$prms_image      = $prms_image_id && wp_attachment_is_image( $prms_image_id ) ? wp_get_attachment_image(
	$prms_image_id,
	'large',
	false,
	array(
		'class'         => 'prms-hero__image',
		'loading'       => isset( $args['priority'] ) && 'high' !== $args['priority'] ? 'lazy' : 'eager',
		'fetchpriority' => $args['priority'] ?? 'high',
		'sizes'         => '(max-width: 480px) calc(100vw - 32px), (max-width: 768px) calc(100vw - 40px), 540px',
	)
) : '';
$prms_fallback   = $prms_image || ( isset( $args['section_id'] ) && empty( $args['image_fallback'] ) ) ? '' : prms_hero_image_asset();
$prms_image_size = $prms_fallback ? wp_getimagesize( get_theme_file_path( $prms_fallback ) ) : false;
$prms_poster     = $prms_image ? wp_get_attachment_image_url( $prms_image_id, 'large' ) : ( $prms_image_size ? get_theme_file_uri( $prms_fallback ) : '' );
$prms_actions    = array();

foreach ( array( 'hero_primary_cta' => 'primary', 'hero_secondary_cta' => 'outline' ) as $prms_field => $prms_variant ) {
	$prms_cta = $prms_hero[ $prms_field ];
	$prms_url = esc_url( $prms_cta['url'] ?? '' );
	$prms_label = trim( $prms_cta['title'] ?? '' );

	if ( $prms_url && $prms_label ) {
		$prms_actions[ $prms_variant ] = array( $prms_url, $prms_label, $prms_cta['target'] ?? '' );
	}
}

if ( '' === $prms_heading && ! isset( $args['section_id'] ) ) {
	$prms_heading = prms_hero_defaults()['hero_heading'];
}
$prms_heading_html = isset( $args['section_id'] )
	? prms_hero_rich_heading( $prms_heading, (string) $prms_hero['hero_heading_highlight'] )
	: prms_hero_heading_markup( $prms_heading, (string) $prms_hero['hero_heading_highlight'] );
?>
<section class="prms-hero"<?php if ( ! empty( $args['section_id'] ) ) : ?> id="<?php echo esc_attr( $args['section_id'] ); ?>"<?php endif; ?> <?php if ( '' !== $prms_heading ) : ?>aria-labelledby="<?php echo esc_attr( $args['heading_id'] ?? 'prms-home-hero-title' ); ?>"<?php endif; ?>>
	<div class="prms-container prms-hero__inner">
		<div class="prms-hero__content">
			<div class="prms-hero__copy">
				<?php if ( $prms_hero['hero_eyebrow'] ) : ?>
					<p class="prms-hero-eyebrow"><?php echo esc_html( $prms_hero['hero_eyebrow'] ); ?></p>
				<?php endif; ?>
				<?php if ( '' !== $prms_heading ) : ?>
					<<?php echo esc_attr( $prms_heading_tag ); ?> id="<?php echo esc_attr( $args['heading_id'] ?? 'prms-home-hero-title' ); ?>" class="prms-hero-heading"><?php echo $prms_heading_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Restricted inline HTML. ?></<?php echo esc_attr( $prms_heading_tag ); ?>>
				<?php endif; ?>
				<?php if ( $prms_hero['hero_description'] ) : ?>
					<p class="prms-hero-description"><?php echo esc_html( $prms_hero['hero_description'] ); ?></p>
				<?php endif; ?>
			</div>

			<?php if ( $prms_actions ) : ?>
				<div class="prms-hero__actions">
					<?php foreach ( $prms_actions as $prms_variant => list( $prms_url, $prms_label, $prms_target ) ) : ?>
						<a class="prms-btn prms-btn--<?php echo esc_attr( $prms_variant ); ?>" href="<?php echo $prms_url; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when collecting actions. ?>"
							<?php if ( $prms_target ) : ?>
								target="<?php echo esc_attr( $prms_target ); ?>"
							<?php endif; ?>
							<?php if ( '_blank' === strtolower( $prms_target ) ) : ?>
								rel="noopener noreferrer"
							<?php endif; ?>
						>
							<?php echo esc_html( $prms_label ); ?>
							<?php if ( 'primary' === $prms_variant ) : ?>
								<img class="prms-btn__icon" src="<?php echo esc_url( get_theme_file_uri( 'assets/icons/hero-arrow-right.svg' ) ); ?>" width="16" height="16" alt="">
							<?php endif; ?>
						</a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<?php if ( $prms_hero['hero_tagline'] ) : ?>
				<p class="prms-hero__tagline">
					<img src="<?php echo esc_url( get_theme_file_uri( 'assets/icons/hero-tagline-line.svg' ) ); ?>" width="60" height="1" alt="">
					<?php echo esc_html( $prms_hero['hero_tagline'] ); ?>
				</p>
			<?php endif; ?>
		</div>

		<?php if ( $prms_video || $prms_image || $prms_image_size ) : ?>
			<div class="prms-hero__media" data-prms-hero-media>
				<?php if ( $prms_image ) : ?>
					<?php echo $prms_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Generated by wp_get_attachment_image(). ?>
				<?php elseif ( $prms_image_size ) : ?>
					<img class="prms-hero__image" src="<?php echo esc_url( get_theme_file_uri( $prms_fallback ) ); ?>" width="<?php echo (int) $prms_image_size[0]; ?>" height="<?php echo (int) $prms_image_size[1]; ?>" alt="" loading="<?php echo isset( $args['priority'] ) && 'high' !== $args['priority'] ? 'lazy' : 'eager'; ?>" fetchpriority="<?php echo esc_attr( $args['priority'] ?? 'high' ); ?>">
				<?php endif; ?>

				<?php if ( $prms_video ) : ?>
					<video id="<?php echo esc_attr( $args['video_id'] ?? 'prms-home-hero-video' ); ?>" class="prms-hero__video" src="<?php echo esc_url( $prms_video ); ?>" width="540" height="480" muted loop playsinline preload="metadata" aria-hidden="true"
						<?php if ( $prms_poster ) : ?>
							poster="<?php echo esc_url( $prms_poster ); ?>"
						<?php endif; ?>
					></video>
					<button class="prms-hero__video-toggle" type="button" aria-controls="<?php echo esc_attr( $args['video_id'] ?? 'prms-home-hero-video' ); ?>"
						aria-label="<?php esc_attr_e( 'Play video', 'prms' ); ?>"
						data-play-label="<?php esc_attr_e( 'Play video', 'prms' ); ?>"
						data-pause-label="<?php esc_attr_e( 'Pause video', 'prms' ); ?>" hidden>
						<svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false" data-prms-hero-play>
							<path d="M8 5v14l11-7z"/>
						</svg>
						<svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false" data-prms-hero-pause hidden>
							<path d="M7 5h4v14H7zm6 0h4v14h-4z"/>
						</svg>
					</button>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>
</section>
