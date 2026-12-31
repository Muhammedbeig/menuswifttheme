<?php
/** What an AI helper can do. Everything it makes uses the same forms, blocks and settings as the owner. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
require_once MSW_DIR . '/inc/admin.php';
require_once MSW_DIR . '/inc/starter.php';
require_once MSW_DIR . '/inc/ai-blocks.php';

/** A message for the AI about what to do differently. */
class MSW_AI_Problem extends Exception {}

function msw_ai_stop( $text ) {
	throw new MSW_AI_Problem( $text );
}

/* ---------- MCP messages ---------- */

function msw_mcp( $request ) {
	$in = json_decode( $request->get_body(), true );
	if ( ! is_array( $in ) ) {
		return new WP_REST_Response( array( 'jsonrpc' => '2.0', 'id' => null, 'error' => array( 'code' => -32700, 'message' => 'Not valid JSON.' ) ), 400 );
	}
	if ( time() - (int) get_option( 'msw_ai_seen' ) > 60 ) {
		update_option( 'msw_ai_seen', time(), false );
	}
	$many = isset( $in[0] );
	$out  = array();
	foreach ( $many ? $in : array( $in ) as $m ) {
		$m = (array) $m;
		if ( ! isset( $m['id'] ) ) {
			continue; // A notice, no answer expected.
		}
		$a     = msw_mcp_answer( (string) ( $m['method'] ?? '' ), (array) ( $m['params'] ?? array() ) );
		$out[] = array( 'jsonrpc' => '2.0', 'id' => $m['id'] ) + $a;
	}
	if ( ! $out ) {
		return new WP_REST_Response( null, 202 );
	}
	return new WP_REST_Response( $many ? $out : $out[0], 200 );
}

