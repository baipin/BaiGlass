<?php
$author = $args['author'];
$description = $args['show_profile'] ? $author->description : '';
?>
<section class="author-card<?php echo empty( $args['embedded'] ) ? ' surface' : ' author-card-embedded'; ?>">
	<?php if ( $args['show_profile'] ) { echo get_avatar( $author->ID, 58 ); } ?>
	<div>
		<h2><a href="<?php echo esc_url( get_author_posts_url( $author->ID ) ); ?>" rel="author"><?php echo esc_html( $author->display_name ); ?></a></h2>
		<?php if ( $description ) : ?><p><?php echo esc_html( $description ); ?></p><?php endif; ?>
		<?php if ( $args['contacts'] ) {
			get_template_part( 'template-parts/social-contacts', null, array( 'contacts' => $args['contacts'] ) );
		} ?>
	</div>
</section>
