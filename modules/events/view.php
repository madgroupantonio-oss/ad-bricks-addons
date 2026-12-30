<?php
/**
 * Elenchi di eventi nei sei layout: calendar, list, grid, cover, color, slider.
 * Usati dall'elemento "SupermegaYeah Eventi" di Bricks e dallo shortcode [ad_events].
 *
 * Filtri, mesi e pagine sono link e moduli normali (?ev[id][...]=): funzionano
 * anche senza JavaScript, che li rende solo più fluidi.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_enqueue_scripts', 'ad_events_register_assets', 5 );

function ad_events_register_assets() {
	$url = AD_ADDONS_URL . 'modules/events/';
	wp_register_style( 'ad-events', $url . 'events.css', array(), AD_ADDONS_VERSION );
	wp_register_script( 'ad-events', $url . 'events.js', array(), AD_ADDONS_VERSION, true );
	$key = ad_addons_get( 'events_recaptcha' ) ? ad_events_recaptcha_key( 'site' ) : '';
	wp_localize_script(
		'ad-events',
		'AD_EVENTS',
		array(
			'rest'      => esc_url_raw( rest_url( 'ad-addons/v1/' ) ),
			'vendor'    => $url . 'vendor/',
			'consent'   => ad_addons_get( 'events_map_consent' ),
			'recaptcha' => $key,
			'error'     => __( 'Qualcosa non ha funzionato. Controlla la connessione e riprova.', 'ad-bricks-addons' ),
		)
	);
}

function ad_events_enqueue() {
	if ( ! wp_style_is( 'ad-events', 'registered' ) ) {
		ad_events_register_assets();
	}
	wp_enqueue_style( 'ad-events' );
	wp_enqueue_script( 'ad-events' );
}

function ad_events_layouts() {
	return array(
		'calendar' => __( 'Calendario', 'ad-bricks-addons' ),
		'list'     => __( 'Lista per mese', 'ad-bricks-addons' ),
		'grid'     => __( 'Griglia di schede', 'ad-bricks-addons' ),
		'cover'    => __( 'Griglia con immagine a tutta scheda', 'ad-bricks-addons' ),
		'color'    => __( 'Griglia a tinta unita', 'ad-bricks-addons' ),
		'slider'   => __( 'Slider', 'ad-bricks-addons' ),
		'rows'     => __( 'Righe con la data colorata', 'ad-bricks-addons' ),
		'mini'     => __( 'Elenco piccolo con immagine', 'ad-bricks-addons' ),
	);
}

function ad_events_view_defaults() {
	return array(
		'id'       => '',
		'layout'   => 'grid',
		'scope'    => 'future',
		'month'    => '',
		'cats'     => array(),
		// Vero = nessun evento: la categoria automatica non ha trovato nulla.
		'none'     => false,
		'status'   => array(),
		'featured' => false,
		'unique'   => false,
		'place'    => '',
		'exclude'  => 0,
		'order'    => '',
		'per_page' => 9,
		'paging'   => 'more',
		'filters'  => array(),
		'button'   => '',
		'image'    => 'large',
		// Formato delle date nelle schede, come "d.m.Y". Vuoto = per esteso.
		'date'     => '',
		// Nelle schede: address, pin, quiet (niente "Scaduto").
		'show'     => array(),
		// Nel calendario: days, popup, images, today, picker, outside, letters, last.
		'calendar' => array(),
		'empty'    => '',
	);
}

add_shortcode(
	'ad_events',
	function ( $atts ) {
		static $n = 0;
		$atts = shortcode_atts( ad_events_view_defaults(), (array) $atts, 'ad_events' );
		foreach ( array( 'cats', 'status', 'filters', 'show', 'calendar' ) as $key ) {
			$atts[ $key ] = is_array( $atts[ $key ] ) ? $atts[ $key ] : array_filter( array_map( 'trim', explode( ',', $atts[ $key ] ) ) );
		}
		$atts['id'] = $atts['id'] ? $atts['id'] : 's' . ( ++$n );
		return ad_events_render( $atts );
	}
);

/** Quello che il visitatore ha scelto con filtri, mesi e pagine. */
function ad_events_state( $id ) {
	// phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput -- solo lettura, pulito qui sotto.
	$raw  = isset( $_GET['ev'][ $id ] ) && is_array( $_GET['ev'][ $id ] ) ? wp_unslash( $_GET['ev'][ $id ] ) : array();
	$text = function ( $key ) use ( $raw ) {
		return isset( $raw[ $key ] ) && is_string( $raw[ $key ] ) ? mb_substr( sanitize_text_field( $raw[ $key ] ), 0, 100 ) : '';
	};
	return array(
		'q'     => $text( 'q' ),
		'cat'   => sanitize_title( $text( 'cat' ) ),
		'when'  => in_array( $text( 'when' ), array( 'future', 'past' ), true ) ? $text( 'when' ) : '',
		'month' => preg_match( '/^20\d\d-(0[1-9]|1[0-2])$/', $text( 'month' ) ) ? $text( 'month' ) : '',
		'page'  => min( 1000, max( 1, (int) $text( 'page' ) ) ),
	);
}

