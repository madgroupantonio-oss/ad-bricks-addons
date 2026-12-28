<?php
/**
 * Dopo il passaggio da Events Manager: stessi indirizzi, vecchi link che funzionano
 * ancora, cicli e codici di prima che trovano i nostri eventi.
 * Finché Events Manager è attivo comanda lui, e qui non cambia nulla per i visitatori.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Stato dell'importazione: started, finished, slugs, before, templates. Vuoto se non è mai stata fatta. */
function ad_em_state() {
	$state = get_option( 'ad_em' );
	return is_array( $state ) ? $state : array();
}

function ad_em_active() {
	return defined( 'EM_VERSION' );
}

/** L'importazione è finita ed Events Manager è spento: gli eventi siamo noi. */
function ad_em_moved() {
	return ! ad_em_active() && ! empty( ad_em_state()['finished'] );
}

/* ---------- Indirizzi ---------- */

add_filter(
	'ad_events_slugs',
	function ( $slugs ) {
		if ( ad_em_active() ) {
			// Due contenuti diversi non possono stare allo stesso indirizzo.
			$theirs = trim( (string) get_option( 'dbem_cp_events_slug', 'events' ), '/' );
			return $theirs === $slugs[0] ? array_map( fn( $slug ) => 'nuovi-' . $slug, $slugs ) : $slugs;
		}
		$state = ad_em_state();
		// Se poi si sceglie un altro indirizzo nelle impostazioni, vale quello.
		if ( empty( $state['finished'] ) || empty( $state['slugs'][0] ) || ad_addons_get( 'events_slug' ) !== $state['before'] ) {
			return $slugs;
		}
		return array_map( fn( $slug, $own ) => $slug ? $slug : $own, $state['slugs'], $slugs );
	}
);

/** /eventi/luoghi/ può essere una pagina vera sotto quella degli eventi: se non c'è un evento con quel nome, vale lei. */
add_filter(
	'request',
	function ( $vars ) {
		if ( empty( $vars['ad_event'] ) || ! ad_em_moved() || get_page_by_path( $vars['ad_event'], OBJECT, 'ad_event' ) ) {
			return $vars;
		}
		$path = ad_events_slugs()[0] . '/' . $vars['ad_event'];
		return get_page_by_path( $path ) ? array( 'pagename' => $path ) : $vars;
	}
);

/** Vecchi indirizzi che non ci sono più: singole date, file .ics, indirizzo cambiato dopo. */
add_action(
	'template_redirect',
	function () {
		if ( ! is_404() || ! ad_em_moved() ) {
			return;
		}
		$path = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '', PHP_URL_PATH ), '/' );
		$base = (string) ( ad_em_state()['slugs'][0] ?? '' );
		if ( ! $base || ! preg_match( '#(?:^|/)' . preg_quote( $base, '#' ) . '/([^/]+)(?:/|$)#', $path, $m ) ) {
			return;
		}
		$to = ad_em_find_slug( sanitize_title( $m[1] ) );
		if ( $to ) {
			wp_safe_redirect( $to, 301, 'SupermegaYeah toolkit' );
			exit;
		}
	},
	5
);

/** Nostro indirizzo per il nome che un evento, o una sua data, aveva prima. */
function ad_em_find_slug( $slug ) {
	global $wpdb;
	if ( '' === $slug ) {
		return '';
	}
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT m.post_id, m.meta_value FROM {$wpdb->postmeta} m INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id AND p.post_status = 'publish' WHERE m.meta_key = '_ad_em_slug' AND (m.meta_value = %s OR m.meta_value LIKE %s) LIMIT 1", $slug, $wpdb->esc_like( $slug ) . '|%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	if ( ! $row ) {
		return '';
	}
	$date = explode( '|', $row->meta_value )[1] ?? '';
	return $date ? add_query_arg( 'data', $date, get_permalink( $row->post_id ) ) : get_permalink( $row->post_id );
}

/** Finché ci sono tutti e due, i motori di ricerca vedono solo gli originali. */
add_filter(
	'wp_robots',
	function ( $robots ) {
		if ( ad_em_active() && is_singular( 'ad_event' ) && get_post_meta( get_queried_object_id(), '_ad_em', true ) ) {
			return array(
				'noindex' => true,
				'follow'  => true,
			);
		}
		return $robots;
	},
	99
);

/* ---------- Campi che i cicli e i tag di prima leggevano ---------- */

