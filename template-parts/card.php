<?php
if ( has_post_format( 'status' ) && ! post_password_required() ) {
	get_template_part( 'template-parts/status-card' );
	return;
}
$layout = $args['layout'] ?? 'masonry';
$card_style = $args['card_style'] ?? 'cover';
$show_post_meta = 'post' === get_post_type() && ! post_password_required();
$category = ! is_front_page() && 'post' === get_post_type() ? ( get_the_category()[0] ?? null ) : null;
$excerpt = baiglass_setting( 'card_excerpt' ) ? baiglass_excerpt( get_post(), 45 ) : '';
$fallback_image = baiglass_setting( 'default_cover' );
$image_style = in_array( $card_style, array( 'overlay', 'cover-title', 'cover-panel' ), true ) ? ( 'overlay' === $card_style ? ' card-cover-overlay' : ' card-' . $card_style ) : '';
$has_image = 'text' !== $card_style && ! post_password_required() && ! in_array( $layout, array( 'clean', 'plain' ), true ) && ( has_post_thumbnail() || $fallback_image );
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'post-card' . ( $has_image ? ' with-image' : '' ) . ( $has_image ? $image_style : '' ) ); ?>>
	<div class="card-inner surface">
		<?php if ( $has_image ) : ?>
			<div class="card-image"><?php
				if ( has_post_thumbnail() ) {
					the_post_thumbnail( 'medium_large', array( 'alt' => '', 'loading' => 'lazy' ) );
				} else {
					echo '<img src="' . esc_url( $fallback_image ) . '" alt="" loading="lazy">';
				}
			?></div>
		<?php endif; ?>
		<div class="card-copy">
			<div class="card-story">
				<div class="card-heading">
					<?php if ( $category ) : ?>
						<a class="card-category" href="<?php echo esc_url( get_category_link( $category ) ); ?>"><?php echo esc_html( $category->name ); ?></a>
					<?php endif; ?>
					<h3><a class="stretched-link" href="<?php the_permalink(); ?>"><?php echo esc_html( baiglass_title() ); ?></a></h3>
				</div>
				<?php if ( $excerpt ) : ?><p><?php echo esc_html( $excerpt ); ?></p><?php endif; ?>
			</div>
			<div class="card-meta">
				<?php if ( baiglass_setting( 'card_date' ) ) : ?>
					<span class="card-stat"><?php echo baiglass_icon( 'calendar_today' ); ?><time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time></span>
				<?php endif; ?>
				<?php if ( $show_post_meta && baiglass_setting( 'card_read_time' ) ) : ?>
					<span class="card-stat"><?php echo baiglass_icon( 'schedule' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Estimated reading time in minutes', 'baiglass' ); ?></span><?php echo esc_html( baiglass_read_time( get_post(), true ) ); ?></span>
				<?php endif; ?>
				<?php if ( $show_post_meta && baiglass_setting( 'card_comments' ) ) : ?>
					<?php $count = (int) get_comments_number(); ?>
					<span class="card-stat">
						<?php echo baiglass_icon( 'chat_bubble_outline' ); ?>
						<span class="screen-reader-text"><?php
							/* translators: %s: number of comments. */
							echo esc_html( sprintf( _n( '%s comment', '%s comments', $count, 'baiglass' ), number_format_i18n( $count ) ) );
						?></span>
						<span aria-hidden="true"><?php echo esc_html( number_format_i18n( $count ) ); ?></span>
					</span>
				<?php endif; ?>
				<?php if ( $show_post_meta && baiglass_setting( 'card_views' ) ) : ?>
					<?php $count = baiglass_article_views( get_the_ID() ); ?>
					<span class="card-stat">
						<?php echo baiglass_icon( 'visibility' ); ?>
						<span class="screen-reader-text"><?php
							/* translators: %s: number of views. */
							echo esc_html( sprintf( _n( '%s view', '%s views', $count, 'baiglass' ), number_format_i18n( $count ) ) );
						?></span>
						<span aria-hidden="true"><?php echo esc_html( number_format_i18n( $count ) ); ?></span>
					</span>
				<?php endif; ?>
				<span class="card-direction"><?php echo baiglass_icon( 'arrow_forward' ); ?></span>
			</div>
		</div>
	</div>
</article>
