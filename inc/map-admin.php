<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'add_meta_boxes', static function () {
	add_meta_box( 'baiglass-map-location', __( 'Map location', 'baiglass' ), 'baiglass_map_location_box', 'baiglass_map_pin', 'normal' );
} );

add_action( 'baiglass_article_options_fields', 'baiglass_map_location_box' );

add_action( 'add_meta_boxes_page', static function () {
	add_meta_box( 'baiglass-map-page', __( 'Map template settings', 'baiglass' ), 'baiglass_map_page_settings_box', 'page', 'normal' );
} );

function baiglass_map_page_settings_box( $post ) {
	$options = (array) get_post_meta( $post->ID, '_baiglass_map_page_options', true );
	wp_nonce_field( 'baiglass_save_map_page', 'baiglass_map_page_nonce' );
	?>
	<div data-map-page-settings>
		<p><?php esc_html_e( 'These settings apply when this page uses the Map template.', 'baiglass' ); ?></p>
		<p><label><?php esc_html_e( 'Map width (px, blank for full width)', 'baiglass' ); ?> <input type="number" min="1" max="2400" name="baiglass_map_page[width]" value="<?php echo esc_attr( $options['width'] ?? '' ); ?>"></label></p>
		<p><label><?php esc_html_e( 'Map height (px)', 'baiglass' ); ?> <input type="number" min="200" max="800" name="baiglass_map_page[height]" value="<?php echo esc_attr( $options['height'] ?? '' ); ?>"></label></p>
		<p><label><?php esc_html_e( 'Default map view', 'baiglass' ); ?>
			<select name="baiglass_map_page[view]">
				<option value="2d" <?php selected( $options['view'] ?? '2d', '2d' ); ?>>2D</option>
				<option value="3d" <?php selected( $options['view'] ?? '2d', '3d' ); ?>>3D</option>
			</select>
		</label></p>
		<?php foreach ( array(
			'freePan' => array( __( 'Allow the view to leave the selected area', 'baiglass' ), true ),
			'showMarkers' => array( __( 'Show map markers', 'baiglass' ), true ),
			'showList' => array( __( 'Show the location list', 'baiglass' ), true ),
			'street' => array( __( 'Start with the OpenStreetMap street map', 'baiglass' ), false ),
			'switchView' => array( __( 'Allow visitors to switch between 2D and 3D', 'baiglass' ), false ),
		) as $name => list( $label, $default ) ) : ?>
			<p><label><input type="checkbox" name="baiglass_map_page[<?php echo esc_attr( $name ); ?>]" value="1" <?php checked( $options[ $name ] ?? $default ); ?>> <?php echo esc_html( $label ); ?></label></p>
		<?php endforeach; ?>
		<input type="hidden" name="baiglass_map_page[bounds]" value="<?php echo esc_attr( wp_json_encode( $options['bounds'] ?? array() ) ); ?>" data-map-bounds-input>
		<p><button class="button" type="button" data-map-area-toggle aria-expanded="false"><?php esc_html_e( 'Choose an area on the map', 'baiglass' ); ?></button>
			<button class="button" type="button" data-map-area-clear><?php esc_html_e( 'Clear map area', 'baiglass' ); ?></button></p>
		<p data-map-area-summary aria-live="polite"></p>
		<div data-map-area-panel hidden>
			<p><?php esc_html_e( 'Select two opposite corners of the area. Clear the selection to show the world.', 'baiglass' ); ?></p>
			<div class="bai-map-canvas bai-map-area-canvas" data-map-area-canvas role="region" aria-label="<?php esc_attr_e( 'Choose an area on the map', 'baiglass' ); ?>"></div>
		</div>
	</div>
	<?php
}

