<?php
/**
 * Corregge gli eventi già importati, senza importarli di nuovo.
 * Un campo cambia solo se è ancora uguale a come l'aveva scritto l'importazione:
 * quello che è stato modificato a mano resta com'è.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery

/** Paesi che finiscono negli indirizzi importati. */
function ad_em_countries( $units ) {
	$out = array();
	foreach ( $units as $unit ) {
		$row = ad_em_place_row( $unit['main']->location_id );
		if ( $row ) {
			$out[] = ad_em_place_country( $row );
		}
	}
	return array_values( array_unique( array_filter( $out ) ) );
}

/** Quello che c'è da correggere: numeri ed eventi da guardare a mano. */
function ad_em_repair_plan( $units, $done ) {
	$out  = array(
		'places'  => 0,
		'times'   => 0,
		'country' => 0,
		'check'   => array(),
	);
	foreach ( array_intersect_key( $done, $units ) as $key => $id ) {
		$place           = ad_em_repair_place( $id, $units[ $key ] );
		$times           = ad_em_repair_times( $id, $units[ $key ] );
		$out['places']  += $place['slashes'] ? 1 : 0;
		$out['country'] += $place['country'] ? 1 : 0;
		$out['times']   += $times['fix'] ? 1 : 0;
		if ( $times['check'] ) {
			$out['check'][] = array(
				'name' => ad_events_plain( get_the_title( $id ) ),
				'url'  => admin_url( 'admin.php?page=ad-events&evento=' . $id ),
			);
		}
	}
	return $out;
}

/**
 * Corregge finché c'è tempo: il pannello richiama finché non è finito.
 *
 * @return array fixed, finished.
 */
function ad_em_repair( $seconds = 8 ) {
	$start = microtime( true );
	$units = ad_em_units()['units'];
	$leave = ! empty( ad_em_state()['nocountry'] );
	$fixed = 0;
	foreach ( array_intersect_key( ad_em_done(), $units ) as $key => $id ) {
		$place  = ad_em_repair_place( $id, $units[ $key ] );
		$times  = ad_em_repair_times( $id, $units[ $key ] );
		$values = $leave ? $place['short'] : $place['clean'];
		if ( ! $values && ! $times['fix'] ) {
			continue;
		}
		if ( microtime( true ) - $start > $seconds ) {
			return array(
				'fixed'    => $fixed,
				'finished' => false,
			);
		}
		$parts = get_post_meta( $id, '_ad_em_place', true );
		if ( is_array( $parts ) && isset( $values['ad_event_address'] ) && ( $parts['of'] ?? '' ) === ad_event_meta( $id, 'address' ) ) {
			update_post_meta( $id, '_ad_em_place', wp_slash( array( 'of' => $values['ad_event_address'] ) + ad_em_place_parts( ad_em_place_row( $units[ $key ]['main']->location_id ) ) ) );
		}
		ad_em_repair_save( $id, $values, $times );
		++$fixed;
	}
	return array(
		'fixed'    => $fixed,
		'finished' => true,
	);
}

/**
 * Nome e indirizzo da riscrivere.
 *
 * @return array slashes e country (c'è qualcosa da togliere), clean (campi senza barre), short (anche senza paese).
 */
function ad_em_repair_place( $id, $unit ) {
	$out = array(
		'slashes' => false,
		'country' => false,
		'clean'   => array(),
		'short'   => array(),
	);
	$raw = ad_em_place_row( $unit['main']->location_id, true );
	$row = ad_em_place_row( $unit['main']->location_id );
	if ( ! $row ) {
		return $out;
	}
	$name = ad_event_meta( $id, 'place' );
	$good = sanitize_text_field( $row->location_name );
	if ( $name !== $good && sanitize_text_field( $raw->location_name ) === $name ) {
		$out['slashes']                 = true;
		$out['clean']['ad_event_place'] = $good;
		$out['short']['ad_event_place'] = $good;
	}
	// Il nome del paese dipende dalla lingua che il sito aveva durante l'importazione.
	$countries = array( '' );
	foreach ( array( get_locale(), 'it_IT', 'en_US', 'fr_FR' ) as $locale ) {
		$countries[] = ad_em_country( $row, $locale );
	}
	$now   = ad_event_meta( $id, 'address' );
	$short = sanitize_text_field( ad_em_address( $row ) );
	foreach ( array_unique( $countries ) as $country ) {
		$clean = sanitize_text_field( ad_em_address( $row, $country ) );
		$dirty = sanitize_text_field( ad_em_address( $raw, $country ) );
		if ( '' === $now || ! in_array( $now, array( $clean, $dirty ), true ) ) {
			continue;
		}
		if ( $now !== $clean ) {
			$out['slashes']                   = true;
			$out['clean']['ad_event_address'] = $clean;
		}
		// Un luogo con il solo paese resta com'è.
		if ( '' !== $short && $now !== $short ) {
			$out['country']                   = '' !== $country;
			$out['short']['ad_event_address'] = $short;
		}
		break;
	}
	return $out;
}