/** Indirizzo della stessa pagina con una scelta diversa. */
function ad_events_state_url( $id, $state, $change ) {
	$state = array_filter( array_merge( $state, $change ) );
	if ( 1 === (int) ( $state['page'] ?? 0 ) ) {
		unset( $state['page'] );
	}
	$url = remove_query_arg( 'ev' );
	// remove_query_arg non conosce le chiavi annidate.
	$url = preg_replace( '/([?&])ev(%5B|\[)[^&#]*(&|(?=#)|$)/i', '$1', $url );
	$url = rtrim( str_replace( '?&', '?', $url ), '?&' );
	$all = array_filter( array( $id => $state ) + ad_events_other_states( $id ) );
	return $all ? add_query_arg( rawurlencode_deep( array( 'ev' => $all ) ), $url ) : $url;
}

/** Scelte fatte negli altri elenchi della pagina: cambiare pagina in uno non azzera gli altri. */
function ad_events_other_states( $id ) {
	$out = array();
	$raw = isset( $_GET['ev'] ) && is_array( $_GET['ev'] ) ? array_slice( array_keys( $_GET['ev'] ), 0, 10 ) : array(); // phpcs:ignore WordPress.Security -- solo i nomi, puliti qui sotto.
	foreach ( $raw as $other ) {
		$other = (string) $other;
		if ( $other !== (string) $id && preg_match( '/^[a-z0-9_-]{1,60}$/i', $other ) ) {
			$state = array_filter( ad_events_state( $other ) );
			if ( 1 === ( $state['page'] ?? 0 ) ) {
				unset( $state['page'] );
			}
			$out[ $other ] = $state;
		}
	}
	return array_filter( $out );
}

function ad_events_render( $settings ) {
	return ad_events_for_visitor( fn() => ad_events_render_view( $settings ) );
}