add_action( 'save_post_page', static function ( $id ) {
	$nonce = $_POST['baiglass_map_page_nonce'] ?? '';
	$input = $_POST['baiglass_map_page'] ?? null;
	if ( ! is_string( $nonce ) || ! is_array( $input ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $nonce ) ), 'baiglass_save_map_page' )
		|| wp_is_post_revision( $id ) || wp_is_post_autosave( $id ) || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	$input = wp_unslash( $input );
	$options = array(
		'view' => '3d' === ( $input['view'] ?? '' ) ? '3d' : '2d',
		'bounds' => array(),
	);
	foreach ( array( 'freePan', 'showMarkers', 'showList', 'street', 'switchView' ) as $name ) {
		$options[ $name ] = '1' === ( $input[ $name ] ?? '' );
	}
	foreach ( array( 'width' => array( 1, 2400 ), 'height' => array( 200, 800 ) ) as $name => list( $min, $max ) ) {
		if ( is_numeric( $input[ $name ] ?? '' ) ) {
			$options[ $name ] = max( $min, min( $max, (int) $input[ $name ] ) );
		}
	}
	$corners = is_string( $input['bounds'] ?? null ) ? json_decode( $input['bounds'], true ) : null;
	$bounds = baiglass_map_bounds( $corners );
	if ( $bounds ) {
		$options['bounds'] = array_merge( $bounds[0], $bounds[1] );
	}
	update_post_meta( $id, '_baiglass_map_page_options', $options );
} );


add_action( 'admin_enqueue_scripts', static function ( $screen ) {
	if ( 'baiglass_page_baiglass-map' === $screen ) {
		baiglass_enqueue_map();
	}
	if ( 'baiglass_page_baiglass-map' === $screen && isset( $_GET['tab'] ) && 'guide' === $_GET['tab'] ) {
		wp_enqueue_style( 'baiglass-maplibre', get_theme_file_uri( 'assets/vendor/maplibre/maplibre-gl.css' ), array( 'baiglass-map' ), '5.7.1' );
		wp_enqueue_style( 'baiglass-map-mdui', get_theme_file_uri( 'assets/vendor/mdui/mdui.css' ), array(), '2.1.5' );
	}
	if ( in_array( $screen, array( 'post.php', 'post-new.php' ), true ) && in_array( get_current_screen()->post_type, array( 'post', 'page', 'baiglass_map_pin' ), true ) ) {
		baiglass_enqueue_map();
	}
} );

function baiglass_map_location_box( $post ) {
	wp_nonce_field( 'baiglass_save_map_location', 'baiglass_map_nonce' );
	if ( 'baiglass_map_pin' === $post->post_type ) {
		baiglass_map_location_fields( (array) get_post_meta( $post->ID, '_baiglass_map_location', true ), 'baiglass_map', true );
		return;
	}
	$locations = baiglass_map_post_locations( $post->ID );
	?>
	<details data-map-locations data-next-index="<?php echo count( $locations ); ?>">
		<summary><strong><?php esc_html_e( 'Map locations', 'baiglass' ); ?></strong></summary>
		<input type="hidden" name="baiglass_map_locations_present" value="1">
		<div data-map-location-rows>
			<?php foreach ( $locations as $index => $location ) { baiglass_map_location_row( $location, $index ); } ?>
		</div>
		<template data-map-location-template><?php baiglass_map_location_row( array(), '__index__' ); ?></template>
		<p><button class="button" type="button" data-map-location-add><?php esc_html_e( 'Add map location', 'baiglass' ); ?></button></p>
	</details>
	<?php
}

function baiglass_map_location_row( $location, $index ) {
	?>
	<details class="bai-map-location-row" data-map-location-row>
		<summary><?php echo esc_html( $location['name'] ?? __( 'Map location', 'baiglass' ) ); ?></summary>
		<?php baiglass_map_location_fields( $location, 'baiglass_map_locations[' . $index . ']', false ); ?>
		<p><button class="button-link-delete" type="button" data-map-location-remove><?php esc_html_e( 'Remove map location', 'baiglass' ); ?></button></p>
	</details>
	<?php
}

