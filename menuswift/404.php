<?php
get_header();
?>
<div class="msw-in msw-archive">
	<h1><?php echo esc_html( msw_word( 'notfound' ) ); ?></h1>
	<?php echo msw_search_form(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
</div>
<?php
get_footer();