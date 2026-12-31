<?php
/** The menu blocks. Everything is printed by PHP, so old pages follow theme updates. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter( 'block_categories_all', function ( $cats ) {
	array_unshift( $cats, array( 'slug' => 'menuswift', 'title' => 'Menu website' ) );
	return $cats;
} );

add_action( 'init', function () {
	$s = function ( $default ) {
		return array( 'type' => 'string', 'default' => $default );
	};
	$n = function ( $default ) {
		return array( 'type' => 'number', 'default' => $default );
	};
	$b = function ( $default ) {
		return array( 'type' => 'boolean', 'default' => $default );
	};
	$list = array( 'type' => 'array', 'default' => array(), 'items' => array( 'type' => 'number' ) );
	$blocks = array(
		'hero'       => array( 'Top of page (hero)', 'cover-image', 'Main heading, search box and a big photo.', array( 'layout' => $s( 'split' ), 'tone' => $s( 'soft' ), 'imageId' => $n( 0 ), 'imageUrl' => $s( '' ), 'item' => $n( 0 ), 'badge' => $s( '' ) ) ),
		'section'    => array( 'Section', 'align-wide', 'A band across the page with its own background.', array( 'tone' => $s( 'page' ), 'space' => $s( 'normal' ), 'narrow' => $b( false ) ) ),
		'menu'       => array( 'Menu items', 'food', 'Your menu items as cards, a list or a price table.', array( 'view' => $s( 'cards' ), 'source' => $s( 'all' ), 'sections' => $list, 'ids' => $list, 'columns' => $n( 3 ), 'limit' => $n( 0 ), 'group' => $b( false ), 'titles' => $b( false ), 'filters' => $b( true ), 'sort' => $b( false ), 'count' => $b( false ), 'photos' => $b( true ), 'desc' => $b( true ), 'sizes' => $b( true ), 'ads' => $b( true ) ) ),
		'categories' => array( 'Category tiles', 'grid-view', 'Links to your menu categories.', array( 'look' => $s( 'icon' ), 'columns' => $n( 4 ), 'sections' => $list, 'price' => $b( true ), 'text' => $b( true ) ) ),
		'search'     => array( 'Menu search box', 'search', 'Visitors type a dish and see its price.', array( 'placeholder' => $s( '' ), 'button' => $s( '' ), 'label' => $s( '' ), 'quick' => $s( '' ) ) ),
		'faq'        => array( 'Questions and answers', 'editor-help', 'Questions that open when pressed. Also prepared for Google.', array( 'columns' => $n( 2 ) ) ),
		'form'       => array( 'Contact form', 'email', 'Visitors write to you. Messages are emailed and kept under Messages.', array( 'topics' => $s( '' ), 'button' => $s( '' ), 'done' => $s( '' ) ) ),
		'calc'       => array( 'Meal calculator', 'calculator', 'Visitors put dishes together and see the total price, calories and nutrition.', array( 'source' => $s( 'all' ), 'sections' => $list, 'ids' => $list, 'filters' => $b( true ), 'lowFact' => $s( '' ), 'lowLimit' => $n( 0 ), 'lowText' => $s( '' ), 'highFact' => $s( '' ), 'highLimit' => $n( 0 ), 'highText' => $s( '' ) ) ),
		'group'      => array( 'Group order calculator', 'groups', 'Visitors enter the number of guests and see the packages and the cost per person.', array( 'packages' => array( 'type' => 'array', 'default' => array(), 'items' => array( 'type' => 'string' ) ), 'extras' => $s( '' ), 'min' => $n( 10 ), 'max' => $n( 200 ), 'start' => $n( 25 ), 'addName' => $s( '' ), 'addPrice' => $s( '' ), 'addGuests' => $n( 10 ) ) ),
		'updated'    => array( 'Updated date', 'calendar-alt', 'Shows when this page was last changed.', array( 'text' => $s( '' ), 'after' => $s( '' ) ) ),
		'ad'         => array( 'Ad', 'megaphone', 'Shows ad code 1, 2 or 3 from Customize.', array( 'slot' => $n( 1 ) ) ),
	);
	wp_register_script( 'msw-editor', MSW_URL . '/assets/editor.js', array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-data', 'wp-hooks', 'wp-server-side-render', 'wp-editor', 'wp-core-data', 'wp-plugins', 'wp-api-fetch' ), MSW_VERSION, true );
	foreach ( $blocks as $name => $x ) {
		$inner = in_array( $name, array( 'hero', 'section', 'faq' ), true );
		register_block_type( 'msw/' . $name, array(
			'api_version'           => 3,
			'title'                 => $x[0],
			'icon'                  => $x[1],
			'description'           => $x[2],
			'category'              => 'menuswift',
			'attributes'            => $x[3] + array( 'anchor' => $s( '' ) ), // Own setting, because WordPress does not keep anchors of blocks printed by PHP.
			'supports'              => array( 'anchor' => true, 'html' => false, 'className' => true ) + ( $inner ? array() : array( 'align' => false ) ),
			'editor_script_handles' => array( 'msw-editor' ),
			'render_callback'       => 'msw_block_' . $name,
		) );
	}
} );

add_action( 'enqueue_block_editor_assets', function () {
	$items = array();
	foreach ( get_posts( array( 'post_type' => 'menu_item', 'posts_per_page' => 1500, 'orderby' => 'title', 'order' => 'ASC' ) ) as $p ) {
		$d       = msw_item_data( $p->ID );
		$items[] = array( 'id' => $p->ID, 'name' => $p->post_title, 'price' => msw_price( msw_item_price( $d ) ), 'meta' => msw_cal( $d['cal'] ) );
	}
	$sections = array();
	foreach ( msw_sections() as $t ) {
		$sections[] = array( 'id' => $t->term_id, 'name' => html_entity_decode( $t->name ) );
	}
	wp_localize_script( 'msw-editor', 'mswEditor', array( 'items' => $items, 'sections' => $sections, 'look' => msw_look_classes(), 'itemsUrl' => admin_url( 'edit.php?post_type=menu_item' ), 'adsUrl' => admin_url( 'customize.php?autofocus[section]=msw_ads' ), 'tailwind' => MSW_URL . '/assets/tailwind.js?ver=' . MSW_VERSION ) );
} );

function msw_wrap( $a, $class ) {
	return 'class="' . esc_attr( trim( $class . ' ' . ( $a['className'] ?? '' ) ) ) . '"' . ( ! empty( $a['anchor'] ) ? ' id="' . esc_attr( $a['anchor'] ) . '"' : '' );
}

function msw_tone( $tone ) {
	return 'msw-t-' . ( in_array( $tone, array( 'page', 'soft', 'card', 'brand', 'accent', 'dark' ), true ) ? $tone : 'page' );
}

function msw_cal( $cal ) {
	return '' === trim( (string) $cal ) ? '' : ( preg_match( '/[a-z]/i', $cal ) ? $cal : $cal . ' ' . msw_word( 'cal' ) );
}

function msw_block_section( $a, $content ) {
	return '<section ' . msw_wrap( $a, 'msw-section msw-s-' . sanitize_html_class( $a['space'] ) . ' ' . msw_tone( $a['tone'] ) ) . '><div class="msw-in' . ( $a['narrow'] ? ' msw-narrow' : '' ) . '">' . $content . '</div></section>';
}

function msw_block_hero( $a, $content ) {
	$layout = in_array( $a['layout'], array( 'split', 'center', 'card', 'plain' ), true ) ? $a['layout'] : 'split';
	$side   = '';
	if ( 'split' === $layout ) {
		$post = $a['item'] ? get_post( (int) $a['item'] ) : null;
		$post = $post && 'menu_item' === $post->post_type && 'publish' === $post->post_status ? $post : null;
		$pic  = $a['imageId'] ? (int) $a['imageId'] : ( $post ? get_post_thumbnail_id( $post ) : 0 );
		$img  = $pic ? wp_get_attachment_image( $pic, 'large', false, array( 'loading' => 'eager', 'fetchpriority' => 'high', 'decoding' => 'async', 'sizes' => '(min-width:900px) 560px, 92vw' ) ) : '';
		if ( ! $img && $a['imageUrl'] ) {
			$img = '<img src="' . esc_url( $a['imageUrl'] ) . '" alt="" width="900" height="600" fetchpriority="high">';
		}
		if ( $img ) {
			$side = '<div class="msw-hero-side"><div class="msw-hero-pic">' . $img . ( $a['badge'] ? '<span class="msw-badge">' . esc_html( $a['badge'] ) . '</span>' : '' ) . '</div>';
			if ( $post ) {
				$d     = msw_item_data( $post->ID );
				$side .= '<div class="msw-hero-cap"><p><strong>' . esc_html( $post->post_title ) . '</strong><small>' . esc_html( implode( ' • ', array_filter( array( msw_cal( $d['cal'] ), $d['note'] ) ) ) ) . '</small></p><b class="msw-price">' . esc_html( msw_price( msw_item_price( $d ) ) ) . '</b></div>';
			}
			$side .= '</div>';
		}
	}
	return '<section ' . msw_wrap( $a, 'msw-hero msw-h-' . $layout . ( $side ? '' : ' msw-h-solo' ) . ' ' . msw_tone( $a['tone'] ) ) . '><div class="msw-in"><div class="msw-hero-main">' . $content . '</div>' . $side . '</div></section>';
}

function msw_block_search( $a ) {
	$out = '<div ' . msw_wrap( $a, 'msw-searchbox' ) . '>' . msw_search_form( $a );
	$q   = array_filter( array_map( 'trim', explode( ',', $a['quick'] ) ) );
	if ( $q ) {
		$out .= '<p class="msw-quick">' . ( $a['label'] ? '<span>' . esc_html( $a['label'] ) . '</span>' : '' );
		foreach ( $q as $word ) {
			$out .= '<a class="msw-chip" data-find="' . esc_attr( $word ) . '" href="' . esc_url( add_query_arg( 'find', rawurlencode( $word ), msw_menu_url() ) ) . '">' . esc_html( $word ) . '</a>';
		}
		$out .= '</p>';
	}
	return $out . '</div>';
}

function msw_block_updated( $a ) {
	$date = get_the_modified_date( 'F Y' );
	return '<p ' . msw_wrap( $a, 'msw-updated' ) . '>' . msw_icon( 'check' ) . esc_html( trim( ( $a['text'] ? $a['text'] : msw_word( 'updated' ) ) . ' ' . ( $date ? $date : wp_date( 'F Y' ) ) . ' ' . $a['after'] ) ) . '</p>';
}

function msw_block_ad( $a ) {
	$ad = msw_ad( $a['slot'] );
	if ( ! $ad && defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		return '<div class="msw-ad msw-ad-empty">Ad ' . (int) $a['slot'] . ': paste your ad code in Appearance → Customize → Ads and code.</div>';
	}
	return $ad;
}

function msw_block_faq( $a, $content ) {
	return '<div ' . msw_wrap( $a, 'msw-faq msw-cols-' . max( 1, min( 2, (int) $a['columns'] ) ) ) . '>' . $content . '</div>' . msw_faq_schema( $content );
}

function msw_block_categories( $a ) {
	$look  = in_array( $a['look'], array( 'photo', 'tabs' ), true ) ? $a['look'] : 'icon';
	$tabs  = 'tabs' === $look; // Only the names, as small buttons in a row.
	$from  = array();
	$items = $a['price'] && ! $tabs ? msw_items() : array();
	foreach ( $items as $i ) {
		$p = msw_number( msw_item_price( $i['d'] ) );
		foreach ( (array) get_the_terms( $i['id'], 'menu_section' ) as $t ) {
			if ( $p && $t && ( ! isset( $from[ $t->term_id ] ) || $p < $from[ $t->term_id ][0] ) ) {
				$from[ $t->term_id ] = array( $p, msw_item_price( $i['d'] ) );
			}
		}
	}
	$html = '';
	foreach ( msw_sections() as $t ) {
		if ( $a['sections'] && ! in_array( $t->term_id, array_map( 'intval', $a['sections'] ), true ) ) {
			continue;
		}
		$page  = absint( get_term_meta( $t->term_id, 'msw_page', true ) );
		$url   = $page && 'publish' === get_post_status( $page ) && get_queried_object_id() !== $page ? get_permalink( $page ) : msw_menu_url() . '#menu-' . $t->slug;
		if ( $tabs ) {
			$html .= '<a class="msw-chip" href="' . esc_url( $url ) . '">' . esc_html( $t->name ) . '</a>';
			continue;
		}
		$pic   = 'photo' === $look ? wp_get_attachment_image( absint( get_term_meta( $t->term_id, 'msw_photo', true ) ), 'msw-card', false, array( 'sizes' => '(min-width:900px) 300px, 46vw' ) ) : '';
		$html .= '<a class="msw-tile" href="' . esc_url( $url ) . '"' . ( $page ? '' : ' data-section="' . esc_attr( $t->slug ) . '"' ) . '>' . ( $pic ? $pic : msw_icon( (string) get_term_meta( $t->term_id, 'msw_icon', true ) ) )
			. '<strong>' . esc_html( $t->name ) . '</strong>'
			. ( isset( $from[ $t->term_id ] ) ? '<span class="msw-from">' . esc_html( msw_word( 'from' ) . ' ' . msw_price( preg_replace( '/(?<=\d)\s*(?:[–—-]|\+).*$/u', '', $from[ $t->term_id ][1] ) ) ) . '</span>' : '' )
			. ( $a['text'] && $t->description ? '<small>' . esc_html( $t->description ) . '</small>' : '' ) . '</a>';
	}
	return $html ? '<nav ' . msw_wrap( $a, $tabs ? 'msw-tabs' : 'msw-tiles msw-tiles-' . $look . ' msw-g' . max( 2, min( 6, (int) $a['columns'] ) ) ) . ' aria-label="' . esc_attr( msw_word( 'menu' ) ) . '">' . $html . '</nav>' : msw_empty( 'Add your first category under Menu Items → Menu Categories.' );
}

function msw_empty( $text ) {
	return defined( 'REST_REQUEST' ) && REST_REQUEST ? '<p class="msw-ad msw-ad-empty">' . esc_html( $text ) . '</p>' : '';
}

/** One card. Kept small on purpose: see "Fast" in AGENTS.md. */
function msw_card( $i, $a, $tag, $n ) {
	$foot = '';
	$d    = $i['d'];
	$s    = $i['section'];
	$more = $d['nutrition'] || $d['ingredients'] || $d['allergens'];
	$pic  = $a['photos'] ? get_the_post_thumbnail( $i['id'], 'msw-card', array( 'loading' => $n < 3 ? 'eager' : 'lazy', 'decoding' => 'async', 'alt' => $i['name'], 'sizes' => '(min-width:1000px) 380px, (min-width:640px) 46vw, 92vw' ) ) : '';
	$tag_ = $d['badge'] ? '<span class="msw-badge msw-b-' . esc_attr( $d['tone'] ) . '">' . esc_html( $d['badge'] ) . '</span>' : '';
	$h    = '<article class="msw-card" data-s="' . esc_attr( $s ? $s->slug : '' ) . '" data-p="' . esc_attr( (string) msw_number( msw_item_price( $d ) ) ) . '">';
	$h   .= $pic ? '<div class="msw-pic">' . $pic . $tag_ . '</div>' : '';
	$h   .= '<div class="msw-body">' . ( $pic ? '' : $tag_ ) . "<{$tag} class=\"msw-name\">" . esc_html( $i['name'] ) . "</{$tag}>";
	$p    = msw_price( msw_item_price( $d ) );
	$h   .= $p ? '<b class="msw-price">' . esc_html( $p ) . '</b>' : '';
	$meta = implode( ' • ', array_filter( array( msw_cal( $d['cal'] ), $s && ! $a['group'] ? $s->name : '' ) ) );
	$h   .= $meta ? '<p class="msw-meta">' . esc_html( $meta ) . '</p>' : '';
	$h   .= $a['desc'] && $d['desc'] ? '<p class="msw-desc">' . esc_html( $d['desc'] ) . '</p>' : '';
	if ( $a['sizes'] && $d['sizes'] ) {
		$h .= '<ul class="msw-sizes">';
		foreach ( $d['sizes'] as $z ) {
			$h .= '<li>' . esc_html( $z['label'] ) . ( '' !== $z['price'] ? ' <b>' . esc_html( msw_price( $z['price'] ) ) . '</b>' : '' ) . '</li>';
		}
		$h .= '</ul>';
	}
	if ( $d['note'] || $more ) {
		$foot = '<div class="msw-foot">' . ( $d['note'] ? '<span>' . esc_html( $d['note'] ) . '</span>' : '' ) . ( $more ? '<button type="button" data-more="' . (int) $i['id'] . '">' . esc_html( msw_word( 'details' ) ) . '</button>' : '' ) . '</div>';
	}
	return $h . ( 'list' === $a['view'] ? $foot . '</div>' : '</div>' . $foot ) . '</article>'; // Outside the text part, so footers line up.
}

