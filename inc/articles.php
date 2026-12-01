<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function baiglass_title( $post = null ) {
	return wp_strip_all_tags( get_the_title( $post ) ) ?: __( 'Untitled', 'baiglass' );
}

function baiglass_excerpt( $post, $length = 32 ) {
	if ( post_password_required( $post ) ) {
		return __( 'This article is password protected.', 'baiglass' );
	}
	$text = $post->post_excerpt ?: excerpt_remove_blocks( $post->post_content );
	return wp_trim_words( wp_strip_all_tags( strip_shortcodes( $text ), true ), $length );
}

function baiglass_article_views( $post_id ) {
	$current = array_sum( array_map( 'absint', get_post_meta( $post_id, '_baiglass_views', false ) ) );
	return $current + absint( get_post_meta( $post_id, 'views', true ) );
}

add_action( 'template_redirect', static function () {
	if ( 'GET' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! is_singular( 'post' ) || is_preview() ||
		is_feed() || is_embed() || get_query_var( 'cpage' ) || post_password_required() ||
		! baiglass_setting( 'card_views' ) ) {
		return;
	}
	$post = get_queried_object();
	if ( 'publish' !== $post->post_status || '' !== $post->post_password ) {
		return;
	}

	global $wpdb;
	$key = '_baiglass_views';
	$row = $wpdb->get_var( $wpdb->prepare(
		"SELECT MIN(meta_id) FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = %s",
		$post->ID,
		$key
	) );
	if ( $row ) {
		$updated = $wpdb->query( $wpdb->prepare(
			"UPDATE {$wpdb->postmeta} SET meta_value = meta_value + 1 WHERE meta_id = %d",
			$row
		) );
		if ( $updated ) {
			wp_cache_delete( $post->ID, 'post_meta' );
		}
	} else {
		// Concurrent first views can create separate rows. The reader sums those rows.
		add_post_meta( $post->ID, $key, 1 );
	}
} );

function baiglass_read_time( $post, $compact = false ) {
	$text = wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
	$cjk = '/[\p{Han}\p{Hiragana}\p{Katakana}\p{Hangul}]/u';
	$characters = (int) preg_match_all( $cjk, $text );
	$words = (int) preg_match_all( '/[\p{L}\p{N}]+/u', preg_replace( $cjk, ' ', $text ) ?? '' );
	$minutes = max( 1, (int) ceil( $words / 220 + $characters / 450 ) );
	if ( $compact ) {
		return number_format_i18n( $minutes );
	}
	/* translators: %s: estimated number of minutes. */
	return sprintf( _n( '%s min read', '%s min read', $minutes, 'baiglass' ), number_format_i18n( $minutes ) );
}

function baiglass_featured_posts() {
	$args = array( 'numberposts' => baiglass_setting( 'featured_count' ), 'has_password' => false );
	if ( 'category' === baiglass_setting( 'featured_source' ) ) {
		$category = get_category_by_slug( baiglass_setting( 'featured_category' ) );
		if ( $category ) {
			$args['cat'] = $category->term_id;
		}
		return get_posts( $args );
	}
	$sticky = array_filter( array_map( 'absint', (array) get_option( 'sticky_posts' ) ) );
	return $sticky ? get_posts( $args + array( 'post__in' => $sticky ) ) : array();
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'baiglass/v1', '/search', array(
		'methods' => WP_REST_Server::READABLE,
		'permission_callback' => '__return_true',
		'args' => array(
			'q' => array(
				'required' => true,
				'type' => 'string',
				'minLength' => 1,
				'maxLength' => 100,
				'sanitize_callback' => 'sanitize_text_field',
			),
		),
		'callback' => function ( WP_REST_Request $request ) {
			$term = $request->get_param( 'q' );
			if ( '' === trim( $term ) ) {
				return rest_ensure_response( array() );
			}
			$query = new WP_Query( array(
				's' => $term,
				'post_type' => array( 'post', 'page' ),
				'post_status' => 'publish',
				'has_password' => false,
				'posts_per_page' => 7,
				'ignore_sticky_posts' => true,
				'no_found_rows' => true,
			) );
			return rest_ensure_response( array_map( function ( $post ) {
				return array(
					'title' => wp_specialchars_decode( baiglass_title( $post ), ENT_QUOTES ),
					'url' => get_permalink( $post ),
					'excerpt' => baiglass_excerpt( $post, 19 ),
				);
			}, $query->posts ) );
		},
	) );
} );

