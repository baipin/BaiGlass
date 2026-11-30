<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function baiglass_map_coordinates( $lat, $lng ) {
	if ( ! is_numeric( $lat ) || ! is_numeric( $lng ) || abs( (float) $lat ) > 90 || abs( (float) $lng ) > 180
		|| ! is_finite( (float) $lat ) || ! is_finite( (float) $lng ) ) {
		return null;
	}
	return array( round( (float) $lat, 7 ), round( (float) $lng, 7 ) );
}

function baiglass_map_bounds( $corners ) {
	if ( ! is_array( $corners ) || 4 !== count( $corners ) ) {
		return null;
	}
	$southwest = baiglass_map_coordinates( $corners[0] ?? '', $corners[1] ?? '' );
	$northeast = baiglass_map_coordinates( $corners[2] ?? '', $corners[3] ?? '' );
	if ( ! $southwest || ! $northeast || $southwest[0] >= $northeast[0] || $southwest[1] >= $northeast[1] ) {
		return null;
	}
	return array( $southwest, $northeast );
}

function baiglass_map_region( $name ) {
	return trim( explode( ' - ', $name, 2 )[0] );
}

function baiglass_map_location( $input ) {
	$coords = baiglass_map_coordinates( $input['lat'] ?? '', $input['lng'] ?? '' );
	if ( ! $coords ) {
		return null;
	}
	return array(
		'lat' => $coords[0],
		'lng' => $coords[1],
		'region' => sanitize_text_field( $input['region'] ?? '' ),
		'name' => sanitize_text_field( $input['name'] ?? '' ),
		'description' => sanitize_textarea_field( $input['description'] ?? '' ),
		'color' => sanitize_hex_color( is_string( $input['color'] ?? null ) ? $input['color'] : '' ) ?: '',
	);
}

add_action( 'init', static function () {
	$capabilities = array_fill_keys( array(
		'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'delete_posts',
		'publish_posts', 'read_private_posts', 'delete_private_posts', 'delete_published_posts',
		'delete_others_posts', 'edit_private_posts', 'edit_published_posts', 'create_posts',
	), 'edit_theme_options' );
	register_post_type( 'baiglass_map_pin', array(
		'label' => __( 'Map markers', 'baiglass' ),
		'labels' => array( 'singular_name' => __( 'Map marker', 'baiglass' ) ),
		'public' => false,
		'show_ui' => true,
		'show_in_menu' => false,
		'capabilities' => $capabilities,
		'supports' => array( 'title' ),
		'map_meta_cap' => false,
		'rewrite' => false,
	) );
} );

function baiglass_map_post_locations( $id ) {
	$locations = get_post_meta( $id, '_baiglass_map_locations', true );
	if ( is_array( $locations ) ) {
		return $locations;
	}
	$legacy = baiglass_map_location( (array) get_post_meta( $id, '_baiglass_map_location', true ) );
	return $legacy ? array( $legacy ) : array();
}

function baiglass_map_save_post_locations( $id, $locations ) {
	return update_post_meta( $id, '_baiglass_map_locations', wp_slash( array_values( $locations ) ) );
}

function baiglass_map_pin_posts( $status = 'publish' ) {
	return get_posts( array(
		'post_type' => 'baiglass_map_pin',
		'post_status' => $status,
		'posts_per_page' => -1,
		'orderby' => 'title',
		'order' => 'ASC',
		'no_found_rows' => true,
	) );
}

function baiglass_map_region_matches( $marker, $region ) {
	if ( '' === $region ) {
		return true;
	}
	foreach ( array( $marker['region'], $marker['name'] ) as $value ) {
		if ( 0 === strcasecmp( $value, $region ) || 0 === stripos( $value, $region . ' - ' ) ) {
			return true;
		}
	}
	return false;
}

function baiglass_map_markers( $region = '' ) {
	static $markers;
	if ( ! isset( $markers ) ) {
		$markers = array();
		$tag_markers = array();
		$post_markers = array();
		$coordinate_markers = array();
		foreach ( baiglass_map_pin_posts() as $pin ) {
			$data = (array) get_post_meta( $pin->ID, '_baiglass_map_location', true );
			$marker = baiglass_map_location( $data );
			if ( ! $marker ) {
				continue;
			}
			$marker['name'] = $pin->post_title;
			$marker['region'] = $marker['region'] ?: baiglass_map_region( $marker['name'] );
			$marker['links'] = array();
			$marker['edit_id'] = $pin->ID;
			$marker['tag'] = $data['tag'] ?? '';
			$markers[ $pin->ID ] = $marker;
			$coordinate_markers[ $marker['lat'] . ',' . $marker['lng'] ][ $pin->ID ] = true;
			if ( ! empty( $data['tag'] ) ) {
				$tag_markers[ $data['tag'] ][ $pin->ID ] = true;
			}
			if ( ! empty( $data['post'] ) ) {
				$post_markers[ $data['post'] ][ $pin->ID ] = true;
			}
		}

		$match = array(
			'relation' => 'OR',
			array( 'key' => '_baiglass_map_location', 'compare' => 'EXISTS' ),
			array( 'key' => '_baiglass_map_locations', 'compare' => 'EXISTS' ),
		);
		$query = array(
			'post_type' => array( 'post', 'page' ), 'post_status' => 'publish', 'has_password' => false,
			'posts_per_page' => -1, 'no_found_rows' => true, 'ignore_sticky_posts' => true,
		);
		$posts = get_posts( $query + array( 'meta_query' => $match ) );
		if ( $tag_markers ) {
			$posts = array_merge( $posts, get_posts( $query + array( 'tag_slug__in' => array_keys( $tag_markers ) ) ) );
		}
		if ( $post_markers ) {
			$posts = array_merge( $posts, get_posts( $query + array( 'post__in' => array_keys( $post_markers ) ) ) );
		}

		$seen = array();
		foreach ( $posts as $post ) {
			if ( isset( $seen[ $post->ID ] ) ) {
				continue;
			}
			$seen[ $post->ID ] = true;
			$link = array( 'title' => baiglass_title( $post ), 'url' => get_permalink( $post ), 'edit_id' => $post->ID );
			$assigned = $post_markers[ $post->ID ] ?? array();
			foreach ( get_the_tags( $post ) ?: array() as $tag ) {
				$assigned += $tag_markers[ $tag->slug ] ?? array();
			}
			$locations = baiglass_map_post_locations( $post->ID );
			$location_snapshot = hash( 'sha256', serialize( $locations ) );
			foreach ( $locations as $index => $position ) {
				$coordinates = $position['lat'] . ',' . $position['lng'];
				$at_point = $coordinate_markers[ $coordinates ] ?? array();
				if ( ! $at_point ) {
					$position['name'] = $position['name'] ?: $link['title'];
					$position['region'] = $position['region'] ?: baiglass_map_region( $position['name'] );
					$position['links'] = array();
					$position['edit_id'] = $post->ID;
					$position['edit_index'] = $index;
					$position['edit_snapshot'] = $location_snapshot;
					$key = 'post-' . $post->ID . '-' . $index;
					$markers[ $key ] = $position;
					$coordinate_markers[ $coordinates ][ $key ] = true;
					$at_point = $coordinate_markers[ $coordinates ];
				}
				$assigned += $at_point;
			}
			foreach ( $assigned as $key => $unused ) {
				$markers[ $key ]['links'][] = $link;
			}
		}
	}
	return array_values( array_filter( $markers, static function ( $marker ) use ( $region ) {
		return baiglass_map_region_matches( $marker, $region );
	} ) );
}
