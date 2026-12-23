<?php
/** Menu Items and Menu Categories: storage and the plain edit form. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', function () {
	register_post_type( 'menu_item', array(
		'labels'              => array(
			'name'               => 'Menu Items',
			'singular_name'      => 'Menu Item',
			'add_new'            => 'Add item',
			'add_new_item'       => 'Add menu item',
			'edit_item'          => 'Edit menu item',
			'new_item'           => 'New menu item',
			'search_items'       => 'Search items',
			'not_found'          => 'No menu items yet',
			'all_items'          => 'All items',
			'featured_image'     => 'Photo',
			'set_featured_image' => 'Choose photo',
			'remove_featured_image' => 'Remove photo',
			'use_featured_image' => 'Use as photo',
		),
		'public'              => false, // Items show inside pages. Separate thin pages would hurt search results.
		'show_ui'             => true,
		'show_in_rest'        => false, // Simple form instead of the block editor.
		'menu_icon'           => 'dashicons-food',
		'menu_position'       => 5,
		'supports'            => array( 'title', 'thumbnail', 'page-attributes' ),
		'taxonomies'          => array( 'menu_section' ),
	) );
	register_taxonomy( 'menu_section', 'menu_item', array(
		'labels'            => array(
			'name'          => 'Menu Categories',
			'singular_name' => 'Menu Category',
			'add_new_item'  => 'Add category',
			'edit_item'     => 'Edit category',
			'all_items'     => 'All categories',
			'search_items'  => 'Search categories',
			'not_found'     => 'No categories yet',
		),
		'public'            => false,
		'show_ui'           => true,
		'show_admin_column' => true,
		'hierarchical'      => true,
		'show_in_rest'      => true,
	) );
} );

/** Clean the data of one item. Unknown keys are dropped. */
function msw_clean_item( $in ) {
	$in  = (array) $in;
	$out = array();
	foreach ( array( 'price', 'cal', 'badge', 'note' ) as $k ) {
		$out[ $k ] = sanitize_text_field( (string) ( $in[ $k ] ?? '' ) );
	}
	$out['tone'] = in_array( $in['tone'] ?? '', array( 'primary', 'accent', 'dark', 'soft' ), true ) ? $in['tone'] : 'primary';
	foreach ( array( 'desc', 'ingredients', 'allergens' ) as $k ) {
		$out[ $k ] = sanitize_textarea_field( (string) ( $in[ $k ] ?? '' ) );
	}
	foreach ( array( 'sizes' => array( 'label', 'price', 'cal' ), 'nutrition' => array( 'label', 'value' ) ) as $list => $cols ) {
		$out[ $list ] = array();
		foreach ( (array) ( $in[ $list ] ?? array() ) as $row ) {
			$clean = array();
			foreach ( $cols as $c ) {
				$clean[ $c ] = sanitize_text_field( (string) ( ( (array) $row )[ $c ] ?? '' ) );
			}
			if ( '' !== $clean['label'] ) {
				$out[ $list ][] = $clean;
			}
		}
	}
	return $out;
}

function msw_item_data( $id ) {
	$d = get_post_meta( $id, '_msw_item', true );
	return ( is_array( $d ) ? $d : array() ) + array( 'price' => '', 'cal' => '', 'badge' => '', 'note' => '', 'tone' => 'primary', 'desc' => '', 'ingredients' => '', 'allergens' => '', 'sizes' => array(), 'nutrition' => array() );
}

/** All sections in the owner's order. */
function msw_sections() {
	$terms = get_terms( array( 'taxonomy' => 'menu_section', 'hide_empty' => false ) );
	if ( is_wp_error( $terms ) ) {
		return array();
	}
	$pos = array();
	foreach ( $terms as $t ) {
		$pos[ $t->term_id ] = (int) get_term_meta( $t->term_id, 'msw_order', true );
	}
	usort( $terms, function ( $a, $b ) use ( $pos ) {
		return $pos[ $a->term_id ] <=> $pos[ $b->term_id ] ?: strcasecmp( $a->name, $b->name );
	} );
	return $terms;
}

