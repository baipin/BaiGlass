<?php
$post = get_post();
$body = strip_shortcodes( $post->post_content );
$body = has_blocks( $body ) ? do_blocks( $body ) : wpautop( $body );
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'post-card status-card' ); ?>>
	<div class="card-inner surface">
		<div class="card-copy">
			<div class="status-card-meta">
				<span><?php echo baiglass_icon( 'chat_bubble_outline' ); ?><?php esc_html_e( 'Status', 'baiglass' ); ?></span>
				<?php if ( baiglass_setting( 'card_date' ) ) : ?>
					<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
				<?php endif; ?>
			</div>
			<?php if ( $post->post_title ) : ?><h3><?php echo esc_html( baiglass_title() ); ?></h3><?php endif; ?>
			<div class="prose"><?php echo wp_kses_post( $body ); ?></div>
			<?php if ( baiglass_setting( 'status_link' ) ) : ?>
				<a class="status-card-link" href="<?php the_permalink(); ?>"><?php esc_html_e( 'Open status post', 'baiglass' ); ?><?php echo baiglass_icon( 'arrow_forward' ); ?></a>
			<?php endif; ?>
		</div>
	</div>
</article>