function ad_events_render_view( $settings ) {
	$s = wp_parse_args( $settings, ad_events_view_defaults() );
	if ( ! isset( ad_events_layouts()[ $s['layout'] ] ) ) {
		$s['layout'] = 'grid';
	}
	ad_events_enqueue();
	$id       = preg_replace( '/[^a-z0-9_-]/i', '', $s['id'] );
	$state    = ad_events_state( $id );
	$calendar = 'calendar' === $s['layout'];
	$by_month = $calendar || 'month' === $s['paging'];
	$args     = array(
		'scope'    => $state['when'] ? $state['when'] : $s['scope'],
		'cats'     => $state['cat'] ? array( $state['cat'] ) : (array) $s['cats'],
		'none'     => ! empty( $s['none'] ) && 'false' !== $s['none'],
		'status'   => (array) $s['status'],
		'featured' => ! empty( $s['featured'] ) && 'false' !== $s['featured'],
		'unique'   => ! empty( $s['unique'] ) && 'false' !== $s['unique'],
		'place'    => (string) $s['place'],
		'exclude'  => (int) $s['exclude'],
		'search'   => $state['q'],
		'order'    => $s['order'],
		'per_page' => max( 1, min( 100, (int) $s['per_page'] ) ),
		'page'     => $state['page'],
	);
	if ( $state['when'] ) {
		$args['order'] = '';
	}
	$past = 'past' === $args['scope'];
	// Se la lista è limitata a certe categorie, l'indirizzo non può mostrarne altre.
	if ( $state['cat'] && $s['cats'] && ! in_array( $state['cat'], wp_list_pluck( ad_events_filter_terms( $s ), 'slug' ), true ) ) {
		$args['cats'] = (array) $s['cats'];
	}
	$month = '';
	if ( $by_month ) {
		$month            = $state['month'] ? $state['month'] : ( preg_match( '/^\d{4}-\d\d$/', $s['month'] ) ? $s['month'] : ad_events_first_month( $args, in_array( 'last', (array) $s['calendar'], true ) ) );
		$args['scope']    = 'month';
		$past             = false;
		$args['month']    = $month;
		$args['per_page'] = -1;
		$args['unique']   = false;
	}
	$result = ad_events_query( $args );
	$items  = ad_events_data_list( $result['items'] );

	// In un elenco di soli passati "Scaduto" su ogni scheda non dice nulla.
	$quiet = $past || in_array( 'quiet', (array) $s['show'], true );
	if ( $quiet ) {
		$items = array_map( fn( $o ) => $o['expired'] ? array( 'badge' => '' ) + $o : $o, $items );
	}
	if ( '' === (string) $s['empty'] ) {
		$s['empty'] = $past ? __( 'Non ci sono eventi passati.', 'ad-bricks-addons' ) : __( 'Non ci sono eventi in programma.', 'ad-bricks-addons' );
	}

	$html = '<section class="ad-events is-' . esc_attr( $s['layout'] ) . ( $quiet ? ' is-quiet' : '' ) . ( $calendar && in_array( 'popup', (array) $s['calendar'], true ) ? ' is-popup' : '' ) . '" id="ad-events-' . esc_attr( $id ) . '" data-paging="' . esc_attr( $s['paging'] ) . '" aria-label="' . esc_attr__( 'Eventi', 'ad-bricks-addons' ) . '">';
	$html .= ad_events_render_filters( $s, $id, $state );
	if ( $by_month ) {
		$html .= ad_events_render_month_nav( $id, $state, $month, (array) $s['calendar'] );
	}
	if ( $calendar ) {
		$html .= ad_events_render_calendar( $items, $month, $s );
	} elseif ( ! $items ) {
		$html .= '<p class="ad-events-empty">' . esc_html( $s['empty'] ) . '</p>';
	} else {
		$list = '';
		$last = '';
		foreach ( $items as $o ) {
			$key = substr( $o['start'], 0, 7 );
			if ( 'list' === $s['layout'] && ! $by_month && $key !== $last ) {
				$list .= '<li class="ad-events-month" data-month="' . esc_attr( $key ) . '"><h3>' . esc_html( ad_events_format( $o['start'], 'F Y' ) ) . '</h3></li>';
				$last  = $key;
			}
			$list .= '<li>' . ad_events_render_card( $o, $s ) . '</li>';
		}
		$html .= '<ul class="ad-events-items" role="list"' . ( 'slider' === $s['layout'] ? ' tabindex="0"' : '' ) . '>' . $list . '</ul>';
		if ( 'slider' === $s['layout'] && count( $items ) > 1 ) {
			$html .= '<div class="ad-events-arrows"><button type="button" data-ev-slide="-1" aria-label="' . esc_attr__( 'Evento precedente', 'ad-bricks-addons' ) . '">' . ad_events_icon( 'left' ) . '</button><button type="button" data-ev-slide="1" aria-label="' . esc_attr__( 'Evento successivo', 'ad-bricks-addons' ) . '">' . ad_events_icon( 'right' ) . '</button></div>';
		}
		if ( ! $by_month && 'slider' !== $s['layout'] ) {
			$html .= ad_events_render_paging( $s['paging'], $id, $state, $result['pages'] );
		}
	}
	return $html . '</section>';
}

/** Il mese in corso, o il primo con un evento se questo è vuoto. Senza eventi in programma può aprirsi l'ultimo passato. */
function ad_events_first_month( $args, $last = false ) {
	$next = ad_events_query(
		array(
			'scope'    => 'future',
			'per_page' => 1,
			'page'     => 1,
			'unique'   => false,
			'order'    => 'ASC',
		) + $args
	);
	$now  = current_time( 'Y-m' );
	if ( ! $next['items'] && $last ) {
		$past = ad_events_query(
			array(
				'scope'    => 'past',
				'per_page' => 1,
				'page'     => 1,
				'unique'   => false,
				'order'    => 'DESC',
			) + $args
		);
		return $past['items'] ? substr( $past['items'][0]->start_at, 0, 7 ) : $now;
	}
	return $next['items'] ? max( $now, substr( $next['items'][0]->start_at, 0, 7 ) ) : $now;
}

