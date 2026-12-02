<form role="search" method="get" class="search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<?php if ( ! empty( $args['search_view'] ) ) : ?>
		<button class="icon-button search-back" type="button" data-search-back aria-label="<?php esc_attr_e( 'Close search', 'baiglass' ); ?>"><?php echo baiglass_icon( 'arrow_back' ); ?></button>
	<?php endif; ?>
	<label class="screen-reader-text" for="<?php echo esc_attr( $args['input_id'] ?? 'article-search' ); ?>"><?php esc_html_e( 'Search articles', 'baiglass' ); ?></label>
	<input id="<?php echo esc_attr( $args['input_id'] ?? 'article-search' ); ?>" type="search" name="s" value="<?php echo esc_attr( get_search_query( false ) ); ?>" placeholder="<?php esc_attr_e( 'What are you searching for?', 'baiglass' ); ?>" autocomplete="off">
	<?php if ( ! empty( $args['top_bar'] ) ) : ?>
		<button type="submit" class="icon-button" aria-label="<?php esc_attr_e( 'Search', 'baiglass' ); ?>"><?php echo baiglass_icon( 'search' ); ?></button>
	<?php else : ?>
		<button type="submit" class="button filled"><?php echo baiglass_icon( 'search' ); ?><span><?php esc_html_e( 'Search', 'baiglass' ); ?></span></button>
	<?php endif; ?>
</form>
