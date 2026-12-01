<section class="photo-introduction photo-introduction-<?php echo esc_attr( $args['style'] ?? 'dark-glass' ); ?>" aria-label="<?php esc_attr_e( 'Photo introduction', 'baiglass' ); ?>">
	<?php if ( ! empty( $args['watermark'] ) ) : ?>
		<span class="photo-introduction-watermark" aria-hidden="true"><?php echo baiglass_icon( $args['watermark'] ); ?></span>
	<?php endif; ?>
	<div class="photo-introduction-copy">
		<?php if ( $args['title'] ) : ?><h2><?php echo esc_html( $args['title'] ); ?></h2><?php endif; ?>
		<?php if ( $args['caption'] ) : ?><p><?php echo esc_html( $args['caption'] ); ?></p><?php endif; ?>
		<?php if ( ! empty( $args['credit'] ) ) : ?><p><small><?php echo esc_html( $args['credit'] ); ?></small></p><?php endif; ?>
	</div>
	<?php if ( baiglass_setting( 'photo_action_enabled' ) ) : ?><a class="button tonal" href="<?php echo esc_url( $args['link'] ); ?>"><?php echo esc_html( $args['action'] ); ?><?php echo baiglass_icon( 'east' ); ?></a><?php endif; ?>
</section>
