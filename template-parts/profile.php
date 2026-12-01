<?php if ( baiglass_setting( 'profile' ) ) :
	$name = baiglass_setting( 'profile_name' ) ?: get_bloginfo( 'name' );
	$bio = baiglass_setting( 'profile_bio' ) ?: get_bloginfo( 'description' );
	$avatar = baiglass_setting( 'profile_image' );
	$contacts = baiglass_setting( 'profile_contacts' );
	?>
	<section class="surface personal-card">
		<?php if ( $avatar ) : ?>
			<img class="personal-avatar" src="<?php echo esc_url( $avatar ); ?>" width="88" height="88" loading="<?php echo esc_attr( baiglass_image_loading( 'lazy' ) ); ?>" alt="">
		<?php endif; ?>
		<h2><?php echo esc_html( $name ); ?></h2>
		<?php if ( $bio ) : ?><p class="personal-bio"><?php echo esc_html( $bio ); ?></p><?php endif; ?>
		<?php if ( $contacts ) : ?>
			<?php get_template_part( 'template-parts/social-contacts', null, array( 'contacts' => $contacts ) ); ?>
		<?php endif; ?>
	</section>
<?php endif; ?>
