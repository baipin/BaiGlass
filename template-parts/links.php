<?php
$bookmarks = get_bookmarks( array( 'orderby' => baiglass_setting( 'link_order' ) ) );
$terms = get_terms( array( 'taxonomy' => 'link_category', 'hide_empty' => false ) );
$groups = array();
foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) {
	$groups[ $term->term_id ] = array( 'title' => $term->name, 'description' => term_description( $term ), 'links' => array() );
}
$groups[0] = array( 'title' => __( 'Friend links', 'baiglass' ), 'description' => '', 'links' => array() );

$categories_by_link = array();
$link_terms = $bookmarks ? wp_get_object_terms( wp_list_pluck( $bookmarks, 'link_id' ), 'link_category', array( 'fields' => 'all_with_object_id' ) ) : array();
if ( ! is_wp_error( $link_terms ) ) {
	foreach ( $link_terms as $term ) {
		if ( isset( $groups[ $term->term_id ] ) ) {
			$categories_by_link[ $term->object_id ][] = $term->term_id;
		}
	}
}
foreach ( $bookmarks as $link ) {
	if ( ! esc_url( $link->link_url ) ) {
		continue;
	}
	$categories = $categories_by_link[ $link->link_id ] ?? array();
	foreach ( $categories ?: array( 0 ) as $category ) {
		$groups[ $category ]['links'][] = $link;
	}
}

$groups = array_filter( $groups, static function ( $group ) {
	return ! empty( $group['links'] );
} );
if ( ! $groups ) {
	echo '<p>' . esc_html__( 'No links have been added yet.', 'baiglass' ) . '</p>';
	return;
}
?>
<div class="friend-links friend-links-<?php echo esc_attr( baiglass_setting( 'link_style' ) ); ?>">
	<?php foreach ( $groups as $group ) : ?>
	<section class="friend-group">
		<h2><?php echo esc_html( $group['title'] ); ?></h2>
		<?php if ( '' !== trim( $group['description'] ) ) : ?>
			<div class="friend-group-description"><?php echo wp_kses_post( $group['description'] ); ?></div>
		<?php endif; ?>
		<div class="friend-grid">
			<?php foreach ( $group['links'] as $link ) :
				$avatar = $link->link_image;
				if ( ! $avatar && baiglass_setting( 'link_gravatar' )
					&& preg_match( '/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $link->link_notes, $email )
					&& is_email( $email[1] ) ) {
					$avatar = get_avatar_url( $email[1], array( 'size' => 88 ) );
				}
				preg_match( '/^\X/u', trim( $link->link_name ), $initial );
				$rel = trim( $link->link_rel . ( '_blank' === $link->link_target ? ' noopener noreferrer' : '' ) );
				?>
				<a class="shortcode-card surface friend-card" href="<?php echo esc_url( $link->link_url ); ?>" rel="<?php echo esc_attr( $rel ); ?>"<?php if ( '_blank' === $link->link_target ) : ?> target="_blank"<?php endif; ?>>
					<span class="friend-avatar" aria-hidden="true">
						<span class="friend-avatar-initial"><?php echo esc_html( $initial[0] ?? '?' ); ?></span>
						<?php if ( esc_url( $avatar ) ) : ?><img data-friend-avatar loading="<?php echo esc_attr( baiglass_image_loading( 'lazy' ) ); ?>" src="<?php echo esc_url( $avatar ); ?>" alt=""><?php endif; ?>
					</span>
					<span><strong><?php echo esc_html( $link->link_name ); ?></strong>
						<?php if ( $link->link_description ) : ?><small><?php echo esc_html( $link->link_description ); ?></small><?php endif; ?>
					</span>
				</a>
			<?php endforeach; ?>
		</div>
	</section>
	<?php endforeach; ?>
</div>
