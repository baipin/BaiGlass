<?php
/**
 * Homepage cover sources and matching browser preloads.
 *
 * @package BaiGlass
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function baiglass_bing_home_photo() {
	$photo = get_transient( 'baiglass_bing_photo' ) ?: array();
	if ( get_transient( 'baiglass_bing_photo_refresh' ) ) {
		return $photo;
	}

	// Back off if the request fails. Keep the last successful photo available.
	set_transient( 'baiglass_bing_photo_refresh', 1, HOUR_IN_SECONDS );
	$response = wp_safe_remote_get(
		'https://www.bing.com/HPImageArchive.aspx?format=js&idx=0&n=1&mkt=zh-CN',
		array( 'timeout' => 2, 'redirection' => 0, 'limit_response_size' => 16384 )
	);
	if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
		return $photo;
	}

	$data = json_decode( wp_remote_retrieve_body( $response ), true );
	$image = $data['images'][0] ?? array();
	$path = $image['url'] ?? '';
	if ( ! is_string( $path ) || 0 !== strpos( $path, '/th?' ) ) {
		return $photo;
	}

	$photo = array(
		'src' => esc_url_raw( 'https://www.bing.com' . $path, array( 'https' ) ),
		'title' => sanitize_text_field( $image['title'] ?? '' ),
		'credit' => sanitize_text_field( $image['copyright'] ?? '' ),
	);
	set_transient( 'baiglass_bing_photo', $photo, WEEK_IN_SECONDS );
	set_transient( 'baiglass_bing_photo_refresh', 1, 6 * HOUR_IN_SECONDS );
	return $photo;
}

function baiglass_home_cover_sources() {
	static $cover;
	if ( isset( $cover ) ) {
		return $cover;
	}

	if ( 'bing' === baiglass_setting( 'home_cover_source' ) ) {
		$bing = baiglass_bing_home_photo();
		if ( $bing ) {
			$cover = $bing + array( 'uploaded' => '', 'srcset' => '', 'sizes' => '100vw' );
			return $cover;
		}
	}

	$custom = baiglass_setting( 'cover' );
	$header = $custom ? null : get_custom_header();
	$uploaded = $custom ?: ( $header->url ?? '' );
	$cover = array(
		'uploaded' => $uploaded,
		'src'      => $uploaded ?: get_theme_file_uri( 'assets/home.jpg' ),
		'srcset'   => '',
		'sizes'    => '100vw',
	);
	if ( $uploaded ) {
		$attachment = absint( $header->attachment_id ?? 0 ) ?: attachment_url_to_postid( $uploaded );
		if ( $attachment ) {
			$cover['srcset'] = wp_get_attachment_image_srcset( $attachment, 'full' ) ?: '';
			if ( $cover['srcset'] ) {
				// Landscape images can cover a portrait frame by cropping both sides.
				$metadata = wp_get_attachment_metadata( $attachment );
				$width = (int) ( $metadata['width'] ?? 0 );
				$height = (int) ( $metadata['height'] ?? 0 );
				$ratio = $width > 0 && $height > 0 ? $width / $height : 1;
				$layout = baiglass_setting( 'home' );
				$height_vh = 'immersive' === $layout ? 100 : (int) baiglass_setting( 'hero_height' );
				$portrait_size = 'max(100vw, ' . (int) ceil( $height_vh * $ratio ) . 'svh)';
				$cover['sizes'] = 'split' === $layout
					? '(min-width: 1025px) max(38.2vw, ' . (int) ceil( 100 * $ratio ) . 'svh), ' . $portrait_size
					: $portrait_size;
			}
		}
	}

	return $cover;
}

function baiglass_has_home_cover() {
	return 'plain' !== baiglass_setting( 'home' )
		&& ( ( is_home() && ! is_paged() ) || ( is_front_page() && ! is_home() ) )
		&& ( ! is_page() || ! in_array( baiglass_page_template(), array( 'templates/links.php', 'templates/article.php' ), true ) );
}

add_action( 'wp_enqueue_scripts', static function () {
	if ( baiglass_has_home_cover() && baiglass_setting( 'photo_intro' ) ) {
		// Keep the edge positioning in sync with the markup on sites that cache style.css.
		wp_add_inline_style( 'baiglass', file_get_contents( get_template_directory() . '/assets/photo-introduction.css' ) );
	}
}, 11 );

add_filter( 'wp_preload_resources', static function ( $resources ) {
	if ( ! baiglass_has_home_cover() ) {
		return $resources;
	}

	$cover = baiglass_home_cover_sources();
	$attributes = array( 'as' => 'image', 'fetchpriority' => 'high' );
	if ( $cover['srcset'] ) {
		$resources[] = $attributes + array( 'imagesrcset' => $cover['srcset'], 'imagesizes' => $cover['sizes'] );
	} else {
		$resources[] = $attributes + array( 'href' => $cover['src'] );
	}
	return $resources;
} );
