<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function baiglass_palette() {
	return array(
		'#0f766e' => __( 'Teal', 'baiglass' ), '#2563eb' => __( 'Blue', 'baiglass' ),
		'#4338ca' => __( 'Indigo', 'baiglass' ), '#7c3aed' => __( 'Violet', 'baiglass' ),
		'#9333a0' => __( 'Purple', 'baiglass' ), '#a61f62' => __( 'Pink', 'baiglass' ),
		'#be123c' => __( 'Rose', 'baiglass' ), '#b91c1c' => __( 'Red', 'baiglass' ),
		'#b34224' => __( 'Terracotta', 'baiglass' ), '#b45309' => __( 'Orange', 'baiglass' ),
		'#8c6100' => __( 'Amber', 'baiglass' ), '#766700' => __( 'Gold', 'baiglass' ),
		'#55701a' => __( 'Olive', 'baiglass' ), '#4d7c0f' => __( 'Lime', 'baiglass' ),
		'#15803d' => __( 'Green', 'baiglass' ), '#047857' => __( 'Emerald', 'baiglass' ),
		'#0e7490' => __( 'Cyan', 'baiglass' ), '#0369a1' => __( 'Sky', 'baiglass' ),
		'#58413a' => __( 'Brown', 'baiglass' ), '#475569' => __( 'Slate', 'baiglass' ),
	);
}

