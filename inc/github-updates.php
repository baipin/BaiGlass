<?php
/**
 * Stable GitHub updates for the standalone theme.
 *
 * @package BaiGlass
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function baiglass_github_theme_update( $update, $theme_data, $stylesheet ) {
	$repository = 'https://github.com/baipin/BaiGlass';
	if ( 'baiglass' !== $stylesheet || $repository !== ( $theme_data['UpdateURI'] ?? '' ) ) {
		return $update;
	}

	$response = wp_safe_remote_get(
		'https://api.github.com/repos/baipin/BaiGlass/releases/latest',
		array(
			'timeout' => 5,
			'headers' => array( 'Accept' => 'application/vnd.github+json' ),
		)
	);
	if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
		return $update;
	}

	$release = json_decode( wp_remote_retrieve_body( $response ), true );
	$tag = $release['tag_name'] ?? '';
	if ( ! is_string( $tag ) || ! preg_match( '/^v?(\\d+\\.\\d+\\.\\d+)$/D', $tag, $match ) || ! empty( $release['draft'] ) || ! empty( $release['prerelease'] ) ) {
		return $update;
	}

	$version = $match[1];
	$release_url = $repository . '/releases/tag/' . $tag;
	$package = $repository . '/releases/download/' . $tag . '/BaiGlass.zip';
	foreach ( (array) ( $release['assets'] ?? array() ) as $asset ) {
		if ( 'BaiGlass.zip' === ( $asset['name'] ?? '' ) && 'uploaded' === ( $asset['state'] ?? '' ) && $package === ( $asset['browser_download_url'] ?? '' ) ) {
			return array(
				'theme'   => $stylesheet,
				'version' => $version,
				'url'     => $release_url,
				'package' => $package,
			);
		}
	}

	return $update;
}
add_filter( 'update_themes_github.com', 'baiglass_github_theme_update', 10, 3 );
