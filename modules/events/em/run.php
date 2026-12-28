<?php
/**
 * Importazione da Events Manager: crea eventi nostri e lascia gli originali come sono.
 * Si può ripetere: quello che è già stato importato non viene toccato.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL

require_once __DIR__ . '/read.php';
require_once __DIR__ . '/templates.php';
require_once __DIR__ . '/repair.php';

/** Già importati: chiave => id del nostro evento. */
function ad_em_done() {
	global $wpdb;
	$rows = $wpdb->get_results( "SELECT m.meta_value AS k, m.post_id AS id FROM {$wpdb->postmeta} m INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key = '_ad_em' AND p.post_type = 'ad_event' AND p.post_status <> 'trash'" );
	return array_map( 'intval', wp_list_pluck( $rows, 'id', 'k' ) );
}

/** Vecchio contenuto => nostro evento, comprese le singole date di una serie. */
function ad_em_post_map() {
	global $wpdb;
	$rows = $wpdb->get_results( "SELECT m.meta_value AS k, m.post_id AS id FROM {$wpdb->postmeta} m INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key = '_ad_em_post' AND p.post_status <> 'trash' ORDER BY m.post_id DESC" );
	return array_map( 'intval', wp_list_pluck( $rows, 'id', 'k' ) );
}

/** Vecchia categoria o tag => nostro termine. */
function ad_em_term_map() {
	global $wpdb;
	return array_map( 'intval', wp_list_pluck( $wpdb->get_results( "SELECT meta_value AS k, term_id AS id FROM {$wpdb->termmeta} WHERE meta_key = '_ad_em_term'" ), 'id', 'k' ) );
}

/** Quello che il pannello mostra prima e dopo. */
function ad_em_plan() {
	global $wpdb;
	$plan   = ad_em_units();
	$done   = ad_em_done();
	$state  = ad_em_state();
	$count  = array(
		'events'   => count( $plan['units'] ),
		'done'     => count( array_intersect_key( $done, $plan['units'] ) ),
		'series'   => count( array_filter( $plan['units'], fn( $unit ) => $unit['series'] ) ),
		'dates'    => array_sum( array_map( fn( $unit ) => count( $unit['dates'] ), $plan['units'] ) ),
		'cats'     => count( ad_em_terms( 'event-categories' ) ),
		'tags'     => count( ad_em_terms( 'event-tags' ) ),
		'places'   => count( array_unique( array_filter( array_map( fn( $unit ) => (int) $unit['main']->location_id, $plan['units'] ) ) ) ),
		'bookings' => ad_em_table( 'bookings' ) ? (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . ad_em_table( 'bookings' ) ) : 0,
		'fields'   => array_map( 'ad_em_label', array_keys( ad_em_custom_keys() ) ),
	);
	$titles = fn( $ids ) => array_map(
		fn( $id ) => array(
			'name' => ad_events_plain( get_the_title( $id ) ),
			'url'  => (string) get_edit_post_link( $id, 'raw' ),
		),
		$ids
	);
	return array(
		'active'    => ad_em_active(),
		'count'     => $count,
		'skipped'   => $plan['skipped'],
		'templates' => $titles( wp_list_pluck( ad_em_templates(), 'ID' ) ),
		'copies'    => $titles( array_values( array_filter( $state['templates'] ?? array(), 'get_post_status' ) ) ),
		'notes'     => ad_em_notes( $plan ),
		'finished'  => ! empty( $state['finished'] ),
		'nomap'     => count( ad_em_no_map() ),
		'slug'      => ad_em_slugs()[0],
		'plugins'   => admin_url( 'plugins.php' ),
		'example'   => ad_em_example( $done ),
		'nocountry' => ! empty( $state['nocountry'] ),
		'country'   => ad_em_countries( $plan['units'] ),
		'repair'    => ad_em_repair_plan( $plan['units'], $done ),
	);
}

/** Un evento importato da aprire per controllare. */
function ad_em_example( $done ) {
	foreach ( array_reverse( $done ) as $id ) {
		if ( 'publish' === get_post_status( $id ) ) {
			return get_permalink( $id );
		}
	}
	return '';
}

