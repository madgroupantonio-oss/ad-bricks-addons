<?php
/**
 * Dati pronti da mostrare per ogni data di un evento.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Data scritta nella lingua dei visitatori o del sito. Gli orari sono già nel fuso giusto. */
function ad_events_format( $mysql, $format ) {
	$date = new DateTime( $mysql, wp_timezone() );
	return wp_date( ad_events_lang_format( $date, $format ), $date->getTimestamp() );
}

/** "20:00" oppure, in francese, "20h00". */
function ad_events_hour( $time ) {
	return 'fr' === ad_events_lang() ? str_replace( ':', 'h', $time ) : $time;
}

/** "9 gennaio 2027", "7 – 9 febbraio 2027", "30 gennaio – 2 febbraio 2027". */
function ad_events_range( $start, $end, $short = false ) {
	$month = $short ? 'M' : 'F';
	$year  = $short && substr( $start, 0, 4 ) === wp_date( 'Y' ) && substr( $end, 0, 4 ) === wp_date( 'Y' ) ? '' : ' Y';
	$last  = ad_events_last_day( $start, $end );
	if ( $last <= substr( $start, 0, 10 ) ) {
		return ad_events_format( $start, "j $month$year" );
	}
	if ( substr( $start, 0, 7 ) === substr( $last, 0, 7 ) ) {
		$from = 'j';
	} else {
		$from = substr( $start, 0, 4 ) === substr( $last, 0, 4 ) ? "j $month" : "j $month$year";
	}
	return ad_events_format( $start, $from ) . ' – ' . ad_events_format( $last, "j $month$year" );
}

/**
 * Tutto quello che serve per mostrare una data.
 *
 * @param object $row    Riga di ad_event_dates.
 * @param array  $booked Posti prenotati già letti: id => numero.
 */
function ad_event_data( $row, $booked = null ) {
	$id      = (int) $row->event_id;
	$m       = function ( $key ) use ( $id ) {
		return ad_event_meta( $id, $key );
	};
	$labels  = ad_events_statuses();
	$status  = $row->status ? $row->status : $m( 'status' );
	$status  = isset( $labels[ $status ] ) ? $status : 'scheduled';
	$now     = current_time( 'mysql' );
	$expired = $row->end_at < $now;
	$terms   = get_the_terms( $id, 'ad_event_cat' );
	$cat     = is_array( $terms ) && $terms ? $terms[0] : null;
	$color   = $cat ? ad_event_cat_color( $cat->term_id ) : '#1F2A30';
	$mode    = 'online' === $status ? 'online' : ( $m( 'mode' ) ? $m( 'mode' ) : 'person' );
	$place   = 'online' === $mode ? __( 'Evento online', 'ad-bricks-addons' ) : $m( 'place' );

	// Gli eventi di rete si comunicano e basta: niente prenotazioni.
	$has_booking = ! ad_net_on() && (bool) $m( 'booking' );
	$seats       = null !== $row->seats ? (string) $row->seats : $m( 'seats' );
	$booked      = null === $booked ? ad_events_booked( array( $row->id ) ) : $booked;
	$left        = $has_booking && '' !== $seats ? max( 0, (int) $seats - ( $booked[ $row->id ] ?? 0 ) ) : null;
	$sold_out    = 0 === $left;
	$closes      = ( new DateTime( $row->start_at, wp_timezone() ) )->getTimestamp() - HOUR_IN_SECONDS * (int) $m( 'close' );
	$can_book    = $has_booking && ! $sold_out && time() < $closes && in_array( $status, array( 'scheduled', 'online' ), true );

	$from = $m( 'all_day' ) ? '' : $m( 'start_time' );
	$to   = $m( 'all_day' ) ? '' : $m( 'end_time' );
	if ( (int) $row->edited && $from ) {
		$from = substr( $row->start_at, 11, 5 );
		$to   = '23:59:59' === substr( $row->end_at, 11 ) ? '' : substr( $row->end_at, 11, 5 );
	}

	$url = get_permalink( $id );
	if ( $m( 'freq' ) && 'none' !== $m( 'freq' ) ) {
		$url = add_query_arg( 'data', $row->slot, $url );
	}
	if ( $expired ) {
		$badge = __( 'Scaduto', 'ad-bricks-addons' );
	} else {
		$badge = 'scheduled' === $status ? '' : $labels[ $status ];
	}
	return array(
		'id'           => (int) $row->id,
		'event_id'     => $id,
		'title'        => get_the_title( $id ),
		'url'          => $url,
		'start'        => $row->start_at,
		'end'          => $row->end_at,
		'range'        => ad_events_range( $row->start_at, $row->end_at ),
		'range_short'  => ad_events_range( $row->start_at, $row->end_at, true ),
		'weekday'      => ad_events_format( $row->start_at, 'l' ),
		/* translators: 1: ora di inizio, 2: ora di fine */
		'time'         => $from ? ( $to ? sprintf( __( '%1$s – %2$s', 'ad-bricks-addons' ), ad_events_hour( $from ), ad_events_hour( $to ) ) : ad_events_hour( $from ) ) : __( 'Tutto il giorno', 'ad-bricks-addons' ),
		'has_time'     => (bool) $from,
		'mode'         => $mode,
		'place'        => $place,
		'address'      => 'online' === $mode ? '' : $m( 'address' ),
		'lat'          => 'online' === $mode ? '' : $m( 'lat' ),
		'lng'          => 'online' === $mode ? '' : $m( 'lng' ),
		'link'         => 'person' === $mode ? '' : $m( 'link' ),
		'status'       => $status,
		'status_label' => $expired ? __( 'Scaduto', 'ad-bricks-addons' ) : $labels[ $status ],
		'badge'        => $badge,
		'expired'      => $expired,
		'booking'      => $has_booking,
		'can_book'     => $can_book,
		'sold_out'     => $sold_out && ! $expired,
		'seats_left'   => $left,
		'price'        => $m( 'price' ),
		'gallery'      => array_values( array_filter( array_map( 'absint', explode( ',', $m( 'gallery' ) ) ) ) ),
		'category'     => $cat ? $cat->name : '',
		'categories'   => is_array( $terms ) ? $terms : array(),
		'color'        => $color,
		'text'         => ad_events_text_on( $color ),
		'button'       => $can_book ? __( 'Prenota', 'ad-bricks-addons' ) : __( 'Dettaglio', 'ad-bricks-addons' ),
	);
}

