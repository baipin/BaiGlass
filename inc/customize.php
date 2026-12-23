<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function baiglass_setting_sections() {
	return apply_filters( 'baiglass_setting_sections', array(
		'homepage' => array( __( 'Homepage appearance', 'baiglass' ), array( 'home', 'home_cover_source', 'cover', 'home_cover_top_scrim', 'hero_height', 'immersive_footer_glass', 'photo_intro', 'photo_intro_position', 'photo_intro_split_position', 'photo_intro_style', 'photo_watermark', 'photo_watermark_icon', 'photo_title', 'photo_caption', 'photo_action_enabled', 'photo_action', 'photo_link', 'intro', 'split_drawer_nav', 'home_sidebar_collapsed', 'notice', 'notice_type', 'notice_dismiss' ) ),
		'lists' => array( __( 'Article lists', 'baiglass' ), array( 'list', 'shape', 'featured', 'featured_source', 'featured_category', 'featured_layout', 'featured_count', 'featured_title', 'home_heading', 'feed_title', 'home_categories', 'home_resume', 'masonry_columns', 'home_card_style', 'list_card_style', 'feed_pagination', 'card_date', 'card_read_time', 'card_comments', 'card_views', 'card_excerpt', 'card_image', 'show_default_cover', 'default_cover', 'status_link' ) ),
		'reading' => array( __( 'Article appearance', 'baiglass' ), array( 'article', 'article_width', 'article_date', 'article_note', 'author', 'article_author_social', 'share', 'donation', 'related', 'related_layout', 'related_source', 'related_count', 'related_title', 'signature_mode', 'signature_drawing', 'signature_text', 'signature_font', 'signature_image' ) ),
		'inner_pages' => array( __( 'Inner page appearance', 'baiglass' ), array( 'article_image', 'article_cover_height', 'inner_default_cover', 'toc', 'outline_collapsed', 'lightbox', 'lightbox_caption', 'resume', 'colorful_tags', 'inner_sidebar' ) ),
		'header_footer' => array( __( 'Header and footer', 'baiglass' ), array( 'brand_mode', 'brand_text', 'brand_image', 'brand_height', 'footer', 'footer_alignment', 'footer_logo_style', 'footer_logo_source', 'footer_logo_image', 'footer_logo_text', 'footer_text', 'footer_content', 'icp', 'psb' ) ),
		'appearance' => array( __( 'Theme colors', 'baiglass' ), array( 'mode', 'color_source', 'color', 'custom_color', 'accent_source', 'accent', 'custom_accent', 'bar_color_source', 'bar_color_preset', 'bar_color', 'bar_dark_surface', 'surface_light', 'surface_dark', 'oled' ) ),
		'comments' => array( __( 'Comments', 'baiglass' ), array( 'comment_pagination', 'comment_markdown', 'comment_admin_email', 'comment_reply_email', 'comment_reply_email_label', 'emoji', 'comment_submit' ) ),
		'profile' => array( __( 'Personal card', 'baiglass' ), array( 'profile', 'profile_image', 'profile_name', 'profile_bio', 'profile_contacts' ) ),
		'links' => array( __( 'Friend links', 'baiglass' ), array( 'link_style', 'link_order', 'link_gravatar' ) ),
		'features' => array( __( 'Site features', 'baiglass' ), array( 'live_search', 'widgets', 'cookie', 'lazyload_policy', 'seo', 'seo_description', 'seo_keywords', 'ad_signed_in', 'ad' ) ),
	) );
}

function baiglass_color_has_preview( $name ) {
	return in_array( $name, array( 'color_source', 'accent_source', 'color', 'accent' ), true );
}

