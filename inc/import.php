<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function baiglass_legacy_options() {
	$source = get_option( 'mdx_all_options' );
	return is_array( $source ) ? $source : array();
}

function baiglass_import_settings( $source ) {
	$definitions = baiglass_settings();
	$mods = (array) get_theme_mods();
	$values = array();
	$read = static function ( $key ) use ( $source ) {
		$value = $source[ 'mdx_' . $key ] ?? null;
		return is_scalar( $value ) ? (string) $value : null;
	};
	$plain = array(
		'styles_hex' => 'custom_color', 'act_hex' => 'custom_accent', 'index_say' => 'intro',
		'notice' => 'notice', 'say_after' => 'article_note', 'side_head' => 'profile_image', 'side_name' => 'profile_name',
		'side_more' => 'profile_bio', 'footer_say' => 'footer_text', 'footer' => 'footer_content', 'logo' => 'brand_image',
		'logo_text' => 'brand_text', 'hot_posts_num' => 'featured_count', 'hot_posts_text' => 'featured_title',
		'all_posts_text' => 'feed_title', 'you_may_like_num' => 'related_count',
		'you_may_like_text' => 'related_title', 'post_money' => 'donation',
		'submit_comment' => 'comment_submit', 'ad' => 'ad', 'seo_des' => 'seo_description',
		'icp_num' => 'icp', 'wangan_num' => 'psb',
	);
	foreach ( $plain as $from => $to ) {
		$value = $read( $from );
		if ( null !== $value ) {
			$values[ $to ] = html_entity_decode( $value, ENT_QUOTES, 'UTF-8' );
		}
	}
	$flags = array(
		'side_info' => 'profile', 'hot_posts' => 'featured', 'echo_post_sum' => 'card_excerpt',
		'img_box' => 'lightbox', 'img_box_show_alt' => 'lightbox_caption', 'read_pro' => 'resume',
		'toc' => 'toc', 'author_card' => 'author', 'you_may_like' => 'related',
		'real_search' => 'live_search', 'comment_emj' => 'emoji', 'widget' => 'widgets',
		'tags_color' => 'colorful_tags', 'auto_des' => 'seo', 'logged_in_ad' => 'ad_signed_in', 'gravatar_actived' => 'link_gravatar',
	);
	foreach ( $flags as $from => $to ) {
		if ( null !== $read( $from ) ) {
			$values[ $to ] = rest_sanitize_boolean( $read( $from ) );
		}
	}
	$choices = array(
		'comment_ajax' => array( 'comment_pagination', array( 'true' => 'more', 'false' => 'pages' ) ),
		'index_show' => array( 'home', array( '0' => 'photo', '1' => 'simple', '2' => 'split', '4' => 'plain' ) ),
		'default_style' => array( 'list', array( '1' => 'masonry', '2' => 'list', '3' => 'clean', '4' => 'grid', '5' => 'plain' ) ),
		'post_style' => array( 'article', array( '0' => 'standard', '1' => 'compact', '2' => 'glass', '3' => 'plain' ) ),
		'styles_footer' => array( 'footer', array( '1' => 'full', '2' => 'minimal', '3' => 'center' ) ),
		'logo_way' => array( 'brand_mode', array( '1' => 'text', '2' => 'image', '3' => 'text' ) ),
		'md2' => array( 'shape', array( 'true' => 'rounded', 'false' => 'classic' ) ),
		'post_list_img_height' => array( 'card_image', array( 'auto' => 'natural', 'fixed' => 'fixed' ) ),
		'friendly_links_style' => array( 'link_style', array( '0' => 'grid', '1' => 'cards' ) ),
		'link_rand_order' => array( 'link_order', array( 'true' => 'rand', 'false' => 'name' ) ),
		'you_may_like_way' => array( 'related_source', array( 'tag' => 'tag', 'category' => 'category' ) ),
		'hot_posts_get' => array( 'featured_source', array( 'sticky' => 'sticky', 'cat' => 'category', 'category' => 'category' ) ),
	);
	foreach ( $choices as $from => list( $to, $map ) ) {
		$value = $read( $from );
		if ( null !== $value && isset( $map[ $value ] ) ) {
			$values[ $to ] = $map[ $value ];
		}
	}
	if ( 'wide' === $read( 'post_list_width' ) ) {
		$values['list'] = 'masonry';
	}
	if ( '1' === $read( 'logo_way' ) ) {
		$values['brand_text'] = '';
	}
	$forced_dark = $read( 'styles_dark' );
	$night = $read( 'night_style' );
	if ( in_array( $forced_dark, array( 'enable', 'oled' ), true ) ) {
		$values['mode'] = 'always-dark';
		$values['oled'] = 'oled' === $forced_dark;
	} elseif ( null !== $night ) {
		$values['mode'] = 'system' === $read( 'auto_night_style' ) && 'false' !== $night ? 'auto' : 'light';
		$values['oled'] = 'oled' === $night;
	}
	if ( null !== $read( 'cookie' ) ) {
		$values['cookie'] = '' !== trim( $read( 'cookie' ) );
	}
	foreach ( array( 'index_img' => 'cover', 'post_def_img_url' => 'default_cover' ) as $from => $to ) {
		$url = $read( $from );
		if ( $url && in_array( wp_parse_url( $url, PHP_URL_SCHEME ), array( 'https', 'http' ), true )
			&& ( 'default_cover' !== $to || 'true' === $read( 'post_def_img' ) ) ) {
			$values[ $to ] = $url;
		}
	}
	$category = $read( 'hot_posts_cat' );
	if ( $category ) {
		$term = get_category_by_slug( $category ) ?: get_term_by( 'name', $category, 'category' );
		$values['featured_category'] = $term ? $term->slug : sanitize_title( $category );
	}

	$imported = 0;
	foreach ( $values as $name => $value ) {
		$key = 'baiglass_' . $name;
		if ( array_key_exists( $key, $mods ) ) {
			continue;
		}
		$value = baiglass_sanitize_setting( $name, $value, $definitions[ $name ] );
		set_theme_mod( $key, $value );
		++$imported;
	}

	$legacy_mods = (array) get_option( 'theme_mods_mdx', array() );
	$locations = (array) get_theme_mod( 'nav_menu_locations', array() );
	$menu = absint( $legacy_mods['nav_menu_locations']['mdx_menu'] ?? 0 );
	if ( $menu && wp_get_nav_menu_object( $menu ) && ! has_nav_menu( 'drawer' ) ) {
		$locations['drawer'] = $menu;
		if ( ! has_nav_menu( 'primary' ) ) {
			$locations['primary'] = $menu;
		}
		set_theme_mod( 'nav_menu_locations', $locations );
		++$imported;
	}
	$sidebars = wp_get_sidebars_widgets();
	$widgets = $sidebars['widget_right'] ?? $legacy_mods['sidebars_widgets']['data']['widget_right'] ?? array();
	$assigned = array_filter( $sidebars, static function ( $id ) {
		return ! in_array( $id, array( 'wp_inactive_widgets', 'widget_right' ), true );
	}, ARRAY_FILTER_USE_KEY );
	$widgets = array_values( array_diff( (array) $widgets, ...array_values( $assigned ) ) );
	if ( $widgets && empty( $sidebars['baiglass-tools'] ) ) {
		$sidebars['baiglass-tools'] = $widgets;
		$sidebars['wp_inactive_widgets'] = array_values( array_diff( $sidebars['wp_inactive_widgets'] ?? array(), $widgets ) );
		wp_set_sidebars_widgets( $sidebars );
		++$imported;
	}
	return $imported;
}

add_action( 'admin_post_baiglass_import', function () {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to edit theme settings.', 'baiglass' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'baiglass_import' );
	$source = baiglass_legacy_options();
	$total = $source ? baiglass_import_settings( $source ) : 0;
	wp_safe_redirect( add_query_arg( 'baiglass-imported', (string) $total, admin_url( 'admin.php?page=baiglass' ) ) );
	exit;
} );
