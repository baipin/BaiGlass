<?php
?>
<div class="home-sidebar-slot" data-home-sidebar-slot data-default-collapsed="<?php echo baiglass_setting( 'home_sidebar_collapsed' ) ? 'true' : 'false'; ?>">
<div class="desktop-sidebar-anchor" data-sidebar-anchor>
<button class="icon-button desktop-sidebar-toggle" type="button" data-sidebar-toggle aria-controls="home-sidebar-content" aria-expanded="true" hidden>
	<span class="screen-reader-text"><?php esc_html_e( 'Toggle homepage sidebar', 'baiglass' ); ?></span>
	<?php echo baiglass_icon( 'view_sidebar' ); ?>
</button>
</div>
<aside id="home-sidebar-content" class="home-sidebar" data-home-sidebar aria-label="<?php esc_attr_e( 'Homepage sidebar', 'baiglass' ); ?>">
	<?php get_template_part( 'template-parts/profile' ); ?>
	<?php baiglass_home_widgets(); ?>
</aside>
</div>
<button class="icon-button material-fab home-sidebar-fab" type="button" data-open="home-widgets" aria-controls="home-widgets" aria-label="<?php esc_attr_e( 'Open homepage sidebar', 'baiglass' ); ?>">
	<?php echo baiglass_icon( 'widgets' ); ?>
</button>
<dialog id="home-widgets" class="dialog drawer home-widgets" aria-labelledby="home-widgets-title">
	<div class="dialog-heading">
		<h2 id="home-widgets-title"><?php esc_html_e( 'Homepage sidebar', 'baiglass' ); ?></h2>
		<button type="button" class="icon-button" data-close aria-label="<?php esc_attr_e( 'Close', 'baiglass' ); ?>"><?php echo baiglass_icon( 'close' ); ?></button>
	</div>
</dialog>
