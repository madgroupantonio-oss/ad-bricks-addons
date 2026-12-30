<?php
/**
 * Date degli eventi: tabelle, calcolo delle ricorrenze, ricerca.
 * Tutti gli orari sono nel fuso del sito, come li scrive chi inserisce l'evento.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Le tabelle sono nostre e i nomi vengono da $wpdb->prefix.
// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL

const AD_EVENTS_DB      = '1';
const AD_EVENTS_MAX     = 366;
const AD_EVENTS_REMOVED = 'removed';

function ad_events_table( $name = 'dates' ) {
	return ad_net_prefix() . 'ad_event_' . $name;
}

function ad_events_install() {
	if ( get_option( 'ad_events_db' ) === AD_EVENTS_DB ) {
		return;
	}
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$charset  = $wpdb->get_charset_collate();
	// Le tabelle di questo sito, anche se adesso legge quelle del principale.
	$dates    = $wpdb->prefix . 'ad_event_dates';
	$bookings = $wpdb->prefix . 'ad_event_bookings';
	dbDelta(
		"CREATE TABLE $dates (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  event_id bigint(20) unsigned NOT NULL,
  slot date NOT NULL,
  start_at datetime NOT NULL,
  end_at datetime NOT NULL,
  status varchar(12) NOT NULL DEFAULT '',
  seats int(11) DEFAULT NULL,
  edited tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  UNIQUE KEY event_slot (event_id,slot),
  KEY start_at (start_at),
  KEY end_at (end_at)
) $charset;
CREATE TABLE $bookings (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  date_id bigint(20) unsigned NOT NULL,
  event_id bigint(20) unsigned NOT NULL,
  name varchar(190) NOT NULL,
  email varchar(190) NOT NULL,
  phone varchar(60) NOT NULL DEFAULT '',
  seats int(11) NOT NULL DEFAULT 1,
  note text NOT NULL,
  status varchar(12) NOT NULL DEFAULT 'confirmed',
  token varchar(64) NOT NULL,
  reminded tinyint(1) NOT NULL DEFAULT 0,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY date_id (date_id),
  KEY email (email),
  KEY token (token)
) $charset;"
	);
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $bookings ) ) ) ) {
		update_option( 'ad_events_db', AD_EVENTS_DB );
	}
}

/**
 * Giorni di inizio di un evento, in ordine. La stessa logica, per l'anteprima
 * mentre si scrive, è in src/events/recur.js: vanno cambiate insieme.
 *
 * @param array $rule start, freq, days (1 = lunedì), month_mode, ends, count, until, list (date scelte a mano).
 */
function ad_events_slots( $rule ) {
	if ( ! ad_events_valid_date( $rule['start'] ) ) {
		return array();
	}
	if ( 'none' === $rule['freq'] ) {
		return array( $rule['start'] );
	}
	if ( 'list' === $rule['freq'] ) {
		$list = array_values( array_unique( array_merge( array( $rule['start'] ), array_filter( $rule['list'] ?? array(), 'ad_events_valid_date' ) ) ) );
		sort( $list );
		return array_slice( $list, 0, AD_EVENTS_MAX );
	}
	$utc    = new DateTimeZone( 'UTC' );
	$start  = new DateTimeImmutable( $rule['start'], $utc );
	$until  = 'until' === $rule['ends'] ? $rule['until'] : '';
	$count  = 'until' === $rule['ends'] ? AD_EVENTS_MAX : min( AD_EVENTS_MAX, max( 1, (int) $rule['count'] ) );
	$days   = $rule['days'] ? $rule['days'] : array( (int) $start->format( 'N' ) );
	$number = (int) $start->format( 'j' );
	$nth    = (int) ceil( $number / 7 );
	$out    = array();
	if ( 'until' === $rule['ends'] && ! $until ) {
		return array( $rule['start'] );
	}
	if ( 'month' === $rule['freq'] ) {
		$first = $start->modify( 'first day of this month' );
		for ( $m = 0; $m < 1200 && count( $out ) < $count; $m++ ) {
			$month = $first->modify( "+$m months" );
			$last  = (int) $month->format( 't' );
			if ( 'weekday' === $rule['month_mode'] ) {
				$day = 1 + ( (int) $start->format( 'N' ) - (int) $month->format( 'N' ) + 7 ) % 7 + 7 * ( $nth - 1 );
				// Il quinto sabato non c'è sempre: vale l'ultimo del mese.
				$day = $day > $last ? $day - 7 : $day;
			} else {
				$day = $number;
			}
			if ( $day > $last ) {
				continue;
			}
			$slot = $month->format( 'Y-m-' ) . sprintf( '%02d', $day );
			if ( $until && $slot > $until ) {
				break;
			}
			$out[] = $slot;
		}
		return $out;
	}
	for ( $d = 0; $d < 7 * AD_EVENTS_MAX && count( $out ) < $count; $d++ ) {
		$date = $start->modify( "+$d days" );
		$slot = $date->format( 'Y-m-d' );
		if ( $until && $slot > $until ) {
			break;
		}
		if ( 'day' === $rule['freq'] || in_array( (int) $date->format( 'N' ), $days, true ) ) {
			$out[] = $slot;
		}
	}
	return $out;
}