/** Mesi che si possono aprire: due anni attorno a oggi, di più se ci sono eventi. */
function ad_events_span() {
	global $wpdb;
	static $span = null;
	if ( null === $span ) {
		$row  = $wpdb->get_row( $wpdb->prepare( 'SELECT MIN(d.start_at) a, MAX(d.start_at) b FROM ' . ad_events_table() . ' d INNER JOIN ' . ad_net_prefix() . "posts p ON p.ID = d.event_id WHERE p.post_status = 'publish' AND d.status <> %s", AD_EVENTS_REMOVED ) . ( ad_net_on() ? ' AND ' . ad_net_sql( get_current_blog_id() ) : '' ) );
		$year = (int) current_time( 'Y' );
		$span = array(
			min( ( $year - 2 ) . '-01', $row && $row->a ? substr( $row->a, 0, 7 ) : '9999' ),
			max( ( $year + 2 ) . '-12', $row && $row->b ? substr( $row->b, 0, 7 ) : '' ),
		);
	}
	return $span;
}

function ad_events_icon( $name ) {
	$paths = array(
		'left'  => 'M15 5l-7 7 7 7',
		'right' => 'M9 5l7 7-7 7',
		'close' => 'M6 6l12 12M18 6L6 18',
		'pause' => 'M9 6v12M15 6v12',
		'pin'   => 'M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21zM12 7a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5z',
	);
	return '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $paths[ $name ] . '"/></svg>';
}

/** Categorie da proporre nei filtri. */
function ad_events_filter_terms( $s ) {
	if ( ! empty( $s['none'] ) && 'false' !== $s['none'] ) {
		return array();
	}
	$terms = get_terms(
		array(
			'taxonomy'   => 'ad_event_cat',
			'hide_empty' => true,
		)
	);
	$terms = is_array( $terms ) ? $terms : array();
	$only  = array_map( 'strval', (array) $s['cats'] );
	return $only ? array_values(
		array_filter(
			$terms,
			function ( $term ) use ( $only ) {
				return in_array( $term->slug, $only, true ) || in_array( (string) $term->term_id, $only, true ) || in_array( (string) $term->parent, $only, true );
			}
		)
	) : $terms;
}

/** In un modulo GET le scelte già fatte viaggiano in campi nascosti, anche quelle degli altri elenchi. */
function ad_events_hidden_fields( $id, $state ) {
	unset( $state['page'] );
	$html = '';
	foreach ( array( $id => array_filter( $state ) ) + ad_events_other_states( $id ) as $list => $choices ) {
		foreach ( $choices as $key => $value ) {
			$html .= '<input type="hidden" name="ev[' . esc_attr( $list ) . '][' . esc_attr( $key ) . ']" value="' . esc_attr( $value ) . '">';
		}
	}
	return $html;
}

function ad_events_render_filters( $s, $id, $state ) {
	$on   = (array) $s['filters'];
	$html = '';
	$link = function ( $label, $change, $active, $color = '' ) use ( $id, $state ) {
		return '<a data-ev rel="nofollow" href="' . esc_url( ad_events_state_url( $id, $state, $change + array( 'page' => 0 ) ) ) . '"' . ( $active ? ' aria-current="true"' : '' ) . '>' . ( $color ? '<span class="ad-ev-dot" style="--ev-color:' . esc_attr( $color ) . '"></span>' : '' ) . esc_html( $label ) . '</a>';
	};
	if ( in_array( 'search', $on, true ) ) {
		$html .= '<form class="ad-events-search" method="get" role="search" action="' . esc_url( ad_events_state_url( $id, array(), array() ) ) . '">';
		$html .= ad_events_hidden_fields( $id, array( 'q' => '' ) + $state );
		$html .= '<label for="ad-ev-q-' . esc_attr( $id ) . '">' . esc_html__( 'Cerca un evento', 'ad-bricks-addons' ) . '</label><input type="search" id="ad-ev-q-' . esc_attr( $id ) . '" name="ev[' . esc_attr( $id ) . '][q]" value="' . esc_attr( $state['q'] ) . '"><button type="submit">' . esc_html__( 'Cerca', 'ad-bricks-addons' ) . '</button></form>';
	}
	if ( in_array( 'when', $on, true ) && 'calendar' !== $s['layout'] && 'month' !== $s['paging'] ) {
		$when  = $state['when'] ? $state['when'] : $s['scope'];
		$html .= '<nav class="ad-events-tabs" aria-label="' . esc_attr__( 'Periodo', 'ad-bricks-addons' ) . '">' . $link( __( 'In programma', 'ad-bricks-addons' ), array( 'when' => 'future' ), 'future' === $when ) . $link( __( 'Passati', 'ad-bricks-addons' ), array( 'when' => 'past' ), 'past' === $when ) . '</nav>';
	}
	if ( in_array( 'cat', $on, true ) ) {
		$terms = ad_events_filter_terms( $s );
		if ( count( $terms ) > 1 ) {
			$html .= '<nav class="ad-events-cats" aria-label="' . esc_attr__( 'Categorie', 'ad-bricks-addons' ) . '">' . $link( __( 'Tutti', 'ad-bricks-addons' ), array( 'cat' => '' ), ! $state['cat'] );
			foreach ( $terms as $term ) {
				$html .= $link( $term->name, array( 'cat' => $term->slug ), $term->slug === $state['cat'], ad_event_cat_color( $term->term_id ) );
			}
			$html .= '</nav>';
		}
	}
	return $html ? '<div class="ad-events-filters">' . $html . '</div>' : '';
}

