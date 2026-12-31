<?php
/** Settings: defaults, ready-made designs, fonts, words and colours. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Settings that belong to a design. Everything else belongs to the site. */
function msw_design_keys() {
	return array( 'color_primary', 'color_accent', 'color_bg', 'color_card', 'color_soft', 'color_dark', 'color_text', 'color_muted', 'color_border', 'font_heading', 'font_body', 'font_price', 'heading_weight', 'heading_case', 'radius', 'card_style', 'button_shape', 'header_layout', 'header_tone', 'footer_tone', 'price_style', 'photo_fit', 'photo_edge' );
}

function msw_defaults() {
	return array(
		'design'          => 'drive-in',
		'text_size'       => '16',
		'width'           => '1240',
		'header_sticky'   => 1,
		'header_name'     => '',
		'header_tagline'  => 1,
		'to_top'          => 1,
		'header_search'   => 0,
		'header_btn_text' => '',
		'header_btn_url'  => '',
		'footer_text'     => '',
		'footer_small'    => '',
		'currency'        => '$',
		'currency_after'  => 0,
		'decimal'         => '.',
		'language'        => 'auto',
		'menu_page'       => 0,
		'schema'          => 1,
		'form_to'         => '',
		'ad_head'         => '',
		'ad_1'            => '',
		'ad_2'            => '',
		'ad_3'            => '',
		'ad_top'          => 0,
		'ad_bottom'       => 0,
		'ad_menu'         => 0,
		'ad_every'        => 9,
		'ad_height'       => 280,
	);
}

/** All designs: the ones in the theme plus the ones added on this site. */
function msw_designs() {
	static $list = null;
	if ( null === $list ) {
		$list = array();
		foreach ( (array) glob( MSW_DIR . '/designs/*.json' ) as $file ) {
			$data = json_decode( (string) file_get_contents( $file ), true );
			if ( is_array( $data ) && ! empty( $data['name'] ) ) {
				$list[ basename( $file, '.json' ) ] = $data;
			}
		}
	}
	$own = get_option( 'msw_designs', array() );
	return $list + ( is_array( $own ) ? $own : array() );
}

/** Read one setting: the site's own value, then the design, then the default. */
function msw_opt( $key ) {
	$mods = get_theme_mod( 'msw', array() );
	if ( is_array( $mods ) && isset( $mods[ $key ] ) && '' !== $mods[ $key ] ) {
		return $mods[ $key ];
	}
	$defaults = msw_defaults();
	if ( isset( $defaults[ $key ] ) ) {
		return $defaults[ $key ];
	}
	$designs = msw_designs();
	$design  = is_array( $mods ) && ! empty( $mods['design'] ) ? $mods['design'] : $defaults['design'];
	if ( isset( $designs[ $design ][ $key ] ) ) {
		return $designs[ $design ][ $key ];
	}
	return $designs['drive-in'][ $key ] ?? '';
}

/**
 * The two lines next to the logo. Site name "Harbour Kitchen Menu Prices" with the short name "Harbour Kitchen"
 * gives "Harbour Kitchen" and "Menu Prices", so the full name is still read as one.
 */
function msw_header_name() {
	$full  = html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	$short = trim( (string) msw_opt( 'header_name' ) );
	$rest  = $short && 0 === stripos( $full, $short ) ? trim( substr( $full, strlen( $short ) ) ) : '';
	if ( ! $rest && msw_opt( 'header_tagline' ) ) {
		$rest = html_entity_decode( get_bloginfo( 'description' ), ENT_QUOTES );
	}
	return array( $short ? $short : $full, $rest );
}

