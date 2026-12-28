<?php
/**
 * Segnaposto di Events Manager (#_EVENTNAME, #_EVENTDATES, #_LOCATIONNAME...) letti dai nostri eventi.
 * Quelli che non conosciamo spariscono, invece di restare scritti nella pagina.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Condizioni come {has_location}...{/has_location}. Null se non la conosciamo. */
function ad_em_condition( $name, $o ) {
	$end   = substr( $o['end'], 0, 10 );
	$start = substr( $o['start'], 0, 10 );
	$tests = array(
		'location'       => fn() => '' !== $o['place'] && 'online' !== $o['mode'],
		'location_venue' => fn() => '' !== $o['place'] && 'online' !== $o['mode'],
		'event_location' => fn() => 'person' !== $o['mode'],
		'image'          => fn() => has_post_thumbnail( $o['event_id'] ),
		'time'           => fn() => $o['has_time'],
		'bookings'       => fn() => $o['booking'],
		'spaces'         => fn() => $o['booking'] && ! $o['sold_out'],
		'category'       => fn() => (bool) $o['categories'],
		'tag'            => fn() => has_term( '', 'ad_event_tag', $o['event_id'] ),
	);
	if ( preg_match( '/^(has|no)_(\w+)$/', $name, $m ) && isset( $tests[ $m[2] ] ) ) {
		return ( 'has' === $m[1] ) === (bool) $tests[ $m[2] ]();
	}
	$now   = current_time( 'mysql' );
	$whole = array(
		'all_day'         => ! $o['has_time'],
		'not_all_day'     => $o['has_time'],
		'logged_in'       => is_user_logged_in(),
		'not_logged_in'   => ! is_user_logged_in(),
		'is_long'         => $end > $start,
		'not_long'        => $end <= $start,
		'is_past'         => $o['expired'],
		'is_future'       => $o['start'] > $now,
		'is_current'      => ! $o['expired'] && $o['start'] <= $now,
		'fully_booked'    => $o['sold_out'],
		'bookings_open'   => $o['can_book'],
		'bookings_closed' => ! $o['can_book'],
		'is_free'         => '' === $o['price'],
		'not_free'        => '' !== $o['price'],
		'is_cancelled'    => 'cancelled' === $o['status'],
		'is_active'       => 'cancelled' !== $o['status'],
		'is_hybrid'       => 'both' === $o['mode'],
		'not_hybrid'      => 'both' !== $o['mode'],
	);
	return $whole[ $name ] ?? null;
}

function ad_em_fill( $text, $o ) {
	for ( $i = 0; $i < 5; $i++ ) {
		$text = preg_replace_callback( '/\{([a-zA-Z0-9_\-,]+)\}(.+?)\{\/\1\}/s', fn( $m ) => false === ad_em_condition( $m[1], $o ) || null === ad_em_condition( $m[1], $o ) ? '' : $m[2], $text, -1, $count );
		if ( ! $count ) {
			break;
		}
	}
	// #_NOME, #_NOME{opzioni}, #_{formato data}, #@_{formato data di fine}.
	$text = preg_replace_callback(
		'/#(@?)_(?:([A-Z0-9_]+)(?:\{([^}]*)\})?|\{([^}]+)\})/',
		function ( $m ) use ( $o ) {
			if ( isset( $m[4] ) && '' !== $m[4] ) {
				return esc_html( ad_events_format( $m[1] ? $o['end'] : $o['start'], $m[4] ) );
			}
			return ad_em_value( $m[2], $m[3] ?? '', $o );
		},
		$text
	);
	// #d, #M, #@H: una lettera sola, come nei formati delle date.
	return preg_replace_callback( '/(?<![&\w])#(@?)([dDjlNSwzWFmMntLoYyaABgGhHisveIOPTZcrU])(?![A-Za-z0-9_])/', fn( $m ) => esc_html( ad_events_format( $m[1] ? $o['end'] : $o['start'], $m[2] ) ), $text );
}

