<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<section class="bai-map" data-bai-map data-fit-markers="<?php echo esc_attr( '' !== $region ? 'true' : 'false' ); ?>">
	<div class="bai-map-canvas" data-map-canvas role="region" aria-label="<?php echo esc_attr( $region ?: __( 'Map', 'baiglass' ) ); ?>" hidden></div>
	<?php if ( $markers ) : ?>
		<ul class="bai-map-locations" role="list">
			<?php foreach ( $markers as $marker ) : ?>
				<li class="surface bai-map-location" data-map-location data-lat="<?php echo esc_attr( $marker['lat'] ); ?>" data-lng="<?php echo esc_attr( $marker['lng'] ); ?>">
					<strong data-map-name><?php echo esc_html( $marker['name'] ); ?></strong>
					<?php if ( $marker['region'] && $marker['region'] !== $marker['name'] ) : ?>
						<small><?php echo esc_html( $marker['region'] ); ?></small>
					<?php endif; ?>
					<?php foreach ( $marker['links'] as $link ) : ?>
						<a href="<?php echo esc_url( $link['url'] ); ?>"><?php echo esc_html( $link['title'] ); ?></a>
					<?php endforeach; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php else : ?>
		<p><?php esc_html_e( 'No map markers in this view.', 'baiglass' ); ?></p>
	<?php endif; ?>
</section>
