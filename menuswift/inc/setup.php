<?php
/** WordPress features, styles and scripts. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'after_setup_theme', function () {
	load_theme_textdomain( 'menuswift', MSW_DIR . '/languages' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'editor-styles' );
	add_theme_support( 'custom-logo', array( 'height' => 96, 'width' => 320, 'flex-height' => true, 'flex-width' => true ) );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_image_size( 'msw-card', 640, 640, false );
	register_nav_menus( array(
		'main'   => 'Top links',
		'footer' => 'Footer links',
		'phone'  => 'Phone bar (fixed at the bottom of phones, up to 5 links)',
	) );
	add_editor_style( 'assets/theme.css' );
} );

add_action( 'widgets_init', function () {
	foreach ( array( 1, 2, 3 ) as $n ) {
		register_sidebar( array(
			'id'            => 'footer-' . $n,
			'name'          => 'Footer column ' . $n,
			'before_widget' => '<div class="msw-widget">',
			'after_widget'  => '</div>',
			'before_title'  => '<h2 class="msw-widget-title">',
			'after_title'   => '</h2>',
		) );
	}
} );

add_filter( 'body_class', function ( $c ) {
	return array_merge( $c, explode( ' ', msw_look_classes() ), has_nav_menu( 'phone' ) ? array( 'msw-has-phonebar' ) : array() );
} );

/** Only load the styles of core blocks that are really on the page. */
add_filter( 'should_load_separate_core_block_assets', '__return_true' );

add_action( 'wp_enqueue_scripts', function () {
	// Printed inside the page: nothing to wait for on the first visit.
	wp_register_style( 'msw', false, array(), MSW_VERSION );
	wp_enqueue_style( 'msw' );
	wp_add_inline_style( 'msw', msw_design_css() . file_get_contents( MSW_DIR . '/assets/theme.css' ) );
	wp_enqueue_script( 'msw', MSW_URL . '/assets/front.js', array(), MSW_VERSION, array( 'strategy' => 'defer', 'in_footer' => false ) );
	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
} );

/** The editor shows the same colours and fonts as the site. */
add_filter( 'block_editor_settings_all', function ( $settings ) {
	$settings['styles'][] = array( 'css' => msw_design_css() . 'body{background:var(--msw-bg)}' );
	return $settings;
} );

/** Prevents a page title above a hero, which already has the main heading. */
function msw_show_title() {
	return ! ( is_singular() && ( has_block( 'msw/hero' ) || preg_match( '/<h1[\s>]/', (string) get_post_field( 'post_content', get_queried_object_id() ) ) ) );
}

add_filter( 'excerpt_more', function () {
	return '…';
} );

function msw_nav( $location, $class ) {
	wp_nav_menu( array(
		'theme_location' => $location,
		'container'      => false,
		'menu_class'     => $class,
		'depth'          => 'main' === $location ? 2 : 1,
		'fallback_cb'    => false,
	) );
}

/** Page that shows the full menu. Search boxes elsewhere lead there. */
function msw_menu_url() {
	$id = absint( msw_opt( 'menu_page' ) );
	return $id && 'publish' === get_post_status( $id ) ? get_permalink( $id ) : home_url( '/' );
}

function msw_search_form( $args = array() ) {
	$a    = wp_parse_args( $args, array( 'placeholder' => '', 'button' => '', 'class' => '' ) );
	$text = $a['placeholder'] ? $a['placeholder'] : msw_word( 'search' );
	return '<form class="msw-search ' . esc_attr( $a['class'] ) . '" role="search" action="' . esc_url( msw_menu_url() ) . '">' . msw_icon( 'search' )
		. '<input type="search" name="find" placeholder="' . esc_attr( $text ) . '" aria-label="' . esc_attr( $text ) . '" autocomplete="off">'
		. '<button class="msw-btn" type="submit">' . esc_html( $a['button'] ? $a['button'] : msw_word( 'find' ) ) . '</button></form>';
}

/** One ad box. $slot is 1, 2 or 3. */
function msw_ad( $slot ) {
	$code = in_array( (int) $slot, array( 1, 2, 3 ), true ) ? msw_opt( 'ad_' . (int) $slot ) : '';
	return $code ? '<div class="msw-ad">' . $code . '</div>' : '';
}
add_action( 'init', function () {
	register_block_style( 'core/column', array( 'name' => 'msw-white', 'label' => 'White box' ) );
	register_block_style( 'core/column', array( 'name' => 'msw-strong', 'label' => 'Box with frame' ) );
	register_block_pattern_category( 'msw-pages', array( 'label' => 'Menu website: full pages' ) );
	register_block_pattern_category( 'msw-parts', array( 'label' => 'Menu website: parts' ) );
} );