/** Items ready to print: [ id, name, data, section term or null ]. */
function msw_items( $args = array() ) {
	$a = wp_parse_args( $args, array( 'sections' => array(), 'ids' => array(), 'limit' => 0 ) );
	$q = array( 'post_type' => 'menu_item', 'post_status' => 'publish', 'posts_per_page' => $a['limit'] > 0 ? (int) $a['limit'] : 1500, 'orderby' => array( 'menu_order' => 'ASC', 'date' => 'ASC', 'ID' => 'ASC' ), 'no_found_rows' => true );
	if ( $a['ids'] ) {
		$q['post__in'] = array_map( 'absint', $a['ids'] );
		$q['orderby']  = 'post__in';
	} elseif ( $a['sections'] ) {
		$q['tax_query'] = array( array( 'taxonomy' => 'menu_section', 'terms' => array_map( 'absint', $a['sections'] ) ) );
	}
	$query = new WP_Query( $q );
	update_post_thumbnail_cache( $query );
	$out = array();
	foreach ( $query->posts as $p ) {
		$terms = get_the_terms( $p->ID, 'menu_section' );
		$out[] = array( 'id' => $p->ID, 'name' => $p->post_title, 'd' => msw_item_data( $p->ID ), 'section' => $terms && ! is_wp_error( $terms ) ? reset( $terms ) : null );
	}
	return $out;
}

/** Main price: the price field, or the first size. */
function msw_item_price( $d ) {
	return '' !== $d['price'] ? $d['price'] : ( $d['sizes'][0]['price'] ?? '' );
}

/* ---------- The edit form ---------- */

add_filter( 'enter_title_here', function ( $t, $post ) {
	return 'menu_item' === $post->post_type ? 'Name, for example: Cheeseburger' : $t;
}, 10, 2 );

add_action( 'add_meta_boxes_menu_item', function () {
	add_meta_box( 'msw-item', 'Price and details', 'msw_item_form', 'menu_item', 'normal', 'high' );
	remove_meta_box( 'slugdiv', 'menu_item', 'normal' );
} );

function msw_rows( $name, $cols, $rows, $add ) {
	$rows = $rows ? $rows : array();
	echo '<div class="msw-rows" data-name="' . esc_attr( $name ) . '">';
	$print = function ( $i, $row ) use ( $name, $cols ) {
		echo '<div class="msw-row">';
		foreach ( $cols as $k => $label ) {
			printf( '<input type="text" name="msw[%1$s][%2$s][%3$s]" value="%4$s" placeholder="%5$s" aria-label="%5$s">', esc_attr( $name ), esc_attr( $i ), esc_attr( $k ), esc_attr( $row[ $k ] ?? '' ), esc_attr( $label ) );
		}
		echo '<button type="button" class="button-link msw-del">Remove</button></div>';
	};
	foreach ( array_values( $rows ) as $i => $row ) {
		$print( $i, $row );
	}
	echo '<template>';
	$print( '__i__', array() );
	echo '</template><button type="button" class="button msw-add">' . esc_html( $add ) . '</button></div>';
}

