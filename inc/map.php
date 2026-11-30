<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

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
		'marker' => __( 'Map marker', 'baiglass' ),
		'streetMap' => __( 'Show street map from OpenStreetMap', 'baiglass' ),
		'offlineMap' => __( 'Show bundled map', 'baiglass' ),
		'zoomIn' => __( 'Zoom in', 'baiglass' ),
		'zoomOut' => __( 'Zoom out', 'baiglass' ),
	) );
}

function baiglass_render_map( $region = '' ) {
	if ( ! function_exists( 'baiglass_map_markers' ) ) {
		return '<p>' . esc_html__( 'Activate BaiGlass Content to display the map.', 'baiglass' ) . '</p>';
	}
	baiglass_enqueue_map();
	$region = sanitize_text_field( $region );
	$markers = baiglass_map_markers( $region );
	ob_start();
	require get_theme_file_path( 'template-parts/map.php' );
	return ob_get_clean();
}
