<?php
/**
 * Optional integrations for the GitHub distribution.
 *
 * @package BaiGlass
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter( 'baiglass_setting_definitions', static function ( $settings ) {
	return $settings + array(
		'head_markup' => array( __( 'Additional Head HTML', 'baiglass' ), baiglass_legacy_snippet( 'head' ), 'raw_html' ),
		'footer_markup' => array( __( 'Additional Footer HTML', 'baiglass' ), baiglass_legacy_snippet( 'footer' ), 'raw_html' ),
	);
} );

add_filter( 'baiglass_setting_sections', static function ( $sections ) {
	$fields = &$sections['header_footer'][1];
	array_splice( $fields, array_search( 'footer', $fields, true ), 0, 'head_markup' );
	array_splice( $fields, array_search( 'icp', $fields, true ), 0, 'footer_markup' );
	return $sections;
} );

add_filter( 'baiglass_setting_description', static function ( $description, $name ) {
	if ( in_array( $name, array( 'head_markup', 'footer_markup' ), true ) ) {
		return __( 'Paste complete HTML snippets. The theme outputs them as entered. Include your own script or style tags when needed.', 'baiglass' );
	}
	return $description;
}, 10, 2 );

function baiglass_legacy_snippet( $location ) {
	$code = get_theme_mod( 'baiglass_' . $location . '_script', '' );
	if ( ! is_string( $code ) || '' === trim( $code ) || preg_match( '~</?script\b|<!--~i', $code ) ) {
		return '';
	}
	return wp_get_inline_script_tag( $code, array( 'id' => 'baiglass-custom-' . $location ) );
}

add_action( 'wp_head', function () {
	// Trusted site markup saved by users with unfiltered_html.
	echo baiglass_setting( 'head_markup' );
}, 100 );

add_action( 'wp_footer', function () {
	// Trusted site markup saved by users with unfiltered_html.
	echo baiglass_setting( 'footer_markup' );
}, 100 );

add_action( 'baiglass_footer_credit', static function () {
	?>
		<!-- 请勿删除此版权信息 -->
		<p class="footer-credit">Theme by <a href="https://www.baipon.com/" target="_blank" rel="noopener noreferrer">Baipin</a></p>
	<?php
} );

function baiglass_defer_visitor_map( $content ) {
	return preg_replace_callback( '~\\\\?<script\b([^>]*)>\s*\\\\?</script\s*>~i', static function ( $match ) {
		$tag = new WP_HTML_Tag_Processor( '<script' . $match[1] . '></script>' );
		if ( ! $tag->next_tag( 'SCRIPT' ) || 'mapmyvisitors' !== $tag->get_attribute( 'id' ) ) {
			return $match[0];
		}
		$src = $tag->get_attribute( 'src' );
		if ( ! is_string( $src ) ) {
			return $match[0];
		}
		$src = str_replace( 'https' . chr( 92 ) . '://', 'https://', $src );
		if ( ! preg_match( '~^https://mapmyvisitors\.com/map\.js(?:\?[^\s#]*)?$~D', $src ) ) {
			return $match[0];
		}
		return '<div class="visitor-map-slot" data-visitor-map="' . esc_url( $src ) . '"></div>';
	}, $content );
}
add_filter( 'widget_custom_html_content', 'baiglass_defer_visitor_map' );
add_filter( 'widget_block_content', 'baiglass_defer_visitor_map', 8 );
add_filter( 'widget_text', 'baiglass_defer_visitor_map', 8 );

add_action( 'wp_enqueue_scripts', static function () {
	$version = wp_get_theme( get_template() )->get( 'Version' );
	wp_enqueue_script( 'baiglass-visitor-map', get_template_directory_uri() . '/assets/visitor-map.js', array( 'baiglass' ), $version, array( 'strategy' => 'defer', 'in_footer' => true ) );
	wp_enqueue_style( 'baiglass-visitor-map', get_template_directory_uri() . '/assets/visitor-map.css', array( 'baiglass' ), $version );
} );