function baiglass_settings() {
	$color_sources = array( 'preset' => __( 'Preset palette', 'baiglass' ), 'custom' => __( 'Custom color', 'baiglass' ), 'dynamic' => __( 'Dynamic colors', 'baiglass' ) );
	$card_styles = array(
		'cover' => __( 'Cover above text', 'baiglass' ),
		'overlay' => __( 'Text over cover', 'baiglass' ),
		'cover-title' => __( 'Title on cover, excerpt below', 'baiglass' ),
		'cover-panel' => __( 'Masked text on cover, metadata below', 'baiglass' ),
		'text' => __( 'Text only', 'baiglass' ),
	);
	return array(
		'brand_mode' => array( __( 'Site logo format', 'baiglass' ), 'image', 'select', array(
			'text' => __( 'Text only', 'baiglass' ),
			'image' => __( 'Image logo', 'baiglass' ),
		) ),
		'brand_text' => array( __( 'Logo text', 'baiglass' ), '', 'text' ),
		'brand_height' => array( __( 'Logo display height', 'baiglass' ), 56, 'logo_size' ),
		'brand_image' => array( __( 'Logo image', 'baiglass' ), '', 'image' ),
		'link_order' => array( __( 'Friend links order', 'baiglass' ), 'name', 'select', array(
			'name' => __( 'By name', 'baiglass' ),
			'rand' => __( 'Random', 'baiglass' ),
		) ),
		'link_gravatar' => array( __( 'Use Gravatar for friend links', 'baiglass' ), false, 'checkbox' ),
		'link_style' => array( __( 'Friend links layout', 'baiglass' ), 'grid', 'select', array(
			'grid' => __( 'Uniform grid', 'baiglass' ),
			'cards' => __( 'Cards', 'baiglass' ),
		) ),
		'home' => array( __( 'Home layout', 'baiglass' ), 'photo', 'select', array(
			'photo' => __( 'Photo hero', 'baiglass' ), 'simple' => __( 'Compact hero', 'baiglass' ),
			'split' => __( 'Two-column intro', 'baiglass' ),
			'immersive' => __( 'Immersive full-page background', 'baiglass' ),
			'plain' => __( 'Plain title', 'baiglass' ),
		) ),
		'list' => array( __( 'Article listing', 'baiglass' ), 'masonry', 'select', array(
			'masonry' => __( 'Waterfall', 'baiglass' ), 'list' => __( 'Horizontal list', 'baiglass' ),
			'clean' => __( 'Text cards', 'baiglass' ), 'grid' => __( 'Uniform grid', 'baiglass' ),
			'plain' => __( 'Plain list', 'baiglass' ),
		) ),
		'article' => array( __( 'Article layout', 'baiglass' ), 'standard', 'select', array(
			'standard' => __( 'Standard', 'baiglass' ), 'compact' => __( 'Compact', 'baiglass' ),
			'glass' => __( 'Glass', 'baiglass' ), 'plain' => __( 'Plain', 'baiglass' ),
		) ),
		'article_image' => array( __( 'Featured image on inner pages', 'baiglass' ), 'gradient', 'select', array(
			'banner' => __( 'Banner below the title', 'baiglass' ),
			'gradient' => __( 'Photo background with gradient', 'baiglass' ),
			'immersive' => __( 'Immersive photo with floating title', 'baiglass' ),
			'full-image' => __( 'Full image below the title', 'baiglass' ),
			'hidden' => __( 'Hide featured image', 'baiglass' ),
		) ),
		'inner_default_cover' => array( __( 'Fallback cover when no featured image is set', 'baiglass' ), 'all', 'select', array(
			'posts' => __( 'Use the configured default image on posts only', 'baiglass' ),
			'all' => __( 'Show a default image on posts and pages', 'baiglass' ),
			'hidden' => __( 'Hide the fallback cover', 'baiglass' ),
		) ),
		'article_date' => array( __( 'Date shown on articles', 'baiglass' ), 'published', 'select', array(
			'published' => __( 'Publication date', 'baiglass' ),
			'modified' => __( 'Last updated', 'baiglass' ),
			'hidden' => __( 'Hide date', 'baiglass' ),
		) ),
		'article_note' => array( __( 'End-of-article note', 'baiglass' ), '', 'textarea' ),
		'footer' => array( __( 'Footer layout', 'baiglass' ), 'full', 'select', array(
			'full' => __( 'Split columns', 'baiglass' ),
			'center' => __( 'Single column', 'baiglass' ),
			'minimal' => __( 'Compact links and credit', 'baiglass' ),
		) ),
		'footer_alignment' => array( __( 'Single-column footer alignment', 'baiglass' ), 'center', 'select', array(
			'left' => __( 'Align left', 'baiglass' ),
			'center' => __( 'Centered', 'baiglass' ),
			'right' => __( 'Align right', 'baiglass' ),
		) ),
		'shape' => array( __( 'Card finish', 'baiglass' ), 'rounded', 'select', array(
			'rounded' => __( 'Material 3 rounded', 'baiglass' ), 'classic' => __( 'Classic corners', 'baiglass' ),
		) ),
		'mode' => array( __( 'Default appearance', 'baiglass' ), 'auto', 'select', array(
			'auto' => __( 'System', 'baiglass' ), 'light' => __( 'Light', 'baiglass' ),
			'dark' => __( 'Dark', 'baiglass' ), 'always-dark' => __( 'Always dark', 'baiglass' ),
		) ),
		'color_source' => array( __( 'Primary color source', 'baiglass' ), sanitize_hex_color( get_theme_mod( 'baiglass_custom_color', '' ) ) ? 'custom' : 'preset', 'select', $color_sources ),
		'accent_source' => array( __( 'Accent color source', 'baiglass' ), sanitize_hex_color( get_theme_mod( 'baiglass_custom_accent', '' ) ) ? 'custom' : 'preset', 'select', $color_sources ),
		'color' => array( __( 'Preset primary color', 'baiglass' ), '#0f766e', 'select', baiglass_palette() ),
		'accent' => array( __( 'Preset accent color', 'baiglass' ), '#0369a1', 'select', array_slice( baiglass_palette(), 4, null, true ) ),
		'bar_color_source' => array( __( 'Top bar color source', 'baiglass' ), sanitize_hex_color( get_theme_mod( 'baiglass_bar_color', '' ) ) ? 'custom' : 'default', 'select', array(
			'default' => __( 'White in light mode, theme surface in dark mode', 'baiglass' ),
			'preset' => __( 'Material palette', 'baiglass' ),
			'custom' => __( 'Custom color', 'baiglass' ),
		) ),
		'bar_color_preset' => array( __( 'Preset top bar color', 'baiglass' ), '#6750a4', 'select', array(
			'#6750a4' => __( 'Violet', 'baiglass' ), '#625b71' => __( 'Slate', 'baiglass' ),
			'#7d5260' => __( 'Rose', 'baiglass' ), '#b3261e' => __( 'Red', 'baiglass' ),
			'#006a60' => __( 'Teal', 'baiglass' ), '#386a20' => __( 'Green', 'baiglass' ),
			'#00639b' => __( 'Blue', 'baiglass' ), '#fffbfe' => __( 'Light', 'baiglass' ),
			'#1c1b1f' => __( 'Dark', 'baiglass' ),
		) ),
		'bar_color' => array( __( 'Top bar color', 'baiglass' ), '', 'color' ),
		'bar_dark_surface' => array( __( 'Use the dark mode background below for the top bar', 'baiglass' ), false, 'checkbox' ),
		'signature_mode' => array( __( 'Article signature', 'baiglass' ), 'author', 'select', array(
			'author' => __( 'Author name', 'baiglass' ), 'text' => __( 'Custom text', 'baiglass' ),
			'logo' => __( 'Site logo', 'baiglass' ), 'image' => __( 'Custom image', 'baiglass' ),
			'drawn' => __( 'Drawn signature', 'baiglass' ), 'off' => __( 'Hidden', 'baiglass' ),
		) ),
		'signature_drawing' => array( __( 'Drawn signature', 'baiglass' ), '', 'signature' ),
		'signature_text' => array( __( 'Signature text', 'baiglass' ), '', 'text' ),
		'signature_font' => array( __( 'Signature font family', 'baiglass' ), '', 'text' ),
		'signature_image' => array( __( 'Signature image', 'baiglass' ), '', 'image' ),
		'custom_color' => array( __( 'Custom primary color', 'baiglass' ), '', 'color' ),
		'custom_accent' => array( __( 'Custom accent color', 'baiglass' ), '', 'color' ),
		'surface_light' => array( __( 'Light appearance surface', 'baiglass' ), '#f8faf9', 'color' ),
		'surface_dark' => array( __( 'Dark appearance surface', 'baiglass' ), '#161b1a', 'color' ),
		'hero_height' => array( __( 'Homepage image height (% of viewport)', 'baiglass' ), 64, 'hero_percent' ),
		'home_cover_source' => array( __( 'Homepage photo source', 'baiglass' ), 'site', 'select', array(
			'site' => __( 'Site cover image', 'baiglass' ),
			'bing' => __( 'Bing daily photo', 'baiglass' ),
		) ),
		'home_cover_top_scrim' => array( __( 'Show a black gradient at the top of the homepage photo', 'baiglass' ), true, 'checkbox' ),
		'cover' => array( __( 'Homepage background', 'baiglass' ), '', 'image' ),
		'immersive_footer_glass' => array( __( 'Use frosted glass for the immersive homepage footer', 'baiglass' ), true, 'checkbox' ),
		'photo_intro' => array( __( 'Show the photo introduction', 'baiglass' ), true, 'checkbox' ),
		'photo_intro_position' => array( __( 'Photo introduction position', 'baiglass' ), 'overlay', 'select', array(
			'overlay' => __( 'Over the photo', 'baiglass' ),
			'edge' => __( 'Across the bottom edge of the photo', 'baiglass' ),
			'below' => __( 'Below the photo', 'baiglass' ),
		) ),
		'photo_intro_split_position' => array( __( 'Two-column photo introduction position', 'baiglass' ), 'overlay-bottom', 'select', array(
			'overlay-bottom' => __( 'Over the photo, bottom', 'baiglass' ),
			'overlay-top' => __( 'Over the photo, top', 'baiglass' ),
			'feed-top' => __( 'Top of the right column', 'baiglass' ),
		) ),
		'photo_intro_style' => array( __( 'Photo introduction style', 'baiglass' ), 'dark-glass', 'select', array(
			'auto-glass' => __( 'Adaptive glass (light by day, dark at night)', 'baiglass' ),
			'dark-glass' => __( 'Dark glass', 'baiglass' ),
			'light-glass' => __( 'Light glass', 'baiglass' ),
			'liquid-glass' => __( 'Liquid Glass', 'baiglass' ),
			'material' => __( 'Solid Material surface', 'baiglass' ),
		) ),
		'photo_watermark' => array( __( 'Photo introduction watermark', 'baiglass' ), 'photo', 'select', array(
			'photo' => __( 'Photo icon', 'baiglass' ),
			'hidden' => __( 'Hidden', 'baiglass' ),
			'custom' => __( 'Custom', 'baiglass' ),
		) ),
		'photo_watermark_icon' => array( __( 'Custom Material icon name', 'baiglass' ), '', 'text' ),
		'photo_title' => array( __( 'Photo introduction title', 'baiglass' ), '', 'text' ),
		'photo_caption' => array( __( 'Photo introduction text', 'baiglass' ), '', 'textarea' ),
		'photo_action_enabled' => array( __( 'Show a button beside the photo introduction', 'baiglass' ), true, 'checkbox' ),
		'photo_action' => array( __( 'Photo introduction button label', 'baiglass' ), '', 'text' ),
		'photo_link' => array( __( 'Photo introduction button URL', 'baiglass' ), '', 'url' ),
		'intro' => array( __( 'Homepage description', 'baiglass' ), '', 'textarea' ),
		'notice' => array( __( 'Homepage announcement', 'baiglass' ), '', 'textarea' ),
		'profile' => array( __( 'Show personal card', 'baiglass' ), true, 'checkbox' ),
		'profile_image' => array( __( 'Personal card avatar', 'baiglass' ), '', 'image' ),
		'profile_name' => array( __( 'Name on the personal card', 'baiglass' ), '', 'text' ),
		'profile_bio' => array( __( 'Personal card biography', 'baiglass' ), '', 'textarea' ),
		'profile_contacts' => array( __( 'Contact methods', 'baiglass' ), array(), 'contacts' ),
		'notice_type' => array( __( 'Announcement style', 'baiglass' ), 'info', 'select', array(
			'info' => __( 'Information', 'baiglass' ), 'warning' => __( 'Warning', 'baiglass' ),
			'error' => __( 'Error', 'baiglass' ),
		) ),
		'notice_dismiss' => array( __( 'Allow dismissing the announcement', 'baiglass' ), true, 'checkbox' ),
		'featured_source' => array( __( 'Featured article source', 'baiglass' ), 'sticky', 'select', array(
			'sticky' => __( 'Sticky articles', 'baiglass' ), 'category' => __( 'Category', 'baiglass' ),
		) ),
		'featured_category' => array( __( 'Featured category slug', 'baiglass' ), '', 'text' ),
		'featured_layout' => array( __( 'Featured article layout', 'baiglass' ), 'cards', 'select', array(
			'cards' => __( 'Image cards', 'baiglass' ),
			'list' => __( 'Horizontal list', 'baiglass' ),
		) ),
		'featured_count' => array( __( 'Featured article count', 'baiglass' ), 3, 'count' ),
		'featured_title' => array( __( 'Featured section title', 'baiglass' ), '', 'text' ),
		'home_heading' => array( __( 'Show the latest articles heading on the homepage', 'baiglass' ), false, 'checkbox' ),
		'split_drawer_nav' => array( __( 'Use the left navigation drawer on desktop in the two-column layout', 'baiglass' ), false, 'checkbox' ),
		'home_sidebar_collapsed' => array( __( 'Collapse the homepage sidebar by default', 'baiglass' ), false, 'checkbox' ),
		'comment_admin_email' => array( __( 'Send comment notifications to the site administrator', 'baiglass' ), true, 'checkbox' ),
		'comment_reply_email' => array( __( 'Enable comment reply email notifications', 'baiglass' ), false, 'checkbox' ),
		'comment_reply_email_label' => array( __( 'Reply notification checkbox label', 'baiglass' ), '', 'text' ),
		'comment_markdown' => array( __( 'Enable the Markdown comment editor', 'baiglass' ), true, 'checkbox' ),
		'status_link' => array( __( 'Link status cards to the full post', 'baiglass' ), true, 'checkbox' ),
		'colorful_tags' => array( __( 'Colorful tag cloud', 'baiglass' ), false, 'checkbox' ),
		'masonry_columns' => array( __( 'Desktop waterfall columns', 'baiglass' ), '3', 'select', array(
			'2' => '2', '3' => '3', '4' => '4',
		) ),
		'home_categories' => array( __( 'Show categories on the homepage', 'baiglass' ), true, 'checkbox' ),
		'home_resume' => array( __( 'Offer to resume unfinished articles on article lists', 'baiglass' ), true, 'checkbox' ),
		'feed_title' => array( __( 'Latest articles section title', 'baiglass' ), '', 'text' ),
		'feed_pagination' => array( __( 'Article list pagination', 'baiglass' ), 'pages', 'select', array(
			'pages' => __( 'Numbered pages', 'baiglass' ),
			'more' => __( 'Load more button', 'baiglass' ),
		) ),
		'home_card_style' => array( __( 'Homepage card style', 'baiglass' ), 'cover', 'select', $card_styles ),
		'list_card_style' => array( __( 'Article list card style', 'baiglass' ), 'cover', 'select', $card_styles ),
		'card_date' => array( __( 'Show publication date on article cards', 'baiglass' ), true, 'checkbox' ),
		'card_read_time' => array( __( 'Show estimated reading time on article cards', 'baiglass' ), true, 'checkbox' ),
		'card_comments' => array( __( 'Show comment count on article cards', 'baiglass' ), false, 'checkbox' ),
		'card_views' => array( __( 'Track and show views on article cards', 'baiglass' ), false, 'checkbox' ),
		'card_excerpt' => array( __( 'Show article excerpts in lists', 'baiglass' ), true, 'checkbox' ),
		'card_image' => array( __( 'List image proportions', 'baiglass' ), 'natural', 'select', array(
			'natural' => __( 'Natural', 'baiglass' ), 'fixed' => __( 'Fixed ratio', 'baiglass' ),
		) ),
		'show_default_cover' => array( __( 'Show a default featured image when missing', 'baiglass' ), true, 'checkbox' ),
		'default_cover' => array( __( 'Default article image', 'baiglass' ), get_theme_file_uri( 'assets/dpic.jpg' ), 'image' ),
		'featured' => array( __( 'Show the homepage spotlight', 'baiglass' ), true, 'checkbox' ),
		'oled' => array( __( 'Use true black in dark mode', 'baiglass' ), false, 'checkbox' ),
		'live_search' => array( __( 'Live search', 'baiglass' ), true, 'checkbox' ),
		'toc' => array( __( 'Article table of contents', 'baiglass' ), true, 'checkbox' ),
		'lightbox' => array( __( 'Image lightbox', 'baiglass' ), true, 'checkbox' ),
		'resume' => array( __( 'Reading progress and cross-device links', 'baiglass' ), true, 'checkbox' ),
		'share' => array( __( 'Sharing and downloadable cards', 'baiglass' ), true, 'checkbox' ),
		'lightbox_caption' => array( __( 'Show image descriptions in the lightbox', 'baiglass' ), false, 'checkbox' ),
		'related_layout' => array( __( 'Related articles layout', 'baiglass' ), 'list', 'select', array(
			'list' => __( 'Horizontal list', 'baiglass' ),
			'carousel' => __( 'Scrolling photo cards', 'baiglass' ),
		) ),
		'article_width' => array( __( 'Desktop article width', 'baiglass' ), 'normal', 'select', array(
			'normal' => __( 'Standard', 'baiglass' ),
			'wide' => __( 'Wide', 'baiglass' ),
		) ),
		'outline_collapsed' => array( __( 'Collapse desktop article outline by default', 'baiglass' ), false, 'checkbox' ),
		'inner_sidebar' => array( __( 'Inner page sidebar', 'baiglass' ), 'separate', 'select', array(
			'separate' => __( 'Right widget drawer', 'baiglass' ),
			'shared' => __( 'Use the homepage sidebar widgets', 'baiglass' ),
			'hidden' => __( 'Hide the inner page sidebar', 'baiglass' ),
		) ),
		'related_count' => array( __( 'Related article count', 'baiglass' ), 3, 'count' ),
		'related_source' => array( __( 'Related article matching', 'baiglass' ), 'category', 'select', array(
			'category' => __( 'Category', 'baiglass' ), 'tag' => __( 'Tag', 'baiglass' ),
		) ),
		'related_title' => array( __( 'Related section title', 'baiglass' ), '', 'text' ),
		'donation' => array( __( 'Donation QR image', 'baiglass' ), '', 'image' ),
		'related' => array( __( 'Related articles', 'baiglass' ), true, 'checkbox' ),
		'author' => array( __( 'Author profile below articles', 'baiglass' ), false, 'checkbox' ),
		'article_author_social' => array( __( 'Show author social icons below articles', 'baiglass' ), false, 'checkbox' ),
		'widgets' => array( __( 'Widget drawer shortcut', 'baiglass' ), false, 'checkbox' ),
		'emoji' => array( __( 'Emoji picker in comments', 'baiglass' ), true, 'checkbox' ),
		'cookie' => array( __( 'Ask before saving theme preferences in this browser', 'baiglass' ), false, 'checkbox' ),
		'head_markup' => array( __( 'Additional Head HTML', 'baiglass' ), baiglass_legacy_snippet( 'head' ), 'raw_html' ),
		'footer_markup' => array( __( 'Additional Footer HTML', 'baiglass' ), baiglass_legacy_snippet( 'footer' ), 'raw_html' ),
		'lazyload_policy' => array( __( 'Image lazy loading mode', 'baiglass' ), baiglass_legacy_lazyload_policy(), 'select', array(
			'auto' => __( 'Automatic (recommended)', 'baiglass' ),
			'speed' => __( 'Speed first', 'baiglass' ),
			'off' => __( 'Disable lazy loading', 'baiglass' ),
		) ),
		'seo' => array( __( 'Output search descriptions and social link previews', 'baiglass' ), true, 'checkbox' ),
		'seo_description' => array( __( 'Homepage search description', 'baiglass' ), '', 'textarea' ),
		'seo_keywords' => array( __( 'Homepage SEO keywords', 'baiglass' ), '', 'keywords' ),
		'icp' => array( __( 'ICP filing number', 'baiglass' ), '', 'text' ),
		'psb' => array( __( 'Public security filing number', 'baiglass' ), '', 'text' ),
		'comment_pagination' => array( __( 'Comment pagination', 'baiglass' ), rest_sanitize_boolean( get_theme_mod( 'baiglass_comment_ajax', false ) ) ? 'more' : 'pages', 'select', array(
			'pages' => __( 'Numbered pages', 'baiglass' ),
			'more'  => __( 'Load more button', 'baiglass' ),
		) ),
		'article_cover_height' => array( __( 'Inner page cover height (% of viewport)', 'baiglass' ), 42, 'hero_percent' ),
		'footer_logo_style' => array( __( 'Footer logo style', 'baiglass' ), 'normal', 'select', array(
			'hidden' => __( 'Hide footer logo', 'baiglass' ),
			'normal' => __( 'Original colors', 'baiglass' ),
			'gray'   => __( 'Grayscale logo', 'baiglass' ),
			'watermark' => __( 'Large gray watermark', 'baiglass' ),
		) ),
		'comment_submit' => array( __( 'Comment submit button label', 'baiglass' ), '', 'text' ),
		'ad_signed_in' => array( __( 'Hide advertisements from signed-in users', 'baiglass' ), false, 'checkbox' ),
		'ad' => array( __( 'Advertisement HTML', 'baiglass' ), '', 'textarea' ),
		'footer_content' => array( __( 'Footer content (HTML)', 'baiglass' ), '', 'footer_html' ),
		'footer_text' => array( __( 'Footer text', 'baiglass' ), '', 'text' ),
		'footer_logo_source' => array( __( 'Footer logo source', 'baiglass' ), 'site', 'select', array(
			'site' => __( 'Use site logo', 'baiglass' ),
			'image' => __( 'Custom footer image', 'baiglass' ),
			'text' => __( 'Custom footer text logo', 'baiglass' ),
		) ),
		'footer_logo_image' => array( __( 'Footer logo image', 'baiglass' ), '', 'image' ),
		'footer_logo_text' => array( __( 'Footer logo text', 'baiglass' ), '', 'text' ),
	);
}

