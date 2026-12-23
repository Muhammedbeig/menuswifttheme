<?php
/** Speed: less extra code from WordPress, modern photos, early font loading, clean cache. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', function () {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
	remove_action( 'wp_head', 'wp_generator' );
	remove_action( 'wp_head', 'wlwmanifest_link' );
	remove_action( 'wp_head', 'rsd_link' );
} );
add_filter( 'emoji_svg_url', '__return_false' );

/** Fonts used at the top of the page start loading at once. */
add_action( 'wp_head', function () {
	foreach ( array_unique( array( msw_opt( 'font_body' ), msw_opt( 'font_heading' ) ) ) as $slug ) {
		if ( 'system' !== $slug && isset( msw_fonts()[ $slug ] ) ) {
			printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( MSW_URL . '/assets/fonts/' . $slug . '-latin.woff2' ) );
		}
	}
}, 1 );

/** Owner's code for ads and statistics. Loads on arrival, never delayed. */
add_action( 'wp_head', function () {
	echo msw_opt( 'ad_head' ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- Saved only by users with unfiltered_html.
}, 5 );

/** New JPG and PNG photos get WebP sizes, which are much smaller. */
add_filter( 'image_editor_output_format', function ( $formats ) {
	if ( wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ) ) {
		$formats['image/jpeg'] = 'image/webp';
		$formats['image/png']  = 'image/webp';
	}
	return $formats;
} );

/** After a price change, clear the saved copies of pages that show menu items. */
function msw_purge_menu_pages() {
	static $planned = false;
	if ( $planned ) {
		return;
	}
	$planned = true;
	add_action( 'shutdown', function () {
		global $wpdb;
		$ids = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ('page','post') AND ( post_content LIKE '%<!-- wp:msw/%' OR post_content LIKE '%{price:%' ) LIMIT 500" );
		foreach ( $ids as $id ) {
			clean_post_cache( (int) $id );
			do_action( 'litespeed_purge_post', (int) $id );
			if ( function_exists( 'rocket_clean_post' ) ) {
				rocket_clean_post( (int) $id );
			}
			if ( function_exists( 'w3tc_flush_post' ) ) {
				w3tc_flush_post( (int) $id );
			}
			if ( function_exists( 'wpsc_delete_post_cache' ) ) {
				wpsc_delete_post_cache( (int) $id );
			}
		}
	}, 1 );
}
foreach ( array( 'save_post_menu_item', 'edited_menu_section', 'created_menu_section', 'delete_menu_section', 'msw_items_changed' ) as $msw_hook ) {
	add_action( $msw_hook, 'msw_purge_menu_pages', 10, 0 );
}
add_action( 'trashed_post', function ( $id ) {
	if ( 'menu_item' === get_post_type( $id ) ) {
		msw_purge_menu_pages();
	}
} );
/** Colours, fonts and header are on every page. */
add_action( 'customize_save_after', function () {
	do_action( 'litespeed_purge_all' );
	if ( function_exists( 'rocket_clean_domain' ) ) {
		rocket_clean_domain();
	}
} );