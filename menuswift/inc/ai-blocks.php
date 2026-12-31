<?php
/**
 * Pages as simple lists, for AI helpers.
 * build(): list to normal WordPress blocks. read(): blocks to list. check(): can the owner edit this page?
 * The allowed blocks are described in ai/blocks.json. Raw HTML cannot be expressed in that list, on purpose.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function msw_ai_spec() {
	static $spec = null;
	if ( null === $spec ) {
		$spec = json_decode( (string) file_get_contents( MSW_DIR . '/ai/blocks.json' ), true );
	}
	return $spec;
}

/** Name or number to a dish number. A text answer is an explanation of what went wrong. */
function msw_ai_find_dish( $ref ) {
	if ( is_numeric( $ref ) && 'menu_item' === get_post_type( (int) $ref ) && 'trash' !== get_post_status( (int) $ref ) ) {
		return (int) $ref;
	}
	$name = trim( (string) $ref );
	$ids  = '' === $name ? array() : get_posts( array( 'post_type' => 'menu_item', 'title' => $name, 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ), 'posts_per_page' => 5, 'fields' => 'ids' ) );
	if ( 1 === count( $ids ) ) {
		return $ids[0];
	}
	return $ids ? 'There are several dishes called "' . $name . '". Use one of these numbers: ' . implode( ', ', $ids ) . '.' : 'There is no dish called "' . $name . '". Add it with save_dishes first, or look it up with list_dishes.';
}

function msw_ai_find_category( $ref ) {
	foreach ( msw_sections() as $t ) {
		if ( ( is_numeric( $ref ) && (int) $ref === $t->term_id ) || mb_strtolower( html_entity_decode( $t->name ) ) === mb_strtolower( html_entity_decode( trim( (string) $ref ) ) ) ) {
			return $t->term_id;
		}
	}
	return 'There is no category called "' . $ref . '". Add it with save_categories first.';
}

class MSW_AI_Blocks {
	public $errors = array();
	private $kept  = array();

	/** Existing blocks that this list cannot describe may stay, but new ones cannot be added. */
	public function keep_from( $content ) {
		foreach ( parse_blocks( (string) $content ) as $b ) {
			$this->collect( $b );
		}
	}

	private function collect( $b ) {
		if ( $b['blockName'] || '' !== trim( $b['innerHTML'] ) ) {
			$this->kept[ $this->id( $b ) ] = $b;
		}
		foreach ( $b['innerBlocks'] as $x ) {
			$this->collect( $x );
		}
	}

	private function id( $b ) {
		return substr( md5( serialize_block( $b ) ), 0, 12 );
	}

	private function bad( $path, $text ) {
		$this->errors[] = $path . ': ' . $text;
		return '';
	}

	/* ---------- List to blocks ---------- */

	public function build( $list, $path = 'blocks', $parent = '' ) {
		if ( ! is_array( $list ) || ( $list && array_keys( $list ) !== range( 0, count( $list ) - 1 ) ) ) {
			return $this->bad( $path, 'must be a list of blocks.' );
		}
		$out = array();
		foreach ( $list as $n => $b ) {
			$p = $path . '[' . $n . ']';
			if ( ! is_array( $b ) || empty( $b['type'] ) || ! is_string( $b['type'] ) ) {
				$this->bad( $p, 'needs a type, for example { "type": "text", "text": "Hello" }.' );
				continue;
			}
			$out[] = $this->one( $b, $p, $parent );
		}
		return implode( "\n\n", array_filter( $out ) );
	}

	private function one( $b, $p, $parent ) {
		$type = $b['type'];
		if ( 'other' === $type ) {
			$id = (string) ( $b['keep'] ?? '' );
			return isset( $this->kept[ $id ] ) ? serialize_block( $this->kept[ $id ] ) : $this->bad( $p, '"other" only keeps a block that is already on this page. Copy its keep value from get_page. Custom code cannot be added: use the blocks from start_here, and tell the owner if none of them fits.' );
		}
		$spec = msw_ai_spec()['blocks'][ $type ] ?? null;
		if ( ! $spec ) {
			$hint = in_array( $type, array( 'html', 'custom_html', 'shortcode', 'code', 'raw' ), true ) ? ' Custom code is not allowed, because the owner could not edit it.' : '';
			return $this->bad( $p, 'unknown type "' . $type . '".' . $hint . ' Allowed: ' . implode( ', ', array_keys( msw_ai_spec()['blocks'] ) ) . '.' );
		}
		if ( ( 'hero' === $type || 'section' === $type ) && '' !== $parent ) {
			return $this->bad( $p, $type . ' cannot be inside another block. Put it at the top level. For a box inside a section use columns with "box": "white".' );
		}
		if ( 'columns' === $type && 'columns' === $parent ) {
			return $this->bad( $p, 'columns cannot be inside columns.' );
		}
		foreach ( array_diff( array_keys( $b ), array_keys( $spec['fields'] ), array( 'type', 'keep' ) ) as $k ) {
			$this->bad( $p, 'has no field "' . $k . '". Fields: ' . implode( ', ', array_keys( $spec['fields'] ) ) . '.' );
		}
		$v = array();
		foreach ( $spec['fields'] as $k => $f ) {
			$v[ $k ] = $this->value( $b[ $k ] ?? null, $f, $p . '.' . $k, $type );
		}
		$extra = array();
		if ( ! empty( $b['keep'] ) ) {
			if ( isset( $this->kept[ $b['keep'] ] ) && 'msw/' . $type === $this->kept[ $b['keep'] ]['blockName'] ) {
				$extra = $this->extra( $this->kept[ $b['keep'] ] );
			} else {
				$this->bad( $p, 'this keep value does not belong to a ' . $type . ' on this page. Leave it out for new blocks.' );
			}
		}
		return $this->{'make_' . $type}( $v, $extra );
	}