/** Quello che non si può convertire da solo, detto prima di cominciare. */
function ad_em_notes( $plan ) {
	global $wpdb;
	$notes = array();
	$add   = function ( $text, $links = array() ) use ( &$notes ) {
		$notes[] = array(
			'text'  => $text,
			'links' => $links,
		);
	};
	$rows  = array_map( fn( $unit ) => $unit['main'], $plan['units'] );
	$link  = fn( $row ) => array(
		'name' => ad_events_plain( $row->post->post_title ),
		'url'  => admin_url( 'post.php?action=edit&post=' . (int) $row->post_id ),
	);
	$some  = fn( $test ) => array_values( array_filter( $rows, $test ) );
	// Il gemello di una serie è lo stesso contenuto: si nomina una volta.
	$first = fn( $list ) => array_map( $link, array_slice( array_values( array_column( $list, null, 'post_id' ) ), 0, 20 ) );

	$gaps = $some( fn( $row ) => ad_em_gallery_gap( $row->post_id ) > 0 );
	if ( $gaps ) {
		$add( __( 'Nella galleria mancano delle immagini, cancellate dalla libreria. Le altre si importano.', 'ad-bricks-addons' ), $first( $gaps ) );
	}
	if ( $plan['skipped']['trash'] ) {
		/* translators: %d: numero */
		$add( sprintf( __( 'Nel cestino di Events Manager: %d. Non si importano.', 'ad-bricks-addons' ), $plan['skipped']['trash'] ) );
	}
	if ( $plan['skipped']['orphan'] ) {
		/* translators: %d: numero */
		$add( sprintf( __( 'Righe di Events Manager senza più il loro contenuto: %d. Non si importano.', 'ad-bricks-addons' ), $plan['skipped']['orphan'] ) );
	}
	$code = ad_em_code();
	if ( $code ) {
		$add( __( 'Importante: qui c\'è del codice che chiama Events Manager. Prima di disattivarlo va cambiato, altrimenti il sito può andare in errore.', 'ad-bricks-addons' ), $code );
	}
	$night = $some( fn( $row ) => ! ad_em_all_day( $row ) && '00:00:00' === $row->event_start_time && '00:00:00' === $row->event_end_time );
	if ( $night ) {
		$add( __( 'Iniziano e finiscono a mezzanotte: forse l\'ora non era stata scritta. Arrivano con inizio alle 00:00.', 'ad-bricks-addons' ), $first( $night ) );
	}
	$zones = $some( fn( $row ) => $row->event_timezone && ! ad_em_all_day( $row ) && ! ad_em_same_zone( $row ) );
	if ( $zones ) {
		$add( __( 'Hanno un fuso orario diverso da quello del sito. L\'ora resta quella scritta: controlla che vada bene.', 'ad-bricks-addons' ), $first( $zones ) );
	}
	$empty = array();
	foreach ( $plan['units'] as $unit ) {
		if ( $unit['series'] && ! $unit['dates'] ) {
			$empty[] = $unit['main'];
		}
	}
	if ( $empty ) {
		$add( __( 'Serie senza nessuna data: arrivano in bozza, con la sola prima data.', 'ad-bricks-addons' ), $first( $empty ) );
	}
	$long = array();
	foreach ( $plan['units'] as $unit ) {
		if ( count( $unit['dates'] ) > AD_EVENTS_MAX ) {
			$long[] = $unit['main'];
		}
	}
	if ( $long ) {
		/* translators: %d: numero */
		$add( sprintf( __( 'Serie con più di %d date: si importano le più recenti.', 'ad-bricks-addons' ), AD_EVENTS_MAX ), $first( $long ) );
	}
	$slots = ad_em_table( 'event_timeslots' );
	if ( $slots ) {
		$ids  = array_map( 'intval', $wpdb->get_col( "SELECT event_id FROM $slots GROUP BY event_id HAVING COUNT(*) > 1" ) );
		$many = $some( fn( $row ) => in_array( $row->event_id, $ids, true ) );
		if ( $many ) {
			$add( __( 'Hanno più fasce orarie nello stesso giorno: arriva un solo orario.', 'ad-bricks-addons' ), $first( $many ) );
		}
	}
	$online = $some( fn( $row ) => $row->event_location_type && ! ad_em_online_link( $row ) );
	if ( $online ) {
		$add( __( 'Sono online ma il link lo creava Events Manager: scrivilo a mano dopo l\'importazione.', 'ad-bricks-addons' ), $first( $online ) );
	}
	$tickets = ad_em_table( 'tickets' );
	if ( $tickets ) {
		$ids  = array_map( 'intval', $wpdb->get_col( "SELECT event_id FROM $tickets GROUP BY event_id HAVING COUNT(*) > 1" ) );
		$many = $some( fn( $row ) => (int) $row->event_rsvp && in_array( $row->event_id, $ids, true ) );
		if ( $many ) {
			$add( __( 'Hanno più tipi di biglietto: diventano un prezzo dal più basso al più alto e un totale di posti.', 'ad-bricks-addons' ), $first( $many ) );
		}
		if ( (int) $wpdb->get_var( "SELECT COUNT(*) FROM $tickets WHERE ticket_price > 0" ) && $some( fn( $row ) => (int) $row->event_rsvp ) ) {
			$add( __( 'Ci sono biglietti a pagamento: il prezzo si vede, ma il modulo Eventi non incassa.', 'ad-bricks-addons' ) );
		}
	}
	$bookings = ad_em_table( 'bookings' );
	if ( $bookings ) {
		$wait = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $bookings WHERE booking_status IN (0, 4, 5)" );
		if ( $wait && ad_em_option( 'bookings_approval', 1 ) ) {
			/* translators: %d: numero */
			$add( sprintf( __( 'Prenotazioni in attesa di approvazione o di pagamento: %d. Arrivano come confermate, con una nota che lo dice.', 'ad-bricks-addons' ), $wait ) );
		}
		$lost = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $bookings WHERE booking_status > 5" );
		if ( $lost ) {
			/* translators: %d: numero */
			$add( sprintf( __( 'Prenotazioni in lista d\'attesa o mai completate: %d. Non si importano.', 'ad-bricks-addons' ), $lost ) );
		}
		if ( (int) ad_addons_get( 'events_keep_days' ) ) {
			$add( __( 'Nelle impostazioni degli eventi hai scelto di cancellare i dati delle prenotazioni dopo un po\': vale anche per quelle importate.', 'ad-bricks-addons' ) );
		}
	}
	$places = ad_em_table( 'locations' );
	$pages  = $places ? (int) $wpdb->get_var( "SELECT COUNT(*) FROM $places l INNER JOIN {$wpdb->posts} p ON p.ID = l.post_id WHERE p.post_status = 'publish' AND p.post_content <> ''" ) : 0;
	if ( $pages ) {
		/* translators: %d: numero */
		$add( sprintf( __( 'Luoghi con una pagina e un testo propri: %d. Nome, indirizzo e mappa passano nell\'evento; le pagine dei luoghi spariscono quando disattivi Events Manager.', 'ad-bricks-addons' ), $pages ) );
	}
	if ( ad_em_terms( 'event-organizers' ) ) {
		$add( __( 'Gli organizzatori non si importano.', 'ad-bricks-addons' ) );
	}
	$comments = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->comments} c INNER JOIN {$wpdb->posts} p ON p.ID = c.comment_post_ID WHERE p.post_type = 'event' AND c.comment_approved = '1'" );
	if ( $comments ) {
		/* translators: %d: numero */
		$add( sprintf( __( 'Commenti sotto gli eventi: %d. Non si importano.', 'ad-bricks-addons' ), $comments ) );
	}
	if ( class_exists( 'ACF' ) || function_exists( 'acf_get_field_groups' ) ) {
		$groups = array_filter( (array) acf_get_field_groups(), fn( $group ) => false !== strpos( (string) wp_json_encode( $group['location'] ?? array() ), '"event"' ) );
		if ( $groups ) {
			/* translators: %s: nomi dei gruppi di campi */
			$add( sprintf( __( 'Campi ACF usati negli eventi (%s): i valori arrivano e si leggono nel sito, ma nella schermata Eventi non si modificano.', 'ad-bricks-addons' ), implode( ', ', wp_list_pluck( $groups, 'title' ) ) ) );
		}
	}
	return array_merge( $notes, ad_em_site_notes() );
}

