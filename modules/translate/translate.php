<?php
/**
 * Modulo "Traduzioni": lingue del sito (cartella lang/) e traduzione dei testi con un servizio esterno.
 * Se è attivo Polylang le lingue le gestisce lui, e qui restano solo i testi.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/lang/data.php';
require_once __DIR__ . '/lang/polylang.php';
if ( 'own' === ad_lang_engine() ) {
	if ( ad_lang_on() ) {
		foreach ( array( 'url', 'query', 'front', 'widgets', 'admin' ) as $part ) {
			require_once __DIR__ . "/lang/$part.php";
		}
		// Le funzioni pll_* solo nelle pagine del sito: altrove si può attivare Polylang, che definisce le sue.
		if ( ad_lang_front() && ! wp_doing_ajax() && ! preg_match( '/wp-json|rest_route/', (string) ( $_SERVER['REQUEST_URI'] ?? '' ) ) && ! function_exists( 'pll_current_language' ) ) { // phpcs:ignore WordPress.Security
			require_once __DIR__ . '/lang/pll.php';
		}
	}
}
require_once __DIR__ . '/front.php';
if ( is_admin() ) {
	require_once __DIR__ . '/admin.php';
}
add_action(
	'rest_api_init',
	function () {
		require_once __DIR__ . '/rest.php';
		require_once __DIR__ . '/lang/rest.php';
		ad_tr_register_routes();
		ad_lang_register_routes();
	}
);

/** Una lingua principale e almeno un'altra. */
function ad_tr_ready() {
	return ad_lang_default() && count( ad_lang_list() ) > 1;
}

/** Lingue di destinazione: codice => nome e locale. */
function ad_tr_targets() {
	$out = array();
	foreach ( ad_lang_list() as $slug => $lang ) {
		if ( ad_lang_default() !== $slug ) {
			$out[ $slug ] = array(
				'name'   => $lang['name'],
				'locale' => $lang['locale'],
			);
		}
	}
	return $out;
}

/** Tipi di contenuto che si traducono e che hanno un pannello. */
function ad_tr_post_types() {
	$types = array_filter( get_post_types( array( 'show_ui' => true ), 'objects' ), 'ad_tr_is_type' );
	unset( $types['attachment'] );
	return $types;
}

function ad_tr_is_type( $type ) {
	return ad_lang_is_type( $type->name ) && ! in_array( $type->name, array( 'wp_block', 'wp_navigation', 'wp_template', 'wp_template_part' ), true );
}

/** Con Polylang gli eventi si traducono sempre; il resto si sceglie nelle sue impostazioni. */
add_filter(
	'pll_get_post_types',
	function ( $types ) {
		return $types + array( 'ad_event' => 'ad_event' );
	}
);
add_filter(
	'pll_get_taxonomies',
	function ( $types ) {
		return $types + array(
			'ad_event_cat' => 'ad_event_cat',
			'ad_event_tag' => 'ad_event_tag',
		);
	}
);

/* ---------- Eventi: date, stato e posti restano uguali in tutte le lingue ---------- */

add_action( 'ad_event_changed', 'ad_tr_sync_event' );

/** Riporta sulle traduzioni quello che non è testo: regole, orari, date spostate o annullate. */
function ad_tr_sync_event( $event_id ) {
	global $wpdb;
	if ( ! ad_tr_ready() || ad_lang_of( $event_id ) !== ad_lang_default() ) {
		return;
	}
	$text = array( 'ad_event_place', 'ad_event_price' );
	foreach ( ad_events_custom_fields() as $field ) {
		$text[] = 'ad_event_x_' . $field['key'];
	}
	foreach ( ad_lang_links( $event_id ) as $copy ) {
		if ( (int) $copy === (int) $event_id ) {
			continue;
		}
		$values = array();
		foreach ( array_diff( array_keys( ad_events_meta_fields() ), $text ) as $key ) {
			$values[ $key ] = get_post_meta( $event_id, $key, true );
		}
		ad_events_save_meta( $copy, $values );
		foreach ( ad_events_get_dates( $event_id ) as $row ) {
			$wpdb->update(
				ad_events_table(),
				array(
					'start_at' => $row->start_at,
					'end_at'   => $row->end_at,
					'status'   => $row->status,
					'seats'    => $row->seats,
					'edited'   => $row->edited,
				),
				array(
					'event_id' => $copy,
					'slot'     => $row->slot,
				)
			);
		}
		clean_post_cache( $copy );
	}
}

/** Elenco degli eventi: si tolgono quelli delle altre lingue. */
add_filter(
	'ad_events_where',
	function ( $where ) {
		global $wpdb;
		$lang = ad_lang_current();
		if ( ! $lang || ! ad_lang_is_type( 'ad_event' ) ) {
			return $where;
		}
		if ( 'polylang' === ad_lang_engine() ) {
			$where[] = $wpdb->prepare( "EXISTS (SELECT 1 FROM {$wpdb->term_relationships} lr WHERE lr.object_id = p.ID AND lr.term_taxonomy_id = %d)", (int) pll_current_language( 'term_taxonomy_id' ) );
		} elseif ( ad_lang_others( $lang ) ) {
			$where[] = "p.ID NOT IN (SELECT object_id FROM {$wpdb->term_relationships} WHERE term_taxonomy_id IN (" . implode( ',', array_map( 'intval', ad_lang_others( $lang ) ) ) . '))';
		}
		return $where;
	}
);

/** Lingua di un contenuto, per gli altri moduli. */
add_filter(
	'ad_post_language',
	function ( $lang, $post_id ) {
		return ad_lang_default() ? ad_lang_of( $post_id ) : $lang;
	},
	10,
	2
);

/** Una categoria scelta a mano in un elenco di eventi vale anche nelle altre lingue. */
add_filter(
	'ad_events_term',
	function ( $term ) {
		$to  = $term && ad_lang_current() ? ad_lang_get( $term->term_id, ad_lang_current(), 'term' ) : 0;
		$new = $to ? get_term( $to, 'ad_event_cat' ) : null;
		return $new instanceof WP_Term ? $new : $term;
	}
);
