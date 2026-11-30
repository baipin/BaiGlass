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

// Convert backtick spans before WordPress applies typographic substitutions.
function baiglass_inline_code( $html ) {
	if ( false === strpos( $html, chr( 96 ) ) ) {
		return $html;
	}

	$skip = array( 'pre', 'code', 'kbd', 'samp', 'script', 'style', 'textarea', 'title', 'template', 'svg', 'math' );
	$verbatim = array();
	$parts = wp_html_split( $html );
	foreach ( $parts as $index => $token ) {
		if ( isset( $token[0] ) && '<' === $token[0] ) {
			if ( preg_match( '~^<(/?)([a-z][a-z0-9:-]*)\b~i', $token, $tag ) ) {
				$name = strtolower( $tag[2] );
				if ( '/' === $tag[1] && end( $verbatim ) === $name ) {
					array_pop( $verbatim );
				} elseif ( '' === $tag[1] && in_array( $name, $skip, true ) && ! in_array( end( $verbatim ), array( 'script', 'style', 'textarea', 'title' ), true ) && ! preg_match( '~/\s*>$~', $token ) ) {
					$verbatim[] = $name;
				}
			}
			continue;
		}
		if ( ! $verbatim ) {
			$parts[ $index ] = preg_replace_callback( '~(?<![\\\\`])(`+)(?!`)([^\r\n]+?)(?<!`)\1(?!`)~', static function ( $match ) {
				$text = $match[2];
				if ( '' === trim( $text ) ) {
					return $match[0];
				}
				if ( ' ' === $text[0] && ' ' === substr( $text, -1 ) ) {
					$text = substr( $text, 1, -1 );
				}
				return '<code>' . esc_html( $text ) . '</code>';
			}, $token );
		}
	}
	return implode( '', $parts );
}
add_filter( 'the_content', 'baiglass_inline_code', 9 );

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
	$html = preg_replace_callback( '~<(h[2-6])(?=[\s>])((?:[^>"\x27]|"[^"]*"|\x27[^\x27]*\x27)*)>(.*?)</\1\s*>~is', function ( $match ) use ( &$items, &$ids, &$index ) {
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
	$levels = array();
	foreach ( $items as &$item ) {
		$level = $item[2];
		while ( $levels && end( $levels ) >= $level ) {
			array_pop( $levels );
		}
		$item[2] = count( $levels );
		$levels[] = $level;
	}
	unset( $item );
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
