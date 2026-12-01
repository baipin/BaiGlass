<?php
/**
 * Homepage cover sources and matching browser preloads.
 *
 * @package BaiGlass
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function baiglass_home_cover_sources() {
	static $cover;
	if ( isset( $cover ) ) {
		return $cover;
	}

	$custom = baiglass_setting( 'cover' );
	$header = $custom ? null : get_custom_header();
	$uploaded = $custom ?: ( $header->url ?? '' );
	$cover = array(
		'uploaded' => $uploaded,
		'src'      => $uploaded ?: get_theme_file_uri( 'assets/home.jpg' ),
		'srcset'   => '',
		'sizes'    => '100vw',
		'sources'  => array(),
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
		return $cover;
	}

	$cover['sources'] = array(
		array(
			'media'  => '(width <= 600px)',
			'srcset' => get_theme_file_uri( 'assets/home-mobile-480.avif' ) . ' 480w, ' . get_theme_file_uri( 'assets/home-mobile-900.avif' ) . ' 900w',
			'sizes'  => '100vw',
		),
		array(
			'media'  => '(width > 600px)',
			'srcset' => get_theme_file_uri( 'assets/home-wide-960.avif' ) . ' 960w, ' . get_theme_file_uri( 'assets/home-wide-1600.avif' ) . ' 1600w',
			'sizes'  => 'split' === baiglass_setting( 'home' ) ? '(min-width: 1025px) max(38.2vw, 134svh), 100vw' : '100vw',
		),
	);
	return $cover;
}

add_filter( 'wp_preload_resources', static function ( $resources ) {
	if ( 'plain' === baiglass_setting( 'home' ) || ! ( ( is_home() && ! is_paged() ) || ( is_front_page() && ! is_home() ) ) ) {
		return $resources;
	}
	if ( is_page() && in_array( baiglass_page_template(), array( 'templates/links.php', 'templates/article.php' ), true ) ) {
		return $resources;
	}

	$cover = baiglass_home_cover_sources();
	$attributes = array( 'as' => 'image', 'fetchpriority' => 'high' );
	if ( $cover['sources'] ) {
		foreach ( $cover['sources'] as $source ) {
			$resources[] = $attributes + array(
				'type'        => 'image/avif',
				'media'       => $source['media'],
				'imagesrcset' => $source['srcset'],
				'imagesizes'  => $source['sizes'],
			);
		}
	} elseif ( $cover['srcset'] ) {
		$resources[] = $attributes + array( 'imagesrcset' => $cover['srcset'], 'imagesizes' => $cover['sizes'] );
	} else {
		$resources[] = $attributes + array( 'href' => $cover['src'] );
	}
	return $resources;
} );