function msw_table( $items, $a ) {
	$cols = array();
	$cals = false;
	$secs = array();
	foreach ( $items as $i ) {
		$cals = $cals || '' !== $i['d']['cal'];
		$secs[ $i['section'] ? $i['section']->term_id : 0 ] = 1;
		foreach ( $a['sizes'] ? $i['d']['sizes'] : array() as $z ) {
			$cols[ $z['label'] ] = 1;
		}
	}
	$cols  = array_map( 'strval', array_keys( $cols ) );
	$under = count( $cols ) > 5; // Too many columns to read: list the sizes under the name instead.
	$cols  = $under ? array() : $cols;
	$price = ! $cols || (bool) array_filter( $items, function ( $i ) {
		return '' !== $i['d']['price'];
	} );
	$cat   = ! $a['group'] && count( $secs ) > 1;
	$parts = array( $items );
	if ( $a['titles'] && $cat ) { // One table with a title row above the items of each category.
		$parts = array_fill_keys( array_map( function ( $t ) {
			return $t->term_id;
		}, msw_sections() ), array() ) + array( 0 => array() );
		foreach ( $items as $i ) {
			$parts[ $i['section'] ? $i['section']->term_id : 0 ][] = $i;
		}
		$parts = array_filter( $parts );
	}
	$titles = count( $parts ) > 1;
	$h      = '<div class="msw-table' . ( count( $items ) > 24 ? ' msw-tall' : '' ) . ( $titles ? ' msw-titled' : '' ) . '" tabindex="0"><table><thead><tr><th>' . esc_html( msw_word( 'item' ) ) . '</th>' . ( $price ? '<th class="n">' . esc_html( msw_word( 'price' ) ) . '</th>' : '' );
	foreach ( $cols as $c ) {
		$h .= '<th class="n">' . esc_html( $c ) . '</th>';
	}
	// Prices come first, so that phones show them without swiping.
	$h .= ( $cals ? '<th class="n">' . esc_html( msw_word( 'calories' ) ) . '</th>' : '' ) . ( $cat ? '<th class="msw-cat">' . esc_html( msw_word( 'category' ) ) . '</th>' : '' ) . '</tr></thead><tbody>';
	$wide = 1 + (int) $price + count( $cols ) + (int) $cals + (int) $cat;
	$all  = array();
	foreach ( $parts as $part ) {
		$all = array_merge( $all, $part );
	}
	$last = null;
	foreach ( $all as $i ) {
		$d   = $i['d'];
		$now = $i['section'] ? $i['section']->term_id : 0;
		if ( $titles && $now !== $last ) {
			$h   .= ( null === $last ? '' : '</tbody><tbody>' ) . ( $now ? '<tr class="msw-title"><th scope="rowgroup" colspan="' . $wide . '">' . esc_html( $i['section']->name ) . '</th></tr>' : '' );
			$last = $now;
		}
		$h .= '<tr data-s="' . esc_attr( $i['section'] ? $i['section']->slug : '' ) . '" data-p="' . esc_attr( (string) msw_number( msw_item_price( $d ) ) ) . '"><th scope="row"><span class="msw-name">' . esc_html( $i['name'] ) . '</span>' . ( $d['badge'] ? ' <span class="msw-badge msw-b-' . esc_attr( $d['tone'] ) . '">' . esc_html( $d['badge'] ) . '</span>' : '' ) . ( $a['desc'] && $d['desc'] ? '<small>' . esc_html( $d['desc'] ) . '</small>' : '' );
		if ( $under && $d['sizes'] ) {
			$h .= '<small>' . esc_html( implode( ' • ', array_map( function ( $z ) {
				return trim( $z['label'] . ' ' . msw_price( $z['price'] ) );
			}, $d['sizes'] ) ) ) . '</small>';
		}
		$h .= '</th>';
		$h .= ( $price ? '<td class="n"><b>' . esc_html( msw_price( msw_item_price( $d ) ) ?: '–' ) . '</b></td>' : '' );
		foreach ( $cols as $c ) {
			$v = '';
			foreach ( $d['sizes'] as $z ) {
				$v = $z['label'] === $c ? $z['price'] : $v;
			}
			$h .= '<td class="n">' . esc_html( msw_price( $v ) ?: '–' ) . '</td>';
		}
		$h .= ( $cals ? '<td class="n">' . esc_html( msw_cal( $d['cal'] ) ) . '</td>' : '' ) . ( $cat ? '<td class="msw-cat">' . esc_html( $i['section'] ? $i['section']->name : '' ) . '</td>' : '' ) . '</tr>';
	}
	return $h . '</tbody></table></div>';
}