function baiglass_sanitize_setting( $name, $value, $definition ) {
	switch ( $definition[2] ) {
		case 'select':
			return is_string( $value ) && isset( $definition[3][ $value ] ) ? $value : $definition[1];
		case 'checkbox':
			return rest_sanitize_boolean( $value );
		case 'color':
			return sanitize_hex_color( $value ) ?: $definition[1];
		case 'hero_percent':
			return max( 20, min( 100, absint( $value ) ) );
		case 'logo_size':
			return max( 32, min( 80, absint( $value ) ) );
		case 'count':
			return max( 1, min( 12, absint( $value ) ) );
		case 'signature':
			return is_string( $value ) ? baiglass_signature_path( $value ) : '';
		case 'contacts':
			return baiglass_sanitize_contacts( $value );
		case 'url':
		case 'image':
			return esc_url_raw( $value );
		case 'raw_html':
			return is_string( $value ) ? $value : '';
		case 'keywords':
			$keywords = preg_split( '/[,，]/u', sanitize_text_field( $value ) );
			return implode( ', ', array_unique( array_filter( array_map( 'trim', $keywords ), 'strlen' ) ) );
		case 'footer_html':
			return baiglass_sanitize_footer_html( $value );
		case 'textarea':
			return in_array( $name, array( 'ad', 'article_note' ), true ) ? wp_kses_post( $value ) : sanitize_textarea_field( $value );
		default:
			return sanitize_text_field( $value );
	}
}

