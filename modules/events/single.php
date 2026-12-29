<?php
/**
 * Pagina dell'evento: informazioni, mappa, galleria, file per il calendario, dati strutturali.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ad_event_ical_url( $date_id ) {
	return add_query_arg( 'ad_ical', $date_id, home_url( '/' ) );
}

/**
 * Parti della pagina di un evento.
 *
 * @param array $parts info, links, dates, booking, gallery, map.
 * @param array $look  gallery: grid o slider. seconds: secondi tra un'immagine e l'altra, 0 = ferma.
 */
function ad_event_render( $o, $parts = array( 'info', 'links', 'dates', 'booking', 'gallery', 'map' ), $look = array() ) {
	if ( ! $o ) {
		return '';
	}
	ad_events_enqueue();
	$html = '';
	foreach ( $parts as $part ) {
		switch ( $part ) {
			case 'info':
				$html .= ad_event_render_info( $o );
				break;
			case 'links':
				$html .= '<p class="ad-event-links">' . ( $o['expired'] ? '' : '<a href="' . esc_url( ad_event_ical_url( $o['id'] ) ) . '" rel="nofollow">' . esc_html__( 'Aggiungi al calendario', 'ad-bricks-addons' ) . '</a>' ) . '<a href="' . esc_url( $o['url'] ) . '" data-ev-share data-title="' . esc_attr( wp_strip_all_tags( $o['title'] ) ) . '" data-done="' . esc_attr__( 'Link copiato', 'ad-bricks-addons' ) . '">' . esc_html__( 'Condividi', 'ad-bricks-addons' ) . '</a></p>';
				break;
			case 'dates':
				$html .= ad_event_render_dates( $o );
				break;
			case 'booking':
				$html .= ad_event_render_booking( $o );
				break;
			case 'gallery':
				$html .= ad_event_render_gallery( $o, $look );
				break;
			case 'map':
				$html .= ad_event_render_map( $o );
				break;
		}
	}
	return $html ? '<div class="ad-event" style="--ev-color:' . esc_attr( $o['color'] ) . ';--ev-text:' . esc_attr( $o['text'] ) . '">' . $html . '</div>' : '';
}

function ad_event_render_info( $o ) {
	$where = implode( ', ', array_filter( array( $o['place'], $o['address'] ) ) );
	$rows  = array(
		__( 'Quando', 'ad-bricks-addons' ) => esc_html( $o['weekday'] . ' ' . $o['range'] ) . '<br>' . esc_html( $o['time'] ),
		__( 'Dove', 'ad-bricks-addons' )   => esc_html( $where ),
		__( 'Prezzo', 'ad-bricks-addons' ) => esc_html( $o['price'] ),
	);
	// Con le prenotazioni attive il link arriva solo a chi prenota.
	if ( $o['link'] && ! $o['booking'] && ! $o['expired'] ) {
		$rows[ __( 'Online', 'ad-bricks-addons' ) ] = '<a href="' . esc_url( $o['link'] ) . '">' . esc_html__( 'Partecipa online', 'ad-bricks-addons' ) . '</a>';
	}
	foreach ( ad_events_custom_fields() as $field ) {
		$value = ad_event_meta( $o['event_id'], 'x_' . $field['key'] );
		if ( '' !== $value ) {
			$rows[ $field['label'] ] = 'url' === $field['type'] ? '<a href="' . esc_url( $value ) . '">' . esc_html( preg_replace( '#^https?://(www\.)?|/$#', '', $value ) ) . '</a>' : nl2br( esc_html( $value ) );
		}
	}
	$html = ad_events_render_badges( $o ) . '<dl class="ad-event-info">';
	foreach ( $rows as $label => $value ) {
		$html .= '' === $value ? '' : '<div><dt>' . esc_html( $label ) . '</dt><dd>' . $value . '</dd></div>';
	}
	return $html . '</dl>';
}

/** Le altre date in programma di un evento ricorrente. */
function ad_event_render_dates( $o ) {
	$next = ad_events_query(
		array(
			'event_id' => $o['event_id'],
			'per_page' => 12,
		)
	);
	if ( count( $next['items'] ) < 2 ) {
		return '';
	}
	$html = '<div><h3>' . esc_html__( 'Tutte le date', 'ad-bricks-addons' ) . '</h3><ul class="ad-event-dates">';
	foreach ( ad_events_data_list( $next['items'] ) as $date ) {
		$note  = $date['badge'] ? $date['badge'] : ( $date['sold_out'] ? __( 'Esaurito', 'ad-bricks-addons' ) : '' );
		$html .= '<li><a href="' . esc_url( $date['url'] ) . '"' . ( $date['id'] === $o['id'] ? ' aria-current="page"' : '' ) . '>' . esc_html( ad_events_format( $date['start'], 'D j M' ) . ( $note ? ' (' . $note . ')' : '' ) ) . '</a></li>';
	}
	return $html . '</ul></div>';
}

