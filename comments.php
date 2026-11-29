<?php
if ( post_password_required() ) {
	return;
}
?>
<section id="comments" class="surface comments">
	<h2><?php esc_html_e( 'Comments', 'baiglass' ); ?></h2>
	<?php if ( have_comments() ) : ?>
		<ul class="comment-list" role="list"><?php wp_list_comments( array( 'style' => 'ul', 'short_ping' => true, 'avatar_size' => 44, 'callback' => 'baiglass_comment' ) ); ?></ul>
		<?php the_comments_pagination(); ?>
		<?php if ( 'more' === baiglass_setting( 'comment_pagination' ) && get_comment_pages_count() > 1 ) : ?>
			<button class="button tonal" type="button" data-comment-more hidden><?php echo baiglass_icon( 'expand_more' ); ?><?php esc_html_e( 'Load more comments', 'baiglass' ); ?></button>
			<p class="comment-load-status" data-comment-load-status role="status"></p>
		<?php endif; ?>
	<?php endif; ?>
	<?php if ( comments_open() ) : ?>
		<?php comment_form( array(
			'class_submit' => 'button filled',
			'label_submit' => baiglass_setting( 'comment_submit' ) ?: __( 'Post Comment', 'baiglass' ),
		) ); ?>
	<?php else : ?>
		<p><?php esc_html_e( 'Comments are closed.', 'baiglass' ); ?></p>
	<?php endif; ?>
</section>
