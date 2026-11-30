<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div style="margin:0 0 20px;padding:16px;border-radius:16px;background:#ede7f4;line-height:1.6;overflow-wrap:anywhere"><?php echo nl2br( esc_html( $details ), false ); ?></div>
<p style="margin:0">
	<?php foreach ( $actions as $index => list( $url, $label ) ) : ?>
		<a href="<?php echo esc_url( $url ); ?>" style="display:inline-block;margin:0 6px 8px 0;padding:10px 16px;border-radius:100px;text-decoration:none;font-size:14px;font-weight:700;<?php echo 0 === $index ? 'background:#59477c;color:#fff' : 'background:#ede7f4;color:#493561'; ?>"><?php echo esc_html( $label ); ?></a>
	<?php endforeach; ?>
</p>
