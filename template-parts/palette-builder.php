<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$photo = 'plain' !== baiglass_setting( 'home' ) ? baiglass_home_cover_sources()['src'] : '';
?>
<details class="bai-palette-builder" data-bai-palette
	data-photo-url="<?php echo esc_url( $photo ); ?>"
	data-photo-module="<?php echo esc_url( baiglass_asset_uri( 'assets/material3/photo-palette.js' ) ); ?>"
	data-photo-loading="<?php esc_attr_e( 'Generating colors from the homepage photo…', 'baiglass' ); ?>"
	data-photo-success="<?php esc_attr_e( 'Homepage photo colors are ready. Apply them to use this palette.', 'baiglass' ); ?>"
	data-photo-error="<?php esc_attr_e( 'Could not read the homepage photo. Choose colors manually or try again.', 'baiglass' ); ?>"
	data-import-error="<?php esc_attr_e( 'Select a Material Theme Builder JSON export with valid primary and accent colors.', 'baiglass' ); ?>"
	data-applied="<?php esc_attr_e( 'Colors applied to the form. Save Changes to publish them.', 'baiglass' ); ?>"
	data-preview-error="<?php esc_attr_e( 'The palette preview could not load. You can still choose and apply colors.', 'baiglass' ); ?>">
	<summary>Material Theme Builder</summary>
	<p><?php esc_html_e( 'Choose both colors, preview the light and dark palettes, then apply them to the settings below.', 'baiglass' ); ?></p>
	<div class="bai-palette-fields">
		<label><?php esc_html_e( 'Custom primary color', 'baiglass' ); ?> <input type="color" data-palette-primary value="#0f766e"></label>
		<label><?php esc_html_e( 'Custom accent color', 'baiglass' ); ?> <input type="color" data-palette-accent value="#0369a1"></label>
		<button type="button" class="button" data-palette-photo><?php esc_html_e( 'Generate colors from homepage photo', 'baiglass' ); ?></button>
		<button type="button" class="button" data-palette-suggest disabled><?php esc_html_e( 'Suggest a matching accent', 'baiglass' ); ?></button>
	</div>
	<div class="bai-palette-previews" data-palette-preview aria-hidden="true">
		<?php foreach ( array( 'light' => __( 'Light', 'baiglass' ), 'dark' => __( 'Dark', 'baiglass' ) ) as $mode => $label ) : ?>
			<div class="bai-palette-preview bai-palette-<?php echo esc_attr( $mode ); ?>">
				<strong><?php echo esc_html( $label ); ?></strong>
				<span class="bai-palette-primary"><?php esc_html_e( 'Primary color', 'baiglass' ); ?></span>
				<span class="bai-palette-accent"><?php esc_html_e( 'Accent color', 'baiglass' ); ?></span>
			</div>
		<?php endforeach; ?>
	</div>
	<div class="bai-palette-fields">
		<label><?php esc_html_e( 'Import palette JSON', 'baiglass' ); ?> <input type="file" accept=".json,application/json" data-palette-import></label>
		<a href="<?php echo esc_url( 'https://material-foundation.github.io/material-theme-builder/' ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open the official Material Theme Builder', 'baiglass' ); ?></a>
		<button type="button" class="button button-secondary" data-palette-apply><?php esc_html_e( 'Apply colors', 'baiglass' ); ?></button>
	</div>
	<p class="description" data-palette-status role="status"></p>
</details>