function baiglass_map_location_fields( $values, $prefix, $is_marker ) {
	$scan_tag = isset( $_GET['map-tag'] ) && is_string( $_GET['map-tag'] ) ? sanitize_title( wp_unslash( $_GET['map-tag'] ) ) : '';
	?>
	<div data-map-picker>
		<p><?php esc_html_e( 'Enter latitude and longitude or click a point on the map. Saving both coordinates publishes the location with public content.', 'baiglass' ); ?></p>
		<div class="bai-map-canvas bai-map-picker" data-map-canvas role="region" aria-label="<?php esc_attr_e( 'Choose a map location', 'baiglass' ); ?>" hidden></div>
		<p>
			<label><?php esc_html_e( 'Latitude', 'baiglass' ); ?> <input type="number" step="any" min="-90" max="90" name="<?php echo esc_attr( $prefix ); ?>[lat]" value="<?php echo esc_attr( $values['lat'] ?? '' ); ?>" data-map-lat></label>
			<label><?php esc_html_e( 'Longitude', 'baiglass' ); ?> <input type="number" step="any" min="-180" max="180" name="<?php echo esc_attr( $prefix ); ?>[lng]" value="<?php echo esc_attr( $values['lng'] ?? '' ); ?>" data-map-lng></label>
		</p>
		<p><label><?php esc_html_e( 'Region', 'baiglass' ); ?> <input type="text" name="<?php echo esc_attr( $prefix ); ?>[region]" value="<?php echo esc_attr( $values['region'] ?? '' ); ?>"></label></p>
		<p><label><?php esc_html_e( 'Location description (optional)', 'baiglass' ); ?><br><textarea class="large-text" rows="3" name="<?php echo esc_attr( $prefix ); ?>[description]"><?php echo esc_textarea( $values['description'] ?? '' ); ?></textarea></label></p>
		<?php if ( $is_marker ) : ?>
			<p><label><?php esc_html_e( 'Matching post tag slug', 'baiglass' ); ?> <input type="text" name="<?php echo esc_attr( $prefix ); ?>[tag]" value="<?php echo esc_attr( $values['tag'] ?? $scan_tag ); ?>"></label></p>
			<?php baiglass_map_post_picker( 'baiglass_map[post]', $values['post'] ?? '' ); ?>
		<?php else : ?>
			<p><label><?php esc_html_e( 'Location name', 'baiglass' ); ?> <input type="text" name="<?php echo esc_attr( $prefix ); ?>[name]" data-map-place-name value="<?php echo esc_attr( $values['name'] ?? '' ); ?>"></label> <button type="button" class="button" data-map-suggest><?php esc_html_e( 'Use nearest city name', 'baiglass' ); ?></button> <span data-map-suggest-status role="status"></span></p>
		<?php endif; ?>
	</div>
	<?php
}

add_action( 'save_post', static function ( $id ) {
	$nonce = $_POST['baiglass_map_nonce'] ?? '';
	$input = $_POST['baiglass_map'] ?? null;
	if ( ! is_string( $nonce ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $nonce ) ), 'baiglass_save_map_location' )
		|| wp_is_post_revision( $id ) || wp_is_post_autosave( $id ) || ! current_user_can( 'edit_post', $id )
		|| ! in_array( get_post_type( $id ), array( 'post', 'page', 'baiglass_map_pin' ), true ) ) {
		return;
	}
	if ( 'baiglass_map_pin' !== get_post_type( $id ) ) {
		if ( '1' !== ( $_POST['baiglass_map_locations_present'] ?? '' ) ) {
			return;
		}
		$submitted = isset( $_POST['baiglass_map_locations'] ) && is_array( $_POST['baiglass_map_locations'] ) ? wp_unslash( $_POST['baiglass_map_locations'] ) : array();
		$locations = array();
		foreach ( $submitted as $row ) {
			if ( is_array( $row ) && ( $location = baiglass_map_location( $row ) ) ) {
				$locations[] = $location;
			}
		}
		baiglass_map_save_post_locations( $id, $locations );
		return;
	}
	if ( ! is_array( $input ) ) {
		return;
	}
	$input = wp_unslash( $input );
	$location = baiglass_map_location( $input );
	if ( $location ) {
		if ( 'baiglass_map_pin' === get_post_type( $id ) ) {
			$location['tag'] = sanitize_title( is_string( $input['tag'] ?? null ) ? $input['tag'] : '' );
			$location['post'] = baiglass_map_resolve_post( $input['post'] ?? '' );
		}
		update_post_meta( $id, '_baiglass_map_location', $location );
	} elseif ( '' === ( $input['lat'] ?? '' ) && '' === ( $input['lng'] ?? '' ) ) {
		delete_post_meta( $id, '_baiglass_map_location' );
	}
} );