function msw_mcp_answer( $method, $p ) {
	switch ( $method ) {
		case 'initialize':
			$known = array( '2025-11-25', '2025-06-18', '2025-03-26', '2024-11-05' );
			$asked = $p['protocolVersion'] ?? '';
			return array( 'result' => array(
				'protocolVersion' => in_array( $asked, $known, true ) ? $asked : $known[1],
				'capabilities'    => array( 'tools' => (object) array(), 'resources' => (object) array() ),
				'serverInfo'      => array( 'name' => 'menuswift', 'title' => 'MenuSwift: ' . get_bloginfo( 'name' ), 'version' => MSW_VERSION ),
				'instructions'    => 'Builds and updates this restaurant menu website. Call start_here first: it has the rules, every block and the state of the site. Work only with these tools. Never write theme files, plugins, custom HTML or CSS: the owner has no technical knowledge and must be able to edit everything in WordPress. New and changed pages wait for the owner under Menu Website → Connect AI.',
			) );
		case 'ping':
			return array( 'result' => (object) array() );
		case 'tools/list':
			$list = array();
			foreach ( msw_ai_tools() as $name => $t ) {
				$list[] = array(
					'name'        => $name,
					'description' => $t[0],
					'inputSchema' => array( 'type' => 'object', 'properties' => $t[1] ? $t[1] : (object) array(), 'required' => $t[2], 'additionalProperties' => false ),
					'annotations' => array( 'readOnlyHint' => $t[3], 'destructiveHint' => false, 'openWorldHint' => false ),
				);
			}
			return array( 'result' => array( 'tools' => $list ) );
		case 'tools/call':
			$name = (string) ( $p['name'] ?? '' );
			$args = (array) ( $p['arguments'] ?? array() );
			$tool = msw_ai_tools()[ $name ] ?? null;
			if ( ! $tool ) {
				return array( 'error' => array( 'code' => -32602, 'message' => 'There is no tool called ' . $name . '.' ) );
			}
			try {
				$extra = array_diff( array_keys( $args ), array_keys( $tool[1] ) );
				if ( $extra ) {
					msw_ai_stop( 'Unknown field: ' . implode( ', ', $extra ) . '. Fields: ' . implode( ', ', array_keys( $tool[1] ) ) . '.' );
				}
				foreach ( $tool[2] as $k ) {
					if ( ! isset( $args[ $k ] ) ) {
						msw_ai_stop( 'The field "' . $k . '" is needed.' );
					}
				}
				foreach ( $args as $k => $v ) {
					$type = $tool[1][ $k ]['type'] ?? '';
					if ( ( in_array( $type, array( 'array', 'object' ), true ) && ! is_array( $v ) ) || ( in_array( $type, array( 'string', 'integer', 'boolean' ), true ) && ! is_scalar( $v ) ) ) {
						msw_ai_stop( 'The field "' . $k . '" must be of type ' . $type . '.' );
					}
				}
				$r = call_user_func( 'msw_ai_' . $name, $args );
				return array( 'result' => array( 'content' => array( array( 'type' => 'text', 'text' => is_string( $r ) ? $r : wp_json_encode( $r, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ) ) ) );
			} catch ( MSW_AI_Problem $e ) {
				return array( 'result' => array( 'isError' => true, 'content' => array( array( 'type' => 'text', 'text' => $e->getMessage() ) ) ) );
			}
		case 'resources/list':
			$list = array();
			foreach ( array( 'guide.md' => 'Rules and way of working', 'blocks.json' => 'Every block and its fields', 'sample-site.json' => 'A complete example website' ) as $f => $t ) {
				$list[] = array( 'uri' => 'menuswift://' . $f, 'name' => $f, 'title' => $t, 'mimeType' => '.md' === substr( $f, -3 ) ? 'text/markdown' : 'application/json' );
			}
			return array( 'result' => array( 'resources' => $list ) );
		case 'resources/read':
			$f = str_replace( 'menuswift://', '', (string) ( $p['uri'] ?? '' ) );
			if ( ! in_array( $f, array( 'guide.md', 'blocks.json', 'sample-site.json' ), true ) ) {
				return array( 'error' => array( 'code' => -32002, 'message' => 'Not found.' ) );
			}
			return array( 'result' => array( 'contents' => array( array( 'uri' => 'menuswift://' . $f, 'mimeType' => '.md' === substr( $f, -3 ) ? 'text/markdown' : 'application/json', 'text' => file_get_contents( MSW_DIR . '/ai/' . $f ) ) ) ) );
	}
	return array( 'error' => array( 'code' => -32601, 'message' => 'Unknown method.' ) );
}

/** What was changed, shown to the owner. */
function msw_ai_log( $text ) {
	$log = (array) get_option( 'msw_ai_log', array() );
	array_unshift( $log, array( time(), $text ) );
	update_option( 'msw_ai_log', array_slice( $log, 0, 40 ), false );
}

/* ---------- List of tools: name => [ description, fields, needed fields, only reads ] ---------- */

function msw_ai_tools() {
	$s = function ( $about ) {
		return array( 'type' => 'string', 'description' => $about );
	};
	$i = function ( $about ) {
		return array( 'type' => 'integer', 'description' => $about );
	};
	$b = function ( $about ) {
		return array( 'type' => 'boolean', 'description' => $about );
	};
	$l = function ( $about, $item ) {
		return array( 'type' => 'array', 'description' => $about, 'items' => is_array( $item ) ? array( 'type' => 'object', 'properties' => $item ) : array( 'type' => $item ) );
	};
	$ref     = array( 'type' => array( 'string', 'integer' ) );
	$choices = '';
	foreach ( msw_ai_settings() as $k => $x ) {
		$choices .= is_array( $x ) ? $k . ' = ' . implode( ' | ', $x ) . '; ' : '';
	}
	return array(
		'start_here'         => array( 'Read this first. Rules, way of working, every page block with its fields, and the state of this website.', array(), array(), true ),
		'get_site'           => array( 'State of this website: settings, design, categories, pages, links, and pages that wait for the owner.', array(), array(), true ),
		'list_layouts'       => array( 'Ready-made page layouts and parts. Give a name to get one as a blocks list that you can change and pass to save_page. "sample-site" is a complete example website.', array( 'name' => $s( 'Layout name, or empty for the list' ) ), array(), true ),
		'list_dishes'        => array( 'Dishes with all their data.', array( 'category' => $s( 'Only this category' ), 'search' => $s( 'Part of a name' ), 'page' => $i( '100 dishes per page, starting with 1' ) ), array(), true ),
		'save_dishes'        => array( 'Add or change dishes, up to 40 per call. Goes live at once. A dish with the same name in the same category is changed, not doubled. Fields you leave out stay as they are; an empty text clears a field.', array( 'dishes' => $l( 'Dishes', array(
			'id'          => $i( 'Number of an existing dish. Needed to rename it.' ),
			'name'        => $s( 'Name' ),
			'category'    => $s( 'Category name. A new one is created.' ),
			'price'       => $s( 'Only the number, for example 5.99. Leave empty when every price is in sizes.' ),
			'calories'    => $s( 'Only the number, for example 590' ),
			'description' => $s( 'One short sentence' ),
			'badge'       => $s( 'Short label on the photo, for example Popular' ),
			'badge_color' => array( 'type' => 'string', 'enum' => array( 'primary', 'accent', 'dark', 'soft' ) ),
			'note'        => $s( 'Small text at the bottom of the card' ),
			'sizes'       => $l( 'Sizes or combos. All sizes have a price: leave price empty. One price plus a combo: put the normal price in price and only the combo here, otherwise the same price shows twice.', array( 'label' => $s( 'Small' ), 'price' => $s( '1.99' ), 'calories' => $s( '210' ) ) ),
			'nutrition'   => $l( 'Shown when visitors press Details', array( 'label' => $s( 'Protein' ), 'value' => $s( '25 g' ) ) ),
			'ingredients' => $s( 'Text' ),
			'allergens'   => $s( 'Text' ),
			'photo'       => $ref + array( 'description' => 'Photo number or file name from the Media Library' ),
			'position'    => $i( '1 comes first' ),
		) ) ), array( 'dishes' ), false ),
		'remove_dishes'      => array( 'Move dishes to the trash. The owner can bring them back. Only when the owner asked for it.', array( 'dishes' => $l( 'Numbers from list_dishes', 'integer' ) ), array( 'dishes' ), false ),
		'save_categories'    => array( 'Add or change menu categories. Goes live at once.', array( 'categories' => $l( 'Categories', array(
			'name'        => $s( 'Name' ),
			'new_name'    => $s( 'To rename it' ),
			'description' => $s( 'Short text' ),
			'icon'        => array( 'type' => 'string', 'enum' => array_keys( msw_icon_choices() ) ),
			'photo'       => $ref + array( 'description' => 'Photo number or file name' ),
			'position'    => $i( '1 comes first' ),
			'page'        => $s( 'Title or number of a page about this category. Category tiles then link to it.' ),
		) ) ), array( 'categories' ), false ),
		'list_photos'        => array( 'Photos in the Media Library.', array( 'search' => $s( 'Part of the title or file name' ), 'page' => $i( '60 photos per page' ) ), array(), true ),
		'get_upload_address' => array( 'Address for sending photos from your computer, with a command to use. Works for one hour.', array(), array(), false ),
		'add_photos'         => array( 'Copy photos from web addresses into the Media Library, up to 10 per call. Only photos that the owner may use.', array( 'photos' => $l( 'Photos', array( 'address' => $s( 'https://…' ), 'about' => $s( 'What the photo shows' ) ) ) ), array( 'photos' ), false ),
		'list_designs'       => array( 'Ready-made designs, fonts, and every value that set_design accepts.', array(), array(), true ),
		'set_design'         => array( 'Change the look of the whole website. Goes live at once; the owner can undo it. Pick a ready-made design, or give a name and values to make your own.', array( 'design' => $s( 'A design from list_designs. With values: the design to start from.' ), 'name' => $s( 'Name for your own design. No brand names.' ), 'values' => array( 'type' => 'object', 'description' => 'For example { "color_primary": "#d9232e", "font_heading": "oswald", "radius": "12" }' ) ), array(), false ),
		'set_site'           => array( 'Site name, logo, header, footer, currency, language and similar settings. Goes live at once.', array( 'settings' => array( 'type' => 'object', 'description' => 'Any of the settings that get_site shows. Fixed choices: ' . $choices, 'additionalProperties' => true ) ), array( 'settings' ), false ),
		'set_links'          => array( 'Links at the top, in the footer, or in the bar at the bottom of phones. Replaces that whole list; the old list is kept in WordPress. Links to pages that are not live yet stay hidden.', array(
			'place' => array( 'type' => 'string', 'enum' => array( 'main', 'footer', 'phone' ) ),
			'links' => $l( 'Links. Each needs a page, a category or an address.', array( 'text' => $s( 'Text of the link' ), 'page' => $ref + array( 'description' => 'Title or number of a page' ), 'category' => $s( 'Category name' ), 'address' => $s( 'Web address, or #part' ), 'links' => array( 'type' => 'array', 'description' => 'Links under this one, only for place main', 'items' => array( 'type' => 'object' ) ) ) ),
		), array( 'place', 'links' ), false ),
		'get_page'           => array( 'One page as a blocks list, ready to change and send back with save_page.', array( 'page' => $ref + array( 'description' => 'Title or number' ) ), array( 'page' ), true ),
		'save_page'          => array( 'Make a page or change one. It is refused when the owner could not edit it. It never goes live by itself: the owner looks at it and presses "Put live". Answers with a preview address that you should open and check.', array(
			'page'       => $ref + array( 'description' => 'Number or title of the page to change. Leave out for a new page.' ),
			'title'      => $s( 'Title' ),
			'address'    => $s( 'Last part of the web address, for example full-menu. Only for new pages.' ),
			'use_as'     => array( 'type' => 'string', 'enum' => array( 'homepage', 'full_menu' ), 'description' => 'homepage = front page, full_menu = page that search boxes lead to. Takes effect when the page goes live.' ),
			'blog_post'  => $b( 'true for a blog post instead of a page' ),
			'blocks'     => array( 'type' => 'array', 'description' => 'Blocks as described in start_here', 'items' => array( 'type' => 'object' ) ),
			'only_check' => $b( 'true = report problems and save nothing' ),
		), array(), false ),
		'check_pages'        => array( 'Is this editable? Looks for custom code, typed prices and missing dishes on one page or on all pages.', array( 'page' => $ref + array( 'description' => 'Title or number. Leave out for all pages.' ) ), array(), true ),
		'remove_draft'       => array( 'Throw away a page that you made and that is not live yet.', array( 'page' => $i( 'Number of the page' ) ), array( 'page' ), false ),
	);
}

/* ---------- Reading ---------- */

function msw_ai_start_here() {
	return file_get_contents( MSW_DIR . '/ai/guide.md' ) . "\n\n## All blocks\n```json\n" . wp_json_encode( msw_ai_spec(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "\n```\n\n## This website now\n```json\n" . wp_json_encode( msw_ai_get_site(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "\n```\n";
}

/** Settings an AI helper may change: name => kind. Ad and header code are left out on purpose. */
function msw_ai_settings() {
	return array(
		'site_name'       => 'text',
		'tagline'         => 'text',
		'logo'            => 'photo',
		'header_name'     => 'text',
		'header_tagline'  => 'yesno',
		'to_top'          => 'yesno',
		'header_sticky'   => 'yesno',
		'header_search'   => 'yesno',
		'header_btn_text' => 'text',
		'header_btn_url'  => 'url',
		'footer_text'     => 'long',
		'footer_small'    => 'text',
		'currency'        => 'text',
		'currency_after'  => 'yesno',
		'decimal'         => array( '.', ',' ),
		'language'        => array( 'auto', 'en', 'de', 'es', 'fr', 'it', 'pt', 'nl' ),
		'text_size'       => array( '15', '16', '17', '18' ),
		'width'           => array( '1080', '1240', '1400' ),
		'schema'          => 'yesno',
		'ad_top'          => array( '0', '1', '2', '3' ),
		'ad_menu'         => array( '0', '1', '2', '3' ),
		'ad_bottom'       => array( '0', '1', '2', '3' ),
		'ad_every'        => 'number',
	);
}

function msw_ai_get_site() {
	$set = array( 'site_name' => html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES ), 'tagline' => html_entity_decode( get_bloginfo( 'description' ), ENT_QUOTES ), 'logo' => (int) get_theme_mod( 'custom_logo' ) );
	foreach ( msw_ai_settings() as $k => $kind ) {
		$set[ $k ] = $set[ $k ] ?? ( 'yesno' === $kind ? (bool) msw_opt( $k ) : ( 'number' === $kind ? (int) msw_opt( $k ) : (string) msw_opt( $k ) ) );
	}
	$cats = array();
	foreach ( msw_sections() as $t ) {
		$cats[] = array_filter( array( 'name' => html_entity_decode( $t->name ), 'dishes' => $t->count, 'icon' => (string) get_term_meta( $t->term_id, 'msw_icon', true ), 'photo' => (int) get_term_meta( $t->term_id, 'msw_photo', true ), 'position' => (int) get_term_meta( $t->term_id, 'msw_order', true ), 'page' => (int) get_term_meta( $t->term_id, 'msw_page', true ) ) );
	}
	$pages = array();
	foreach ( get_posts( array( 'post_type' => array( 'page', 'post' ), 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ), 'posts_per_page' => 200, 'orderby' => 'title', 'order' => 'ASC' ) ) as $p ) {
		$wait    = (bool) get_post_meta( $p->ID, '_msw_wait', true );
		$pages[] = array_filter( array( 'id' => $p->ID, 'title' => $p->post_title, 'kind' => 'post' === $p->post_type ? 'blog post' : '', 'state' => $wait ? 'waits for the owner' : ( 'publish' === $p->post_status ? 'live' : $p->post_status ), 'new_version_of' => (int) get_post_meta( $p->ID, '_msw_for', true ), 'address' => msw_ai_address( $p ), 'used_as' => 'page' === get_option( 'show_on_front' ) && (int) get_option( 'page_on_front' ) === $p->ID ? 'homepage' : ( (int) msw_opt( 'menu_page' ) === $p->ID ? 'full_menu' : ( $wait ? (string) get_post_meta( $p->ID, '_msw_role', true ) : '' ) ) ) );
	}
	$links = array();
	foreach ( array( 'main', 'footer', 'phone' ) as $place ) {
		$menu            = get_nav_menu_locations()[ $place ] ?? 0;
		$links[ $place ] = array_map( function ( $x ) {
			return array_filter( array( 'text' => $x->title, 'address' => $x->url, 'under' => $x->menu_item_parent ? get_the_title( $x->menu_item_parent ) : '' ) );
		}, $menu ? (array) wp_get_nav_menu_items( $menu ) : array() );
	}
	$ads = array();
	foreach ( array( 1, 2, 3 ) as $n ) {
		$ads[] = 'Ad code ' . $n . ': ' . ( msw_opt( 'ad_' . $n ) ? 'filled in' : 'empty' );
	}
	return array( 'address' => home_url( '/' ), 'settings' => $set, 'design' => msw_ai_current_design(), 'ad_codes' => $ads, 'dishes' => (int) wp_count_posts( 'menu_item' )->publish, 'categories' => $cats, 'pages' => $pages, 'links' => $links );
}

function msw_ai_current_design() {
	$d = array( 'design' => msw_opt( 'design' ) );
	foreach ( msw_design_keys() as $k ) {
		$d[ $k ] = (string) msw_opt( $k );
	}
	return $d;
}

/** Address of a page, also before it is live. */
function msw_ai_address( $p ) {
	if ( 'publish' === $p->post_status ) {
		return get_permalink( $p );
	}
	if ( ! get_option( 'permalink_structure' ) || 'page' !== $p->post_type || ! $p->post_name ) {
		return '';
	}
	return home_url( user_trailingslashit( '/' . $p->post_name ) );
}

function msw_ai_list_layouts( $a ) {
	$names = array();
	foreach ( (array) glob( MSW_DIR . '/patterns/*.php' ) as $f ) {
		$slug = basename( $f, '.php' );
		$head = get_file_data( $f, array( 'title' => 'Title', 'kind' => 'Categories' ) );
		$names[ $slug ] = $head['title'] . ( 'msw-parts' === $head['kind'] ? ' (part)' : '' );
	}
	if ( empty( $a['name'] ) ) {
		return $names + array( 'sample-site' => 'A complete example website: every call from start to end' );
	}
	if ( 'sample-site' === $a['name'] ) {
		return (string) file_get_contents( MSW_DIR . '/ai/sample-site.json' );
	}
	if ( ! isset( $names[ $a['name'] ] ) ) {
		msw_ai_stop( 'No such layout. Choose from: ' . implode( ', ', array_keys( $names ) ) . ', sample-site.' );
	}
	$read = new MSW_AI_Blocks();
	return array( 'name' => $names[ $a['name'] ], 'note' => 'Example text. Replace all of it. Fill in photo, dish, categories and dishes yourself.', 'blocks' => $read->read( msw_pattern( $a['name'] ) ) );
}

/* ---------- Dishes and categories ---------- */

function msw_ai_list_dishes( $a ) {
	$cat = 0;
	if ( ! empty( $a['category'] ) ) {
		$cat = msw_ai_find_category( $a['category'] );
		is_int( $cat ) || msw_ai_stop( $cat );
	}
	$all = array_values( array_filter( msw_items( array( 'sections' => $cat ? array( $cat ) : array() ) ), function ( $i ) use ( $a ) {
		return empty( $a['search'] ) || false !== mb_stripos( $i['name'], (string) $a['search'] );
	} ) );
	$page = max( 1, (int) ( $a['page'] ?? 1 ) );
	$out  = array();
	foreach ( array_slice( $all, ( $page - 1 ) * 100, 100 ) as $i ) {
		$d     = $i['d'];
		$out[] = array_filter( array(
			'id'          => $i['id'],
			'name'        => $i['name'],
			'category'    => $i['section'] ? html_entity_decode( $i['section']->name ) : '',
			'price'       => $d['price'],
			'calories'    => $d['cal'],
			'description' => $d['desc'],
			'badge'       => $d['badge'],
			'badge_color' => $d['badge'] ? $d['tone'] : '',
			'note'        => $d['note'],
			'sizes'       => array_map( function ( $z ) {
				return array( 'label' => $z['label'], 'price' => $z['price'], 'calories' => $z['cal'] ?? '' );
			}, $d['sizes'] ),
			'nutrition'   => $d['nutrition'],
			'ingredients' => $d['ingredients'],
			'allergens'   => $d['allergens'],
			'photo'       => (int) get_post_thumbnail_id( $i['id'] ),
			'position'    => (int) get_post_field( 'menu_order', $i['id'] ),
		), function ( $v ) {
			return '' !== $v && array() !== $v && 0 !== $v;
		} );
	}
	return array( 'total' => count( $all ), 'page' => $page, 'pages' => (int) ceil( count( $all ) / 100 ), 'dishes' => $out );
}

/** Photo number from a number or file name. */
function msw_ai_photo( $x ) {
	if ( is_numeric( $x ) ) {
		return wp_attachment_is_image( (int) $x ) ? (int) $x : 0;
	}
	return is_string( $x ) && $x && ! preg_match( '#^https?://#i', $x ) ? msw_import_photo( $x, 0, '' ) : 0;
}

function msw_ai_save_dishes( $a ) {
	if ( count( $a['dishes'] ) > 40 ) {
		msw_ai_stop( 'Send at most 40 dishes per call.' );
	}
	$stop  = microtime( true ) + 20;
	$known = array( 'id', 'name', 'category', 'price', 'calories', 'description', 'badge', 'badge_color', 'note', 'sizes', 'nutrition', 'ingredients', 'allergens', 'photo', 'position' );
	$done  = array();
	$notes = array();
	$left  = array();
	$last  = wp_count_posts( 'menu_item' )->publish;
	foreach ( array_values( $a['dishes'] ) as $n => $r ) {
		$name = is_array( $r ) ? sanitize_text_field( (string) ( $r['name'] ?? '' ) ) : '';
		$say  = $name ? $name : 'Dish ' . ( $n + 1 );
		if ( $n && microtime( true ) > $stop ) {
			$left[] = $say;
			continue;
		}
		if ( ! is_array( $r ) || ( ! $name && empty( $r['id'] ) ) ) {
			$notes[] = $say . ': needs a name. Not saved.';
			continue;
		}
		$extra = array_diff( array_keys( $r ), $known );
		if ( $extra ) {
			$notes[] = $say . ': not saved, unknown field ' . implode( ', ', $extra ) . '.';
			continue;
		}
		$id = 0;
		if ( ! empty( $r['id'] ) ) {
			$id = 'menu_item' === get_post_type( (int) $r['id'] ) ? (int) $r['id'] : 0;
			if ( ! $id ) {
				$notes[] = $say . ': not saved, there is no dish with number ' . (int) $r['id'] . '.';
				continue;
			}
		}
		$strip = function ( $p ) {
			return trim( str_replace( (string) msw_opt( 'currency' ), '', (string) $p ) );
		};
		$term = 0;
		$cat  = sanitize_text_field( (string) ( $r['category'] ?? '' ) );
		if ( $cat ) {
			$term = msw_ai_find_category( $cat );
			$term = is_int( $term ) ? $term : msw_ai_new_category( $cat );
		}
		if ( ! $id ) {
			$q = array( 'post_type' => 'menu_item', 'title' => $name, 'post_status' => array( 'publish', 'draft', 'pending', 'private' ), 'posts_per_page' => 2, 'fields' => 'ids' );
			if ( $term ) {
				$q['tax_query'] = array( array( 'taxonomy' => 'menu_section', 'terms' => $term ) );
			}
			$found = get_posts( $q );
			if ( count( $found ) > 1 ) {
				$notes[] = $say . ': not saved, there are several dishes with this name. Give the id.';
				continue;
			}
			$id = $found ? $found[0] : wp_insert_post( wp_slash( array( 'post_type' => 'menu_item', 'post_status' => 'publish', 'post_title' => $name, 'menu_order' => ++$last ) ) );
		} elseif ( $name && get_post_field( 'post_title', $id, 'raw' ) !== $name ) {
			wp_update_post( wp_slash( array( 'ID' => $id, 'post_title' => $name ) ) );
		}
		if ( ! $id || is_wp_error( $id ) ) {
			$notes[] = $say . ': could not be saved.';
			continue;
		}
		if ( $term ) {
			wp_set_object_terms( $id, $term, 'menu_section' );
		}
		if ( isset( $r['position'] ) ) {
			wp_update_post( array( 'ID' => $id, 'menu_order' => (int) $r['position'] ) );
		}
		$d = msw_item_data( $id );
		foreach ( array( 'price' => 'price', 'calories' => 'cal', 'description' => 'desc', 'badge' => 'badge', 'badge_color' => 'tone', 'note' => 'note', 'ingredients' => 'ingredients', 'allergens' => 'allergens' ) as $from => $to ) {
			if ( isset( $r[ $from ] ) && is_scalar( $r[ $from ] ) ) {
				$d[ $to ] = 'price' === $from ? $strip( $r[ $from ] ) : (string) $r[ $from ];
			}
		}
		if ( isset( $r['sizes'] ) ) {
			$d['sizes'] = array();
			foreach ( (array) $r['sizes'] as $z ) {
				$z            = (array) $z;
				$d['sizes'][] = array( 'label' => $z['label'] ?? '', 'price' => $strip( $z['price'] ?? '' ), 'cal' => $z['calories'] ?? '' );
			}
		}
		if ( isset( $r['nutrition'] ) ) {
			$d['nutrition'] = (array) $r['nutrition'];
		}
		$d = msw_clean_item( $d );
		update_post_meta( $id, '_msw_item', wp_slash( $d ) );
		if ( '' === msw_item_price( $d ) ) {
			$notes[] = $say . ': saved without a price.';
		}
		if ( ! empty( $r['photo'] ) ) {
			$pic = msw_ai_photo( $r['photo'] );
			$pic ? set_post_thumbnail( $id, $pic ) : $notes[] = $say . ': saved, but the photo was not found. Use get_upload_address or add_photos first.';
		}
		$done[] = array( 'id' => $id, 'name' => get_post_field( 'post_title', $id, 'raw' ) );
	}
	do_action( 'msw_items_changed' );
	if ( $done ) {
		msw_ai_log( count( $done ) . ' menu item(s) saved: ' . implode( ', ', array_slice( wp_list_pluck( $done, 'name' ), 0, 5 ) ) . ( count( $done ) > 5 ? ' …' : '' ) );
	}
	return array_filter( array( 'saved' => $done, 'notes' => $notes, 'not_done_yet_send_again' => $left ) );
}

function msw_ai_remove_dishes( $a ) {
	$out = array();
	foreach ( array_map( 'absint', $a['dishes'] ) as $id ) {
		if ( 'menu_item' === get_post_type( $id ) && 'trash' !== get_post_status( $id ) ) {
			$out[] = get_post_field( 'post_title', $id, 'raw' );
			wp_trash_post( $id );
		}
	}
	if ( $out ) {
		msw_ai_log( 'Moved to the trash: ' . implode( ', ', $out ) );
	}
	return array( 'moved_to_trash' => $out );
}

function msw_ai_new_category( $name ) {
	$t = wp_insert_term( $name, 'menu_section' );
	if ( is_wp_error( $t ) ) {
		msw_ai_stop( 'The category "' . $name . '" could not be made: ' . $t->get_error_message() );
	}
	update_term_meta( (int) $t['term_id'], 'msw_order', count( msw_sections() ) );
	return (int) $t['term_id'];
}

function msw_ai_save_categories( $a ) {
	$out   = array();
	$notes = array();
	foreach ( $a['categories'] as $c ) {
		$c    = (array) $c;
		$name = sanitize_text_field( (string) ( $c['name'] ?? '' ) );
		if ( '' === $name ) {
			$notes[] = 'A category without a name was skipped.';
			continue;
		}
		$extra = array_diff( array_keys( $c ), array( 'name', 'new_name', 'description', 'icon', 'photo', 'position', 'page' ) );
		if ( $extra ) {
			$notes[] = $name . ': not saved, unknown field ' . implode( ', ', $extra ) . '.';
			continue;
		}
		$id  = msw_ai_find_category( $name );
		$id  = is_int( $id ) ? $id : msw_ai_new_category( $name );
		$set = array();
		if ( ! empty( $c['new_name'] ) ) {
			$set['name'] = sanitize_text_field( $c['new_name'] );
		}
		if ( isset( $c['description'] ) ) {
			$set['description'] = sanitize_text_field( $c['description'] );
		}
		if ( $set ) {
			wp_update_term( $id, 'menu_section', wp_slash( $set ) );
		}
		if ( isset( $c['icon'] ) ) {
			isset( msw_icon_choices()[ $c['icon'] ] ) ? update_term_meta( $id, 'msw_icon', $c['icon'] ) : $notes[] = $name . ': unknown icon.';
		}
		if ( isset( $c['position'] ) ) {
			update_term_meta( $id, 'msw_order', (int) $c['position'] );
		}
		if ( ! empty( $c['photo'] ) ) {
			$pic = msw_ai_photo( $c['photo'] );
			$pic ? update_term_meta( $id, 'msw_photo', $pic ) : $notes[] = $name . ': the photo was not found.';
		}
		if ( isset( $c['page'] ) ) {
			update_term_meta( $id, 'msw_page', $c['page'] ? msw_ai_find_page( $c['page'] )->ID : 0 );
		}
		$out[] = $name;
	}
	do_action( 'msw_items_changed' );
	if ( $out ) {
		msw_ai_log( 'Categories saved: ' . implode( ', ', $out ) );
	}
	return array_filter( array( 'saved' => $out, 'notes' => $notes ) );
}

/* ---------- Photos ---------- */

function msw_ai_list_photos( $a ) {
	$page = max( 1, (int) ( $a['page'] ?? 1 ) );
	$q    = new WP_Query( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'post_mime_type' => 'image', 'posts_per_page' => 60, 'paged' => $page, 's' => (string) ( $a['search'] ?? '' ) ) );
	return array( 'total' => $q->found_posts, 'photos' => array_map( 'msw_ai_photo_info', wp_list_pluck( $q->posts, 'ID' ) ) );
}

function msw_ai_photo_info( $id ) {
	$m = wp_get_attachment_metadata( $id );
	return array( 'photo' => $id, 'file' => basename( (string) get_attached_file( $id ) ), 'about' => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ), 'size' => ( $m['width'] ?? '?' ) . ' x ' . ( $m['height'] ?? '?' ), 'address' => wp_get_attachment_url( $id ) );
}

function msw_ai_get_upload_address() {
	$url = msw_upload_link();
	return array( 'address' => $url, 'how' => 'Send one or more JPG, PNG or WebP files from your computer, up to 10 per request and 10 MB each. The file name becomes the title, so use a clear one such as double-cheeseburger.jpg.', 'command' => 'curl -s -F "photo[]=@double-cheeseburger.jpg" -F "about[]=Double cheeseburger" -F "photo[]=@fries.jpg" -F "about[]=Fries" "' . $url . '"', 'windows' => 'In PowerShell write curl.exe instead of curl.' );
}

function msw_ai_add_photos( $a ) {
	if ( count( $a['photos'] ) > 10 ) {
		msw_ai_stop( 'Send at most 10 photos per call.' );
	}
	$out = array();
	foreach ( $a['photos'] as $p ) {
		$p     = (array) $p;
		$url   = (string) ( $p['address'] ?? '' );
		$about = sanitize_text_field( (string) ( $p['about'] ?? '' ) );
		$id    = preg_match( '#^https?://#i', $url ) ? msw_import_photo( $url, 0, $about ) : 0;
		if ( $id && $about && ! get_post_meta( $id, '_wp_attachment_image_alt', true ) ) {
			update_post_meta( $id, '_wp_attachment_image_alt', $about );
		}
		$out[] = $id ? msw_ai_photo_info( $id ) : array( 'address' => $url, 'problem' => 'This photo could not be copied. Download it and use get_upload_address.' );
	}
	msw_ai_log( count( array_filter( $out, function ( $x ) {
		return isset( $x['photo'] );
	} ) ) . ' photo(s) added' );
	return array( 'photos' => $out );
}

/** Photos sent to the one-hour address. */
function msw_ai_receive_photos( $request ) {
	$f = $request->get_file_params()['photo'] ?? null;
	if ( ! $f || ! current_user_can( 'upload_files' ) ) {
		return new WP_Error( 'msw_photo', 'No photo arrived. Use the command from get_upload_address.', array( 'status' => 400 ) );
	}
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$about = (array) $request->get_param( 'about' );
	$out   = array();
	foreach ( array_slice( (array) $f['name'], 0, 10 ) as $n => $name ) {
		$one  = array( 'name' => sanitize_file_name( $name ), 'tmp_name' => ( (array) $f['tmp_name'] )[ $n ], 'error' => ( (array) $f['error'] )[ $n ], 'size' => ( (array) $f['size'] )[ $n ] );
		$type = $one['error'] ? array() : wp_check_filetype_and_ext( $one['tmp_name'], $one['name'], array( 'jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp' ) );
		if ( empty( $type['type'] ) || $one['size'] > 10 * MB_IN_BYTES || ! is_uploaded_file( $one['tmp_name'] ) ) {
			$out[] = array( 'file' => $one['name'], 'problem' => 'Only JPG, PNG and WebP photos up to 10 MB.' );
			continue;
		}
		$text = sanitize_text_field( (string) ( $about[ $n ] ?? '' ) );
		$id   = media_handle_sideload( $one, 0, null, $text ? array( 'post_title' => $text ) : array() );
		if ( is_wp_error( $id ) ) {
			$out[] = array( 'file' => $one['name'], 'problem' => $id->get_error_message() );
			continue;
		}
		update_post_meta( $id, '_wp_attachment_image_alt', $text ? $text : get_the_title( $id ) );
		$out[] = msw_ai_photo_info( $id );
	}
	msw_ai_log( count( $out ) . ' photo(s) sent' );
	return array( 'photos' => $out );
}

/* ---------- Look and settings ---------- */

function msw_ai_list_designs() {
	$out = array();
	foreach ( msw_designs() as $id => $d ) {
		$out[ $id ] = array_intersect_key( $d, array_flip( array( 'name', 'about', 'color_primary', 'color_accent', 'color_bg', 'color_dark', 'font_heading', 'font_body' ) ) );
	}
	return array( 'designs' => $out, 'now' => msw_ai_current_design(), 'values' => array( 'color_…' => 'A colour such as #d9232e' ) + array( 'font_heading, font_body, font_price' => array_keys( msw_fonts() ) ) + msw_choices(), 'tip' => 'Keep photo_fit "contain" so that food photos are never cut off, unless the owner wants filled boxes.' );
}

/** Before the first change of the day, remember the look, so that the owner can go back. */
function msw_ai_remember_look() {
	$old = get_option( 'msw_ai_look' );
	if ( ! is_array( $old ) || time() - $old['time'] > DAY_IN_SECONDS ) {
		$keep = array_intersect_key( (array) get_theme_mod( 'msw', array() ), array_flip( array_merge( array( 'design' ), msw_design_keys() ) ) );
		update_option( 'msw_ai_look', array( 'time' => time(), 'look' => $keep ), false );
	}
}

function msw_ai_set_design( $a ) {
	$designs = msw_designs();
	$id      = (string) ( $a['design'] ?? '' );
	if ( $id && ! isset( $designs[ $id ] ) ) {
		msw_ai_stop( 'No such design. Choose from: ' . implode( ', ', array_keys( $designs ) ) . '.' );
	}
	$notes = array();
	if ( ! empty( $a['values'] ) ) {
		if ( empty( $a['name'] ) ) {
			msw_ai_stop( 'Give your own design a name.' );
		}
		$base  = $id ? $designs[ $id ] : msw_ai_current_design();
		$given = $a['values'];
		$clean = msw_clean_design( array( 'name' => $a['name'] ) + $given );
		foreach ( $given as $k => $v ) {
			if ( ! isset( $clean[ $k ] ) || in_array( $k, array( 'name', 'about' ), true ) ) {
				$notes[] = 'Not used: ' . $k . '. See list_designs for allowed values.';
			}
		}
		$own = (array) get_option( 'msw_designs', array() );
		$id  = 'own-' . sanitize_title( $clean['name'] );
		if ( isset( $own[ $id ] ) && empty( $own[ $id ]['ai'] ) ) {
			msw_ai_stop( 'The owner already has a design with this name. Choose another name.' );
		}
		$own[ $id ] = array_merge( msw_clean_design( $base ), $clean, array( 'ai' => 1 ) );
		update_option( 'msw_designs', $own );
	} elseif ( ! $id ) {
		msw_ai_stop( 'Give a design from list_designs, or a name and values.' );
	}
	msw_ai_remember_look();
	$mods           = array_diff_key( (array) get_theme_mod( 'msw', array() ), array_flip( msw_design_keys() ) );
	$mods['design'] = $id;
	set_theme_mod( 'msw', $mods );
	do_action( 'litespeed_purge_all' );
	foreach ( array( array( 'color_text', 'color_bg', 4.5 ), array( 'color_text', 'color_card', 4.5 ), array( 'color_text', 'color_soft', 4.5 ), array( 'color_muted', 'color_bg', 4.5 ), array( 'color_muted', 'color_card', 4.5 ), array( 'color_primary', 'color_card', 3 ) ) as $x ) {
		$c = msw_contrast( msw_opt( $x[0] ), msw_opt( $x[1] ) );
		if ( $c < $x[2] ) {
			$notes[] = $x[0] . ' on ' . $x[1] . ' is hard to read (' . round( $c, 1 ) . ', needs ' . $x[2] . '). Choose a stronger colour.';
		}
	}
	msw_ai_log( 'Design changed to ' . msw_designs()[ $id ]['name'] );
	return array_filter( array( 'design' => msw_ai_current_design(), 'notes' => $notes ? $notes : array( 'Colours checked: all text is easy to read.' ) ) );
}

function msw_ai_set_site( $a ) {
	$kinds = msw_ai_settings();
	$new   = array();
	foreach ( $a['settings'] as $k => $v ) {
		$kind = $kinds[ $k ] ?? ( 0 === strpos( $k, 'w_' ) && isset( msw_words()[ substr( $k, 2 ) ] ) ? 'text' : '' );
		if ( ! $kind ) {
			msw_ai_stop( 'Nothing saved. Unknown setting "' . $k . '". Settings: ' . implode( ', ', array_keys( $kinds ) ) . '. Own words for visitors: w_ plus one of ' . implode( ', ', array_keys( msw_words() ) ) . '. Ad code and statistics code can only be pasted by the owner in Customize → Ads and code. Colours and fonts: set_design. Homepage: save_page with use_as.' );
		}
		if ( ! is_scalar( $v ) ) {
			msw_ai_stop( 'Nothing saved. ' . $k . ' must be a single value.' );
		}
		if ( is_array( $kind ) ) {
			if ( ! in_array( (string) $v, $kind, true ) ) {
				msw_ai_stop( 'Nothing saved. ' . $k . ' must be one of: ' . implode( ' ', $kind ) );
			}
			$new[ $k ] = (string) $v;
		} elseif ( 'yesno' === $kind ) {
			$new[ $k ] = $v ? 1 : 0;
		} elseif ( 'number' === $kind ) {
			$new[ $k ] = absint( $v );
		} elseif ( 'url' === $kind ) {
			$new[ $k ] = esc_url_raw( (string) $v );
		} elseif ( 'long' === $kind ) {
			$new[ $k ] = sanitize_textarea_field( (string) $v );
		} elseif ( 'photo' === $kind ) {
			$new[ $k ] = $v ? msw_ai_photo( $v ) : 0;
			if ( $v && ! $new[ $k ] ) {
				msw_ai_stop( 'Nothing saved. The photo for ' . $k . ' was not found.' );
			}
		} else {
			$new[ $k ] = sanitize_text_field( (string) $v );
		}
	}
	$mods = (array) get_theme_mod( 'msw', array() );
	foreach ( $new as $k => $v ) {
		if ( 'site_name' === $k || 'tagline' === $k ) {
			update_option( 'site_name' === $k ? 'blogname' : 'blogdescription', $v );
		} elseif ( 'logo' === $k ) {
			$v ? set_theme_mod( 'custom_logo', $v ) : remove_theme_mod( 'custom_logo' );
		} else {
			$mods[ $k ] = $v;
		}
	}
	set_theme_mod( 'msw', $mods );
	msw_tidy_footer();
	do_action( 'litespeed_purge_all' );
	msw_ai_log( 'Settings changed: ' . implode( ', ', array_keys( $new ) ) );
	return array( 'saved' => array_keys( $new ) );
}

function msw_ai_find_page( $ref ) {
	$p = is_numeric( $ref ) ? get_post( (int) $ref ) : null;
	if ( $p && in_array( $p->post_type, array( 'page', 'post' ), true ) && 'trash' !== $p->post_status ) {
		return $p;
	}
	$found = get_posts( array( 'post_type' => array( 'page', 'post' ), 'title' => (string) $ref, 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ), 'posts_per_page' => 5, 'orderby' => 'ID', 'order' => 'ASC' ) );
	$found = array_values( array_filter( $found, function ( $x ) {
		return ! get_post_meta( $x->ID, '_msw_for', true ); // Waiting copies are found through their page.
	} ) );
	if ( 1 === count( $found ) ) {
		return $found[0];
	}
	msw_ai_stop( $found ? 'There are several pages called "' . $ref . '". Use a number: ' . implode( ', ', wp_list_pluck( $found, 'ID' ) ) . '.' : 'There is no page "' . $ref . '". See get_site for all pages.' );
}

