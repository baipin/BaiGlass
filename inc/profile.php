<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function baiglass_social_platforms() {
	static $platforms;
	if ( null !== $platforms ) {
		return $platforms;
	}
	$platforms = array(
		'qq' => array( 'QQ', 'qq', 'chat' ),
		'qzone' => array( 'Qzone', 'qzone', 'star' ),
		'wechat' => array( __( 'WeChat', 'baiglass' ), 'wechat', 'forum' ),
		'weibo' => array( __( 'Weibo', 'baiglass' ), 'sinaweibo', 'public' ),
		'zhihu' => array( __( 'Zhihu', 'baiglass' ), 'zhihu', 'help_outline' ),
		'bilibili' => array( __( 'Bilibili', 'baiglass' ), 'bilibili', 'smart_display' ),
		'neteasemusic' => array( __( 'NetEase Cloud Music', 'baiglass' ), 'neteasecloudmusic', 'music_note' ),
		'coolapk' => array( __( 'Coolapk', 'baiglass' ), 'coolapk', 'android' ),
		'douban' => array( __( 'Douban', 'baiglass' ), 'douban', 'menu_book' ),
		'xiaohongshu' => array( __( 'Xiaohongshu', 'baiglass' ), 'xiaohongshu', 'auto_stories' ),
		'douyin' => array( __( 'Douyin', 'baiglass' ), 'tiktok', 'music_note' ),
		'kuaishou' => array( __( 'Kuaishou', 'baiglass' ), 'kuaishou', 'videocam' ),
		'googlescholar' => array( __( 'Google Scholar', 'baiglass' ), 'googlescholar', 'school' ),
		'github' => array( 'GitHub', 'github', 'code' ),
		'telegram' => array( 'Telegram', 'telegram', 'send' ),
		'x' => array( 'X / Twitter', 'x', 'chat' ),
		'facebook' => array( 'Facebook', 'facebook', 'public' ),
		'instagram' => array( 'Instagram', 'instagram', 'photo_camera' ),
		'whatsapp' => array( 'WhatsApp', 'whatsapp', 'chat' ),
		'steam' => array( 'Steam', 'steam', 'sports_esports' ),
		'dribbble' => array( 'Dribbble', 'dribbble', 'sports_basketball' ),
		'behance' => array( 'Behance', 'behance', 'palette' ),
		'linkedin' => array( 'LinkedIn', 'linkedin', 'work' ),
		'discord' => array( 'Discord', 'discord', 'forum' ),
		'rss' => array( 'RSS', 'rss', 'rss_feed' ),
		'email' => array( __( 'Email', 'baiglass' ), '', 'mail_outline' ),
		'phone' => array( __( 'Phone', 'baiglass' ), '', 'call' ),
		'website' => array( __( 'Website', 'baiglass' ), '', 'link' ),
	);
	return $platforms;
}

function baiglass_sanitize_contacts( $value ) {
	if ( ! is_array( $value ) ) {
		return array();
	}
	$platforms = baiglass_social_platforms();
	$contacts = array();
	foreach ( array_slice( $value, 0, 32 ) as $contact ) {
		if ( ! is_array( $contact ) || ! is_string( $contact['platform'] ?? null ) || ! isset( $platforms[ $contact['platform'] ] ) ) {
			continue;
		}
		$handle = is_string( $contact['handle'] ?? null ) ? sanitize_text_field( $contact['handle'] ) : '';
		$url = is_string( $contact['url'] ?? null ) ? esc_url_raw( $contact['url'], array( 'http', 'https', 'mailto', 'tel' ) ) : '';
		if ( $handle || $url ) {
			$contacts[] = array( 'platform' => $contact['platform'], 'handle' => $handle, 'url' => $url );
		}
	}
	return $contacts;
}

function baiglass_social_icon( $platform ) {
	list( , $asset, $fallback ) = baiglass_social_platforms()[ $platform ];
	if ( 'coolapk' === $platform ) {
		return '<span class="social-monogram" aria-hidden="true">酷</span>';
	}
	$path = 'assets/social/' . $asset . '.svg';
	$file = get_template_directory() . '/' . $path;
	if ( $asset && is_readable( $file ) ) {
		static $paths = array();
		if ( ! isset( $paths[ $asset ] ) ) {
			preg_match_all( '/<path\s+d="([A-Za-z0-9+.,\s\-]+)"\s*\/?\s*>/', file_get_contents( $file ), $matches );
			$paths[ $asset ] = $matches[1];
		}
		if ( $paths[ $asset ] ) {
			$icon = '<svg class="social-brand social-brand-inline" viewBox="0 0 24 24" aria-hidden="true" focusable="false">';
			foreach ( $paths[ $asset ] as $geometry ) {
				$icon .= '<path d="' . esc_attr( $geometry ) . '"/>';
			}
			return $icon . '</svg>';
		}
	}
	return baiglass_icon( $fallback );
}