/** Choices for the design settings: used by the settings screen and to check imported designs. */
function msw_choices( $key = '' ) {
	$c = array(
		'heading_weight' => array( '400' => 'Normal', '600' => 'Medium', '700' => 'Bold', '800' => 'Extra bold' ),
		'heading_case'   => array( 'none' => 'As typed', 'uppercase' => 'ALL CAPITALS' ),
		'radius'         => array( '0' => 'Square', '4' => 'Slightly round', '12' => 'Round', '16' => 'More round', '20' => 'Very round', '28' => 'Extra round' ),
		'card_style'     => array( 'plain' => 'Plain', 'outline' => 'Thin outline', 'thick' => 'Thick outline', 'shadow' => 'Soft shadow' ),
		'button_shape'   => array( 'round' => 'Pill', 'soft' => 'Rounded', 'square' => 'Square' ),
		'header_layout'  => array( 'center-nav' => 'Logo left, links in the middle', 'left-nav' => 'Logo left, links next to it', 'center-logo' => 'Logo in the middle, links below' ),
		'header_tone'    => array( 'card' => 'White', 'page' => 'Same as page', 'brand' => 'Main colour', 'dark' => 'Dark' ),
		'footer_tone'    => array( 'soft' => 'Soft', 'page' => 'Same as page', 'brand' => 'Main colour', 'dark' => 'Dark' ),
		'price_style'    => array( 'plain' => 'Plain', 'badge' => 'In a box', 'solid' => 'Solid colour box' ),
		'photo_fit'      => array( 'contain' => 'Show whole photo (never cut off)', 'cover' => 'Fill the box (edges may be cut off)' ),
		'photo_edge'     => array( 'full' => 'Photo touches the card edge', 'inset' => 'Space around the photo' ),
	);
	return $key ? ( $c[ $key ] ?? array() ) : $c;
}

/** name => [ label, css family, weights ]. Files are in assets/fonts. */
function msw_fonts() {
	return array(
		'system'              => array( 'System font (fastest)', 'system-ui,-apple-system,"Segoe UI",Roboto,sans-serif', '' ),
		'alatsi'              => array( 'Alatsi', '"Alatsi",sans-serif', '400' ),
		'bricolage-grotesque' => array( 'Bricolage Grotesque', '"Bricolage Grotesque",sans-serif', '200 800' ),
		'dm-sans'             => array( 'DM Sans', '"DM Sans",sans-serif', '100 1000' ),
		'fredoka'             => array( 'Fredoka', '"Fredoka",sans-serif', '300 700' ),
		'instrument-sans'     => array( 'Instrument Sans', '"Instrument Sans",sans-serif', '400 700' ),
		'inter'               => array( 'Inter', '"Inter",sans-serif', '100 900' ),
		'jetbrains-mono'      => array( 'JetBrains Mono', '"JetBrains Mono",monospace', '100 800' ),
		'montserrat'          => array( 'Montserrat', '"Montserrat",sans-serif', '100 900' ),
		'nunito'              => array( 'Nunito', '"Nunito",sans-serif', '200 1000' ),
		'oswald'              => array( 'Oswald', '"Oswald",sans-serif', '200 700' ),
		'playfair-display'    => array( 'Playfair Display', '"Playfair Display",serif', '400 900' ),
		'plus-jakarta-sans'   => array( 'Plus Jakarta Sans', '"Plus Jakarta Sans",sans-serif', '200 800' ),
		'public-sans'         => array( 'Public Sans', '"Public Sans",sans-serif', '100 900' ),
		'roboto-condensed'    => array( 'Roboto Condensed', '"Roboto Condensed",sans-serif', '100 900' ),
	);
}

/** Keep only known, valid design values. */
function msw_clean_design( $in ) {
	$out = array(
		'name'  => sanitize_text_field( (string) ( $in['name'] ?? '' ) ),
		'about' => sanitize_text_field( (string) ( $in['about'] ?? '' ) ),
	);
	foreach ( msw_design_keys() as $k ) {
		if ( ! isset( $in[ $k ] ) || ! is_scalar( $in[ $k ] ) ) {
			continue;
		}
		$v = (string) $in[ $k ];
		if ( 0 === strpos( $k, 'color_' ) ) {
			$v = sanitize_hex_color( $v );
		} elseif ( 0 === strpos( $k, 'font_' ) ) {
			$v = isset( msw_fonts()[ $v ] ) ? $v : '';
		} else {
			$v = isset( msw_choices( $k )[ $v ] ) ? $v : '';
		}
		if ( $v || '0' === $v ) {
			$out[ $k ] = $v;
		}
	}
	return $out;
}

