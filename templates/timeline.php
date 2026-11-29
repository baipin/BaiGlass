<?php
/**
 * Template Name: Article timeline
 */
get_header();
while ( have_posts() ) {
	the_post();
	get_template_part( 'template-parts/article', null, array( 'extras' => 'timeline' ) );
}
get_footer();