function ad_events_render_month_nav( $id, $state, $month, $on = array() ) {
	$at   = new DateTimeImmutable( $month . '-01', new DateTimeZone( 'UTC' ) );
	$span = ad_events_span();
	$name = '<h3 aria-live="polite">' . esc_html( ad_events_format( $month . '-01', 'F Y' ) ) . '</h3>';
	if ( in_array( 'picker', $on, true ) ) {
		$name = '<form class="ad-events-pick" method="get" action="' . esc_url( ad_events_state_url( $id, array(), array() ) ) . '">' . ad_events_hidden_fields( $id, array( 'month' => '' ) + $state ) . '<select name="ev[' . esc_attr( $id ) . '][month]" aria-label="' . esc_attr__( 'Scegli il mese', 'ad-bricks-addons' ) . '">';
		$last = max( $span[1], $month );
		for ( $each = min( $span[0], $month ); $each <= $last; $each = gmdate( 'Y-m', strtotime( $each . '-01 UTC +1 month' ) ) ) {
			$name .= '<option value="' . $each . '"' . selected( $each, $month, false ) . '>' . esc_html( ad_events_format( $each . '-01', 'F Y' ) ) . '</option>';
		}
		$name .= '</select><noscript><button type="submit">' . esc_html__( 'Vai', 'ad-bricks-addons' ) . '</button></noscript></form>';
	}
	$html = '<div class="ad-events-nav">' . $name . '<div>';
	foreach ( array(
		'left'  => array( '-1 month', __( 'Mese precedente', 'ad-bricks-addons' ) ),
		'right' => array( '+1 month', __( 'Mese successivo', 'ad-bricks-addons' ) ),
	) as $icon => $move ) {
		$to = $at->modify( $move[0] );
		// Oltre non c'è nulla: evita che i motori di ricerca seguano i mesi all'infinito.
		if ( $to->format( 'Y-m' ) >= $span[0] && $to->format( 'Y-m' ) <= $span[1] ) {
			$html .= '<a data-ev rel="nofollow" href="' . esc_url( ad_events_state_url( $id, $state, array( 'month' => $to->format( 'Y-m' ) ) ) ) . '" aria-label="' . esc_attr( $move[1] ) . '">' . ad_events_icon( $icon ) . '</a>';
		}
		if ( 'left' === $icon && in_array( 'today', $on, true ) ) {
			$html .= '<a class="ad-events-today" data-ev rel="nofollow" href="' . esc_url( ad_events_state_url( $id, $state, array( 'month' => current_time( 'Y-m' ) ) ) ) . '">' . esc_html__( 'Oggi', 'ad-bricks-addons' ) . '</a>';
		}
	}
	return $html . '</div></div>';
}

