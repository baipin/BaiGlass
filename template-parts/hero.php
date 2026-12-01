<?php
$layout = baiglass_setting( 'home' );
$cover = 'plain' === $layout ? null : baiglass_home_cover_sources();
$intro = baiglass_setting( 'intro' ) ?: get_bloginfo( 'description' );
$notice = baiglass_setting( 'notice' );
$photo_title = baiglass_setting( 'photo_title' );
$photo_caption = baiglass_setting( 'photo_caption' );
if ( $cover && ! $cover['uploaded'] && '' === $photo_title && '' === $photo_caption ) {
	$photo_title = __( 'Moraine Lake · Banff National Park', 'baiglass' );
	$photo_caption = __( 'Canadian Rockies · Alberta', 'baiglass' );
}
$photo_action = baiglass_setting( 'photo_action' ) ?: __( 'Browse articles', 'baiglass' );
$photo_link = baiglass_setting( 'photo_link' ) ?: '#articles';
$show_photo_intro = 'plain' !== $layout && baiglass_setting( 'photo_intro' ) && ( $photo_title || $photo_caption );
$split_position = 'split' === $layout ? baiglass_setting( 'photo_intro_split_position' ) : '';
$intro_below = $show_photo_intro && ( $split_position ? 'feed-top' === $split_position : 'below' === baiglass_setting( 'photo_intro_position' ) );
$intro_top = $show_photo_intro && 'overlay-top' === $split_position;
$photo_details = array(
	'title'   => $photo_title,
	'caption' => $photo_caption,
	'action'  => $photo_action,
	'link'    => $photo_link,
	'style'   => $intro_below ? 'material' : baiglass_setting( 'photo_intro_style' ),
	'watermark' => 'feed-top' === $split_position,
);
$spotlight = baiglass_setting( 'featured' ) ? baiglass_featured_posts() : array();
?>
<div class="home-intro home-<?php echo esc_attr( $layout ); ?><?php if ( $intro_top ) { echo ' home-intro-top'; } ?>"<?php if ( 'plain' !== $layout ) : ?> data-home-hero style="--hero-height:<?php echo (int) baiglass_setting( 'hero_height' ); ?>svh"<?php endif; ?>>
	<?php if ( 'plain' !== $layout ) : ?>
		<div class="home-backdrop" aria-hidden="true">
			<picture>
				<?php foreach ( $cover['sources'] as $source ) : ?>
					<source type="image/avif" media="<?php echo esc_attr( $source['media'] ); ?>" srcset="<?php echo esc_attr( $source['srcset'] ); ?>" sizes="<?php echo esc_attr( $source['sizes'] ); ?>">
				<?php endforeach; ?>
				<img src="<?php echo esc_url( $cover['src'] ); ?>"<?php if ( $cover['srcset'] ) : ?> srcset="<?php echo esc_attr( $cover['srcset'] ); ?>" sizes="<?php echo esc_attr( $cover['sizes'] ); ?>"<?php endif; ?> alt="" fetchpriority="high" loading="eager">
			</picture>
		</div>
	<?php endif; ?>
	<div class="wrap hero-wrap">
		<?php if ( in_array( $layout, array( 'photo', 'immersive' ), true ) ) : ?>
			<h1 class="screen-reader-text"><?php bloginfo( 'name' ); ?></h1>
			<?php if ( $show_photo_intro && ! $intro_below ) { get_template_part( 'template-parts/photo-introduction', null, $photo_details ); } ?>
		<?php elseif ( 'plain' === $layout || ( $show_photo_intro && ! $intro_below ) ) : ?>
		<section class="hero-panel">
			<div class="hero-copy">
				<?php if ( 'plain' === $layout ) : ?>
					<h1><?php bloginfo( 'name' ); ?></h1>
					<?php if ( $intro ) : ?><p><?php echo esc_html( $intro ); ?></p><?php endif; ?>
					<?php if ( baiglass_setting( 'photo_action_enabled' ) ) : ?><a class="button filled" href="#articles"><?php echo baiglass_icon( 'arrow_downward' ); ?><?php esc_html_e( 'Browse articles', 'baiglass' ); ?></a><?php endif; ?>
				<?php else : ?>
					<h1 class="screen-reader-text"><?php bloginfo( 'name' ); ?></h1>
					<?php if ( $show_photo_intro && ! $intro_below ) { get_template_part( 'template-parts/photo-introduction', null, $photo_details ); } ?>
				<?php endif; ?>
			</div>
		</section>
		<?php endif; ?>
	</div>
</div>
<?php if ( ! empty( $args['split_feed'] ) ) : ?>
<div class="split-home-feed">
	<div class="wrap split-home-search">
		<?php get_search_form( array( 'input_id' => 'split-home-search', 'top_bar' => true ) ); ?>
		<div class="top-search-panel" hidden data-search-panel>
			<p class="search-status" data-search-status role="status"></p>
			<ul class="search-results" data-search-results></ul>
		</div>
	</div>
<?php endif; ?>
<?php if ( $intro_below ) : ?>
	<div class="wrap photo-introduction-below<?php if ( 'feed-top' === $split_position ) { echo ' photo-introduction-feed-top'; } ?>">
		<?php get_template_part( 'template-parts/photo-introduction', null, $photo_details ); ?>
	</div>
<?php endif; ?>
<?php if ( $notice ) : ?>
	<aside class="wrap announcement notice-<?php echo esc_attr( baiglass_setting( 'notice_type' ) ); ?>">
		<?php echo baiglass_icon( 'info' ); ?><span><?php echo esc_html( $notice ); ?></span>
		<?php if ( baiglass_setting( 'notice_dismiss' ) ) : ?>
			<button type="button" class="icon-button" data-dismiss=".announcement" aria-label="<?php esc_attr_e( 'Dismiss announcement', 'baiglass' ); ?>"><?php echo baiglass_icon( 'close' ); ?></button>
		<?php endif; ?>
	</aside>
<?php endif; ?>
<?php if ( $spotlight ) : ?>
<section class="wrap spotlight" aria-labelledby="spotlight-title">
	<div class="feed-head"><h2 id="spotlight-title"><?php echo esc_html( baiglass_setting( 'featured_title' ) ?: __( 'Featured articles', 'baiglass' ) ); ?></h2></div>
	<div class="related-carousel">
		<ul class="related-list">
			<?php foreach ( $spotlight as $item ) :
				$thumbnail = post_password_required( $item ) ? '' : get_the_post_thumbnail( $item, 'medium_large', array( 'alt' => '', 'loading' => 'lazy' ) );
				$fallback = baiglass_setting( 'default_cover' );
				?>
				<li>
					<a class="surface related-card" href="<?php echo esc_url( get_permalink( $item ) ); ?>">
						<?php if ( $thumbnail || ( $fallback && ! post_password_required( $item ) ) ) : ?>
							<div class="related-thumbnail">
								<?php if ( $thumbnail ) { echo $thumbnail; } else { ?>
									<img src="<?php echo esc_url( $fallback ); ?>" alt="" loading="lazy">
								<?php } ?>
							</div>
						<?php endif; ?>
						<div class="related-copy"><h3><?php echo esc_html( baiglass_title( $item ) ); ?></h3></div>
						<?php echo baiglass_icon( 'arrow_forward' ); ?>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
<?php endif; ?>
