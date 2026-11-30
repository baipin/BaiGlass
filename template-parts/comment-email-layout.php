<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!doctype html>
<html lang="<?php echo esc_attr( get_bloginfo( 'language' ) ); ?>" dir="<?php echo is_rtl() ? 'rtl' : 'ltr'; ?>">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;background:#f7f6fb;color:#1d1b20;font-family:system-ui,Arial,sans-serif">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f7f6fb">
<tr><td align="center" style="padding:24px 12px">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;background:#fff;border:1px solid #e5dfea;border-radius:24px;text-align:start">
<tr><td style="padding:28px">
	<p style="margin:0 0 12px;color:#59477c;font-size:14px;font-weight:700"><?php echo esc_html( $site ); ?></p>
	<h1 style="margin:0 0 16px;font-size:26px;line-height:1.25"><?php echo esc_html( $heading ); ?></h1>
<?php require get_theme_file_path( $email_template ); ?>
</td></tr>
</table>
</td></tr>
</table>
</body>
</html>