/** Inizio e fine di una data, con la stessa durata dell'evento. */
function ad_events_slot_times( $post_id, $slot ) {
	$first   = ad_event_meta( $post_id, 'start_date' );
	$last    = ad_event_meta( $post_id, 'end_date' );
	$all_day = ad_event_meta( $post_id, 'all_day' );
	$from    = $all_day ? '' : ad_event_meta( $post_id, 'start_time' );
	$to      = $all_day ? '' : ad_event_meta( $post_id, 'end_time' );
	$utc     = new DateTimeZone( 'UTC' );
	$days    = $last > $first ? (int) ( new DateTime( $first, $utc ) )->diff( new DateTime( $last, $utc ) )->days : 0;
	// Finisce dopo mezzanotte e la data di fine è rimasta uguale: è il giorno dopo.
	if ( 0 === $days && $from && $to && $to <= $from ) {
		$days = 1;
	}
	return array(
		$slot . ' ' . ( $from ? $from . ':00' : '00:00:00' ),
		( new DateTime( $slot, $utc ) )->modify( "+$days days" )->format( 'Y-m-d' ) . ' ' . ( $to ? $to . ':00' : '23:59:59' ),
	);
}

/**
 * Riallinea le righe alla regola dell'evento. Le date modificate a mano restano
 * come sono e quelle con prenotazioni non vengono mai cancellate.
 */
