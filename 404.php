<?php get_header(); ?>
<section class="wrap empty-page">
	<div class="surface empty-state">
		<?php echo baiglass_icon( 'explore_off' ); ?>
		<h1><?php esc_html_e( 'Page not found', 'baiglass' ); ?></h1>
		<p><?php esc_html_e( 'Try searching the site or return to the homepage.', 'baiglass' ); ?></p>
		<?php get_search_form(); ?>
		<a class="button tonal" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'baiglass' ); ?></a>
	</div>
</section>
<?php get_footer(); ?>