function baiglass_legacy_snippet( $location ) {
	$code = get_theme_mod( 'baiglass_' . $location . '_script', '' );
	if ( ! is_string( $code ) || '' === trim( $code ) || preg_match( '~</?script\b|<!--~i', $code ) ) {
		return '';
	}
	return wp_get_inline_script_tag( $code, array( 'id' => 'baiglass-custom-' . $location ) );
}

function baiglass_sanitize_footer_html( $value ) {
	if ( ! is_string( $value ) ) {
		return '';
	}
	$slash = chr( 92 );
	$value = str_replace( array( $slash . '<', 'https' . $slash . '://', 'http' . $slash . '://', 'target="' . $slash . '_blank"', "target='" . $slash . "_blank'" ), array( '<', 'https://', 'http://', 'target="_blank"', "target='_blank'" ), $value );
	$value = str_replace( array( '>' . $slash . "\r\n", '>' . $slash . "\n", '>' . $slash . "\r" ), ">\n", $value );
	return wp_kses_post( $value );
}

add_filter( 'wp_kses_allowed_html', static function ( $allowed, $context ) {
	if ( 'post' === $context ) {
		foreach ( array( 'a', 'button', 'div', 'i', 'img', 'label', 'span' ) as $tag ) {
			if ( isset( $allowed[ $tag ] ) ) {
				$allowed[ $tag ]['mdui-tooltip'] = true;
			}
		}
	}
	return $allowed;
}, 10, 2 );