function ad_em_same_zone( $row ) {
	try {
		$when = new DateTime( $row->event_start_date . ' ' . ( $row->event_start_time ? $row->event_start_time : '00:00:00' ), new DateTimeZone( preg_replace( '/^UTC([+-])/', '$1', (string) $row->event_timezone ) ) );
	} catch ( Exception $e ) {
		return false;
	}
	return $when->getOffset() === wp_timezone()->getOffset( $when );
}

/** Link per partecipare online, se è un indirizzo scritto a mano. */
function ad_em_online_link( $row ) {
	$base = '_event_location_' . $row->event_location_type;
	foreach ( array( $base, $base . '_url' ) as $key ) {
		$value = get_post_meta( (int) $row->post_id, $key, true );
		if ( is_string( $value ) && preg_match( '#^https?://#', $value ) ) {
			return $value;
		}
	}
	return '';
}

/* ---------- Importazione ---------- */

/**
 * Importa finché c'è tempo, poi si ferma: il pannello richiama finché non è finito.
 *
 * @return array done, total, finished.
 */
function ad_em_run( $seconds = 8 ) {
	// I plugin che pubblicano altrove o avvisano gli iscritti si fermano durante un'importazione.
	if ( ! defined( 'WP_IMPORTING' ) ) {
		define( 'WP_IMPORTING', true );
	}
	$start = microtime( true );
	$state = ad_em_state();
	if ( empty( $state['started'] ) ) {
		$state = array(
			'started' => time(),
			'slugs'   => ad_em_slugs(),
			'before'  => ad_addons_get( 'events_slug' ),
		) + $state;
		update_option( 'ad_em', $state );
	}
	// Il testo è già nel sito: va copiato com'è, compresi i video incorporati.
	kses_remove_filters();
	ad_em_fields();
	$terms = ad_em_import_terms();
	$units = ad_em_units()['units'];
	$done  = ad_em_done();
	foreach ( $units as $key => $unit ) {
		if ( isset( $done[ $key ] ) ) {
			continue;
		}
		$id = ad_em_import_unit( (string) $key, $unit, $terms );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		$done[ $key ] = $id;
		if ( microtime( true ) - $start > $seconds ) {
			break;
		}
	}
	$count = count( array_intersect_key( $done, $units ) );
	$left  = $count < count( $units );
	if ( ! $left ) {
		ad_em_link_languages();
		$state              = ad_em_state();
		$state['templates'] = ad_em_import_templates( $state['templates'] ?? array() );
		$state['finished']  = time();
		update_option( 'ad_em', $state );
	}
	return array(
		'done'     => $count,
		'total'    => count( $units ),
		'finished' => ! $left,
	);
}

