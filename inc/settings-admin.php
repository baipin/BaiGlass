<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', function () {
	$settings_hook = add_menu_page( 'BaiGlass', 'BaiGlass', 'edit_theme_options', 'baiglass', 'baiglass_settings_page', 'dashicons-layout', 61 );
	add_submenu_page( 'baiglass', __( 'BaiGlass settings', 'baiglass' ), __( 'Settings', 'baiglass' ), 'edit_theme_options', 'baiglass', 'baiglass_settings_page' );
	if ( function_exists( 'baiglass_map_admin_page' ) ) {
		add_submenu_page( 'baiglass', __( 'Map settings', 'baiglass' ), __( 'Map settings', 'baiglass' ), 'edit_theme_options', 'baiglass-map', 'baiglass_map_admin_page' );
	}
	add_submenu_page( 'baiglass', __( 'About BaiGlass', 'baiglass' ), __( 'About', 'baiglass' ), 'edit_theme_options', 'baiglass-about', 'baiglass_about_page' );

	add_action( 'admin_enqueue_scripts', function ( $screen ) use ( $settings_hook ) {
		if ( $screen !== $settings_hook ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_script( 'baiglass-article-options', get_theme_file_uri( 'assets/article-options.js' ), array( 'jquery', 'wp-color-picker' ), wp_get_theme( get_template() )->get( 'Version' ), true );
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'baiglass-settings', baiglass_asset_uri( 'assets/settings.css' ), array(), null );
		wp_enqueue_script(
			'baiglass-settings', baiglass_asset_uri( 'assets/settings.js' ),
			array( 'jquery', 'wp-color-picker', 'media-editor' ),
			null, true
		);
	} );
} );

function baiglass_theme_update_notice() {
	if ( ! current_user_can( 'update_themes' ) ) {
		return;
	}

	$theme = wp_get_theme( get_template() );
	$updates = get_site_transient( 'update_themes' );
	$update = $updates->response[ $theme->get_stylesheet() ] ?? array();
	$version = $update['new_version'] ?? '';
	if ( ! is_string( $version ) || '' === $version || ! version_compare( $version, $theme->get( 'Version' ), '>' ) ) {
		return;
	}

	/* translators: %s: new theme version. */
	$message = sprintf( esc_html__( 'BaiGlass %s is available.', 'baiglass' ), esc_html( $version ) );
	$stylesheet = $theme->get_stylesheet();
	$url = add_query_arg( array( 'action' => 'upgrade-theme', 'theme' => $stylesheet ), network_admin_url( 'update.php' ) );
	$url = wp_nonce_url( $url, 'upgrade-theme_' . $stylesheet );
	$message .= ' <a href="' . esc_url( $url ) . '">' . esc_html__( 'Update BaiGlass', 'baiglass' ) . '</a>';
	wp_admin_notice( $message, array( 'type' => 'info', 'dismissible' => true ) );
}
add_action( 'admin_notices', 'baiglass_theme_update_notice' );
add_action( 'network_admin_notices', 'baiglass_theme_update_notice' );