add_action( 'ad_event_changed', 'ad_em_mirror' );
add_action(
	'ad_events_hourly',
	function () {
		if ( ! ad_em_state() ) {
			return;
		}
		// Nelle serie la prossima data cambia da sola, giorno dopo giorno.
		foreach ( get_posts(
			array(
				'post_type'      => 'ad_event',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'lang'           => '',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array(
						'key'     => 'ad_event_freq',
						'value'   => array( 'day', 'week', 'month', 'list' ),
						'compare' => 'IN',
					),
				),
			)
		) as $id ) {
			ad_em_mirror( $id );
		}
	}
);

/** Cambiando un campo nella schermata Eventi cambia anche quello di prima, che i modelli leggono ancora. */
function ad_em_mirror_fields( $id ) {
	if ( ! get_post_meta( $id, '_ad_em', true ) ) {
		return;
	}
	foreach ( ad_em_state()['fields'] ?? array() as $field => $name ) {
		update_post_meta( $id, $name, wp_slash( ad_event_meta( $id, 'x_' . $field ) ) );
	}
}

/** Scrive la prossima data (o l'ultima) nei campi _event_... di Events Manager. */
function ad_em_mirror( $id ) {
	if ( ! ad_em_state() ) {
		return;
	}
	ad_em_mirror_fields( $id );
	ad_em_mirror_dates( $id );
}

function ad_em_mirror_dates( $id ) {
	$now  = current_time( 'mysql' );
	$best = null;
	foreach ( ad_events_get_dates( $id ) as $row ) {
		if ( AD_EVENTS_REMOVED === $row->status ) {
			continue;
		}
		$best = $row;
		if ( $row->end_at >= $now ) {
			break;
		}
	}
	if ( ! $best ) {
		return;
	}
	$utc    = fn( $when ) => get_gmt_from_date( $when );
	$values = array(
		'_event_start_date'  => substr( $best->start_at, 0, 10 ),
		'_event_end_date'    => substr( $best->end_at, 0, 10 ),
		'_event_start_time'  => substr( $best->start_at, 11 ),
		'_event_end_time'    => substr( $best->end_at, 11 ),
		'_event_start_local' => $best->start_at,
		'_event_end_local'   => $best->end_at,
		'_event_start'       => $utc( $best->start_at ),
		'_event_end'         => $utc( $best->end_at ),
		'_event_all_day'     => ad_event_meta( $id, 'all_day' ) ? '1' : '0',
	);
	foreach ( $values as $key => $value ) {
		update_post_meta( $id, $key, $value );
	}
}

/* ---------- Cicli fatti per il contenuto "event" ---------- */

add_action(
	'pre_get_posts',
	function ( $query ) {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return;
		}
		$types = (array) $query->get( 'post_type' );
		if ( ! in_array( 'event', $types, true ) || post_type_exists( 'event' ) || ! ad_em_moved() ) {
			return;
		}
		$types = array_values( array_unique( array_map( fn( $type ) => 'event' === $type ? 'ad_event' : $type, $types ) ) );
		$query->set( 'post_type', 1 === count( $types ) ? $types[0] : $types );
		$tax = $query->get( 'tax_query' );
		if ( is_array( $tax ) && $tax ) {
			$query->set( 'tax_query', ad_em_tax_query( $tax ) );
		}
	},
	1
);

function ad_em_tax_query( $list ) {
	$names = array(
		'event-categories' => 'ad_event_cat',
		'event-tags'       => 'ad_event_tag',
	);
	foreach ( $list as $i => $one ) {
		if ( ! is_array( $one ) ) {
			continue;
		}
		if ( ! isset( $one['taxonomy'] ) ) {
			$list[ $i ] = ad_em_tax_query( $one );
		} elseif ( isset( $names[ $one['taxonomy'] ] ) ) {
			$list[ $i ]['taxonomy'] = $names[ $one['taxonomy'] ];
			if ( in_array( $one['field'] ?? 'term_id', array( 'term_id', 'id' ), true ) && isset( $one['terms'] ) ) {
				$list[ $i ]['terms'] = array_map( 'ad_em_new_term', (array) $one['terms'] );
			}
		}
	}
	return $list;
}

function ad_em_new_term( $old ) {
	global $wpdb;
	$new = $wpdb->get_var( $wpdb->prepare( "SELECT term_id FROM {$wpdb->termmeta} WHERE meta_key = '_ad_em_term' AND meta_value = %s LIMIT 1", (string) $old ) ); // phpcs:ignore WordPress.DB
	return $new ? (int) $new : $old;
}

/* ---------- Codici brevi di prima ---------- */

