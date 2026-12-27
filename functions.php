<?php
/**
 * BaiGlass theme bootstrap.
 *
 * @package BaiGlass
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once get_theme_file_path( 'inc/settings.php' );
require_once get_template_directory() . '/inc/github-updates.php';
require_once get_template_directory() . '/inc/github-extras.php';
require_once get_theme_file_path( 'inc/article-options.php' );
require_once get_theme_file_path( 'inc/map.php' );
require_once get_theme_file_path( 'inc/map-data.php' );
require_once get_template_directory() . '/inc/installations.php';
if ( is_admin() ) {
	require_once get_theme_file_path( 'inc/settings-admin.php' );
	require_once get_theme_file_path( 'inc/map-admin.php' );
	require_once get_theme_file_path( 'inc/import.php' );
}
require_once get_theme_file_path( 'inc/articles.php' );
require_once get_theme_file_path( 'inc/home-cover.php' );
require_once get_theme_file_path( 'inc/shortcodes.php' );
require_once get_theme_file_path( 'inc/blocks.php' );
require_once get_theme_file_path( 'inc/profile.php' );
require_once get_theme_file_path( 'inc/customize.php' );
require_once get_theme_file_path( 'inc/legacy-blocks.php' );
require_once get_theme_file_path( 'inc/comments.php' );
require_once get_theme_file_path( 'inc/comment-reply-email.php' );
require_once get_theme_file_path( 'inc/comment-notice-email.php' );

function baiglass_setup() {
	load_theme_textdomain( 'baiglass', get_template_directory() . '/languages' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'post-formats', array( 'status' ) );
	add_theme_support( 'custom-header', array(
		'width' => 1600,
		'height' => 900,
		'flex-width' => true,
		'flex-height' => true,
		'header-text' => false,
	) );
	add_theme_support( 'custom-background' );
	add_theme_support( 'custom-logo', array( 'height' => 96, 'width' => 96, 'flex-height' => true, 'flex-width' => true ) );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
	add_theme_support( 'align-wide' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'wp-block-styles' );
	add_editor_style( 'assets/editor.css' );
	register_nav_menus( array(
		'primary' => __( 'Main navigation', 'baiglass' ),
		'drawer'  => __( 'Navigation drawer', 'baiglass' ),
		'footer'  => __( 'Footer links', 'baiglass' ),
	) );
}
add_action( 'after_setup_theme', 'baiglass_setup' );

add_action( 'init', static function () {
	register_block_style( 'core/quote', array(
		'name' => 'baiglass-tonal-quote',
		'label' => __( 'Tonal quote', 'baiglass' ),
	) );
	register_block_pattern( 'baiglass/reading-note', array(
		'title' => __( 'Reading note', 'baiglass' ),
		'categories' => array( 'text' ),
		'content' => '<!-- wp:heading --><h2 class="wp-block-heading">' . esc_html__( 'Reading note', 'baiglass' )
			. '</h2><!-- /wp:heading --><!-- wp:paragraph --><p>'
			. esc_html__( 'Summarize what you read and add your own observations.', 'baiglass' )
			. '</p><!-- /wp:paragraph -->',
	) );
} );

function baiglass_primary_seed() {
	return baiglass_article_override( 'primary' )
		?: ( 'custom' === baiglass_setting( 'color_source' ) ? baiglass_setting( 'custom_color' ) : '' )
		?: baiglass_setting( 'color' );
}

function baiglass_top_bar_palette() {
	$source = baiglass_setting( 'bar_color_source' );
	$bar = sanitize_hex_color( baiglass_article_override( 'bar_color' ) );
	$surface = baiglass_setting( 'surface_dark' );
	$primary_mode = '';
	if ( ! $bar ) {
		if ( 'preset' === $source ) {
			$bar = baiglass_setting( 'bar_color_preset' );
		} elseif ( 'custom' === $source ) {
			$bar = baiglass_setting( 'bar_color' );
		} elseif ( in_array( $source, array( 'primary_surface', 'primary_dark' ), true ) ) {
			$bar = baiglass_primary_seed();
			$primary_mode = $source;
		}
	}
	$bar = sanitize_hex_color( $bar );
	$dark = $bar;
	if ( 'primary_dark' === $primary_mode ) {
		$hex = ltrim( $bar, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = preg_replace( '/(.)/', '$1$1', $hex );
		}
		$channels = array_map( static function ( $channel ) {
			return (int) round( hexdec( $channel ) * baiglass_deep_primary_scale() );
		}, str_split( $hex, 2 ) );
		$dark = sprintf( '#%02x%02x%02x', ...$channels );
	} elseif ( 'primary_surface' === $primary_mode ) {
		$dark = $surface;
	} elseif ( in_array( $source, array( 'preset', 'custom' ), true ) && baiglass_setting( 'bar_dark_surface' ) ) {
		$dark = baiglass_setting( 'oled' ) ? '#050505' : $surface;
	}
	return array( $bar, $dark, $primary_mode );
}

function baiglass_deep_primary_scale() {
	return 0.48;
}

add_action( 'wp_head', static function () {
	list( $bar, $dark_bar, $primary_mode ) = baiglass_top_bar_palette();
	$light = $bar ?: '#ffffff';
	$dark_surface = baiglass_setting( 'oled' ) ? '#050505' : baiglass_setting( 'surface_dark' );
	$dark = $dark_bar ?: $dark_surface;
	$mode = baiglass_setting( 'mode' );
	$initial = in_array( $mode, array( 'dark', 'always-dark' ), true ) ? $dark : $light;
	printf( '<meta id="baiglass-theme-color" name="theme-color" content="%s">' . "\n", esc_attr( $initial ) );
	$config = wp_json_encode( array(
		'site' => home_url( '/' ),
		'consentRequired' => (bool) baiglass_setting( 'cookie' ),
		'themeColors' => array( 'light' => $light, 'dark' => $dark ),
		'primaryBarMode' => $primary_mode,
		'deepPrimaryScale' => baiglass_deep_primary_scale(),
	), JSON_HEX_TAG );
	$script = file_get_contents( get_theme_file_path( 'assets/appearance.js' ) );
	wp_print_inline_script_tag( $script . '(' . $config . ');', array( 'id' => 'baiglass-appearance' ) );
}, 0 );

add_action( 'widgets_init', function () {
	register_sidebar( array(
		'id' => 'baiglass-home-sidebar',
		'name' => __( 'Homepage sidebar', 'baiglass' ),
		'before_widget' => '<section id="%1$s" class="widget surface %2$s">',
		'after_widget' => '</section>',
		'before_title' => '<h2>',
		'after_title' => '</h2>',
	) );
	register_sidebar( array(
		'id' => 'baiglass-tools',
		'name' => __( 'Right widget drawer', 'baiglass' ),
		'before_widget' => '<section id="%1$s" class="widget %2$s">',
		'after_widget' => '</section>',
		'before_title' => '<h2>',
		'after_title' => '</h2>',
	) );
} );

add_filter( 'pre_option_link_manager_enabled', function () {
	return 1;
} );

function baiglass_surface_ink( $color ) {
	$luminance = baiglass_color_luminance( $color );
	$preferred = $luminance > 0.179 ? '#192322' : '#dbe2df';
	$ink = baiglass_color_luminance( $preferred );
	if ( ( max( $ink, $luminance ) + 0.05 ) / ( min( $ink, $luminance ) + 0.05 ) >= 4.5 ) {
		return $preferred;
	}
	return $luminance > 0.179 ? '#000000' : '#ffffff';
}

function baiglass_color_luminance( $color ) {
	$hex = ltrim( $color, '#' );
	if ( 3 === strlen( $hex ) ) {
		$hex = preg_replace( '/(.)/', '$1$1', $hex );
	}
	$channels = array_map( function ( $channel ) {
		$value = hexdec( $channel ) / 255;
		return $value <= 0.04045 ? $value / 12.92 : ( ( $value + 0.055 ) / 1.055 ) ** 2.4;
	}, str_split( $hex, 2 ) );
	return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
}

function baiglass_asset_uri( $asset ) {
	static $manifest;
	if ( null === $manifest ) {
		$file = get_template_directory() . '/assets/manifest.json';
		$manifest = is_readable( $file ) ? json_decode( file_get_contents( $file ), true ) : array();
	}
	$path = $manifest[ $asset ] ?? $asset;
	if ( $path !== $asset && ! is_readable( get_template_directory() . '/' . $path ) ) {
		$path = $asset;
	}
	return get_template_directory_uri() . '/' . $path;
}

add_action( 'wp_enqueue_scripts', function () {
	wp_register_style( 'baiglass-mdui', get_theme_file_uri( 'assets/vendor/mdui/mdui.css' ), array(), '2.1.5' );
	$version = wp_get_theme( get_template() )->get( 'Version' );
	wp_enqueue_style( 'baiglass', get_template_directory_uri() . '/style.css', array( 'baiglass-mdui' ), $version );
	wp_enqueue_style( 'baiglass-material3', baiglass_asset_uri( 'assets/material3/components.css' ), array( 'baiglass' ), null );
	wp_enqueue_style( 'baiglass-material-symbols', baiglass_asset_uri( 'assets/material-symbols.css' ), array( 'baiglass' ), null );
	if ( is_child_theme() ) {
		wp_enqueue_style( 'baiglass-child', get_stylesheet_uri(), array( 'baiglass' ), wp_get_theme()->get( 'Version' ) );
	}
	// Keep native tap highlights disabled even when a CDN serves an older stylesheet.
	wp_add_inline_style( 'baiglass', ':is(a[href], button, summary, label, input[type="button"], input[type="submit"], [role="button"]):not(#wpadminbar *){-webkit-tap-highlight-color:transparent}' );
	$color_source = baiglass_setting( 'color_source' );
	$primary_override = baiglass_article_override( 'primary' );
	$accent_source = baiglass_setting( 'accent_source' );
	$accent_override = baiglass_article_override( 'accent' ) ?: ( 'custom' === $accent_source ? baiglass_setting( 'custom_accent' ) : '' );
	$primary = baiglass_primary_seed();
	$dynamic_primary = 'dynamic' === $color_source && ! $primary_override;
	$dynamic_accent = 'dynamic' === $accent_source && ! $accent_override;
	$dynamic_photo = ( $dynamic_primary || $dynamic_accent ) && 'plain' !== baiglass_setting( 'home' )
		? esc_url_raw( baiglass_home_cover_sources()['src'], array( 'http', 'https' ) )
		: '';
	$selection_ink = baiglass_color_luminance( $primary ) > 0.179 ? '#000' : '#fff';
	wp_add_inline_style( 'baiglass', sprintf(
		':root{--seed:%s;--selection-ink:%s;--accent-seed:%s;--surface-light:%s;--surface-dark:%s;--surface-light-ink:%s;--surface-dark-ink:%s;--logo-height:%dpx}',
		$primary,
		$selection_ink,
		$accent_override ?: baiglass_setting( 'accent' ),
		baiglass_setting( 'surface_light' ),
		baiglass_setting( 'surface_dark' ),
		baiglass_surface_ink( baiglass_setting( 'surface_light' ) ),
		baiglass_surface_ink( baiglass_setting( 'surface_dark' ) ),
		baiglass_setting( 'brand_height' )
	) );
	list( $bar, $dark_bar ) = baiglass_top_bar_palette();
	$bar_styles = static function ( $color, $mode ) {
		$luminance = $color ? baiglass_color_luminance( $color ) : 0;
		// Keep midtones opaque so the content underneath cannot reverse the chosen contrast.
		$opacity = $luminance >= 0.12 && $luminance <= 0.25 ? '100%' : '92%';
		return sprintf(
			'{--bar-color:var(--bar-%1$s-color,%2$s);--bar-ink:var(--bar-%1$s-ink,%3$s);--bar-opacity:var(--bar-%1$s-opacity,%4$s)}',
			$mode, $color ?: 'var(--bar-default-fill)', $color ? ( $luminance > 0.179 ? '#000' : '#fff' ) : 'var(--bar-default-ink)', $opacity
		);
	};
	if ( $bar || $dark_bar ) {
		$dark_styles = $bar_styles( $dark_bar, 'dark' );
		wp_add_inline_style(
			'baiglass',
			':root' . $bar_styles( $bar, 'light' )
			. ':root[data-appearance="dark"],:root:is([data-mode="dark"],[data-mode="always-dark"]):not([data-appearance])' . $dark_styles
			. '@media (prefers-color-scheme: dark){:root[data-mode="auto"]:not([data-appearance])' . $dark_styles . '}'
		);
	}
	wp_enqueue_script( 'baiglass-shell', baiglass_asset_uri( 'assets/shell.js' ), array(), null, array( 'strategy' => 'defer' ) );
	$dependencies = array( 'baiglass-shell' );
	if ( is_singular() && baiglass_setting( 'share' ) && ! post_password_required() ) {
		wp_register_script( 'baiglass-qrcode', get_theme_file_uri( 'assets/vendor/qrcode.js' ), array(), '1.4.4', true );
		$dependencies[] = 'baiglass-qrcode';
	}
	wp_register_script( 'baiglass-mdui', get_theme_file_uri( 'assets/vendor/mdui/mdui.global.js' ), array(), '2.1.5', array( 'strategy' => 'defer' ) );
	$dependencies[] = 'baiglass-mdui';
	wp_enqueue_script( 'baiglass', baiglass_asset_uri( 'assets/theme.js' ), $dependencies, null, array( 'strategy' => 'defer' ) );
	wp_localize_script( 'baiglass-shell', 'BaiGlass', array(
		'commentPreview' => baiglass_setting( 'comment_markdown' ) ? rest_url( 'baiglass/v1/comment-preview' ) : '',
		'search' => baiglass_setting( 'live_search' ) ? rest_url( 'baiglass/v1/search' ) : '',
		'resume' => (bool) baiglass_setting( 'resume' ),
		'lightbox' => (bool) baiglass_setting( 'lightbox' ),
		'cookie' => (bool) baiglass_setting( 'cookie' ),
		'emojiData' => is_singular() && comments_open() && baiglass_setting( 'emoji' ) ? baiglass_asset_uri( 'assets/vendor/emoji.json' ) : '',
		'emojiGroups' => array( __( 'Faces and emotions', 'baiglass' ), __( 'People and gestures', 'baiglass' ), __( 'Animals and nature', 'baiglass' ), __( 'Food and drink', 'baiglass' ), __( 'Travel and places', 'baiglass' ), __( 'Activities', 'baiglass' ), __( 'Objects', 'baiglass' ), __( 'Symbols', 'baiglass' ), __( 'Flags', 'baiglass' ), __( 'Components', 'baiglass' ) ),
		'dynamicPhoto' => $dynamic_photo,
		'photoPaletteScript' => $dynamic_photo ? baiglass_asset_uri( 'assets/material3/photo-palette.js' ) : '',
		'dynamicPrimary' => $dynamic_primary,
		'dynamicAccent' => $dynamic_accent,
		'storageKey' => 'baiglass:' . home_url( '/' ),
		'strings' => array(
			'commentPreviewLoading' => __( 'Loading preview…', 'baiglass' ),
			'commentPreviewError' => __( 'Preview unavailable. Enter up to 5,000 characters and try again.', 'baiglass' ),
			'submenu' => __( 'Submenu for %s', 'baiglass' ),
			'searching' => __( 'Searching…', 'baiglass' ),
			'empty' => __( 'No matching articles.', 'baiglass' ),
			'searchError' => __( 'Live search is unavailable. Submit to search the site.', 'baiglass' ),
			'emojiError' => __( 'Emoji could not be loaded.', 'baiglass' ),
			'emojiEmpty' => __( 'No matching emoji.', 'baiglass' ),
			'feedError' => __( 'Could not load more articles.', 'baiglass' ),
			'feedLoading' => __( 'Loading articles…', 'baiglass' ),
			'feedDone' => __( 'All articles are loaded.', 'baiglass' ),
			'commentLoading' => __( 'Loading comments…', 'baiglass' ),
			'commentEnd' => __( 'No more comments', 'baiglass' ),
			'commentError' => __( 'Could not load comments. Use the page links to continue.', 'baiglass' ),
			'qrError' => __( 'Could not create a QR code. Copy the link instead.', 'baiglass' ),
			'copied' => __( 'Link copied', 'baiglass' ),
			'resume' => __( 'Continue reading', 'baiglass' ),
			'shareCardPreparing' => __( 'Preparing share card…', 'baiglass' ),
			'shareCardReady' => __( 'Share card ready. Select the share action again.', 'baiglass' ),
			'shareCardUnsupported' => __( 'Image sharing is unavailable in this browser. You can copy the article link.', 'baiglass' ),
			'shareCardError' => __( 'Could not create the share card.', 'baiglass' ),
			'offline' => __( 'You are offline. Search and commenting require a connection.', 'baiglass' ),
		),
	) );
	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
} );

function baiglass_footer_markup( $html ) {
	$html = baiglass_normalize_material_icons( baiglass_sanitize_footer_html( $html ) );
	return preg_replace_callback( '~<(i|span)\b[^>]*\bclass=["\x27][^"\x27]*\b(?:bai-sn-|mdx_sn_)([a-z0-9_-]+)[^"\x27]*["\x27][^>]*>(?:\s|&nbsp;|&#160;)*</\1>~i', static function ( $match ) {
		$key = strtolower( $match[2] );
		$aliases = array( 'twitter' => 'x', 'mail' => 'email', 'tel' => 'phone', 'home' => 'website' );
		$key = $aliases[ $key ] ?? $key;
		$platforms = baiglass_social_platforms();
		if ( ! isset( $platforms[ $key ] ) ) {
			return $match[0];
		}
		$tag = new WP_HTML_Tag_Processor( $match[0] );
		$tag->next_tag();
		$attributes = 'qq' === $key ? ' data-bai-qq-icon' : '';
		foreach ( array( 'mdui-tooltip', 'title' ) as $name ) {
			$value = $tag->get_attribute( $name );
			if ( is_string( $value ) && '' !== $value ) {
				$attributes .= ' ' . $name . '="' . esc_attr( $value ) . '"';
			}
		}
		return '<span class="footer-social-icon"' . $attributes . '>' . baiglass_social_icon( $key ) . '<span class="screen-reader-text">' . esc_html( $platforms[ $key ][0] ) . '</span></span>';
	}, $html );
}

function baiglass_home_widgets( $use_home_sidebar = true ) {
	if ( $use_home_sidebar && dynamic_sidebar( 'baiglass-home-sidebar' ) ) {
		return;
	}
	the_widget( 'WP_Widget_Recent_Posts', array( 'number' => 4 ), array(
		'before_widget' => '<section class="surface widget widget_recent_entries">',
		'after_widget' => '</section>',
		'before_title' => '<h2>',
		'after_title' => '</h2>',
	) );
}

function baiglass_brand_image() {
	if ( 'image' !== baiglass_setting( 'brand_mode' ) ) {
		return '';
	}
	return baiglass_setting( 'brand_image' ) ?: wp_get_attachment_image_url( (int) get_theme_mod( 'custom_logo' ), 'full' );
}

function baiglass_render_site_brand() {
	$name = baiglass_setting( 'brand_text' ) ?: get_bloginfo( 'name' );
	$image = baiglass_brand_image();
	?>
	<a href="<?php echo esc_url( home_url( '/' ) ); ?>">
		<?php if ( $image ) : ?>
			<img src="<?php echo esc_url( $image ); ?>" alt="<?php echo esc_attr( $name ); ?>">
		<?php else : ?>
			<?php echo esc_html( $name ); ?>
		<?php endif; ?>
	</a>
	<?php
}

function baiglass_symbol_name( $name ) {
	return 'info_outline' === $name ? 'info' : $name;
}

function baiglass_icon( $name ) {
	return '<span class="material-icons material-symbols-outlined" aria-hidden="true">' . esc_html( baiglass_symbol_name( $name ) ) . '</span>';
}

function baiglass_normalize_material_icons( $html ) {
	return preg_replace_callback( '~<mdui-icon\b[^>]*>\s*</mdui-icon\s*>~i', static function ( $match ) {
		$tag = new WP_HTML_Tag_Processor( $match[0] );
		$tag->next_tag();
		$name = $tag->get_attribute( 'name' );
		if ( ! is_string( $name ) || ! preg_match( '/^([a-z0-9_]+)(?:--(filled|outlined|rounded|sharp|two-tone))?$/D', $name, $parts ) ) {
			return $match[0];
		}

		$class = 'material-icons material-symbols-outlined';
		$label = $tag->get_attribute( 'aria-label' );
		$title = $tag->get_attribute( 'title' );
		$accessibility = is_string( $label ) && '' !== $label
			? ' role="img" aria-label="' . esc_attr( $label ) . '"'
			: ' aria-hidden="true"';
		$tooltip = is_string( $title ) && '' !== $title ? ' title="' . esc_attr( $title ) . '"' : '';
		return '<span class="' . $class . '"' . $accessibility . $tooltip . '>' . esc_html( baiglass_symbol_name( $parts[1] ) ) . '</span>';
	}, $html );
}

function baiglass_nav_icon( $title, $item, $args ) {
	if ( ! in_array( $args->theme_location ?? '', array( 'primary', 'drawer', 'footer' ), true ) ) {
		return $title;
	}
	$title = baiglass_normalize_material_icons( $title );
	foreach ( (array) $item->classes as $class ) {
		if ( preg_match( '/^social-([a-z0-9-]+)$/D', $class, $social ) && isset( baiglass_social_platforms()[ $social[1] ] ) ) {
			return baiglass_social_icon( $social[1] ) . ' ' . $title;
		}
		if ( preg_match( '/^icon-([a-z0-9_-]+)$/D', $class, $parts ) ) {
			return baiglass_icon( str_replace( '-', '_', $parts[1] ) ) . ' ' . $title;
		}
	}
	return $title;
}
add_filter( 'nav_menu_item_title', 'baiglass_nav_icon', 10, 3 );

add_filter( 'nav_menu_item_id', function ( $id, $item, $args ) {
	if ( 'baiglass-drawer-menu' === ( $args->menu_id ?? '' ) && $id ) {
		return 'drawer-' . $id;
	}
	return $id;
}, 10, 3 );

function baiglass_page_menu() {
	$is_current = is_front_page() && 'posts' === get_option( 'show_on_front' );
	echo '<ul class="main-menu"><li' . ( $is_current ? ' class="current-menu-item"' : '' ) . '><a href="' . esc_url( home_url( '/' ) ) . '"' . ( $is_current ? ' aria-current="page"' : '' ) . '>' . esc_html__( 'Home', 'baiglass' ) . '</a></li>';
	wp_list_pages( array( 'title_li' => '', 'depth' => 0 ) );
	echo '</ul>';
}

function baiglass_is_split_home() {
	return is_front_page() && ! is_paged() && 'split' === baiglass_setting( 'home' )
		&& ( ! is_page() || ! in_array( baiglass_page_template(), array( 'templates/links.php', 'templates/article.php' ), true ) );
}

function baiglass_page_template() {
	$aliases = array(
		'page-links.php' => 'templates/links.php',
		'page-postlike.php' => 'templates/article.php',
		'page-tags.php' => 'templates/tags.php',
		'page-timeline.php' => 'templates/timeline.php',
		'link.php' => 'templates/links.php',
		'link' => 'templates/links.php',
	);
	$stored = get_page_template_slug( get_queried_object_id() );
	return $aliases[ $stored ] ?? $stored;
}

add_filter( 'page_template_hierarchy', function ( $templates ) {
	$preferred = baiglass_page_template();
	if ( $preferred ) {
		array_unshift( $templates, $preferred );
	}
	return $templates;
} );

function baiglass_posts_url() {
	$page = (int) get_option( 'page_for_posts' );
	return 'page' === get_option( 'show_on_front' ) && $page && get_permalink( $page ) ? get_permalink( $page ) : home_url( '/' );
}
