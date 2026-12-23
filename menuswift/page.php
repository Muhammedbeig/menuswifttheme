<?php
get_header();
while ( have_posts() ) :
	the_post();
	?>
<article <?php post_class( 'msw-page' ); ?>>
	<?php if ( msw_show_title() ) : ?><header class="msw-in msw-title"><h1><?php the_title(); ?></h1></header><?php endif; ?>
	<div class="msw-content"><?php the_content(); ?></div>
	<?php wp_link_pages( array( 'before' => '<nav class="msw-in msw-pages">', 'after' => '</nav>' ) ); ?>
</article>
	<?php
	if ( comments_open() || get_comments_number() ) {
		comments_template();
	}
endwhile;
get_footer();