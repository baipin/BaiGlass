<?php
$url = get_permalink();
$title = baiglass_title();
$encoded_url = rawurlencode( $url );
$encoded_title = rawurlencode( $title );
$services = array(
	array( 'weibo', 'Weibo', 'https://service.weibo.com/share/share.php?url=' . $encoded_url . '&title=' . $encoded_title ),
	array( 'qq', 'QQ', 'https://connect.qq.com/widget/shareqq/index.html?url=' . $encoded_url . '&title=' . $encoded_title ),
	array( 'qzone', 'Qzone', 'https://sns.qzone.qq.com/cgi-bin/qzshare/cgi_qzshare_onekey?url=' . $encoded_url . '&title=' . $encoded_title ),
	array( 'telegram', 'Telegram', 'https://t.me/share/url?url=' . $encoded_url . '&text=' . $encoded_title ),
	array( 'x', 'X', 'https://twitter.com/intent/tweet?url=' . $encoded_url . '&text=' . $encoded_title ),
	array( 'facebook', 'Facebook', 'https://www.facebook.com/sharer/sharer.php?u=' . $encoded_url ),
	array( 'whatsapp', 'WhatsApp', 'https://wa.me/?text=' . rawurlencode( $title . ' ' . $url ) ),
	array( 'linkedin', 'LinkedIn', 'https://www.linkedin.com/sharing/share-offsite/?url=' . $encoded_url ),
	array( 'email', __( 'Email', 'baiglass' ), 'mailto:?subject=' . $encoded_title . '&body=' . $encoded_url ),
);
?>
<section class="share" aria-label="<?php esc_attr_e( 'Sharing', 'baiglass' ); ?>" data-share data-url="<?php echo esc_url( $url ); ?>" data-title="<?php echo esc_attr( $title ); ?>" data-site="<?php echo esc_attr( baiglass_setting( 'brand_text' ) ?: get_bloginfo( 'name' ) ); ?>">
	<span hidden data-share-card-data
		data-logo="<?php echo esc_url( baiglass_brand_image() ); ?>"
		data-cover="<?php echo esc_url( get_the_post_thumbnail_url( get_the_ID(), 'large' ) ?: ( baiglass_setting( 'default_cover' ) ?: get_theme_file_uri( 'assets/home.jpg' ) ) ); ?>"
		data-excerpt="<?php echo esc_attr( baiglass_excerpt( get_post(), 85 ) ); ?>"
		data-date="<?php echo esc_attr( get_the_date( 'Y/m' ) ); ?>"
		data-day="<?php echo esc_attr( get_the_date( 'd' ) ); ?>"
		data-scan="<?php esc_attr_e( 'Scan with WeChat or your camera to open this page.', 'baiglass' ); ?>"></span>
	<button class="icon-button article-share-toggle" type="button" popovertarget="share-options" aria-controls="share-options" aria-expanded="false" aria-label="<?php esc_attr_e( 'Share article', 'baiglass' ); ?>" title="<?php esc_attr_e( 'Share article', 'baiglass' ); ?>"><?php echo baiglass_icon( 'share' ); ?></button>
	<div id="share-options" class="share-options surface" popover="auto" role="region" aria-labelledby="share-options-title">
		<div class="dialog-heading">
			<h2 id="share-options-title"><?php esc_html_e( 'Sharing', 'baiglass' ); ?></h2>
			<button class="icon-button" type="button" popovertarget="share-options" popovertargetaction="hide" aria-label="<?php esc_attr_e( 'Close', 'baiglass' ); ?>"><?php echo baiglass_icon( 'close' ); ?></button>
		</div>
		<div class="share-actions">
			<button type="button" class="button tonal" data-share-copy><?php echo baiglass_icon( 'link' ); ?><?php esc_html_e( 'Copy link', 'baiglass' ); ?></button>
			<button type="button" class="button tonal" data-share-native hidden><?php echo baiglass_icon( 'ios_share' ); ?><?php esc_html_e( 'System share', 'baiglass' ); ?></button>
			<button type="button" class="button tonal" data-share-card><?php echo baiglass_icon( 'image' ); ?><?php esc_html_e( 'Save share card', 'baiglass' ); ?></button>
			<?php if ( baiglass_setting( 'resume' ) && is_singular( 'post' ) ) : ?>
				<button type="button" class="button tonal" data-share-position><?php echo baiglass_icon( 'bookmark' ); ?><?php esc_html_e( 'Copy reading position', 'baiglass' ); ?></button>
			<?php endif; ?>
		</div>
		<ul class="share-services">
			<li><button type="button" class="button subtle" data-share-instagram><?php echo baiglass_social_icon( 'instagram' ); ?>Instagram</button></li>
			<li><button type="button" class="button subtle" data-share-qr aria-controls="share-qr" aria-expanded="false"><?php echo baiglass_social_icon( 'wechat' ); ?><?php esc_html_e( 'WeChat', 'baiglass' ); ?></button></li>
			<?php foreach ( $services as list( $platform, $label, $href ) ) : ?>
				<li><a class="button subtle" href="<?php echo esc_url( $href ); ?>"<?php if ( 'email' !== $platform ) : ?> target="_blank" rel="noopener noreferrer"<?php endif; ?>><?php echo baiglass_social_icon( $platform ); ?><?php echo esc_html( $label ); ?></a></li>
			<?php endforeach; ?>
		</ul>
		<figure id="share-qr" class="share-qr" hidden>
			<canvas role="img" aria-label="<?php esc_attr_e( 'QR code for this page', 'baiglass' ); ?>"></canvas>
			<figcaption><?php esc_html_e( 'Scan with WeChat or your camera to open this page.', 'baiglass' ); ?></figcaption>
		</figure>
		<p class="share-status" data-share-status role="status"></p>
		<mdui-text-field variant="outlined" data-share-manual-copy label="<?php esc_attr_e( 'Copy this link', 'baiglass' ); ?>" readonly hidden></mdui-text-field>
	</div>
</section>
