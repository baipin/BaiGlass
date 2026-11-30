<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'add_meta_boxes', static function () {
	add_meta_box( 'baiglass-map-location', __( 'Map location', 'baiglass' ), 'baiglass_map_location_box', array( 'post', 'page', 'baiglass_map_pin' ), 'normal' );
} );

add_action( 'admin_enqueue_scripts', static function ( $screen ) {
	if ( in_array( $screen, array( 'post.php', 'post-new.php' ), true ) && in_array( get_current_screen()->post_type, array( 'post', 'page', 'baiglass_map_pin' ), true ) ) {
		baiglass_enqueue_map();
	}
} );

function baiglass_map_location_box( $post ) {
	$values = (array) get_post_meta( $post->ID, '_baiglass_map_location', true );
	wp_nonce_field( 'baiglass_save_map_location', 'baiglass_map_nonce' );
	$is_marker = 'baiglass_map_pin' === $post->post_type;
	?>
	<div data-map-picker>
		<p><?php esc_html_e( 'Enter latitude and longitude or click a point on the map. Saving both coordinates publishes the location with public content.', 'baiglass' ); ?></p>
		<div class="bai-map-canvas bai-map-picker" data-map-canvas role="region" aria-label="<?php esc_attr_e( 'Choose a map location', 'baiglass' ); ?>" hidden></div>
		<p>
			<label><?php esc_html_e( 'Latitude', 'baiglass' ); ?> <input type="number" step="any" min="-90" max="90" name="baiglass_map[lat]" value="<?php echo esc_attr( $values['lat'] ?? '' ); ?>" data-map-lat></label>
			<label><?php esc_html_e( 'Longitude', 'baiglass' ); ?> <input type="number" step="any" min="-180" max="180" name="baiglass_map[lng]" value="<?php echo esc_attr( $values['lng'] ?? '' ); ?>" data-map-lng></label>
		</p>
		<p><label><?php esc_html_e( 'Region', 'baiglass' ); ?> <input type="text" name="baiglass_map[region]" value="<?php echo esc_attr( $values['region'] ?? '' ); ?>"></label></p>
		<?php if ( $is_marker ) : ?>
			<p><label><?php esc_html_e( 'Matching post tag slug', 'baiglass' ); ?> <input type="text" name="baiglass_map[tag]" value="<?php echo esc_attr( $values['tag'] ?? '' ); ?>"></label></p>
			<p><label><?php esc_html_e( 'Linked post or page ID', 'baiglass' ); ?> <input type="number" min="1" name="baiglass_map[post]" value="<?php echo esc_attr( $values['post'] ?? '' ); ?>"></label></p>
		<?php else : ?>
			<p><label><?php esc_html_e( 'Location name', 'baiglass' ); ?> <input type="text" name="baiglass_map[name]" value="<?php echo esc_attr( $values['name'] ?? '' ); ?>"></label></p>
		<?php endif; ?>
	</div>
	<?php
}

add_action( 'save_post', static function ( $id ) {
	$nonce = $_POST['baiglass_map_nonce'] ?? '';
	$input = $_POST['baiglass_map'] ?? null;
	if ( ! is_string( $nonce ) || ! is_array( $input ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $nonce ) ), 'baiglass_save_map_location' )
		|| wp_is_post_revision( $id ) || wp_is_post_autosave( $id ) || ! current_user_can( 'edit_post', $id )
		|| ! in_array( get_post_type( $id ), array( 'post', 'page', 'baiglass_map_pin' ), true ) ) {
		return;
	}
	$input = wp_unslash( $input );
	$location = baiglass_map_location( $input );
	if ( $location ) {
		if ( 'baiglass_map_pin' === get_post_type( $id ) ) {
			$location['tag'] = sanitize_title( is_string( $input['tag'] ?? null ) ? $input['tag'] : '' );
			$location['post'] = is_numeric( $input['post'] ?? null ) ? absint( $input['post'] ) : 0;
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
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Map settings', 'baiglass' ); ?></h1>
		<p><a class="button button-primary" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=baiglass_map_pin' ) ); ?>"><?php esc_html_e( 'Add map marker', 'baiglass' ); ?></a>
			<a class="button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=baiglass_map_pin' ) ); ?>"><?php esc_html_e( 'Manage map markers', 'baiglass' ); ?></a></p>
		<h2><?php esc_html_e( 'Import map markers', 'baiglass' ); ?></h2>
		<?php if ( isset( $_GET['map-imported'] ) && is_string( $_GET['map-imported'] ) ) : ?>
			<div class="notice notice-success"><p><?php
				/* translators: %s: number of imported markers. */
				printf( esc_html__( 'Imported markers: %s', 'baiglass' ), esc_html( number_format_i18n( absint( $_GET['map-imported'] ) ) ) );
			?></p></div>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="baiglass_import_map">
			<?php wp_nonce_field( 'baiglass_import_map' ); ?>
			<p><label for="baiglass-map-import"><?php esc_html_e( 'Paste marker objects or a JSON array. Latitude comes first. Existing coordinates with the same name are skipped.', 'baiglass' ); ?></label></p>
			<textarea class="large-text code" rows="9" id="baiglass-map-import" name="markers" required placeholder="{latLng: [39.90, 116.41], name: 'Beijing'},&#10;{latLng: [31.24, 121.50], name: 'Shanghai'}"></textarea>
			<?php submit_button( __( 'Import map markers', 'baiglass' ) ); ?>
		</form>
	</div>
	<?php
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
		$location['post'] = is_numeric( $row['post'] ?? null ) ? absint( $row['post'] ) : 0;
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
	wp_safe_redirect( add_query_arg( 'map-imported', $count, admin_url( 'admin.php?page=baiglass-map' ) ) );
	exit;
} );