function baiglass_map_admin_page() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$tabs = array(
		'locations' => __( 'Location list', 'baiglass' ),
		'import' => __( 'Import map markers', 'baiglass' ),
		'guide' => __( 'How it works and live demo', 'baiglass' ),
	);
	$tab = isset( $_GET['tab'] ) && is_string( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
	$tab = isset( $tabs[ $tab ] ) ? $tab : 'locations';
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Map settings', 'baiglass' ); ?></h1>
		<nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e( 'Map settings', 'baiglass' ); ?>">
			<?php foreach ( $tabs as $key => $label ) : ?>
				<a class="nav-tab<?php echo $key === $tab ? ' nav-tab-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'tab', $key, admin_url( 'admin.php?page=baiglass-map' ) ) ); ?>"<?php if ( $key === $tab ) : ?> aria-current="page"<?php endif; ?>><?php echo esc_html( $label ); ?></a>
			<?php endforeach; ?>
		</nav>
		<?php
		if ( 'locations' === $tab ) {
			baiglass_map_admin_locations();
		} elseif ( 'guide' === $tab ) {
			baiglass_map_admin_guide();
		} else {
			baiglass_map_admin_import();
		}
		?>
	</div>
	<?php
}

function baiglass_map_admin_locations() {
	$markers = baiglass_map_markers();
	$scan_tag = isset( $_GET['map-tag'] ) && is_string( $_GET['map-tag'] ) ? sanitize_title( wp_unslash( $_GET['map-tag'] ) ) : '';
	$add_url = admin_url( 'post-new.php?post_type=baiglass_map_pin' );
	?>
	<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
		<input type="hidden" name="page" value="baiglass-map">
		<p><label><?php esc_html_e( 'Matching post tag slug', 'baiglass' ); ?> <input type="text" name="map-tag" value="<?php echo esc_attr( rawurldecode( $scan_tag ) ); ?>" required></label>
			<button type="submit" class="button"><?php esc_html_e( 'Scan tag', 'baiglass' ); ?></button></p>
	</form>
	<?php if ( '' !== $scan_tag ) :
		$matches = get_posts( array( 'tag_slug__in' => array( $scan_tag ), 'posts_per_page' => -1, 'has_password' => false ) );
		?>
		<p><?php esc_html_e( 'Public posts found for this tag', 'baiglass' ); ?></p>
		<?php if ( $matches ) : ?>
			<ul class="ul-disc"><?php foreach ( $matches as $match ) : ?><li><a href="<?php echo esc_url( get_edit_post_link( $match->ID ) ?: get_permalink( $match ) ); ?>"><?php echo esc_html( baiglass_title( $match ) ); ?></a></li><?php endforeach; ?></ul>
		<?php else : ?>
			<p><?php esc_html_e( 'No public posts match this tag.', 'baiglass' ); ?></p>
		<?php endif; ?>
		<?php $add_url = add_query_arg( 'map-tag', $scan_tag, $add_url ); ?>
	<?php endif; ?>
	<p><a class="button button-primary" href="<?php echo esc_url( $add_url ); ?>"><?php esc_html_e( 'Add map marker', 'baiglass' ); ?></a></p>
	<?php if ( isset( $_GET['map-updated'] ) && is_string( $_GET['map-updated'] ) ) : ?>
		<div class="notice notice-success"><p><?php
			/* translators: %s: number of updated markers. */
			printf( esc_html__( 'Updated markers: %s', 'baiglass' ), esc_html( number_format_i18n( absint( $_GET['map-updated'] ) ) ) );
		?></p></div>
	<?php endif; ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<input type="hidden" name="action" value="baiglass_map_bulk_edit">
	<?php wp_nonce_field( 'baiglass_map_bulk_edit' ); ?>
	<table class="widefat striped">
		<thead><tr>
			<td class="manage-column check-column"><input type="checkbox" data-map-select-all aria-label="<?php esc_attr_e( 'Select all map markers', 'baiglass' ); ?>"></td>
			<th scope="col"><?php esc_html_e( 'Location name', 'baiglass' ); ?></th>
			<th scope="col"><?php esc_html_e( 'Region', 'baiglass' ); ?></th>
			<th scope="col"><?php esc_html_e( 'Coordinates', 'baiglass' ); ?></th>
			<th scope="col"><?php esc_html_e( 'Bound posts and pages', 'baiglass' ); ?></th>
		</tr></thead>
		<tbody>
		<?php foreach ( $markers as $marker ) : ?>
			<tr>
				<th scope="row" class="check-column"><input type="checkbox" name="marker_ids[]" value="<?php echo esc_attr( $marker['edit_id'] . ( isset( $marker['edit_index'] ) ? ':' . $marker['edit_index'] : '' ) ); ?>" aria-label="<?php echo esc_attr( $marker['name'] ); ?>"></th>
				<td>
					<strong><a href="<?php echo esc_url( get_edit_post_link( $marker['edit_id'] ) ); ?>"><?php echo esc_html( $marker['name'] ); ?></a></strong>
					<?php if ( ! empty( $marker['description'] ) ) : ?><p><?php echo esc_html( $marker['description'] ); ?></p><?php endif; ?>
					<?php if ( ! empty( $marker['tag'] ) ) : ?><br><small><?php esc_html_e( 'Matching post tag slug', 'baiglass' ); ?> <code><?php echo esc_html( rawurldecode( $marker['tag'] ) ); ?></code></small><?php endif; ?>
				</td>
				<td><?php echo esc_html( $marker['region'] ); ?></td>
				<td><code><?php echo esc_html( $marker['lat'] . ', ' . $marker['lng'] ); ?></code></td>
				<td>
					<?php foreach ( $marker['links'] as $link ) : ?>
						<a href="<?php echo esc_url( get_edit_post_link( $link['edit_id'] ) ?: $link['url'] ); ?>"><?php echo esc_html( $link['title'] ); ?></a><br>
					<?php endforeach; ?>
					<?php if ( ! $marker['links'] ) : ?>&mdash;<?php endif; ?>
				</td>
			</tr>
		<?php endforeach; ?>
		<?php if ( ! $markers ) : ?><tr><td colspan="5"><?php esc_html_e( 'No map markers in this view.', 'baiglass' ); ?></td></tr><?php endif; ?>
		</tbody>
	</table>
	<?php if ( $markers ) { baiglass_map_bulk_fields(); } ?>
	</form>
	<?php
}

