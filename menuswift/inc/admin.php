<?php
/** Admin screens: start page, price list, import, designs. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', function () {
	add_menu_page( 'Menu Website', 'Menu Website', 'edit_theme_options', 'msw-start', 'msw_page_start', 'dashicons-store', 3 );
	add_submenu_page( 'msw-start', 'Start here', 'Start here', 'edit_theme_options', 'msw-start', 'msw_page_start' );
	add_submenu_page( 'msw-start', 'Designs', 'Designs', 'edit_theme_options', 'msw-designs', 'msw_page_designs' );
	add_submenu_page( 'edit.php?post_type=menu_item', 'Quick price list', 'Quick price list', 'edit_others_posts', 'msw-prices', 'msw_page_prices' );
	add_submenu_page( 'edit.php?post_type=menu_item', 'Import items', 'Import and export', 'edit_others_posts', 'msw-import', 'msw_page_import' );
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	$screen = get_current_screen();
	if ( false === strpos( $hook, 'msw-' ) && ( ! $screen || ( 'menu_item' !== $screen->post_type && 'menu_section' !== $screen->taxonomy ) ) ) {
		return;
	}
	if ( $screen && 'menu_section' === $screen->taxonomy ) {
		wp_enqueue_media();
	}
	wp_enqueue_style( 'msw-admin', MSW_URL . '/assets/admin.css', array(), MSW_VERSION );
	wp_enqueue_script( 'msw-admin', MSW_URL . '/assets/admin.js', array(), MSW_VERSION, true );
	wp_localize_script( 'msw-admin', 'mswAdmin', array( 'nonce' => wp_create_nonce( 'msw_admin' ) ) );
} );

/** After switching the theme on, show the way. */
add_action( 'admin_notices', function () {
	$screen = get_current_screen();
	if ( $screen && in_array( $screen->id, array( 'themes', 'dashboard' ), true ) && current_user_can( 'edit_theme_options' ) && ! get_option( 'msw_starter_done' ) && ! wp_count_posts( 'menu_item' )->publish ) {
		echo '<div class="notice notice-info"><p><strong>MenuSwift is ready.</strong> <a href="' . esc_url( admin_url( 'admin.php?page=msw-start' ) ) . '">Start here</a> to set up your menu website.</p></div>';
	}
} );