/** Gli attributi di Events Manager diventano campi in più. */
function ad_em_fields() {
	$fields = ad_events_custom_fields();
	$labels = array_map( 'mb_strtolower', wp_list_pluck( $fields, 'label' ) );
	$new    = array();
	foreach ( ad_em_custom_keys() as $name => $values ) {
		if ( in_array( mb_strtolower( ad_em_label( $name ) ), $labels, true ) ) {
			continue;
		}
		$links  = array_filter( $values, fn( $value ) => preg_match( '#^https?://\S+$#', trim( $value ) ) );
		$type   = $values && count( $links ) === count( $values ) ? 'url' : ( array_filter( $values, fn( $value ) => false !== strpos( trim( $value ), "\n" ) || mb_strlen( $value ) > 120 ) ? 'textarea' : 'text' );
		$new[]  = array(
			'label' => ad_em_label( $name ),
			'type'  => $type,
		);
	}
	if ( $new ) {
		$options                  = (array) get_option( 'ad_addons_options', array() );
		$options['events_custom'] = ad_events_sanitize_custom( array_merge( $fields, $new ) );
		update_option( 'ad_addons_options', $options );
	}
	// Quale vecchio campo alimenta quale campo nostro: serve anche a tenerli uguali dopo.
	$keys  = array_column( ad_events_custom_fields(), 'key', 'label' );
	$state = ad_em_state();
	foreach ( array_keys( ad_em_custom_keys() ) as $name ) {
		if ( isset( $keys[ ad_em_label( $name ) ] ) ) {
			$state['fields'][ $keys[ ad_em_label( $name ) ] ] = $name;
		}
	}
	update_option( 'ad_em', $state );
}

/** "eta_consigliata" si legge "Eta consigliata". */
function ad_em_label( $name ) {
	return preg_match( '/^[a-z0-9_-]+$/', $name ) ? ucfirst( trim( strtr( $name, '_-', '  ' ) ) ) : $name;
}