/** Black or white, whichever is easier to read on this colour. */
function msw_on( $hex ) {
	return msw_contrast( $hex, '#ffffff' ) >= 4.5 || msw_contrast( $hex, '#ffffff' ) >= msw_contrast( $hex, '#161616' ) ? '#ffffff' : '#161616';
}

function msw_luminance( $hex ) {
	$hex = ltrim( (string) $hex, '#' );
	if ( 3 === strlen( $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}
	$l = 0;
	foreach ( array( 0.2126, 0.7152, 0.0722 ) as $i => $w ) {
		$c  = hexdec( substr( $hex, $i * 2, 2 ) ) / 255;
		$l += $w * ( $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 ) );
	}
	return $l;
}

function msw_contrast( $a, $b ) {
	$a = msw_luminance( $a );
	$b = msw_luminance( $b );
	return ( max( $a, $b ) + 0.05 ) / ( min( $a, $b ) + 0.05 );
}

/** The chosen look as CSS variables plus the needed @font-face rules. */
function msw_design_css() {
	$css  = '';
	$done = array();
	foreach ( array( 'body', 'heading', 'price' ) as $role ) {
		$slug = msw_opt( 'font_' . $role );
		$font = msw_fonts()[ $slug ] ?? msw_fonts()['system'];
		if ( $font[2] && ! isset( $done[ $slug ] ) ) {
			$done[ $slug ] = 1;
			$family        = strtok( $font[1], ',' );
			$css          .= "@font-face{font-family:{$family};font-weight:{$font[2]};font-display:swap;src:url(" . MSW_URL . "/assets/fonts/{$slug}-latin-ext.woff2) format('woff2');unicode-range:U+0100-02BA,U+02BD-02C5,U+02C7-02CC,U+02CE-02D7,U+02DD-02FF,U+0304,U+0308,U+0329,U+1D00-1DBF,U+1E00-1E9F,U+1EF2-1EFF,U+2020,U+20A0-20AB,U+20AD-20C0,U+2113,U+2C60-2C7F,U+A720-A7FF}";
			$css          .= "@font-face{font-family:{$family};font-weight:{$font[2]};font-display:swap;src:url(" . MSW_URL . "/assets/fonts/{$slug}-latin.woff2) format('woff2');unicode-range:U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD}";
		}
	}
	$v = array();
	foreach ( array( 'primary', 'accent', 'bg', 'card', 'soft', 'dark', 'text', 'muted', 'border' ) as $c ) {
		$v[ $c ] = sanitize_hex_color( msw_opt( 'color_' . $c ) ) ?: '#333333';
	}
	$v['on-primary'] = msw_on( $v['primary'] );
	$v['on-accent']  = msw_on( $v['accent'] );
	$v['on-dark']    = msw_on( $v['dark'] );
	$v['font']       = ( msw_fonts()[ msw_opt( 'font_body' ) ] ?? msw_fonts()['system'] )[1];
	$v['head']       = ( msw_fonts()[ msw_opt( 'font_heading' ) ] ?? msw_fonts()['system'] )[1];
	$v['num']        = ( msw_fonts()[ msw_opt( 'font_price' ) ] ?? msw_fonts()['system'] )[1];
	$v['hw']         = absint( msw_opt( 'heading_weight' ) );
	$v['case']       = 'uppercase' === msw_opt( 'heading_case' ) ? 'uppercase' : 'none';
	$v['r']          = absint( msw_opt( 'radius' ) ) . 'px';
	$v['br']         = array( 'round' => '999px', 'soft' => '10px', 'square' => '2px' )[ msw_opt( 'button_shape' ) ] ?? '999px';
	$v['w']          = max( 720, absint( msw_opt( 'width' ) ) ) . 'px';
	$v['fs']         = max( 14, min( 20, absint( msw_opt( 'text_size' ) ) ) ) . 'px';
	$v['fit']        = 'contain' === msw_opt( 'photo_fit' ) ? 'contain' : 'cover';
	$v['ad']         = absint( msw_opt( 'ad_height' ) ) . 'px';
	$css            .= ':root{';
	foreach ( $v as $k => $val ) {
		$css .= "--msw-{$k}:{$val};";
	}
	return $css . '}';
}