function msw_ai_set_links( $a ) {
	$place = $a['place'];
	if ( ! in_array( $place, array( 'main', 'footer', 'phone' ), true ) ) {
		msw_ai_stop( 'place must be main, footer or phone.' );
	}
	if ( 'phone' === $place && count( $a['links'] ) > 5 ) {
		msw_ai_stop( 'The phone bar has room for up to 5 links.' );
	}
	$notes = array();
	$make  = function ( $x, $sub ) use ( &$make, &$notes, $place ) {
		$x    = (array) $x;
		$text = sanitize_text_field( (string) ( $x['text'] ?? '' ) );
		if ( ! empty( $x['page'] ) ) {
			$p = msw_ai_find_page( $x['page'] );
			if ( 'publish' !== $p->post_status ) {
				$notes[] = '"' . $p->post_title . '" is not live yet. Its link appears when the owner puts it live.';
			}
			$one = array( 'menu-item-type' => 'post_type', 'menu-item-object' => $p->post_type, 'menu-item-object-id' => $p->ID, 'menu-item-title' => $text ? $text : $p->post_title );
		} else {
			$url = (string) ( $x['address'] ?? '' );
			if ( ! empty( $x['category'] ) ) {
				$id = msw_ai_find_category( $x['category'] );
				is_int( $id ) || msw_ai_stop( $id );
				$t    = get_term( $id, 'menu_section' );
				$own  = absint( get_term_meta( $id, 'msw_page', true ) );
				$text = $text ? $text : html_entity_decode( $t->name );
				$url  = $own && 'publish' === get_post_status( $own ) ? get_permalink( $own ) : msw_ai_menu_address() . '#menu-' . $t->slug;
			}
			if ( '#' === ( $url[0] ?? '' ) ) {
				$notes[] = 'The link ' . $url . ' only works on pages that have a section with this anchor. For other pages write the page address in front, for example /' . $url . ' for the homepage.';
			}
			$url = esc_url_raw( $url, array( 'http', 'https', 'mailto', 'tel' ) );
			if ( ! $url || ! $text ) {
				msw_ai_stop( 'Nothing saved. Every link needs a page, a category, or an address with a text.' );
			}
			$one = array( 'menu-item-type' => 'custom', 'menu-item-url' => $url, 'menu-item-title' => $text );
		}
		$one['sub'] = array();
		if ( ! $sub && 'main' === $place ) {
			foreach ( (array) ( $x['links'] ?? array() ) as $y ) {
				$one['sub'][] = $make( $y, true );
			}
		}
		return $one;
	};
	$all  = array();
	foreach ( $a['links'] as $x ) {
		$all[] = $make( $x, false );
	}
	// The owner's own list is never emptied: AI links have a list of their own.
	$name = array( 'main' => 'Top links (AI)', 'footer' => 'Footer links (AI)', 'phone' => 'Phone bar (AI)' )[ $place ];
	$menu = wp_get_nav_menu_object( $name );
	$menu = $menu ? $menu->term_id : wp_create_nav_menu( $name );
	if ( is_wp_error( $menu ) ) {
		msw_ai_stop( $menu->get_error_message() );
	}
	foreach ( (array) wp_get_nav_menu_items( $menu, array( 'post_status' => 'any' ) ) as $old ) {
		wp_delete_post( $old->ID, true );
	}
	$add = function ( $one, $parent ) use ( &$add, $menu ) {
		$sub = $one['sub'];
		unset( $one['sub'] );
		$id = wp_update_nav_menu_item( $menu, 0, wp_slash( $one + array( 'menu-item-status' => 'publish', 'menu-item-parent-id' => $parent ) ) );
		foreach ( is_wp_error( $id ) ? array() : $sub as $y ) {
			$add( $y, $id );
		}
	};
	foreach ( $all as $one ) {
		$add( $one, 0 );
	}
	$places           = (array) get_theme_mod( 'nav_menu_locations', array() );
	$places[ $place ] = $menu;
	set_theme_mod( 'nav_menu_locations', $places );
	do_action( 'litespeed_purge_all' );
	msw_ai_log( count( $all ) . ' link(s) set: ' . $name );
	return array_filter( array( 'saved' => count( $all ), 'notes' => $notes ) );
}

