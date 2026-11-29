<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp', static function () {
	if ( ! is_admin() && is_singular() && ! is_feed() && ! is_embed() ) {
		add_filter( 'pre_option_page_comments', '__return_true' );
	}
} );

function baiglass_comment( $comment, $args, $depth ) {
	?>
	<li id="comment-<?php comment_ID(); ?>" <?php comment_class( '', $comment ); ?>>
		<article class="comment-body" id="div-comment-<?php comment_ID(); ?>">
			<header class="comment-author">
				<?php echo get_avatar( $comment, $args['avatar_size'] ); ?>
				<?php echo get_comment_author_link( $comment ); ?>
				<a class="comment-metadata" href="<?php echo esc_url( get_comment_link( $comment ) ); ?>">
					<time datetime="<?php echo esc_attr( get_comment_date( DATE_W3C, $comment ) ); ?>"><?php echo esc_html( get_comment_date( '', $comment ) ); ?></time>
				</a>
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
