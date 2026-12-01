<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function baiglass_block_definitions() {
	$text = array( 'type' => 'string', 'default' => '' );
	$blocks = array(
		'table' => array( __( 'Table', 'baiglass' ), 'editor-table', array(
			'rows' => array(
				'type' => 'array',
				'items' => array( 'type' => 'array', 'items' => array( 'type' => 'string' ) ),
				'default' => array( array( '', '' ), array( '', '' ) ),
			),
			'header' => array( 'type' => 'boolean', 'default' => false ),
			'hover' => array( 'type' => 'boolean', 'default' => true ),
		) ),
		'fold' => array( __( 'Foldable content', 'baiglass' ), 'arrow-down-alt2', array(
			'title' => $text,
			'open' => array( 'type' => 'boolean', 'default' => false ),
		) ),
		'warning' => array( __( 'Warning', 'baiglass' ), 'warning', array(
			'title' => $text,
			'type' => array( 'type' => 'string', 'enum' => array_keys( baiglass_notice_types() ), 'default' => 'warning' ),
		) ),
		'progress' => array( __( 'Progress', 'baiglass' ), 'chart-bar', array(
			'value' => array( 'type' => 'number', 'default' => 0 ),
		) ),
		'github' => array( __( 'GitHub repository card', 'baiglass' ), 'editor-code', array(
			'author' => $text,
			'project' => $text,
			'gateway' => $text,
		) ),
		'post' => array( __( 'Article card', 'baiglass' ), 'admin-post', array( 'url' => $text ) ),
		'ad' => array( __( 'Advertisement', 'baiglass' ), 'megaphone', array() ),
	);
	if ( function_exists( 'baiglass_author_card' ) ) {
		$blocks['author'] = array( __( 'Author information card', 'baiglass' ), 'admin-users', array(
			'authorId' => array( 'type' => 'integer', 'default' => 0 ),
		) );
	}
	if ( function_exists( 'baiglass_render_map' ) ) {
		$blocks['map'] = array( __( 'Map', 'baiglass' ), 'location-alt', array(
			'region' => $text,
			'bounds' => array( 'type' => 'array', 'items' => array( 'type' => 'number' ), 'default' => array() ),
			'freePan' => array( 'type' => 'boolean', 'default' => true ),
			'showMarkers' => array( 'type' => 'boolean', 'default' => true ),
			'showList' => array( 'type' => 'boolean', 'default' => true ),
			'clusterMarkers' => array( 'type' => 'boolean', 'default' => true ),
			'street' => array( 'type' => 'boolean', 'default' => false ),
			'height' => array( 'type' => 'number', 'default' => 350 ),
			'width' => array( 'type' => 'number', 'default' => 0 ),
			'markerColorMode' => array( 'type' => 'string', 'enum' => array( 'primary', 'accent', 'custom' ), 'default' => 'accent' ),
			'markerColor' => $text,
			'initialView' => array( 'type' => 'array', 'items' => array( 'type' => 'number' ), 'default' => array() ),
			'view' => array( 'type' => 'string', 'enum' => array( '2d', '3d' ), 'default' => '2d' ),
			'switchView' => array( 'type' => 'boolean', 'default' => false ),
		) );
	}
	return $blocks;
}

function baiglass_render_block_content( $name, $attributes, $content ) {
	switch ( $name ) {
		case 'fold':
			$attributes['title'] = $attributes['title'] ?: __( 'More details', 'baiglass' );
			return baiglass_render_fold( $attributes, $content );
		case 'warning':
			return baiglass_render_warning( $attributes['title'], $content, $attributes['type'] );
		case 'table':
			return baiglass_render_table( $attributes, $attributes['rows'] );
		case 'progress':
			return baiglass_shortcode_progress( array(), $attributes['value'] );
		case 'github':
			return baiglass_shortcode_github( $attributes );
		case 'post':
			return baiglass_shortcode_post( array(), $attributes['url'] );
		case 'author':
			return baiglass_author_card( max( 0, $attributes['authorId'] ) );
		case 'map':
			return baiglass_render_map( empty( $attributes['bounds'] ) ? ( $attributes['region'] ?? '' ) : '', null, $attributes );
		case 'ad':
			return baiglass_shortcode_ad();
	}
	return '';
}

add_action( 'rest_api_init', static function () {
	if ( ! function_exists( 'baiglass_author_card' ) ) {
		return;
	}
	register_rest_route( 'baiglass/v1', '/authors', array(
		'methods' => WP_REST_Server::READABLE,
		'permission_callback' => static function () {
			return current_user_can( 'edit_posts' ) || current_user_can( 'edit_pages' );
		},
		'args' => array(
			'include' => array( 'type' => 'integer', 'minimum' => 1 ),
			'search' => array( 'type' => 'string', 'maxLength' => 100, 'sanitize_callback' => 'sanitize_text_field' ),
		),
		'callback' => static function ( WP_REST_Request $request ) {
			$args = array(
				'capability' => 'edit_posts',
				'fields' => array( 'ID', 'display_name', 'user_nicename' ),
				'orderby' => 'display_name',
				'number' => 20,
				'count_total' => false,
			);
			if ( $request['include'] ) {
				$args['include'] = array( (int) $request['include'] );
			} elseif ( '' !== ( $request['search'] ?? '' ) ) {
				$args['search'] = '*' . $request['search'] . '*';
				$args['search_columns'] = array( 'display_name', 'user_nicename' );
			}
			return rest_ensure_response( array_map( static function ( $user ) {
				return array( 'id' => (int) $user->ID, 'name' => $user->display_name, 'slug' => $user->user_nicename );
			}, get_users( $args ) ) );
		},
	) );
} );

