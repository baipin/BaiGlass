<?php
$query = $args['query'] ?? $GLOBALS['wp_query'];
if ( $query->have_posts() ) {
	$home_feed = is_front_page() || ( is_home() && 'posts' === get_option( 'show_on_front' ) );
	$layout = $home_feed ? 'carousel' : baiglass_setting( 'list' );
	$card_style = in_array( $layout, array( 'masonry', 'grid' ), true )
		? baiglass_setting( is_front_page() ? 'home_card_style' : 'list_card_style' )
		: ( 'carousel' === $layout ? 'overlay' : 'cover' );
	?>
	<div class="post-feed feed-<?php echo esc_attr( $layout ); ?>" <?php if ( 'masonry' === $layout ) { echo 'data-waterfall data-columns="' . esc_attr( baiglass_setting( 'masonry_columns' ) ) . '"'; } ?>>
		<?php while ( $query->have_posts() ) : $query->the_post(); ?>
			<?php get_template_part( 'template-parts/card', null, array( 'layout' => $layout, 'card_style' => $card_style ) ); ?>
		<?php endwhile; ?>
	</div>
	<?php
	$load_more = 'more' === baiglass_setting( 'feed_pagination' );
	$next_url = '';
	$custom_query = isset( $args['query'] );
	if ( $custom_query ) {
		wp_reset_postdata();
		$page = $args['page'] ?? 1;
		if ( $page < $query->max_num_pages ) {
			$next_url = add_query_arg( 'bai_feed_page', $page + 1, home_url( '/' ) ) . '#articles';
		}
	} elseif ( $load_more && get_next_posts_link() ) {
		$next_url = get_next_posts_page_link();
	}

	if ( $load_more && $next_url ) {
		?>
		<div class="feed-load" data-feed-controls>
			<a class="button tonal" data-feed-load href="<?php echo esc_url( $next_url ); ?>"><?php echo baiglass_icon( 'expand_more' ); ?><?php esc_html_e( 'Load more articles', 'baiglass' ); ?></a>
			<svg class="feed-spinner" data-feed-spinner viewBox="0 0 48 48" aria-hidden="true" focusable="false" hidden>
				<circle cx="24" cy="24" r="20" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" pathLength="100"></circle>
			</svg>
			<span data-feed-status role="status"></span>
		</div>
		<?php
	} elseif ( $custom_query && $query->max_num_pages > 1 ) {
		$base = str_replace( '87654321', '%#%', add_query_arg( 'bai_feed_page', '87654321', home_url( '/' ) ) );
		echo '<nav class="nav-links" aria-label="' . esc_attr__( 'Article list pagination', 'baiglass' ) . '">';
		echo paginate_links( array( 'base' => $base, 'format' => '', 'current' => $page, 'total' => $query->max_num_pages, 'add_fragment' => '#articles' ) );
		echo '</nav>';
	} elseif ( ! $custom_query ) {
		the_posts_pagination( array( 'prev_text' => __( 'Previous', 'baiglass' ), 'next_text' => __( 'Next', 'baiglass' ) ) );
	}
} else {
	?>
	<div class="surface empty-state">
		<?php echo baiglass_icon( is_search() ? 'search_off' : 'article' ); ?>
		<p><?php echo esc_html( is_search() ? __( 'No matching articles.', 'baiglass' ) : __( 'No articles have been published yet.', 'baiglass' ) ); ?></p>
	</div>
<?php }