function baiglass_map_admin_guide() {
	?>
	<h2><?php esc_html_e( 'How it works and live demo', 'baiglass' ); ?></h2>
	<ul class="ul-disc">
		<li><?php esc_html_e( 'Set a location in BaiGlass appearance and signature when editing a post or page. Published public content appears in the location list automatically.', 'baiglass' ); ?></li>
		<li><?php esc_html_e( 'Add a marker from the location list to bind a post or page. Set a post tag slug to include all public posts with that tag automatically.', 'baiglass' ); ?></li>
		<li><?php esc_html_e( 'Choose the Map page template or insert a BaiGlass Map block. You can also insert the Map block in a block-based widget area. Leave the region blank to show the world.', 'baiglass' ); ?></li>
	</ul>
	<h3><?php esc_html_e( 'Interactive map widget demo', 'baiglass' ); ?></h3>
	<p><?php esc_html_e( 'Try zooming, selecting a marker, or switching to the street map.', 'baiglass' ); ?></p>
	<?php
	$demo = array(
		array( 'lat' => 39.90, 'lng' => 116.41, 'name' => __( 'Beijing', 'baiglass' ), 'description' => __( 'This marker has a description and no linked content.', 'baiglass' ), 'region' => '', 'links' => array() ),
		array( 'lat' => 31.24, 'lng' => 121.50, 'name' => __( 'Shanghai', 'baiglass' ), 'region' => '', 'links' => array() ),
	);
	echo baiglass_render_map( '', $demo, array( 'switchView' => true ) );
}