function baiglass_color_select( $setting, $id, $value, $choices, $field = '', $control = null ) {
	$dynamic = isset( $choices['dynamic'] );
	$photo = $dynamic && 'plain' !== baiglass_setting( 'home' ) ? baiglass_home_cover_sources()['src'] : '';
	$fallback = $dynamic ? baiglass_setting( 'accent_source' === $setting ? 'accent' : 'color' ) : '';
	$hex = 'dynamic' === $value ? $fallback : sanitize_hex_color( $value );
	?>
	<div class="bai-color-select" data-bai-color-select>
		<select id="<?php echo esc_attr( $id ); ?>" <?php if ( $control ) : ?>aria-labelledby="<?php echo esc_attr( '_customize-label-' . $control->id ); ?>" <?php $control->link(); ?><?php else : ?>name="<?php echo esc_attr( $field ); ?>"<?php endif; ?>>
			<?php foreach ( $choices as $key => $label ) : ?>
				<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $value, $key ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
		<span class="bai-color-swatch" aria-hidden="true"<?php if ( $hex ) : ?> style="--bai-swatch:<?php echo esc_attr( $hex ); ?>"<?php else : ?> hidden<?php endif; ?>
			<?php if ( $dynamic ) : ?>data-bai-photo-swatch="<?php echo esc_url( $photo ); ?>" data-bai-photo-module="<?php echo esc_url( baiglass_asset_uri( 'assets/material3/photo-palette.js' ) ); ?>" data-bai-photo-fallback="<?php echo esc_attr( $fallback ); ?>"<?php endif; ?>></span>
	</div>
	<?php
}

function baiglass_layout_has_preview( $name ) {
	return in_array( $name, array( 'home', 'list', 'article', 'article_width', 'article_image', 'footer', 'home_card_style', 'list_card_style' ), true );
}

function baiglass_layout_sketch( $key ) {
	echo '<span class="bai-layout-sketch" data-layout="' . esc_attr( $key ) . '" aria-hidden="true"><i></i><i></i><i></i><i></i></span>';
}

function baiglass_contact_row( $index, $contact, $name ) {
	$field = $name . '[' . $index . ']';
	?>
	<p data-bai-contact>
		<select name="<?php echo esc_attr( $field . '[platform]' ); ?>" data-contact-field="platform" aria-label="<?php esc_attr_e( 'Platform', 'baiglass' ); ?>">
			<?php foreach ( baiglass_social_platforms() as $key => $platform ) : ?>
				<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $contact['platform'], $key ); ?>><?php echo esc_html( $platform[0] ); ?></option>
			<?php endforeach; ?>
		</select>
		<input type="text" name="<?php echo esc_attr( $field . '[handle]' ); ?>" data-contact-field="handle" aria-label="<?php esc_attr_e( 'Display text or username', 'baiglass' ); ?>" placeholder="<?php esc_attr_e( 'Display text or username', 'baiglass' ); ?>" value="<?php echo esc_attr( $contact['handle'] ); ?>">
		<input type="text" name="<?php echo esc_attr( $field . '[url]' ); ?>" data-contact-field="url" aria-label="<?php esc_attr_e( 'Contact link', 'baiglass' ); ?>" placeholder="https://…" value="<?php echo esc_attr( $contact['url'] ); ?>">
		<button type="button" class="button" data-bai-remove-contact><?php esc_html_e( 'Remove contact', 'baiglass' ); ?></button>
	</p>
	<?php
}

function baiglass_contact_fields( $contacts, $label_id, $setting_id = '', $name = 'baiglass[profile_contacts]' ) {
	?>
	<div data-bai-contacts data-bai-setting="<?php echo esc_attr( $setting_id ); ?>" role="group" aria-labelledby="<?php echo esc_attr( $label_id ); ?>">
		<div data-bai-contact-rows>
			<?php foreach ( $contacts as $index => $contact ) { baiglass_contact_row( $index, $contact, $name ); } ?>
		</div>
		<button type="button" class="button" data-bai-add-contact><?php esc_html_e( 'Add contact', 'baiglass' ); ?></button>
		<template><?php baiglass_contact_row( '__index__', array( 'platform' => 'website', 'handle' => '', 'url' => '' ), $name ); ?></template>
		<p class="description"><?php esc_html_e( 'A contact can show a link, a username or both.', 'baiglass' ); ?></p>
	</div>
	<?php
}

