<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp', static function () {
	if ( ! is_admin() && is_singular() && ! is_feed() && ! is_embed() ) {
		add_filter( 'pre_option_page_comments', '__return_true' );
	}
} );

function baiglass_comment_time_ago( $timestamp ) {
	$seconds = max( 0, time() - $timestamp );
	foreach ( array( YEAR_IN_SECONDS, MONTH_IN_SECONDS, WEEK_IN_SECONDS, DAY_IN_SECONDS, HOUR_IN_SECONDS, MINUTE_IN_SECONDS, 1 ) as $duration ) {
		if ( $seconds >= $duration || 1 === $duration ) {
			$count = (int) floor( $seconds / $duration );
			break;
		}
	}
	switch ( $duration ) {
		case YEAR_IN_SECONDS:
			$format = _n( '%s year ago', '%s years ago', $count, 'baiglass' );
			break;
		case MONTH_IN_SECONDS:
			$format = _n( '%s month ago', '%s months ago', $count, 'baiglass' );
			break;
		case WEEK_IN_SECONDS:
			$format = _n( '%s week ago', '%s weeks ago', $count, 'baiglass' );
			break;
		case DAY_IN_SECONDS:
			$format = _n( '%s day ago', '%s days ago', $count, 'baiglass' );
			break;
		case HOUR_IN_SECONDS:
			$format = _n( '%s hour ago', '%s hours ago', $count, 'baiglass' );
			break;
		case MINUTE_IN_SECONDS:
			$format = _n( '%s minute ago', '%s minutes ago', $count, 'baiglass' );
			break;
		default:
			$format = _n( '%s second ago', '%s seconds ago', $count, 'baiglass' );
	}
	return sprintf( $format, number_format_i18n( $count ) );
}

function baiglass_comment( $comment, $args, $depth ) {
	?>
	<li id="comment-<?php comment_ID(); ?>" <?php comment_class( '', $comment ); ?>>
		<article class="comment-body" id="div-comment-<?php comment_ID(); ?>">
			<header class="comment-author">
				<?php echo get_avatar( $comment, $args['avatar_size'] ); ?>
				<?php echo get_comment_author_link( $comment ); ?>
				<?php if ( $comment->user_id && user_can( $comment->user_id, 'manage_options' ) ) : ?>
					<span class="comment-admin"><?php echo baiglass_icon( 'verified' ); ?><?php esc_html_e( 'Administrator', 'baiglass' ); ?></span>
				<?php endif; ?>
				<button type="button" class="comment-metadata" data-bai-tooltip="<?php echo esc_attr( get_comment_date( '', $comment ) . ' ' . wp_date( get_option( 'time_format' ), strtotime( $comment->comment_date_gmt . ' UTC' ) ) ); ?>">
					<time datetime="<?php echo esc_attr( get_comment_date( DATE_W3C, $comment ) ); ?>"><?php echo esc_html( baiglass_comment_time_ago( (int) strtotime( $comment->comment_date_gmt . ' UTC' ) ) ); ?></time>
				</button>
				<?php edit_comment_link(); ?>
			</header>
			<?php if ( '0' === $comment->comment_approved ) : ?>
				<p class="comment-awaiting-moderation"><?php esc_html_e( 'Your comment is awaiting moderation.', 'baiglass' ); ?></p>
			<?php endif; ?>
			<div class="comment-content"><?php comment_text( $comment ); ?></div>
			<?php if ( 'comment' === get_comment_type( $comment ) ) {
				comment_reply_link( array_merge( $args, array(
					'add_below' => 'div-comment',
					'depth' => $depth,
					'max_depth' => $args['max_depth'],
					'reply_text' => baiglass_icon( 'reply' ) . '<span>' . esc_html__( 'Reply', 'baiglass' ) . '</span>',
				) ), $comment );
			} ?>
		</article>
	<?php
}

add_filter( 'comment_form_fields', function ( $fields ) {
	if ( isset( $fields['comment'] ) ) {
		ob_start();
		if ( baiglass_setting( 'emoji' ) ) {
			baiglass_emoji_picker();
		}
		$fields['comment'] = '<div class="comment-composer">' . $fields['comment'] . ob_get_clean() . '</div>';
	}
	foreach ( array( 'comment' => 'chat_bubble_outline', 'author' => 'person_outline', 'email' => 'mail_outline', 'url' => 'link' ) as $name => $icon ) {
		if ( ! isset( $fields[ $name ] ) ) {
			continue;
		}
		$tag = new WP_HTML_Tag_Processor( $fields[ $name ] );
		if ( $tag->next_tag( 'comment' === $name ? 'TEXTAREA' : 'INPUT' ) && null === $tag->get_attribute( 'placeholder' ) ) {
			$tag->set_attribute( 'placeholder', ' ' );
		}
		$fields[ $name ] = preg_replace( '/(<p\b[^>]*>)/i', '$1' . baiglass_icon( $icon ), $tag->get_updated_html(), 1 );
	}
	return $fields;
} );

function baiglass_emoji_picker() {
	?>
	<div class="emoji-picker" data-emoji-picker>
		<button type="button" class="icon-button" popovertarget="comment-emoji" aria-controls="comment-emoji" aria-label="<?php esc_attr_e( 'Insert an emoji', 'baiglass' ); ?>" title="<?php esc_attr_e( 'Insert an emoji', 'baiglass' ); ?>"><?php echo baiglass_icon( 'sentiment_satisfied_alt' ); ?></button>
		<div id="comment-emoji" class="emoji-panel surface" data-emoji-panel popover="auto" role="region" aria-label="<?php esc_attr_e( 'Emoji', 'baiglass' ); ?>">
			<label class="screen-reader-text" for="comment-emoji-search"><?php esc_html_e( 'Search emoji by English name', 'baiglass' ); ?></label>
			<input type="search" id="comment-emoji-search" placeholder="<?php esc_attr_e( 'Search emoji by English name', 'baiglass' ); ?>" autocomplete="off">
			<div class="emoji-categories" data-emoji-categories aria-label="<?php esc_attr_e( 'Emoji categories', 'baiglass' ); ?>"></div>
			<div class="emoji-grid" data-emoji-grid></div>
			<button type="button" class="button tonal" data-emoji-more hidden><?php esc_html_e( 'Show more emoji', 'baiglass' ); ?></button>
			<p data-emoji-status role="status"></p>
			<div data-alu-emoji hidden><h3><?php esc_html_e( 'Alu emoticons', 'baiglass' ); ?></h3></div>
		</div>
	</div>
	<?php
}
