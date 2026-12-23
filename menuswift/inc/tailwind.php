<?php
/**
 * Tailwind CSS without build tools.
 * The editor turns the Tailwind classes used on a page into finished CSS when the page is saved
 * (src/tailwind.js). Visitors only get that small result, never the Tailwind script.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', function () {
	foreach ( array( 'page', 'post' ) as $type ) {
		register_post_meta( $type, 'msw_css', array(
			'type'              => 'string',
			'single'            => true,
			'default'           => '',
			'show_in_rest'      => true,
			'sanitize_callback' => function ( $css ) {
				return str_replace( '<', '', (string) $css ); // Cannot leave the <style> tag.
			},
			'auth_callback'     => function ( $allowed, $key, $id ) {
				return current_user_can( 'edit_post', $id );
			},
		) );
	}
	add_post_type_support( 'page', 'custom-fields' );
	add_post_type_support( 'post', 'custom-fields' );
} );

add_action( 'wp_enqueue_scripts', function () {
	$css = is_singular() ? get_post_meta( get_queried_object_id(), 'msw_css', true ) : '';
	if ( $css ) {
		wp_add_inline_style( 'msw', str_replace( '<', '', $css ) );
	}
}, 20 );