add_action( 'wp_head', function () {
	if ( ! baiglass_setting( 'seo' ) ) {
		return;
	}
	if ( ! is_singular() || ! post_password_required() ) {
		$keywords = baiglass_article_override( 'seo_keywords' );
		if ( '' === $keywords && is_front_page() ) {
			$keywords = baiglass_setting( 'seo_keywords' );
		}
		if ( '' !== $keywords ) {
			printf( '<meta name="keywords" content="%s">' . "\n", esc_attr( $keywords ) );
		}
	}
	$home_description = baiglass_setting( 'seo_description' );
	if ( is_front_page() && $home_description ) {
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( $home_description ) );
		return;
	}
	if ( ! is_singular() || post_password_required() ) {
		return;
	}
	$post = get_queried_object();
	$description = baiglass_excerpt( $post );
	$image = get_the_post_thumbnail_url( $post, 'large' );
	$values = array(
		'og:type' => is_single() ? 'article' : 'website',
		'og:title' => baiglass_title( $post ),
		'og:site_name' => get_bloginfo( 'name' ),
		'og:url' => get_permalink( $post ),
		'og:description' => $description,
		'og:image' => $image,
	);
	foreach ( array_filter( $values ) as $property => $value ) {
		printf( '<meta property="%s" content="%s">' . "\n", esc_attr( $property ), esc_attr( $value ) );
	}
	if ( $description ) {
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( $description ) );
	}
	printf( '<meta name="twitter:card" content="%s">' . "\n", $image ? 'summary_large_image' : 'summary' );
}, 5 );

function baiglass_image_loading( $default = '' ) {
	switch ( baiglass_setting( 'lazyload_policy' ) ) {
		case 'off':
			return 'eager';
		case 'speed':
			return 'lazy';
		default:
			return $default;
	}
}

add_filter( 'wp_lazy_loading_enabled', static function ( $enabled, $tag_name ) {
	return $enabled && ( 'img' !== $tag_name || is_admin() || 'off' !== baiglass_setting( 'lazyload_policy' ) );
}, 10, 2 );

function baiglass_apply_image_loading( $html ) {
	if ( is_admin() || is_feed() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || false === stripos( $html, '<img' ) ) {
		return $html;
	}
	$loading = baiglass_image_loading();
	if ( '' === $loading ) {
		return $html;
	}

	$images = new WP_HTML_Tag_Processor( $html );
	while ( $images->next_tag( 'IMG' ) ) {
		if ( ! $images->get_attribute( 'src' ) || $images->has_class( 'emoji' ) || $images->has_class( 'wp-smiley' ) ) {
			continue;
		}
		$prioritized = 'high' === $images->get_attribute( 'fetchpriority' );
		$images->set_attribute( 'loading', $prioritized ? 'eager' : $loading );
	}
	return $images->get_updated_html();
}

foreach ( array( 'the_content', 'widget_text_content', 'widget_block_content', 'get_avatar' ) as $image_filter ) {
	add_filter( $image_filter, 'baiglass_apply_image_loading', 99 );
}

function baiglass_default_featured_image_url() {
	return baiglass_setting( 'show_default_cover' )
		? baiglass_setting( 'default_cover' ) ?: get_theme_file_uri( 'assets/dpic.jpg' )
		: '';
}

function baiglass_featured_image( $post, $size, $attributes = array(), $allow_fallback = true ) {
	if ( post_password_required( $post ) ) {
		return '';
	}
	$image = get_the_post_thumbnail( $post, $size, $attributes );
	if ( $image || ! $allow_fallback ) {
		return $image;
	}

	$source = baiglass_default_featured_image_url();
	if ( ! $source ) {
		return '';
	}

	$loading = isset( $attributes['loading'] ) ? ' loading="' . esc_attr( $attributes['loading'] ) . '"' : '';
	$priority = 'high' === ( $attributes['fetchpriority'] ?? '' ) ? ' fetchpriority="high"' : '';
	return '<img src="' . esc_url( $source ) . '" alt=""' . $loading . $priority . '>';
}

