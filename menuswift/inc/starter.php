<?php
/** Example content. Only adds, never changes or removes what is already there. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function msw_starter_photo( $file, $title ) {
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$up = wp_upload_bits( 'example-' . $file . '.webp', null, file_get_contents( MSW_DIR . '/assets/demo/' . $file . '.webp' ) );
	if ( ! empty( $up['error'] ) ) {
		return 0;
	}
	$id = wp_insert_attachment( array( 'post_mime_type' => 'image/webp', 'post_title' => $title, 'post_status' => 'inherit' ), $up['file'] );
	if ( ! $id || is_wp_error( $id ) ) {
		return 0;
	}
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $up['file'] ) );
	update_post_meta( $id, '_wp_attachment_image_alt', $title );
	return $id;
}

/** Content of a layout from /patterns. */
function msw_pattern( $slug ) {
	ob_start();
	include MSW_DIR . '/patterns/' . $slug . '.php';
	return trim( (string) ob_get_clean() );
}

function msw_create_starter( $home, $front ) {
	$home  = in_array( $home, array( 'home-photo', 'home-simple', 'home-center' ), true ) ? $home : 'home-photo';
	$photo = array();
	foreach ( array( 'hero' => 'Cheeseburger with tots and a drink', 'burger' => 'Double cheeseburger', 'drink' => 'Cherry limeade', 'mozzarella' => 'Mozzarella sticks', 'hotdog' => 'Chili cheese hot dog', 'icecream' => 'Cookie sundae' ) as $f => $t ) {
		$photo[ $f ] = msw_starter_photo( $f, $t );
	}
	$sections = array();
	foreach ( array( array( 'Burgers', 'burger', 'burger', 'Freshly grilled, with or without fries' ), array( 'Hot Dogs', 'sandwich', 'hotdog', 'Classic and loaded' ), array( 'Sides', 'fries', 'mozzarella', 'Fries, tots and mozzarella sticks' ), array( 'Drinks', 'drink', 'drink', 'Limeades, slushes and soft drinks' ), array( 'Desserts', 'icecream', 'icecream', 'Sundaes and shakes' ) ) as $n => $s ) {
		$t = term_exists( $s[0], 'menu_section' );
		if ( ! $t ) {
			$t = wp_insert_term( $s[0], 'menu_section', array( 'description' => $s[3] ) );
			if ( ! is_wp_error( $t ) ) {
				update_term_meta( (int) $t['term_id'], 'msw_order', $n + 1 );
				update_term_meta( (int) $t['term_id'], 'msw_icon', $s[1] );
				update_term_meta( (int) $t['term_id'], 'msw_photo', $photo[ $s[2] ] );
			}
		}
		$sections[ $s[0] ] = is_wp_error( $t ) ? 0 : (int) $t['term_id'];
	}
	$combo = function ( $a, $b ) {
		return array( array( 'label' => 'Single', 'price' => $a, 'cal' => '' ), array( 'label' => 'Combo', 'price' => $b, 'cal' => '' ) );
	};
	$sizes = function ( $a, $b, $c ) {
		return array( array( 'label' => 'Small', 'price' => $a, 'cal' => '' ), array( 'label' => 'Medium', 'price' => $b, 'cal' => '' ), array( 'label' => 'Large', 'price' => $c, 'cal' => '' ) );
	};
	$facts = function ( $p, $f, $c ) {
		return array( array( 'label' => 'Protein', 'value' => $p ), array( 'label' => 'Fat', 'value' => $f ), array( 'label' => 'Carbohydrates', 'value' => $c ) );
	};
	$items = array(
		array( 'Double Cheeseburger', 'Burgers', 'burger', array( 'price' => '7.27', 'cal' => '1040', 'badge' => 'Popular', 'desc' => 'Two beef patties, double cheese, crisp lettuce, tomato and pickles on a toasted bun.', 'note' => 'Best seller', 'sizes' => $combo( '7.27', '11.49' ), 'nutrition' => $facts( '48 g', '62 g', '61 g' ), 'ingredients' => 'Beef, cheese, lettuce, tomato, pickles, bun', 'allergens' => 'Milk, wheat, egg' ) ),
		array( 'Classic Burger', 'Burgers', 'burger', array( 'price' => '5.49', 'cal' => '610', 'desc' => 'One beef patty with lettuce, tomato, onion and house sauce.', 'sizes' => $combo( '5.49', '9.49' ), 'nutrition' => $facts( '27 g', '34 g', '48 g' ) ) ),
		array( 'Chili Cheese Hot Dog', 'Hot Dogs', 'hotdog', array( 'price' => '4.68', 'cal' => '770', 'desc' => 'Grilled hot dog with warm chili and melted cheddar.', 'sizes' => $combo( '4.68', '8.99' ), 'nutrition' => $facts( '26 g', '44 g', '55 g' ) ) ),
		array( 'Mozzarella Sticks', 'Sides', 'mozzarella', array( 'price' => '5.37', 'cal' => '560', 'badge' => 'New', 'tone' => 'accent', 'desc' => 'Golden mozzarella sticks with warm marinara sauce.', 'nutrition' => $facts( '21 g', '29 g', '52 g' ) ) ),
		array( 'Cherry Limeade', 'Drinks', 'drink', array( 'cal' => '240', 'desc' => 'Fresh lime and sweet cherry over ice.', 'note' => 'Half price 2–4 PM', 'sizes' => $sizes( '2.49', '3.10', '3.69' ) ) ),
		array( 'Cookie Sundae', 'Desserts', 'icecream', array( 'price' => '4.89', 'cal' => '620', 'desc' => 'Vanilla soft serve with crushed cookies.', 'nutrition' => $facts( '11 g', '28 g', '83 g' ) ) ),
	);
	$ids   = array();
	foreach ( $items as $n => $i ) {
		$id = wp_insert_post( array( 'post_type' => 'menu_item', 'post_status' => 'publish', 'post_title' => $i[0], 'menu_order' => $n + 1 ) );
		wp_set_object_terms( $id, $sections[ $i[1] ], 'menu_section' );
		update_post_meta( $id, '_msw_item', wp_slash( msw_clean_item( $i[3] ) ) );
		if ( $photo[ $i[2] ] ) {
			set_post_thumbnail( $id, $photo[ $i[2] ] );
		}
		$ids[] = $id;
	}

	$content = str_replace( '<!-- wp:msw/hero {"layout":"split"', '<!-- wp:msw/hero {"imageId":' . (int) $photo['hero'] . ',"item":' . (int) $ids[0] . ',"badge":"Popular","layout":"split"', msw_pattern( $home ) );
	$page    = function ( $title, $text ) {
		return (int) wp_insert_post( wp_slash( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_content' => $text, 'comment_status' => 'closed' ) ) );
	};
	$home_id = $page( 'Home', $content );
	$menu_id = $page( 'Full menu', msw_pattern( 'page-menu' ) );
	$about   = $page( 'About us', "<!-- wp:paragraph -->\n<p>Tell visitors who runs this website, where the prices come from and how often you check them.</p>\n<!-- /wp:paragraph -->" );
	if ( $front ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $home_id );
	}
	$mods = get_theme_mod( 'msw', array() );
	$mods = is_array( $mods ) ? $mods : array();
	if ( empty( $mods['menu_page'] ) ) {
		$mods['menu_page'] = $menu_id;
		set_theme_mod( 'msw', $mods );
	}

	$places = get_theme_mod( 'nav_menu_locations', array() );
	foreach ( array( 'main' => array( $home_id, $menu_id, $about ), 'footer' => array( $menu_id, $about ) ) as $place => $pages ) {
		if ( ! empty( $places[ $place ] ) ) {
			continue;
		}
		$menu = wp_create_nav_menu( 'main' === $place ? 'Top links' : 'Footer links' );
		if ( is_wp_error( $menu ) ) {
			continue;
		}
		foreach ( $pages as $p ) {
			wp_update_nav_menu_item( $menu, 0, array( 'menu-item-object-id' => $p, 'menu-item-object' => 'page', 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish' ) );
		}
		$places[ $place ] = $menu;
	}
	set_theme_mod( 'nav_menu_locations', $places );

	msw_tidy_footer();
}

/** WordPress puts its own Archives, Categories and similar boxes in the first footer column of a new theme. Park them as inactive, once. */
function msw_tidy_footer() {
	if ( get_option( 'msw_footer_tidy' ) ) {
		return;
	}
	update_option( 'msw_footer_tidy', 1 );
	$boxes = get_option( 'widget_block', array() );
	$bars  = wp_get_sidebars_widgets();
	foreach ( $bars as $bar => $ids_in ) {
		if ( 0 !== strpos( $bar, 'footer-' ) || ! is_array( $ids_in ) ) {
			continue;
		}
		foreach ( $ids_in as $k => $w ) {
			$text = (string) ( $boxes[ (int) str_replace( 'block-', '', $w ) ]['content'] ?? '' );
			if ( 0 === strpos( $w, 'block-' ) && preg_match( '/wp:(archives|categories|latest-posts|latest-comments|search)\b/', $text ) ) {
				unset( $bars[ $bar ][ $k ] );
				$bars['wp_inactive_widgets'][] = $w;
			}
		}
		$bars[ $bar ] = array_values( $bars[ $bar ] );
	}
	wp_set_sidebars_widgets( $bars );
}