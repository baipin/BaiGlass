</main>
<?php
if ( is_singular( 'post' ) && ! post_password_required() ) {
	the_post_navigation( array(
		'class' => 'adjacent-strip',
		'prev_text' => baiglass_icon( 'arrow_back' ) . '<span class="adjacent-copy"><span class="adjacent-label">' . esc_html__( 'Previous article', 'baiglass' ) . '</span><strong>%title</strong></span>',
		'next_text' => '<span class="adjacent-copy"><span class="adjacent-label">' . esc_html__( 'Next article', 'baiglass' ) . '</span><strong>%title</strong></span>' . baiglass_icon( 'arrow_forward' ),
	) );
}
?>
<?php
$footer_layout = baiglass_setting( 'footer' );
$footer_alignment = 'center' === $footer_layout ? ' footer-align-' . baiglass_setting( 'footer_alignment' ) : '';
$footer_glass = 'immersive' === baiglass_setting( 'home' ) && baiglass_setting( 'immersive_footer_glass' );
$footer_logo = baiglass_setting( 'footer_logo_style' );
$logo_source = baiglass_setting( 'footer_logo_source' );
$footer_text = baiglass_setting( 'footer_text' );
$logo_label = get_bloginfo( 'name' );
$logo_image = '';
if ( 'site' === $logo_source ) {
	$logo_label = baiglass_setting( 'brand_text' ) ?: $logo_label;
	$logo_image = baiglass_brand_image();
} elseif ( 'image' === $logo_source ) {
	$logo_image = baiglass_setting( 'footer_logo_image' );
} else {
	$logo_label = baiglass_setting( 'footer_logo_text' ) ?: $logo_label;
}
?>
<footer class="site-footer footer-<?php echo esc_attr( $footer_layout ); ?> footer-logo-<?php echo esc_attr( $footer_logo . $footer_alignment ); ?><?php if ( $footer_glass ) { echo ' immersive-footer-glass'; } ?>">
	<div class="wrap footer-inner">
		<?php if ( 'watermark' === $footer_logo ) : ?>
			<div class="footer-watermark" aria-hidden="true">
				<?php if ( $logo_image ) : ?>
					<img src="<?php echo esc_url( $logo_image ); ?>" alt="" loading="<?php echo esc_attr( baiglass_image_loading( 'lazy' ) ); ?>">
				<?php else : ?>
					<span><?php echo esc_html( $logo_label ); ?></span>
				<?php endif; ?>
			</div>
		<?php endif; ?>
		<div class="footer-identity">
			<?php if ( ! in_array( $footer_logo, array( 'watermark', 'hidden' ), true ) ) : ?>
				<div class="site-brand"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">
					<?php if ( $logo_image ) : ?>
						<img src="<?php echo esc_url( $logo_image ); ?>" alt="<?php echo esc_attr( $logo_label ); ?>">
					<?php else : ?>
						<?php echo esc_html( $logo_label ); ?>
					<?php endif; ?>
				</a></div>
			<?php endif; ?>
			<?php if ( $footer_text ) : ?><p class="footer-description"><?php echo esc_html( $footer_text ); ?></p><?php endif; ?>
		</div>
		<?php $footer_content = baiglass_setting( 'footer_content' ); ?>
		<div class="<?php echo $footer_content ? 'footer-custom' : 'footer-links'; ?>">
			<?php if ( $footer_content ) : ?>
				<?php echo baiglass_footer_markup( $footer_content ); ?>
			<?php else : ?>
				<?php wp_nav_menu( array( 'theme_location' => 'footer', 'container' => 'nav', 'container_aria_label' => __( 'Footer links', 'baiglass' ), 'fallback_cb' => false, 'depth' => 1 ) ); ?>
				<?php the_privacy_policy_link(); ?>
				<a href="<?php echo esc_url( get_feed_link() ); ?>">RSS</a>
				<small>&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?></small>
			<?php endif; ?>
			<?php
			$icp = baiglass_setting( 'icp' );
			$psb = baiglass_setting( 'psb' );
			$psb_code = preg_replace( '/\D+/', '', $psb );
			$psb_url = 'https://beian.mps.gov.cn/#/query/webSearch';
			if ( '' !== $psb_code ) {
				$psb_url .= '?code=' . $psb_code;
			}
			?>
			<?php if ( $icp || $psb ) : ?>
				<div class="footer-links footer-filings">
					<?php if ( $icp ) : ?><a href="https://beian.miit.gov.cn/"><?php echo esc_html( $icp ); ?></a><?php endif; ?>
					<?php if ( $psb ) : ?><a href="<?php echo esc_url( $psb_url ); ?>"><?php echo esc_html( $psb ); ?></a><?php endif; ?>
				</div>
			<?php endif; ?>
		</div>
		<!-- 请勿删除此版权信息 -->
		<p class="footer-credit">Theme by <a href="https://www.baipon.com/" target="_blank" rel="noopener noreferrer">Baipin</a></p>
	</div>
</footer>
<?php get_template_part( 'template-parts/dialogs' ); ?>
<?php $reading_ring = is_singular( 'post' ) && ! post_password_required() && baiglass_setting( 'resume' ); ?>
	<a href="#top" class="icon-button material-fab back-to-top" data-back-top aria-label="<?php esc_attr_e( 'Back to top', 'baiglass' ); ?>" inert>
		<?php if ( $reading_ring ) : ?>
			<svg class="reading-ring" viewBox="0 0 56 56" aria-hidden="true" focusable="false">
				<circle class="reading-track" cx="28" cy="28" r="25"></circle>
				<circle class="reading-value" data-reading-progress cx="28" cy="28" r="25" pathLength="100" stroke-dasharray="0 100"></circle>
			</svg>
		<?php endif; ?>
		<?php echo baiglass_icon( 'arrow_upward' ); ?>
	</a>
<?php wp_footer(); ?>
</body>
</html>