function baiglass_map_admin_import() {
	?>
		<h2><?php esc_html_e( 'Import map markers', 'baiglass' ); ?></h2>
		<?php if ( isset( $_GET['map-imported'] ) && is_string( $_GET['map-imported'] ) ) : ?>
			<div class="notice notice-success"><p><?php
				/* translators: %s: number of imported markers. */
				printf( esc_html__( 'Imported markers: %s', 'baiglass' ), esc_html( number_format_i18n( absint( $_GET['map-imported'] ) ) ) );
			?></p></div>
		<?php endif; ?>
		<p><?php esc_html_e( 'Use post to bind a marker to a post or page ID or URL. You can import markers without a post ID.', 'baiglass' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="baiglass_import_map">
			<?php wp_nonce_field( 'baiglass_import_map' ); ?>
			<p><label for="baiglass-map-import"><?php esc_html_e( 'Paste marker objects or a JSON array. Latitude comes first. Existing coordinates with the same name are skipped.', 'baiglass' ); ?></label></p>
			<textarea class="large-text code" rows="9" id="baiglass-map-import" name="markers" required placeholder='[{"latLng":[39.90,116.41],"name":"Beijing","post":123}]'></textarea>
			<?php submit_button( __( 'Import map markers', 'baiglass' ) ); ?>
		</form>
	<?php
}

function baiglass_map_resolve_post( $value ) {
	if ( ! is_string( $value ) && ! is_int( $value ) ) {
		return 0;
	}
	$value = trim( (string) $value );
	if ( '' === $value ) {
		return 0;
	}
	$id = ctype_digit( $value ) ? (int) $value : url_to_postid( $value );
	return $id && in_array( get_post_type( $id ), array( 'post', 'page' ), true ) ? $id : 0;
}

function baiglass_parse_map_import( $input ) {
	if ( strlen( $input ) > 500000 ) {
		return null;
	}
	$input = trim( preg_replace( '/\\\\\h*\R/u', "\n", html_entity_decode( $input, ENT_QUOTES, 'UTF-8' ) ) );
	$rows = json_decode( $input, true );
	if ( ! is_array( $rows ) ) {
		$number = '[+-]?(?:\d+(?:\.\d+)?|\.\d+)';
		$pattern = '~\{\s*latLng\s*:\s*\[\s*(' . $number . ')\s*,\s*(' . $number . ')\s*\]\s*,\s*name\s*:\s*(["\x27])((?:\\\\.|(?!\3)[^\\\\])*)\3\s*,?\s*\}~u';
		if ( ! preg_match_all( $pattern, $input, $matches, PREG_SET_ORDER ) || ! preg_match( '/^[\s,\[\]]*$/D', preg_replace( $pattern, '', $input ) ) ) {
			return null;
		}
		$rows = array();
		foreach ( $matches as $match ) {
			$rows[] = array( 'latLng' => array( $match[1], $match[2] ), 'name' => str_replace( '\\' . $match[3], $match[3], $match[4] ) );
		}
	} elseif ( isset( $rows['latLng'] ) ) {
		$rows = array( $rows );
	}
	if ( ! $rows || count( $rows ) > 1000 ) {
		return null;
	}

	$markers = array();
	foreach ( $rows as $row ) {
		if ( ! is_array( $row ) || ! is_array( $row['latLng'] ?? null ) ) {
			return null;
		}
		$location = baiglass_map_location( array( 'lat' => $row['latLng'][0] ?? '', 'lng' => $row['latLng'][1] ?? '' ) + $row );
		if ( ! $location || '' === $location['name'] ) {
			return null;
		}
		$location['region'] = $location['region'] ?: baiglass_map_region( $location['name'] );
		$location['tag'] = sanitize_title( is_string( $row['tag'] ?? null ) ? $row['tag'] : '' );
		$location['post'] = baiglass_map_resolve_post( $row['post'] ?? '' );
		if ( ! empty( $row['post'] ) && ! $location['post'] ) {
			return null;
		}
		$markers[] = $location;
	}
	return $markers;
}

function baiglass_map_import_key( $name, $location ) {
	return $location['lat'] . ',' . $location['lng'] . ':' . $name;
}

add_action( 'admin_post_baiglass_import_map', static function () {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to edit theme settings.', 'baiglass' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'baiglass_import_map' );
	$input = $_POST['markers'] ?? '';
	$markers = is_string( $input ) ? baiglass_parse_map_import( wp_unslash( $input ) ) : null;
	if ( ! $markers ) {
		wp_die( esc_html__( 'Check the marker format and coordinate ranges. Import up to 1,000 markers per batch.', 'baiglass' ), '', array( 'response' => 400, 'back_link' => true ) );
	}

	$existing = array();
	foreach ( baiglass_map_pin_posts() as $pin ) {
		$location = baiglass_map_location( (array) get_post_meta( $pin->ID, '_baiglass_map_location', true ) );
		if ( $location ) {
			$existing[ baiglass_map_import_key( $pin->post_title, $location ) ] = true;
		}
	}
	$count = 0;
	foreach ( $markers as $location ) {
		$name = $location['name'];
		$key = baiglass_map_import_key( $name, $location );
		if ( isset( $existing[ $key ] ) ) {
			continue;
		}
		$id = wp_insert_post( wp_slash( array(
			'post_type' => 'baiglass_map_pin', 'post_status' => 'publish', 'post_title' => $name,
			'meta_input' => array( '_baiglass_map_location' => $location ),
		) ), true );
		if ( is_wp_error( $id ) ) {
			wp_die( esc_html( $id->get_error_message() ), '', array( 'response' => 500, 'back_link' => true ) );
		}
		$existing[ $key ] = true;
		++$count;
	}
	wp_safe_redirect( add_query_arg( 'map-imported', $count, admin_url( 'admin.php?page=baiglass-map&tab=import' ) ) );
	exit;
} );

add_action( 'admin_post_baiglass_map_preview', static function () {
	if ( ! current_user_can( 'edit_posts' ) && ! current_user_can( 'edit_pages' ) && ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to edit theme settings.', 'baiglass' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'baiglass_map_preview' );
	$encoded = isset( $_GET['options'] ) && is_string( $_GET['options'] ) ? wp_unslash( $_GET['options'] ) : '';
	$attributes = strlen( $encoded ) <= 2048 ? json_decode( $encoded, true ) : null;
	$block = WP_Block_Type_Registry::get_instance()->get_registered( 'baiglass/map' );
	if ( ! is_array( $attributes ) || ! $block ) {
		wp_die( esc_html__( 'Map preview unavailable.', 'baiglass' ), '', array( 'response' => 400 ) );
	}
	nocache_headers();
	$map = $block->render( $attributes );
	?>
	<!doctype html>
	<html <?php language_attributes(); ?>>
	<head>
		<meta charset="<?php bloginfo( 'charset' ); ?>">
		<meta name="viewport" content="width=device-width, initial-scale=1">
		<title><?php esc_html_e( 'Live map preview', 'baiglass' ); ?></title>
		<?php wp_print_styles( array( 'baiglass-map', 'baiglass-maplibre', 'baiglass-map-mdui' ) ); ?>
		<style>body{margin:0;font:14px system-ui,sans-serif} .bai-map{margin:0} .bai-map-canvas{box-sizing:border-box}</style>
	</head>
	<body>
		<?php
		echo $map; // Rendered by the BaiGlass map block.
		wp_print_scripts( array( 'baiglass-map', 'baiglass-map-mdui' ) );
		?>
	</body>
	</html>
	<?php
	exit;
} );

function baiglass_map_post_picker( $name, $value = '' ) {
	?>
	<div data-map-post-picker>
		<p><label><?php esc_html_e( 'Linked post or page ID or URL', 'baiglass' ); ?> <input type="text" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ?: '' ); ?>" data-map-post-value></label></p>
		<p>
			<label><?php esc_html_e( 'Search posts and pages', 'baiglass' ); ?> <input type="search" data-map-post-search></label>
			<button type="button" class="button" data-map-post-find><?php esc_html_e( 'Find content', 'baiglass' ); ?></button>
			<button type="button" class="button" data-map-post-clear><?php esc_html_e( 'Clear binding', 'baiglass' ); ?></button>
		</p>
		<ul data-map-post-results class="ul-disc"></ul>
		<p data-map-post-status role="status"></p>
	</div>
	<?php
}

add_action( 'wp_ajax_baiglass_map_post_search', static function () {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_send_json_error( null, 403 );
	}
	check_ajax_referer( 'baiglass_map_post_search' );
	$search = isset( $_GET['search'] ) && is_string( $_GET['search'] ) ? sanitize_text_field( wp_unslash( $_GET['search'] ) ) : '';
	$posts = get_posts( array(
		'post_type' => array( 'post', 'page' ), 'post_status' => 'publish',
		'has_password' => false, 'posts_per_page' => 20, 's' => $search,
	) );
	wp_send_json_success( array_map( static function ( $post ) {
		return array( 'id' => $post->ID, 'title' => baiglass_title( $post ), 'type' => get_post_type_object( $post->post_type )->labels->singular_name );
	}, $posts ) );
} );