function baiglass_setting_visibility( $name ) {
	$rules = array(
		'footer_alignment' => array( 'footer', array( 'center' ) ),
		'bar_color_preset' => array( 'bar_color_source', array( 'preset' ) ),
		'bar_color' => array( 'bar_color_source', array( 'custom' ) ),
		'bar_dark_surface' => array( 'bar_color_source', array( 'preset', 'custom' ) ),
		'signature_drawing' => array( 'signature_mode', array( 'drawn' ) ),
		'immersive_footer_glass' => array( 'home', array( 'immersive' ) ),
		'photo_watermark' => array( 'home', array( 'photo', 'simple', 'split', 'immersive' ) ),
		'photo_watermark_icon' => array( 'photo_watermark', array( 'custom' ) ),
		'photo_intro_style' => array( 'home', array( 'photo', 'simple', 'split', 'immersive' ) ),
		'photo_intro_position' => array( 'home', array( 'photo', 'simple', 'immersive' ) ),
		'photo_intro_split_position' => array( 'home', array( 'split' ) ),
		'split_drawer_nav' => array( 'home', array( 'split' ) ),
		'home_sidebar_collapsed' => array( 'home', array( 'photo', 'simple', 'plain', 'immersive' ) ),

		'color' => array( 'color_source', array( 'preset' ) ),
		'custom_color' => array( 'color_source', array( 'custom' ) ),
		'accent' => array( 'accent_source', array( 'preset' ) ),
		'custom_accent' => array( 'accent_source', array( 'custom' ) ),
		'home_card_style' => array( 'list', array( 'masonry', 'grid' ) ),
		'list_card_style' => array( 'list', array( 'masonry', 'grid' ) ),
	);
	return $rules[ $name ] ?? null;
}

