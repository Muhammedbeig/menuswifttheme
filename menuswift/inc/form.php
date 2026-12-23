<?php
/** Contact form: the block, saving, the email to the owner and the Messages screen. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', function () {
	register_post_type( 'msw_message', array(
		'labels'          => array( 'name' => 'Messages', 'singular_name' => 'Message', 'edit_item' => 'Message', 'search_items' => 'Search messages', 'not_found' => 'No messages yet.', 'not_found_in_trash' => 'No messages in the Trash.' ),
		'public'          => false,
		'show_ui'         => true,
		'show_in_rest'    => false,
		'menu_icon'       => 'dashicons-email',
		'menu_position'   => 26,
		'supports'        => false,
		'capability_type' => 'page', // Editors and administrators only.
		'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
		'map_meta_cap'    => true,
		'can_export'      => false,
		'delete_with_user' => false,
	) );
} );

function msw_block_form( $a ) {
	$n   = wp_unique_id( 'msw-form-' );
	$top = '<div ' . msw_wrap( $a, 'msw-form' ) . '>';
	if ( isset( $_GET['msw_sent'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return $top . '<p class="msw-form-ok" id="msw-sent" role="status">' . msw_icon( 'check' ) . '<span>' . esc_html( $a['done'] ? $a['done'] : msw_word( 'form_done' ) ) . '</span></p></div>';
	}
	$field = function ( $key, $word, $input, $extra = '' ) use ( $n ) {
		return '<p' . $extra . '><label for="' . $n . $key . '">' . esc_html( msw_word( $word ) ) . '</label>' . sprintf( $input, 'id="' . $n . $key . '" name="msw_' . $key . '"' ) . '</p>';
	};
	$out    = $top . '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="msw_form"><input type="hidden" name="msw_page" value="' . (int) get_the_ID() . '">';
	$out   .= $field( 'name', 'form_name', '<input %s type="text" maxlength="100" autocomplete="name" required>' );
	$out   .= $field( 'email', 'form_email', '<input %s type="email" maxlength="200" autocomplete="email" required>' );
	$topics = array_filter( array_map( 'trim', explode( ',', $a['topics'] ) ) );
	if ( $topics ) {
		$options = '';
		foreach ( $topics as $t ) {
			$options .= '<option>' . esc_html( str_replace( '%', '%%', $t ) ) . '</option>';
		}
		$out .= $field( 'topic', 'form_topic', '<select %s>' . $options . '</select>', ' class="msw-form-wide"' );
	}
	$out .= $field( 'text', 'form_message', '<textarea %s rows="6" maxlength="5000" required></textarea>', ' class="msw-form-wide"' );
	// Visitors do not see this field. Programs that fill in every field do.
	$out .= '<p class="msw-form-trap" aria-hidden="true"><label>Website<input type="text" name="msw_website" tabindex="-1" autocomplete="off"></label></p>';
	return $out . '<p class="msw-form-wide"><button class="msw-btn" type="submit">' . esc_html( $a['button'] ? $a['button'] : msw_word( 'form_send' ) ) . '</button></p></form></div>';
}

/**
 * A visitor pressed Send. There is no nonce on purpose: pages come from a cache for days, so it would be too old,
 * and a visitor without a login has nothing that a nonce could protect. Hidden field and hourly limits stop floods.
 */
