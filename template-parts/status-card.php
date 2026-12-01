<?php
$post = get_post();
$body = strip_shortcodes( $post->post_content );
$body = has_blocks( $body ) ? do_blocks( $body ) : wpautop( $body );
$show_date = baiglass_setting( 'card_date' );
$show_link = baiglass_setting( 'status_link' );
?>
<article id="<?php echo empty( $args['featured'] ) ? 'post-' : 'featured-post-'; ?><?php the_ID(); ?>" <?php post_class( 'post-card status-card' ); ?>>
	<div class="card-inner surface">
		<div class="status-card-content">
			<header class="status-card-label">
				<span class="status-card-icon"><?php echo baiglass_icon( 'chat_bubble_outline' ); ?></span>
				<?php esc_html_e( 'Status', 'baiglass' ); ?>
			</header>
			<?php if ( '' !== trim( $post->post_title ) ) : ?><h3><?php echo esc_html( baiglass_title() ); ?></h3><?php endif; ?>
			<?php if ( '' !== trim( $body ) ) : ?><div class="prose"><?php echo wp_kses_post( $body ); ?></div><?php endif; ?>
		</div>
		<?php if ( $show_date || $show_link ) : ?>
			<footer class="status-card-meta">
				<?php if ( $show_date ) : ?>
					<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
				<?php endif; ?>
				<?php if ( $show_link ) : ?>
					<mdui-button-icon class="status-card-link" href="<?php the_permalink(); ?>" title="<?php esc_attr_e( 'Open status post', 'baiglass' ); ?>" aria-label="<?php esc_attr_e( 'Open status post', 'baiglass' ); ?>">
						<?php echo baiglass_icon( 'arrow_forward' ); ?>
					</mdui-button-icon>
				<?php endif; ?>
			</footer>
		<?php endif; ?>
	</div>
</article>
