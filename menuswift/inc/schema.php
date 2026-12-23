<?php
/** Data for Google: menu with prices, and questions with answers. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function msw_json_ld( $data ) {
	if ( ! msw_opt( 'schema' ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return '';
	}
	return '<script type="application/ld+json">' . wp_json_encode( $data, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>';
}

function msw_currency_code() {
	return array( '$' => 'USD', '€' => 'EUR', '£' => 'GBP', '¥' => 'JPY', '₹' => 'INR', 'C$' => 'CAD', 'A$' => 'AUD', 'zł' => 'PLN', 'kr' => 'SEK', 'CHF' => 'CHF', 'R$' => 'BRL', '₺' => 'TRY' )[ msw_opt( 'currency' ) ] ?? '';
}

function msw_menu_schema( $items, $sections ) {
	static $seen = array(); // An item shown twice on a page is listed once.
	$code  = msw_currency_code();
	$parts = array();
	foreach ( $items as $i ) {
		if ( isset( $seen[ $i['id'] ] ) ) {
			continue;
		}
		$seen[ $i['id'] ] = 1;
		$x                = array( '@type' => 'MenuItem', 'name' => $i['name'] );
		if ( $i['d']['desc'] ) {
			$x['description'] = $i['d']['desc'];
		}
		$price = msw_number( msw_item_price( $i['d'] ) );
		if ( $price && $code ) {
			$x['offers'] = array( '@type' => 'Offer', 'price' => number_format( $price, 2, '.', '' ), 'priceCurrency' => $code );
		}
		if ( preg_match( '/^\d[\d.,]*$/', $i['d']['cal'] ) ) {
			$x['nutrition'] = array( '@type' => 'NutritionInformation', 'calories' => $i['d']['cal'] . ' calories' );
		}
		$parts[ $i['section'] ? $i['section']->name : '' ][] = $x;
	}
	if ( ! $parts ) {
		return '';
	}
	$menu = array( '@context' => 'https://schema.org', '@type' => 'Menu', 'name' => wp_strip_all_tags( get_the_title() ), 'inLanguage' => get_bloginfo( 'language' ) );
	foreach ( $parts as $name => $list ) {
		if ( '' === $name ) {
			$menu['hasMenuItem'] = $list;
		} else {
			$menu['hasMenuSection'][] = array( '@type' => 'MenuSection', 'name' => $name, 'hasMenuItem' => $list );
		}
	}
	return msw_json_ld( $menu );
}

function msw_faq_schema( $html ) {
	if ( ! preg_match_all( '#<details[^>]*>\s*<summary[^>]*>(.*?)</summary>(.*?)</details>#s', $html, $m, PREG_SET_ORDER ) ) {
		return '';
	}
	$list = array();
	foreach ( $m as $x ) {
		$list[] = array( '@type' => 'Question', 'name' => trim( html_entity_decode( wp_strip_all_tags( $x[1] ) ) ), 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => trim( wp_kses( $x[2], array( 'p' => array(), 'a' => array( 'href' => array() ), 'ul' => array(), 'ol' => array(), 'li' => array(), 'strong' => array(), 'em' => array(), 'br' => array() ) ) ) ) );
	}
	return msw_json_ld( array( '@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $list ) );
}