function msw_block_menu( $a ) {
	static $n = 0; // Counts cards on the whole page: only the first photos load eagerly.
	$items = msw_items( array( 'sections' => 'sections' === $a['source'] ? $a['sections'] : array(), 'ids' => 'items' === $a['source'] ? $a['ids'] : array(), 'limit' => $a['limit'] ) );
	if ( ( 'sections' === $a['source'] && ! $a['sections'] ) || ( 'items' === $a['source'] && ! $a['ids'] ) ) {
		return msw_empty( 'sections' === $a['source'] ? 'Which category? Click here, then type its name under Categories on the right.' : 'Which items? Click here, then type their names under Items on the right.' );
	}
	if ( ! $items ) {
		return msw_empty( 'No menu items yet. Add them under Menu Items.' );
	}
	$groups = array();
	foreach ( $items as $i ) {
		$groups[ $i['section'] ? $i['section']->term_id : 0 ][] = $i;
	}
	$sections = array_filter( msw_sections(), function ( $t ) use ( $groups ) {
		return isset( $groups[ $t->term_id ] );
	} );
	$view = in_array( $a['view'], array( 'cards', 'list', 'table' ), true ) ? $a['view'] : 'cards';
	$h    = '<div ' . msw_wrap( $a, 'msw-menu msw-v-' . $view ) . '>';
	$bar  = '';
	if ( $a['filters'] && count( $sections ) > 1 ) {
		$bar .= '<div class="msw-filters"><button type="button" class="msw-chip" data-f="" aria-pressed="true">' . esc_html( msw_word( 'all' ) ) . '</button>';
		foreach ( $sections as $t ) {
			$bar .= '<button type="button" class="msw-chip" data-f="' . esc_attr( $t->slug ) . '" aria-pressed="false">' . esc_html( $t->name ) . '</button>';
		}
		$bar .= '</div>';
	}
	if ( $a['count'] ) {
		$bar .= '<p class="msw-count" data-t="' . esc_attr( msw_word( 'count' ) ) . '">' . esc_html( strtr( msw_word( 'count' ), array( '{x}' => count( $items ), '{y}' => count( $items ) ) ) ) . '</p>';
	}
	if ( $a['sort'] && ! $a['group'] && ! ( $a['titles'] && 'table' === $view ) ) {
		$bar .= '<label class="msw-sort">' . esc_html( msw_word( 'sort' ) ) . ' <select>';
		foreach ( array( '' => 'featured', 'low' => 'low', 'high' => 'high', 'name' => 'name' ) as $v => $w ) {
			$bar .= '<option value="' . $v . '">' . esc_html( msw_word( $w ) ) . '</option>';
		}
		$bar .= '</select></label>';
	}
	$h .= $bar ? '<div class="msw-bar">' . $bar . '</div>' : '';

	$ad    = $a['ads'] && 'table' !== $view ? msw_ad( msw_opt( 'ad_menu' ) ) : '';
	$every = max( 3, absint( msw_opt( 'ad_every' ) ) );
	$long  = 'cards' === $view && count( $items ) > 24; // See "Long menus on phones" in theme.css.
	$lists = $a['group'] ? count( $groups ) : 1;
	$at    = 0;
	$cards = function ( $list, $tag ) use ( $a, $view, $ad, $every, $long, $lists, &$at, &$n ) {
		if ( 'table' === $view ) {
			return msw_table( $list, $a );
		}
		$at++;
		$more = $long ? ' msw-long' . ( 1 === $at ? ' msw-first' : '' ) . ( $at === $lists ? ' msw-last' : '' ) : '';
		$out  = '<div class="msw-cards msw-g' . max( 1, min( 5, (int) $a['columns'] ) ) . $more . '">';
		foreach ( $list as $i ) {
			$out .= msw_card( $i, $a, $tag, $n++ );
			$out .= $ad && 0 === $n % $every ? $ad : '';
		}
		return $out . '</div>';
	};
	if ( $a['group'] ) {
		foreach ( $sections as $t ) {
			$h .= '<section class="msw-group" id="menu-' . esc_attr( $t->slug ) . '"><h2>' . esc_html( $t->name ) . '</h2>' . ( $t->description ? '<p>' . esc_html( $t->description ) . '</p>' : '' ) . $cards( $groups[ $t->term_id ], 'h3' ) . '</section>';
		}
		$h .= isset( $groups[0] ) ? $cards( $groups[0], 'h3' ) : '';
	} else {
		$h .= $cards( $items, 'h3' );
	}
	$h .= '<p class="msw-none" hidden>' . esc_html( msw_word( 'none' ) ) . '</p></div>';
	msw_popup_data( $items );
	return $h . msw_menu_schema( $items, $sections );
}