function ad_events_render_paging( $type, $id, $state, $pages ) {
	$page = $state['page'];
	if ( $pages < 2 || 'none' === $type ) {
		return '';
	}
	if ( in_array( $type, array( 'numbers', 'arrows' ), true ) ) {
		$html = '<nav class="ad-events-pages" aria-label="' . esc_attr__( 'Pagine', 'ad-bricks-addons' ) . '">';
		$move = function ( $to, $icon, $label ) use ( $type, $pages, $id, $state ) {
			return 'arrows' === $type && $to >= 1 && $to <= $pages ? '<a class="ad-events-step" data-ev href="' . esc_url( ad_events_state_url( $id, $state, array( 'page' => $to ) ) ) . '" aria-label="' . esc_attr( $label ) . '">' . ad_events_icon( $icon ) . '</a>' : '';
		};
		$html .= $move( $page - 1, 'left', __( 'Pagina precedente', 'ad-bricks-addons' ) );
		$prev  = 0;
		for ( $n = 1; $n <= $pages; $n++ ) {
			if ( 1 !== $n && $pages !== $n && abs( $n - $page ) > 1 ) {
				continue;
			}
			$html .= $prev && $n - $prev > 1 ? '<span>…</span>' : '';
			$html .= '<a data-ev href="' . esc_url( ad_events_state_url( $id, $state, array( 'page' => $n ) ) ) . '"' . ( $n === $page ? ' aria-current="page"' : '' ) . '>' . $n . '</a>';
			$prev  = $n;
		}
		return $html . $move( $page + 1, 'right', __( 'Pagina successiva', 'ad-bricks-addons' ) ) . '</nav>';
	}
	return $page < $pages ? '<p class="ad-events-more"><a data-ev-more rel="nofollow" href="' . esc_url( ad_events_state_url( $id, $state, array( 'page' => $page + 1 ) ) ) . '">' . esc_html__( 'Carica altri', 'ad-bricks-addons' ) . '</a></p>' : '';
}

/* ---------- Schede ---------- */

/** Ultimo giorno di un evento. Una serata che finisce dopo mezzanotte resta di un giorno. */
function ad_events_last_day( $start, $end ) {
	$last = substr( $end, 11, 5 ) <= '06:00' ? gmdate( 'Y-m-d', strtotime( substr( $end, 0, 10 ) . ' UTC' ) - DAY_IN_SECONDS ) : substr( $end, 0, 10 );
	return max( $last, substr( $start, 0, 10 ) );
}

function ad_events_render_badges( $o ) {
	$html = '';
	foreach ( array_filter( array( $o['badge'], $o['sold_out'] ? __( 'Esaurito', 'ad-bricks-addons' ) : '' ) ) as $label ) {
		$html .= '<span class="ad-ev-badge">' . esc_html( $label ) . '</span>';
	}
	return $html ? '<span class="ad-ev-badges">' . $html . '</span>' : '';
}

