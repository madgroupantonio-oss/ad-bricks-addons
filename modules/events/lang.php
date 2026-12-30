<?php
/**
 * Lingua delle scritte che vede chi visita il sito: etichette, pulsanti, date,
 * modulo di prenotazione ed email. L'inglese sta in includes/lang-en.php.
 *
 * Non dipende dalla lingua di WordPress: un sito in francese può avere
 * WordPress in inglese. Le traduzioni scritte in Traduzioni vincono su queste.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Lingua da usare ora: "fr", "it", "en" oppure '' per seguire WordPress. */
function ad_events_lang() {
	if ( empty( $GLOBALS['ad_events_visitor'] ) ) {
		return '';
	}
	// Con più lingue decide la pagina, non l'impostazione.
	$locale = '';
	if ( function_exists( 'ad_lang_on' ) && ad_lang_on() && count( ad_lang_list() ) > 1 ) {
		$locale = (string) ( ad_lang_list()[ ad_lang_current() ]['locale'] ?? '' );
	} elseif ( function_exists( 'pll_current_language' ) && function_exists( 'pll_languages_list' ) && count( pll_languages_list() ) > 1 ) {
		$locale = (string) pll_current_language( 'locale' );
	}
	if ( $locale ) {
		$lang = substr( $locale, 0, 2 );
		return isset( ad_events_lang_names()[ $lang ] ) ? $lang : '';
	}
	// Letta direttamente: ad_addons_get prepara i campi, che passano di nuovo da qui.
	$options = get_option( 'ad_addons_options', array() );
	$set     = is_array( $options ) ? (string) ( $options['events_lang'] ?? '' ) : '';
	if ( isset( ad_events_lang_names()[ $set ] ) ) {
		return $set;
	}
	// Chi gestisce il sito può averlo in un'altra lingua: le email che partono da lui restano in quella del sito.
	$site = substr( get_locale(), 0, 2 );
	return 'fr' === $site || ( isset( ad_events_lang_names()[ $site ] ) && 0 !== strpos( determine_locale(), $site ) ) ? $site : '';
}

/** Esegue una funzione che prepara testo per i visitatori. */
function ad_events_for_visitor( $callback ) {
	$before                       = $GLOBALS['ad_events_visitor'] ?? false;
	$GLOBALS['ad_events_visitor'] = true;
	try {
		return $callback();
	} finally {
		$GLOBALS['ad_events_visitor'] = $before;
	}
}

add_action(
	'template_redirect',
	function () {
		// Nell'editor di Bricks i nomi dei controlli restano in italiano: lì parlano solo gli elementi.
		if ( ad_addons_is_builder() ) {
			return;
		}
		$GLOBALS['ad_events_visitor'] = true;
		foreach ( array( get_post_type_object( 'ad_event' ), get_taxonomy( 'ad_event_cat' ), get_taxonomy( 'ad_event_tag' ) ) as $thing ) {
			foreach ( array( 'name', 'singular_name' ) as $key ) {
				if ( $thing && ad_events_lang() ) {
					$thing->labels->$key = translate( ad_addons_italian( $thing->labels->$key ), 'ad-bricks-addons' ); // phpcs:ignore WordPress.WP.I18n -- testi già nel plugin.
				}
			}
		}
	},
	0
);

/** Parole italiane => francesi. */
function ad_events_words() {
	static $words = null;
	if ( null === $words ) {
		$words = require __DIR__ . '/lang-fr.php';
	}
	return $words;
}

function ad_events_gettext( $translated, $text ) {
	if ( $translated !== $text || 'fr' !== ad_events_lang() ) {
		return $translated;
	}
	return ad_events_words()[ $text ] ?? $translated;
}
// Dopo il modulo Traduzioni (10): quello che ha scritto l'utente vince.
add_filter( 'gettext_ad-bricks-addons', 'ad_events_gettext', 20, 2 );
add_filter(
	'ngettext_ad-bricks-addons',
	function ( $translated, $single, $plural, $number ) {
		// In francese anche lo zero è singolare.
		$text = (int) $number < 2 ? $single : $plural;
		return in_array( $translated, array( $single, $plural ), true ) && 'fr' === ad_events_lang() ? ( ad_events_words()[ $text ] ?? $translated ) : $translated;
	},
	20,
	4
);

/** Testo di un'email. Quello di serie segue la lingua, quello cambiato dall'utente resta com'è. */
function ad_events_mail_template( $key ) {
	$text = str_replace( "\r", '', (string) ad_addons_get( $key ) );
	return 'fr' === ad_events_lang() ? ( ad_events_words()[ trim( $text ) ] ?? $text ) : $text;
}

/** Nomi di giorni e mesi, da domenica e da gennaio. */
function ad_events_lang_names() {
	return array(
		'it' => array(
			'l' => array( 'domenica', 'lunedì', 'martedì', 'mercoledì', 'giovedì', 'venerdì', 'sabato' ),
			'D' => array( 'dom', 'lun', 'mar', 'mer', 'gio', 'ven', 'sab' ),
			'F' => array( 'gennaio', 'febbraio', 'marzo', 'aprile', 'maggio', 'giugno', 'luglio', 'agosto', 'settembre', 'ottobre', 'novembre', 'dicembre' ),
			'M' => array( 'gen', 'feb', 'mar', 'apr', 'mag', 'giu', 'lug', 'ago', 'set', 'ott', 'nov', 'dic' ),
		),
		'en' => array(
			'l' => array( 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday' ),
			'D' => array( 'Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat' ),
			'F' => array( 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December' ),
			'M' => array( 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec' ),
		),
		'fr' => array(
			'l' => array( 'dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi' ),
			'D' => array( 'dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.' ),
			'F' => array( 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre' ),
			'M' => array( 'janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.' ),
		),
	);
}

/** Mette nel formato i nomi già scritti nella lingua scelta: wp_date userebbe quelli di WordPress. */
function ad_events_lang_format( DateTime $date, $format ) {
	$lang  = ad_events_lang();
	$names = ad_events_lang_names()[ $lang ] ?? null;
	if ( ! $names ) {
		return $format;
	}
	return preg_replace_callback(
		'/\\\\.|[lDFM]|j(?= [FM])/su',
		function ( $m ) use ( $names, $date, $lang ) {
			if ( 'j' === $m[0] ) {
				return 'fr' === $lang && '1' === $date->format( 'j' ) ? '1\e\r' : 'j';
			}
			if ( ! isset( $names[ $m[0] ] ) ) {
				return $m[0];
			}
			$n = in_array( $m[0], array( 'l', 'D' ), true ) ? (int) $date->format( 'w' ) : (int) $date->format( 'n' ) - 1;
			return addcslashes( $names[ $m[0] ][ $n ], 'A..Za..z' );
		},
		$format
	);
}
