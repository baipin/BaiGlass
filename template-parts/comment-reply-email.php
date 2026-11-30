<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!doctype html>
<html lang="<?php echo esc_attr( get_bloginfo( 'language' ) ); ?>" dir="<?php echo is_rtl() ? 'rtl' : 'ltr'; ?>">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;background:#f7f6fb;color:#1d1b20;font-family:system-ui,Arial,sans-serif">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f7f6fb">
<tr><td align="center" style="padding:24px 12px">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;background:#fff;border:1px solid #e5dfea;border-radius:24px;text-align:start">
<tr><td style="padding:28px">
	<p style="margin:0 0 12px;color:#59477c;font-size:14px;font-weight:700"><?php echo esc_html( $site ); ?></p>
	<h1 style="margin:0 0 16px;font-size:26px;line-height:1.25"><?php esc_html_e( 'You received a reply', 'baiglass' ); ?></h1>
	<p style="margin:0 0 16px;line-height:1.5">
		<?php
		/* translators: 1: comment author's name, 2: post title. */
		echo esc_html( sprintf( __( '%1$s replied to your comment on “%2$s”.', 'baiglass' ), get_comment_author( $reply ), $title ) );
		?>
	</p>
	<p style="margin:0 0 20px;padding:16px;border-radius:16px;background:#ede7f4;line-height:1.6;overflow-wrap:anywhere"><?php echo esc_html( wp_trim_words( wp_strip_all_tags( $reply->comment_content, true ), 60 ) ); ?></p>
	<a href="<?php echo esc_url( $reply_link ); ?>" style="display:inline-block;background:#59477c;color:#fff;padding:12px 20px;border-radius:100px;text-decoration:none;font-weight:700"><?php esc_html_e( 'View reply', 'baiglass' ); ?></a>
	<p style="margin:24px 0 0;font-size:13px"><a href="<?php echo esc_url( $unsubscribe ); ?>" style="color:#59477c"><?php esc_html_e( 'Unsubscribe from reply emails', 'baiglass' ); ?></a></p>
</td></tr>
</table>
</td></tr>
</table>
</body>
</html>
