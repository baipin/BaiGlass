<?php
function baiglass_close_dialog( $autofocus = false ) {
	?>
	<button class="icon-button dialog-close" type="button" data-close<?php if ( $autofocus ) { echo ' autofocus'; } ?> aria-label="<?php esc_attr_e( 'Close', 'baiglass' ); ?>"><?php echo baiglass_icon( 'close' ); ?></button>
	<?php
}
?>
<dialog id="navigation" class="dialog drawer drawer-left" aria-labelledby="navigation-title">
	<div class="dialog-heading"><?php baiglass_close_dialog( true ); ?><h2 id="navigation-title" class="site-brand"><?php baiglass_render_site_brand(); ?></h2></div>
	<div class="navigation-profile"><?php get_template_part( 'template-parts/profile' ); ?></div>
	<div class="navigation-tabs" data-navigation-tabs role="tablist" aria-labelledby="navigation-title" hidden>
		<button id="drawer-menu-tab" type="button" role="tab" aria-controls="drawer-menu-panel" aria-selected="true"><?php echo baiglass_icon( 'menu' ); ?><?php esc_html_e( 'Menu', 'baiglass' ); ?></button>
		<button id="drawer-outline-tab" type="button" role="tab" aria-controls="drawer-outline-panel" aria-selected="false" tabindex="-1"><?php echo baiglass_icon( 'toc' ); ?><?php esc_html_e( 'On this page', 'baiglass' ); ?></button>
	</div>
	<div id="drawer-menu-panel">
	<nav aria-labelledby="navigation-title">
		<?php wp_nav_menu( array( 'theme_location' => has_nav_menu( 'drawer' ) ? 'drawer' : 'primary', 'container' => false, 'menu_id' => 'baiglass-drawer-menu', 'menu_class' => 'main-menu', 'fallback_cb' => 'baiglass_page_menu', 'depth' => 0 ) ); ?>
	</nav>
	</div>
	<div id="drawer-outline-panel" data-drawer-outline-slot hidden></div>
</dialog>
<?php
$inner_sidebar = baiglass_setting( 'inner_sidebar' );
$use_inner_sidebar = ! is_front_page() && 'hidden' !== $inner_sidebar;
$shared_widgets = $use_inner_sidebar && 'shared' === $inner_sidebar;
$split_home = baiglass_is_split_home();
if ( $split_home || $use_inner_sidebar || ( is_front_page() && baiglass_setting( 'widgets' ) && is_active_sidebar( 'baiglass-tools' ) ) ) :
?>
<button class="icon-button material-fab widget-toggle" type="button" data-open="tools" aria-label="<?php esc_attr_e( 'Open widgets', 'baiglass' ); ?>"><?php echo baiglass_icon( 'widgets' ); ?></button>
<dialog id="tools" class="dialog drawer" aria-labelledby="tools-title">
	<div class="dialog-heading"><h2 id="tools-title"><?php esc_html_e( 'Widgets', 'baiglass' ); ?></h2><?php baiglass_close_dialog(); ?></div>
	<?php
	if ( $split_home ) {
		?>
		<aside class="home-sidebar" aria-labelledby="tools-title">
			<?php get_template_part( 'template-parts/profile' ); ?>
			<?php baiglass_home_widgets(); ?>
		</aside>
		<?php
	} elseif ( $shared_widgets ) {
		baiglass_home_widgets();
	} elseif ( ! dynamic_sidebar( 'baiglass-tools' ) ) {
		baiglass_home_widgets( false );
	}
	?>
</dialog>
<?php endif; ?>
<?php if ( baiglass_setting( 'lightbox' ) && is_singular() ) : ?>
<dialog id="lightbox" class="dialog lightbox" aria-label="<?php esc_attr_e( 'Image preview', 'baiglass' ); ?>">
	<div class="lightbox-tools">
		<button class="icon-button" type="button" data-lightbox-zoom="out" aria-label="<?php esc_attr_e( 'Zoom out', 'baiglass' ); ?>"><?php echo baiglass_icon( 'remove' ); ?></button>
		<button class="icon-button" type="button" data-lightbox-zoom="reset" aria-label="<?php esc_attr_e( 'Reset zoom', 'baiglass' ); ?>"><?php echo baiglass_icon( 'center_focus_strong' ); ?></button>
		<button class="icon-button" type="button" data-lightbox-zoom="in" aria-label="<?php esc_attr_e( 'Zoom in', 'baiglass' ); ?>"><?php echo baiglass_icon( 'add' ); ?></button>
		<?php baiglass_close_dialog(); ?>
	</div>
	<div class="lightbox-viewport" tabindex="0" role="region" aria-label="<?php esc_attr_e( 'Image preview', 'baiglass' ); ?>"><div class="lightbox-image"><img alt=""></div></div>
	<?php if ( baiglass_setting( 'lightbox_caption' ) ) : ?><p class="lightbox-caption" hidden></p><?php endif; ?>
</dialog>
<?php endif; ?>
<?php if ( baiglass_setting( 'cookie' ) ) : ?>
<aside class="surface cookie-banner" data-cookie hidden>
	<p><?php esc_html_e( 'This site can save your appearance and reading position in this browser.', 'baiglass' ); ?></p>
	<button type="button" class="button filled" data-consent><?php esc_html_e( 'Allow', 'baiglass' ); ?></button>
	<button type="button" class="button tonal" data-decline><?php esc_html_e( 'Decline', 'baiglass' ); ?></button>
</aside>
<?php endif; ?>
<mdui-snackbar data-toast role="status" auto-close-delay="2700" style="--z-index: 18"></mdui-snackbar>