function ad_events_data_list( $rows ) {
	$booked = ad_events_booked( wp_list_pluck( $rows, 'id' ) );
	return array_map(
		function ( $row ) use ( $booked ) {
			return ad_event_data( $row, $booked );
		},
		$rows
	);
}

/** Data in uso nel ciclo di Bricks: la imposta la query, la leggono i tag. */
function ad_events_loop_row( $row = false ) {
	static $current = null;
	if ( false !== $row ) {
		$current = $row;
	}
	return $current;
}

/**
 * Data da mostrare per un evento: quella del ciclo, quella nell'indirizzo
 * (?data=2027-01-09), altrimenti la prossima o l'ultima passata.
 */
function ad_event_current_row( $post_id ) {
	$row = ad_events_loop_row();
	if ( $row && ( ! $post_id || (int) $row->event_id === (int) $post_id ) ) {
		return $row;
	}
	if ( ! $post_id || 'ad_event' !== get_post_type( $post_id ) ) {
		return null;
	}
	static $cache = array();
	if ( ! isset( $cache[ $post_id ] ) ) {
		$dates = array_filter(
			ad_events_get_dates( $post_id ),
			function ( $date ) {
				return AD_EVENTS_REMOVED !== $date->status;
			}
		);
		$slot  = isset( $_GET['data'] ) && is_string( $_GET['data'] ) ? sanitize_text_field( wp_unslash( $_GET['data'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$now   = current_time( 'mysql' );
		$found = null;
		foreach ( $dates as $date ) {
			if ( $slot === $date->slot ) {
				$found = $date;
				break;
			}
			if ( ! $found && $date->end_at >= $now ) {
				$found = $date;
			}
		}
		$cache[ $post_id ] = $found ? $found : ( $dates ? end( $dates ) : null );
	}
	return $cache[ $post_id ];
}

function ad_event_current( $post_id = 0 ) {
	$row = ad_event_current_row( $post_id ? $post_id : get_the_ID() );
	return $row ? ad_event_data( $row ) : null;
}