function ad_em_value( $name, $extra, $o ) {
	$id    = $o['event_id'];
	$date  = (string) get_option( 'dbem_date_format', get_option( 'date_format' ) );
	$date  = $date ? $date : 'j F Y';
	$image = function () use ( $id, $extra ) {
		$size = preg_match( '/^(\d+),(\d+)$/', str_replace( ' ', '', $extra ), $m ) && (int) $m[1] && (int) $m[2] ? array( (int) $m[1], (int) $m[2] ) : 'full';
		return get_the_post_thumbnail( $id, $size );
	};
	$terms = function ( $tax, $list ) use ( $id ) {
		$html = get_the_term_list( $id, $tax, $list ? '<ul class="event-categories"><li>' : '', $list ? '</li><li>' : ', ', $list ? '</li></ul>' : '' );
		return is_string( $html ) ? $html : '';
	};
	$link  = fn( $url, $label ) => '<a href="' . esc_url( $url ) . '">' . $label . '</a>';
	switch ( $name ) {
		case 'EVENTNAME':
		case 'NAME':
			return esc_html( ad_events_plain_title( $o ) );
		case 'EVENTLINK':
		case 'LINKEDNAME':
			return $link( $o['url'], esc_html( ad_events_plain_title( $o ) ) );
		case 'EVENTURL':
		case 'EVENTPAGEURL':
			return esc_url( $o['url'] );
		case 'EVENTID':
		case 'EVENTPOSTID':
			return (string) $id;
		case 'EVENTNOTES':
		case 'NOTES':
			return ad_em_notes_html( $id );
		case 'EVENTEXCERPT':
		case 'EXCERPT':
		case 'EVENTEXCERPTCUT':
			$words = (int) $extra;
			$words = $words ? $words : 55;
			$text  = get_post_field( 'post_excerpt', $id );
			return $text ? wpautop( wp_kses_post( $text ) ) : wpautop( esc_html( wp_trim_words( strip_shortcodes( (string) get_post_field( 'post_content', $id ) ), $words ) ) );
		case 'EVENTIMAGE':
			return $image();
		case 'EVENTIMAGEURL':
			return esc_url( (string) get_the_post_thumbnail_url( $id, 'full' ) );
		case 'EVENTDATES':
			$from = ad_events_format( $o['start'], $date );
			$to   = ad_events_format( $o['end'], $date );
			return esc_html( $from === $to || $o['range'] === ad_events_range( $o['start'], $o['start'] ) ? $from : $from . ' – ' . $to );
		case 'EVENTSTARTDATE':
			return esc_html( ad_events_format( $o['start'], $date ) );
		case 'EVENTTIMES':
			return esc_html( $o['time'] );
		case '24HSTARTTIME':
			return $o['has_time'] ? substr( $o['start'], 11, 5 ) : '';
		case '24HENDTIME':
			return $o['has_time'] && '23:59:59' !== substr( $o['end'], 11 ) ? substr( $o['end'], 11, 5 ) : '';
		case '12HSTARTTIME':
			return $o['has_time'] ? ad_events_format( $o['start'], 'g:i A' ) : '';
		case '12HENDTIME':
			return $o['has_time'] && '23:59:59' !== substr( $o['end'], 11 ) ? ad_events_format( $o['end'], 'g:i A' ) : '';
		case 'EVENTSTATUS':
			return esc_html( $o['status_label'] );
		case 'EVENTCATEGORIES':
			return $terms( 'ad_event_cat', true );
		case 'EVENTCATEGORIESLINE':
			return $terms( 'ad_event_cat', false );
		case 'CATEGORYNAME':
			return esc_html( $o['category'] );
		case 'EVENTTAGS':
			return $terms( 'ad_event_tag', true );
		case 'EVENTTAGSLINE':
			return $terms( 'ad_event_tag', false );
		case 'ATT':
			$value = get_post_meta( $id, $extra, true );
			return is_scalar( $value ) ? wp_kses_post( (string) $value ) : '';
		case 'LOCATIONNAME':
		case 'LOCATION':
		case 'LOCATIONLINK':
			return esc_html( $o['place'] );
		case 'LOCATIONADDRESS':
		case 'LOCATIONTOWN':
		case 'LOCATIONPOSTCODE':
		case 'LOCATIONSTATE':
		case 'LOCATIONREGION':
		case 'LOCATIONCOUNTRY':
			$parts = get_post_meta( $id, '_ad_em_place', true );
			// Se poi l'indirizzo è stato cambiato, le parti di prima non valgono più.
			if ( is_array( $parts ) && ( $parts['of'] ?? '' ) === $o['address'] ) {
				return esc_html( $parts[ substr( $name, 8 ) ] ?? '' );
			}
			return 'LOCATIONADDRESS' === $name ? esc_html( $o['address'] ) : '';
		case 'LOCATIONFULLLINE':
		case 'LOCATIONFULLBR':
		case 'ADDRESS':
			return 'LOCATIONFULLBR' === $name ? str_replace( ', ', '<br>', esc_html( $o['address'] ) ) : esc_html( $o['address'] );
		case 'LOCATIONLATITUDE':
			return $o['lat'];
		case 'LOCATIONLONGITUDE':
			return $o['lng'];
		case 'LOCATIONMAP':
		case 'MAP':
			return ad_event_render( $o, array( 'map' ) );
		case 'EVENTLOCATION':
			return $o['link'] && ! $o['booking'] ? ( 'url' === $extra ? esc_url( $o['link'] ) : $link( $o['link'], esc_html__( 'Partecipa online', 'ad-bricks-addons' ) ) ) : '';
		case 'BOOKINGFORM':
		case 'BOOKINGBUTTON':
			return ad_event_render( $o, array( 'booking' ) );
		case 'AVAILABLESPACES':
			return null === $o['seats_left'] ? '' : (string) $o['seats_left'];
		case 'SPACES':
			return ad_event_meta( $id, 'seats' );
		case 'EVENTPRICERANGE':
		case 'EVENTPRICERANGEALL':
			return esc_html( $o['price'] );
		case 'EVENTICALURL':
			return esc_url( ad_event_ical_url( $o['id'] ) );
		case 'EVENTICALLINK':
		case 'EVENTADDTOCALENDAR':
			return $link( ad_event_ical_url( $o['id'] ), esc_html__( 'Aggiungi al calendario', 'ad-bricks-addons' ) );
	}
	return '';
}

function ad_events_plain_title( $o ) {
	return html_entity_decode( wp_strip_all_tags( $o['title'] ), ENT_QUOTES, 'UTF-8' );
}

/** Testo dell'evento, senza rientrare in sé stesso se contiene lo stesso codice. */
function ad_em_notes_html( $id ) {
	static $busy = array();
	if ( isset( $busy[ $id ] ) ) {
		return '';
	}
	$busy[ $id ] = true;
	$html        = wpautop( do_shortcode( wp_kses_post( do_blocks( (string) get_post_field( 'post_content', $id ) ) ) ) );
	unset( $busy[ $id ] );
	return $html;
}