function ad_events_sync_dates( $post_id ) {
	global $wpdb;
	$table = ad_events_table();
	$rule  = array(
		'start'      => ad_event_meta( $post_id, 'start_date' ),
		'freq'       => ad_event_meta( $post_id, 'freq' ) ? ad_event_meta( $post_id, 'freq' ) : 'none',
		'days'       => array_map( 'intval', array_filter( explode( ',', ad_event_meta( $post_id, 'days' ) ) ) ),
		'month_mode' => ad_event_meta( $post_id, 'month_mode' ),
		'ends'       => ad_event_meta( $post_id, 'ends' ),
		'count'      => (int) ad_event_meta( $post_id, 'count' ),
		'until'      => ad_event_meta( $post_id, 'until' ),
		'list'       => explode( ',', ad_event_meta( $post_id, 'list' ) ),
	);
	$slots = ad_events_slots( $rule );
	$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $table WHERE event_id = %d ORDER BY slot", $post_id ) );

	// Evento singolo spostato: la riga è la stessa, così le prenotazioni la seguono.
	if ( 'none' === $rule['freq'] && 1 === count( $rows ) && $slots && $rows[0]->slot !== $slots[0] ) {
		$wpdb->update(
			$table,
			array(
				'slot'   => $slots[0],
				'edited' => 0,
			),
			array( 'id' => $rows[0]->id )
		);
		$rows[0]->slot   = $slots[0];
		$rows[0]->edited = 0;
	}

	$existing = array();
	foreach ( $rows as $row ) {
		$existing[ $row->slot ] = $row;
	}
	foreach ( $slots as $slot ) {
		list( $start, $end ) = ad_events_slot_times( $post_id, $slot );
		$times               = array(
			'start_at' => $start,
			'end_at'   => $end,
		);
		if ( ! isset( $existing[ $slot ] ) ) {
			$wpdb->insert(
				$table,
				$times + array(
					'event_id' => $post_id,
					'slot'     => $slot,
				)
			);
		} elseif ( ! (int) $existing[ $slot ]->edited && array( $existing[ $slot ]->start_at, $existing[ $slot ]->end_at ) !== array( $start, $end ) ) {
			$wpdb->update( $table, $times, array( 'id' => $existing[ $slot ]->id ) );
		}
		unset( $existing[ $slot ] );
	}
	foreach ( $existing as $row ) {
		if ( ! ad_events_has_bookings( $row->id ) ) {
			$wpdb->delete( $table, array( 'id' => $row->id ) );
		}
	}
}

function ad_events_has_bookings( $date_id ) {
	global $wpdb;
	return (bool) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . ad_events_table( 'bookings' ) . " WHERE date_id = %d AND status = 'confirmed' LIMIT 1", $date_id ) );
}

add_action(
	'deleted_post',
	function ( $post_id, $post ) {
		if ( 'ad_event' === $post->post_type ) {
			global $wpdb;
			$wpdb->delete( ad_events_table(), array( 'event_id' => $post_id ) );
			$wpdb->delete( ad_events_table( 'bookings' ), array( 'event_id' => $post_id ) );
		}
	},
	10,
	2
);

function ad_events_get_date( $id ) {
	global $wpdb;
	$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . ad_events_table() . ' WHERE id = %d', $id ) );
	return $row ? ad_net_rows( array( $row ) )[0] : null;
}

/** Tutte le date di un evento, comprese quelle tolte. */
function ad_events_get_dates( $post_id ) {
	global $wpdb;
	return ad_net_rows( $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . ad_events_table() . ' WHERE event_id = %d ORDER BY start_at', ad_net_real( $post_id ) ) ) );
}

/** Posti già prenotati per ogni data: id => numero. */
function ad_events_booked( $date_ids ) {
	global $wpdb;
	$date_ids = array_map( 'absint', $date_ids );
	if ( ! $date_ids ) {
		return array();
	}
	$same = array();
	foreach ( $date_ids as $id ) {
		$same[ $id ] = ad_events_same_date( $id );
	}
	$all   = array_unique( array_merge( ...array_values( $same ) ) );
	$rows  = $wpdb->get_results( 'SELECT date_id, SUM(seats) AS n FROM ' . ad_events_table( 'bookings' ) . " WHERE status = 'confirmed' AND date_id IN (" . implode( ',', $all ) . ') GROUP BY date_id' );
	$count = array_map( 'intval', wp_list_pluck( $rows, 'n', 'date_id' ) );
	$out   = array();
	foreach ( $same as $id => $list ) {
		$sum = array_sum( array_intersect_key( $count, array_flip( $list ) ) );
		if ( $sum ) {
			$out[ $id ] = $sum;
		}
	}
	return $out;
}

