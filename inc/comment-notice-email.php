<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function baiglass_comment_notice_recipients( $emails, $comment_id ) {
	$comment = get_comment( $comment_id );
	$admin   = get_option( 'admin_email' );
	if ( ! $comment || 'comment' !== get_comment_type( $comment ) || ! is_email( $admin ) ) {
		return $emails;
	}
	if ( ! baiglass_setting( 'comment_admin_email' ) ) {
		return array_filter( $emails, static function ( $email ) use ( $admin ) {
			return 0 !== strcasecmp( $admin, $email );
		} );
	}
	if ( 'comment_notification_recipients' === current_filter()
		&& ! in_array( strtolower( $admin ), array_map( 'strtolower', $emails ), true ) ) {
		$emails[] = $admin;
	}
	return $emails;
}

foreach ( array( 'comment_notification', 'comment_moderation' ) as $baiglass_comment_mail_hook ) {
	add_filter( $baiglass_comment_mail_hook . '_recipients', 'baiglass_comment_notice_recipients', 10, 2 );
	add_filter( $baiglass_comment_mail_hook . '_headers', 'baiglass_comment_notice_headers', 10, 2 );
	add_filter( $baiglass_comment_mail_hook . '_text', 'baiglass_comment_notice_html', 10, 2 );
}

function baiglass_comment_notice_headers( $headers, $comment_id ) {
	$comment = get_comment( $comment_id );
	if ( ! $comment || 'comment' !== get_comment_type( $comment ) ) {
		return $headers;
	}
	$headers = is_array( $headers ) ? $headers : preg_split( '/\r\n|\n|\r/', trim( $headers ), -1, PREG_SPLIT_NO_EMPTY );
	$headers = preg_grep( '/^\s*Content-Type\s*:/i', $headers, PREG_GREP_INVERT );
	$headers[] = 'Content-Type: text/html; charset=UTF-8';
	return $headers;
}

function baiglass_comment_notice_html( $message, $comment_id ) {
	$comment = get_comment( $comment_id );
	if ( ! $comment || 'comment' !== get_comment_type( $comment ) ) {
		return $message;
	}

	$id      = (int) $comment->comment_ID;
	$pending = 'comment_moderation_text' === current_filter();
	$site    = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	$heading = $pending ? __( 'Comment awaiting moderation', 'baiglass' ) : __( 'New comment', 'baiglass' );
	$actions = array();

	// Match the exact strings WordPress generated in its own locale. Button labels use the theme catalog.
	$core_actions = array(
		'approve' => array( translate( 'Approve it: %s' ), __( 'Approve comment', 'baiglass' ) ),
		'trash'   => array( translate( 'Trash it: %s' ), __( 'Move to Trash', 'baiglass' ) ),
		'delete'  => array( translate( 'Delete it: %s' ), __( 'Delete permanently', 'baiglass' ) ),
		'spam'    => array( translate( 'Spam it: %s' ), __( 'Mark as spam', 'baiglass' ) ),
	);
	$lines = preg_split( '/\r\n|\n|\r/', trim( $message ) );
	foreach ( $core_actions as $action => list( $line, $label ) ) {
		$url = admin_url( "comment.php?action={$action}&c={$id}#wpbody-content" );
		$key = array_search( sprintf( $line, $url ), $lines, true );
		if ( false !== $key ) {
			$actions[] = array( $url, $label );
			unset( $lines[ $key ] );
		}
	}
	if ( $pending ) {
		$url = admin_url( 'edit-comments.php?comment_status=moderated#wpbody-content' );
		$key = array_search( $url, $lines, true );
		if ( false !== $key ) {
			unset( $lines[ $key ] );
		}
		$actions[] = array( $url, __( 'Open moderation queue', 'baiglass' ) );
	} else {
		array_unshift( $actions, array( get_comment_link( $comment ), __( 'View comment', 'baiglass' ) ) );
	}

	$details = trim( implode( "\n", $lines ) );
	$email_template = 'template-parts/comment-notice-email.php';
	ob_start();
	require get_theme_file_path( 'template-parts/comment-email-layout.php' );
	return ob_get_clean();
}
