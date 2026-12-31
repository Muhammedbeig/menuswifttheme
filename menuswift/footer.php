</main>
<?php $msw_ad = msw_ad( msw_opt( 'ad_bottom' ) ); ?>
<?php echo $msw_ad ? '<div class="msw-t-page"><div class="msw-in msw-ad-row">' . $msw_ad . '</div></div>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
<footer class="msw-footer <?php echo esc_attr( msw_tone( msw_opt( 'footer_tone' ) ) ); ?>">
	<div class="msw-in">
		<div class="msw-fcols">
			<div class="msw-fmain">
				<strong class="msw-fname"><?php bloginfo( 'name' ); ?></strong>
				<?php echo msw_opt( 'footer_text' ) ? '<p>' . nl2br( esc_html( msw_opt( 'footer_text' ) ) ) . '</p>' : ''; ?>
			</div>
			<?php foreach ( array( 1, 2, 3 ) as $msw_n ) : ?>
				<?php if ( is_active_sidebar( 'footer-' . $msw_n ) ) : ?><div><?php dynamic_sidebar( 'footer-' . $msw_n ); ?></div><?php endif; ?>
			<?php endforeach; ?>
			<?php if ( has_nav_menu( 'footer' ) ) : ?><nav aria-label="Footer"><?php msw_nav( 'footer', 'msw-flinks' ); ?></nav><?php endif; ?>
		</div>
		<p class="msw-small"><?php echo esc_html( msw_opt( 'footer_small' ) ? str_replace( '{year}', wp_date( 'Y' ), msw_opt( 'footer_small' ) ) : '© ' . wp_date( 'Y' ) . ' ' . get_bloginfo( 'name' ) ); ?></p>
	</div>
</footer>
<?php if ( has_nav_menu( 'phone' ) ) : ?><nav class="msw-phonebar" aria-label="Phone"><?php msw_nav( 'phone', 'msw-plinks' ); ?></nav><?php endif; ?>
<?php if ( msw_opt( 'to_top' ) ) : ?><i class="msw-top-at" aria-hidden="true"></i><a class="msw-top" href="#top" aria-label="<?php echo esc_attr( msw_word( 'top' ) ); ?>"><?php echo msw_icon( 'up' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a><?php endif; ?>
<?php wp_footer(); ?>
</body>
</html>