	/** Check one field against its description. */
	private function value( $x, $f, $p, $type ) {
		$is = $f['is'];
		if ( null === $x || '' === $x ) {
			if ( ! empty( $f['need'] ) ) {
				$this->bad( $p, 'is needed.' );
			}
			if ( 'blocks' === $is ) {
				return '';
			}
			return $f['default'] ?? ( in_array( $is, array( 'categories', 'dishes', 'lines', 'rows', 'questions', 'buttons', 'columns' ), true ) ? array() : ( in_array( $is, array( 'photo', 'dish' ), true ) ? 0 : '' ) );
		}
		$values = is_array( $is ) ? $is : ( msw_ai_spec()['values'][ $is ] ?? null );
		if ( $values ) {
			return in_array( $x, $values, true ) ? $x : $this->bad( $p, 'must be one of: ' . implode( ', ', $values ) . '.' );
		}
		switch ( $is ) {
			case 'blocks':
				return $this->build( $x, $p, $type );
			case 'yesno':
				return is_bool( $x ) ? $x : $this->bad( $p, 'must be true or false.' );
			case 'number':
				if ( ! is_numeric( $x ) || $x < $f['min'] || $x > $f['max'] ) {
					return $this->bad( $p, "must be a number from {$f['min']} to {$f['max']}." );
				}
				return (int) $x;
			case 'photo':
				return is_numeric( $x ) && wp_attachment_is_image( (int) $x ) ? (int) $x : (int) $this->bad( $p, 'must be the number of a photo. Use list_photos or add_photos.' );
			case 'dish':
				$id = msw_ai_find_dish( is_scalar( $x ) ? $x : '' );
				return is_int( $id ) ? $id : (int) $this->bad( $p, $id );
			case 'text':
				return is_scalar( $x ) ? sanitize_text_field( (string) $x ) : $this->bad( $p, 'must be text.' );
			case 'rich':
				return $this->rich( $x, $p );
			case 'anchor':
				return is_string( $x ) && preg_match( '/^[a-z][a-z0-9-]*$/', $x ) ? $x : $this->bad( $p, 'must be small letters, numbers and dashes, without #.' );
		}
		if ( ! is_array( $x ) ) {
			$this->bad( $p, 'must be a list.' );
			return array();
		}
		$out = array();
		foreach ( array_values( $x ) as $n => $y ) {
			$q = $p . '[' . $n . ']';
			if ( 'categories' === $is || 'dishes' === $is ) {
				$id = 'dishes' === $is ? msw_ai_find_dish( is_scalar( $y ) ? $y : '' ) : msw_ai_find_category( is_scalar( $y ) ? $y : '' );
				is_int( $id ) ? $out[] = $id : $this->bad( $q, $id );
			} elseif ( 'lines' === $is ) {
				$out[] = $this->rich( $y, $q );
			} elseif ( 'rows' === $is ) {
				$row = array();
				foreach ( is_array( $y ) ? array_values( $y ) : array( $y ) as $m => $cell ) {
					$row[] = $this->rich( $cell, $q . '[' . $m . ']' );
				}
				$out[] = $row;
			} elseif ( 'questions' === $is ) {
				if ( empty( $y['question'] ) || empty( $y['answer'] ) ) {
					$this->bad( $q, 'needs a question and an answer.' );
					continue;
				}
				$answer = array();
				foreach ( (array) $y['answer'] as $m => $line ) {
					$answer[] = $this->rich( $line, $q . '.answer[' . $m . ']' );
				}
				$out[] = array( $this->rich( $y['question'], $q . '.question' ), $answer, ! empty( $y['open'] ) );
			} elseif ( 'buttons' === $is ) {
				if ( empty( $y['text'] ) || empty( $y['link'] ) ) {
					$this->bad( $q, 'needs a text and a link.' );
					continue;
				}
				$link = esc_url_raw( (string) $y['link'], array( 'http', 'https', 'mailto', 'tel' ) );
				if ( ! $link ) {
					$this->bad( $q, 'this link cannot be used.' );
				}
				$out[] = array( $this->rich( $y['text'], $q . '.text' ), $link, ! empty( $y['outline'] ) );
			} elseif ( 'columns' === $is ) {
				$w = $y['width'] ?? 0;
				if ( $w && ( ! is_numeric( $w ) || $w < 10 || $w > 90 ) ) {
					$w = (int) $this->bad( $q . '.width', 'must be a number from 10 to 90.' );
				}
				if ( ! empty( $y['box'] ) && ! in_array( $y['box'], array( 'white', 'strong' ), true ) ) {
					$this->bad( $q . '.box', 'must be white or strong.' );
				}
				foreach ( array_diff( array_keys( (array) $y ), array( 'width', 'box', 'blocks' ) ) as $k ) {
					$this->bad( $q, 'has no field "' . $k . '". Fields: width, box, blocks.' );
				}
				$out[] = array( $w + 0, $this->build( $y['blocks'] ?? array(), $q . '.blocks', 'columns' ), $y['box'] ?? '' );
			}
		}
		if ( 'columns' === $is && ( count( $out ) < 2 || count( $out ) > 4 ) ) {
			$this->bad( $p, 'must have two to four columns.' );
		}
		return $out;
	}

