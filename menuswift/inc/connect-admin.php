<?php
/** Menu Website → Connect AI: turn the connection on, look at waiting pages, put them live. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', function () {
	$n = count( msw_waiting() );
	add_submenu_page( 'msw-start', 'Connect AI', 'Connect AI' . ( $n ? ' <span class="awaiting-mod">' . $n . '</span>' : '' ), 'edit_theme_options', 'msw-ai', 'msw_page_ai' );
}, 11 );

function msw_ai_button( $do, $text, $id = 0, $class = 'button' ) {
	return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="msw-inline"><input type="hidden" name="action" value="msw_ai"><input type="hidden" name="do" value="' . esc_attr( $do ) . '"><input type="hidden" name="id" value="' . (int) $id . '">' . wp_nonce_field( 'msw_ai', '_wpnonce', true, false ) . '<button class="' . esc_attr( $class ) . '">' . esc_html( $text ) . '</button></form>';
}

/** The message the owner copies into the AI app. */
function msw_ai_message( $key ) {
	$name = 'menuswift-' . trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ), '-' );
	$url  = rest_url( 'menuswift/v1/mcp' );
	return 'Please help me with my restaurant menu website ' . home_url( '/' ) . "\n\n"
		. "1. Connect to it with this command:\n"
		. 'claude mcp add --transport http ' . $name . ' "' . $url . '" --header "X-MenuSwift-Key: ' . $key . "\"\n\n"
		. "2. Call the tool start_here and follow its rules. If the new tools do not show up in this chat, send the same MCP requests (JSON-RPC, POST) to that address yourself, with that header.\n\n"
		. "3. Work only with these tools. Do not write theme files, plugins or custom code. I have no technical knowledge and must be able to edit everything in WordPress myself. The key is like a password: do not save it in any file and do not repeat it.\n\n"
		. 'What I want: ';
}

function msw_page_ai() {
	require_once MSW_DIR . '/inc/ai-blocks.php';
	$on   = get_option( 'msw_ai' );
	$key  = get_transient( 'msw_ai_new_' . get_current_user_id() );
	$msgs = array( 'live' => 'The page is live.', 'all' => 'All pages are live.', 'gone' => 'Moved to the trash.', 'look' => 'The earlier look is back.', 'off' => 'The connection is off. The old key no longer works.' );
	$m    = sanitize_key( $_GET['m'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification
	// phpcs:disable WordPress.Security.EscapeOutput -- msw_ai_button() escapes its own output.
	echo '<div class="wrap msw-admin"><h1>Connect AI</h1>';
	if ( isset( $msgs[ $m ] ) ) {
		echo '<div class="notice notice-success"><p>' . esc_html( $msgs[ $m ] ) . '</p></div>';
	}
	echo '<p>Let an AI helper such as Claude build and update this website for you. It uses the same forms and blocks as you, so you can change everything yourself afterwards.</p>';

	$wait = msw_waiting();
	if ( $wait ) {
		echo '<div class="msw-box"><h2>Pages waiting for you</h2><p>Visitors cannot see these yet. Look at them first.</p><table class="widefat striped"><tbody>';
		foreach ( $wait as $p ) {
			$old   = absint( get_post_meta( $p->ID, '_msw_for', true ) );
			$role  = get_post_meta( $p->ID, '_msw_role', true );
			$about = $old ? 'New version of a page that is live' : 'New page';
			$about .= 'homepage' === $role ? ', becomes your homepage' : ( 'full_menu' === $role ? ', becomes your full menu page' : '' );
			echo '<tr><td><strong>' . esc_html( $p->post_title ) . '</strong><br>' . esc_html( $about );
			if ( $old && get_post_field( 'post_modified_gmt', $old ) !== get_post_meta( $p->ID, '_msw_base', true ) ) {
				echo '<br><span class="msw-warn">You changed the live page after this version was made. Putting it live replaces your change.</span>';
			}
			echo '</td><td class="msw-acts"><a class="button" target="_blank" href="' . esc_url( msw_preview_link( $p->ID ) ) . '">Look</a> <a class="button" href="' . esc_url( get_edit_post_link( $p->ID ) ) . '">Edit</a> ' . msw_ai_button( 'live', 'Put live', $p->ID, 'button button-primary' ) . ' ' . msw_ai_button( 'trash', 'Throw away', $p->ID, 'button-link' ) . '</td></tr>';
		}
		echo '</tbody></table>' . ( count( $wait ) > 1 ? '<p>' . msw_ai_button( 'live_all', 'Put all live' ) . '</p>' : '' ) . '</div>';
	}

	if ( ! msw_ai_safe_address() ) {
		echo '<div class="msw-box"><h2>First: a secure address</h2><p>This website does not use https:// yet. Turn on SSL at your hosting company, then come back.</p></div>';
	} elseif ( ! is_array( $on ) ) {
		echo '<div class="msw-box"><h2>Turn on the connection</h2><p>You get a message to copy into your AI app. It contains a key for this website.</p><ul class="msw-list"><li><strong>The AI can:</strong> add and change dishes, prices, photos, categories, design, links and site settings. These change at once.</li><li><strong>Pages wait for you.</strong> New and changed pages go live only when you press Put live here.</li><li><strong>The AI cannot:</strong> add custom code, install plugins, change users, or delete anything for good.</li></ul><p>' . msw_ai_button( 'on', 'Turn on', 0, 'button button-primary' ) . '</p></div>';
	} else {
		echo '<div class="msw-box"><h2>Connection is on</h2>';
		if ( $key ) {
			echo '<ol class="msw-list"><li>Open <strong>Claude Code</strong> on your computer.</li><li>Press Copy and paste the message there.</li><li>Write what you want at the end, for example: <em>Build my menu website from the design in my Downloads folder.</em></li></ol><textarea id="msw-msg" class="large-text code" rows="12" readonly>' . esc_textarea( msw_ai_message( $key ) ) . '</textarea><p><button type="button" class="button button-primary" data-copy="#msw-msg">Copy</button> <span class="description">The key is like a password. Give it only to your own AI app. It is shown for one hour.</span></p><details><summary>For other AI apps</summary><p>Any app that can add an MCP server by address with its own header works.<br>Address: <code>' . esc_html( rest_url( 'menuswift/v1/mcp' ) ) . '</code><br>Header: <code>X-MenuSwift-Key</code></p></details>';
		} else {
			echo '<p>The key is not shown again. Lost it, or want to connect another computer? Make a new one. The old key then stops working.</p>';
		}
		$seen = (int) get_option( 'msw_ai_seen' );
		echo '<p>' . esc_html( $seen > $on['time'] ? 'Last used: ' . human_time_diff( $seen ) . ' ago' : 'Not used yet' ) . '</p><p>' . msw_ai_button( 'on', 'Make a new key' ) . ' ' . msw_ai_button( 'off', 'Turn off' ) . '</p></div>';
	}

	$hard = array();
	foreach ( get_posts( array( 'post_type' => array( 'page', 'post' ), 'post_status' => array( 'publish', 'draft' ), 'posts_per_page' => 100 ) ) as $p ) {
		$bad = MSW_AI_Blocks::check( $p->post_content )[0];
		if ( $bad ) {
			$hard[] = array( $p, $bad );
		}
	}
	if ( $hard ) {
		echo '<div class="msw-box"><h2>Pages that are hard to edit</h2><p>They contain custom code or prices typed into text. You can ask your AI helper to rebuild them with normal blocks.</p><ul class="msw-list">';
		foreach ( $hard as $h ) {
			echo '<li><a href="' . esc_url( get_edit_post_link( $h[0]->ID ) ) . '"><strong>' . esc_html( $h[0]->post_title ) . '</strong></a><br>' . esc_html( implode( ' ', array_slice( $h[1], 0, 3 ) ) ) . '</li>';
		}
		echo '</ul></div>';
	}

	$log  = (array) get_option( 'msw_ai_log', array() );
	$look = get_option( 'msw_ai_look' );
	if ( $log ) {
		echo '<div class="msw-box"><h2>What the AI changed</h2><ul class="msw-list">';
		foreach ( $log as $x ) {
			echo '<li>' . esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $x[0] ) . ': ' . $x[1] ) . '</li>';
		}
		echo '</ul>' . ( is_array( $look ) ? '<p>' . msw_ai_button( 'look', 'Go back to the look before ' . wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $look['time'] ) ) . '</p>' : '' ) . '</div>';
	}
	echo '</div>';
	// phpcs:enable
}

