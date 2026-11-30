<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'enqueue_block_editor_assets', static function () {
	if ( function_exists( 'baiglass_block_definitions' ) ) {
		baiglass_enqueue_map();
	}
} );

function baiglass_enqueue_map() {
	if ( wp_script_is( 'baiglass-map', 'enqueued' ) ) {
		return;
	}
	$version = wp_get_theme( get_template() )->get( 'Version' );
	wp_enqueue_style( 'baiglass-leaflet', get_theme_file_uri( 'assets/vendor/leaflet/leaflet.css' ), array(), '1.9.4' );
	wp_enqueue_style( 'baiglass-map', get_theme_file_uri( 'assets/map.css' ), array( 'baiglass-leaflet' ), $version );
	wp_enqueue_script( 'baiglass-leaflet', get_theme_file_uri( 'assets/vendor/leaflet/leaflet.js' ), array(), '1.9.4', true );
	wp_enqueue_script( 'baiglass-map', get_theme_file_uri( 'assets/map.js' ), array( 'baiglass-leaflet' ), $version, true );
	wp_localize_script( 'baiglass-map', 'BaiGlassMap', array(
		'land' => get_theme_file_uri( 'assets/vendor/leaflet/natural-earth-land.json' ),
		'globeScript' => get_theme_file_uri( 'assets/vendor/maplibre/maplibre-gl.js' ),
		'globeUnavailable' => __( '3D is unavailable on this device. Showing the 2D map.', 'baiglass' ),
		'places' => is_admin() ? get_theme_file_uri( 'assets/vendor/leaflet/natural-earth-places.json' ) : '',
		'marker' => __( 'Map marker', 'baiglass' ),
		'postSearch' => is_admin() && current_user_can( 'edit_theme_options' ) ? add_query_arg( array(
			'action' => 'baiglass_map_post_search', '_ajax_nonce' => wp_create_nonce( 'baiglass_map_post_search' ),
		), admin_url( 'admin-ajax.php' ) ) : '',
		'noPosts' => __( 'No matching posts or pages.', 'baiglass' ),
		'searchError' => __( 'Could not load posts and pages.', 'baiglass' ),
		'locale' => str_replace( '_', '-', determine_locale() ),
		'noPlace' => __( 'No nearby city name found. Enter the location name manually.', 'baiglass' ),
		'streetMap' => __( 'Show street map from OpenStreetMap', 'baiglass' ),
		'offlineMap' => __( 'Show bundled map', 'baiglass' ),
		'zoomIn' => __( 'Zoom in', 'baiglass' ),
		'zoomOut' => __( 'Zoom out', 'baiglass' ),
	) );
}

function baiglass_render_map( $region = '', $preview_markers = null, $options = array() ) {
	if ( ! function_exists( 'baiglass_map_markers' ) ) {
		return '<p>' . esc_html__( 'Activate BaiGlass Content to display the map.', 'baiglass' ) . '</p>';
	}
	baiglass_enqueue_map();
	$region = sanitize_text_field( $region );
	$show_markers = $options['showMarkers'] ?? true;
	$color_mode = $options['markerColorMode'] ?? 'accent';
	$marker_color = 'primary' === $color_mode ? 'var(--primary, #146a64)' : '';
	if ( 'custom' === $color_mode ) {
		$marker_color = sanitize_hex_color( $options['markerColor'] ?? '' ) ?: '';
	}
	$markers = $show_markers ? ( $preview_markers ?? baiglass_map_markers( $region ) ) : array();
	$bounds = baiglass_map_bounds( $options['bounds'] ?? null );
	if ( $bounds ) {
		list( $southwest, $northeast ) = $bounds;
		$markers = array_filter( $markers, static function ( $marker ) use ( $southwest, $northeast ) {
			return $marker['lat'] >= $southwest[0] && $marker['lat'] <= $northeast[0]
				&& $marker['lng'] >= $southwest[1] && $marker['lng'] <= $northeast[1];
		} );
	}
	$initial_view = null;
	$view_values = $options['initialView'] ?? array();
	if ( is_array( $view_values ) && 3 === count( $view_values ) ) {
		$center = baiglass_map_coordinates( $view_values[0] ?? '', $view_values[1] ?? '' );
		$zoom = $view_values[2] ?? '';
		if ( $center && is_numeric( $zoom ) && is_finite( (float) $zoom ) ) {
			$initial_view = array_merge( $center, array( max( 0, min( 23, (float) $zoom ) ) ) );
		}
	}
	$width = empty( $options['width'] ) ? 0 : max( 1, min( 2400, (int) $options['width'] ) );
	$height = empty( $options['height'] ) ? 0 : max( 200, min( 800, (int) $options['height'] ) );
	$lock = $bounds && empty( $options['freePan'] );
	$show_list = $options['showList'] ?? true;
	$street = ! empty( $options['street'] );
	$globe = '3d' === ( $options['view'] ?? '' );
	$switch_view = ! empty( $options['switchView'] );
	if ( $globe || $switch_view ) {
		wp_enqueue_style( 'baiglass-maplibre', get_theme_file_uri( 'assets/vendor/maplibre/maplibre-gl.css' ), array( 'baiglass-map' ), '5.7.1' );
		if ( is_admin() ) {
			wp_enqueue_style( 'baiglass-map-mdui', get_theme_file_uri( 'assets/vendor/mdui/mdui.css' ), array(), '2.1.5' );
			wp_enqueue_script( 'baiglass-map-mdui', get_theme_file_uri( 'assets/vendor/mdui/mdui.global.js' ), array(), '2.1.5', true );
		}
	}
	ob_start();
	require get_theme_file_path( 'template-parts/map.php' );
	return ob_get_clean();
}
