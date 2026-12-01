<?php
$styled = ! empty( $args['post_style'] );
$is_post = is_singular( 'post' );
$locked = post_password_required();
$signature = $locked ? '' : baiglass_article_signature();
$cover_style = baiglass_setting( 'article_image' );
$fallback_cover = '';
$show_cover = ! $locked && 'hidden' !== $cover_style;
if ( $show_cover ) {
	$fallback_mode = baiglass_setting( 'inner_default_cover' );
	if ( 'all' === $fallback_mode || ( 'posts' === $fallback_mode && $is_post ) ) {
		$fallback_cover = baiglass_setting( 'default_cover' );
		if ( ! $fallback_cover && 'all' === $fallback_mode ) {
			$fallback_cover = get_theme_file_uri( 'assets/home.jpg' );
		}
	}
}
$cover_background = in_array( $cover_style, array( 'gradient', 'immersive' ), true );
$cover_attributes = $cover_background ? array( 'alt' => '', 'fetchpriority' => 'high' ) : array( 'fetchpriority' => 'high' );
$cover_image = $show_cover ? get_the_post_thumbnail( get_the_ID(), 'large', $cover_attributes ) : '';
if ( ! $cover_image && $fallback_cover ) {
	$cover_image = '<img src="' . esc_url( $fallback_cover ) . '" alt="" fetchpriority="high">';
}
$cover_gradient = $cover_image && $cover_background;
$cover_immersive = $cover_gradient && 'immersive' === $cover_style;
ob_start();
the_content();
list( $content, $outline ) = baiglass_heading_outline( ob_get_clean() );
if ( $locked ) {
	$outline = array();
}
?>
<header class="article-heading<?php echo $styled ? ' post-heading' : ''; ?><?php echo $cover_gradient ? ' article-heading-photo' : ''; ?><?php echo $cover_immersive ? ' article-heading-immersive' : ''; ?>"<?php if ( $cover_gradient ) : ?> data-article-hero style="--article-cover-height:<?php echo (int) baiglass_setting( 'article_cover_height' ); ?>svh"<?php endif; ?>>
	<?php if ( $cover_gradient ) : ?><div class="article-heading-backdrop" aria-hidden="true"><?php echo $cover_image; ?></div><?php endif; ?>
	<div class="wrap article-heading-inner<?php echo 'wide' === baiglass_setting( 'article_width' ) ? ' heading-wide' : ''; ?>">
		<div class="article-title-panel">
		<?php if ( $is_post ) : ?><div class="article-categories"><?php the_category( ' ' ); ?></div><?php endif; ?>
		<h1><?php echo esc_html( baiglass_title() ); ?></h1>
		<?php if ( $is_post ) : ?>
			<div class="byline">
				<?php echo get_avatar( get_the_author_meta( 'ID' ), 36, '', '', array( 'class' => 'byline-avatar' ) ); ?>
				<div><?php the_author_posts_link(); ?><div class="byline-meta">
					<?php
					$date = baiglass_setting( 'article_date' );
					if ( 'hidden' !== $date ) :
						$modified = 'modified' === $date;
						?>
						<time datetime="<?php echo esc_attr( $modified ? get_the_modified_date( DATE_W3C ) : get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( $modified ? get_the_modified_date() : get_the_date() ); ?></time>
					<?php endif; ?>
					<?php if ( ! $locked ) : ?><span><?php echo esc_html( baiglass_read_time( get_post() ) ); ?></span><?php endif; ?>
				</div></div>
			</div>
		<?php endif; ?>
		</div>
	</div>
