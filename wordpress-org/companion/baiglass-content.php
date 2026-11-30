<?php
/**
 * Plugin Name: BaiGlass Content
 * Description: Custom blocks, shortcodes, and compatibility for content created with BaiGlass.
 * Version: @VERSION@
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Author: Baipin
 * Author URI: https://www.baipon.com/
 * License: GPL-3.0-or-later
 * Text Domain: baiglass-content
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BAIGLASS_CONTENT_FILE', __FILE__ );
define( 'BAIGLASS_CONTENT_VERSION', '@VERSION@' );

add_action( 'after_setup_theme', static function () {
	// The GitHub edition already provides these features.
	if ( function_exists( 'baiglass_shortcode_names' ) || function_exists( 'baiglass_block_definitions' ) ) {
		return;
	}
	load_plugin_textdomain( 'baiglass-content', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
	require __DIR__ . '/inc/shortcodes.php';
	if ( function_exists( 'baiglass_enqueue_map' ) ) {
		require __DIR__ . '/inc/map-data.php';
		if ( is_admin() ) {
			require __DIR__ . '/inc/map-admin.php';
		}
	}
	require __DIR__ . '/inc/blocks.php';
	require __DIR__ . '/inc/legacy-blocks.php';
} );

function baiglass_content_icon( $name ) {
	return function_exists( 'baiglass_icon' ) ? baiglass_icon( $name ) : '';
}

function baiglass_content_social_icon( $platform ) {
	return function_exists( 'baiglass_social_icon' ) ? baiglass_social_icon( $platform ) : '';
}

function baiglass_content_title( $post ) {
	return wp_strip_all_tags( get_the_title( $post ) ) ?: __( 'Untitled', 'baiglass-content' );
}

function baiglass_content_excerpt( $post, $length ) {
	$text = $post->post_excerpt ?: excerpt_remove_blocks( $post->post_content );
	return wp_trim_words( wp_strip_all_tags( strip_shortcodes( $text ), true ), $length );
}

function baiglass_content_setting( $name ) {
	return function_exists( 'baiglass_setting' ) ? baiglass_setting( $name ) : false;
}
