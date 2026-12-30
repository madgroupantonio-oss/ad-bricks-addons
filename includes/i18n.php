<?php
/**
 * Il plugin è scritto in italiano. Quando WordPress lavora in inglese (en_US, en_GB...) i testi
 * escono in inglese: quelli PHP da includes/lang-en.php, i pannelli dai file *.en.js, la guida da
 * guide-en.html. Nell'amministrazione vale la lingua del profilo, sul sito quella del sito.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Vero se ora i testi vanno in inglese. */
function ad_addons_english_on() {
	// Le scritte degli eventi per i visitatori possono avere una lingua diversa da quella di WordPress.
	$events = function_exists( 'ad_events_lang' ) ? ad_events_lang() : '';
	return $events ? 'en' === $events : 0 === strpos( determine_locale(), 'en' );
}

/** Testi italiani => inglesi. */
function ad_addons_english_words() {
	static $words = null;
	if ( null === $words ) {
		$words = require AD_ADDONS_DIR . 'includes/lang-en.php';
	}
	return $words;
}

/** Il testo italiano di partenza, se quello dato è una nostra traduzione. */
function ad_addons_italian( $text ) {
	$found = array_search( $text, ad_addons_english_words(), true );
	return false === $found ? $text : $found;
}

/** Dopo i testi scritti in Traduzioni (10) e quelli degli eventi (20): qui arriva solo ciò che è rimasto in italiano. */
add_filter(
	'gettext_ad-bricks-addons',
	function ( $translated, $text ) {
		return $translated === $text && ad_addons_english_on() ? ( ad_addons_english_words()[ $text ] ?? $translated ) : $translated;
	},
	30,
	2
);
add_filter(
	'ngettext_ad-bricks-addons',
	function ( $translated, $single, $plural, $number ) {
		if ( ! in_array( $translated, array( $single, $plural ), true ) || ! ad_addons_english_on() ) {
			return $translated;
		}
		return ad_addons_english_words()[ 1 === (int) $number ? $single : $plural ] ?? $translated;
	},
	30,
	4
);

/** Indirizzo del pannello di un modulo, nella lingua di chi lo apre. */
function ad_addons_panel_url( $module ) {
	return AD_ADDONS_URL . "modules/{$module}/build/{$module}" . ( ad_addons_english_on() ? '.en' : '' ) . '.js';
}

/**
 * Un'impostazione salvata con il testo di serie segue la lingua, una cambiata dall'utente resta com'è.
 * Il testo di serie si salva sempre in italiano: lo legge così anche chi ha un'altra lingua.
 */
add_filter(
	'ad_addons_get',
	function ( $value, $key ) {
		if ( ! is_string( $value ) || '' === $value || ! ad_addons_english_on() ) {
			return $value;
		}
		$english = ad_addons_english_words()[ str_replace( "\r", '', $value ) ] ?? '';
		return '' !== $english && ad_addons_field_default( $key ) === $english ? $english : $value;
	},
	5,
	2
);

function ad_addons_field_default( $key ) {
	foreach ( ad_addons_fields( true ) as $field ) {
		if ( $field['key'] === $key ) {
			return $field['default'];
		}
	}
	return null;
}

/** La descrizione nell'elenco dei plugin sta nell'intestazione del file, che WordPress traduce solo con i file .mo. */
add_filter(
	'all_plugins',
	function ( $plugins ) {
		$file = plugin_basename( AD_ADDONS_DIR . 'ad-bricks-addons.php' );
		if ( isset( $plugins[ $file ] ) ) {
			$plugins[ $file ]['Description'] = __( 'Tutto ciò che ho sempre desiderato dai plugin WordPress, racchiuso in un unico kit.', 'ad-bricks-addons' );
		}
		return $plugins;
	}
);