function msw_page_start() {
	$link = function ( $url, $text ) {
		return '<a class="button" href="' . esc_url( admin_url( $url ) ) . '">' . esc_html( $text ) . '</a>';
	};
	echo '<div class="wrap msw-admin"><h1>Your menu website</h1>';
	if ( isset( $_GET['done'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		echo '<div class="notice notice-success"><p>The example website is ready. <a href="' . esc_url( home_url( '/' ) ) . '">Look at it</a>, then replace the examples with your own menu.</p></div>';
	}
	if ( ! get_option( 'msw_starter_done' ) ) {
		echo '<div class="msw-box"><h2>New website? Start with an example</h2><p>Adds example menu items with photos, a homepage, a full menu page and an about page. Your existing pages are not changed.</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="msw_starter">';
		wp_nonce_field( 'msw_starter' );
		echo '<p><label>Homepage layout <select name="home"><option value="home-photo">Big photo with search</option><option value="home-simple">Simple box with menu first</option><option value="home-center">Centered with category tiles</option></select></label></p><p><label><input type="checkbox" name="front" value="1" checked> Show it as my homepage</label></p><p><button class="button button-primary">Create example website</button></p></form></div>';
	}
	$steps = array(
		array( '1. Choose a design', 'Pick a look. Then change colours, fonts, header and footer if you like. You see every change at once.', $link( 'customize.php?autofocus[section]=msw_design', 'Choose design' ) ),
		array( '2. Add your menu', 'Add each dish with its price and photo, or import many dishes from a spreadsheet.', $link( 'edit.php?post_type=menu_item', 'Menu items' ) . ' ' . $link( 'edit.php?post_type=menu_item&page=msw-import', 'Import' ) ),
		array( '3. Edit your pages', 'Click any text to change it. Press + to add a Menu, Questions, Search or other block.', $link( 'edit.php?post_type=page', 'Pages' ) ),
		array( '4. Logo and links', 'Add your logo and choose the links at the top and bottom.', $link( 'customize.php?autofocus[section]=title_tagline', 'Logo' ) . ' ' . $link( 'nav-menus.php', 'Links' ) ),
		array( '5. Ads', 'Paste your ad codes once and choose where they appear.', $link( 'customize.php?autofocus[section]=msw_ads', 'Ads' ) ),
		array( 'Later: change prices', 'All prices in one list. Change them and press Save. Every page updates by itself.', $link( 'edit.php?post_type=menu_item&page=msw-prices', 'Quick price list' ) ),
		array( 'Or let an AI help', 'Connect Claude and tell it what you want. New pages wait for your OK.', $link( 'admin.php?page=msw-ai', 'Connect AI' ) ),
	);
	echo '<div class="msw-steps">';
	foreach ( $steps as $s ) {
		echo '<div><h2>' . esc_html( $s[0] ) . '</h2><p>' . esc_html( $s[1] ) . '</p><p>' . $s[2] . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in $link.
	}
	echo '</div></div>';
}

/* ---------- Price list ---------- */

function msw_page_prices() {
	$items = msw_items();
	echo '<div class="wrap msw-admin"><h1>Quick price list</h1><p>Change prices here and press Save. All pages show the new prices.</p><p><input type="search" id="msw-find" placeholder="Find an item" aria-label="Find an item"></p><table class="widefat striped msw-prices"><thead><tr><th>Item</th><th>Category</th><th style="width:110px">Price</th><th style="width:110px">Calories</th><th style="width:150px">Badge</th><th>Sizes and combos</th></tr></thead><tbody>';
	foreach ( $items as $i ) {
		$d = $i['d'];
		echo '<tr data-id="' . (int) $i['id'] . '" data-name="' . esc_attr( mb_strtolower( $i['name'] ) ) . '"><td><a href="' . esc_url( get_edit_post_link( $i['id'] ) ) . '"><strong>' . esc_html( $i['name'] ) . '</strong></a></td><td>' . esc_html( $i['section'] ? $i['section']->name : '' ) . '</td>';
		foreach ( array( 'price' => 'Price', 'cal' => 'Calories', 'badge' => 'Badge' ) as $k => $l ) {
			echo '<td><input type="text" data-k="' . esc_attr( $k ) . '" value="' . esc_attr( $d[ $k ] ) . '" aria-label="' . esc_attr( $l . ' ' . $i['name'] ) . '"></td>';
		}
		echo '<td>';
		foreach ( $d['sizes'] as $z ) {
			echo '<label class="msw-z">' . esc_html( $z['label'] ) . '<input type="text" data-z value="' . esc_attr( $z['price'] ) . '"></label>';
		}
		echo '</td></tr>';
	}
	echo '</tbody></table><p class="msw-savebar"><button class="button button-primary button-large" id="msw-save" disabled>Save prices</button><span id="msw-status" role="status"></span></p></div>';
}

/** Rows sent by the admin screens. */
function msw_ajax_rows() {
	check_ajax_referer( 'msw_admin', 'nonce' );
	if ( ! current_user_can( 'edit_others_posts' ) ) {
		wp_send_json_error( 'You are not allowed to change menu items.' );
	}
	$rows = json_decode( wp_unslash( $_POST['rows'] ?? '' ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- cleaned per field.
	if ( ! is_array( $rows ) ) {
		wp_send_json_error( 'The list could not be read.' );
	}
	return $rows;
}

add_action( 'wp_ajax_msw_prices', function () {
	foreach ( msw_ajax_rows() as $r ) {
		$id = absint( $r['id'] ?? 0 );
		if ( 'menu_item' !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) {
			continue;
		}
		$d = msw_item_data( $id );
		foreach ( array( 'price', 'cal', 'badge' ) as $k ) {
			$d[ $k ] = $r[ $k ] ?? $d[ $k ];
		}
		foreach ( $d['sizes'] as $n => $z ) {
			$d['sizes'][ $n ]['price'] = $r['sizes'][ $n ] ?? $z['price'];
		}
		update_post_meta( $id, '_msw_item', wp_slash( msw_clean_item( $d ) ) );
	}
	do_action( 'msw_items_changed' );
	wp_send_json_success( true );
} );

/* ---------- Import and export ---------- */

function msw_page_import() {
	echo '<div class="wrap msw-admin"><h1>Import and export</h1><div class="msw-box"><h2>Import from a spreadsheet</h2><p>Make a list in Excel or Google Sheets and save it as <strong>CSV</strong>. An item with the same name in the same category is updated, not doubled. Empty cells leave the old value.</p><form id="msw-import"><p><input type="file" accept=".csv,text/csv" required> <button class="button button-primary">Import</button></p></form><div id="msw-log" role="status"></div><p><a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=msw_export&example=1' ), 'msw_export' ) ) . '">Download the example file</a></p><table class="widefat striped"><tbody>';
	foreach ( array(
		'name'        => 'Name of the dish. This is the only column you need.',
		'category'    => 'Menu category. New ones are created for you.',
		'price'       => 'Only the number, for example 5.99',
		'calories'    => 'For example 590',
		'description' => 'Short text',
		'badge'       => 'For example Popular',
		'note'        => 'Small text at the bottom of the card',
		'sizes'       => 'Small=1.99 | Medium=2.49 | Large=2.99. Calories can follow: Small=1.99=210',
		'nutrition'   => 'Protein=25 g | Fat=30 g',
		'ingredients' => 'Text',
		'allergens'   => 'Text',
		'photo'       => 'File name of a photo in your Media Library, or a web address you have the right to use',
	) as $k => $t ) {
		echo '<tr><td style="width:120px"><code>' . esc_html( $k ) . '</code></td><td>' . esc_html( $t ) . '</td></tr>';
	}
	echo '</tbody></table></div><div class="msw-box"><h2>Export</h2><p>Save all menu items as a spreadsheet, for example as a backup or for another website.</p><p><a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=msw_export' ), 'msw_export' ) ) . '">Download my menu</a></p></div></div>';
}

