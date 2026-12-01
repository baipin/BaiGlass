<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function baiglass_shortcode_names() {
	return array( 'table', 'fold', 'warning', 'progress', 'github', 'post', 'ad' );
}

add_action( 'init', function () {
	foreach ( baiglass_shortcode_names() as $name ) {
		$callback = 'baiglass_shortcode_' . $name;
		add_shortcode( 'bai_' . $name, $callback );
		add_shortcode( 'baiglass_' . $name, $callback );
		add_shortcode( 'mdx_' . $name, $callback );
	}
	if ( function_exists( 'baiglass_author_card' ) ) {
		add_shortcode( 'bai_author', 'baiglass_shortcode_author' );
	}
} );

function baiglass_shortcode_author( $attributes ) {
	$attributes = shortcode_atts( array( 'id' => '' ), $attributes, 'bai_author' );
	return ctype_digit( $attributes['id'] ) ? baiglass_author_card( (int) $attributes['id'] ) : '';
}

function baiglass_shortcode_body( $content ) {
	return wpautop( do_shortcode( shortcode_unautop( (string) $content ) ) );
}

function baiglass_shortcode_fold( $attributes, $content = null ) {
	$attributes = shortcode_atts( array( 'title' => __( 'More details', 'baiglass' ), 'open' => false ), $attributes );
	return baiglass_render_fold( $attributes, baiglass_shortcode_body( $content ) );
}

function baiglass_render_fold( $attributes, $content ) {
	return '<details class="shortcode-fold"' . ( rest_sanitize_boolean( $attributes['open'] ) ? ' open' : '' ) . '><summary>'
		. esc_html( $attributes['title'] ) . '</summary><div>' . $content . '</div></details>';
}

function baiglass_shortcode_warning( $attributes, $content = null ) {
	$attributes = shortcode_atts( array( 'title' => '', 'type' => 'warning' ), $attributes );
	return baiglass_render_warning( $attributes['title'], baiglass_shortcode_body( $content ), $attributes['type'] );
}

function baiglass_notice_types() {
	return array(
		'warning' => array( __( 'Warning', 'baiglass' ), 'warning' ),
		'error' => array( __( 'Error', 'baiglass' ), 'error_outline' ),
		'info' => array( __( 'Information', 'baiglass' ), 'info_outline' ),
	);
}

function baiglass_render_warning( $title, $content, $type = 'warning' ) {
	$types = baiglass_notice_types();
	$type = is_string( $type ) && isset( $types[ $type ] ) ? $type : 'warning';
	list( $label, $icon ) = $types[ $type ];
	$title = $title ?: $label;
	return '<aside class="shortcode-warning notice-level-' . esc_attr( $type ) . '">'
		. '<span class="shortcode-warning-icon">' . baiglass_icon( $icon ) . '</span>'
		. '<div class="shortcode-warning-copy"><strong class="shortcode-warning-title">' . esc_html( $title ) . '</strong>'
		. '<div class="shortcode-warning-body">' . $content . '</div></div></aside>';
}

function baiglass_shortcode_progress( $attributes, $content = null ) {
	$value = min( 100, max( 0, (float) wp_strip_all_tags( (string) $content ) ) );
	return '<div class="shortcode-progress"><progress aria-label="' . esc_attr__( 'Progress', 'baiglass' )
		. '" max="100" value="' . esc_attr( $value ) . '"></progress><span>' . esc_html( $value ) . '%</span></div>';
}

function baiglass_shortcode_table( $attributes, $content = null ) {
	$attributes = shortcode_atts( array( 'header' => false, 'hover' => true ), $attributes );
	$content = str_replace( array( "\r\n", "\r" ), "\n", (string) $content );
	$content = preg_replace( '~<br\s*/?>|</p\s*>~i', "\n", $content );
	$content = preg_replace( '~<p[^>]*>~i', '', $content );
	$rows = preg_split( '/^[ \t]*-----[ \t]*$/m', trim( $content ) );
	$rows = array_map( function ( $row ) {
		return array_map( function ( $cell ) {
			return do_shortcode( trim( $cell ) );
		}, explode( "\n", trim( $row ) ) );
	}, $rows );

	return baiglass_render_table( $attributes, $rows );
}