/** La stessa riga come la leggeva l'importazione di prima: tutto il giorno, senza orari. */
function ad_em_flagged( $row ) {
	$old = clone $row;
	if ( ad_em_flag_only( $row ) ) {
		$old->event_start_time = '00:00:00';
		$old->event_end_time   = '23:59:59';
	}
	return $old;
}

/**
 * Orari persi negli eventi segnati "tutto il giorno".
 *
 * @return array fix, check (cambiato a mano), values (campi), rows (id della data => inizio e fine).
 */
function ad_em_repair_times( $id, $unit ) {
	$out  = array(
		'fix'    => false,
		'check'  => false,
		'values' => array(),
		'rows'   => array(),
	);
	$rows = ad_em_unit_dates( $unit );
	// Una volta basta: se poi qualcuno sceglie davvero "tutto il giorno", resta.
	if ( ! array_filter( $rows, 'ad_em_flag_only' ) || get_post_meta( $id, '_ad_em_fix', true ) ) {
		return $out;
	}
	$write = function ( $row ) {
		list( $first, $from, $last, $until ) = ad_em_times( $row );
		return array(
			'ad_event_start_date' => $first,
			'ad_event_start_time' => $from,
			'ad_event_end_date'   => $last,
			'ad_event_end_time'   => $until,
			'ad_event_all_day'    => ad_em_all_day( $row ) ? '1' : '',
		);
	};
	$old   = $write( ad_em_flagged( $rows[0] ) );
	foreach ( $old as $key => $value ) {
		if ( (string) get_post_meta( $id, $key, true ) !== $value ) {
			$out['check'] = '1' === ad_event_meta( $id, 'all_day' );
			return $out;
		}
	}
	$new   = $write( $rows[0] );
	$slots = array_column( $rows, null, 'event_start_date' );
	foreach ( ad_events_get_dates( $id ) as $date ) {
		$row  = $slots[ $date->slot ] ?? null;
		$keep = array( $date->start_at, $date->end_at );
		if ( ! $row ) {
			continue;
		}
		$was                      = ad_em_want( ad_em_flagged( $row ) );
		$want                     = $keep === $was ? ad_em_want( $row ) : $keep;
		$out['rows'][ $date->id ] = $want;
		$out['fix']               = $out['fix'] || $want !== $keep;
	}
	if ( $new !== $old ) {
		$out['fix']    = true;
		$out['values'] = $new;
	}
	return $out;
}

function ad_em_repair_save( $id, $values, $times ) {
	global $wpdb;
	ad_events_save_meta( $id, $values + ( $times['fix'] ? $times['values'] : array() ) );
	if ( $times['fix'] ) {
		foreach ( ad_events_get_dates( $id ) as $date ) {
			$want = $times['rows'][ $date->id ] ?? null;
			if ( $want ) {
				$wpdb->update(
					ad_events_table(),
					array(
						'start_at' => $want[0],
						'end_at'   => $want[1],
						'edited'   => ad_events_slot_times( $id, $date->slot ) === $want ? 0 : 1,
					),
					array( 'id' => $date->id )
				);
			}
		}
		update_post_meta( $id, '_ad_em_fix', 1 );
	}
	clean_post_cache( $id );
	// Dei campi di prima si aggiornano solo le date: gli altri possono essere stati cambiati a mano.
	remove_action( 'ad_event_changed', 'ad_em_mirror' );
	do_action( 'ad_event_changed', $id );
	add_action( 'ad_event_changed', 'ad_em_mirror' );
	ad_em_mirror_dates( $id );
}
