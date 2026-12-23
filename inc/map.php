<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'enqueue_block_assets', static function () {
	if ( is_admin() && function_exists( 'baiglass_block_definitions' ) ) {
		baiglass_enqueue_map_styles();
	}
} );

function baiglass_enqueue_map_styles() {
	wp_enqueue_style( 'baiglass-material-symbols', baiglass_asset_uri( 'assets/material-symbols.css' ), array(), null );
	wp_enqueue_style( 'baiglass-leaflet', get_theme_file_uri( 'assets/vendor/leaflet/leaflet.css' ), array(), '1.9.4' );
	wp_enqueue_style( 'baiglass-map', baiglass_asset_uri( 'assets/map.css' ), array( 'baiglass-leaflet', 'baiglass-material-symbols' ), null );
}

function baiglass_enqueue_map() {
	if ( wp_script_is( 'baiglass-map', 'registered' ) ) {
		return;
	}
	baiglass_enqueue_map_styles();
	wp_enqueue_script( 'baiglass-leaflet', get_theme_file_uri( 'assets/vendor/leaflet/leaflet.js' ), array(), '1.9.4', true );
	wp_enqueue_script( 'baiglass-map', baiglass_asset_uri( 'assets/map.js' ), array( 'baiglass-leaflet' ), null, true );
	wp_localize_script( 'baiglass-map', 'BaiGlassMap', array(
		'leafletScript' => get_theme_file_uri( 'assets/vendor/leaflet/leaflet.js' ),
		'mapScript' => baiglass_asset_uri( 'assets/map.js' ),
		'mduiScript' => get_theme_file_uri( 'assets/vendor/mdui/mdui.global.js' ),
		'mduiStyle' => get_theme_file_uri( 'assets/vendor/mdui/mdui.css' ),
		'land' => get_theme_file_uri( 'assets/vendor/leaflet/natural-earth-land.json' ),
		'globeScript' => get_theme_file_uri( 'assets/vendor/maplibre/maplibre-gl.js' ),
		'globeStyle' => get_theme_file_uri( 'assets/vendor/maplibre/maplibre-gl.css' ),
		'widgetEndpoint' => wp_make_link_relative( admin_url( 'admin-ajax.php' ) ),
		'globeUnavailable' => __( '3D is unavailable on this device. Showing the 2D map.', 'baiglass' ),
		'places' => is_admin() ? baiglass_asset_uri( 'assets/vendor/leaflet/natural-earth-places.json' ) : '',
		/* translators: %s: number of nearby map locations. */
		'markerCount' => __( 'Nearby locations: %s', 'baiglass' ),
		'marker' => __( 'Map marker', 'baiglass' ),
		'postSearch' => is_admin() && current_user_can( 'edit_theme_options' ) ? add_query_arg( array(
			'action' => 'baiglass_map_post_search', '_ajax_nonce' => wp_create_nonce( 'baiglass_map_post_search' ),
		), admin_url( 'admin-ajax.php' ) ) : '',
		'noPosts' => __( 'No matching posts or pages.', 'baiglass' ),
		'searchError' => __( 'Could not load posts and pages.', 'baiglass' ),
		'locale' => str_replace( '_', '-', determine_locale() ),
		'noPlaceResults' => __( 'No matching places. Try a nearby city or pick a point on the map.', 'baiglass' ),
		'placeSearchError' => __( 'Could not load the place index. You can still pick a point on the map.', 'baiglass' ),
		'noPlace' => __( 'No nearby city name found. Enter the location name manually.', 'baiglass' ),
		'streetMap' => __( 'Show street map from OpenStreetMap', 'baiglass' ),
		'offlineMap' => __( 'Show bundled map', 'baiglass' ),
		'zoomIn' => __( 'Zoom in', 'baiglass' ),
		'zoomOut' => __( 'Zoom out', 'baiglass' ),
	) );
}

