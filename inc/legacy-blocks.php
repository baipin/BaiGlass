<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter( 'render_block', function ( $html, $block ) {
	$name = $block['blockName'] ?? '';
	if ( 0 !== strpos( $name, 'mdx/' ) ) {
		return $html;
	}
	$attributes = $block['attrs'] ?? array();
	switch ( substr( $name, 4 ) ) {
		case 'fold':
			return isset( $attributes['content'] ) ? baiglass_render_fold( array(
				'title' => wp_strip_all_tags( $attributes['title'] ?? __( 'More details', 'baiglass' ) ),
				'open' => $attributes['isOpen'] ?? false,
			), wp_kses_post( $attributes['content'] ) ) : $html;
		case 'warning':
			return isset( $attributes['content'] ) ? baiglass_render_warning(
				wp_strip_all_tags( $attributes['title'] ?? __( 'Warning', 'baiglass' ) ),
				wp_kses_post( $attributes['content'] )
			) : $html;
		case 'progress':
			return isset( $attributes['progress'] ) ? baiglass_shortcode_progress( array(), $attributes['progress'] ) : $html;
		case 'github':
			return baiglass_shortcode_github( $attributes ) ?: $html;
		case 'post':
			return baiglass_shortcode_post( array(), $attributes['url'] ?? '' ) ?: $html;
		case 'ad':
			return baiglass_shortcode_ad();
	}
	return $html;
}, 10, 2 );
