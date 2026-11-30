<?php
if ( is_home() ) {
	require get_theme_file_path( 'index.php' );
	return;
}
if ( is_page() && in_array( baiglass_page_template(), array( 'templates/links.php', 'templates/article.php', 'templates/map.php' ), true ) ) {
	require get_theme_file_path( baiglass_page_template() );
	return;
}
get_header();
$split_home = baiglass_is_split_home();
if ( $split_home ) {
	echo '<div class="split-home-layout">';
}
get_template_part( 'template-parts/hero', null, array( 'split_feed' => $split_home ) );
while ( have_posts() ) {
	the_post();
	if ( trim( get_the_content() ) !== '' ) {
		?>
		<article <?php post_class( 'wrap surface home-content prose' ); ?>>
			<?php the_content(); wp_link_pages(); ?>
		</article>
		<?php
	}
}
$feed_page = isset( $_GET['bai_feed_page'] ) && is_scalar( $_GET['bai_feed_page'] ) ? max( 1, absint( $_GET['bai_feed_page'] ) ) : 1;
$feed = new WP_Query( array( 'ignore_sticky_posts' => true, 'paged' => $feed_page ) );
?>
<div class="wrap home-columns">
<section class="feed-section" id="articles" aria-labelledby="feed-title">
	<header class="feed-head<?php if ( ! baiglass_setting( 'home_heading' ) && baiglass_posts_url() === home_url( '/' ) ) { echo ' feed-head-hidden'; } ?>"<?php if ( ! baiglass_setting( 'home_resume' ) ) { echo ' data-resume-hidden'; } ?>><h2 id="feed-title"<?php if ( ! baiglass_setting( 'home_heading' ) ) { echo ' class="screen-reader-text"'; } ?>><?php echo esc_html( baiglass_setting( 'feed_title' ) ?: __( 'Latest articles', 'baiglass' ) ); ?></h2>
		<?php if ( baiglass_posts_url() !== home_url( '/' ) ) : ?>
			<a class="button tonal" href="<?php echo esc_url( baiglass_posts_url() ); ?>"><?php esc_html_e( 'All articles', 'baiglass' ); ?> <?php echo baiglass_icon( 'arrow_forward' ); ?></a>
		<?php endif; ?>
	</header>
	<?php if ( baiglass_setting( 'home_categories' ) ) { get_template_part( 'template-parts/categories' ); } ?>
	<?php get_template_part( 'template-parts/feed', null, array( 'query' => $feed, 'page' => $feed_page ) ); ?>
</section>
<?php if ( ! $split_home ) { get_template_part( 'template-parts/home-sidebar' ); } ?>
</div>
<?php if ( $split_home ) { echo '</div></div>'; } ?>
<?php get_footer(); ?>