function msw_item_form( $post ) {
	$d = msw_item_data( $post->ID );
	wp_nonce_field( 'msw_item', 'msw_nonce' );
	$text = function ( $k, $label, $help = '', $ph = '' ) use ( $d ) {
		printf( '<p class="msw-f"><label for="msw-%1$s">%2$s</label><input type="text" id="msw-%1$s" name="msw[%1$s]" value="%3$s" placeholder="%4$s">%5$s</p>', esc_attr( $k ), esc_html( $label ), esc_attr( $d[ $k ] ), esc_attr( $ph ), $help ? '<span class="description">' . esc_html( $help ) . '</span>' : '' );
	};
	echo '<div class="msw-form"><div class="msw-grid">';
	$text( 'price', 'Price', 'Only the number. The currency sign is added for you.', '5.99' );
	$text( 'cal', 'Calories', 'Only the number, or a range.', '590' );
	$text( 'badge', 'Badge on the photo', 'Optional, for example: Popular', 'Popular' );
	echo '<p class="msw-f"><label for="msw-tone">Badge colour</label><select id="msw-tone" name="msw[tone]">';
	foreach ( array( 'primary' => 'Main colour', 'accent' => 'Second colour', 'dark' => 'Dark', 'soft' => 'White' ) as $k => $l ) {
		printf( '<option value="%s"%s>%s</option>', esc_attr( $k ), selected( $d['tone'], $k, false ), esc_html( $l ) );
	}
	echo '</select></p></div>';
	printf( '<p class="msw-f"><label for="msw-desc">Short description</label><textarea id="msw-desc" name="msw[desc]" rows="2">%s</textarea></p>', esc_textarea( $d['desc'] ) );
	$text( 'note', 'Small note at the bottom of the card', 'Optional, for example: Until 10:30 AM' );
	echo '<h3>Sizes and combos</h3><p class="description">Optional. For example: Small, Medium, Large, Combo meal.</p>';
	msw_rows( 'sizes', array( 'label' => 'Size', 'price' => 'Price', 'cal' => 'Calories' ), $d['sizes'], 'Add a size' );
	echo '<h3>Nutrition</h3><p class="description">Optional. Visitors see this when they press Details.</p>';
	msw_rows( 'nutrition', array( 'label' => 'For example: Protein', 'value' => 'For example: 25 g' ), $d['nutrition'], 'Add a line' );
	foreach ( array( 'ingredients' => 'Ingredients', 'allergens' => 'Allergens' ) as $k => $l ) {
		printf( '<p class="msw-f"><label for="msw-%1$s">%2$s</label><textarea id="msw-%1$s" name="msw[%1$s]" rows="2">%3$s</textarea></p>', esc_attr( $k ), esc_html( $l ), esc_textarea( $d[ $k ] ) );
	}
	echo '</div>';
}

