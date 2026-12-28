<?php
/**
 * Modulo "Traduzioni": traduce i contenuti con un servizio esterno e li salva come traduzioni di Polylang.
 * Polylang tiene lingue, indirizzi, menu, selettore e hreflang; qui ci sono solo i testi.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/front.php';
if ( is_admin() ) {
	require_once __DIR__ . '/admin.php';
}
add_action(
	'rest_api_init',
	function () {
		require_once __DIR__ . '/rest.php';
		ad_tr_register_routes();
	}
);

/** Polylang acceso, con una lingua principale e almeno un'altra. */
function ad_tr_ready() {
	return function_exists( 'pll_insert_post' ) && pll_default_language() && count( pll_languages_list() ) > 1;
}

/** Lingue di destinazione: codice => nome e locale. */
function ad_tr_targets() {
	$out = array();
	foreach ( pll_languages_list( array( 'fields' => '' ) ) as $lang ) {
		if ( pll_default_language() !== $lang->slug ) {
			$out[ $lang->slug ] = array(
				'name'   => $lang->name,
				'locale' => $lang->locale,
			);
		}
	}
	return $out;
}

/** Tipi di contenuto che Polylang traduce e che hanno un pannello. */
function ad_tr_post_types() {
	$types = array_filter( get_post_types( array( 'show_ui' => true ), 'objects' ), 'ad_tr_is_type' );
	unset( $types['attachment'] );
	return $types;
}

function ad_tr_is_type( $type ) {
	return pll_is_translated_post_type( $type->name ) && ! in_array( $type->name, array( 'wp_block', 'wp_navigation', 'wp_template', 'wp_template_part' ), true );
}

/** Gli eventi si traducono sempre; il resto si sceglie nelle impostazioni di Polylang. */
add_filter(
	'pll_get_post_types',
	function ( $types ) {
		return $types + array( 'ad_event' => 'ad_event' );
	}
);
add_filter(
	'pll_get_taxonomies',
	function ( $types ) {
		return $types + array( 'ad_event_cat' => 'ad_event_cat' );
	}
);

/* ---------- Eventi: date, stato e posti restano uguali in tutte le lingue ---------- */

add_action( 'ad_event_changed', 'ad_tr_sync_event' );

/** Riporta sulle traduzioni quello che non è testo: regole, orari, date spostate o annullate. */
function ad_tr_sync_event( $event_id ) {
	global $wpdb;
	if ( ! ad_tr_ready() || pll_get_post_language( $event_id ) !== pll_default_language() ) {
		return;
	}
	$text = array( 'ad_event_place', 'ad_event_price' );
	foreach ( ad_events_custom_fields() as $field ) {
		$text[] = 'ad_event_x_' . $field['key'];
	}
	foreach ( pll_get_post_translations( $event_id ) as $copy ) {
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