/** "Small=1.99 | Large=2.99" to rows. */
function msw_parse_list( $text, $keys ) {
	$out = array();
	foreach ( array_filter( array_map( 'trim', explode( '|', (string) $text ) ) ) as $part ) {
		$bits  = array_map( 'trim', explode( '=', $part ) );
		$out[] = array_combine( $keys, array_slice( array_pad( $bits, count( $keys ), '' ), 0, count( $keys ) ) );
	}
	return $out;
}

/** Add or update one item. Returns a note when something could not be done. */
function msw_import_row( $r, $order ) {
	$name = sanitize_text_field( (string) ( $r['name'] ?? '' ) );
	if ( '' === $name ) {
		return 'A row without a name was skipped.';
	}
	$term = 0;
	$cat  = sanitize_text_field( (string) ( $r['category'] ?? '' ) );
	if ( $cat ) {
		$found = term_exists( $cat, 'menu_section' );
		if ( ! $found ) {
			$found = wp_insert_term( $cat, 'menu_section' );
			if ( ! is_wp_error( $found ) ) {
				update_term_meta( (int) $found['term_id'], 'msw_order', count( msw_sections() ) );
			}
		}
		$term = is_wp_error( $found ) ? 0 : (int) $found['term_id'];
	}
	$q = array( 'post_type' => 'menu_item', 'title' => $name, 'post_status' => 'any', 'posts_per_page' => 1, 'fields' => 'ids' );
	if ( $term ) {
		$q['tax_query'] = array( array( 'taxonomy' => 'menu_section', 'terms' => $term ) );
	}
	$old = get_posts( $q );
	$id  = $old ? $old[0] : wp_insert_post( wp_slash( array( 'post_type' => 'menu_item', 'post_status' => 'publish', 'post_title' => $name, 'menu_order' => $order ) ) );
	if ( ! $id || is_wp_error( $id ) ) {
		return $name . ': could not be saved.';
	}
	if ( $term ) {
		wp_set_object_terms( $id, $term, 'menu_section' );
	}
	$d = msw_item_data( $id );
	foreach ( array( 'price' => 'price', 'cal' => 'calories', 'desc' => 'description', 'badge' => 'badge', 'note' => 'note', 'ingredients' => 'ingredients', 'allergens' => 'allergens' ) as $k => $col ) {
		if ( '' !== (string) ( $r[ $col ] ?? '' ) ) {
			$d[ $k ] = $r[ $col ];
		}
	}
	// "5.99" and "$5.99" both work: the site adds its own sign.
	$strip = function ( $p ) {
		return trim( str_replace( msw_opt( 'currency' ), '', (string) $p ) );
	};
	$d['price'] = $strip( $d['price'] );
	if ( ! empty( $r['sizes'] ) ) {
		$d['sizes'] = msw_parse_list( $strip( $r['sizes'] ), array( 'label', 'price', 'cal' ) );
	}
	if ( ! empty( $r['nutrition'] ) ) {
		$d['nutrition'] = msw_parse_list( $r['nutrition'], array( 'label', 'value' ) );
	}
	update_post_meta( $id, '_msw_item', wp_slash( msw_clean_item( $d ) ) );
	$photo = trim( (string) ( $r['photo'] ?? '' ) );
	if ( $photo ) {
		$pic = msw_import_photo( $photo, $id, $name );
		if ( ! $pic ) {
			return $name . ': saved, but the photo "' . $photo . '" was not found.';
		}
		set_post_thumbnail( $id, $pic );
	}
	return '';
}