/** Categorie e tag con descrizione, livelli e colore. Ritorna vecchio id => nuovo id. */
function ad_em_import_terms() {
	global $wpdb;
	$map   = ad_em_term_map();
	$metas = ad_em_table( 'meta' );
	foreach ( array(
		'event-categories' => 'ad_event_cat',
		'event-tags'       => 'ad_event_tag',
	) as $from => $to ) {
		$todo = ad_em_terms( $from );
		// Prima i livelli più alti: ogni giro crea quelli il cui genitore c'è già.
		for ( $round = 0; $todo && $round < 10; $round++ ) {
			foreach ( $todo as $i => $term ) {
				if ( isset( $map[ $term->term_id ] ) && term_exists( $map[ $term->term_id ], $to ) ) {
					unset( $todo[ $i ] );
					continue;
				}
				if ( (int) $term->parent && ! isset( $map[ $term->parent ] ) && $round < 9 ) {
					continue;
				}
				$same = get_term_by( 'slug', $term->slug, $to );
				$new  = $same ? array( 'term_id' => $same->term_id ) : wp_insert_term(
					wp_slash( $term->name ),
					$to,
					array(
						'slug'        => $term->slug,
						'description' => wp_slash( $term->description ),
						'parent'      => $map[ $term->parent ] ?? 0,
					)
				);
				if ( is_wp_error( $new ) ) {
					$new = array( 'term_id' => (int) $new->get_error_data( 'term_exists' ) );
				}
				unset( $todo[ $i ] );
				if ( ! $new['term_id'] ) {
					continue;
				}
				$map[ $term->term_id ] = (int) $new['term_id'];
				update_term_meta( $new['term_id'], '_ad_em_term', $term->term_id );
				if ( $same ) {
					continue;
				}
				update_term_meta( $new['term_id'], '_ad_em_new', 1 );
				$color = $metas ? $wpdb->get_var( $wpdb->prepare( "SELECT meta_value FROM $metas WHERE object_id = %d AND meta_key = %s", $term->term_id, ( 'ad_event_cat' === $to ? 'category' : 'tag' ) . '-bgcolor' ) ) : '';
				if ( preg_match( '/^#[0-9a-f]{6}$/i', (string) $color ) ) {
					update_term_meta( $new['term_id'], 'ad_color', strtoupper( $color ) );
				}
				if ( function_exists( 'ad_lang_of' ) && ad_lang_default() ) {
					$lang = ad_lang_of( $term->term_id, 'term' );
					ad_lang_set( $new['term_id'], $lang ? $lang : ad_lang_default(), 'term' );
				}
			}
		}
	}
	return $map;
}

/** Tutto il giorno, anche quando era scritto come 00:00 – 23:59. */
function ad_em_all_day( $row ) {
	if ( ad_em_flag_only( $row ) ) {
		return false;
	}
	return (int) $row->event_all_day || ( '00:00:00' === $row->event_start_time && in_array( $row->event_end_time, array( '23:59:00', '23:59:59' ), true ) );
}

/** Segnato "tutto il giorno" ma con un orario vero: vale l'orario, come nel sito di prima. */
function ad_em_flag_only( $row ) {
	return (int) $row->event_all_day && ! in_array( (string) $row->event_start_time, array( '', '00:00:00' ), true );
}

/** Orari di una riga: giorno e ore di inizio e fine, vuoti se non servono. */
function ad_em_times( $row ) {
	$all   = ad_em_all_day( $row );
	$none  = ad_em_flag_only( $row ) && in_array( (string) $row->event_end_time, array( '00:00:00', '23:59:00', '23:59:59' ), true );
	$from  = $all ? '' : substr( (string) $row->event_start_time, 0, 5 );
	$to    = $all || $none ? '' : substr( (string) $row->event_end_time, 0, 5 );
	$first = (string) $row->event_start_date;
	$last  = $row->event_end_date && $row->event_end_date >= $first ? (string) $row->event_end_date : $first;
	if ( $to === $from && $last === $first ) {
		// Stessa ora di inizio e fine: la fine non era indicata.
		$to = '';
	}
	return array( $first, $from, $last, $to );
}

/** Inizio e fine di una riga come stanno nella tabella delle date. */
function ad_em_want( $row ) {
	list( $day, $from, $last, $until ) = ad_em_times( $row );
	if ( $from && $until && $last === $day && $until <= $from ) {
		$last = gmdate( 'Y-m-d', strtotime( $day . ' UTC' ) + DAY_IN_SECONDS );
	}
	return array( $day . ' ' . ( $from ? $from . ':00' : '00:00:00' ), $last . ' ' . ( $until ? $until . ':00' : '23:59:59' ) );
}

/** Righe da importare di un evento. Una serie senza date usa la sua prima data. */
function ad_em_unit_dates( $unit ) {
	$dates = array_slice( $unit['dates'], -AD_EVENTS_MAX );
	if ( ! $dates ) {
		$row                 = clone $unit['main'];
		$row->event_end_date = $row->event_start_date;
		$dates               = array( $row );
	}
	return $dates;
}

/** La ricorrenza più semplice che dà proprio queste date, altrimenti l'elenco. */
function ad_em_rule( $slots ) {
	sort( $slots );
	$first = $slots[0];
	$rule  = array(
		'start'      => $first,
		'freq'       => 'none',
		'days'       => array(),
		'month_mode' => 'date',
		'ends'       => 'count',
		'count'      => count( $slots ),
		'until'      => '',
		'list'       => array(),
	);
	if ( 1 === count( $slots ) ) {
		return $rule;
	}
	$days = array_values( array_unique( array_map( fn( $slot ) => (int) gmdate( 'N', strtotime( $slot . ' UTC' ) ), $slots ) ) );
	sort( $days );
	foreach ( array(
		array( 'freq' => 'day' ),
		array(
			'freq' => 'week',
			'days' => $days,
		),
		array( 'freq' => 'month' ),
		array(
			'freq'       => 'month',
			'month_mode' => 'weekday',
		),
	) as $try ) {
		if ( ad_events_slots( $try + $rule ) === $slots ) {
			return $try + $rule;
		}
	}
	return array(
		'freq' => 'list',
		'list' => array_slice( $slots, 1 ),
	) + $rule;
}