</header>
<div class="wrap article-wrap<?php echo 'wide' === baiglass_setting( 'article_width' ) ? ' article-wrap-wide' : ''; ?>">
	<?php if ( $cover_image && ! $cover_gradient ) : ?>
		<figure class="article-cover<?php echo 'full-image' === $cover_style ? ' article-cover-full' : ''; ?>" style="--article-cover-height:<?php echo (int) baiglass_setting( 'article_cover_height' ); ?>svh"><?php echo $cover_image; ?></figure>
	<?php endif; ?>
	<div class="article-columns">
		<?php if ( $outline ) : ?>
			<aside class="outline-wrap" data-outline-slot data-default-collapsed="<?php echo baiglass_setting( 'outline_collapsed' ) ? 'true' : 'false'; ?>">
				<div class="outline-control">
					<button class="icon-button outline-toggle" type="button" data-outline-toggle aria-controls="article-outline" aria-expanded="true" aria-label="<?php esc_attr_e( 'On this page', 'baiglass' ); ?>" title="<?php esc_attr_e( 'On this page', 'baiglass' ); ?>" hidden><?php echo baiglass_icon( 'toc' ); ?></button>
				</div>
				<nav class="outline surface" id="article-outline" data-article-outline aria-labelledby="outline-title" hidden inert>
				<h2 id="outline-title"><?php esc_html_e( 'On this page', 'baiglass' ); ?></h2>
				<ul>
					<?php foreach ( $outline as list( $id, $label, $level ) ) : ?>
						<li class="outline-depth-<?php echo (int) $level; ?>"><a href="#<?php echo esc_attr( rawurlencode( $id ) ); ?>"><?php echo esc_html( $label ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</nav></aside>
		<?php endif; ?>
		<article <?php post_class( 'article-body surface' ); ?>>
			<div class="prose" <?php if ( $is_post && ! $locked && baiglass_setting( 'resume' ) ) : ?>data-reading data-id="<?php the_ID(); ?>" data-title="<?php echo esc_attr( baiglass_title() ); ?>" data-url="<?php the_permalink(); ?>"<?php endif; ?>>
				<?php
				// WordPress already processed this content through the_content.
				echo $content;
				if ( ! $locked && ! empty( $args['extras'] ) ) {
					get_template_part( 'template-parts/' . $args['extras'] );
				}
				wp_link_pages( array( 'before' => '<nav class="post-pages">' . esc_html__( 'Pages:', 'baiglass' ), 'after' => '</nav>' ) );
				?>
			</div>
			<?php if ( ! $locked && ( $is_post || get_the_tags() || baiglass_setting( 'share' ) || baiglass_setting( 'article_note' ) || $signature ) ) : ?>
			<div class="article-endcap">
				<?php if ( baiglass_setting( 'article_note' ) ) :
					$note = strtr( baiglass_setting( 'article_note' ), array(
						'--PostLink--' => '<a href="' . esc_url( get_permalink() ) . '">' . esc_html( baiglass_title() ) . '</a>',
						'--PostURL--' => esc_url( get_permalink() ),
					) );
					?>
					<aside class="article-note"><?php echo baiglass_icon( 'info_outline' ); ?><div><?php echo wp_kses_post( wpautop( $note ) ); ?></div></aside>
				<?php endif; ?>
				<div class="article-end">
				<?php the_tags( '<div class="post-tags">' . baiglass_icon( 'local_offer' ), ' ', '</div>' ); ?>
				<?php if ( $signature || baiglass_setting( 'share' ) || ( $is_post && baiglass_setting( 'donation' ) ) ) : ?>
					<div class="article-actions<?php echo $signature ? ' has-signature' : ''; ?>">
						<?php echo $signature; ?>
						<?php if ( baiglass_setting( 'share' ) ) { get_template_part( 'template-parts/share' ); } ?>
						<?php if ( $is_post && baiglass_setting( 'donation' ) ) : ?>
							<button class="icon-button donation-toggle" type="button" data-open="donation-dialog" aria-haspopup="dialog" aria-controls="donation-dialog" aria-label="<?php esc_attr_e( 'Support this site', 'baiglass' ); ?>" title="<?php esc_attr_e( 'Support this site', 'baiglass' ); ?>"><?php echo baiglass_icon( 'favorite' ); ?></button>
							<dialog id="donation-dialog" class="dialog donation-dialog" aria-labelledby="donation-title">
								<div class="dialog-heading">
									<h2 id="donation-title"><?php esc_html_e( 'Support this site', 'baiglass' ); ?></h2>
									<button class="icon-button" type="button" data-close aria-label="<?php esc_attr_e( 'Close', 'baiglass' ); ?>"><?php echo baiglass_icon( 'close' ); ?></button>
								</div>
								<img src="<?php echo esc_url( baiglass_setting( 'donation' ) ); ?>" width="240" decoding="async" alt="<?php esc_attr_e( 'Donation QR code', 'baiglass' ); ?>">
							</dialog>
						<?php endif; ?>
					</div>
				<?php endif; ?>
				<?php if ( $is_post ) :
					$category = get_the_category()[0] ?? null;
					?>
					<nav class="article-trail" aria-label="<?php esc_attr_e( 'Breadcrumb', 'baiglass' ); ?>">
						<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'baiglass' ); ?></a>
						<?php if ( $category ) : ?>
							<span aria-hidden="true">·</span><a href="<?php echo esc_url( get_category_link( $category ) ); ?>"><?php echo esc_html( $category->name ); ?></a>
						<?php endif; ?>
						<span aria-hidden="true">·</span><span aria-current="page"><?php echo esc_html( baiglass_title() ); ?></span>
					</nav>
				<?php endif; ?>
				</div>
			</div>
			<?php endif; ?>
		</article>
	</div>
	<?php if ( $is_post && ! $locked ) : ?>
		<?php
		$show_author = baiglass_setting( 'author' );
		$author_contacts = baiglass_setting( 'article_author_social' )
			? baiglass_sanitize_contacts( get_user_meta( get_the_author_meta( 'ID' ), 'baiglass_author_contacts', true ) )
			: array();
		if ( $show_author || $author_contacts ) :
			?>
			<section class="surface author-card">
				<?php if ( $show_author ) { echo get_avatar( get_the_author_meta( 'ID' ), 58 ); } ?>
				<div>
					<h2><?php the_author_posts_link(); ?></h2>
					<?php if ( $show_author ) : ?><p><?php echo esc_html( get_the_author_meta( 'description' ) ); ?></p><?php endif; ?>
					<?php if ( $author_contacts ) {
						get_template_part( 'template-parts/social-contacts', null, array( 'contacts' => $author_contacts ) );
					} ?>
				</div>
			</section>
		<?php endif; ?>
		<?php $related = baiglass_related_posts(); if ( $related ) : ?>
			<?php $carousel = 'carousel' === baiglass_setting( 'related_layout' ); ?>
			<section class="related<?php echo $carousel ? ' related-carousel' : ''; ?>" aria-labelledby="related-title">
				<h2 id="related-title"><?php echo esc_html( baiglass_setting( 'related_title' ) ?: __( 'Related articles', 'baiglass' ) ); ?></h2>
				<ul class="related-list">
					<?php foreach ( $related as $item ) :
						$thumbnail = get_the_post_thumbnail( $item, $carousel ? 'medium' : 'thumbnail', array( 'alt' => '', 'loading' => 'lazy' ) );
						if ( $carousel && ! $thumbnail ) {
							$fallback = baiglass_setting( 'default_cover' ) ?: get_theme_file_uri( 'assets/home.jpg' );
							$thumbnail = '<img src="' . esc_url( $fallback ) . '" alt="" loading="lazy">';
						}
						?>
						<li>
							<a class="surface related-card" href="<?php echo esc_url( get_permalink( $item ) ); ?>">
								<div class="related-thumbnail"><?php echo $thumbnail ?: baiglass_icon( 'article' ); ?></div>
								<div class="related-copy">
									<h3><?php echo esc_html( baiglass_title( $item ) ); ?></h3>
									<p><?php echo esc_html( baiglass_excerpt( $item, 25 ) ); ?></p>
								</div>
								<?php echo baiglass_icon( 'chevron_right' ); ?>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			</section>
		<?php endif; ?>
	<?php endif; ?>
	<?php if ( ! $locked && ( comments_open() || get_comments_number() ) ) { comments_template(); } ?>
</div>
