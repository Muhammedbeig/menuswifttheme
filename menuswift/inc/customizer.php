<?php
/** Appearance → Customize. Every setting shows its result at once. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'customize_register', function ( $wp ) {

	/** Pick a ready-made design by its look. */
	class MSW_Design_Control extends WP_Customize_Control {
		public $type = 'msw_design';
		public function render_content() {
			echo '<span class="customize-control-title">' . esc_html( $this->label ) . '</span><span class="description customize-control-description">' . esc_html( $this->description ) . '</span><div class="msw-designs">';
			foreach ( msw_designs() as $id => $d ) {
				$c = function ( $k ) use ( $d ) {
					return esc_attr( $d[ 'color_' . $k ] ?? '#cccccc' );
				};
				$r = min( 8, (int) ( $d['radius'] ?? 8 ) / 2 );
				echo '<label><input type="radio" name="msw-design" value="' . esc_attr( $id ) . '" ';
				$this->link();
				checked( $this->value(), $id );
				echo '><span class="msw-mini" style="background:' . $c( 'bg' ) . '"><i style="background:' . $c( 'card' ) . ';border-bottom:1px solid ' . $c( 'border' ) . '"><b style="background:' . $c( 'primary' ) . '"></b></i><i style="background:' . $c( 'soft' ) . '"><b style="background:' . $c( 'text' ) . ';width:55%"></b></i><i>'; // phpcs:ignore WordPress.Security.EscapeOutput
				for ( $n = 0; $n < 3; $n++ ) {
					echo '<u style="background:' . $c( 'card' ) . ';border-radius:' . (float) $r . 'px;border:' . ( 'thick' === ( $d['card_style'] ?? '' ) ? 2 : 1 ) . 'px solid ' . $c( 'border' ) . '"><b style="background:' . $c( 1 === $n ? 'accent' : 'primary' ) . '"></b></u>'; // phpcs:ignore WordPress.Security.EscapeOutput
				}
				echo '</i></span><strong>' . esc_html( $d['name'] ) . '</strong></label>';
			}
			echo '</div>';
		}
	}

	$defaults = msw_defaults();
	$fonts    = array_map( function ( $f ) {
		return $f[0];
	}, msw_fonts() );
	$pages    = array( 0 => 'Homepage' );
	foreach ( get_pages() as $p ) {
		$pages[ $p->ID ] = $p->post_title;
	}
	$slots = array( 0 => 'No ad', 1 => 'Ad code 1', 2 => 'Ad code 2', 3 => 'Ad code 3' );
	$c     = 'msw_choices';

	// section => [ title, note, fields: key => [ label, type, choices or note ] ].
	$sections = array(
		'design' => array( 'Ready-made designs', '', array( 'design' => array( 'Pick a design', 'design', 'This changes all colours, fonts and shapes at once. You can adjust everything afterwards.' ) ) ),
		'colors' => array( 'Colours', 'Text on coloured buttons turns black or white by itself, so it stays readable.', array(
			'color_primary' => array( 'Main colour (buttons, prices)', 'color' ),
			'color_accent'  => array( 'Second colour', 'color' ),
			'color_bg'      => array( 'Page background', 'color' ),
			'color_card'    => array( 'Card background', 'color' ),
			'color_soft'    => array( 'Soft background for sections', 'color' ),
			'color_dark'    => array( 'Dark background for sections', 'color' ),
			'color_text'    => array( 'Text', 'color' ),
			'color_muted'   => array( 'Light text', 'color' ),
			'color_border'  => array( 'Lines and borders', 'color' ),
		) ),
		'fonts'  => array( 'Fonts', 'All fonts are stored on your own site, which is faster and better for privacy.', array(
			'font_heading'   => array( 'Headings', 'select', $fonts ),
			'font_body'      => array( 'Text', 'select', $fonts ),
			'font_price'     => array( 'Prices', 'select', $fonts ),
			'heading_weight' => array( 'Heading thickness', 'select', $c( 'heading_weight' ) ),
			'heading_case'   => array( 'Heading letters', 'select', $c( 'heading_case' ) ),
			'text_size'      => array( 'Text size', 'select', array( '15' => 'Small', '16' => 'Normal', '17' => 'Large', '18' => 'Very large' ) ),
		) ),
		'cards'  => array( 'Cards, photos and buttons', '', array(
			'photo_fit'    => array( 'Photos', 'select', $c( 'photo_fit' ) ),
			'photo_edge'   => array( 'Space around photos', 'select', $c( 'photo_edge' ) ),
			'card_style'   => array( 'Card style', 'select', $c( 'card_style' ) ),
			'radius'       => array( 'Corners', 'select', $c( 'radius' ) ),
			'price_style'  => array( 'Price style', 'select', $c( 'price_style' ) ),
			'button_shape' => array( 'Button shape', 'select', $c( 'button_shape' ) ),
			'width'        => array( 'Page width', 'select', array( '1080' => 'Narrow', '1240' => 'Normal', '1400' => 'Wide' ) ),
		) ),
		'header' => array( 'Header', 'Logo and site name are under Site Identity. Links are under Menus.', array(
			'header_layout'   => array( 'Layout', 'select', $c( 'header_layout' ) ),
			'header_tone'     => array( 'Background', 'select', $c( 'header_tone' ) ),
			'header_sticky'   => array( 'Keep the header visible while scrolling', 'checkbox' ),
			'header_name'     => array( 'Short name next to the logo, such as Harbour Kitchen. The rest of the site name goes in the small line below it. Empty = the full site name, which is hidden when there is a logo.', 'text' ),
			'header_tagline'  => array( 'Show the tagline under the site name', 'checkbox' ),
			'header_search'   => array( 'Show a search box', 'checkbox' ),
			'header_btn_text' => array( 'Button text (empty = no button)', 'text' ),
			'header_btn_url'  => array( 'Button link', 'url' ),
		) ),
		'footer' => array( 'Footer', 'More columns: Appearance → Widgets. Links: Appearance → Menus.', array(
			'footer_tone'  => array( 'Background', 'select', $c( 'footer_tone' ) ),
			'footer_text'  => array( 'Text under the site name', 'textarea' ),
			'footer_small' => array( 'Last line ({year} becomes the current year)', 'text' ),
			'to_top'       => array( 'Show a round button that takes visitors back to the top', 'checkbox' ),
		) ),
		'prices' => array( 'Prices and language', '', array(
			'currency'       => array( 'Currency sign', 'text' ),
			'currency_after' => array( 'Put the sign after the price (5,99 €)', 'checkbox' ),
			'decimal'        => array( 'Decimal sign', 'select', array( '.' => '5.99', ',' => '5,99' ) ),
			'language'       => array( 'Language of buttons and labels', 'select', array( 'auto' => 'Same as WordPress', 'en' => 'English', 'de' => 'Deutsch', 'es' => 'Español', 'fr' => 'Français', 'it' => 'Italiano', 'pt' => 'Português', 'nl' => 'Nederlands' ) ),
			'menu_page'      => array( 'Page with the full menu (search boxes lead there)', 'select', $pages ),
			'schema'         => array( 'Tell Google about menu items and questions', 'checkbox' ),
		) ),
		'form'   => array( 'Contact form', 'Add the form to a page with the Contact form block. All messages are also kept under Messages in the admin.', array(
			'form_to' => array( 'Send messages to this email address (empty = the address in Settings → General). Visitors never see it.', 'email' ),
		) ),
		'words'  => array( 'Your own words', 'Leave a field empty to use the standard word.', array() ),
		'ads'    => array( 'Ads and code', 'Ads load as soon as a visitor arrives. You can also place an Ad block anywhere on a page.', array(
			'ad_head'   => array( 'Code for every page (AdSense, Analytics)', 'code' ),
			'ad_1'      => array( 'Ad code 1', 'code' ),
			'ad_2'      => array( 'Ad code 2', 'code' ),
			'ad_3'      => array( 'Ad code 3', 'code' ),
			'ad_top'    => array( 'Under the header', 'select', $slots ),
			'ad_menu'   => array( 'Between menu cards', 'select', $slots ),
			'ad_every'  => array( 'Show one after this many cards', 'number' ),
			'ad_bottom' => array( 'Above the footer', 'select', $slots ),
			'ad_height' => array( 'Space kept free for each ad, in pixels (stops the page from jumping)', 'number' ),
		) ),
	);
	foreach ( msw_words() as $k => $w ) {
		$sections['words'][2][ 'w_' . $k ] = array( $w[0], 'text' );
	}

	$wp->add_panel( 'msw', array( 'title' => 'Menu website', 'priority' => 5, 'description' => 'Everything about the look of your site.' ) );
	$order = 0;
	foreach ( $sections as $id => $s ) {
		$wp->add_section( 'msw_' . $id, array( 'title' => $s[0], 'description' => $s[1], 'panel' => 'msw', 'priority' => ++$order ) );
		foreach ( $s[2] as $key => $f ) {
			$type = $f[1];
			if ( 'code' === $type && ! current_user_can( 'unfiltered_html' ) ) {
				continue;
			}
			$std = $defaults[ $key ] ?? ( 0 === strpos( $key, 'w_' ) ? '' : msw_opt( $key ) );
			$wp->add_setting( "msw[$key]", array(
				'default'           => $std,
				'capability'        => 'code' === $type ? 'unfiltered_html' : 'edit_theme_options',
				'sanitize_callback' => function ( $v ) use ( $type, $f, $std ) {
					switch ( $type ) {
						case 'design':
							return isset( msw_designs()[ $v ] ) ? $v : $std;
						case 'color':
							return sanitize_hex_color( $v ) ?: $std;
						case 'select':
							return isset( $f[2][ $v ] ) ? $v : $std;
						case 'checkbox':
							return $v ? 1 : 0;
						case 'number':
							return absint( $v );
						case 'url':
							return esc_url_raw( $v );
						case 'email':
							return sanitize_email( $v );
						case 'textarea':
							return sanitize_textarea_field( $v );
						case 'code':
							return (string) $v;
						default:
							return sanitize_text_field( $v );
					}
				},
			) );
			$args = array( 'label' => $f[0], 'section' => 'msw_' . $id, 'settings' => "msw[$key]" );
			if ( 'design' === $type ) {
				$wp->add_control( new MSW_Design_Control( $wp, "msw_$key", $args + array( 'description' => $f[2] ) ) );
			} elseif ( 'color' === $type ) {
				$wp->add_control( new WP_Customize_Color_Control( $wp, "msw_$key", $args ) );
			} else {
				$wp->add_control( "msw_$key", $args + array( 'type' => 'code' === $type ? 'textarea' : $type, 'choices' => 'select' === $type ? $f[2] : array() ) );
			}
		}
	}
} );

add_action( 'customize_controls_enqueue_scripts', function () {
	wp_enqueue_style( 'msw-admin', MSW_URL . '/assets/admin.css', array(), MSW_VERSION );
	wp_enqueue_script( 'msw-customize', MSW_URL . '/assets/customize.js', array( 'customize-controls' ), MSW_VERSION, true );
	wp_localize_script( 'msw-customize', 'mswDesigns', msw_designs() );
} );