function ad_em_import_unit( $key, $unit, $terms ) {
	global $wpdb;
	$main  = $unit['main'];
	$old   = get_post( $main->post_id );
	$dates = ad_em_unit_dates( $unit );
	$bare  = ! $unit['dates'];
	$twin = false !== strpos( $key, '@' );
	$id   = wp_insert_post(
		wp_slash(
			array(
				'post_type'      => 'ad_event',
				'post_title'     => $old->post_title . ( $twin ? ' (' . substr( $key, strpos( $key, '@' ) + 1 ) . ')' : '' ),
				'post_content'   => $old->post_content,
				'post_excerpt'   => $old->post_excerpt,
				'post_status'    => $bare ? 'draft' : $old->post_status,
				'post_name'      => $old->post_name . ( $twin ? '-' . str_replace( ':', '', substr( $key, strpos( $key, '@' ) + 1 ) ) : '' ),
				'post_author'    => $old->post_author,
				'post_date'      => $old->post_date,
				'post_date_gmt'  => $old->post_date_gmt,
				'post_password'  => $old->post_password,
				'comment_status' => $old->comment_status,
				'menu_order'     => $old->menu_order,
			)
		),
		true
	);
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	$slots = array_column( $dates, null, 'event_start_date' );

	// Prima i campi così come sono: SEO, ACF, immagine, pagina fatta con Bricks.
	foreach ( get_post_meta( $old->ID ) as $name => $values ) {
		if ( preg_match( '/^(_edit_|_ad_em|ad_event_|_wp_trash|_event_|_recurrence|_location_id$|_start_ts$|_end_ts$)/', $name ) ) {
			continue;
		}
		delete_post_meta( $id, $name );
		foreach ( $values as $value ) {
			add_post_meta( $id, $name, wp_slash( maybe_unserialize( $value ) ) );
		}
	}
	foreach ( array(
		'event-categories' => 'ad_event_cat',
		'event-tags'       => 'ad_event_tag',
	) as $from => $to ) {
		wp_set_object_terms( $id, array_values( array_filter( array_map( fn( $term ) => $terms[ $term->term_id ] ?? 0, ad_em_terms( $from, $old->ID ) ) ) ), $to );
	}

	$row                                 = $dates[0];
	list( $first, $from, $last, $until ) = ad_em_times( $row );
	$rule                                = ad_em_rule( array_keys( $slots ) );
	$place                               = ad_em_place( $main->location_id );
	$link                                = $main->event_location_type ? ad_em_online_link( $main ) : '';
	$ticket                              = ad_em_tickets( array( $main->event_id, $row->event_id ) );
	$seats                               = (int) $main->event_spaces ? (int) $main->event_spaces : $ticket['seats'];
	$booking                             = (int) $main->event_rsvp;
	$values                              = array(
		'ad_event_start_date' => $first,
		'ad_event_start_time' => $from,
		'ad_event_end_date'   => $last,
		'ad_event_end_time'   => $until,
		'ad_event_all_day'    => ad_em_all_day( $row ) ? '1' : '',
		'ad_event_freq'       => $rule['freq'],
		'ad_event_days'       => $rule['days'],
		'ad_event_month_mode' => $rule['month_mode'],
		'ad_event_ends'       => 'count',
		'ad_event_count'      => $rule['count'],
		'ad_event_list'       => $rule['list'],
		'ad_event_mode'       => $main->event_location_type ? ( $place ? 'both' : 'online' ) : 'person',
		'ad_event_place'      => $place['place'] ?? '',
		'ad_event_address'    => $place['address'] ?? '',
		'ad_event_lat'        => $place['lat'] ?? '',
		'ad_event_lng'        => $place['lng'] ?? '',
		'ad_event_link'       => $link,
		'ad_event_status'     => null !== $main->event_active_status && ! (int) $main->event_active_status ? 'cancelled' : 'scheduled',
		'ad_event_price'      => $ticket['price'],
		'ad_event_booking'    => $booking,
		'ad_event_seats'      => $booking && $seats ? $seats : '',
		// Nessuna email parte da sola per chi aveva già prenotato.
		'ad_event_reminder'   => 0,
		'ad_event_close'      => ad_em_close( $main, $row ),
	);
	foreach ( ad_em_state()['fields'] ?? array() as $field => $name ) {
		$value = get_post_meta( $old->ID, $name, true );
		if ( is_scalar( $value ) && '' !== (string) $value ) {
			$values[ 'ad_event_x_' . $field ] = (string) $value;
		}
	}
	foreach ( get_post_meta( $old->ID ) as $name => $list ) {
		if ( '_' !== $name[0] && ad_em_is_gallery( $name, $list[0] ) ) {
			$values['ad_event_gallery'] = ad_em_gallery( $list[0] );
			break;
		}
	}
	if ( $place ) {
		// Via, CAP e città separati, per i modelli che li mostrano uno per uno.
		update_post_meta( $id, '_ad_em_place', wp_slash( array( 'of' => $place['address'] ) + $place['parts'] ) );
	}
	if ( function_exists( 'ad_lang_of' ) && ad_lang_default() ) {
		$lang = ad_lang_of( $old->ID );
		ad_lang_set( $id, $lang ? $lang : ad_lang_default() );
	}
	ad_events_save_meta( $id, $values );

	// Date con un orario proprio o annullate, e poi chi ha prenotato.
	foreach ( ad_events_get_dates( $id ) as $date ) {
		$row = $slots[ $date->slot ] ?? null;
		if ( ! $row ) {
			continue;
		}
		$want = ad_em_want( $row );
		$set  = array();
		if ( array( $date->start_at, $date->end_at ) !== $want ) {
			$set = array(
				'start_at' => $want[0],
				'end_at'   => $want[1],
				'edited'   => 1,
			);
		}
		if ( null !== $row->event_active_status && ! (int) $row->event_active_status && 'cancelled' !== $values['ad_event_status'] ) {
			$set['status'] = 'cancelled';
		}
		if ( $booking && (int) $row->event_spaces && (int) $row->event_spaces !== $seats ) {
			$set['seats'] = (int) $row->event_spaces;
		}
		if ( $set ) {
			$wpdb->update( ad_events_table(), $set, array( 'id' => $date->id ) );
		}
		ad_em_import_bookings( $row->event_id, $id, $date );
	}

	// Per ritrovare gli originali: indirizzi vecchi, lingue, condizioni dei modelli.
	foreach ( $twin ? array() : array_merge( array( $main ), $dates ) as $one ) {
		if ( $one->post ) {
			add_post_meta( $id, '_ad_em_post', $one->post->ID );
			add_post_meta( $id, '_ad_em_slug', $one->post->post_name . ( $unit['series'] && $one !== $main ? '|' . $one->event_start_date : '' ) );
		}
	}
	add_post_meta( $id, '_ad_em_fix', 1, true );
	add_post_meta( $id, '_ad_em', $key, true );
	do_action( 'ad_event_changed', $id );
	return $id;
}