/** Su un nostro evento rispondiamo noi anche prima del passaggio, così la prova è vera. */
add_filter(
	'pre_do_shortcode_tag',
	function ( $out, $tag, $atts, $m ) {
		if ( 'event' !== $tag || false !== $out || ! ad_em_active() || ! ad_em_state() ) {
			return $out;
		}
		$atts = is_array( $atts ) ? $atts : array();
		$ours = ! empty( $atts['post_id'] ) ? 'ad_event' === get_post_type( (int) $atts['post_id'] ) : empty( $atts['event'] ) && 'ad_event' === get_post_type();
		return $ours ? ad_em_shortcode_event( $atts, $m[5] ?? '' ) : $out;
	},
	10,
	4
);

add_action(
	'init',
	function () {
		if ( ! ad_em_moved() ) {
			return;
		}
		require_once __DIR__ . '/read.php';
		foreach ( ad_em_shortcodes() as $tag ) {
			// Quelli senza un equivalente restano vuoti: meglio di un codice scritto nella pagina.
			$calls = array(
				'event'               => 'ad_em_shortcode_event',
				'events_list'         => 'ad_em_shortcode_list',
				'events_list_grouped' => 'ad_em_shortcode_list',
				'events_calendar'     => fn() => do_shortcode( '[ad_events layout="calendar"]' ),
			);
			if ( ! shortcode_exists( $tag ) ) {
				add_shortcode( $tag, $calls[ $tag ] ?? '__return_empty_string' );
			}
		}
	},
	20
);

function ad_em_shortcode_event( $atts, $format = '' ) {
	global $wpdb;
	$id = 0;
	if ( ! empty( $atts['post_id'] ) && 'ad_event' === get_post_type( (int) $atts['post_id'] ) ) {
		$id = (int) $atts['post_id'];
	} elseif ( ! empty( $atts['post_id'] ) ) {
		$id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_ad_em_post' AND meta_value = %s LIMIT 1", (string) absint( $atts['post_id'] ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	} elseif ( ! empty( $atts['event'] ) ) {
		$id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_ad_em' AND meta_value = %s LIMIT 1", (string) absint( $atts['event'] ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	} else {
		$id = get_the_ID();
	}
	$o = $id && 'publish' === get_post_status( $id ) || get_the_ID() === $id ? ad_event_current( $id ) : null;
	if ( ! $o ) {
		return '';
	}
	require_once __DIR__ . '/placeholders.php';
	return trim( (string) $format ) ? do_shortcode( ad_em_fill( html_entity_decode( $format ), $o ) ) : ad_event_render( $o );
}

function ad_em_shortcode_list( $atts, $format = '' ) {
	$atts  = is_array( $atts ) ? $atts : array();
	$scope = (string) ( $atts['scope'] ?? 'future' );
	$scope = in_array( $scope, array( 'past', 'all' ), true ) ? $scope : 'future';
	$limit = (int) ( $atts['limit'] ?? 10 );
	$cats  = array();
	foreach ( array_filter( array_map( 'trim', explode( ',', (string) ( $atts['category'] ?? '' ) ) ) ) as $cat ) {
		$cats[] = is_numeric( $cat ) ? ad_em_new_term( $cat ) : sanitize_title( $cat );
	}
	if ( ! trim( (string) $format ) ) {
		return do_shortcode( '[ad_events layout="grid" scope="' . $scope . '" per_page="' . ( $limit > 0 ? $limit : 100 ) . '" cats="' . esc_attr( implode( ',', $cats ) ) . '"]' );
	}
	require_once __DIR__ . '/placeholders.php';
	$found = ad_events_query(
		array(
			'scope'    => $scope,
			'cats'     => $cats,
			'per_page' => $limit > 0 ? $limit : 100,
			'order'    => (string) ( $atts['order'] ?? 'ASC' ),
		)
	);
	$html  = '';
	foreach ( ad_events_data_list( $found['items'] ) as $o ) {
		$html .= ad_em_fill( html_entity_decode( $format ), $o );
	}
	return $html;
}

/** La pagina degli eventi la riempiva Events Manager: se è vuota, ora lo facciamo noi. */
add_filter(
	'the_content',
	function ( $content ) {
		if ( '' !== trim( wp_strip_all_tags( $content, true ) ) || ! is_page() || ! in_the_loop() || ! is_main_query() || ! ad_em_moved() || get_the_ID() !== (int) get_option( 'dbem_events_page' ) ) {
			return $content;
		}
		return $content . do_shortcode( '[ad_events layout="list" filters="cat,when,search" paging="more"]' );
	},
	20
);