function baiglass_map_bulk_fields() {
	$labels = array(
		'region' => __( 'Region', 'baiglass' ),
		'description' => __( 'Location description (optional)', 'baiglass' ),
		'tag' => __( 'Matching post tag slug', 'baiglass' ),
		'post' => __( 'Linked post or page ID or URL', 'baiglass' ),
	);
	?>
	<details>
		<summary><?php esc_html_e( 'Bulk edit selected markers', 'baiglass' ); ?></summary>
		<p><?php esc_html_e( 'Check the fields to update. Leave a checked field blank to clear it. Tag and content bindings apply to standalone markers.', 'baiglass' ); ?></p>
		<?php foreach ( $labels as $field => $label ) : ?>
			<p><label><input type="checkbox" name="fields[]" value="<?php echo esc_attr( $field ); ?>"> <?php echo esc_html( $label ); ?></label></p>
			<?php if ( 'post' === $field ) : ?>
				<?php baiglass_map_post_picker( 'values[post]' ); ?>
			<?php elseif ( 'description' === $field ) : ?>
				<textarea name="values[description]" rows="3" class="large-text" aria-label="<?php echo esc_attr( $label ); ?>"></textarea>
			<?php else : ?>
				<input type="text" name="values[<?php echo esc_attr( $field ); ?>]" aria-label="<?php echo esc_attr( $label ); ?>">
			<?php endif; ?>
		<?php endforeach; ?>
		<?php submit_button( __( 'Update selected markers', 'baiglass' ), 'secondary' ); ?>
	</details>
	<?php
}