/** Ore tra la chiusura delle prenotazioni e l'inizio. */
function ad_em_close( $main, $row ) {
	if ( null !== $main->recurrence_rsvp_days && (int) $main->recurrence_rsvp_days ) {
		return 24 * max( 0, -1 * (int) $main->recurrence_rsvp_days );
	}
	if ( ! $row->event_rsvp_date ) {
		return 0;
	}
	$start = strtotime( $row->event_start_date . ' ' . ( $row->event_start_time ? $row->event_start_time : '00:00:00' ) . ' UTC' );
	$close = strtotime( $row->event_rsvp_date . ' ' . ( $row->event_rsvp_time ? $row->event_rsvp_time : '00:00:00' ) . ' UTC' );
	return max( 0, (int) round( ( $start - $close ) / HOUR_IN_SECONDS ) );
}

function ad_em_import_bookings( $old_id, $event_id, $date ) {
	global $wpdb;
	$table    = ad_events_table( 'bookings' );
	$approval = (bool) ad_em_option( 'bookings_approval', 1 );
	foreach ( ad_em_bookings( $old_id ) as $one ) {
		if ( $one->status > 5 ) {
			continue;
		}
		$note = $one->note;
		if ( in_array( $one->status, array( 4, 5 ), true ) || ( 0 === $one->status && $approval ) ) {
			$note = trim( __( 'In attesa in Events Manager.', 'ad-bricks-addons' ) . ' ' . $note );
		}
		$wpdb->insert(
			$table,
			array(
				'date_id'    => $date->id,
				'event_id'   => $event_id,
				'name'       => mb_substr( sanitize_text_field( $one->name ), 0, 190 ),
				'email'      => mb_substr( sanitize_email( $one->email ), 0, 190 ),
				'phone'      => mb_substr( sanitize_text_field( $one->phone ), 0, 60 ),
				'seats'      => $one->seats,
				'note'       => sanitize_textarea_field( $note ),
				'status'     => in_array( $one->status, array( 2, 3 ), true ) ? 'cancelled' : 'confirmed',
				'token'      => wp_generate_password( 40, false ),
				'reminded'   => 1,
				'created_at' => $one->date ? $one->date : current_time( 'mysql' ),
			)
		);
	}
}