/** Photo already on the site (by file name), or fetched once from a web address. */
function msw_import_photo( $photo, $id, $name ) {
	global $wpdb;
	$file  = sanitize_file_name( basename( (string) wp_parse_url( $photo, PHP_URL_PATH ) ) );
	$found = $file ? $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND ( meta_value = %s OR meta_value LIKE %s ) LIMIT 1", $file, '%/' . $wpdb->esc_like( $file ) ) ) : 0;
	if ( $found ) {
		return (int) $found;
	}
	if ( ! preg_match( '#^https?://#i', $photo ) || ! wp_http_validate_url( $photo ) || ! current_user_can( 'upload_files' ) ) {
		return 0;
	}
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$new = media_sideload_image( $photo, $id, $name, 'id' );
	return is_wp_error( $new ) ? 0 : (int) $new;
}

add_action( 'wp_ajax_msw_import', function () {
	$rows  = msw_ajax_rows();
	$start = absint( $_POST['start'] ?? 0 );
	$notes = array();
	$done  = 0;
	$read  = 0;
	$stop  = microtime( true ) + 8;
	foreach ( $rows as $n => $r ) {
		if ( $read && microtime( true ) > $stop ) {
			break;
		}
		$read++;
		$note = is_array( $r ) ? msw_import_row( $r, $start + $n + 1 ) : '';
		if ( $note ) {
			$notes[] = $note;
		}
		$done += false === strpos( $note, 'skipped' ) && false === strpos( $note, 'could not be saved' ) ? 1 : 0;
	}
	do_action( 'msw_items_changed' );
	wp_send_json_success( array( 'done' => $done, 'read' => $read, 'notes' => $notes ) );
} );

add_action( 'admin_post_msw_export', function () {
	check_admin_referer( 'msw_export' );
	if ( ! current_user_can( 'edit_others_posts' ) ) {
		wp_die( 'Not allowed.' );
	}
	$example = ! empty( $_GET['example'] );
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=' . ( $example ? 'menu-example.csv' : 'menu-' . wp_date( 'Y-m-d' ) . '.csv' ) );
	$out = fopen( 'php://output', 'w' );
	fwrite( $out, "\xEF\xBB\xBF" ); // Excel then shows accents correctly.
	fputcsv( $out, array( 'name', 'category', 'price', 'calories', 'description', 'badge', 'note', 'sizes', 'nutrition', 'ingredients', 'allergens', 'photo' ), ',', '"', '' );
	if ( $example ) {
		fputcsv( $out, array( 'Double Cheeseburger', 'Burgers', '7.27', '1040', 'Two beef patties with cheese, lettuce and tomato.', 'Popular', 'Best seller', 'Burger only=7.27 | Combo=11.49', 'Protein=48 g | Fat=62 g', 'Beef, cheese, bun', 'Milk, wheat', '' ), ',', '"', '' );
		fputcsv( $out, array( 'Cherry Limeade', 'Drinks', '3.10', '240', 'Lime and cherry over ice.', '', '', 'Small=2.49 | Medium=3.10 | Large=3.69', '', '', '', '' ), ',', '"', '' );
	} else {
		$safe = function ( $v ) { // A cell must never start a spreadsheet formula.
			return preg_match( '/^[=+\-@\t]/', (string) $v ) ? "'" . $v : $v;
		};
		foreach ( msw_items() as $i ) {
			$d    = $i['d'];
			$join = function ( $rows ) {
				return implode( ' | ', array_map( function ( $x ) {
					return rtrim( implode( '=', $x ), '=' );
				}, $rows ) );
			};
			$pic  = get_post_thumbnail_id( $i['id'] );
			fputcsv( $out, array_map( $safe, array( $i['name'], $i['section'] ? $i['section']->name : '', $d['price'], $d['cal'], $d['desc'], $d['badge'], $d['note'], $join( $d['sizes'] ), $join( $d['nutrition'] ), $d['ingredients'], $d['allergens'], $pic ? wp_get_attachment_url( $pic ) : '' ) ), ',', '"', '' );
		}
	}
	exit;
} );

