<?php
/**
 * Connection for AI helpers (MCP). Off until the owner presses "Turn on" under Menu Website → Connect AI.
 * Also: live prices in text, and private preview links for drafts.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- Live prices in text: {price: Cheeseburger} or {price: Fries, Large} ---------- */

/** Price as visitors see it, or null when the dish does not exist or has no such price. */
function msw_live_price( $ref ) {
	static $seen = array();
	$ref = trim( html_entity_decode( wp_strip_all_tags( $ref ), ENT_QUOTES ) );
	$key = mb_strtolower( $ref );
	if ( ! array_key_exists( $key, $seen ) ) {
		$find = function ( $name ) {
			foreach ( array_unique( array( $name, str_replace( '’', "'", $name ), str_replace( "'", '’', $name ) ) ) as $n ) {
				$p = get_posts( array( 'post_type' => 'menu_item', 'title' => $n, 'post_status' => 'publish', 'posts_per_page' => 1 ) );
				if ( $p ) {
					return msw_item_data( $p[0]->ID );
				}
			}
			return null;
		};
		$out  = '';
		$d    = $find( $ref );
		if ( $d ) {
			$out = msw_item_price( $d );
		} elseif ( preg_match( '/^(.+),\s*([^,]+)$/u', $ref, $m ) ) {
			$d = $find( trim( $m[1] ) );
			foreach ( $d ? $d['sizes'] : array() as $z ) {
				$out = mb_strtolower( $z['label'] ) === mb_strtolower( trim( $m[2] ) ) ? $z['price'] : $out;
			}
		}
		$seen[ $key ] = '' === $out ? null : msw_price( $out );
	}
	return $seen[ $key ];
}

add_filter( 'render_block', function ( $html ) {
	if ( false === stripos( $html, '{price:' ) ) {
		return $html;
	}
	return preg_replace_callback( '/\{price:\s*([^{}]+?)\s*\}/iu', function ( $m ) {
		$p = msw_live_price( $m[1] );
		return null !== $p ? esc_html( $p ) : ( current_user_can( 'edit_posts' ) ? '<mark>' . esc_html( 'No price found for ' . $m[1] ) . '</mark>' : '–' );
	}, $html );
} );

/* ---------- Drafts ---------- */

/** Links to pages that are not live yet stay hidden from visitors. */
add_filter( 'wp_nav_menu_objects', function ( $items ) {
	return array_filter( $items, function ( $i ) {
		return 'post_type' !== $i->type || 'publish' === get_post_status( (int) $i->object_id ) || msw_preview_ok();
	} );
} );

/** Address that shows one draft for two days, without a login. */
function msw_preview_link( $id ) {
	$until = time() + 2 * DAY_IN_SECONDS;
	return add_query_arg( array( ( 'page' === get_post_type( $id ) ? 'page_id' : 'p' ) => $id, 'msw_preview' => $until . '-' . substr( wp_hash( 'msw' . $id . '|' . $until, 'auth' ), 0, 24 ) ), home_url( '/' ) );
}