	private function rich( $x, $p ) {
		if ( ! is_scalar( $x ) ) {
			return $this->bad( $p, 'must be text.' );
		}
		$x = trim( (string) $x );
		if ( false !== strpos( $x, '<!--' ) || preg_match( '#<(?!/?(?:strong|em|br|a)\b)[a-z/!]#i', $x ) ) {
			return $this->bad( $p, 'may only contain <strong>, <em>, <br> and <a href>.' );
		}
		return self::clean( $x );
	}

	private static function clean( $x ) {
		return wp_kses( $x, array( 'strong' => array(), 'em' => array(), 'br' => array(), 'a' => array( 'href' => true ) ), array( 'http', 'https', 'mailto', 'tel' ) );
	}

	private static function wrap( $name, $attrs, $html ) {
		return get_comment_delimited_block_content( $name, $attrs, '' === $html ? '' : "\n" . $html . "\n" );
	}

	private function own( $type, $attrs, $extra, $html = '' ) {
		$std = WP_Block_Type_Registry::get_instance()->get_registered( 'msw/' . $type )->attributes;
		foreach ( $attrs as $k => $x ) {
			if ( isset( $std[ $k ] ) && $std[ $k ]['default'] === $x ) {
				unset( $attrs[ $k ] );
			}
		}
		return self::wrap( 'msw/' . $type, $attrs + $extra, $html );
	}

	/** Settings of a menu block that ai/blocks.json does not mention, for example an anchor. */
	private function extra( $b ) {
		$known = array( 'imageId', 'item', 'ids', 'sections' );
		return array_diff_key( $b['attrs'], msw_ai_spec()['blocks'][ substr( $b['blockName'], 4 ) ]['fields'] ?? array(), array_flip( $known ) );
	}

	private function make_hero( $v, $extra ) {
		return $this->own( 'hero', array( 'layout' => $v['layout'], 'tone' => $v['tone'], 'imageId' => $v['photo'], 'item' => $v['dish'], 'badge' => $v['badge'] ), $extra, $v['blocks'] );
	}

	private function make_section( $v, $extra ) {
		return $this->own( 'section', array( 'tone' => $v['tone'], 'space' => $v['space'], 'narrow' => $v['narrow'], 'anchor' => $v['anchor'] ), $extra, $v['blocks'] );
	}

	private function make_menu( $v, $extra ) {
		if ( ( 'sections' === $v['source'] && ! $v['categories'] ) || ( 'items' === $v['source'] && ! $v['dishes'] ) ) {
			$this->errors[] = 'menu: with source "' . $v['source'] . '" also give ' . ( 'items' === $v['source'] ? 'dishes' : 'categories' ) . ', otherwise visitors see nothing.';
		}
		if ( ( $v['categories'] && 'sections' !== $v['source'] ) || ( $v['dishes'] && 'items' !== $v['source'] ) ) {
			$this->errors[] = 'menu: categories need source "sections", dishes need source "items".';
		}
		$v['sections'] = $v['categories'];
		$v['ids']      = $v['dishes'];
		unset( $v['categories'], $v['dishes'] );
		return $this->own( 'menu', $v, $extra );
	}

