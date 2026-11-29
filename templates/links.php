<?php
/**
 * Template Name: Link
 */
get_header();
while ( have_posts() ) {
	the_post();
	get_template_part( 'template-parts/article', null, array( 'extras' => 'links' ) );
}
get_footer();