function baiglass_about_page() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$theme = wp_get_theme( get_template() );
	$directory_edition = defined( 'BAIGLASS_WORDPRESS_ORG' ) && BAIGLASS_WORDPRESS_ORG;
	$registry = WP_Block_Type_Registry::get_instance();
	$blocks_available = true;
	$shortcodes_available = true;
	foreach ( array( 'table', 'fold', 'warning', 'progress', 'github', 'post', 'ad' ) as $feature ) {
		$blocks_available = $blocks_available && $registry->is_registered( 'baiglass/' . $feature );
		$shortcodes_available = $shortcodes_available && shortcode_exists( 'bai_' . $feature );
	}
	$blocks_available = $blocks_available && $registry->is_registered( 'baiglass/author' );
	$shortcodes_available = $shortcodes_available && shortcode_exists( 'bai_author' );
	$requirements_met = version_compare( get_bloginfo( 'version' ), $theme->get( 'RequiresWP' ), '>=' )
		&& version_compare( PHP_VERSION, $theme->get( 'RequiresPHP' ), '>=' );
	$checks = array(
		__( 'Runtime requirements', 'baiglass' ) => $requirements_met,
		__( 'Custom blocks', 'baiglass' ) => $blocks_available,
		__( 'Shortcodes', 'baiglass' ) => $shortcodes_available,
	);
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'About BaiGlass', 'baiglass' ); ?></h1>
		<p>
			<a class="button" href="https://github.com/baipin/BaiGlass">GitHub</a>
			<a class="button" href="https://baipon.com"><?php esc_html_e( 'Baipin homepage', 'baiglass' ); ?></a>
			<a class="button" href="https://baipin.pw/projects/baiglass.html"><?php esc_html_e( 'Theme homepage', 'baiglass' ); ?></a>
			<a class="button" href="https://baipin.pw/donate"><?php esc_html_e( 'Donate', 'baiglass' ); ?></a>
			<?php if ( $directory_edition ) : ?>
				<a class="button" href="https://wordpress.org/plugins/baiglass-content/" target="_blank" rel="noopener noreferrer">BaiGlass Content</a>
			<?php endif; ?>
		</p>
		<?php if ( $directory_edition && ( ! $blocks_available || ! $shortcodes_available ) ) : ?>
			<div class="notice notice-info inline">
				<p><?php esc_html_e( 'The WordPress.org edition uses BaiGlass Content for custom blocks and shortcodes. Install and activate the plugin to enable these features.', 'baiglass' ); ?></p>
			</div>
		<?php endif; ?>
		<h2 id="baiglass-versions"><?php esc_html_e( 'Version information', 'baiglass' ); ?></h2>
		<table class="widefat striped fixed" aria-labelledby="baiglass-versions">
			<tbody>
				<tr>
					<th scope="row" class="row-title"><?php esc_html_e( 'Theme edition', 'baiglass' ); ?></th>
					<td><?php echo $directory_edition ? 'WordPress.org' : 'GitHub'; ?></td>
				</tr>
				<tr>
					<th scope="row" class="row-title">BaiGlass</th>
					<td><?php echo esc_html( $theme->get( 'Version' ) ); ?></td>
				</tr>
				<tr>
					<th scope="row" class="row-title">WordPress</th>
					<td><?php echo esc_html( get_bloginfo( 'version' ) ); ?></td>
				</tr>
				<tr>
					<th scope="row" class="row-title">PHP</th>
					<td><?php echo esc_html( PHP_VERSION ); ?></td>
				</tr>
			</tbody>
		</table>
		<?php baiglass_installation_count_section(); ?>
		<h2 id="baiglass-checks"><?php esc_html_e( 'System checks', 'baiglass' ); ?></h2>
		<table class="widefat striped fixed" aria-labelledby="baiglass-checks">
			<tbody>
				<?php foreach ( $checks as $label => $available ) : ?>
					<tr>
						<th scope="row" class="row-title"><?php echo esc_html( $label ); ?></th>
						<td><?php echo $available ? esc_html__( 'Available', 'baiglass' ) : esc_html__( 'Unavailable', 'baiglass' ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<h2><?php esc_html_e( 'Icons in menus, article notes and the footer', 'baiglass' ); ?></h2>
		<p><?php esc_html_e( 'BaiGlass uses Material Symbols Outlined for theme and MDUI icons. Copy the complete span from the icon library.', 'baiglass' ); ?> <a href="https://fonts.google.com/icons?icon.set=Material+Symbols" target="_blank" rel="noopener noreferrer">Google Fonts Icons</a> &middot; <a href="https://www.mdui.org/zh-cn/docs/2/components/icon" target="_blank" rel="noopener noreferrer">MDUI 2 Icon</a></p>
		<ul class="ul-disc">
			<li><?php esc_html_e( 'In Appearance → Menus, expand the menu item, paste the code before its Navigation Label text, and save.', 'baiglass' ); ?></li>
			<li><?php esc_html_e( 'In BaiGlass settings, paste the same code into the end-of-article note or footer HTML.', 'baiglass' ); ?></li>
		</ul>
		<p><code>&lt;span class="material-symbols-outlined"&gt;home&lt;/span&gt;</code></p>
		<p><code>&lt;span class="material-icons"&gt;home&lt;/span&gt;</code> <code>&lt;mdui-icon name="home"&gt;&lt;/mdui-icon&gt;</code></p>
		<p><?php esc_html_e( 'Legacy icon class names use the outlined font. If an old numeric glyph is missing, replace it with the icon name from the library.', 'baiglass' ); ?></p>
		<?php baiglass_shortcode_documentation(); ?>
	</div>
	<?php
}

