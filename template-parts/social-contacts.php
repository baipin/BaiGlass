<?php
$contacts = $args['contacts'];
$platforms = baiglass_social_platforms();
?>
<ul class="personal-contacts">
	<?php foreach ( $contacts as $contact ) :
		$platform = $contact['platform'];
		$qq_number = 'qq' === $platform && preg_match( '/^[0-9]{5,12}$/D', $contact['handle'] ) ? $contact['handle'] : '';
		$url = $contact['url'];
		if ( $qq_number && ! $url ) {
			$url = 'https://wpa.qq.com/msgrd?v=3&uin=' . $qq_number . '&site=qq&menu=yes';
		}
		$link = esc_url( $url, array( 'http', 'https', 'mailto', 'tel' ) );
		?>
		<li>
			<?php if ( $link ) : ?><a href="<?php echo $link; ?>" rel="me"<?php if ( $qq_number ) : ?> data-bai-tooltip="<?php echo esc_attr( 'QQ: ' . $qq_number ); ?>"<?php endif; ?>><?php else : ?><div><?php endif; ?>
				<?php echo baiglass_social_icon( $platform ); ?>
				<span><strong><?php echo esc_html( $platforms[ $platform ][0] ); ?></strong>
					<?php if ( $contact['handle'] ) : ?><small><?php echo esc_html( $contact['handle'] ); ?></small><?php endif; ?>
				</span>
			<?php if ( $link ) : ?></a><?php else : ?></div><?php endif; ?>
		</li>
	<?php endforeach; ?>
</ul>