function ad_event_render_gallery( $o, $look = array() ) {
	$html  = '';
	$count = 0;
	foreach ( $o['gallery'] as $id ) {
		$image = wp_get_attachment_image( $id, 'medium_large' );
		if ( $image ) {
			++$count;
			$html .= '<li><a href="' . esc_url( wp_get_attachment_image_url( $id, 'full' ) ) . '">' . $image . '</a></li>';
		}
	}
	if ( ! $html ) {
		return '';
	}
	// Le parole per l'ingrandimento, che events.js costruisce al primo clic.
	$words = array(
		'close' => __( 'Chiudi', 'ad-bricks-addons' ),
		'prev'  => __( 'Immagine precedente', 'ad-bricks-addons' ),
		'next'  => __( 'Immagine successiva', 'ad-bricks-addons' ),
		'title' => __( 'Galleria', 'ad-bricks-addons' ),
	);
	$slide = 'slider' === ( $look['gallery'] ?? '' );
	$html  = '<ul class="ad-event-gallery" role="list" data-ev-zoom="' . esc_attr( (string) wp_json_encode( $words ) ) . '"' . ( $slide ? ' tabindex="0"' : '' ) . '>' . $html . '</ul>';
	if ( ! $slide ) {
		return $html;
	}
	$seconds = $count > 1 ? max( 0, min( 60, (float) ( $look['seconds'] ?? 0 ) ) ) : 0;
	$button  = fn( $attr, $icon, $label ) => '<button type="button" ' . $attr . ' aria-label="' . esc_attr( $label ) . '">' . ad_events_icon( $icon ) . '</button>';
	return '<div class="ad-event-slider" role="group" aria-label="' . esc_attr( $words['title'] ) . '"' . ( $seconds ? ' data-seconds="' . $seconds . '"' : '' ) . '>' . $html . ( $count > 1 ? '<div class="ad-event-arrows">' . $button( 'data-ev-slide="-1"', 'left', $words['prev'] ) . ( $seconds ? $button( 'data-ev-pause aria-pressed="false" hidden', 'pause', __( 'Ferma lo scorrimento', 'ad-bricks-addons' ) ) : '' ) . $button( 'data-ev-slide="1"', 'right', $words['next'] ) . '</div>' : '' ) . '</div>';
}

/** Riquadro della mappa: si carica solo dopo il consenso o un clic. */
function ad_event_render_map( $o ) {
	$address = implode( ', ', array_filter( array( $o['place'], $o['address'] ) ) );
	$point   = '' !== $o['lat'] && '' !== $o['lng'];
	if ( 'google' === ad_addons_get( 'events_map_type' ) ) {
		// Google cerca l'indirizzo da solo: il segnaposto non serve.
		if ( 'online' === $o['mode'] || ( ! $o['address'] && ! $point && ! $o['place'] ) ) {
			return '';
		}
		$find = $o['address'] || ! $point ? $address : $o['lat'] . ',' . $o['lng'];
		$data = 'data-src="' . esc_url( 'https://www.google.com/maps?q=' . rawurlencode( $find ) . '&z=15&output=embed' ) . '"';
		$note = __( 'La mappa arriva da Google, che riceve il tuo indirizzo IP.', 'ad-bricks-addons' );
	} else {
		if ( ! $point ) {
			return '';
		}
		$data = 'data-lat="' . esc_attr( $o['lat'] ) . '" data-lng="' . esc_attr( $o['lng'] ) . '"';
		$note = __( 'La mappa arriva da OpenStreetMap, che riceve il tuo indirizzo IP.', 'ad-bricks-addons' );
	}
	return '<div class="ad-event-map" ' . $data . ' data-label="' . esc_attr( $address ) . '" role="region" aria-label="' . esc_attr__( 'Mappa', 'ad-bricks-addons' ) . '"><strong>' . esc_html( $address ) . '</strong><button type="button" data-ev-map>' . esc_html__( 'Mostra la mappa', 'ad-bricks-addons' ) . '</button><small>' . esc_html( $note ) . '</small></div>';
}