add_action( 'save_post_menu_item', function ( $id ) {
	if ( ! isset( $_POST['msw_nonce'], $_POST['msw'] ) || ! wp_verify_nonce( sanitize_key( $_POST['msw_nonce'] ), 'msw_item' ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	update_post_meta( $id, '_msw_item', wp_slash( msw_clean_item( wp_unslash( $_POST['msw'] ) ) ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- msw_clean_item.
}, 5 );

/* ---------- List of items: photo and price columns ---------- */

add_filter( 'manage_menu_item_posts_columns', function ( $c ) {
	return array( 'cb' => $c['cb'], 'msw_photo' => 'Photo', 'title' => 'Name', 'msw_price' => 'Price' ) + $c;
} );
add_action( 'manage_menu_item_posts_custom_column', function ( $col, $id ) {
	if ( 'msw_photo' === $col ) {
		echo get_the_post_thumbnail( $id, array( 60, 60 ) );
	} elseif ( 'msw_price' === $col ) {
		echo esc_html( msw_price( msw_item_price( msw_item_data( $id ) ) ) );
	}
}, 10, 2 );
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() && $q->is_main_query() && 'menu_item' === $q->get( 'post_type' ) && ! $q->get( 'orderby' ) ) {
		$q->set( 'orderby', array( 'menu_order' => 'ASC', 'date' => 'ASC' ) );
	}
} );
add_action( 'restrict_manage_posts', function ( $type ) {
	if ( 'menu_item' === $type ) {
		wp_dropdown_categories( array( 'taxonomy' => 'menu_section', 'name' => 'menu_section', 'value_field' => 'slug', 'show_option_all' => 'All categories', 'hide_empty' => false, 'selected' => sanitize_title( wp_unslash( $_GET['menu_section'] ?? '' ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
	}
} );
add_filter( 'request', function ( $vars ) {
	if ( is_admin() && isset( $vars['menu_section'] ) && '0' === $vars['menu_section'] ) {
		unset( $vars['menu_section'] );
	}
	return $vars;
} );

/* ---------- Category fields: icon, photo, position, own page ---------- */

function msw_icon_choices() {
	return array( '' => 'No icon', 'burger' => 'Burger', 'sandwich' => 'Sandwich', 'chicken' => 'Chicken', 'fries' => 'Fork and knife', 'drink' => 'Soft drink', 'coffee' => 'Coffee', 'icecream' => 'Ice cream', 'dessert' => 'Cake', 'cookie' => 'Cookie', 'donut' => 'Donut', 'croissant' => 'Croissant', 'breakfast' => 'Egg', 'pizza' => 'Pizza', 'salad' => 'Salad', 'soup' => 'Soup', 'fish' => 'Fish', 'beef' => 'Meat', 'vegan' => 'Leaf', 'fruit' => 'Fruit', 'milk' => 'Milk', 'wine' => 'Wine', 'beer' => 'Beer', 'kids' => 'Kids', 'family' => 'Family', 'deal' => 'Price tag', 'percent' => 'Discount', 'star' => 'Star', 'fire' => 'Hot', 'clock' => 'Clock', 'gift' => 'Gift' );
}

function msw_section_fields( $term = null ) {
	$id   = $term instanceof WP_Term ? $term->term_id : 0;
	$get  = function ( $k ) use ( $id ) {
		return $id ? get_term_meta( $id, $k, true ) : '';
	};
	$icon = '<select name="msw_icon" id="msw_icon">';
	foreach ( msw_icon_choices() as $k => $l ) {
		$icon .= sprintf( '<option value="%s"%s>%s</option>', esc_attr( $k ), selected( $get( 'msw_icon' ), $k, false ), esc_html( $l ) );
	}
	$icon  .= '</select>';
	$photo  = absint( $get( 'msw_photo' ) );
	$fields = array(
		'msw_icon'  => array( 'Icon', $icon ),
		'msw_photo' => array( 'Photo', '<span class="msw-pick"><input type="hidden" id="msw_photo" name="msw_photo" value="' . $photo . '"><span class="msw-pick-img">' . ( $photo ? wp_get_attachment_image( $photo, 'thumbnail' ) : '' ) . '</span><button type="button" class="button">Choose photo</button> <button type="button" class="button-link msw-pick-x">Remove</button></span>' ),
		'msw_order' => array( 'Position', '<input type="number" name="msw_order" id="msw_order" value="' . esc_attr( (string) (int) $get( 'msw_order' ) ) . '" style="width:90px"> <span class="description">1 comes first.</span>' ),
		'msw_page'  => array( 'Own page', wp_dropdown_pages( array( 'echo' => false, 'name' => 'msw_page', 'id' => 'msw_page', 'show_option_none' => 'No own page', 'option_none_value' => 0, 'selected' => absint( $get( 'msw_page' ) ) ) ) . ' <span class="description">If this category has its own page, category tiles link to it.</span>' ),
	);
	wp_nonce_field( 'msw_section', 'msw_section_nonce' );
	foreach ( $fields as $k => $f ) {
		printf( $id ? '<tr class="form-field"><th><label for="%1$s">%2$s</label></th><td>%3$s</td></tr>' : '<div class="form-field"><label for="%1$s">%2$s</label>%3$s</div>', esc_attr( $k ), esc_html( $f[0] ), $f[1] ); // phpcs:ignore WordPress.Security.EscapeOutput -- built above.
	}
}
add_action( 'menu_section_add_form_fields', function () {
	msw_section_fields();
} );
add_action( 'menu_section_edit_form_fields', 'msw_section_fields' );

function msw_save_section( $id ) {
	if ( ! isset( $_POST['msw_section_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['msw_section_nonce'] ), 'msw_section' ) || ! current_user_can( 'manage_categories' ) ) {
		return;
	}
	$icon = sanitize_key( $_POST['msw_icon'] ?? '' );
	update_term_meta( $id, 'msw_icon', isset( msw_icon_choices()[ $icon ] ) ? $icon : '' );
	foreach ( array( 'msw_photo', 'msw_order', 'msw_page' ) as $k ) {
		update_term_meta( $id, $k, (int) ( $_POST[ $k ] ?? 0 ) );
	}
}
add_action( 'created_menu_section', 'msw_save_section', 5 );
add_action( 'edited_menu_section', 'msw_save_section', 5 );