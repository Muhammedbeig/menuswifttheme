<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div class="msw-back" aria-hidden="true"></div>
<a class="msw-skip" href="#content"><?php echo esc_html( msw_word( 'skip' ) ); ?></a>
<header class="msw-header msw-hd-<?php echo esc_attr( msw_opt( 'header_layout' ) ); ?> <?php echo esc_attr( msw_tone( msw_opt( 'header_tone' ) ) ); ?><?php echo msw_opt( 'header_sticky' ) ? ' msw-sticky' : ''; ?>">
	<div class="msw-in">
		<div class="msw-brand">
			<?php the_custom_logo(); ?>
			<?php $msw_name = msw_header_name(); ?>
			<?php if ( ! has_custom_logo() || msw_opt( 'header_name' ) ) : ?>
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home"><strong><?php echo esc_html( $msw_name[0] ); ?></strong>
				<?php if ( $msw_name[1] ) : ?><small><?php echo esc_html( $msw_name[1] ); ?></small><?php endif; ?>
			</a>
			<?php endif; ?>
		</div>
		<?php if ( has_nav_menu( 'main' ) || msw_opt( 'header_search' ) || msw_opt( 'header_btn_text' ) ) : ?>
		<button type="button" class="msw-burger" aria-expanded="false" aria-controls="msw-nav" aria-label="<?php echo esc_attr( msw_word( 'menu' ) ); ?>"><?php echo msw_icon( 'menu' ) . msw_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
		<div class="msw-nav" id="msw-nav">
			<nav aria-label="<?php echo esc_attr( msw_word( 'menu' ) ); ?>"><?php msw_nav( 'main', 'msw-links' ); ?></nav>
			<?php echo msw_opt( 'header_search' ) ? msw_search_form( array( 'class' => 'msw-search-s' ) ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php if ( msw_opt( 'header_btn_text' ) ) : ?><a class="msw-btn msw-hbtn" href="<?php echo esc_url( msw_opt( 'header_btn_url' ) ? msw_opt( 'header_btn_url' ) : msw_menu_url() ); ?>"><?php echo esc_html( msw_opt( 'header_btn_text' ) ); ?></a><?php endif; ?>
		</div>
		<?php endif; ?>
	</div>
</header>
<?php $msw_ad = msw_ad( msw_opt( 'ad_top' ) ); ?>
<?php echo $msw_ad ? '<div class="msw-t-page"><div class="msw-in msw-ad-row">' . $msw_ad . '</div></div>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
<main id="content">