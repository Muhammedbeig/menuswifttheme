<?php
if ( post_password_required() ) {
	return;
}
?>
<section id="comments" class="msw-in msw-comments">
	<?php if ( have_comments() ) : ?>
	<h2><?php comments_number(); ?></h2>
	<ol><?php wp_list_comments( array( 'style' => 'ol', 'short_ping' => true, 'avatar_size' => 40 ) ); ?></ol>
	<?php the_comments_pagination(); ?>
	<?php endif; ?>
	<?php comment_form(); ?>
</section>