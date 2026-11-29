<!doctype html>
<html <?php language_attributes(); ?> data-mode="<?php echo esc_attr( baiglass_setting( 'mode' ) ); ?>" data-oled="<?php echo baiglass_setting( 'oled' ) ? '1' : '0'; ?>">
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<script>
(() => {
	const root = document.documentElement;
	if (document.readyState !== 'complete') {
		root.classList.add('bai-page-loading');
		window.addEventListener('load', () => root.classList.remove('bai-page-loading'), { once: true });
		window.addEventListener('pageshow', () => root.classList.remove('bai-page-loading'), { once: true });
	}
	const fallback = root.dataset.mode;
	let mode = fallback;
	try {
		const site = <?php echo wp_json_encode( home_url( '/' ), JSON_HEX_TAG ); ?>;
		const consentRequired = <?php echo baiglass_setting( 'cookie' ) ? 'true' : 'false'; ?>;
		if (fallback !== 'always-dark' && (!consentRequired || localStorage.getItem('baiglass:' + site + 'consent') === 'yes')) {
			mode = localStorage.getItem('baiglass-appearance:' + site) || fallback;
		}
	} catch {}
	root.dataset.appearance = mode === 'always-dark' || mode === 'dark' || (mode === 'auto' && matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light';
})();
</script>
<?php wp_head(); ?>
</head>
<body id="top" <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#main"><?php esc_html_e( 'Skip to content', 'baiglass' ); ?></a>
<header class="site-bar">
	<div class="bar-inner wrap">
		<div class="bar-content">
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="icon-button menu-toggle" data-open="navigation" aria-controls="navigation" aria-label="<?php esc_attr_e( 'Open navigation', 'baiglass' ); ?>"><?php echo baiglass_icon( 'menu' ); ?></a>
		<div class="site-brand"><?php baiglass_render_site_brand(); ?></div>
		<nav class="desktop-nav" aria-label="<?php esc_attr_e( 'Main navigation', 'baiglass' ); ?>">
			<?php wp_nav_menu( array( 'theme_location' => 'primary', 'container' => false, 'menu_id' => 'baiglass-primary-menu', 'menu_class' => 'main-menu', 'fallback_cb' => 'baiglass_page_menu', 'depth' => 0 ) ); ?>
		</nav>
		<div class="bar-actions">
			<a class="icon-button" href="<?php echo esc_url( home_url( '/?s=' ) ); ?>" data-search-open data-label-close="<?php esc_attr_e( 'Close search', 'baiglass' ); ?>" aria-controls="top-search" aria-expanded="false" aria-label="<?php esc_attr_e( 'Search', 'baiglass' ); ?>"><?php echo baiglass_icon( 'search' ); ?></a>
			<?php if ( 'always-dark' !== baiglass_setting( 'mode' ) ) : ?>
				<button class="icon-button appearance-toggle" type="button" data-appearance-toggle aria-pressed="false" aria-label="<?php esc_attr_e( 'Dark mode', 'baiglass' ); ?>"><?php echo baiglass_icon( 'dark_mode' ); ?></button>
			<?php endif; ?>
			<div class="sidebar-toolbar-dock" data-sidebar-dock></div>
		</div>
		</div>
		<div id="top-search" class="top-search" hidden inert>
			<?php get_search_form( array( 'input_id' => 'live-search', 'top_bar' => true ) ); ?>
			<div class="top-search-panel" hidden data-search-panel>
				<p class="search-status" data-search-status role="status"></p>
				<ul class="search-results" data-search-results></ul>
			</div>
		</div>
	</div>
</header>
<div class="page-loading-bar" aria-hidden="true"></div>
<div class="offline-banner" data-offline hidden></div>
<main id="main" tabindex="-1">
