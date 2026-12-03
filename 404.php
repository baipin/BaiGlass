<?php get_header(); ?>
<div class="wrap empty-page">
	<section class="surface error-panel" aria-labelledby="error-title">
		<div class="error-banner" aria-hidden="true">
			<span class="error-code">404</span>
		</div>
		<div class="empty-state">
			<?php echo baiglass_icon( 'explore_off' ); ?>
			<h1 id="error-title"><?php esc_html_e( 'Page not found', 'baiglass' ); ?></h1>
			<p><?php esc_html_e( 'Try searching the site or return to the homepage.', 'baiglass' ); ?></p>
			<?php get_search_form( array( 'input_id' => 'error-search' ) ); ?>
			<div class="error-actions">
				<a class="button tonal" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo baiglass_icon( 'home' ); ?><?php esc_html_e( 'Home', 'baiglass' ); ?></a>
				<a class="button subtle" data-error-back href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo baiglass_icon( 'arrow_back' ); ?><?php esc_html_e( 'Back to previous page', 'baiglass' ); ?></a>
			</div>
		</div>
	</section>
</div>
<?php get_footer(); ?>