function baiglass_shortcode_documentation() {
	$examples = array(
		array( '[bai_fold title="Details" open="true"]…[/bai_fold]', __( 'Foldable content', 'baiglass' ) ),
		array( '[bai_warning type="info" title="Note"]…[/bai_warning]', __( 'Notice types: warning, error, or info.', 'baiglass' ) ),
		array( '[bai_progress]65[/bai_progress]', __( 'Progress percentage from 0 to 100.', 'baiglass' ) ),
		array( "[bai_table header=\"true\" hover=\"true\"]\nA\nB\n-----\n1\n2\n[/bai_table]", __( 'Put each cell on its own line and separate rows with five hyphens.', 'baiglass' ) ),
		array( '[bai_github author="WordPress" project="wordpress-develop"]', __( 'GitHub repository card', 'baiglass' ) ),
		array( '[bai_post]' . home_url( '/example/' ) . '[/bai_post]', __( 'Article card', 'baiglass' ) ),
		array( '[bai_author id="123"]', __( 'Shows the selected author’s avatar, bio and public social links. Replace 123 with their WordPress user ID.', 'baiglass' ) ),
		array( '[bai_ad]', __( 'Displays the advertisement configured in BaiGlass settings.', 'baiglass' ) ),
	);
	?>
	<h2 id="baiglass-shortcodes"><?php esc_html_e( 'Shortcode guide', 'baiglass' ); ?></h2>
	<p><?php esc_html_e( 'You can use the following shortcodes anywhere in the classic editor or block editor. The same features are also available as blocks for easier use.', 'baiglass' ); ?></p>
	<table class="widefat striped" aria-labelledby="baiglass-shortcodes">
		<thead><tr><th scope="col"><?php esc_html_e( 'Shortcode example', 'baiglass' ); ?></th><th scope="col"><?php esc_html_e( 'Description', 'baiglass' ); ?></th></tr></thead>
		<tbody>
			<?php foreach ( $examples as list( $example, $description ) ) : ?>
				<tr><td><code style="white-space: pre-wrap; overflow-wrap: anywhere"><?php echo esc_html( $example ); ?></code></td><td><?php echo esc_html( $description ); ?></td></tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}