add_action( 'init', function () {
	$version = wp_get_theme( get_template() )->get( 'Version' );
	$dependencies = array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-api-fetch' );
	if ( function_exists( 'baiglass_enqueue_map' ) ) {
		$dependencies[] = 'baiglass-map';
	}
	wp_register_script( 'baiglass-blocks', baiglass_asset_uri( 'assets/blocks.js' ), $dependencies, null, true );
	wp_register_style( 'baiglass-blocks-editor', get_theme_file_uri( 'assets/blocks-editor.css' ), array( 'wp-edit-blocks' ), $version );

	add_action( 'enqueue_block_editor_assets', static function () {
		if ( function_exists( 'baiglass_enqueue_map' ) ) {
			baiglass_enqueue_map();
		}
		wp_enqueue_script( 'baiglass-blocks' );
		wp_enqueue_style( 'baiglass-blocks-editor' );
	} );

	$editor_blocks = array();
	foreach ( baiglass_block_definitions() as $name => list( $title, $icon, $attributes ) ) {
		$definition = array(
			'api_version' => 3,
			'title' => $title,
			'category' => 'baiglass',
			'icon' => $icon,
			'attributes' => $attributes,
			'supports' => array( 'html' => false, 'customClassName' => false ),
		);
		$editor_blocks[ $name ] = $definition;
		$editor_blocks[ $name ]['attributes'] = (object) $attributes;
		unset( $editor_blocks[ $name ]['api_version'] );
		register_block_type( 'baiglass/' . $name, $definition + array(
			'editor_script' => 'baiglass-blocks',
			'editor_style' => 'baiglass-blocks-editor',
			'render_callback' => function ( $attributes, $content ) use ( $name ) {
				return baiglass_render_block_content( $name, $attributes, $content );
			},
		) );
	}

	wp_localize_script( 'baiglass-blocks', 'BaiGlassBlocks', array(
		'blocks' => $editor_blocks,
		'mapPreviewUrl' => isset( $editor_blocks['map'] ) ? wp_make_link_relative( add_query_arg( '_wpnonce', wp_create_nonce( 'baiglass_map_preview' ), admin_url( 'admin-post.php?action=baiglass_map_preview' ) ) ) : '',
		'labels' => array(
			'title' => __( 'Title', 'baiglass' ),
			'noticeType' => __( 'Message type', 'baiglass' ),
			'noticeTypes' => array_map( static function ( $type ) { return $type[0]; }, baiglass_notice_types() ),
			'foldTitle' => __( 'More details', 'baiglass' ),
			'open' => __( 'Expanded by default', 'baiglass' ),
			'header' => __( 'Header row', 'baiglass' ),
			'hover' => __( 'Highlight rows on hover', 'baiglass' ),
			'addRow' => __( 'Add row', 'baiglass' ),
			'addColumn' => __( 'Add column', 'baiglass' ),
			'removeRow' => __( 'Remove last row', 'baiglass' ),
			'removeColumn' => __( 'Remove last column', 'baiglass' ),
			/* translators: %1$d: row number, %2$d: column number. */
			'cell' => __( 'Row %1$d, column %2$d', 'baiglass' ),
			'percent' => __( 'Percentage', 'baiglass' ),
			'owner' => __( 'GitHub owner', 'baiglass' ),
			'repository' => __( 'Repository name', 'baiglass' ),
			'gateway' => __( 'HTTPS API gateway (optional)', 'baiglass' ),
			'url' => __( 'Full URL on this site', 'baiglass' ),
			'chooseAuthor' => __( 'Choose an author', 'baiglass' ),
			'authorLoadError' => __( 'Could not load authors. Try searching again.', 'baiglass' ),
			'mapRegion' => __( 'Choose an area on the map', 'baiglass' ),
			'mapRegionHelp' => __( 'Select two opposite corners of the area. Clear the selection to show the world.', 'baiglass' ),
			'mapClear' => __( 'Clear map area', 'baiglass' ),
			'mapFreePan' => __( 'Allow the view to leave the selected area', 'baiglass' ),
			'mapMarkerColor' => __( 'Default marker color', 'baiglass' ),
			'mapColorPrimary' => __( 'Theme primary color', 'baiglass' ),
			'mapColorAccent' => __( 'Theme accent color', 'baiglass' ),
			'mapColorCustom' => __( 'Custom marker color', 'baiglass' ),
			'mapShowMarkers' => __( 'Show map markers', 'baiglass' ),
			'mapClusterMarkers' => __( 'Automatically group nearby markers', 'baiglass' ),
			'mapShowList' => __( 'Show the location list', 'baiglass' ),
			'mapStreet' => __( 'Start with the OpenStreetMap street map', 'baiglass' ),
			'mapHeight' => __( 'Map height (px)', 'baiglass' ),
			'mapWidth' => __( 'Map width (px, blank for full width)', 'baiglass' ),
			'mapView' => __( 'Default map view', 'baiglass' ),
			'mapSwitch' => __( 'Allow visitors to switch between 2D and 3D', 'baiglass' ),
			'mapDone' => __( 'Done', 'baiglass' ),
			'mapPreview' => __( 'Live map preview', 'baiglass' ),
			'mapUseView' => __( 'Use current view as starting position', 'baiglass' ),
			'mapResetView' => __( 'Reset starting position', 'baiglass' ),
			'mapViewSaved' => __( 'Starting position saved.', 'baiglass' ),
			'mapPreviewError' => __( 'Could not load the map preview.', 'baiglass' ),
			'adHelp' => __( 'Displays the advertisement configured in BaiGlass settings.', 'baiglass' ),
		),
	) );
} );

add_filter( 'block_categories_all', function ( $categories ) {
	$categories[] = array( 'slug' => 'baiglass', 'title' => 'BaiGlass' );
	return $categories;
} );
