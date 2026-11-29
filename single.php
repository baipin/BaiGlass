<?php
get_header();
while ( have_posts() ) {
	the_post();
	get_template_part( 'template-parts/article', null, array( 'post_style' => true ) );
}
get_footer();
