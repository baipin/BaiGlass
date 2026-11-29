<?php
/**
 * Template Name: Tag cloud
 */
get_header();
while ( have_posts() ) {
	the_post();
	get_template_part( 'template-parts/article', null, array( 'extras' => 'tags' ) );
}
get_footer();