/** Ricollega le traduzioni come lo erano gli originali. */
function ad_em_link_languages() {
	if ( ! function_exists( 'ad_lang_links' ) || ! ad_lang_default() ) {
		return;
	}
	foreach ( array(
		'post' => ad_em_post_map(),
		'term' => ad_em_term_map(),
	) as $kind => $map ) {
		foreach ( $map as $old => $new ) {
			$links = array_filter( array_map( fn( $id ) => $map[ $id ] ?? 0, ad_lang_links( $old, $kind ) ) );
			if ( count( $links ) > 1 && count( ad_lang_links( $new, $kind ) ) < count( $links ) ) {
				ad_lang_link( $links, $kind );
			}
		}
	}
}

/* ---------- Posizione sulla mappa ---------- */

/** Eventi importati con un indirizzo ma senza coordinate: indirizzo => id. */
function ad_em_no_map() {
	$out = array();
	foreach ( ad_em_done() as $id ) {
		$where = ad_event_meta( $id, 'address' );
		if ( $where && '' === ad_event_meta( $id, 'lat' ) && ! get_post_meta( $id, '_ad_em_nomap', true ) ) {
			$out[ $where ][] = $id;
		}
	}
	return $out;
}

/** Cerca un indirizzo alla volta: OpenStreetMap accetta una richiesta al secondo. */
function ad_em_find_map() {
	$todo  = ad_em_no_map();
	$where = (string) array_key_first( $todo );
	$found = 0;
	if ( $todo ) {
		$ask = new WP_REST_Request( 'GET' );
		// Il paese aiuta a non finire in una città con lo stesso nome, anche se non si mostra.
		$parts   = get_post_meta( $todo[ $where ][0], '_ad_em_place', true );
		$country = is_array( $parts ) && ( $parts['of'] ?? '' ) === $where ? (string) ( $parts['COUNTRY'] ?? '' ) : '';
		$ask->set_query_params( array( 'q' => $country && ! str_ends_with( $where, $country ) ? $where . ', ' . $country : $where ) );
		$back = ad_events_rest_geocode( $ask );
		if ( is_wp_error( $back ) && 404 !== ( $back->get_error_data()['status'] ?? 0 ) ) {
			return $back;
		}
		foreach ( $todo[ $where ] as $id ) {
			if ( is_wp_error( $back ) ) {
				update_post_meta( $id, '_ad_em_nomap', 1 );
				continue;
			}
			update_post_meta( $id, 'ad_event_lat', (string) $back['lat'] );
			update_post_meta( $id, 'ad_event_lng', (string) $back['lng'] );
			clean_post_cache( $id );
			$found = 1;
		}
	}
	return array(
		'found' => $found,
		'left'  => max( 0, count( $todo ) - 1 ),
	);
}

/* ---------- Ritorno ---------- */

/** Toglie quello che ha creato l'importazione. Eventi e modelli vanno nel cestino. */
function ad_em_undo() {
	foreach ( ad_em_done() as $id ) {
		wp_trash_post( $id );
	}
	foreach ( ad_em_state()['templates'] ?? array() as $id ) {
		if ( get_post_status( $id ) ) {
			wp_trash_post( $id );
		}
	}
	foreach ( array( 'ad_event_cat', 'ad_event_tag' ) as $tax ) {
		$found = get_terms(
			array(
				'taxonomy'   => $tax,
				'hide_empty' => false,
				'lang'       => '',
				'meta_key'   => '_ad_em_term', // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		foreach ( is_array( $found ) ? $found : array() as $term ) {
			$used = array_filter( (array) get_objects_in_term( $term->term_id, $tax ), fn( $id ) => 'trash' !== get_post_status( $id ) );
			if ( get_term_meta( $term->term_id, '_ad_em_new', true ) && ! $used ) {
				wp_delete_term( $term->term_id, $tax );
			} else {
				delete_term_meta( $term->term_id, '_ad_em_term' );
			}
		}
	}
	delete_option( 'ad_em' );
}