/** Classes that switch between looks. Used on <body> and in the editor. */
function msw_look_classes() {
	return 'msw-c-' . sanitize_html_class( msw_opt( 'card_style' ) ) . ' msw-p-' . sanitize_html_class( msw_opt( 'price_style' ) ) . ' msw-e-' . sanitize_html_class( msw_opt( 'photo_edge' ) );
}

/** Words shown to visitors. Order of languages: en, de, es, fr, it, pt, nl. */
function msw_words() {
	return array(
		'all'         => array( 'All items', 'Alle', 'Todo', 'Tout', 'Tutto', 'Tudo', 'Alles' ),
		'search'      => array( 'Search the menu', 'Menü durchsuchen', 'Buscar en el menú', 'Rechercher dans le menu', 'Cerca nel menu', 'Pesquisar no menu', 'Zoek in het menu' ),
		'find'        => array( 'Search', 'Suchen', 'Buscar', 'Rechercher', 'Cerca', 'Pesquisar', 'Zoeken' ),
		'sort'        => array( 'Sort by', 'Sortieren', 'Ordenar', 'Trier par', 'Ordina', 'Ordenar', 'Sorteren' ),
		'featured'    => array( 'Featured', 'Empfohlen', 'Destacados', 'Sélection', 'In evidenza', 'Destaques', 'Aanbevolen' ),
		'low'         => array( 'Price: low to high', 'Preis aufsteigend', 'Precio: menor a mayor', 'Prix croissant', 'Prezzo crescente', 'Preço: menor para maior', 'Prijs laag-hoog' ),
		'high'        => array( 'Price: high to low', 'Preis absteigend', 'Precio: mayor a menor', 'Prix décroissant', 'Prezzo decrescente', 'Preço: maior para menor', 'Prijs hoog-laag' ),
		'name'        => array( 'Name A–Z', 'Name A–Z', 'Nombre A–Z', 'Nom A–Z', 'Nome A–Z', 'Nome A–Z', 'Naam A–Z' ),
		'details'     => array( 'Details', 'Details', 'Detalles', 'Détails', 'Dettagli', 'Detalhes', 'Details' ),
		'close'       => array( 'Close', 'Schließen', 'Cerrar', 'Fermer', 'Chiudi', 'Fechar', 'Sluiten' ),
		'item'        => array( 'Menu item', 'Produkt', 'Producto', 'Produit', 'Prodotto', 'Produto', 'Product' ),
		'category'    => array( 'Category', 'Kategorie', 'Categoría', 'Catégorie', 'Categoria', 'Categoria', 'Categorie' ),
		'price'       => array( 'Price', 'Preis', 'Precio', 'Prix', 'Prezzo', 'Preço', 'Prijs' ),
		'from'        => array( 'From', 'Ab', 'Desde', 'Dès', 'Da', 'A partir de', 'Vanaf' ),
		'cal'         => array( 'cal', 'kcal', 'kcal', 'kcal', 'kcal', 'kcal', 'kcal' ),
		'calories'    => array( 'Calories', 'Kalorien', 'Calorías', 'Calories', 'Calorie', 'Calorias', 'Calorieën' ),
		'count'       => array( '{x} of {y} items', '{x} von {y} Produkten', '{x} de {y} productos', '{x} sur {y} produits', '{x} di {y} prodotti', '{x} de {y} produtos', '{x} van {y} producten' ),
		'none'        => array( 'Nothing found. Try another word.', 'Nichts gefunden. Versuche ein anderes Wort.', 'Sin resultados. Prueba otra palabra.', 'Aucun résultat. Essayez un autre mot.', 'Nessun risultato. Prova un’altra parola.', 'Nada encontrado. Tente outra palavra.', 'Niets gevonden. Probeer een ander woord.' ),
		'nutrition'   => array( 'Nutrition', 'Nährwerte', 'Información nutricional', 'Valeurs nutritionnelles', 'Valori nutrizionali', 'Informação nutricional', 'Voedingswaarde' ),
		'ingredients' => array( 'Ingredients', 'Zutaten', 'Ingredientes', 'Ingrédients', 'Ingredienti', 'Ingredientes', 'Ingrediënten' ),
		'allergens'   => array( 'Allergens', 'Allergene', 'Alérgenos', 'Allergènes', 'Allergeni', 'Alergénios', 'Allergenen' ),
		'calc_add'    => array( 'Add', 'Hinzufügen', 'Añadir', 'Ajouter', 'Aggiungi', 'Adicionar', 'Toevoegen' ),
		'calc_remove' => array( 'Remove', 'Entfernen', 'Quitar', 'Retirer', 'Rimuovi', 'Remover', 'Verwijderen' ),
		'calc_clear'  => array( 'Clear all', 'Alles löschen', 'Borrar todo', 'Tout effacer', 'Cancella tutto', 'Limpar tudo', 'Alles wissen' ),
		'g_guests'    => array( 'Guests', 'Gäste', 'Invitados', 'Invités', 'Ospiti', 'Convidados', 'Gasten' ),
		'g_kind'      => array( 'Type of meal', 'Art des Essens', 'Tipo de comida', 'Type de repas', 'Tipo di pasto', 'Tipo de refeição', 'Soort maaltijd' ),
		'g_pack'      => array( 'Recommended packages', 'Empfohlene Pakete', 'Paquetes recomendados', 'Formules conseillées', 'Pacchetti consigliati', 'Pacotes recomendados', 'Aanbevolen pakketten' ),
		'g_food'      => array( 'Food', 'Essen', 'Comida', 'Repas', 'Cibo', 'Comida', 'Eten' ),
		'g_total'     => array( 'Estimated total', 'Geschätzte Summe', 'Total estimado', 'Total estimé', 'Totale stimato', 'Total estimado', 'Geschat totaal' ),
		'g_person'    => array( 'Per person', 'Pro Person', 'Por persona', 'Par personne', 'A persona', 'Por pessoa', 'Per persoon' ),
		'updated'     => array( 'Updated', 'Aktualisiert', 'Actualizado', 'Mis à jour', 'Aggiornato', 'Atualizado', 'Bijgewerkt' ),
		'menu'        => array( 'Menu', 'Menü', 'Menú', 'Menu', 'Menu', 'Menu', 'Menu' ),
		'skip'        => array( 'Skip to content', 'Zum Inhalt', 'Ir al contenido', 'Aller au contenu', 'Vai al contenuto', 'Ir para o conteúdo', 'Naar inhoud' ),
		'top'         => array( 'Back to top', 'Nach oben', 'Volver arriba', 'Haut de page', 'Torna su', 'Voltar ao topo', 'Naar boven' ),
		'read'        => array( 'Read more', 'Weiterlesen', 'Leer más', 'Lire la suite', 'Leggi tutto', 'Ler mais', 'Lees meer' ),
		'notfound'    => array( 'This page was not found', 'Seite nicht gefunden', 'Página no encontrada', 'Page introuvable', 'Pagina non trovata', 'Página não encontrada', 'Pagina niet gevonden' ),
		'form_name'    => array( 'Your name', 'Dein Name', 'Tu nombre', 'Votre nom', 'Il tuo nome', 'O seu nome', 'Je naam' ),
		'form_email'   => array( 'Your email', 'Deine E-Mail', 'Tu correo electrónico', 'Votre e-mail', 'La tua email', 'O seu e-mail', 'Je e-mailadres' ),
		'form_topic'   => array( 'Topic', 'Thema', 'Tema', 'Sujet', 'Argomento', 'Assunto', 'Onderwerp' ),
		'form_message' => array( 'Your message', 'Deine Nachricht', 'Tu mensaje', 'Votre message', 'Il tuo messaggio', 'A sua mensagem', 'Je bericht' ),
		'form_send'    => array( 'Send message', 'Nachricht senden', 'Enviar mensaje', 'Envoyer', 'Invia messaggio', 'Enviar mensagem', 'Bericht versturen' ),
		'form_done'    => array( 'Thank you. Your message has been sent.', 'Danke. Deine Nachricht wurde gesendet.', 'Gracias. Tu mensaje se ha enviado.', 'Merci. Votre message a été envoyé.', 'Grazie. Il tuo messaggio è stato inviato.', 'Obrigado. A sua mensagem foi enviada.', 'Bedankt. Je bericht is verzonden.' ),
		'form_error'   => array( 'Your message was not sent. Please go back, check your name, email and message, or try again later.', 'Deine Nachricht wurde nicht gesendet. Bitte gehe zurück, prüfe Name, E-Mail und Nachricht oder versuche es später noch einmal.', 'Tu mensaje no se ha enviado. Vuelve atrás, revisa tu nombre, correo y mensaje, o inténtalo más tarde.', 'Votre message n’a pas été envoyé. Revenez en arrière, vérifiez votre nom, e-mail et message, ou réessayez plus tard.', 'Il messaggio non è stato inviato. Torna indietro, controlla nome, email e messaggio o riprova più tardi.', 'A sua mensagem não foi enviada. Volte atrás, verifique o nome, o e-mail e a mensagem, ou tente mais tarde.', 'Je bericht is niet verzonden. Ga terug, controleer je naam, e-mailadres en bericht, of probeer het later opnieuw.' ),
		'results'     => array( 'Results for “{q}”', 'Ergebnisse für „{q}“', 'Resultados de “{q}”', 'Résultats pour « {q} »', 'Risultati per “{q}”', 'Resultados para “{q}”', 'Resultaten voor “{q}”' ),
	);
}

