<?php
/**
 * Template Name: Map
 */
get_header();
while ( have_posts() ) {
	the_post();
	get_template_part( 'template-parts/article', null, array( 'extras' => 'map-page' ) );
}
get_footer();