add_filter( 'widget_block_content', static function ( $content, $instance, $widget ) {
	if ( is_admin() || is_customize_preview() || ! $widget instanceof WP_Widget_Block
		|| ! baiglass_map_widget_is_active( $widget->id ) || ! has_block( 'baiglass/map', $instance['content'] ?? '' ) || false === strpos( $content, 'data-bai-map' ) ) {
		return $content;
	}
	return '<div data-baiglass-map-widget="' . esc_attr( $widget->id ) . '">' . $content . '</div>';
}, 99, 3 );

add_filter( 'the_content', static function ( $content ) {
	$post = get_post();
	if ( is_admin() || is_customize_preview() || is_preview() || ! is_singular()
		|| ! $post || get_queried_object_id() !== $post->ID || ! is_post_publicly_viewable( $post ) || '' !== $post->post_password
		|| false !== strpos( $post->post_content, '<!--nextpage-->' )
		|| ! has_block( 'baiglass/map', $post ) || false === strpos( $content, 'data-bai-map' ) ) {
		return $content;
	}
	$html = new WP_HTML_Tag_Processor( $content );
	$index = 0;
	while ( $html->next_tag( 'SECTION' ) ) {
		if ( null !== $html->get_attribute( 'data-bai-map' ) ) {
			$html->set_attribute( 'data-baiglass-map-post', (string) $post->ID );
			$html->set_attribute( 'data-baiglass-map-index', (string) $index++ );
		}
	}
	return $html->get_updated_html();
}, 99 );

function baiglass_widget_map_blocks( $blocks, $type ) {
	$maps = array();
	foreach ( $blocks as $block ) {
		if ( 'baiglass/map' === $block['blockName'] ) {
			$maps[] = $type->render( $block['attrs'] ?? array() );
		} elseif ( $block['innerBlocks'] ) {
			$maps = array_merge( $maps, baiglass_widget_map_blocks( $block['innerBlocks'], $type ) );
		}
	}
	return $maps;
}

function baiglass_map_widget_is_active( $widget_id ) {
	$sidebars = wp_get_sidebars_widgets();
	$active = array_merge( (array) ( $sidebars['baiglass-home-sidebar'] ?? array() ), (array) ( $sidebars['baiglass-tools'] ?? array() ) );
	return in_array( $widget_id, $active, true );
}

function baiglass_map_widget_content( $widget_id ) {
	if ( ! preg_match( '/^block-(\d+)$/D', $widget_id, $match ) || ! baiglass_map_widget_is_active( $widget_id ) ) {
		return array();
	}
	$widgets = get_option( 'widget_block', array() );
	$content = $widgets[ (int) $match[1] ]['content'] ?? '';
	$type = WP_Block_Type_Registry::get_instance()->get_registered( 'baiglass/map' );
	return $type && has_block( 'baiglass/map', $content ) ? baiglass_widget_map_blocks( parse_blocks( $content ), $type ) : array();
}

function baiglass_map_post_content( $post_id ) {
	$post = get_post( $post_id );
	if ( ! $post_id || ! $post || 'publish' !== $post->post_status || ! is_post_publicly_viewable( $post ) || '' !== $post->post_password ) {
		return array();
	}
	$type = WP_Block_Type_Registry::get_instance()->get_registered( 'baiglass/map' );
	return $type && has_block( 'baiglass/map', $post ) ? baiglass_widget_map_blocks( parse_blocks( $post->post_content ), $type ) : array();
}

function baiglass_map_widget_response() {
	nocache_headers();
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
		wp_send_json_error( null, 405 );
	}
	$widget = isset( $_POST['widget'] ) && is_string( $_POST['widget'] ) ? wp_unslash( $_POST['widget'] ) : '';
	$post = isset( $_POST['post'] ) && is_string( $_POST['post'] ) && ctype_digit( $_POST['post'] ) ? (int) $_POST['post'] : 0;
	wp_send_json_success( $post ? baiglass_map_post_content( $post ) : baiglass_map_widget_content( $widget ) );
}

add_action( 'wp_ajax_baiglass_map_widget', 'baiglass_map_widget_response' );
add_action( 'wp_ajax_nopriv_baiglass_map_widget', 'baiglass_map_widget_response' );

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
	$cluster_markers = $options['clusterMarkers'] ?? true;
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
