<?php
/** Blog, archives and search results. */
get_header();
if ( is_search() ) {
	$msw_title = str_replace( '{q}', get_search_query( false ), msw_word( 'results' ) );
} elseif ( is_home() && ! is_front_page() ) {
	$msw_title = get_the_title( (int) get_option( 'page_for_posts' ) );
} elseif ( is_archive() ) {
	$msw_title = wp_strip_all_tags( get_the_archive_title() );
} else {
	$msw_title = get_bloginfo( 'name' );
}
?>
<div class="msw-in msw-archive">
	<h1><?php echo esc_html( $msw_title ); ?></h1>
	<?php if ( have_posts() ) : ?>
	<div class="msw-cards msw-g3">
		<?php while ( have_posts() ) : the_post(); ?>
		<article class="msw-card">
			<?php if ( has_post_thumbnail() ) : ?><a class="msw-pic" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><?php the_post_thumbnail( 'msw-card' ); ?></a><?php endif; ?>
			<div class="msw-body">
				<h2 class="msw-name"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
				<p class="msw-meta"><?php echo esc_html( get_the_modified_date() ); ?></p>
				<p class="msw-desc"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 24 ) ); ?></p>
			</div>
		</article>
		<?php endwhile; ?>
	</div>
	<?php the_posts_pagination(); ?>
	<?php else : ?>
	<p><?php echo esc_html( msw_word( 'none' ) ); ?></p>
	<?php echo msw_search_form(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	<?php endif; ?>
</div>
<?php
get_footer();