function msw_preview_ok() {
	$id = absint( $_GET['page_id'] ?? $_GET['p'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification
	$t  = isset( $_GET['msw_preview'] ) && is_string( $_GET['msw_preview'] ) ? explode( '-', sanitize_key( $_GET['msw_preview'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification
	return $id && 2 === count( $t ) && (int) $t[0] > time() && hash_equals( substr( wp_hash( 'msw' . $id . '|' . (int) $t[0], 'auth' ), 0, 24 ), $t[1] );
}

add_filter( 'posts_results', function ( $posts, $q ) {
	if ( isset( $_GET['msw_preview'] ) && $q->is_main_query() && 1 === count( $posts ) && 'draft' === $posts[0]->post_status && msw_preview_ok() ) { // phpcs:ignore WordPress.Security.NonceVerification
		$posts[0]->post_status = 'publish'; // Only for this request.
		add_filter( 'comments_open', '__return_false' );
	}
	return $posts;
}, 10, 2 );
add_action( 'send_headers', function () {
	if ( isset( $_GET['msw_preview'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		defined( 'DONOTCACHEPAGE' ) || define( 'DONOTCACHEPAGE', true );
		do_action( 'litespeed_control_set_nocache', 'preview' );
		nocache_headers();
		header( 'X-Robots-Tag: noindex' );
		remove_action( 'template_redirect', 'redirect_canonical' );
	}
} );

/** Make a waiting page live. A copy of an existing page replaces the text of that page; the old text stays under Revisions. */
function msw_put_live( $id ) {
	$post = get_post( $id );
	if ( ! $post || 'draft' !== $post->post_status || ! get_post_meta( $id, '_msw_wait', true ) ) {
		return 0;
	}
	if ( get_post_meta( $id, '_msw_for', true ) ) {
		return msw_went_live( $post );
	}
	wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
	return $id;
}

/** Also runs when the owner presses Publish in the editor. */
add_action( 'wp_after_insert_post', function ( $id, $post ) {
	if ( 'publish' === $post->post_status && get_post_meta( $id, '_msw_wait', true ) ) {
		msw_went_live( $post );
	}
}, 10, 2 );

function msw_went_live( $post ) {
	$id   = $post->ID;
	$role = get_post_meta( $id, '_msw_role', true );
	$old  = absint( get_post_meta( $id, '_msw_for', true ) );
	foreach ( array( '_msw_wait', '_msw_for', '_msw_base', '_msw_role' ) as $k ) {
		delete_post_meta( $id, $k );
	}
	if ( $old && get_post( $old ) ) {
		if ( ! wp_get_post_revisions( $old, array( 'posts_per_page' => 1 ) ) ) {
			wp_save_post_revision( $old ); // First change of this page: keep the owner's version.
		}
		wp_update_post( wp_slash( array( 'ID' => $old, 'post_title' => $post->post_title, 'post_content' => $post->post_content ) ) );
		update_post_meta( $old, 'msw_css', wp_slash( get_post_meta( $id, 'msw_css', true ) ) );
		wp_trash_post( $id );
		$id = $old;
	}
	if ( 'homepage' === $role ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $id );
	} elseif ( 'full_menu' === $role ) {
		$mods              = (array) get_theme_mod( 'msw', array() );
		$mods['menu_page'] = $id;
		set_theme_mod( 'msw', $mods );
	}
	do_action( 'litespeed_purge_all' );
	return $id;
}
/** Pages made by an AI helper that wait for the owner. */
function msw_waiting() {
	return get_posts( array( 'post_type' => array( 'page', 'post' ), 'post_status' => 'draft', 'meta_key' => '_msw_wait', 'posts_per_page' => 200, 'orderby' => 'date', 'order' => 'ASC' ) );
}

/* ---------- The key ---------- */

/** A key must not travel over an open connection. Test sites on this computer are fine. */
function msw_ai_safe_address() {
	$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
	return 0 === strpos( rest_url(), 'https://' ) || in_array( $host, array( 'localhost', '127.0.0.1' ), true ) || preg_match( '/\.(localhost|test)$/', $host );
}

/** Works for the person who pressed "Turn on", and only on the two addresses below. */
function msw_ai_allowed( $request ) {
	$on  = get_option( 'msw_ai' );
	$key = (string) $request->get_header( 'x_menuswift_key' );
	if ( ! $key && preg_match( '/^Bearer\s+(msw_\w+)$/i', (string) $request->get_header( 'authorization' ), $m ) ) {
		$key = $m[1];
	}
	if ( ! is_array( $on ) || ! msw_ai_safe_address() || ! $key || ! hash_equals( $on['hash'], hash( 'sha256', $key ) ) ) {
		return new WP_Error( 'msw_key', 'The key is wrong, or the connection is turned off. Ask the owner to open Menu Website → Connect AI.', array( 'status' => 401 ) );
	}
	return msw_ai_login( $on['user'] );
}

function msw_ai_login( $user ) {
	if ( ! user_can( $user, 'edit_theme_options' ) || ! user_can( $user, 'publish_pages' ) ) {
		return new WP_Error( 'msw_user', 'The person who made this key may no longer change the website.', array( 'status' => 403 ) );
	}
	wp_set_current_user( $user );
	return true;
}

/** One-hour address for sending photos, so that the key itself is never typed into a command. */
function msw_upload_link() {
	$id = wp_generate_password( 40, false );
	set_transient( 'msw_up_' . md5( $id ), get_current_user_id(), HOUR_IN_SECONDS );
	return add_query_arg( 'ticket', $id, rest_url( 'menuswift/v1/photo' ) );
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'menuswift/v1', '/mcp', array(
		array(
			'methods'             => 'POST',
			'permission_callback' => 'msw_ai_allowed',
			'callback'            => function ( $request ) {
				require_once MSW_DIR . '/inc/ai-tools.php';
				return msw_mcp( $request );
			},
		),
		array(
			'methods'             => 'GET, DELETE',
			'permission_callback' => 'msw_ai_allowed',
			'callback'            => function () {
				return new WP_REST_Response( null, 405, array( 'Allow' => 'POST' ) ); // No event stream and no sessions: every call stands alone.
			},
		),
	) );
	register_rest_route( 'menuswift/v1', '/photo', array(
		'methods'             => 'POST',
		'permission_callback' => function ( $request ) {
			$user = get_option( 'msw_ai' ) ? get_transient( 'msw_up_' . md5( (string) $request->get_param( 'ticket' ) ) ) : 0;
			return $user ? msw_ai_login( (int) $user ) : new WP_Error( 'msw_ticket', 'This upload address has expired. Call get_upload_address again.', array( 'status' => 401 ) );
		},
		'callback'            => function ( $request ) {
			require_once MSW_DIR . '/inc/ai-tools.php';
			return msw_ai_receive_photos( $request );
		},
	) );
} );
