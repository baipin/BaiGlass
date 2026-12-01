<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function baiglass_article_override( $key ) {
	if ( is_admin() || ! is_singular( array( 'post', 'page' ) ) ) {
		return '';
	}
	$options = get_post_meta( get_queried_object_id(), '_baiglass_article_options', true );
	return is_string( $options[ $key ] ?? null ) ? $options[ $key ] : '';
}

function baiglass_article_signature() {
	$mode = baiglass_setting( 'signature_mode' );
	if ( 'off' === $mode ) {
		return '';
	}
	$text = baiglass_setting( 'signature_text' );
	$image = '';
	if ( 'author' === $mode ) {
		$text = get_the_author_meta( 'display_name', (int) get_post_field( 'post_author', get_the_ID() ) );
	} elseif ( 'logo' === $mode ) {
		$image = baiglass_brand_image();
		$text = baiglass_setting( 'brand_text' ) ?: get_bloginfo( 'name' );
	} elseif ( 'image' === $mode ) {
		$image = baiglass_setting( 'signature_image' );
	} elseif ( 'drawn' === $mode ) {
		$path = baiglass_signature_path( baiglass_article_override( 'signature_drawing' ) ?: baiglass_setting( 'signature_drawing' ) );
		if ( $path ) {
			return '<span aria-hidden="true" class="article-signature"><svg viewBox="0 0 600 150"><path d="' . esc_attr( $path ) . '" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg></span>';
		}
	}
	if ( $image ) {
		$src = esc_url( $image );
		return $src ? '<span aria-hidden="true" class="article-signature"><img src="' . $src . '" alt=""></span>' : '';
	}
	$font = preg_replace( '/[^\p{L}\p{N} ,_-]/u', '', baiglass_setting( 'signature_font' ) );
	return $text ? '<span aria-hidden="true" class="article-signature" style="' . esc_attr( $font ? 'font-family:' . $font . ',cursive' : '' ) . '">' . esc_html( $text ) . '</span>' : '';
}

function baiglass_signature_path( $path ) {
	return strlen( $path ) <= 48000 && preg_match( '/^(?:[ML][0-9]{1,3} [0-9]{1,3} )+$/D', $path ) ? $path : '';
}

function baiglass_article_option_labels() {
	$settings = baiglass_settings();
	return array(
		'primary' => __( 'Primary color', 'baiglass' ),
		'accent' => __( 'Accent color', 'baiglass' ),
		'bar_color' => $settings['bar_color'][0],
		'article' => $settings['article'][0],
		'article_note' => $settings['article_note'][0],
		'seo_keywords' => __( 'SEO keywords', 'baiglass' ),
		'signature_mode' => $settings['signature_mode'][0],
		'signature_text' => $settings['signature_text'][0],
		'signature_font' => $settings['signature_font'][0],
		'signature_image' => $settings['signature_image'][0],
	);
}

add_action( 'add_meta_boxes', static function () {
	add_meta_box( 'baiglass-article-options', __( 'BaiGlass appearance and signature', 'baiglass' ), 'baiglass_article_options_box', array( 'post', 'page' ), 'normal' );
} );

function baiglass_article_options_box( $post ) {
	$values = (array) get_post_meta( $post->ID, '_baiglass_article_options', true );
	$settings = baiglass_settings();
	wp_nonce_field( 'baiglass_save_article_options', 'baiglass_article_nonce' );
	echo '<p>' . esc_html__( 'Empty fields inherit the theme settings.', 'baiglass' ) . '</p>';
	foreach ( baiglass_article_option_labels() as $key => $label ) {
		$value = $values[ $key ] ?? '';
		$name = 'baiglass_article[' . $key . ']';
		$id = 'baiglass-article-' . $key;
		if ( in_array( $key, array( 'primary', 'accent', 'bar_color' ), true ) ) {
			printf( '<div><p><label for="%1$s"><strong>%2$s</strong></label></p><input type="text" id="%1$s" class="bai-article-color" name="%3$s" value="%4$s"></div>', esc_attr( $id ), esc_html( $label ), esc_attr( $name ), esc_attr( $value ) );
			continue;
		}
		echo '<p><label>' . esc_html( $label ) . '<br>';
		if ( in_array( $key, array( 'article', 'signature_mode' ), true ) ) {
			echo '<select name="' . esc_attr( $name ) . '">';
			$choices = $settings[ $key ][3];
			foreach ( array( '' => __( 'Use theme default', 'baiglass' ) ) + $choices as $id => $choice ) {
				printf( '<option value="%s"%s>%s</option>', esc_attr( $id ), selected( $value, $id, false ), esc_html( $choice ) );
			}
			echo '</select>';
		} elseif ( 'article_note' === $key ) {
			printf( '<textarea class="widefat" rows="4" name="%s">%s</textarea>', esc_attr( $name ), esc_textarea( $value ) );
		} else {
			printf( '<input class="regular-text" name="%s" value="%s">', esc_attr( $name ), esc_attr( $value ) );
		}
		echo '</label></p>';
		if ( 'seo_keywords' === $key ) {
			echo '<p class="description">' . esc_html( baiglass_setting_description( $key ) ) . '</p>';
		}
	}
	baiglass_signature_pad( $values['signature_drawing'] ?? '', 'baiglass_article[signature_drawing]' );
	do_action( 'baiglass_article_options_fields', $post );
}