/** The full menu page, also when it still waits for the owner. */
function msw_ai_menu_address() {
	foreach ( msw_waiting() as $p ) {
		if ( 'full_menu' === get_post_meta( $p->ID, '_msw_role', true ) && ! get_post_meta( $p->ID, '_msw_for', true ) ) {
			return msw_ai_address( $p ) ?: msw_menu_url();
		}
	}
	return msw_menu_url();
}

/* ---------- Pages ---------- */

/** New version of a live page that waits for the owner. */
function msw_ai_copy_of( $id ) {
	$p = get_posts( array( 'post_type' => array( 'page', 'post' ), 'post_status' => 'draft', 'meta_key' => '_msw_for', 'meta_value' => $id, 'posts_per_page' => 1 ) );
	return $p ? $p[0] : null;
}

function msw_ai_get_page( $a ) {
	$p    = msw_ai_find_page( $a['page'] );
	$copy = msw_ai_copy_of( $p->ID );
	$text = $copy ? $copy : $p;
	$read = new MSW_AI_Blocks();
	return array_filter( array(
		'page'   => $p->ID,
		'title'  => $text->post_title,
		'state'  => $copy ? 'live, and a new version waits for the owner. You see the new version.' : ( 'publish' === $p->post_status ? 'live' : 'not live' ),
		'note'   => 'Blocks of type "other" were made by hand and stay exactly as they are when you send them back. To replace one, leave it out and use other blocks.',
		'blocks' => $read->read( $text->post_content ),
	) );
}