/** How the calculators in the browser write an amount. */
function msw_money_data() {
	return ' data-m="' . esc_attr( wp_json_encode( array( msw_opt( 'currency' ), (bool) msw_opt( 'currency_after' ), msw_opt( 'decimal' ) ) ) ) . '"';
}

function msw_block_calc( $a ) {
	$items = array();
	$facts = array();
	$cats  = array();
	foreach ( msw_items( array( 'sections' => 'sections' === $a['source'] ? $a['sections'] : array(), 'ids' => 'items' === $a['source'] ? $a['ids'] : array() ) ) as $i ) {
		$d = $i['d'];
		if ( ! preg_match( '/\d/', msw_item_price( $d ) ) || ( 'items' === $a['source'] && ! $a['ids'] ) ) {
			continue;
		}
		$i['size'] = '' === $d['price'] ? (string) ( $d['sizes'][0]['label'] ?? '' ) : '';
		$i['cal']  = '' !== $d['cal'] ? $d['cal'] : ( $d['sizes'][0]['cal'] ?? '' );
		$i['f']    = array();
		foreach ( $d['nutrition'] as $x ) {
			$i['f'][ $x['label'] ] = $x['value'];
			$facts[ $x['label'] ]  = $facts[ $x['label'] ] ?? trim( preg_replace( '/[\d.,\s]+/', ' ', $x['value'] ) );
		}
		if ( $i['section'] ) {
			$cats[ $i['section']->slug ] = $i['section']->name;
		}
		$items[] = $i;
	}
	$num = function ( $x ) {
		// 1,440 is a thousand separator, 1,5 is not.
		$x = preg_replace( '/(\d)[.,](?=\d{3}(?!\d))/', '$1', (string) $x );
		return preg_match( '/\d/', $x ) ? msw_number( $x ) : null;
	};
	$h  = '<div ' . msw_wrap( $a, 'msw-calc' ) . msw_money_data() . '><div class="msw-calc-sum" aria-live="polite"><dl><div><dt>' . esc_html( msw_word( 'price' ) ) . '</dt><dd></dd></div><div><dt>' . esc_html( msw_word( 'calories' ) ) . '</dt><dd></dd></div>';
	foreach ( $facts as $k => $unit ) {
		$h .= '<div><dt>' . esc_html( $k ) . '</dt><dd data-u="' . esc_attr( $unit ) . '"></dd></div>';
	}
	$h .= '</dl>';
	foreach ( array( 'low', 'high' ) as $k ) {
		$at = array_search( $a[ $k . 'Fact' ], array_keys( $facts ), true );
		if ( false !== $at && '' !== $a[ $k . 'Text' ] ) {
			$h .= '<p class="msw-badge" data-' . $k . '="' . (float) $a[ $k . 'Limit' ] . '" data-at="' . ( $at + 2 ) . '" hidden>' . esc_html( $a[ $k . 'Text' ] ) . '</p>';
		}
	}
	$h .= '<ul data-x="' . esc_attr( msw_word( 'calc_remove' ) ) . '"></ul><button type="button" class="msw-chip" data-clear hidden>' . esc_html( msw_word( 'calc_clear' ) ) . '</button></div>';
	if ( $a['filters'] && count( $cats ) > 1 ) {
		$h .= '<div class="msw-filters"><button type="button" class="msw-chip" data-c="" aria-pressed="true">' . esc_html( msw_word( 'all' ) ) . '</button>';
		foreach ( $cats as $slug => $name ) {
			$h .= '<button type="button" class="msw-chip" data-c="' . esc_attr( $slug ) . '" aria-pressed="false">' . esc_html( $name ) . '</button>';
		}
		$h .= '</div>';
	}
	$h .= '<ul class="msw-calc-items">';
	foreach ( $items as $i ) {
		$price = msw_item_price( $i['d'] );
		$v     = array( msw_number( $price ), $num( $i['cal'] ) );
		foreach ( $facts as $k => $unit ) {
			$v[] = $num( $i['f'][ $k ] ?? '' );
		}
		$name = $i['name'] . ( $i['size'] ? ' (' . $i['size'] . ')' : '' );
		$h   .= '<li data-c="' . esc_attr( $i['section'] ? $i['section']->slug : '' ) . '" data-v="' . esc_attr( wp_json_encode( $v ) ) . '"><p><strong>' . esc_html( $name ) . '</strong><small>' . esc_html( implode( ' • ', array_filter( array( msw_price( $price ), msw_cal( $i['cal'] ) ) ) ) ) . '</small></p><button type="button" class="msw-btn" aria-label="' . esc_attr( msw_word( 'calc_add' ) . ': ' . $name ) . '">' . esc_html( msw_word( 'calc_add' ) ) . '</button></li>';
	}
	return $h . '</ul></div>';
}