	private function make_categories( $v, $extra ) {
		$v['sections'] = $v['categories'];
		unset( $v['categories'] );
		return $this->own( 'categories', $v, $extra );
	}

	private function make_search( $v, $extra ) {
		return $this->own( 'search', $v, $extra );
	}

	private function make_form( $v, $extra ) {
		return $this->own( 'form', $v, $extra );
	}

	private function make_calc( $v, $extra ) {
		if ( ( 'sections' === $v['source'] && ! $v['categories'] ) || ( 'items' === $v['source'] && ! $v['dishes'] ) ) {
			$this->errors[] = 'calc: with source "' . $v['source'] . '" also give ' . ( 'items' === $v['source'] ? 'dishes' : 'categories' ) . '.';
		}
		$v['sections'] = $v['categories'];
		$v['ids']      = $v['dishes'];
		unset( $v['categories'], $v['dishes'] );
		return $this->own( 'calc', $v, $extra );
	}

	private function make_group( $v, $extra ) {
		foreach ( $v['packages'] as $line ) {
			$x = array_map( 'trim', explode( '|', $line ) );
			if ( count( $x ) < 4 || (int) $x[2] < 1 || ! preg_match( '/\d/', $x[3] ) ) {
				$this->errors[] = 'group: "' . $line . '" must look like: Type | Package | Guests | Price | extra | extra.';
			}
		}
		return $this->own( 'group', $v, $extra );
	}

	private function make_updated( $v, $extra ) {
		return $this->own( 'updated', $v, $extra );
	}

	private function make_ad( $v, $extra ) {
		return $this->own( 'ad', $v, $extra );
	}

	private function make_faq( $v, $extra ) {
		$out = array();
		foreach ( $v['questions'] as $q ) {
			$text = array();
			foreach ( $q[1] as $line ) {
				$text[] = self::wrap( 'core/paragraph', array(), '<p>' . $line . '</p>' );
			}
			$out[] = self::wrap( 'core/details', $q[2] ? array( 'showContent' => true ) : array(), '<details class="wp-block-details"' . ( $q[2] ? ' open' : '' ) . '><summary>' . $q[0] . '</summary>' . implode( "\n\n", $text ) . '</details>' );
		}
		return $this->own( 'faq', array( 'columns' => $v['columns'] ), $extra, implode( "\n\n", $out ) );
	}

	/** Colour, size and position shared by headings and text. */
	private static function look( $v, $align ) {
		$attrs = array();
		$class = array();
		if ( $v['align'] ) {
			$attrs[ $align ] = $v['align'];
			$class[]         = 'has-text-align-' . $v['align'];
		}
		if ( $v['color'] ) {
			$attrs['textColor'] = $v['color'];
			$class[]            = 'has-' . $v['color'] . '-color has-text-color';
		}
		if ( $v['size'] ) {
			$attrs['fontSize'] = $v['size'];
			$class[]           = 'has-' . $v['size'] . '-font-size';
		}
		return array( $attrs, implode( ' ', $class ) );
	}

	private function make_heading( $v ) {
		list( $attrs, $class ) = self::look( $v, 'textAlign' );
		$tag                   = 'h' . $v['level'];
		return self::wrap( 'core/heading', ( 2 === $v['level'] ? array() : array( 'level' => $v['level'] ) ) + $attrs, "<{$tag} class=\"" . trim( 'wp-block-heading ' . $class ) . "\">{$v['text']}</{$tag}>" );
	}

	private function make_text( $v ) {
		list( $attrs, $class ) = self::look( $v, 'align' );
		return self::wrap( 'core/paragraph', $attrs, '<p' . ( $class ? ' class="' . $class . '"' : '' ) . '>' . $v['text'] . '</p>' );
	}

	private function make_list( $v ) {
		$tag  = $v['numbered'] ? 'ol' : 'ul';
		$rows = array();
		foreach ( $v['items'] as $x ) {
			$rows[] = self::wrap( 'core/list-item', array(), '<li>' . $x . '</li>' );
		}
		return self::wrap( 'core/list', $v['numbered'] ? array( 'ordered' => true ) : array(), "<{$tag} class=\"wp-block-list\">" . implode( "\n\n", $rows ) . "</{$tag}>" );
	}

