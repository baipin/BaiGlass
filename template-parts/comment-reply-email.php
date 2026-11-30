<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<p style="margin:0 0 16px;line-height:1.5">
	<?php
	/* translators: 1: comment author's name, 2: post title. */
	echo esc_html( sprintf( __( '%1$s replied to your comment on “%2$s”.', 'baiglass' ), get_comment_author( $reply ), $title ) );
	?>
</p>
<p style="margin:0 0 20px;padding:16px;border-radius:16px;background:#ede7f4;line-height:1.6;overflow-wrap:anywhere"><?php echo esc_html( wp_trim_words( wp_strip_all_tags( $reply->comment_content, true ), 60 ) ); ?></p>
<a href="<?php echo esc_url( $reply_link ); ?>" style="display:inline-block;background:#59477c;color:#fff;padding:12px 20px;border-radius:100px;text-decoration:none;font-weight:700"><?php esc_html_e( 'View reply', 'baiglass' ); ?></a>
<p style="margin:24px 0 0;font-size:13px"><a href="<?php echo esc_url( $unsubscribe ); ?>" style="color:#59477c"><?php esc_html_e( 'Unsubscribe from reply emails', 'baiglass' ); ?></a></p>
