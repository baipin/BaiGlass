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
			<?php if ( get_comment_meta( $comment->comment_ID, '_baiglass_markdown', true ) ) : ?>
				<div class="comment-content prose"><?php echo baiglass_render_comment_markdown( $comment->comment_content ); ?></div>
			<?php else : ?>
				<div class="comment-content"><?php comment_text( $comment ); ?></div>
			<?php endif; ?>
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
		$emoji = ob_get_clean();
		ob_start();
		if ( baiglass_setting( 'comment_markdown' ) ) {
			baiglass_comment_markdown_editor();
		}
		$editor = ob_get_clean();
		$fields['comment'] = $editor . '<div class="comment-composer">' . $fields['comment'] . $emoji . '</div>';
		if ( baiglass_setting( 'comment_markdown' ) ) {
			$fields['comment'] .= '<div id="comment-markdown-preview" class="prose comment-markdown-preview" aria-live="polite" hidden></div>';
		}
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

function baiglass_render_comment_markdown( $source ) {
	require_once get_template_directory() . '/inc/vendor/parsedown/Parsedown.php';
	$parser = new BaiGlass\Parsedown();
	$parser->setSafeMode( true );
	$parser->setBreaksEnabled( true );
	return wp_kses_post( convert_smilies( $parser->text( $source ) ) );
}

add_action( 'comment_post', static function ( $comment_id, $approved, $data ) {
	if ( baiglass_setting( 'comment_markdown' ) && isset( $_POST['baiglass_comment_markdown'] )
		&& '1' === $_POST['baiglass_comment_markdown']
		&& in_array( $data['comment_type'] ?? '', array( '', 'comment' ), true ) ) {
		add_comment_meta( $comment_id, '_baiglass_markdown', 1, true );
	}
}, 10, 3 );

add_action( 'rest_api_init', static function () {
	if ( ! baiglass_setting( 'comment_markdown' ) ) {
		return;
	}
	register_rest_route( 'baiglass/v1', '/comment-preview', array(
		'methods' => WP_REST_Server::CREATABLE,
		'permission_callback' => '__return_true',
		'args' => array(
			'text' => array(
				'type' => 'string',
				'required' => true,
				'maxLength' => 5000,
			),
		),
		'callback' => static function ( $request ) {
			return array( 'html' => baiglass_render_comment_markdown( $request['text'] ) );
		},
	) );
} );

function baiglass_comment_markdown_editor() {
	$tools = array(
		array( 'format_bold', __( 'Bold', 'baiglass' ), '**' ),
		array( 'format_italic', __( 'Italic', 'baiglass' ), '*' ),
		array( 'code', __( 'Inline code', 'baiglass' ), chr( 96 ) ),
		array( 'format_list_bulleted', __( 'Bulleted list', 'baiglass' ), 'unordered-list' ),
		array( 'format_list_numbered', __( 'Numbered list', 'baiglass' ), 'ordered-list' ),
		array( 'format_quote', __( 'Blockquote', 'baiglass' ), 'quote' ),
	);
	?>
	<div class="comment-markdown-tools" data-comment-markdown hidden>
		<mdui-checkbox name="baiglass_comment_markdown" value="1"><?php esc_html_e( 'Use Markdown', 'baiglass' ); ?></mdui-checkbox>
		<div class="comment-markdown-actions" data-comment-markdown-actions hidden>
		<?php foreach ( $tools as list( $icon, $label, $syntax ) ) : ?>
			<mdui-button-icon data-comment-mark="<?php echo esc_attr( $syntax ); ?>" title="<?php echo esc_attr( $label ); ?>" aria-label="<?php echo esc_attr( $label ); ?>"><?php echo baiglass_icon( $icon ); ?></mdui-button-icon>
		<?php endforeach; ?>
		<mdui-button variant="text" data-comment-preview aria-controls="comment-markdown-preview" aria-expanded="false"><?php esc_html_e( 'Markdown preview', 'baiglass' ); ?></mdui-button>
		</div>
	</div>
	<?php
}
