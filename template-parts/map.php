<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<section class="bai-map" data-bai-map data-fit-markers="<?php echo esc_attr( '' !== $region ? 'true' : 'false' ); ?>"
	<?php if ( $bounds ) : ?>data-map-bounds="<?php echo esc_attr( wp_json_encode( $bounds ) ); ?>"<?php endif; ?>
	<?php if ( $initial_view ) : ?>data-map-initial-view="<?php echo esc_attr( wp_json_encode( $initial_view ) ); ?>"<?php endif; ?>
	<?php if ( $lock ) : ?> data-map-lock<?php endif; ?><?php if ( $street ) : ?> data-map-street<?php endif; ?>
	<?php if ( ! $cluster_markers ) : ?> data-map-no-clusters<?php endif; ?>
	<?php if ( $globe ) : ?> data-map-globe<?php endif; ?><?php if ( $width || $marker_color ) : ?> style="<?php if ( $width ) : ?>width:<?php echo (int) $width; ?>px;max-width:100%;<?php endif; ?><?php if ( $marker_color ) : ?>--bai-map-default-marker:<?php echo esc_attr( $marker_color ); ?>;<?php endif; ?>"<?php endif; ?>>
	<div class="bai-map-viewport">
		<div class="bai-map-toolbar">
			<?php if ( $switch_view ) : ?>
				<mdui-segmented-button-group class="bai-map-views" selects="single" value="<?php echo $globe ? '3d' : '2d'; ?>" aria-label="<?php esc_attr_e( 'Map view', 'baiglass' ); ?>" data-map-views hidden>
					<mdui-segmented-button value="2d">2D</mdui-segmented-button>
					<mdui-segmented-button value="3d">3D</mdui-segmented-button>
				</mdui-segmented-button-group>
			<?php endif; ?>
			<button class="bai-map-fullscreen icon-button" data-map-fullscreen type="button" hidden
				aria-label="<?php esc_attr_e( 'Fullscreen map', 'baiglass' ); ?>"
				data-enter="<?php esc_attr_e( 'Fullscreen map', 'baiglass' ); ?>"
				data-exit="<?php esc_attr_e( 'Exit fullscreen map', 'baiglass' ); ?>">
				<?php echo baiglass_icon( 'fullscreen' ); ?>
			</button>
		</div>
		<mdui-snackbar class="bai-map-fullscreen-hint" data-map-fullscreen-hint role="status" auto-close-delay="3200"><?php esc_html_e( 'Press Esc to exit fullscreen', 'baiglass' ); ?></mdui-snackbar>
		<?php if ( $globe || $switch_view ) : ?><p class="bai-map-status" data-map-status role="status" hidden></p><?php endif; ?>
		<div class="bai-map-loading" data-map-loading>
			<div class="bai-map-loading-message" role="status">
				<?php get_template_part( 'template-parts/loading-indicator', null, array( 'visible' => true ) ); ?>
				<span><?php esc_html_e( 'Loading map…', 'baiglass' ); ?></span>
			</div>
		</div>
		<div class="bai-map-canvas" data-map-canvas role="region" aria-label="<?php echo esc_attr( $region ?: __( 'Map', 'baiglass' ) ); ?>"<?php if ( $height ) : ?> style="height:<?php echo (int) $height; ?>px"<?php endif; ?> hidden></div>
	</div>
	<?php if ( $markers ) : ?>
		<ul class="bai-map-locations" role="list"<?php if ( ! $show_list ) : ?> data-map-hide-list hidden<?php endif; ?>>
			<?php foreach ( $markers as $marker ) : ?>
				<li class="surface bai-map-location" data-map-location data-lat="<?php echo esc_attr( $marker['lat'] ); ?>" data-lng="<?php echo esc_attr( $marker['lng'] ); ?>"<?php if ( ! empty( $marker['color'] ) ) : ?> data-map-color="<?php echo esc_attr( $marker['color'] ); ?>"<?php endif; ?>>
					<strong data-map-name><?php echo esc_html( $marker['name'] ); ?></strong>
					<?php if ( $marker['region'] && $marker['region'] !== $marker['name'] ) : ?>
						<small><?php echo esc_html( $marker['region'] ); ?></small>
					<?php endif; ?>
					<?php if ( ! empty( $marker['description'] ) ) : ?>
						<p class="bai-map-description" data-map-description><?php echo esc_html( $marker['description'] ); ?></p>
					<?php endif; ?>
					<?php foreach ( $marker['links'] as $link ) : ?>
						<a href="<?php echo esc_url( $link['url'] ); ?>"><?php echo esc_html( $link['title'] ); ?></a>
					<?php endforeach; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php elseif ( $show_markers ) : ?>
		<p><?php esc_html_e( 'No map markers in this view.', 'baiglass' ); ?></p>
	<?php endif; ?>
</section>