function ad_events_render_card( $o, $s ) {
	$layout = $s['layout'];
	$title  = '<h4 class="ad-ev-title"><a href="' . esc_url( $o['url'] ) . '">' . esc_html( wp_strip_all_tags( $o['title'] ) ) . '</a></h4>';
	$show   = (array) $s['show'];
	$image  = in_array( $layout, array( 'grid', 'cover', 'slider', 'mini' ), true ) ? get_the_post_thumbnail(
		$o['event_id'],
		'mini' === $layout ? 'thumbnail' : $s['image'],
		array(
			'alt'   => '',
			'class' => 'ad-ev-img',
		)
	) : '';
	$day    = '<time class="ad-ev-day" datetime="' . esc_attr( substr( $o['start'], 0, 10 ) ) . '"><b>' . esc_html( ad_events_format( $o['start'], 'j' ) ) . '</b><span>' . esc_html( ad_events_format( $o['start'], 'M' ) ) . '</span></time>';
	$range  = $o['range'];
	if ( $s['date'] ) {
		$range = ad_events_format( $o['start'], $s['date'] );
		$end   = ad_events_format( ad_events_last_day( $o['start'], $o['end'] ), $s['date'] );
		$range = $end === ad_events_format( substr( $o['start'], 0, 10 ), $s['date'] ) ? $range : $range . ' – ' . $end;
	}
	$when    = '<span class="ad-ev-date">' . esc_html( $range . ( $o['has_time'] ? ', ' . $o['time'] : '' ) ) . '</span>';
	$pin     = in_array( 'pin', $show, true ) || 'mini' === $layout ? ad_events_icon( 'pin' ) : '';
	$place   = $o['place'] ? '<span class="ad-ev-place">' . $pin . esc_html( $o['place'] ) . '</span>' : '';
	$address = $o['address'] && ( in_array( 'address', $show, true ) || 'rows' === $layout ) ? '<p class="ad-ev-address">' . esc_html( $o['address'] ) . '</p>' : '';
	$cat    = $o['category'] ? '<span class="ad-ev-cat"><span class="ad-ev-dot"></span>' . esc_html( $o['category'] ) . '</span>' : '';
	// Il link vero è nel titolo e copre tutta la scheda: il pulsante è solo visivo.
	$button = '<span class="ad-ev-button" aria-hidden="true">' . esc_html( '' !== $s['button'] ? $s['button'] : $o['button'] ) . '</span>';
	$badges = ad_events_render_badges( $o );
	$open   = '<article class="ad-ev-card' . ( $o['expired'] ? ' is-expired' : '' ) . ( $image ? ' has-image' : '' ) . '" style="--ev-color:' . esc_attr( $o['color'] ) . ';--ev-text:' . esc_attr( $o['text'] ) . '">';

	switch ( $layout ) {
		case 'list':
		case 'calendar':
			$html = $day . '<div class="ad-ev-body">' . $title . '<p class="ad-ev-meta">' . $when . $place . $cat . '</p>' . $address . $badges . '</div>' . $button;
			break;
		case 'color':
			$top  = '<span class="ad-ev-date">' . esc_html( $range ) . '</span>' . $place;
			$html = ( $pin ? '<div class="ad-ev-top">' . $top . '</div>' : $top ) . '<span class="ad-ev-weekday">' . esc_html( $o['weekday'] ) . '</span>' . $title . $address . $badges . $button;
			break;
		case 'cover':
			$html = $image . $day . '<div class="ad-ev-body">' . $badges . $title . '<p class="ad-ev-meta">' . $when . $place . '</p>' . $address . '</div>';
			break;
		case 'slider':
			$excerpt = wp_trim_words( get_the_excerpt( $o['event_id'] ), 28, '…' );
			$html    = '<div class="ad-ev-body">' . $cat . $title . '<p class="ad-ev-meta">' . $when . $place . '</p>' . $address . ( $excerpt ? '<p class="ad-ev-text">' . esc_html( $excerpt ) . '</p>' : '' ) . $badges . $button . '</div><div class="ad-ev-media">' . $image . '</div>';
			break;
		case 'rows':
			$html = $day . '<div class="ad-ev-body">' . $title . '<p class="ad-ev-meta">' . $when . $place . '</p>' . $address . $badges . '</div>' . $button;
			break;
		case 'mini':
			$html = '<div class="ad-ev-media">' . $image . '</div><div class="ad-ev-body"><p class="ad-ev-meta">' . $when . '</p>' . $title . ( $place ? '<p class="ad-ev-meta">' . $place . '</p>' : '' ) . $address . $badges . '</div>';
			break;
		default:
			$html = '<div class="ad-ev-media">' . $image . $day . '</div><div class="ad-ev-body">' . $cat . $title . '<p class="ad-ev-meta">' . $when . $place . '</p>' . $address . $badges . $button . '</div>';
	}
	return $open . $html . '</article>';
}