add_action( 'admin_menu', static function () {
	global $pagenow;
	if ( 'admin.php' !== $pagenow || ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$page = isset( $_GET['page'] ) && is_string( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	$section = substr( $page, strlen( 'baiglass-' ) );
	if ( 0 === strpos( $page, 'baiglass-' ) && isset( baiglass_setting_sections()[ $section ] ) ) {
		wp_safe_redirect( baiglass_settings_url( $section ) );
		exit;
	}
}, 9 );

function baiglass_settings_url( $section ) {
	return add_query_arg( 'tab', $section, admin_url( 'admin.php?page=baiglass' ) );
}

function baiglass_settings_page() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}

	$settings = baiglass_settings();
	$sections = baiglass_setting_sections();
	$section = isset( $_GET['tab'] ) && is_string( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
	if ( ! isset( $sections[ $section ] ) ) {
		$section = 'homepage';
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'BaiGlass settings', 'baiglass' ); ?></h1>
		<nav class="nav-tab-wrapper bai-settings-tabs" data-bai-settings-tabs data-default-tab="homepage" aria-label="<?php esc_attr_e( 'BaiGlass settings', 'baiglass' ); ?>">
			<?php foreach ( $sections as $key => list( $tab_title ) ) :
				$url = baiglass_settings_url( $key );
				?>
				<a id="<?php echo esc_attr( 'baiglass-tab-' . $key ); ?>" data-bai-tab="<?php echo esc_attr( $key ); ?>" class="nav-tab<?php if ( $key === $section ) { echo ' nav-tab-active'; } ?>" href="<?php echo esc_url( $url ); ?>"<?php if ( $key === $section ) : ?> aria-current="page"<?php endif; ?>><?php echo esc_html( $tab_title ); ?></a>
			<?php endforeach; ?>
		</nav>
		<?php if ( 'homepage' === $section ) : ?>
			<?php if ( isset( $_GET['baiglass-imported'] ) && is_string( $_GET['baiglass-imported'] ) ) :
				$count = absint( $_GET['baiglass-imported'] );
				?>
				<div class="notice notice-info is-dismissible"><p>
					<?php
					if ( $count ) {
						echo esc_html__( 'Settings imported', 'baiglass' ) . ' (' . esc_html( number_format_i18n( $count ) ) . ').';
					} else {
						esc_html_e( 'There were no new compatible settings to import.', 'baiglass' );
					}
					?>
				</p></div>
			<?php endif; ?>
		<?php endif; ?>
		<?php if ( isset( $_GET['settings-updated'] ) && '1' === $_GET['settings-updated'] ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'baiglass' ); ?></p></div>
		<?php endif; ?>
		<?php foreach ( $sections as $key => list( $title, $names ) ) : ?>
			<section id="<?php echo esc_attr( 'baiglass-panel-' . $key ); ?>" data-bai-settings-panel="<?php echo esc_attr( $key ); ?>"<?php if ( $key !== $section ) : ?> hidden<?php endif; ?>>
				<h2><?php echo esc_html( $title ); ?></h2>
				<?php if ( 'homepage' === $key ) : ?>
					<?php if ( baiglass_legacy_options() ) : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="baiglass_import">
							<?php wp_nonce_field( 'baiglass_import' ); ?>
							<?php submit_button( __( 'Import previous theme settings', 'baiglass' ), 'secondary', 'baiglass-import-submit', false ); ?>
							<p class="description"><?php esc_html_e( 'Copies compatible settings, menu assignments and widgets into unset BaiGlass fields.', 'baiglass' ); ?></p>
						</form>
					<?php endif; ?>
				<?php endif; ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="baiglass_save_settings">
					<input type="hidden" name="section" value="<?php echo esc_attr( $key ); ?>">
					<?php wp_nonce_field( 'baiglass_save_settings_' . $key, 'baiglass_settings_nonce_' . $key ); ?>
					<table class="form-table" role="presentation"><tbody>
						<?php foreach ( $names as $name ) : ?>
							<?php if ( 'raw_html' === $settings[ $name ][2] && ! current_user_can( 'unfiltered_html' ) ) { continue; } ?>
							<?php $visibility = baiglass_setting_visibility( $name ); ?>
							<tr<?php if ( $visibility ) : ?> data-bai-setting-source="<?php echo esc_attr( $visibility[0] ); ?>" data-bai-setting-values="<?php echo esc_attr( implode( ' ', $visibility[1] ) ); ?>"<?php endif; ?>><?php baiglass_settings_field( $name, $settings[ $name ] ); ?></tr>
						<?php endforeach; ?>
					</tbody></table>
					<?php submit_button( null, 'primary', 'baiglass-save-' . $key ); ?>
				</form>
			</section>
		<?php endforeach; ?>
	</div>
	<?php
}

function baiglass_settings_field( $name, $definition ) {
	list( $label, $default, $type ) = $definition;
	$id = 'baiglass-' . $name;
	$field = 'baiglass[' . $name . ']';
	$value = baiglass_setting( $name );
	$description = baiglass_setting_description( $name );
	$single_checkbox = 'bar_dark_surface' === $name;
	?>
	<th scope="row">
		<?php if ( ! $single_checkbox && in_array( $type, array( 'image', 'contacts', 'checkbox' ), true ) ) : ?>
			<span id="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></span>
		<?php else : ?>
			<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
		<?php endif; ?>
	</th>
	<td>
		<?php if ( $single_checkbox ) : ?>
			<input type="hidden" name="<?php echo esc_attr( $field ); ?>" value="0">
			<input type="checkbox" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $field ); ?>" value="1" <?php checked( $value ); ?>>
		<?php elseif ( 'checkbox' === $type ) : ?>
			<fieldset id="<?php echo esc_attr( $id . '-choices' ); ?>" class="bai-setting-radio" aria-labelledby="<?php echo esc_attr( $id ); ?>"<?php if ( $description ) : ?> aria-describedby="<?php echo esc_attr( $id . '-description' ); ?>"<?php endif; ?>>
				<label><input type="radio" name="<?php echo esc_attr( $field ); ?>" value="1" <?php checked( (bool) $value ); ?>> <?php esc_html_e( 'Enabled', 'baiglass' ); ?></label>
				<label><input type="radio" name="<?php echo esc_attr( $field ); ?>" value="0" <?php checked( ! $value ); ?>> <?php esc_html_e( 'Disabled', 'baiglass' ); ?></label>
			</fieldset>
		<?php elseif ( 'select' === $type && baiglass_layout_has_preview( $name ) ) : ?>
			<fieldset id="<?php echo esc_attr( $id ); ?>" class="bai-layout-options bai-layout-<?php echo esc_attr( $name ); ?>">
				<legend class="screen-reader-text"><?php echo esc_html( $label ); ?></legend>
				<?php foreach ( $definition[3] as $key => $text ) : ?>
					<label class="bai-layout-choice">
						<input type="radio" name="<?php echo esc_attr( $field ); ?>" value="<?php echo esc_attr( $key ); ?>" <?php checked( $value, $key ); ?>>
						<?php baiglass_layout_sketch( $key ); ?>
						<span><?php echo esc_html( $text ); ?></span>
					</label>
				<?php endforeach; ?>
			</fieldset>
		<?php elseif ( baiglass_color_has_preview( $name ) ) : ?>
			<fieldset id="<?php echo esc_attr( $id ); ?>" class="bai-color-options">
				<legend class="screen-reader-text"><?php echo esc_html( $label ); ?></legend>
				<?php foreach ( $definition[3] as $key => $text ) : ?>
					<label class="bai-color-choice">
						<input type="radio" name="<?php echo esc_attr( $field ); ?>" value="<?php echo esc_attr( $key ); ?>" <?php checked( $value, $key ); ?>>
						<?php baiglass_color_choice_preview( $key ); ?>
						<span><?php echo esc_html( $text ); ?></span>
					</label>
				<?php endforeach; ?>
			</fieldset>
		<?php elseif ( 'select' === $type ) : ?>
			<select name="<?php echo esc_attr( $field ); ?>" id="<?php echo esc_attr( $id ); ?>">
				<?php foreach ( $definition[3] as $key => $text ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $value, $key ); ?>><?php echo esc_html( $text ); ?></option>
				<?php endforeach; ?>
			</select>
		<?php elseif ( 'hero_percent' === $type ) : ?>
			<input type="number" min="20" max="100" required name="<?php echo esc_attr( $field ); ?>" id="<?php echo esc_attr( $id ); ?>" value="<?php echo esc_attr( $value ); ?>"> %
		<?php elseif ( 'logo_size' === $type ) : ?>
			<input type="number" min="32" max="80" required name="<?php echo esc_attr( $field ); ?>" id="<?php echo esc_attr( $id ); ?>" value="<?php echo esc_attr( $value ); ?>"> px
		<?php elseif ( 'count' === $type ) : ?>
			<input type="number" min="1" max="12" required name="<?php echo esc_attr( $field ); ?>" id="<?php echo esc_attr( $id ); ?>" value="<?php echo esc_attr( $value ); ?>">
		<?php elseif ( 'footer_html' === $type ) : ?>
			<textarea class="large-text code" rows="6" name="<?php echo esc_attr( $field ); ?>" id="<?php echo esc_attr( $id ); ?>"><?php echo esc_textarea( $value ); ?></textarea>
			<div class="bai-footer-icon-picker" data-footer-picker data-target="<?php echo esc_attr( $id ); ?>">
				<p class="description"><?php esc_html_e( 'Insert a social icon at the cursor position.', 'baiglass' ); ?></p>
				<?php foreach ( baiglass_social_platforms() as $key => $platform ) : ?>
					<button type="button" class="button" data-footer-icon="<?php echo esc_attr( $key ); ?>" title="<?php echo esc_attr( $platform[0] ); ?>"><?php echo baiglass_social_icon( $key ); ?><span class="screen-reader-text"><?php echo esc_html( $platform[0] ); ?></span></button>
				<?php endforeach; ?>
			</div>
		<?php elseif ( in_array( $type, array( 'textarea', 'raw_html' ), true ) ) : ?>
			<textarea class="large-text" rows="4" name="<?php echo esc_attr( $field ); ?>" id="<?php echo esc_attr( $id ); ?>"><?php echo esc_textarea( $value ); ?></textarea>
		<?php elseif ( 'color' === $type ) : ?>
			<input type="text" class="bai-color" name="<?php echo esc_attr( $field ); ?>" id="<?php echo esc_attr( $id ); ?>" value="<?php echo esc_attr( $value ); ?>" data-default-color="<?php echo esc_attr( $default ); ?>">
		<?php elseif ( 'image' === $type ) : ?>
			<div role="group" aria-labelledby="<?php echo esc_attr( $id ); ?>" data-bai-media>
				<input type="hidden" name="<?php echo esc_attr( $field ); ?>" value="<?php echo esc_url( $value ); ?>">
				<p><img alt="" style="max-width: min(100%, 360px); height: auto;" <?php if ( $value ) : ?>src="<?php echo esc_url( $value ); ?>"<?php else : ?>hidden<?php endif; ?>></p>
				<button type="button" class="button" data-bai-choose><?php esc_html_e( 'Choose image', 'baiglass' ); ?></button>
				<button type="button" class="button" data-bai-clear <?php if ( ! $value ) { echo 'hidden'; } ?>><?php esc_html_e( 'Use default image', 'baiglass' ); ?></button>
			</div>
		<?php elseif ( 'signature' === $type ) : ?>
			<?php baiglass_signature_pad( $value, $field ); ?>
		<?php elseif ( 'contacts' === $type ) : ?>
			<?php baiglass_contact_fields( $value, $id ); ?>
		<?php else : ?>
			<input type="text" class="regular-text" name="<?php echo esc_attr( $field ); ?>" id="<?php echo esc_attr( $id ); ?>" value="<?php echo esc_attr( $value ); ?>">
		<?php endif; ?>
		<?php if ( $description ) : ?>
			<p class="description" id="<?php echo esc_attr( $id . '-description' ); ?>"><?php echo esc_html( $description ); ?></p>
		<?php endif; ?>
	</td>
	<?php
}