function baiglass_setting_description( $name ) {
	if ( 'home_cover_source' === $name ) {
		return __( 'Bing provides a daily photo from its China edition. BaiGlass keeps a cached copy of the photo details and uses the site cover if no Bing photo is available.', 'baiglass' );
	}
	if ( 'home_cover_top_scrim' === $name ) {
		return __( 'Darkens the top edge of the photo to make the navigation text easier to read when the top bar is transparent.', 'baiglass' );
	}
	if ( 'footer_content' === $name ) {
		return __( 'Entering footer HTML replaces the footer menu.', 'baiglass' );
	}
	if ( 'seo' === $name ) {
		return __( 'Adds a description for search engines and a title, description and available featured image for link previews on social platforms. The tags are in the page source. Disable this if an SEO plugin already adds them.', 'baiglass' );
	}
	if ( 'lazyload_policy' === $name ) {
		return __( 'Automatic (recommended): BaiGlass decides where to use lazy loading. Homepage and inner-page covers load immediately, and other images load as needed. Speed first: Almost all images use lazy loading. Disable lazy loading: Images load without lazy loading.', 'baiglass' );
	}
	if ( 'seo_keywords' === $name ) {
		return __( 'Separate keywords with commas. BaiGlass adds them to the page source when its search metadata is enabled. Google Search does not use this tag for ranking.', 'baiglass' );
	}
	if ( 'comment_admin_email' === $name ) {
		return __( 'Send new and pending comment notifications to the site administration email address when enabled under Settings → Discussion.', 'baiglass' );
	}
	if ( 'comment_reply_email_label' === $name ) {
		return __( 'Leave blank to use the default label for the visitor’s language.', 'baiglass' );
	}
	if ( 'comment_reply_email' === $name ) {
		return __( 'Configure an SMTP server or set up a plugin such as WP Mail SMTP before enabling reply notifications.', 'baiglass' );
	}
	if ( 'article_author_social' === $name ) {
		return __( 'Edit your social links under Users → Profile.', 'baiglass' );
	}
	if ( 'show_default_cover' === $name ) {
		return __( 'Applies to article cards, including author archives and recommendations, and to posts and pages according to the inner page cover settings.', 'baiglass' );
	}
	if ( 'inner_default_cover' === $name ) {
		return __( 'Set your own image under Article lists → Default article image. The default featured image must be enabled.', 'baiglass' );
	}
	if ( 'intro' === $name ) {
		return __( 'On photo layouts, this appears as a centered title only when the photo introduction is turned off. If left blank, BaiGlass uses the site tagline.', 'baiglass' );
	}
	if ( 'photo_watermark' === $name ) {
		return __( 'Shown across the photo edge, below the photo, or at the top of the right column in the two-column layout.', 'baiglass' );
	}
	if ( 'photo_watermark_icon' === $name ) {
		return __( 'Enter a Material Icons name, such as landscape or camera_alt. Leave blank to use the photo icon.', 'baiglass' );
	}
	if ( 'photo_intro_style' === $name ) {
		return __( 'Adaptive glass follows the current appearance in any position. All styles are available over the photo or across its bottom edge. Below the photo or in the right column, other styles use the solid Material surface.', 'baiglass' );
	}
	if ( 'home_heading' === $name ) {
		return __( 'When enabled, a heading appears at the top of the latest articles section on the homepage.', 'baiglass' );
	}
	if ( 'home_resume' === $name ) {
		return __( 'Show Continue reading on the homepage and archive lists, including author pages, so visitors can return to their saved reading position.', 'baiglass' );
	}
	if ( 'color_source' === $name ) {
		return __( 'Colors the main controls and article headings. Dynamic colors generate a Material 3 palette from the homepage photo. If the photo is unavailable, the theme uses the preset.', 'baiglass' );
	}
	if ( 'accent_source' === $name ) {
		return __( 'Colors text links and floating action buttons. Dynamic colors use the homepage photo for the accent, independently of the primary color. If the photo is unavailable, the theme uses the preset accent.', 'baiglass' );
	}
	if ( in_array( $name, array( 'custom_color', 'custom_accent' ), true ) ) {
		return __( 'An empty custom color uses the selected preset.', 'baiglass' );
	}
	if ( 'article' === $name ) {
		return __( 'Standard uses a solid reading surface. Compact reduces spacing and padding. Glass uses a translucent tinted surface.', 'baiglass' );
	}
	if ( 'comment_pagination' === $name ) {
		return __( 'BaiGlass paginates comments in both modes and uses the comments per page value under Settings → Discussion.', 'baiglass' );
	}
	if ( 'article_cover_height' === $name ) {
		return __( 'Applies to background and banner covers. Full-size images keep their original proportions.', 'baiglass' );
	}
	if ( 'cookie' === $name ) {
		return __( 'Ask visitors before BaiGlass saves their light or dark mode, reading position, or homepage sidebar preference on this device. This setting applies only to BaiGlass preferences.', 'baiglass' );
	}
	if ( in_array( $name, array( 'head_markup', 'footer_markup' ), true ) ) {
		return __( 'Paste complete HTML snippets. The theme outputs them as entered. Include your own script or style tags when needed.', 'baiglass' );
	}
	return '';
}

