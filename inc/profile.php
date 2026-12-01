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

function baiglass_author_card( $author_id, $show_profile = true, $show_contacts = true, $embedded = false ) {
	$author = $author_id ? get_userdata( $author_id ) : false;
	if ( ! $author || ! is_user_member_of_blog( $author->ID ) ) {
		return '';
	}

	$contacts = $show_contacts ? baiglass_sanitize_contacts( get_user_meta( $author->ID, 'baiglass_author_contacts', true ) ) : array();
	if ( ! $show_profile && ! $contacts ) {
		return '';
	}

	ob_start();
	get_template_part( 'template-parts/author-card', null, array(
		'author' => $author,
		'show_profile' => $show_profile,
		'embedded' => $embedded,
		'contacts' => $contacts,
	) );
	return ob_get_clean();
}

function baiglass_author_contact_fields( $user ) {
	if ( ! current_user_can( 'edit_user', $user->ID ) ) {
		return;
	}
	$contacts = baiglass_sanitize_contacts( get_user_meta( $user->ID, 'baiglass_author_contacts', true ) );
	?>
	<h2 id="baiglass-author-contacts"><?php esc_html_e( 'BaiGlass author social links', 'baiglass' ); ?></h2>
	<?php wp_nonce_field( 'baiglass_author_contacts_' . $user->ID, 'baiglass_author_contacts_nonce', false ); ?>
	<table class="form-table" role="presentation"><tr>
		<th scope="row"><?php esc_html_e( 'Author page', 'baiglass' ); ?></th>
		<td><?php baiglass_contact_fields( $contacts, 'baiglass-author-contacts', '', 'baiglass_author_contacts' ); ?></td>
	</tr></table>
	<?php
}
add_action( 'show_user_profile', 'baiglass_author_contact_fields' );
add_action( 'edit_user_profile', 'baiglass_author_contact_fields' );

function baiglass_save_author_contacts( $user_id ) {
	$nonce = $_POST['baiglass_author_contacts_nonce'] ?? '';
	if ( ! current_user_can( 'edit_user', $user_id ) || ! is_string( $nonce )
		|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $nonce ) ), 'baiglass_author_contacts_' . $user_id ) ) {
		return;
	}
	$contacts = baiglass_sanitize_contacts( wp_unslash( $_POST['baiglass_author_contacts'] ?? array() ) );
	update_user_meta( $user_id, 'baiglass_author_contacts', $contacts );
}
add_action( 'personal_options_update', 'baiglass_save_author_contacts' );
add_action( 'edit_user_profile_update', 'baiglass_save_author_contacts' );

add_action( 'admin_enqueue_scripts', static function ( $screen ) {
	if ( in_array( $screen, array( 'profile.php', 'user-edit.php' ), true ) ) {
		wp_enqueue_style( 'baiglass-settings', baiglass_asset_uri( 'assets/settings.css' ), array(), null );
		wp_enqueue_script( 'baiglass-settings', baiglass_asset_uri( 'assets/settings.js' ), array( 'jquery' ), null, true );
	}
} );
