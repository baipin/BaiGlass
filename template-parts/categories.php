<?php
$categories = get_categories( array( 'number' => 12, 'orderby' => 'count', 'order' => 'DESC' ) );
if ( $categories ) :
?>
<nav class="chips" aria-label="<?php esc_attr_e( 'Article categories', 'baiglass' ); ?>">
	<a class="chip selected" href="<?php echo esc_url( baiglass_posts_url() . '#articles' ); ?>" aria-current="page"><?php echo baiglass_icon( 'apps' ); ?><?php esc_html_e( 'All articles', 'baiglass' ); ?></a>
	<?php foreach ( $categories as $category ) : ?>
		<a class="chip" href="<?php echo esc_url( get_category_link( $category ) ); ?>"><?php echo esc_html( $category->name ); ?></a>
	<?php endforeach; ?>
</nav>
<?php endif; ?>