function msw_word( $key ) {
	$own = msw_opt( 'w_' . $key );
	if ( $own ) {
		return $own;
	}
	$langs = array( 'en', 'de', 'es', 'fr', 'it', 'pt', 'nl' );
	$lang  = msw_opt( 'language' );
	$lang  = 'auto' === $lang ? substr( get_locale(), 0, 2 ) : $lang;
	$i     = array_search( $lang, $langs, true );
	return msw_words()[ $key ][ false === $i ? 0 : $i ] ?? '';
}

/** 5.99 becomes $5.99. Text such as "Free" or "4.49 – 5.99" also works. */
function msw_price( $value ) {
	$value = trim( (string) $value );
	if ( '' === $value ) {
		return '';
	}
	$sign = msw_opt( 'currency' );
	if ( $sign && false !== strpos( $value, $sign ) ) {
		return $value;
	}
	return preg_replace_callback(
		'/\d+(?:[.,]\d+)?/',
		function ( $m ) use ( $sign ) {
			$m[0] = preg_replace( '/([.,]\d)$/', '${1}0', $m[0] ); // Spreadsheets turn 5.20 into 5.2.
			$n    = str_replace( array( '.', ',' ), msw_opt( 'decimal' ), $m[0] );
			return msw_opt( 'currency_after' ) ? $n . "\u{00A0}" . $sign : $sign . $n;
		},
		$value
	);
}

/** First number in a price, for sorting and Google. */
function msw_number( $value ) {
	return preg_match( '/\d+(?:[.,]\d+)?/', (string) $value, $m ) ? (float) str_replace( ',', '.', $m[0] ) : 0.0;
}

function msw_icon( $name ) {
	static $icons = null;
	if ( null === $icons ) {
		$icons = require MSW_DIR . '/inc/icons.php';
	}
	return isset( $icons[ $name ] ) ? '<svg class="msw-i" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $icons[ $name ] . '</svg>' : '';
}