add_action( 'admin_post_baiglass_save_settings', function () {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to edit theme settings.', 'baiglass' ), '', array( 'response' => 403 ) );
	}
	$section = isset( $_POST['section'] ) && is_string( $_POST['section'] ) ? sanitize_key( wp_unslash( $_POST['section'] ) ) : '';
	$sections = baiglass_setting_sections();
	if ( ! isset( $sections[ $section ] ) ) {
		wp_safe_redirect( admin_url( 'admin.php?page=baiglass' ) );
		exit;
	}
	$nonce_field = 'baiglass_settings_nonce_' . $section;
	check_admin_referer( 'baiglass_save_settings_' . $section, isset( $_POST[ $nonce_field ] ) ? $nonce_field : '_wpnonce' );

	$submitted = isset( $_POST['baiglass'] ) && is_array( $_POST['baiglass'] ) ? wp_unslash( $_POST['baiglass'] ) : array();
	$settings = baiglass_settings();
	foreach ( $sections[ $section ][1] as $name ) {
		$definition = $settings[ $name ];
		if ( 'raw_html' === $definition[2] && ! current_user_can( 'unfiltered_html' ) ) {
			continue;
		}
		if ( 'contacts' === $definition[2] ) {
			set_theme_mod( 'baiglass_' . $name, baiglass_sanitize_contacts( $submitted[ $name ] ?? array() ) );
		} elseif ( array_key_exists( $name, $submitted ) && is_string( $submitted[ $name ] ) ) {
			set_theme_mod( 'baiglass_' . $name, baiglass_sanitize_setting( $name, $submitted[ $name ], $definition ) );
		}
	}

	wp_safe_redirect( add_query_arg( 'settings-updated', '1', baiglass_settings_url( $section ) ) );
	exit;
} );