/** Senza un modello di Bricks la pagina dell'evento è comunque completa. */
add_filter(
	'the_content',
	function ( $content ) {
		if ( ! is_singular( 'ad_event' ) || ! in_the_loop() || ! is_main_query() || get_the_ID() !== get_queried_object_id() || ! ad_addons_get( 'events_auto_page' ) || ad_event_has_template() ) {
			return $content;
		}
		return $content . ad_event_render( ad_event_current( get_the_ID() ) );
	},
	20
);

function ad_event_has_template() {
	if ( ! class_exists( '\Bricks\Database' ) ) {
		return false;
	}
	$active  = \Bricks\Database::$active_templates;
	$content = isset( $active['content'] ) ? (int) $active['content'] : 0;
	return $content && ( get_queried_object_id() !== $content || get_post_meta( $content, '_bricks_page_content_2', true ) );
}

add_shortcode(
	'ad_event',
	function ( $atts ) {
		$atts  = shortcode_atts(
			array(
				'id'      => 0,
				'parts'   => 'info,links,dates,booking,gallery,map',
				'gallery' => 'grid',
				'seconds' => 0,
			),
			(array) $atts,
			'ad_event'
		);
		return ad_event_render( ad_event_current( (int) $atts['id'] ), array_map( 'trim', explode( ',', $atts['parts'] ) ), $atts );
	}
);

/* ---------- File .ics ---------- */