function msw_ai_save_page( $a ) {
	$old  = isset( $a['page'] ) ? msw_ai_find_page( $a['page'] ) : null;
	$copy = null;
	if ( $old && get_post_meta( $old->ID, '_msw_for', true ) ) { // The number of a waiting version was given.
		$copy = $old;
		$old  = get_post( (int) get_post_meta( $copy->ID, '_msw_for', true ) );
	} elseif ( $old ) {
		$copy = msw_ai_copy_of( $old->ID );
	}
	$now  = $copy ? $copy : $old;
	$name = sanitize_text_field( (string) ( $a['title'] ?? ( $now ? $now->post_title : '' ) ) );
	if ( '' === $name ) {
		msw_ai_stop( 'A new page needs a title.' );
	}
	if ( ! $now && ! isset( $a['blocks'] ) ) {
		msw_ai_stop( 'A new page needs blocks.' );
	}
	if ( isset( $a['use_as'] ) && ! in_array( $a['use_as'], array( 'homepage', 'full_menu' ), true ) ) {
		msw_ai_stop( 'use_as must be homepage or full_menu.' );
	}

	$make = new MSW_AI_Blocks();
	$have = array( array(), array() );
	foreach ( array_filter( array( $old, $copy ) ) as $p ) {
		$make->keep_from( $p->post_content );
		$c    = MSW_AI_Blocks::check( $p->post_content );
		$have = array( array_merge( $have[0], $c[0] ), array() );
	}
	$html = isset( $a['blocks'] ) ? $make->build( $a['blocks'] ) : $now->post_content;
	if ( $make->errors ) {
		msw_ai_stop( "Nothing saved. Please correct:\n- " . implode( "\n- ", $make->errors ) );
	}
	list( $bad, $tips ) = MSW_AI_Blocks::check( $html );
	$new                = array_diff( $bad, $have[0] );
	if ( $new ) {
		msw_ai_stop( "Nothing saved. The owner could not keep this page up to date without help:\n- " . implode( "\n- ", $new ) );
	}
	foreach ( array_intersect( $bad, $have[0] ) as $x ) {
		$tips[] = 'Was already on this page: ' . $x;
	}
	if ( ! empty( $a['only_check'] ) ) {
		return array( 'ok' => true, 'saved' => false, 'tips' => $tips );
	}

	$post = array( 'post_title' => $name, 'post_content' => $html );
	if ( ! $old ) {
		$slug = sanitize_title( ! empty( $a['address'] ) ? $a['address'] : $name );
		$same = get_page_by_path( $slug );
		if ( $same && 'trash' !== $same->post_status && empty( $a['blog_post'] ) ) {
			msw_ai_stop( 'Nothing saved. The page "' . $same->post_title . '" already has the address ' . $slug . '. To change it, give page ' . $same->ID . '. For another page choose a different address.' );
		}
		$id = wp_insert_post( wp_slash( $post + array( 'post_type' => empty( $a['blog_post'] ) ? 'page' : 'post', 'post_status' => 'draft', 'post_name' => $slug, 'comment_status' => 'closed' ) ), true );
	} elseif ( 'draft' === $old->post_status ) {
		$id = wp_update_post( wp_slash( $post + array( 'ID' => $old->ID ) ), true );
	} elseif ( $copy ) {
		$id = wp_update_post( wp_slash( $post + array( 'ID' => $copy->ID ) ), true );
	} else {
		$id = wp_insert_post( wp_slash( $post + array( 'post_type' => $old->post_type, 'post_status' => 'draft', 'comment_status' => 'closed' ) ), true );
	}
	if ( is_wp_error( $id ) ) {
		msw_ai_stop( 'Could not be saved: ' . $id->get_error_message() );
	}
	update_post_meta( $id, '_msw_wait', 1 );
	if ( $old && 'draft' !== $old->post_status ) {
		update_post_meta( $id, '_msw_for', $old->ID );
		update_post_meta( $id, '_msw_base', $old->post_modified_gmt );
		if ( ! $copy && get_post_meta( $old->ID, 'msw_css', true ) ) {
			update_post_meta( $id, 'msw_css', wp_slash( get_post_meta( $old->ID, 'msw_css', true ) ) );
		}
	}
	if ( isset( $a['use_as'] ) ) {
		update_post_meta( $id, '_msw_role', $a['use_as'] );
	}
	if ( $now && $now->post_title !== $name ) {
		$tips[] = 'You changed page ' . ( $old ? $old->ID : $id ) . ' from "' . $now->post_title . '" to "' . $name . '". For a separate page leave out the field page.';
	}
	msw_ai_log( ( $old ? 'New version of the page ' : 'New page ' ) . '"' . $name . '", waits for you' );
	return array_filter( array(
		'saved'             => true,
		'page'              => $old ? $old->ID : $id,
		'preview'           => msw_preview_link( $id ),
		'address_when_live' => $old ? msw_ai_address( $old ) : msw_ai_address( get_post( $id ) ),
		'next'              => 'Open the preview at phone and computer width and check it. Then tell the owner to open Menu Website → Connect AI and press "Put live".',
		'tips'              => $tips,
	) );
}

function msw_ai_check_pages( $a ) {
	$list = isset( $a['page'] ) ? array( msw_ai_find_page( $a['page'] ) ) : get_posts( array( 'post_type' => array( 'page', 'post' ), 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ), 'posts_per_page' => 200 ) );
	$out  = array();
	foreach ( $list as $p ) {
		list( $bad, $tips ) = MSW_AI_Blocks::check( $p->post_content );
		$out[]              = array_filter( array( 'page' => $p->ID, 'title' => $p->post_title, 'editable' => $bad ? 'no' : 'yes', 'problems' => $bad, 'tips' => $tips ) );
	}
	return array( 'pages' => $out );
}

function msw_ai_remove_draft( $a ) {
	$p = get_post( (int) $a['page'] );
	$p = $p && get_post_meta( $p->ID, '_msw_wait', true ) ? $p : ( $p ? msw_ai_copy_of( $p->ID ) : null );
	if ( ! $p || 'draft' !== $p->post_status ) {
		msw_ai_stop( 'Only pages that wait for the owner can be thrown away.' );
	}
	wp_trash_post( $p->ID );
	msw_ai_log( 'Draft thrown away: ' . $p->post_title );
	return array( 'moved_to_trash' => $p->post_title );
}