	private function make_table( $v ) {
		$cols = max( array_map( 'count', array_merge( array( $v['head'] ), $v['rows'] ) ) );
		$row  = function ( $cells, $tag ) use ( $cols ) {
			return '<tr><' . $tag . '>' . implode( "</{$tag}><{$tag}>", array_pad( $cells, $cols, '' ) ) . '</' . $tag . '></tr>';
		};
		$html = '';
		foreach ( $v['rows'] as $r ) {
			$html .= $row( $r, 'td' );
		}
		return self::wrap( 'core/table', array(), '<figure class="wp-block-table"><table class="has-fixed-layout">' . ( $v['head'] ? '<thead>' . $row( $v['head'], 'th' ) . '</thead>' : '' ) . '<tbody>' . $html . '</tbody></table>' . ( $v['caption'] ? '<figcaption class="wp-element-caption">' . $v['caption'] . '</figcaption>' : '' ) . '</figure>' );
	}

	private function make_image( $v ) {
		$src = $v['photo'] ? wp_get_attachment_image_src( $v['photo'], 'large' ) : false;
		$alt = $v['alt'] ? $v['alt'] : (string) get_post_meta( $v['photo'], '_wp_attachment_image_alt', true );
		return self::wrap( 'core/image', array( 'id' => $v['photo'], 'sizeSlug' => 'large', 'linkDestination' => 'none' ), '<figure class="wp-block-image size-large"><img src="' . esc_url( $src ? $src[0] : '' ) . '" alt="' . esc_attr( $alt ) . '" class="wp-image-' . $v['photo'] . '"/>' . ( $v['caption'] ? '<figcaption class="wp-element-caption">' . $v['caption'] . '</figcaption>' : '' ) . '</figure>' );
	}

	private function make_buttons( $v ) {
		$out = array();
		foreach ( $v['buttons'] as $b ) {
			$out[] = self::wrap( 'core/button', $b[2] ? array( 'className' => 'is-style-outline' ) : array(), '<div class="wp-block-button' . ( $b[2] ? ' is-style-outline' : '' ) . '"><a class="wp-block-button__link wp-element-button" href="' . str_replace( '&', '&amp;', $b[1] ) . '">' . $b[0] . '</a></div>' );
		}
		return self::wrap( 'core/buttons', $v['align'] ? array( 'layout' => array( 'type' => 'flex', 'justifyContent' => $v['align'] ) ) : array(), '<div class="wp-block-buttons">' . implode( "\n\n", $out ) . '</div>' );
	}

	private function make_columns( $v ) {
		$mid = $v['middle'] ? array( 'verticalAlignment' => 'center' ) : array();
		$out = array();
		foreach ( $v['columns'] as $c ) {
			$out[] = self::wrap( 'core/column', $mid + ( $c[0] ? array( 'width' => $c[0] . '%' ) : array() ) + ( $c[2] ? array( 'className' => 'is-style-msw-' . $c[2] ) : array() ), '<div class="wp-block-column' . ( $mid ? ' is-vertically-aligned-center' : '' ) . ( $c[2] ? ' is-style-msw-' . $c[2] : '' ) . '"' . ( $c[0] ? ' style="flex-basis:' . $c[0] . '%"' : '' ) . '>' . $c[1] . '</div>' );
		}
		return self::wrap( 'core/columns', $mid, '<div class="wp-block-columns' . ( $mid ? ' are-vertically-aligned-center' : '' ) . '">' . implode( "\n\n", $out ) . '</div>' );
	}

	/* ---------- Blocks to list ---------- */