add_action(
	'template_redirect',
	function () {
		$id = isset( $_GET['ad_ical'] ) && is_scalar( $_GET['ad_ical'] ) ? absint( $_GET['ad_ical'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! $id ) {
			return;
		}
		$row = ad_events_get_date( $id );
		if ( ! $row || AD_EVENTS_REMOVED === $row->status || 'publish' !== get_post_status( $row->event_id ) || ( ad_net_on() && ! ad_net_shown( $row->event_id ) ) ) {
			wp_die( esc_html__( 'Questo evento non c\'è più.', 'ad-bricks-addons' ), '', 404 );
		}
		nocache_headers();
		header( 'Content-Type: text/calendar; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_title( get_the_title( $row->event_id ) ) . '-' . $row->slot . '.ics"' );
		header( 'X-Robots-Tag: noindex' );
		echo ad_event_ical( ad_event_data( $row ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- file di testo, valori protetti nella funzione.
		exit;
	},
	1
);

function ad_event_ical( $o ) {
	$text = function ( $value ) {
		$value = html_entity_decode( wp_strip_all_tags( (string) $value ), ENT_QUOTES, 'UTF-8' );
		return str_replace( array( '\\', ';', ',', "\r\n", "\n" ), array( '\\\\', '\;', '\,', '\n', '\n' ), $value );
	};
	$utc   = function ( $mysql ) {
		return gmdate( 'Ymd\THis\Z', ( new DateTime( $mysql, wp_timezone() ) )->getTimestamp() );
	};
	$lines = array(
		'BEGIN:VCALENDAR',
		'VERSION:2.0',
		'PRODID:-//SupermegaYeah toolkit//IT',
		'BEGIN:VEVENT',
		'UID:' . $o['id'] . '@' . wp_parse_url( home_url(), PHP_URL_HOST ),
		'DTSTAMP:' . gmdate( 'Ymd\THis\Z' ),
	);
	if ( $o['has_time'] ) {
		$lines[] = 'DTSTART:' . $utc( $o['start'] );
		// Senza ora di fine si lascia solo l'inizio.
		if ( '23:59:59' !== substr( $o['end'], 11 ) ) {
			$lines[] = 'DTEND:' . $utc( $o['end'] );
		}
	} else {
		$lines[] = 'DTSTART;VALUE=DATE:' . str_replace( '-', '', substr( $o['start'], 0, 10 ) );
		$lines[] = 'DTEND;VALUE=DATE:' . gmdate( 'Ymd', strtotime( substr( $o['end'], 0, 10 ) . ' UTC' ) + DAY_IN_SECONDS );
	}
	$lines[] = 'SUMMARY:' . $text( $o['title'] );
	$lines[] = 'LOCATION:' . $text( implode( ', ', array_filter( array( $o['place'], $o['address'] ) ) ) );
	$lines[] = 'URL:' . $o['url'];
	$lines[] = 'STATUS:' . ( 'cancelled' === $o['status'] ? 'CANCELLED' : 'CONFIRMED' );
	$lines[] = 'END:VEVENT';
	$lines[] = 'END:VCALENDAR';
	// Righe di massimo 75 byte, senza spezzare i caratteri accentati.
	$out = '';
	foreach ( $lines as $line ) {
		while ( strlen( $line ) > 73 ) {
			$part = mb_strcut( $line, 0, 73, 'UTF-8' );
			$out .= $part . "\r\n ";
			$line = substr( $line, strlen( $part ) );
		}
		$out .= $line . "\r\n";
	}
	return $out;
}

/* ---------- Dati strutturali ---------- */

function ad_event_schema( $o ) {
	// Se l'evento è di un altro sito della rete, i dati indicano il suo indirizzo.
	$home = ad_net_home_url( $o['event_id'] );
	if ( $home ) {
		$o['url'] = str_replace( get_permalink( $o['event_id'] ), $home, $o['url'] );
	}
	$iso    = function ( $mysql ) use ( $o ) {
		return $o['has_time'] ? ( new DateTime( $mysql, wp_timezone() ) )->format( 'c' ) : substr( $mysql, 0, 10 );
	};
	$status = array(
		'scheduled' => 'EventScheduled',
		'postponed' => 'EventPostponed',
		'cancelled' => 'EventCancelled',
		'online'    => 'EventMovedOnline',
	);
	$modes  = array(
		'person' => 'OfflineEventAttendanceMode',
		'online' => 'OnlineEventAttendanceMode',
		'both'   => 'MixedEventAttendanceMode',
	);
	$data   = array(
		'@type'               => 'Event',
		'@id'                 => $o['url'] . '#event',
		'name'                => html_entity_decode( wp_strip_all_tags( $o['title'] ), ENT_QUOTES, 'UTF-8' ),
		'url'                 => $o['url'],
		'startDate'           => $iso( $o['start'] ),
		'eventStatus'         => 'https://schema.org/' . $status[ $o['status'] ],
		'eventAttendanceMode' => 'https://schema.org/' . $modes[ $o['mode'] ],
	);
	if ( ! $o['has_time'] || '23:59:59' !== substr( $o['end'], 11 ) ) {
		$data['endDate'] = $iso( $o['end'] );
	}
	$locations = array();
	if ( 'online' !== $o['mode'] && ( $o['address'] || $o['place'] ) ) {
		$place = array(
			'@type'   => 'Place',
			'name'    => $o['place'] ? $o['place'] : $o['address'],
			'address' => $o['address'] ? $o['address'] : $o['place'],
		);
		if ( '' !== $o['lat'] && '' !== $o['lng'] ) {
			$place['geo'] = array(
				'@type'     => 'GeoCoordinates',
				'latitude'  => (float) $o['lat'],
				'longitude' => (float) $o['lng'],
			);
		}
		$locations[] = $place;
	}
	if ( 'person' !== $o['mode'] ) {
		$locations[] = array(
			'@type' => 'VirtualLocation',
			'url'   => $o['link'] && ! $o['booking'] ? $o['link'] : $o['url'],
		);
	}
	if ( $locations ) {
		$data['location'] = 1 === count( $locations ) ? $locations[0] : $locations;
	}
	$image = get_the_post_thumbnail_url( $o['event_id'], 'full' );
	if ( $image ) {
		$data['image'] = array( $image );
	}
	$desc = trim( wp_strip_all_tags( get_the_excerpt( $o['event_id'] ) ) );
	if ( $desc ) {
		$data['description'] = html_entity_decode( $desc, ENT_QUOTES, 'UTF-8' );
	}
	return $data;
}

// Con il modulo SEO acceso l'evento entra nei suoi dati, altrimenti si stampa da solo.
add_filter(
	'ad_seo_schema_graph',
	function ( $graph, $post_id ) {
		$o = 'ad_event' === get_post_type( $post_id ) ? ad_event_current( $post_id ) : null;
		if ( $o ) {
			$graph[] = ad_event_schema( $o );
		}
		return $graph;
	},
	10,
	2
);

add_action(
	'wp_head',
	function () {
		if ( ! is_singular( 'ad_event' ) || ( function_exists( 'ad_seo_conflict' ) && ! ad_seo_conflict() ) ) {
			return;
		}
		$o = ad_event_current( get_queried_object_id() );
		if ( $o ) {
			echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org' ) + ad_event_schema( $o ), JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}
);