add_action( 'admin_post_msw_ai', function () {
	check_admin_referer( 'msw_ai' );
	if ( ! current_user_can( 'edit_theme_options' ) || ! current_user_can( 'publish_pages' ) ) {
		wp_die( 'Not allowed.' );
	}
	$do = sanitize_key( $_POST['do'] ?? '' );
	$id = absint( $_POST['id'] ?? 0 );
	$m  = '';
	if ( 'on' === $do && msw_ai_safe_address() ) {
		$key = 'msw_' . wp_generate_password( 40, false );
		update_option( 'msw_ai', array( 'hash' => hash( 'sha256', $key ), 'user' => get_current_user_id(), 'time' => time() ), false );
		set_transient( 'msw_ai_new_' . get_current_user_id(), $key, HOUR_IN_SECONDS );
	} elseif ( 'off' === $do ) {
		delete_option( 'msw_ai' );
		delete_transient( 'msw_ai_new_' . get_current_user_id() );
		$m = 'off';
	} elseif ( 'live' === $do && current_user_can( 'edit_post', $id ) ) {
		$m = msw_put_live( $id ) ? 'live' : '';
	} elseif ( 'live_all' === $do ) {
		foreach ( msw_waiting() as $p ) {
			current_user_can( 'edit_post', $p->ID ) && msw_put_live( $p->ID );
		}
		$m = 'all';
	} elseif ( 'trash' === $do && get_post_meta( $id, '_msw_wait', true ) && current_user_can( 'delete_post', $id ) ) {
		wp_trash_post( $id );
		$m = 'gone';
	} elseif ( 'look' === $do ) {
		$old = get_option( 'msw_ai_look' );
		if ( is_array( $old ) ) {
			$mods = array_diff_key( (array) get_theme_mod( 'msw', array() ), array_flip( array_merge( array( 'design' ), msw_design_keys() ) ) );
			set_theme_mod( 'msw', $old['look'] + $mods );
			delete_option( 'msw_ai_look' );
			do_action( 'litespeed_purge_all' );
			$m = 'look';
		}
	}
	wp_safe_redirect( admin_url( 'admin.php?page=msw-ai' . ( $m ? '&m=' . $m : '' ) ) );
	exit;
} );