	public function read( $blocks ) {
		$blocks = is_string( $blocks ) ? parse_blocks( $blocks ) : $blocks;
		$out    = array();
		foreach ( $blocks as $b ) {
			if ( ! $b['blockName'] && '' === trim( $b['innerHTML'] ) ) {
				continue;
			}
			$x = $this->read_one( $b );
			if ( ! $x ) {
				$text = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( serialize_block( $b ) ) ) );
				$x    = array( 'type' => 'other', 'keep' => $this->id( $b ), 'about' => ( $b['blockName'] ? $b['blockName'] : 'old text without blocks' ) . ': ' . mb_substr( $text, 0, 160 ) );
			}
			$out[] = $x;
		}
		return $out;
	}

	private function read_one( $b ) {
		$name = (string) $b['blockName'];
		$a    = $b['attrs'];
		if ( 0 === strpos( $name, 'msw/' ) ) {
			return $this->read_own( substr( $name, 4 ), $a, $b );
		}
		$html  = trim( $b['innerHTML'] );
		$plain = array( 'align' => $a['align'] ?? $a['textAlign'] ?? $a['style']['typography']['textAlign'] ?? null, 'color' => $a['textColor'] ?? null, 'size' => $a['fontSize'] ?? null );
		$x     = null;
		switch ( $name ) {
			case 'core/paragraph':
				$x = preg_match( '#^<p[^>]*>(.*)</p>$#s', $html, $m ) ? array( 'type' => 'text', 'text' => $m[1] ) + $plain : null;
				break;
			case 'core/heading':
				$x = preg_match( '#^<h([1-6])[^>]*>(.*)</h\1>$#s', $html, $m ) ? array( 'type' => 'heading', 'level' => (int) $m[1], 'text' => $m[2] ) + $plain : null;
				break;
			case 'core/list':
				$x = array( 'type' => 'list', 'items' => array(), 'numbered' => ! empty( $a['ordered'] ) );
				foreach ( $b['innerBlocks'] as $i ) {
					$x['items'][] = preg_match( '#^<li[^>]*>(.*)</li>$#s', trim( $i['innerHTML'] ), $m ) ? $m[1] : '';
				}
				break;
			case 'core/table':
				$x = array( 'type' => 'table', 'head' => array(), 'rows' => array() );
				preg_match_all( '#<tr>(.*?)</tr>#s', $html, $rows );
				foreach ( $rows[1] as $r ) {
					preg_match_all( '#<t([hd])>(.*?)</t\1>#s', $r, $c );
					if ( 'h' === ( $c[1][0] ?? '' ) ) {
						$x['head'] = $c[2];
					} else {
						$x['rows'][] = $c[2];
					}
				}
				$x['caption'] = preg_match( '#<figcaption[^>]*>(.*)</figcaption>#s', $html, $m ) ? $m[1] : null;
				break;
			case 'core/image':
				$x = array( 'type' => 'image', 'photo' => (int) ( $a['id'] ?? 0 ), 'alt' => preg_match( '#alt="([^"]*)"#', $html, $m ) ? html_entity_decode( $m[1], ENT_QUOTES ) : '', 'caption' => preg_match( '#<figcaption[^>]*>(.*)</figcaption>#s', $html, $m ) ? $m[1] : null );
				break;
			case 'core/buttons':
				$x = array( 'type' => 'buttons', 'buttons' => array(), 'align' => $a['layout']['justifyContent'] ?? null );
				foreach ( $b['innerBlocks'] as $i ) {
					preg_match( '#<a [^>]*href="([^"]*)"[^>]*>(.*)</a>#s', $i['innerHTML'], $m );
					$x['buttons'][] = array( 'text' => $m[2] ?? '', 'link' => html_entity_decode( $m[1] ?? '' ) ) + ( 'is-style-outline' === ( $i['attrs']['className'] ?? '' ) ? array( 'outline' => true ) : array() );
				}
				break;
			case 'core/columns':
				$x = array( 'type' => 'columns', 'middle' => 'center' === ( $a['verticalAlignment'] ?? '' ), 'columns' => array() );
				foreach ( $b['innerBlocks'] as $i ) {
					$x['columns'][] = array_filter( array( 'width' => (float) ( $i['attrs']['width'] ?? 0 ), 'box' => preg_match( '/^is-style-msw-(white|strong)$/', $i['attrs']['className'] ?? '', $m ) ? $m[1] : '' ) ) + array( 'blocks' => $this->read( $i['innerBlocks'] ) );
				}
				break;
		}
		if ( ! $x ) {
			return null;
		}
		$x = array_filter( $x, function ( $v ) {
			return null !== $v && false !== $v && array() !== $v && '' !== $v;
		} );
		// Only use the simple form when nothing would be lost.
		$again       = new self();
		$again->kept = array();
		$again->collect( $b );
		$made = $again->build( array( $x ), '', 'core/columns' === $name ? 'section' : 'columns' );
		return ! $again->errors && self::norm( $made ) === self::norm( serialize_block( $b ) ) ? $x : null;
	}

	private function read_own( $type, $a, $b ) {
		$spec = msw_ai_spec()['blocks'][ $type ] ?? null;
		if ( ! $spec ) {
			return null;
		}
		$x = array( 'type' => $type );
		foreach ( $spec['fields'] as $k => $f ) {
			if ( isset( $a[ $k ] ) && ! in_array( $f['is'], array( 'blocks', 'categories', 'dishes', 'photo', 'dish', 'questions' ), true ) ) {
				$x[ $k ] = $a[ $k ];
			}
		}
		if ( ! empty( $a['imageId'] ) && wp_attachment_is_image( (int) $a['imageId'] ) ) {
			$x['photo'] = (int) $a['imageId'];
		}
		if ( ! empty( $a['item'] ) && 'menu_item' === get_post_type( (int) $a['item'] ) ) {
			$x['dish'] = self::dish_name( (int) $a['item'] );
		}
		if ( ! empty( $a['sections'] ) ) {
			$x['categories'] = array();
			foreach ( $a['sections'] as $id ) {
				$t = get_term( (int) $id, 'menu_section' );
				if ( $t && ! is_wp_error( $t ) ) {
					$x['categories'][] = html_entity_decode( $t->name );
				}
			}
		}
		if ( ! empty( $a['ids'] ) ) {
			$x['dishes'] = array();
			foreach ( $a['ids'] as $id ) {
				if ( 'menu_item' === get_post_type( (int) $id ) ) {
					$x['dishes'][] = self::dish_name( (int) $id );
				}
			}
		}
		// Lists that the current source does not use would only confuse.
		if ( 'menu' === $type || 'calc' === $type ) {
			if ( 'sections' !== ( $a['source'] ?? 'all' ) ) {
				unset( $x['categories'] );
			}
			if ( 'items' !== ( $a['source'] ?? 'all' ) ) {
				unset( $x['dishes'] );
			}
		}
		if ( $this->extra( $b ) ) {
			$x['keep'] = $this->id( $b );
		}
		if ( 'faq' === $type ) {
			$x['questions'] = array();
			foreach ( $b['innerBlocks'] as $q ) {
				$answer = array();
				foreach ( $q['innerBlocks'] as $i ) {
					if ( 'core/paragraph' !== $i['blockName'] || $i['attrs'] || ! preg_match( '#^<p[^>]*>(.*)</p>$#s', trim( $i['innerHTML'] ), $m ) || self::clean( $m[1] ) !== $m[1] ) {
						return null;
					}
					$answer[] = $m[1];
				}
				if ( 'core/details' !== $q['blockName'] || ! $answer || ! preg_match( '#<summary>(.*?)</summary>#s', $q['innerHTML'], $m ) || self::clean( $m[1] ) !== $m[1] || array_diff_key( $q['attrs'], array( 'showContent' => 1 ) ) ) {
					return null;
				}
				$x['questions'][] = array( 'question' => $m[1], 'answer' => 1 === count( $answer ) ? $answer[0] : $answer ) + ( empty( $q['attrs']['showContent'] ) ? array() : array( 'open' => true ) );
			}
		} elseif ( isset( $spec['fields']['blocks'] ) ) {
			$x['blocks'] = $this->read( $b['innerBlocks'] );
		}
		return $x;
	}

	private static function dish_name( $id ) {
		$name = get_post_field( 'post_title', $id, 'raw' );
		return msw_ai_find_dish( $name ) === $id ? $name : $id;
	}

	/** Same page, different spelling: spaces, order of classes and newer WordPress ways to write the same thing. */
	private static function norm( $s ) {
		$s = str_replace( 'wp-block-paragraph', '', $s );
		$s = preg_replace( '/"style":\{"typography":\{"textAlign":("\w+")\}\}/', '"textAlign":$1', $s );
		$s = preg_replace_callback( '/<!-- wp:(\S+) (\{.*?\}) (\/?)-->/s', function ( $m ) {
			$a = (array) json_decode( $m[2], true );
			if ( isset( $a['align'] ) && in_array( $m[1], array( 'paragraph', 'heading' ), true ) ) {
				$a['textAlign'] = $a['align'];
				unset( $a['align'] );
			}
			ksort( $a );
			return '<!-- wp:' . $m[1] . ' ' . wp_json_encode( $a ) . ' ' . $m[3] . '-->';
		}, $s );
		$s = preg_replace_callback( '/ class="([^"]*)"/', function ( $m ) {
			$c = array_filter( explode( ' ', $m[1] ) );
			sort( $c );
			return $c ? ' class="' . implode( ' ', $c ) . '"' : '';
		}, $s );
		$s = str_replace( array( '&#038;', '<br/>', '<br />' ), array( '&amp;', '<br>', '<br>' ), $s );
		return preg_replace( '/\s+/', '', $s );
	}

	/* ---------- Can the owner edit this page? ---------- */

	/** Returns [ problems, tips ]. */
	public static function check( $content ) {
		$bad  = array();
		$tips = array();
		$h1   = 0;
		$dish = array();
		foreach ( msw_items() as $i ) {
			if ( mb_strlen( $i['name'] ) > 3 ) {
				$dish[] = $i['name'];
			}
		}
		$sign  = preg_quote( (string) msw_opt( 'currency' ), '/' );
		$sign  = '(?:[$€£¥₹₺]|zł|kr\b|CHF|USD|EUR|GBP' . ( $sign ? '|' . $sign : '' ) . ')';
		$price = '/' . $sign . '\s?\d+(?:[.,]\d{1,2})?|\d+(?:[.,]\d{1,2})?\s?' . $sign . '/u';
		$types = WP_Block_Type_Registry::get_instance();
		$look  = function ( $list ) use ( &$look, &$bad, &$tips, &$h1, $dish, $price, $sign, $types ) {
			foreach ( $list as $b ) {
				$name = (string) $b['blockName'];
				$html = serialize_block( $b );
				$text = trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( str_replace( '<', ' <', $html ) ), ENT_QUOTES ) ) );
				$say  = '"' . mb_substr( $text, 0, 60 ) . '"';
				if ( ! $name ) {
					if ( '' !== $text ) {
						$bad[] = 'Text without a block: ' . $say . '. Use heading and text blocks.';
					}
					continue;
				}
				if ( in_array( $name, array( 'core/html', 'core/shortcode', 'core/freeform', 'core/code' ), true ) ) {
					$bad[] = 'Custom code that the owner cannot edit easily (' . $name . '): ' . $say . '. Use the menu website blocks instead.';
					continue;
				}
				if ( ! $types->is_registered( $name ) ) {
					$bad[] = 'The block ' . $name . ' does not exist on this website.';
					continue;
				}
				if ( 'core/heading' === $name && 1 === ( $b['attrs']['level'] ?? 2 ) ) {
					$h1++;
				}
				if ( 'core/image' === $name && preg_match( '/alt=""/', $html ) ) {
					$tips[] = 'A photo has no description for blind visitors and Google (alt).';
				}
				if ( in_array( $name, array( 'core/paragraph', 'core/heading', 'core/list', 'core/table', 'core/details', 'core/button', 'core/quote', 'core/verse', 'core/preformatted' ), true ) ) {
					foreach ( self::live_prices( $text ) as $ref ) {
						if ( null === msw_live_price( $ref ) ) {
							$bad[] = 'No dish and price found for {price: ' . $ref . '}.';
						}
					}
					// Not prices of today: live prices, dish names with an amount, and deal names such as "4 for $4".
					$typed = preg_replace( array( '/\{price:[^{}]*\}/iu', '/\b\d+ (?:for|für|por|pour|per|voor) ' . $sign . '?\s?\d+(?:[.,]\d+)?/iu' ), '', str_replace( $dish, '', $text ) );
					$count = preg_match_all( $price, $typed );
					if ( $count ) {
						$named = '';
						foreach ( $dish as $d ) {
							if ( false !== mb_stripos( $text, $d ) ) {
								$named = $d;
								break;
							}
						}
						if ( $named || ( $count > 1 && in_array( $name, array( 'core/table', 'core/list' ), true ) ) ) {
							$bad[] = 'Price typed into text: ' . $say . '. It would stay old when the price changes. ' . ( 'core/table' === $name ? 'Use a menu block with view table.' : 'Write {price: ' . ( $named ? $named : 'Dish name' ) . '} instead.' );
						} else {
							$tips[] = 'An amount is typed into text: ' . $say . '. Fine for a deal or fee. For a dish use {price: Dish name}.';
						}
					}
					continue; // Its inner text is already checked.
				}
				$look( $b['innerBlocks'] );
			}
		};
		$blocks = parse_blocks( (string) $content );
		$look( $blocks );
		if ( $h1 > 1 ) {
			$bad[] = 'The page has ' . $h1 . ' main headings (level 1). Keep one.';
		}
		$own = array_filter( $blocks, function ( $b ) {
			return in_array( $b['blockName'], array( 'msw/hero', 'msw/section' ), true );
		} );
		if ( has_block( 'msw/hero', $content ) && ! $h1 ) {
			$tips[] = 'The hero has no main heading (level 1).';
		}
		$loose = array_filter( $blocks, function ( $b ) {
			return $b['blockName'] && ! in_array( $b['blockName'], array( 'msw/hero', 'msw/section' ), true );
		} );
		if ( $own && $loose ) {
			$tips[] = count( $loose ) . ' block(s) are outside a section. Put them into a section, so they line up with the rest.';
		}
		if ( get_option( 'permalink_structure' ) && preg_match_all( '/href="([^"#?]+)/', (string) $content, $m ) ) {
			foreach ( array_unique( $m[1] ) as $url ) {
				$path = 0 === strpos( $url, home_url() ) ? substr( $url, strlen( home_url() ) ) : $url;
				if ( '/' === ( $path[0] ?? '' ) && '/' !== ( $path[1] ?? '' ) && '' !== trim( $path, '/' ) && ! preg_match( '#^/wp-|\.\w{2,5}$#', $path ) && ! get_page_by_path( trim( $path, '/' ), OBJECT, array( 'page', 'post' ) ) && ! url_to_postid( home_url( $path ) ) ) {
					$tips[] = 'The link ' . $path . ' leads to a page that does not exist yet.';
				}
			}
		}
		return array( array_values( array_unique( $bad ) ), array_values( array_unique( $tips ) ) );
	}

	private static function live_prices( $text ) {
		preg_match_all( '/\{price:\s*([^{}]+?)\s*\}/iu', $text, $m );
		return $m[1];
	}
}
