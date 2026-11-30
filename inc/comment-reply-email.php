<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'comment_form', static function () {
	if ( baiglass_setting( 'comment_reply_email' ) ) {
		?>
		<div class="comment-reply-subscription">
			<mdui-checkbox name="baiglass_reply_email" value="1"><?php esc_html_e( 'Email me when someone replies to this comment.', 'baiglass' ); ?></mdui-checkbox>
		</div>
		<?php
	}
} );

add_action( 'comment_post', static function ( $id, $approved ) {
	if ( ! baiglass_setting( 'comment_reply_email' ) ) {
		return;
	}
	$comment = get_comment( $id );
	if ( ! $comment || 'comment' !== get_comment_type( $comment ) ) {
		return;
	}
	if ( '1' === ( $_POST['baiglass_reply_email'] ?? '' ) && is_email( $comment->comment_author_email ) ) {
		add_comment_meta( $id, '_baiglass_reply_email_locale', determine_locale(), true );
	}
	if ( '1' === (string) $approved ) {
		baiglass_send_comment_reply_email( $comment );
	}
}, 10, 2 );

add_action( 'transition_comment_status', static function ( $new, $previous, $comment ) {
	if ( 'approved' === $new && 'approved' !== $previous && baiglass_setting( 'comment_reply_email' ) ) {
		baiglass_send_comment_reply_email( $comment );
	}
}, 10, 3 );

function baiglass_send_comment_reply_email( $reply ) {
	if ( ! $reply->comment_parent || 'comment' !== get_comment_type( $reply ) ) {
		return;
	}
	$id = $reply->comment_ID;
	$parent = get_comment( $reply->comment_parent );
	$post = get_post( $reply->comment_post_ID );
	if ( ! $parent || '1' !== $parent->comment_approved || $parent->comment_post_ID !== $reply->comment_post_ID
		|| ! $post || ! is_post_publicly_viewable( $post ) || '' !== $post->post_password
		|| ! is_email( $parent->comment_author_email ) || 0 === strcasecmp( $parent->comment_author_email, $reply->comment_author_email ) ) {
		return;
	}
	$locale = get_comment_meta( $parent->comment_ID, '_baiglass_reply_email_locale', true );
	if ( ! $locale || get_comment_meta( $id, '_baiglass_reply_email_sent', true ) ) {
		return;
	}

	$lock = 'baiglass_reply_mail_' . $id;
	if ( ! add_option( $lock, time(), '', false ) ) {
		return;
	}
	$switched = false;
	try {
		if ( get_comment_meta( $id, '_baiglass_reply_email_sent', true ) ) {
			return;
		}
		$locale = $parent->user_id ? get_user_locale( $parent->user_id ) : $locale;
		$switched = switch_to_locale( $locale );
		$title = baiglass_title( $post );
		$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		/* translators: %s: post title. */
		$subject = sprintf( __( 'New reply to your comment on %s', 'baiglass' ), $title );
		$subject = preg_replace( '/[\r\n]+/', ' ', wp_specialchars_decode( $subject, ENT_QUOTES ) );
		$unsubscribe = add_query_arg( array(
			'action' => 'baiglass_unsubscribe_reply_email',
			'comment' => $parent->comment_ID,
			'token' => baiglass_reply_unsubscribe_token( $parent ),
		), admin_url( 'admin-post.php' ) );

		add_filter( 'pre_option_page_comments', '__return_true', 99 );
		try {
			$reply_link = get_comment_link( $reply );
		} finally {
			remove_filter( 'pre_option_page_comments', '__return_true', 99 );
		}
		ob_start();
		require get_theme_file_path( 'template-parts/comment-reply-email.php' );
		$message = ob_get_clean();
		if ( wp_mail( $parent->comment_author_email, $subject, $message, array( 'Content-Type: text/html; charset=UTF-8' ) ) ) {
			add_comment_meta( $id, '_baiglass_reply_email_sent', 1, true );
		}
	} finally {
		if ( $switched ) {
			restore_previous_locale();
		}
		delete_option( $lock );
	}
}

function baiglass_reply_unsubscribe_token( $comment ) {
	return hash_hmac( 'sha256', 'baiglass-replies|' . $comment->comment_ID . '|' . $comment->comment_author_email, wp_salt( 'auth' ) );
}

function baiglass_unsubscribe_reply_email() {
	$is_post = 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' );
	$params = $is_post ? $_POST : $_GET;
	$id = is_scalar( $params['comment'] ?? null ) ? absint( $params['comment'] ) : 0;
	$token = is_string( $params['token'] ?? null ) ? sanitize_text_field( wp_unslash( $params['token'] ) ) : '';
	$comment = $id ? get_comment( $id ) : null;
	if ( ! $comment || ! hash_equals( baiglass_reply_unsubscribe_token( $comment ), $token ) ) {
		wp_die( esc_html__( 'This unsubscribe link is invalid.', 'baiglass' ), '', array( 'response' => 400 ) );
	}
	$locale = get_comment_meta( $id, '_baiglass_reply_email_locale', true );
	if ( $comment->user_id || $locale ) {
		switch_to_locale( $comment->user_id ? get_user_locale( $comment->user_id ) : $locale );
	}
	if ( $is_post ) {
		delete_comment_meta( $id, '_baiglass_reply_email_locale' );
		wp_die( esc_html__( 'Reply emails for this comment have been turned off.', 'baiglass' ), '', array( 'response' => 200 ) );
	}

	ob_start();
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="baiglass_unsubscribe_reply_email">
		<input type="hidden" name="comment" value="<?php echo esc_attr( $id ); ?>">
		<input type="hidden" name="token" value="<?php echo esc_attr( $token ); ?>">
		<button type="submit" class="button button-primary"><?php esc_html_e( 'Unsubscribe from reply emails', 'baiglass' ); ?></button>
	</form>
	<?php
	wp_die( ob_get_clean(), esc_html__( 'Unsubscribe from reply emails', 'baiglass' ), array( 'response' => 200 ) );
}
add_action( 'admin_post_baiglass_unsubscribe_reply_email', 'baiglass_unsubscribe_reply_email' );
add_action( 'admin_post_nopriv_baiglass_unsubscribe_reply_email', 'baiglass_unsubscribe_reply_email' );