/** Griglia del mese a sinistra, eventi del giorno a destra. */
function ad_events_render_calendar( $items, $month, $s ) {
	$on    = (array) $s['calendar'];
	$popup = in_array( 'popup', $on, true );
	$every = ! $popup && in_array( 'days', $on, true );
	$first = new DateTimeImmutable( $month . '-01', new DateTimeZone( 'UTC' ) );
	$total = (int) $first->format( 't' );
	$today = current_time( 'Y-m-d' );
	$days  = array();
	foreach ( $items as $o ) {
		$from = max( substr( $o['start'], 0, 10 ), $month . '-01' );
		$last = min( ad_events_last_day( $o['start'], $o['end'] ), $month . '-' . $total );
		for ( $day = $from; $day <= $last; $day = gmdate( 'Y-m-d', strtotime( $day . ' UTC' ) + DAY_IN_SECONDS ) ) {
			$days[ $day ][] = $o;
		}
	}
	ksort( $days );
	$selected = isset( $days[ $today ] ) ? $today : '';
	foreach ( array_keys( $days ) as $day ) {
		if ( ! $selected && $day >= $today ) {
			$selected = $day;
		}
	}
	// Con tutti gli eventi già passati si apre il più recente.
	$selected = $popup ? '' : ( $selected ? $selected : (string) array_key_last( $days ) );

	$html = '<div class="ad-events-calendar"><table><thead><tr>';
	for ( $n = 0; $n < 7; $n++ ) {
		$name  = ad_events_format( '2024-01-0' . ( $n + 1 ), 'l' ); // Il 1 gennaio 2024 era lunedì.
		$html .= '<th scope="col"><abbr title="' . esc_attr( $name ) . '">' . esc_html( in_array( 'letters', $on, true ) ? mb_strtoupper( mb_substr( $name, 0, 1 ) ) : mb_substr( $name, 0, 3 ) ) . '</abbr></th>';
	}
	$html .= '</tr></thead><tbody><tr>';
	$cell  = (int) $first->format( 'N' ) - 1;
	// Giorni dei mesi vicini nelle caselle che resterebbero vuote.
	$fill  = function ( $from, $count ) use ( $first, $on ) {
		$out = '';
		for ( $n = 0; $n < $count; $n++ ) {
			$out .= in_array( 'outside', $on, true ) ? '<td class="is-out" aria-hidden="true"><span>' . $first->modify( ( $from + $n ) . ' days' )->format( 'j' ) . '</span></td>' : '<td></td>';
		}
		return $out;
	};
	$html .= $fill( -$cell, $cell );
	for ( $n = 1; $n <= $total; $n++, $cell++ ) {
		if ( $cell && 0 === $cell % 7 ) {
			$html .= '</tr><tr>';
		}
		$day     = $month . '-' . sprintf( '%02d', $n );
		$current = $day === $today ? ' aria-current="date"' : '';
		if ( isset( $days[ $day ] ) ) {
			$dots = '';
			foreach ( array_slice( array_unique( wp_list_pluck( $days[ $day ], 'color' ) ), 0, 3 ) as $color ) {
				$dots .= '<i class="ad-ev-dot" style="--ev-color:' . esc_attr( $color ) . '"></i>';
			}
			/* translators: %d: numero di eventi */
			$label = ad_events_format( $day, 'j F' ) . ', ' . sprintf( _n( '%d evento', '%d eventi', count( $days[ $day ] ), 'ad-bricks-addons' ), count( $days[ $day ] ) );
			$html .= '<td><button type="button" data-ev-day="' . $day . '"' . ( $popup ? ' aria-haspopup="dialog"' : ' aria-pressed="' . ( $day === $selected ? 'true' : 'false' ) . '"' ) . ' aria-label="' . esc_attr( $label ) . '"' . $current . '><span>' . $n . '</span><span class="ad-ev-dots">' . $dots . '</span></button></td>';
		} elseif ( $every ) {
			$html .= '<td><button type="button" class="is-free" data-ev-day="' . $day . '" aria-pressed="false" aria-label="' . esc_attr( ad_events_format( $day, 'l j F' ) ) . '"' . $current . '><span>' . $n . '</span></button></td>';
		} else {
			$html .= '<td' . $current . '><span>' . $n . '</span></td>';
		}
	}
	$html .= $fill( $total, ( 7 - $cell % 7 ) % 7 ) . '</tr></tbody></table></div>';
	$html .= $popup ? '<noscript><style>.ad-events-popup{display:block!important;position:static!important}.ad-events-popup [hidden]{display:block!important}.ad-events-close{display:none!important}</style></noscript><dialog class="ad-events-popup" aria-label="' . esc_attr__( 'Eventi', 'ad-bricks-addons' ) . '"><button type="button" class="ad-events-close" data-ev-close aria-label="' . esc_attr__( 'Chiudi', 'ad-bricks-addons' ) . '">' . ad_events_icon( 'close' ) . '</button>' : '';
	$html .= '<div class="ad-events-agenda"' . ( $popup ? '' : ' aria-live="polite"' ) . '>';
	if ( in_array( 'images', $on, true ) ) {
		$s['layout'] = 'mini';
	}
	if ( ! $days && ! $popup ) {
		$html .= '<p class="ad-events-empty" data-ev-none>' . esc_html__( 'Nessun evento in questo mese.', 'ad-bricks-addons' ) . '</p>';
	}
	foreach ( $days as $day => $list ) {
		$html .= '<div data-ev-agenda="' . $day . '"' . ( $day === $selected ? '' : ' hidden' ) . '><h4>' . esc_html( ad_events_format( $day, 'l j F' ) ) . '</h4><ul class="ad-events-items' . ( 'mini' === $s['layout'] ? ' is-mini' : '' ) . '" role="list">';
		foreach ( $list as $o ) {
			$html .= '<li>' . ad_events_render_card( $o, $s ) . '</li>';
		}
		$html .= '</ul></div>';
	}
	// Il giorno senza eventi: il titolo lo scrive events.js, dall'etichetta della casella.
	$html .= $every ? '<div data-ev-agenda="" hidden><h4></h4><p class="ad-events-empty">' . esc_html__( 'Nessun evento in questo giorno.', 'ad-bricks-addons' ) . '</p></div>' : '';
	return $html . '</div>' . ( $popup ? '</dialog>' : '' );
}
