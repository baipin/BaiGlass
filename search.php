<?php
get_header();
$term = get_search_query( false );
?>
<section class="wrap feed-section search-page" id="articles" aria-labelledby="feed-title">
	<header class="search-page-heading surface">
		<div class="search-page-title">
			<h1 id="feed-title"><?php esc_html_e( 'Search articles', 'baiglass' ); ?></h1>
			<?php if ( '' !== $term ) : ?>
				<p><?php
				/* translators: %s: search query. */
				echo esc_html( sprintf( __( 'Search results for “%s”', 'baiglass' ), $term ) );
				?></p>
			<?php endif; ?>
		</div>
		<?php get_search_form( array( 'input_id' => 'results-search' ) ); ?>
	</header>
	<?php get_template_part( 'template-parts/feed' ); ?>
</section>
<?php get_footer(); ?>
