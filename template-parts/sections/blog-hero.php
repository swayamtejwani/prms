<?php
/**
 * Static Blog banner.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="prms-editorial prms-editorial-split prms-editorial-split--hero prms-blog-hero" aria-labelledby="prms-blog-title">
	<div class="prms-container prms-editorial-split__inner">
		<div class="prms-editorial-split__copy">
			<p class="prms-editorial__eyebrow"><?php esc_html_e( 'PRMS Insights', 'prms' ); ?></p>
			<h1 id="prms-blog-title" class="prms-editorial__heading"><?php esc_html_e( 'Insights for Better People & Better Businesses', 'prms' ); ?></h1>
			<p class="prms-editorial__description"><?php esc_html_e( 'Explore perspectives on recruitment, talent management, workforce strategy and the future of work.', 'prms' ); ?></p>
		</div>
		<div class="prms-editorial-split__media">
			<img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/blog/hero.png' ) ); ?>" width="540" height="380" alt="" fetchpriority="high">
		</div>
	</div>
</section>