add_action( 'customize_register', function ( $customizer ) {
	$customizer->add_panel( 'baiglass', array( 'title' => 'BaiGlass', 'priority' => 35 ) );
	$definitions = baiglass_settings();

	foreach ( baiglass_setting_sections() as $section => list( $title, $names ) ) {
		$section_id = 'baiglass_' . $section . '_section';
		$customizer->add_section( $section_id, array( 'title' => $title, 'panel' => 'baiglass' ) );
		foreach ( $names as $name ) {
			$definition = $definitions[ $name ];
			list( $label, $default, $type ) = $definition;
			if ( 'raw_html' === $type && ! current_user_can( 'unfiltered_html' ) ) {
				continue;
			}
			$id = 'baiglass_' . $name;
			$customizer->add_setting( $id, array(
				'type' => 'theme_mod',
				'capability' => 'raw_html' === $type ? 'unfiltered_html' : 'edit_theme_options',
				'default' => $default,
				'sanitize_callback' => static function ( $value ) use ( $name, $definition ) {
					return baiglass_sanitize_setting( $name, $value, $definition );
				},
			) );
			$args = array( 'label' => $label, 'section' => $section_id, 'description' => baiglass_setting_description( $name ) );
			$visibility = baiglass_setting_visibility( $name );
			if ( $visibility ) {
				list( $source, $choices ) = $visibility;
				$args['active_callback'] = static function ( $control ) use ( $source, $choices ) {
					return in_array( $control->manager->get_setting( 'baiglass_' . $source )->value(), $choices, true );
				};
			}
			if ( 'image' === $type ) {
				$customizer->add_control( new WP_Customize_Image_Control( $customizer, $id, $args ) );
			} elseif ( 'color' === $type ) {
				$customizer->add_control( new WP_Customize_Color_Control( $customizer, $id, $args ) );
			} elseif ( in_array( $type, array( 'contacts', 'signature' ), true ) || baiglass_layout_has_preview( $name ) || baiglass_color_has_preview( $name ) ) {
				$customizer->add_control( new class( $customizer, $id, $args ) extends WP_Customize_Control {
					protected function render_content() {
						$label_id = '_customize-label-' . $this->id;
						$name = substr( $this->id, strlen( 'baiglass_' ) );
						printf( '<span class="customize-control-title" id="%s">%s</span>', esc_attr( $label_id ), esc_html( $this->label ) );
						if ( 'signature_drawing' === $name ) {
							baiglass_signature_pad( $this->value(), '', $this->id );
							return;
						}
						if ( 'profile_contacts' === $name ) {
							baiglass_contact_fields( (array) $this->value(), $label_id, $this->id );
							return;
						}
						$definitions = baiglass_settings();
						if ( $this->description ) {
							printf( '<p class="description">%s</p>', esc_html( $this->description ) );
						}
						if ( baiglass_color_has_preview( $name ) ) {
							baiglass_color_select( $name, $label_id . '-select', $this->value(), $definitions[ $name ][3], '', $this );
							return;
						}
						?>
						<div class="bai-layout-options bai-layout-<?php echo esc_attr( $name ); ?>" role="group" aria-labelledby="<?php echo esc_attr( $label_id ); ?>">
							<?php foreach ( $definitions[ $name ][3] as $key => $label ) : ?>
								<label class="bai-layout-choice">
									<input type="radio" name="<?php echo esc_attr( $this->id ); ?>" value="<?php echo esc_attr( $key ); ?>" <?php $this->link(); checked( $this->value(), $key ); ?>>
									<?php baiglass_layout_sketch( $key ); ?>
									<span><?php echo esc_html( $label ); ?></span>
								</label>
							<?php endforeach; ?>
						</div>
						<?php
					}
				} );
			} else {
				$args['type'] = in_array( $type, array( 'count', 'logo_size', 'hero_percent' ), true ) ? 'number' : ( in_array( $type, array( 'footer_html', 'raw_html' ), true ) ? 'textarea' : ( 'keywords' === $type ? 'text' : $type ) );
				if ( 'select' === $type ) {
					$args['choices'] = $definition[3];
				} elseif ( 'count' === $type ) {
					$args['input_attrs'] = array( 'min' => 1, 'max' => 12 );
				} elseif ( 'logo_size' === $type ) {
					$args['input_attrs'] = array( 'min' => 32, 'max' => 80 );
				} elseif ( 'hero_percent' === $type ) {
					$args['input_attrs'] = array( 'min' => 20, 'max' => 100 );
				}
				$customizer->add_control( $id, $args );
			}
		}
	}
} );

add_action( 'customize_controls_enqueue_scripts', function () {
	wp_enqueue_script( 'baiglass-article-options', get_theme_file_uri( 'assets/article-options.js' ), array( 'jquery', 'wp-color-picker', 'customize-controls' ), wp_get_theme( get_template() )->get( 'Version' ), true );
	wp_enqueue_style( 'baiglass-settings', baiglass_asset_uri( 'assets/settings.css' ), array(), null );
	wp_enqueue_script( 'baiglass-settings', baiglass_asset_uri( 'assets/settings.js' ), array( 'jquery', 'customize-controls' ), null, true );
} );