/* ---------- Designs ---------- */

function msw_page_designs() {
	$own = (array) get_option( 'msw_designs', array() );
	echo '<div class="wrap msw-admin"><h1>Designs</h1>';
	$msgs = array( 'saved' => 'Design added. Pick it under Customize.', 'bad' => 'This file is not a MenuSwift design.', 'gone' => 'Design removed.' );
	$m    = sanitize_key( $_GET['m'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( isset( $msgs[ $m ] ) ) {
		echo '<div class="notice notice-' . ( 'bad' === $m ? 'error' : 'success' ) . '"><p>' . esc_html( $msgs[ $m ] ) . ' <a href="' . esc_url( admin_url( 'customize.php?autofocus[section]=msw_design' ) ) . '">Open Customize</a></p></div>';
	}
	$form = function ( $do, $inner ) {
		echo '<form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="msw_design"><input type="hidden" name="do" value="' . esc_attr( $do ) . '">';
		wp_nonce_field( 'msw_design' );
		echo $inner . '</form>'; // phpcs:ignore WordPress.Security.EscapeOutput -- fixed markup.
	};
	echo '<div class="msw-box"><h2>Copy the look of this website</h2><p>Saves the current colours, fonts and shapes as a small file. Add that file on another website to give it the same look.</p>';
	$form( 'export', '<p><label>Name of the design <input type="text" name="name" required maxlength="40"></label> <button class="button button-primary">Download design file</button></p>' );
	echo '</div><div class="msw-box"><h2>Add a design file</h2>';
	$form( 'import', '<p><input type="file" name="file" accept=".json,application/json" required> <button class="button button-primary">Add design</button></p>' );
	echo '</div>';
	if ( $own ) {
		echo '<div class="msw-box"><h2>Designs added on this website</h2>';
		foreach ( $own as $id => $d ) {
			$form( 'delete', '<p><strong>' . esc_html( $d['name'] ) . '</strong> <input type="hidden" name="id" value="' . esc_attr( $id ) . '"><button class="button-link">Remove</button></p>' );
		}
		echo '</div>';
	}
	echo '</div>';
}

add_action( 'admin_post_msw_design', function () {
	check_admin_referer( 'msw_design' );
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( 'Not allowed.' );
	}
	$do  = sanitize_key( $_POST['do'] ?? '' );
	$own = (array) get_option( 'msw_designs', array() );
	$m   = 'bad';
	if ( 'export' === $do ) {
		$d = array( 'name' => sanitize_text_field( wp_unslash( $_POST['name'] ?? 'My design' ) ), 'about' => '' );
		foreach ( msw_design_keys() as $k ) {
			$d[ $k ] = (string) msw_opt( $k );
		}
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=' . ( sanitize_title( $d['name'] ) ?: 'design' ) . '.json' );
		echo wp_json_encode( $d, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );
		exit;
	}
	if ( 'import' === $do && ! empty( $_FILES['file']['tmp_name'] ) && is_uploaded_file( $_FILES['file']['tmp_name'] ) && $_FILES['file']['size'] < 100000 ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$d = msw_clean_design( (array) json_decode( (string) file_get_contents( $_FILES['file']['tmp_name'] ), true ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( $d['name'] && count( $d ) > 10 ) {
			$own[ 'own-' . sanitize_title( $d['name'] ) ] = $d;
			update_option( 'msw_designs', $own );
			$m = 'saved';
		}
	}
	if ( 'delete' === $do ) {
		unset( $own[ sanitize_key( $_POST['id'] ?? '' ) ] );
		update_option( 'msw_designs', $own );
		$m = 'gone';
	}
	wp_safe_redirect( admin_url( 'admin.php?page=msw-designs&m=' . $m ) );
	exit;
} );

/* ---------- Example website ---------- */

add_action( 'admin_post_msw_starter', function () {
	check_admin_referer( 'msw_starter' );
	if ( ! current_user_can( 'edit_theme_options' ) || ! current_user_can( 'publish_pages' ) ) {
		wp_die( 'Not allowed.' );
	}
	if ( ! get_option( 'msw_starter_done' ) ) {
		update_option( 'msw_starter_done', time() );
		require_once MSW_DIR . '/inc/starter.php';
		msw_create_starter( sanitize_key( $_POST['home'] ?? '' ), ! empty( $_POST['front'] ) );
	}
	wp_safe_redirect( admin_url( 'admin.php?page=msw-start&done=1' ) );
	exit;
} );