function msw_form_receive() {
	$in = function ( $key, $max ) {
		$v = $_POST[ 'msw_' . $key ] ?? ''; // phpcs:ignore WordPress.Security
		return is_string( $v ) ? mb_substr( trim( 'text' === $key ? sanitize_textarea_field( wp_unslash( $v ) ) : sanitize_text_field( wp_unslash( $v ) ) ), 0, $max ) : '';
	};
	$stop = function ( $code ) {
		wp_die( esc_html( msw_word( 'form_error' ) ), '', array( 'response' => (int) $code, 'back_link' => true ) );
	};
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
		$stop( 405 );
	}
	$page = get_post( (int) $in( 'page', 20 ) );
	$page = $page && 'publish' === $page->post_status && is_post_type_viewable( $page->post_type ) ? $page : null;
	$back = add_query_arg( 'msw_sent', 1, $page ? get_permalink( $page ) : home_url( '/' ) ) . '#msw-sent';
	if ( '' !== $in( 'website', 200 ) ) {
		wp_safe_redirect( $back, 303 );
		exit;
	}
	$name  = $in( 'name', 100 );
	$email = sanitize_email( $in( 'email', 200 ) );
	$topic = $in( 'topic', 100 );
	$text  = $in( 'text', 5000 );
	if ( ! $name || ! is_email( $email ) || ! $text ) {
		$stop( 400 );
	}
	// At most 5 messages an hour from one visitor and 60 in total. The address is only kept as a code, for one hour.
	$limits = array( 'msw_form_' . substr( wp_hash( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) ), 0, 20 ) => 5, 'msw_form_all' => 60 );
	foreach ( $limits as $key => $max ) {
		if ( (int) get_transient( $key ) >= $max ) {
			$stop( 429 );
		}
	}
	foreach ( $limits as $key => $max ) {
		set_transient( $key, (int) get_transient( $key ) + 1, HOUR_IN_SECONDS );
	}
	$id = wp_insert_post( wp_slash( array(
		'post_type'    => 'msw_message',
		'post_status'  => 'publish',
		'post_title'   => $name . ( $topic ? ': ' . $topic : '' ),
		'post_content' => $text,
		'meta_input'   => array( '_msw_message' => array( 'name' => $name, 'email' => $email, 'topic' => $topic, 'page' => $page ? $page->ID : 0 ) ),
	) ) );
	if ( ! $id ) {
		$stop( 500 );
	}
	$to   = is_email( msw_opt( 'form_to' ) ) ? msw_opt( 'form_to' ) : get_option( 'admin_email' );
	$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	$body = $name . "\n" . $email . "\n" . ( $topic ? $topic . "\n" : '' ) . "\n" . $text . "\n\n--\n" . ( $page ? get_permalink( $page ) : home_url( '/' ) );
	$sent = wp_mail( $to, '[' . $site . '] ' . ( $topic ? $topic : 'Message' ) . ' (' . $name . ')', $body, array( 'Reply-To: ' . $email ) );
	update_post_meta( $id, '_msw_mailed', $sent ? 1 : 0 );
	wp_safe_redirect( $back, 303 );
	exit;
}
add_action( 'admin_post_nopriv_msw_form', 'msw_form_receive' );
add_action( 'admin_post_msw_form', 'msw_form_receive' );

/* ---------- Messages in the admin ---------- */

function msw_message( $id ) {
	return array_merge( array( 'name' => '', 'email' => '', 'topic' => '', 'page' => 0 ), (array) get_post_meta( $id, '_msw_message', true ) );
}

add_filter( 'manage_msw_message_posts_columns', function () {
	return array( 'cb' => '<input type="checkbox">', 'title' => 'From', 'msw_email' => 'Email', 'msw_text' => 'Message', 'date' => 'Date' );
} );

add_action( 'manage_msw_message_posts_custom_column', function ( $col, $id ) {
	if ( 'msw_email' === $col ) {
		$m = msw_message( $id );
		echo '<a href="' . esc_url( 'mailto:' . $m['email'] ) . '">' . esc_html( $m['email'] ) . '</a>';
	} elseif ( 'msw_text' === $col ) {
		echo esc_html( wp_trim_words( get_post_field( 'post_content', $id ), 20 ) );
	}
}, 10, 2 );

add_filter( 'post_row_actions', function ( $links, $post ) {
	if ( 'msw_message' === $post->post_type ) {
		unset( $links['inline hide-if-no-js'] );
		if ( isset( $links['edit'] ) ) {
			$links['edit'] = '<a href="' . esc_url( get_edit_post_link( $post->ID ) ) . '">Read</a>';
		}
	}
	return $links;
}, 10, 2 );

add_action( 'add_meta_boxes_msw_message', function () {
	remove_meta_box( 'submitdiv', 'msw_message', 'side' );
	remove_meta_box( 'slugdiv', 'msw_message', 'normal' );
	add_meta_box( 'msw-message', 'Message', function ( $post ) {
		$m = msw_message( $post->ID );
		echo '<p><strong>' . esc_html( $m['name'] ) . '</strong> &lt;' . esc_html( $m['email'] ) . '&gt;<br>' . esc_html( get_the_date( '', $post ) . ' ' . get_the_time( '', $post ) ) . ( $m['topic'] ? '<br>' . esc_html( $m['topic'] ) : '' ) . ( $m['page'] ? '<br>Sent from: ' . esc_html( get_the_title( $m['page'] ) ) : '' ) . '</p>';
		echo '<div style="font-size:15px;line-height:1.6;white-space:pre-wrap">' . esc_html( $post->post_content ) . '</div>';
		if ( ! get_post_meta( $post->ID, '_msw_mailed', true ) ) {
			echo '<p><em>This website could not send this message by email. It is only stored here.</em></p>';
		}
		echo '<p><a class="button button-primary" href="' . esc_url( 'mailto:' . $m['email'] . '?subject=' . rawurlencode( 'Re: ' . ( $m['topic'] ? $m['topic'] : get_bloginfo( 'name' ) ) ) ) . '">Reply by email</a> <a class="button" href="' . esc_url( get_delete_post_link( $post->ID ) ) . '">Move to Trash</a></p>';
	}, 'msw_message', 'normal', 'high' );
} );
