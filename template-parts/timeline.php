<?php
$page = isset( $_GET['article_page'] ) && is_scalar( $_GET['article_page'] ) ? max( 1, absint( $_GET['article_page'] ) ) : 1;
$timeline = new WP_Query( array(
	'posts_per_page' => 30,
	'paged' => $page,
	'ignore_sticky_posts' => true,
	'has_password' => false,
) );
$year = '';
if ( ! $timeline->have_posts() ) {
	echo '<p>' . esc_html__( 'No articles have been published yet.', 'baiglass' ) . '</p>';
	return;
}
while ( $timeline->have_posts() ) :
	$timeline->the_post();
	$current = get_the_date( 'Y' );
	if ( $year !== $current ) {
		echo $year ? '</ol>' : '';
		echo '<h2>' . esc_html( $current ) . '</h2><ol class="timeline">';
		$year = $current;
	}
	?>
	<li><time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time><a href="<?php the_permalink(); ?>"><?php echo esc_html( baiglass_title() ); ?></a></li>
<?php endwhile; ?>
</ol>
<?php
wp_reset_postdata();
if ( $timeline->max_num_pages > 1 ) {
	$base = str_replace( '87654321', '%#%', add_query_arg( 'article_page', '87654321', get_permalink() ) );
	echo '<nav class="timeline-pagination" aria-label="' . esc_attr__( 'Timeline pages', 'baiglass' ) . '">';
	echo paginate_links( array( 'base' => $base, 'format' => '', 'current' => $page, 'total' => $timeline->max_num_pages ) );
	echo '</nav>';
}