function baiglass_map_update_selected( $selected, $changes ) {
	$updated = 0;
	foreach ( $selected as $marker ) {
		if ( ! is_scalar( $marker ) || ! preg_match( '/^(\d+)(?::(\d+))?$/D', (string) $marker, $parts ) ) {
			continue;
		}
		$id = (int) $parts[1];
		$type = get_post_type( $id );
		if ( ! in_array( $type, array( 'baiglass_map_pin', 'post', 'page' ), true ) || ! current_user_can( 'edit_post', $id ) ) {
			continue;
		}
		if ( 'baiglass_map_pin' === $type ) {
			$meta = get_post_meta( $id, '_baiglass_map_location', true );
			if ( is_array( $meta ) && baiglass_map_location( $meta ) && update_post_meta( $id, '_baiglass_map_location', wp_slash( $changes + $meta ) ) ) {
				++$updated;
			}
			continue;
		}
		$locations = baiglass_map_post_locations( $id );
		$index = (int) ( $parts[2] ?? 0 );
		$allowed = array_diff_key( $changes, array( 'tag' => true, 'post' => true ) );
		if ( isset( $locations[ $index ] ) && $allowed + $locations[ $index ] !== $locations[ $index ] ) {
			$locations[ $index ] = $allowed + $locations[ $index ];
			baiglass_map_save_post_locations( $id, $locations );
			++$updated;
		}
	}
	return $updated;
}

add_action( 'admin_post_baiglass_map_bulk_edit', static function () {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to edit theme settings.', 'baiglass' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'baiglass_map_bulk_edit' );
	$fields = isset( $_POST['fields'] ) && is_array( $_POST['fields'] ) ? wp_unslash( $_POST['fields'] ) : array();
	$values = isset( $_POST['values'] ) && is_array( $_POST['values'] ) ? wp_unslash( $_POST['values'] ) : array();
	$ids = isset( $_POST['marker_ids'] ) && is_array( $_POST['marker_ids'] ) ? array_filter( wp_unslash( $_POST['marker_ids'] ), 'is_string' ) : array();
	$changes = array();
	foreach ( array( 'region' => 'sanitize_text_field', 'description' => 'sanitize_textarea_field', 'tag' => 'sanitize_title', 'post' => 'baiglass_map_resolve_post' ) as $field => $sanitize ) {
		if ( in_array( $field, $fields, true ) && is_string( $values[ $field ] ?? null ) ) {
			$changes[ $field ] = $sanitize( $values[ $field ] );
		}
	}
	if ( ! empty( $values['post'] ) && isset( $changes['post'] ) && ! $changes['post'] ) {
		wp_die( esc_html__( 'Choose a valid post or page.', 'baiglass' ), '', array( 'response' => 400, 'back_link' => true ) );
	}
	$updated = baiglass_map_update_selected( array_unique( $ids ), $changes );
	wp_safe_redirect( add_query_arg( 'map-updated', $updated, admin_url( 'admin.php?page=baiglass-map' ) ) );
	exit;
} );