function baiglass_render_table( $attributes, $rows ) {
	if ( ! $rows ) {
		return '';
	}
	$header = rest_sanitize_boolean( $attributes['header'] );
	$html = '<div class="table-scroll"><table' . ( rest_sanitize_boolean( $attributes['hover'] ) ? ' class="table-hover"' : '' ) . '>';
	if ( ! $header ) {
		$html .= '<tbody>';
	}
	foreach ( $rows as $index => $row ) {
		$heading = 0 === $index && $header;
		$html .= $heading ? '<thead><tr>' : '<tr>';
		foreach ( $row as $cell ) {
			$html .= ( $heading ? '<th scope="col">' : '<td>' ) . wp_kses_post( $cell ) . ( $heading ? '</th>' : '</td>' );
		}
		$html .= $heading ? '</tr></thead><tbody>' : '</tr>';
	}
	return $html . '</tbody></table></div>';
}

function baiglass_shortcode_github( $attributes ) {
	$attributes = shortcode_atts( array( 'author' => '', 'project' => '', 'gateway' => 'https://api.github.com/' ), $attributes );
	$owner = trim( $attributes['author'] );
	$project = trim( $attributes['project'] );
	if ( ! preg_match( '/^[a-zA-Z0-9-]{1,39}$/D', $owner ) || ! preg_match( '/^[a-zA-Z0-9_.-]{1,100}$/D', $project ) || in_array( $project, array( '.', '..' ), true ) ) {
		return '';
	}
	$gateway = esc_url_raw( $attributes['gateway'], array( 'https' ) );
	if ( 'https' !== wp_parse_url( $gateway, PHP_URL_SCHEME ) ) {
		$gateway = 'https://api.github.com/';
	}
	$slug = $owner . '/' . $project;
	$api = trailingslashit( $gateway ) . 'repos/' . $slug;
	$label = __( 'View repository on GitHub', 'baiglass' );
	return '<a class="shortcode-card link-preview" data-repo="' . esc_url( $api ) . '" href="https://github.com/' . esc_attr( $slug )
		. '"><span class="link-preview-thumb">' . baiglass_social_icon( 'github' ) . '</span><span class="link-preview-copy"><span class="link-preview-source">GitHub</span><strong>' . esc_html( $slug ) . '</strong><small>'
		. esc_html( $label ) . '</small><span data-repo-meta hidden></span></span>' . baiglass_icon( 'arrow_outward' ) . '</a>';
}

function baiglass_shortcode_post( $attributes, $content = null ) {
	$url = esc_url_raw( trim( wp_strip_all_tags( (string) $content ) ), array( 'http', 'https' ) );
	$host = wp_parse_url( $url, PHP_URL_HOST );
	if ( ! $host || strtolower( $host ) !== strtolower( wp_parse_url( home_url(), PHP_URL_HOST ) ) ) {
		return '';
	}
	$id = url_to_postid( $url );
	$post = $id ? get_post( $id ) : null;
	$public = $post && is_post_publicly_viewable( $post ) && ! $post->post_password;
	$image = $public ? get_the_post_thumbnail( $post, 'thumbnail', array( 'alt' => '' ) ) : '';
	$preview = $id ? '' : ' data-page-preview';
	return '<a class="shortcode-card link-preview"' . $preview . ' href="' . esc_url( $url ) . '"><span class="link-preview-thumb">' . ( $image ?: baiglass_icon( 'article' ) )
		. '</span><span class="link-preview-copy"><span class="link-preview-source">' . esc_html( get_bloginfo( 'name' ) ) . '</span><strong>' . esc_html( $public ? baiglass_title( $post ) : __( 'View page', 'baiglass' ) ) . '</strong><small>'
		. esc_html( $public ? baiglass_excerpt( $post, 20 ) : $url ) . '</small></span>' . baiglass_icon( 'arrow_outward' ) . '</a>';
}

function baiglass_shortcode_ad() {
	if ( baiglass_setting( 'ad_signed_in' ) && is_user_logged_in() ) {
		return '';
	}
	$html = baiglass_setting( 'ad' );
	return $html ? '<aside class="shortcode-ad" aria-label="' . esc_attr__( 'Advertisement', 'baiglass' ) . '">' . wp_kses_post( $html ) . '</aside>' : '';
}
