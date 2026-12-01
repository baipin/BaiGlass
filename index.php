<?php
get_header();

$split_home = baiglass_is_split_home();
if ( is_home() && ! is_paged() ) {
	if ( $split_home ) {
		echo '<div class="split-home-layout">';
	}
	get_template_part( 'template-parts/hero', null, array( 'split_feed' => $split_home ) );
}

$title = baiglass_setting( 'feed_title' ) ?: __( 'Latest articles', 'baiglass' );
if ( is_archive() ) {
	$title = get_the_archive_title();
} elseif ( is_home() && ! is_front_page() && get_option( 'page_for_posts' ) ) {
	$title = get_the_title( (int) get_option( 'page_for_posts' ) );
}
?>
<?php $show_sidebar = is_front_page() && is_home(); ?>
<?php if ( $show_sidebar ) : ?><div class="wrap home-columns"><?php endif; ?>
<section class="<?php echo $show_sidebar ? '' : 'wrap '; ?>feed-section" id="articles" aria-labelledby="feed-title">
	<header class="feed-head<?php if ( is_front_page() && ! baiglass_setting( 'home_heading' ) ) { echo ' feed-head-hidden'; } ?>"<?php if ( ! baiglass_setting( 'home_resume' ) ) { echo ' data-resume-hidden'; } ?>>
		<?php if ( is_author() ) : ?>
			<div class="author-archive-heading">
				<?php echo get_avatar( get_queried_object_id(), 72, '', '', array( 'class' => 'author-archive-avatar' ) ); ?>
		<?php endif; ?>
		<<?php echo is_home() && ! is_paged() ? 'h2' : 'h1'; ?> id="feed-title"<?php if ( is_front_page() && ! baiglass_setting( 'home_heading' ) ) { echo ' class="screen-reader-text"'; } ?>><?php echo esc_html( wp_strip_all_tags( $title ) ); ?></<?php echo is_home() && ! is_paged() ? 'h2' : 'h1'; ?>>
		<?php if ( is_author() ) : ?></div><?php endif; ?>
		<?php if ( is_archive() ) { the_archive_description( '<div class="archive-description">', '</div>' ); } ?>
		<?php if ( is_author() ) :
			$contacts = baiglass_sanitize_contacts( get_user_meta( get_queried_object_id(), 'baiglass_author_contacts', true ) );
			if ( $contacts ) : ?>
				<div class="author-archive-profile">
					<?php get_template_part( 'template-parts/social-contacts', null, array( 'contacts' => $contacts ) ); ?>
				</div>
			<?php endif; ?>
		<?php endif; ?>
	</header>
	<?php if ( is_home() && ! is_paged() && ( ! is_front_page() || baiglass_setting( 'home_categories' ) ) ) { get_template_part( 'template-parts/categories' ); } ?>
	<?php get_template_part( 'template-parts/feed' ); ?>
</section>
<?php if ( $show_sidebar ) : ?>
	<?php if ( ! $split_home ) { get_template_part( 'template-parts/home-sidebar' ); } ?>
	</div>
<?php endif; ?>
<?php if ( $split_home ) { echo '</div></div>'; } ?>
<?php get_footer(); ?>
