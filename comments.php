<?php
if ( post_password_required() ) {
	return;
}
?>
<section id="comments" class="surface comments">
	<h2><?php esc_html_e( 'Comments', 'baiglass' ); ?></h2>
	<?php if ( comments_open() ) : ?>
		<?php
		$submit_label = baiglass_setting( 'comment_submit' ) ?: __( 'Post Comment', 'baiglass' );
		$toggle = '<button class="icon-button comment-compose-toggle" type="button" data-comment-compose aria-expanded="true" aria-label="'
			. esc_attr__( 'Comment details', 'baiglass' ) . '" hidden>' . baiglass_icon( 'expand_more' ) . '</button>';
		comment_form( array(
			'title_reply' => __( 'Leave a Reply', 'baiglass' ),
			/* translators: %s: comment author name. */
			'title_reply_to' => __( 'Reply to %s', 'baiglass' ),
			'submit_button' => $toggle . '<input name="%1$s" type="submit" id="%2$s" class="%3$s" value="%4$s">',
			'class_submit' => 'button filled',
			'label_submit' => $submit_label,
		) ); ?>
	<?php else : ?>
		<p><?php esc_html_e( 'Comments are closed.', 'baiglass' ); ?></p>
	<?php endif; ?>
	<?php if ( have_comments() ) : ?>
		<ul class="comment-list" role="list"><?php wp_list_comments( array( 'style' => 'ul', 'short_ping' => true, 'avatar_size' => 44, 'callback' => 'baiglass_comment' ) ); ?></ul>
		<?php the_comments_pagination(); ?>
		<?php if ( 'more' === baiglass_setting( 'comment_pagination' ) && get_comment_pages_count() > 1 ) : ?>
			<div class="feed-load comment-load" data-comment-controls data-comment-order="<?php echo 'desc' === get_option( 'comment_order' ) ? 'desc' : 'asc'; ?>" hidden>
				<button class="button tonal" type="button" data-comment-more hidden><?php echo baiglass_icon( 'expand_more' ); ?><?php esc_html_e( 'Load more comments', 'baiglass' ); ?></button>
				<?php get_template_part( 'template-parts/loading-indicator' ); ?>
				<p class="comment-load-status" data-comment-load-status role="status"></p>
			</div>
		<?php endif; ?>
	<?php endif; ?>
</section>