/** La stessa data nelle altre lingue: i posti sono in comune. Con una lingua sola è solo lei. */
function ad_events_same_date( $date_id ) {
	global $wpdb;
	static $cache = array();
	if ( ad_net_away() ) {
		return array( (int) $date_id );
	}
	$links = function_exists( 'ad_lang_links' ) ? 'ad_lang_links' : 'pll_get_post_translations';
	if ( isset( $cache[ $date_id ] ) || ! function_exists( $links ) ) {
		return $cache[ $date_id ] ?? array( (int) $date_id );
	}
	$row = ad_events_get_date( $date_id );
	$ids = $row ? array_filter( array_map( 'absint', $links( $row->event_id ) ) ) : array();
	$all = $ids ? array_map( 'intval', $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM ' . ad_events_table() . ' WHERE slot = %s AND event_id IN (' . implode( ',', $ids ) . ')', $row->slot ) ) ) : array();

	$cache[ $date_id ] = array_values( array_unique( array_merge( array( (int) $date_id ), $all ) ) );
	return $cache[ $date_id ];
}

/**
 * Cerca le date degli eventi pubblicati.
 *
 * @param array $args scope (future|past|all|month), month (Y-m), cats (slug o id),
 *                    none (vero = nessun evento, perché cats vuoto vuol dire tutti), status,
 *                    featured, place, search, event_id, exclude, unique, order, per_page, page, offset.
 * @return array items (righe), total, pages.
 */
function ad_events_query( $args ) {
	global $wpdb;
	$args  = wp_parse_args(
		$args,
		array(
			'scope'    => 'future',
			'month'    => '',
			'cats'     => array(),
			'none'     => false,
			'status'   => array(),
			'featured' => false,
			'place'    => '',
			'search'   => '',
			'event_id' => 0,
			'exclude'  => 0,
			'unique'   => false,
			'order'    => '',
			'per_page' => 9,
			'page'     => 1,
			'offset'   => 0,
		)
	);
	if ( $args['none'] ) {
		return array(
			'items' => array(),
			'total' => 0,
			'pages' => 0,
		);
	}
	$table = ad_events_table();
	$pre   = ad_net_prefix();
	$now   = current_time( 'mysql' );
	$where = array( "p.post_type = 'ad_event'", "p.post_status = 'publish'", $wpdb->prepare( 'd.status <> %s', AD_EVENTS_REMOVED ) );
	$join  = "INNER JOIN {$pre}posts p ON p.ID = d.event_id";
	$meta  = function ( $alias, $key ) use ( $wpdb, $pre ) {
		return $wpdb->prepare( " LEFT JOIN {$pre}postmeta $alias ON $alias.post_id = p.ID AND $alias.meta_key = %s", 'ad_event_' . $key );
	};

	if ( 'month' === $args['scope'] && preg_match( '/^\d{4}-(0[1-9]|1[0-2])$/', $args['month'] ) ) {
		$first   = $args['month'] . '-01';
		$next    = ( new DateTime( $first, new DateTimeZone( 'UTC' ) ) )->modify( '+1 month' )->format( 'Y-m-d' );
		$where[] = $wpdb->prepare( 'd.start_at < %s AND d.end_at >= %s', $next . ' 00:00:00', $first . ' 00:00:00' );
	} elseif ( 'future' === $args['scope'] ) {
		$where[] = $wpdb->prepare( 'd.end_at >= %s', $now );
	} elseif ( 'past' === $args['scope'] ) {
		$where[] = $wpdb->prepare( 'd.end_at < %s', $now );
	}
	if ( $args['event_id'] ) {
		$where[] = $wpdb->prepare( 'd.event_id = %d', ad_net_real( $args['event_id'] ) );
	}
	if ( $args['exclude'] ) {
		$where[] = $wpdb->prepare( 'd.event_id <> %d', ad_net_real( $args['exclude'] ) );
	}
	if ( $args['cats'] ) {
		$ids = array();
		foreach ( (array) $args['cats'] as $cat ) {
			$term = get_term_by( is_numeric( $cat ) ? 'id' : 'slug', $cat, 'ad_event_cat' );
			$term = ad_net_away() ? $term : apply_filters( 'ad_events_term', $term );
			if ( $term ) {
				$ids = array_merge( $ids, array( $term->term_id ), get_term_children( $term->term_id, 'ad_event_cat' ) );
			}
		}
		$ids     = $ids ? implode( ',', array_map( 'ad_net_real', $ids ) ) : '0';
		$where[] = "EXISTS (SELECT 1 FROM {$pre}term_relationships r INNER JOIN {$pre}term_taxonomy t ON t.term_taxonomy_id = r.term_taxonomy_id WHERE r.object_id = p.ID AND t.taxonomy = 'ad_event_cat' AND t.term_id IN ($ids))";
	}
	if ( $args['status'] ) {
		$join   .= $meta( 'st', 'status' );
		$marks   = implode( ',', array_fill( 0, count( (array) $args['status'] ), '%s' ) );
		$where[] = $wpdb->prepare( "(CASE WHEN d.status <> '' THEN d.status ELSE COALESCE(NULLIF(st.meta_value, ''), 'scheduled') END) IN ($marks)", array_values( (array) $args['status'] ) );
	}
	if ( $args['featured'] ) {
		$join   .= $meta( 'ft', 'featured' );
		$where[] = "ft.meta_value = '1'";
	}
	if ( '' !== $args['place'] || '' !== $args['search'] ) {
		$join .= $meta( 'pl', 'place' ) . $meta( 'ad', 'address' );
	}
	if ( '' !== $args['place'] ) {
		$like    = '%' . $wpdb->esc_like( $args['place'] ) . '%';
		$where[] = $wpdb->prepare( '(pl.meta_value LIKE %s OR ad.meta_value LIKE %s)', $like, $like );
	}
	if ( '' !== $args['search'] ) {
		$like    = '%' . $wpdb->esc_like( $args['search'] ) . '%';
		$where[] = $wpdb->prepare( '(p.post_title LIKE %s OR p.post_content LIKE %s OR pl.meta_value LIKE %s OR ad.meta_value LIKE %s)', $like, $like, $like, $like );
	}
	if ( $args['unique'] && in_array( $args['scope'], array( 'future', 'past' ), true ) ) {
		// Una sola riga per evento: la più vicina a oggi.
		$near    = 'future' === $args['scope'] ? 'd2.end_at >= %s AND d2.start_at < d.start_at' : 'd2.end_at < %s AND d2.start_at > d.start_at';
		$where[] = $wpdb->prepare( "NOT EXISTS (SELECT 1 FROM $table d2 WHERE d2.event_id = d.event_id AND d2.status <> %s AND $near)", AD_EVENTS_REMOVED, $now );
	}
	if ( ad_net_on() ) {
		$where[] = ad_net_sql( get_current_blog_id() );
	}
	// Con più lingue ognuna mostra solo i suoi eventi. L'archivio di rete ha una lingua sola.
	$where = ad_net_away() ? $where : apply_filters( 'ad_events_where', $where );

	$sql    = "FROM $table d $join WHERE " . implode( ' AND ', $where );
	$total  = max( 0, (int) $wpdb->get_var( "SELECT COUNT(*) $sql" ) - (int) $args['offset'] );
	$per    = (int) $args['per_page'];
	// Senza una scelta, i passati partono dal più recente.
	$order  = $args['order'] ? $args['order'] : ( 'past' === $args['scope'] ? 'DESC' : 'ASC' );
	$order  = 'DESC' === strtoupper( $order ) ? 'DESC' : 'ASC';
	$limit  = $per > 0 ? $wpdb->prepare( ' LIMIT %d OFFSET %d', $per, $args['offset'] + $per * ( max( 1, (int) $args['page'] ) - 1 ) ) : ' LIMIT 1000';
	$items  = $wpdb->get_results( "SELECT d.* $sql ORDER BY d.start_at $order, d.id $order$limit" );
	$result = array(
		'items' => ad_net_rows( $items ),
		'total' => $total,
		'pages' => $per > 0 ? (int) ceil( $total / $per ) : 1,
	);
	_prime_post_caches( array_unique( wp_list_pluck( $result['items'], 'event_id' ) ) );
	return $result;
}