function baiglass_legacy_lazyload_policy() {
	if ( ! rest_sanitize_boolean( get_theme_mod( 'baiglass_lazyload', true ) ) ) {
		return 'off';
	}
	return 'speed' === get_theme_mod( 'baiglass_lazyload_mode' ) ? 'speed' : 'auto';
}

function baiglass_setting( $name ) {
	static $settings;
	if ( null === $settings ) {
		$settings = baiglass_settings();
	}
	$definition = $settings[ $name ];
	if ( in_array( $name, array( 'article', 'article_note', 'bar_color', 'signature_mode', 'signature_text', 'signature_font', 'signature_image' ), true ) ) {
		$value = baiglass_article_override( $name );
		if ( '' !== $value ) {
			return $value;
		}
	}
	return baiglass_sanitize_setting( $name, get_theme_mod( 'baiglass_' . $name, $definition[1] ), $definition );
}

add_filter( 'body_class', function ( $classes ) {
	$classes[] = 'finish-' . baiglass_setting( 'shape' );
	$classes[] = 'article-' . baiglass_setting( 'article' );
	$classes[] = 'list-image-' . baiglass_setting( 'card_image' );
	if ( has_nav_menu( 'drawer' ) ) {
		$classes[] = 'has-drawer-menu';
	}
	return $classes;
} );