function baiglass_heading_outline( $html ) {
	$items = array();
	if ( ! baiglass_setting( 'toc' ) ) {
		return array( $html, $items );
	}
	$ids = array();
	$scan = new WP_HTML_Tag_Processor( $html );
	while ( $scan->next_tag() ) {
		$id = $scan->get_attribute( 'id' );
		if ( is_string( $id ) && '' !== $id ) {
			$ids[ $id ] = true;
		}
	}
	$index = 0;
	$html = preg_replace_callback( '~<(h[1-6])(?=[\s>])((?:[^>"\x27]|"[^"]*"|\x27[^\x27]*\x27)*)>(.*?)</\1\s*>~is', function ( $match ) use ( &$items, &$ids, &$index ) {
		$label = trim( html_entity_decode( wp_strip_all_tags( $match[3] ), ENT_QUOTES, 'UTF-8' ) );
		if ( '' === $label ) {
			return $match[0];
		}
		$tag = new WP_HTML_Tag_Processor( $match[0] );
		$tag->next_tag();
		$id = $tag->get_attribute( 'id' );
		if ( ! is_string( $id ) || '' === $id ) {
			do {
				$id = 'section-' . ++$index;
			} while ( isset( $ids[ $id ] ) );
			$ids[ $id ] = true;
			$tag->set_attribute( 'id', $id );
		}
		$items[] = array( $id, $label, (int) $match[1][1] );
		return $tag->get_updated_html();
	}, $html );
	if ( $items ) {
		$first_level = min( array_column( $items, 2 ) );
		$ancestors = array();
		$numbers = array();
		foreach ( $items as &$item ) {
			$level = $item[2];
			while ( $ancestors && end( $ancestors ) >= $level ) {
				array_pop( $ancestors );
			}
			$depth = count( $ancestors );
			$ancestors[] = $level;
			$numbers = array_slice( $numbers, 0, $depth + 1 );
			$numbers[ $depth ] = ( $numbers[ $depth ] ?? 0 ) + 1;
			$item[2] -= $first_level;
			$item[3] = implode( '.', $numbers );
		}
		unset( $item );
	}
	return array( $html, $items );
}

function baiglass_related_posts() {
	if ( ! baiglass_setting( 'related' ) ) {
		return array();
	}
	$is_tag = 'tag' === baiglass_setting( 'related_source' );
	$ids = $is_tag ? wp_get_post_tags( get_the_ID(), array( 'fields' => 'ids' ) ) : wp_get_post_categories( get_the_ID() );
	if ( is_wp_error( $ids ) || ! $ids ) {
		return array();
	}
	return get_posts( array(
		( $is_tag ? 'tag__in' : 'category__in' ) => $ids,
		'post__not_in' => array( get_the_ID() ),
		'has_password' => false,
		'numberposts' => baiglass_setting( 'related_count' ),
	) );
}

add_action( 'set_comment_cookies', function ( $comment, $user, $cookies_consent ) {
	if ( $cookies_consent && ! headers_sent() ) {
		setcookie( 'baiglass_recent_comment', '1', array(
			'expires' => time() + 15 * MINUTE_IN_SECONDS,
			'path' => COOKIEPATH ?: '/',
			'secure' => is_ssl(),
			'httponly' => true,
			'samesite' => 'Lax',
		) );
	}
}, 10, 3 );

add_filter( 'wp_generate_tag_cloud_data', static function ( $tags ) {
	if ( baiglass_setting( 'colorful_tags' ) ) {
		$position = 0;
		foreach ( $tags as &$tag ) {
			$tag['class'] .= ' bai-tag-color bai-tag-color-' . ( $position++ % 6 );
		}
		unset( $tag );
	}
	return $tags;
} );
