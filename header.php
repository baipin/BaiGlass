<!doctype html>
<html <?php language_attributes(); ?> data-mode="<?php echo esc_attr( baiglass_setting( 'mode' ) ); ?>" data-oled="<?php echo baiglass_setting( 'oled' ) ? '1' : '0'; ?>">
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body id="top" <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#main"><?php esc_html_e( 'Skip to content', 'baiglass' ); ?></a>
<?php
$split_home = baiglass_is_split_home();
$drawer_navigation = $split_home && baiglass_setting( 'split_drawer_nav' );
?>
<header class="site-bar<?php if ( $drawer_navigation ) { echo ' menu-drawer-only'; } ?>">
	<div class="bar-inner wrap">
		<div class="bar-content">
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="icon-button menu-toggle" data-open="navigation" aria-controls="navigation" aria-label="<?php esc_attr_e( 'Open navigation', 'baiglass' ); ?>"><?php echo baiglass_icon( 'menu' ); ?></a>
		<div class="bar-brand">
			<div class="site-brand" data-bar-brand><?php baiglass_render_site_brand(); ?></div>
			<?php if ( ! is_front_page() ) : ?><span class="bar-page-title" data-bar-page-title aria-hidden="true"></span><?php endif; ?>
		</div>
		<?php if ( ! $drawer_navigation ) : ?>
		<nav class="desktop-nav" aria-label="<?php esc_attr_e( 'Main navigation', 'baiglass' ); ?>">
			<?php wp_nav_menu( array( 'theme_location' => 'primary', 'container' => false, 'menu_id' => 'baiglass-primary-menu', 'menu_class' => 'main-menu', 'fallback_cb' => 'baiglass_page_menu', 'depth' => 0 ) ); ?>
		</nav>
		<?php endif; ?>
		<div class="bar-actions">
			<a class="icon-button" href="<?php echo esc_url( home_url( '/?s=' ) ); ?>" data-search-open<?php if ( $split_home ) { echo ' data-split-search-trigger inert'; } ?> data-label-close="<?php esc_attr_e( 'Close search', 'baiglass' ); ?>" aria-controls="top-search" aria-expanded="false" aria-label="<?php esc_attr_e( 'Search', 'baiglass' ); ?>"><?php echo baiglass_icon( 'search' ); ?></a>
			<?php if ( 'always-dark' !== baiglass_setting( 'mode' ) ) : ?>
				<button class="icon-button appearance-toggle" type="button" data-appearance-toggle aria-pressed="false" aria-label="<?php esc_attr_e( 'Dark mode', 'baiglass' ); ?>"><?php echo baiglass_icon( 'dark_mode' ); ?></button>
			<?php endif; ?>
			<div class="sidebar-toolbar-dock" data-sidebar-dock></div>
		</div>
		</div>
		<div id="top-search" class="top-search" hidden inert>
			<?php get_search_form( array( 'input_id' => 'live-search', 'top_bar' => true, 'search_view' => true ) ); ?>
			<div class="top-search-panel" hidden data-search-panel>
				<p class="search-status" data-search-status role="status"></p>
				<ul class="search-suggestions" data-search-results></ul>
			</div>
		</div>
	</div>
</header>
<mdui-linear-progress class="page-loading-bar" aria-hidden="true"></mdui-linear-progress>
<div class="offline-banner" data-offline hidden></div>
<main id="main" tabindex="-1">