function msw_block_group( $a ) {
	$kinds = array();
	foreach ( $a['packages'] as $line ) {
		$x = array_map( 'trim', explode( '|', html_entity_decode( (string) $line ) ) );
		if ( count( $x ) > 3 && (int) $x[2] > 0 ) {
			$kinds[ $x[0] ][] = array_merge( array( $x[1], (int) $x[2], msw_number( $x[3] ) ), array_slice( $x, 4 ) );
		}
	}
	if ( ! $kinds ) {
		return current_user_can( 'edit_posts' ) ? '<p>Add at least one package on the right.</p>' : '';
	}
	$min  = max( 1, (int) $a['min'] );
	$max  = max( $min, (int) $a['max'] );
	$name = sanitize_text_field( $a['addName'] );
	$add  = $name && $a['addPrice'] ? array( msw_number( $a['addPrice'] ), max( 1, (int) $a['addGuests'] ) ) : array();
	$cell = function ( $label ) {
		return '<div><dt>' . esc_html( $label ) . '</dt><dd></dd></div>';
	};
	$h = '<div ' . msw_wrap( $a, 'msw-calc msw-groupcalc' ) . msw_money_data() . ' data-g="' . esc_attr( wp_json_encode( array( array_values( $kinds ), $add ) ) ) . '"><form class="msw-calc-in"><label>' . esc_html( msw_word( 'g_guests' ) ) . ' (' . $min . '–' . $max . ')<input type="number" name="guests" inputmode="numeric" min="' . $min . '" max="' . $max . '" value="' . min( $max, max( $min, (int) $a['start'] ) ) . '"></label><label>' . esc_html( msw_word( 'g_kind' ) ) . '<select name="kind">';
	foreach ( array_keys( $kinds ) as $n => $k ) {
		$h .= '<option value="' . $n . '">' . esc_html( $k ) . '</option>';
	}
	$h .= '</select></label>' . ( $add ? '<label class="msw-calc-yes"><input type="checkbox" name="add" checked> ' . esc_html( $name . ' (' . msw_price( $a['addPrice'] ) . ')' ) . '</label>' : '' ) . '</form><div class="msw-calc-sum" aria-live="polite"><dl><div class="msw-calc-wide"><dt>' . esc_html( msw_word( 'g_pack' ) ) . '</dt><dd></dd></div>' . $cell( msw_word( 'g_food' ) );
	$h .= ( $add ? $cell( $name ) : '' ) . $cell( msw_word( 'g_total' ) ) . $cell( msw_word( 'g_person' ) );
	foreach ( array_filter( array_map( 'trim', explode( ',', $a['extras'] ) ) ) as $x ) {
		$h .= $cell( $x );
	}
	return $h . '</dl></div></div>';
}

/** Details for the popup: small data at the end of the page instead of hidden HTML. */
function msw_popup_data( $items = null ) {
	static $all = array();
	foreach ( (array) $items as $i ) {
		$d = $i['d'];
		if ( $d['nutrition'] || $d['ingredients'] || $d['allergens'] ) {
			$row = array();
			foreach ( $d['nutrition'] as $x ) {
				$row[] = array( $x['label'], $x['value'] );
			}
			$all[ $i['id'] ] = array( $row, $d['ingredients'], $d['allergens'] );
		}
	}
	return $all;
}
add_action( 'wp_footer', function () {
	$all = msw_popup_data();
	if ( $all ) {
		echo '<dialog class="msw-pop" id="msw-pop" data-w="' . esc_attr( wp_json_encode( array( msw_word( 'nutrition' ), msw_word( 'ingredients' ), msw_word( 'allergens' ) ) ) ) . '"><button type="button" class="msw-x" aria-label="' . esc_attr( msw_word( 'close' ) ) . '">' . msw_icon( 'close' ) . '</button><div></div></dialog><script type="application/json" id="msw-more">' . wp_json_encode( $all, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ) . '</script>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
} );