function baiglass_signature_pad( $value, $name = '', $setting = '' ) {
	?>
	<div data-signature-pad<?php if ( $setting ) : ?> data-signature-setting="<?php echo esc_attr( $setting ); ?>"<?php endif; ?>>
		<p><?php esc_html_e( 'Draw your signature with a pen, touch or mouse.', 'baiglass' ); ?></p>
		<canvas width="600" height="150" aria-label="<?php esc_attr_e( 'Drawn signature', 'baiglass' ); ?>" style="display:block;max-width:100%;height:auto;touch-action:none;border:1px solid #8c8f94"></canvas>
		<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>">
		<p><button type="button" class="button" data-signature-clear><?php esc_html_e( 'Clear signature', 'baiglass' ); ?></button></p>
	</div>
	<?php
}

add_action( 'admin_enqueue_scripts', static function ( $screen ) {
	if ( in_array( $screen, array( 'post.php', 'post-new.php' ), true ) ) {
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'baiglass-article-options', get_theme_file_uri( 'assets/article-options.js' ), array( 'jquery', 'wp-color-picker' ), wp_get_theme( get_template() )->get( 'Version' ), true );
	}
} );

add_action( 'save_post', static function ( $id ) {
	$nonce = $_POST['baiglass_article_nonce'] ?? '';
	if ( ! is_string( $nonce ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $nonce ) ), 'baiglass_save_article_options' )
		|| wp_is_post_revision( $id ) || wp_is_post_autosave( $id ) || ! current_user_can( 'edit_post', $id )
		|| ! in_array( get_post_type( $id ), array( 'post', 'page' ), true ) ) {
		return;
	}
	$input = isset( $_POST['baiglass_article'] ) && is_array( $_POST['baiglass_article'] ) ? wp_unslash( $_POST['baiglass_article'] ) : array();
	$settings = baiglass_settings();
	$saved = array();
	foreach ( array_keys( baiglass_article_option_labels() + array( 'signature_drawing' => true ) ) as $key ) {
		$value = $input[ $key ] ?? '';
		if ( ! is_string( $value ) || '' === trim( $value ) ) {
			continue;
		}
		if ( in_array( $key, array( 'primary', 'accent', 'bar_color' ), true ) ) {
			$value = sanitize_hex_color( $value );
		} elseif ( in_array( $key, array( 'article', 'signature_mode' ), true ) ) {
			$value = isset( $settings[ $key ][3][ $value ] ) ? $value : '';
		} elseif ( 'signature_drawing' === $key ) {
			$value = baiglass_signature_path( $value );
		} else {
			$value = baiglass_sanitize_setting( $key, $value, $settings[ $key ] );
		}
		if ( $value ) {
			$saved[ $key ] = $value;
		}
	}
	if ( $saved ) {
		update_post_meta( $id, '_baiglass_article_options', $saved );
	} else {
		delete_post_meta( $id, '_baiglass_article_options' );
	}
} );

// Preserve safe MDUI component markup in the Custom HTML block.
add_filter( 'wp_kses_allowed_html', static function ( $allowed, $context ) {
	if ( 'post' !== $context ) {
		return $allowed;
	}
	$global = array( 'class' => true, 'id' => true, 'slot' => true, 'title' => true, 'aria-label' => true, 'aria-describedby' => true );
	$components = array(
		'button' => array( 'variant', 'disabled', 'href', 'target', 'rel', 'icon', 'end-icon', 'type' ),
		'button-icon' => array( 'variant', 'disabled', 'href', 'icon' ),
		'card' => array( 'variant', 'clickable', 'href', 'target', 'rel' ),
		'chip' => array( 'variant', 'disabled', 'selectable', 'selected', 'icon', 'href' ),
		'icon' => array( 'name' ),
		'divider' => array( 'vertical', 'middle' ),
		'tooltip' => array( 'content', 'placement', 'trigger' ),
		'collapse' => array( 'accordion', 'value' ),
		'collapse-item' => array( 'value', 'disabled', 'open' ),
		'tabs' => array( 'value', 'variant', 'placement' ),
		'tab' => array( 'value', 'disabled', 'icon' ),
		'tab-panel' => array( 'value' ),
		'linear-progress' => array( 'value', 'max' ),
		'circular-progress' => array( 'value', 'max' ),
	);
	foreach ( $components as $tag => $attributes ) {
		$allowed[ 'mdui-' . $tag ] = $global + array_fill_keys( $attributes, true );
	}
	return $allowed;
}, 10, 2 );
