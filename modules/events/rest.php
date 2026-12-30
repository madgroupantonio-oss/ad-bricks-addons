<?php
/**
 * Dati per il pannello degli eventi, e l'indirizzo pubblico delle prenotazioni.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL -- tabelle nostre.

function ad_events_register_routes() {
	$staff = function () {
		return current_user_can( AD_EVENTS_CAP );
	};
	// Le prenotazioni hanno dati personali: il ruolo "Gestore eventi" non le vede.
	$guests = 'ad_events_see_bookings';
	$post  = function ( $request ) {
		$id = (int) $request['id'];
		// Da un altro sito della rete vale solo il numero di rete.
		return ( ! ad_net_away() || ad_net_is( $id ) ) && 'ad_event' === get_post_type( $id ) && current_user_can( AD_EVENTS_CAP ) && current_user_can( 'edit_post', $id );
	};
	$route = function ( $path, $method, $callback, $permission ) {
		register_rest_route(
			'ad-addons/v1',
			$path,
			array(
				'methods'             => $method,
				'callback'            => $callback,
				'permission_callback' => $permission,
			)
		);
	};
	$route( '/event-booking', 'POST', 'ad_events_rest_book', '__return_true' );
	$route( '/events', 'GET', 'ad_events_rest_list', $staff );
	$route( '/events', 'POST', ad_net_write( 'ad_events_rest_save' ), $staff );
	$route( '/events/(?P<id>\d+)', 'GET', 'ad_events_rest_get', $post );
	$route( '/events/(?P<id>\d+)', 'POST', ad_net_write( 'ad_events_rest_save' ), $post );
	$route( '/events/(?P<id>\d+)', 'DELETE', ad_net_write( 'ad_events_rest_trash' ), $post );
	$route( '/events/(?P<id>\d+)/restore', 'POST', ad_net_write( 'ad_events_rest_restore' ), $post );
	$route( '/events/(?P<id>\d+)/duplicate', 'POST', ad_net_write( 'ad_events_rest_duplicate' ), $post );
	$route( '/events/(?P<id>\d+)/dates/(?P<date>\d+)', 'POST', ad_net_write( 'ad_events_rest_save_date' ), $post );
	$route( '/event-cats', 'GET', 'ad_events_rest_cats', $staff );
	$route( '/event-cats', 'POST', 'ad_events_rest_save_cat', 'ad_events_edit_cats' );
	$route( '/event-cats/(?P<id>\d+)', 'DELETE', 'ad_events_rest_delete_cat', 'ad_events_edit_cats' );
	$route( '/event-geocode', 'GET', 'ad_events_rest_geocode', $staff );
	$route( '/event-bookings', 'GET', 'ad_events_rest_bookings', $guests );
	$route( '/event-bookings/(?P<id>\d+)', 'POST', 'ad_events_rest_save_booking', $guests );
	$admin = function () {
		return current_user_can( 'manage_options' ) && ! ad_net_away();
	};
	$route( '/events-em', 'GET', 'ad_events_rest_em', $admin );
	$route( '/events-em', 'POST', 'ad_events_rest_em', $admin );
	$route(
		'/event-fields',
		'POST',
		'ad_events_rest_fields',
		function () {
			return current_user_can( 'manage_options' ) && ! ad_net_away();
		}
	);
}

/** Passaggio da Events Manager: anteprima, un tratto di importazione, ritorno. */
function ad_events_rest_em( $request ) {
	require_once __DIR__ . '/em/run.php';
	$action = 'POST' === $request->get_method() ? $request['action'] : '';
	if ( isset( $request['nocountry'] ) ) {
		update_option( 'ad_em', array( 'nocountry' => $request['nocountry'] ? 1 : 0 ) + ad_em_state() );
	}
	if ( 'run' === $action ) {
		return ad_em_run();
	}
	if ( 'repair' === $action ) {
		return ad_em_repair();
	}
	if ( 'map' === $action ) {
		return ad_em_find_map();
	}
	if ( 'undo' === $action ) {
		ad_em_undo();
	}
	return ad_em_plan();
}

function ad_events_plain( $text ) {
	return html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES, 'UTF-8' );
}

/** Righe dell'elenco: un evento per riga, con la prossima data. */
function ad_events_rest_list( $request ) {
	global $wpdb;
	$view  = in_array( $request['view'], array( 'past', 'draft', 'trash' ), true ) ? $request['view'] : 'future';
	$page  = max( 1, (int) $request['page'] );
	$per   = 30;
	$now   = current_time( 'mysql' );
	$dates = ad_events_table();
	$edge  = 'past' === $view ? 'MAX(d.start_at)' : 'MIN(CASE WHEN d.end_at >= %s THEN d.start_at END)';
	$edge  = 'past' === $view ? $edge : $wpdb->prepare( $edge, $now );
	$where = "p.post_type = 'ad_event'";
	$like  = is_string( $request['search'] ) ? trim( $request['search'] ) : '';
	if ( '' !== $like ) {
		$where .= $wpdb->prepare( ' AND p.post_title LIKE %s', '%' . $wpdb->esc_like( $like ) . '%' );
	}
	$ahead = $wpdb->prepare( "EXISTS (SELECT 1 FROM $dates f WHERE f.event_id = p.ID AND f.status <> %s AND f.end_at >= %s)", AD_EVENTS_REMOVED, $now );
	if ( 'trash' === $view ) {
		$where .= " AND p.post_status = 'trash'";
	} elseif ( 'draft' === $view ) {
		$where .= " AND p.post_status IN ('draft', 'pending', 'future', 'private')";
	} else {
		$where .= " AND p.post_status = 'publish' AND " . ( 'past' === $view ? "NOT $ahead" : $ahead );
	}
	// La lingua scelta da chi amministra, se il sito ne ha più di una.
	$where .= ad_net_away() ? ' AND ' . ad_net_sql( get_current_blog_id() ) : apply_filters( 'ad_admin_list_where', '', 'p.ID' );
	if ( ad_net_away() && in_array( $view, array( 'draft', 'trash' ), true ) ) {
		$where .= ' AND ' . ad_net_sql( get_current_blog_id(), true );
	}
	$posts = ad_net_prefix() . 'posts';
	$total  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $posts p WHERE $where" );
	$order = 'future' === $view ? 'ASC' : 'DESC';
	$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT p.ID, $edge AS edge FROM $posts p LEFT JOIN $dates d ON d.event_id = p.ID AND d.status <> %s WHERE $where GROUP BY p.ID ORDER BY edge $order, p.ID DESC LIMIT %d OFFSET %d", AD_EVENTS_REMOVED, $per, $per * ( $page - 1 ) ) );
	$items = array();
	ad_net_away() ? ad_net_prime( wp_list_pluck( $rows, 'ID' ) ) : _prime_post_caches( wp_list_pluck( $rows, 'ID' ) );
	$sites  = ad_net_on() ? ad_net_sites() : array();
	$guests = ad_events_see_bookings();
	foreach ( $rows as $row ) {
		$id    = ad_net_id( $row->ID );
		$owner = $sites ? ad_net_owner( $id ) : 0;
		$found = null;
		$count = 0;
		foreach ( ad_events_get_dates( $id ) as $date ) {
			if ( AD_EVENTS_REMOVED === $date->status ) {
				continue;
			}
			$count += $date->end_at >= $now ? 1 : 0;
			if ( 'past' === $view || ( ! $found && $date->end_at >= $now ) ) {
				$found = $date;
			}
		}
		$o       = $found ? ad_event_data( $found ) : null;
		$items[] = array(
			'id'       => $id,
			'title'    => ad_events_plain( get_the_title( $id ) ),
			'when'     => $o ? $o['weekday'] . ' ' . $o['range'] . ', ' . $o['time'] : '',
			'left'     => $count,
			'repeats'  => ! in_array( ad_event_meta( $id, 'freq' ), array( '', 'none' ), true ),
			'category' => $o ? $o['category'] : '',
			'color'    => $o ? $o['color'] : '',
			'badge'    => $o && ! $o['expired'] ? implode( ', ', array_filter( array( $o['badge'], $o['sold_out'] ? __( 'Esaurito', 'ad-bricks-addons' ) : '' ) ) ) : '',
			// Un evento arrivato da un altro sito si guarda e basta, salvo dal principale.
			'edit'     => current_user_can( 'edit_post', $id ),
			'site'     => $owner && get_current_blog_id() !== $owner ? ( $sites[ $owner ] ?? (string) get_blog_option( $owner, 'blogname' ) ) : '',
			'booking'  => $guests && ad_event_meta( $id, 'booking' ),
			'booked'   => ! $guests ? 0 : (int) $wpdb->get_var( $wpdb->prepare( 'SELECT SUM(seats) FROM ' . ad_events_table( 'bookings' ) . " WHERE event_id = %d AND status = 'confirmed'", $id ) ),
			'url'      => 'publish' === get_post_status( $id ) ? ad_events_rest_url( $id ) : get_preview_post_link( $id ),
		);
	}
	return array(
		'items' => $items,
		'pages' => (int) ceil( $total / $per ),
	);
}

/** Chi vede le prenotazioni: con gli eventi di rete non ce ne sono. */
function ad_events_see_bookings() {
	return current_user_can( 'edit_others_posts' ) && ! ad_net_on();
}

/** Chi crea e cambia le categorie. In rete valgono per tutti i siti: si gestiscono dal principale. */
function ad_events_edit_cats() {
	return current_user_can( 'edit_others_posts' ) && ! ad_net_away();
}

/** Pagina dell'evento: se il sito principale non lo mostra, o se si aprono tutti lì, quella del sito che lo ha creato. */
function ad_events_rest_url( $id ) {
	return ad_net_on() && ! ad_net_shown( $id ) ? ad_net_home_url( $id ) : get_permalink( $id );
}

/** Tutto quello che serve alla schermata di modifica. */
function ad_events_rest_item( $id ) {
	$post = get_post( $id );
	$meta = array();
	foreach ( array_keys( ad_events_meta_fields() ) as $key ) {
		$meta[ $key ] = (string) get_post_meta( $id, $key, true );
	}
	$rows   = ad_events_get_dates( $id );
	$booked = ad_events_booked( wp_list_pluck( $rows, 'id' ) );
	$dates  = array();
	foreach ( $rows as $row ) {
		$dates[] = array(
			'id'     => (int) $row->id,
			'slot'   => $row->slot,
			'start'  => str_replace( ' ', 'T', substr( $row->start_at, 0, 16 ) ),
			'end'    => str_replace( ' ', 'T', substr( $row->end_at, 0, 16 ) ),
			'status' => $row->status,
			'seats'  => null === $row->seats ? '' : (string) $row->seats,
			'edited' => (bool) (int) $row->edited,
			'booked' => $booked[ $row->id ] ?? 0,
			'past'   => $row->end_at < current_time( 'mysql' ),
		);
	}
	$terms = wp_get_object_terms( $id, 'ad_event_cat', array( 'fields' => 'ids' ) );
	return array(
		'id'      => $id,
		'title'   => $post->post_title,
		'content' => $post->post_content,
		'status'  => $post->post_status,
		'cats'    => is_array( $terms ) ? $terms : array(),
		'tags'    => ad_events_plain( implode( ', ', (array) wp_get_object_terms( $id, 'ad_event_tag', array( 'fields' => 'names' ) ) ) ),
		'cover'   => ad_events_rest_image( get_post_thumbnail_id( $id ), 'large' ),
		'gallery' => array_values( array_filter( array_map( 'ad_events_rest_image', array_filter( explode( ',', $meta['ad_event_gallery'] ) ) ) ) ),
		'meta'    => $meta,
		'dates'   => $dates,
		'url'     => 'publish' === $post->post_status ? ad_events_rest_url( $id ) : '',
		'preview' => get_preview_post_link( $id ),
	) + ( ad_net_on() ? array(
		'site'  => ad_net_owner( $id ),
		'sites' => ad_net_choice( $id ),
	) : array() );
}

function ad_events_rest_image( $id, $size = 'thumbnail' ) {
	$url = $id ? wp_get_attachment_image_url( (int) $id, $size ) : '';
	return $url ? array(
		'id'  => (int) $id,
		'url' => $url,
		'alt' => (string) get_post_meta( (int) $id, '_wp_attachment_image_alt', true ),
	) : null;
}

function ad_events_rest_get( $request ) {
	return ad_events_rest_item( (int) $request['id'] );
}

function ad_events_rest_save( $request ) {
	$data = (array) $request->get_json_params();
	$id   = (int) $request['id'];
	$post = array( 'post_type' => 'ad_event' );
	if ( isset( $data['title'] ) && is_string( $data['title'] ) ) {
		$post['post_title'] = $data['title'];
	}
	if ( isset( $data['content'] ) && is_string( $data['content'] ) ) {
		$post['post_content'] = $data['content'];
	}
	if ( isset( $data['status'] ) && in_array( $data['status'], array( 'draft', 'publish' ), true ) ) {
		$post['post_status'] = 'publish' === $data['status'] && ! ad_events_can_publish() ? 'pending' : $data['status'];
	}
	// Prima dei salvataggi: una regola sbagliata non deve lasciare un evento a metà.
	$meta = isset( $data['meta'] ) && is_array( $data['meta'] ) ? $data['meta'] : array();
	if ( 'publish' === ( $post['post_status'] ?? '' ) ) {
		if ( '' === trim( $post['post_title'] ?? get_post_field( 'post_title', $id ) ) ) {
			return new WP_Error( 'ad_event', __( 'Scrivi il titolo prima di pubblicare.', 'ad-bricks-addons' ), array( 'status' => 400 ) );
		}
		if ( ! ad_events_valid_date( $meta['ad_event_start_date'] ?? ad_event_meta( $id, 'start_date' ) ) ) {
			return new WP_Error( 'ad_event', __( 'Scegli la data di inizio prima di pubblicare.', 'ad-bricks-addons' ), array( 'status' => 400 ) );
		}
	}
	if ( $id ) {
		$post['ID'] = $id;
		$saved      = wp_update_post( wp_slash( $post ), true );
	} else {
		$post += array( 'post_status' => 'draft' );
		$saved = wp_insert_post( wp_slash( $post + array( 'post_title' => '' ) ), true );
	}
	if ( is_wp_error( $saved ) ) {
		return $saved;
	}
	if ( isset( $data['cats'] ) && is_array( $data['cats'] ) ) {
		wp_set_object_terms( $saved, array_map( 'absint', $data['cats'] ), 'ad_event_cat' );
	}
	if ( isset( $data['tags'] ) && is_string( $data['tags'] ) ) {
		wp_set_object_terms( $saved, array_filter( array_map( 'sanitize_text_field', explode( ',', $data['tags'] ) ) ), 'ad_event_tag' );
	}
	if ( array_key_exists( 'cover', $data ) ) {
		$cover = absint( is_array( $data['cover'] ) ? $data['cover']['id'] ?? 0 : $data['cover'] );
		if ( $cover ) {
			set_post_thumbnail( $saved, $cover );
		} else {
			delete_post_thumbnail( $saved );
		}
	}
	if ( ad_net_on() ) {
		if ( ! $id ) {
			update_post_meta( $saved, 'ad_event_site', ad_net_working_site() );
		}
		if ( isset( $data['sites'] ) || ! $id ) {
			ad_net_save_choice( $saved, $data['sites'] ?? 'all' );
		}
	}
	ad_events_save_meta( $saved, $meta );
	do_action( 'ad_event_changed', $saved );
	clean_post_cache( $saved ); // Le cache di pagina ascoltano questo.
	return ad_events_rest_item( $saved );
}

function ad_events_rest_trash( $request ) {
	return array( 'done' => (bool) wp_trash_post( (int) $request['id'] ) );
}

/** Dal cestino torna una bozza, così si ricontrolla prima di pubblicarla. */
function ad_events_rest_restore( $request ) {
	return array( 'done' => (bool) wp_untrash_post( (int) $request['id'] ) );
}

function ad_events_rest_duplicate( $request ) {
	$item = ad_events_rest_item( (int) $request['id'] );
	$copy = new WP_REST_Request( 'POST' );
	$copy->set_header( 'Content-Type', 'application/json' );
	$copy->set_body(
		wp_json_encode(
			array(
				/* translators: %s: titolo dell'evento */
				'title'  => sprintf( __( '%s (copia)', 'ad-bricks-addons' ), $item['title'] ),
				'status' => 'draft',
			) + array_intersect_key( $item, array_flip( array( 'content', 'cats', 'tags', 'cover', 'meta', 'sites' ) ) )
		)
	);
	return ad_events_rest_save( $copy );
}

/** Cambia una sola data: orario, stato, posti; oppure la toglie o la riporta alla regola. */
function ad_events_rest_save_date( $request ) {
	global $wpdb;
	$row  = ad_events_get_date( (int) $request['date'] );
	$data = (array) $request->get_json_params();
	if ( ! $row || (int) $row->event_id !== (int) $request['id'] ) {
		return new WP_Error( 'ad_event', __( 'Data non trovata.', 'ad-bricks-addons' ), array( 'status' => 404 ) );
	}
	$set = array();
	if ( ! empty( $data['reset'] ) ) {
		list( $start, $end ) = ad_events_slot_times( $row->event_id, $row->slot );
		$set                 = array(
			'start_at' => $start,
			'end_at'   => $end,
			'edited'   => 0,
			'status'   => '',
			'seats'    => null,
		);
	} else {
		if ( isset( $data['status'] ) ) {
			$allowed = array_merge( array( '', AD_EVENTS_REMOVED ), array_keys( ad_events_statuses() ) );
			if ( ! in_array( $data['status'], $allowed, true ) ) {
				return new WP_Error( 'ad_event', __( 'Stato non valido.', 'ad-bricks-addons' ), array( 'status' => 400 ) );
			}
			if ( AD_EVENTS_REMOVED === $data['status'] && ad_events_has_bookings( $row->id ) ) {
				return new WP_Error( 'ad_event', __( 'Questa data ha delle prenotazioni: segnala come annullata invece di toglierla.', 'ad-bricks-addons' ), array( 'status' => 409 ) );
			}
			$set['status'] = $data['status'];
		}
		if ( array_key_exists( 'seats', $data ) ) {
			$set['seats'] = is_numeric( $data['seats'] ) ? max( 0, (int) $data['seats'] ) : null;
		}
		if ( isset( $data['start'], $data['end'] ) ) {
			$read  = function ( $value ) {
				return is_string( $value ) && preg_match( '/^(\d{4}-\d\d-\d\d)T(([01]\d|2[0-3]):[0-5]\d)$/', $value, $m ) && ad_events_valid_date( $m[1] ) ? $m[1] . ' ' . $m[2] . ':00' : '';
			};
			$start = $read( $data['start'] );
			$end   = $read( $data['end'] );
			if ( ! $start || ! $end || $end < $start ) {
				return new WP_Error( 'ad_event', __( 'La fine deve venire dopo l\'inizio.', 'ad-bricks-addons' ), array( 'status' => 400 ) );
			}
			$end = '23:59:00' === substr( $end, 11 ) ? substr( $end, 0, 11 ) . '23:59:59' : $end;
			if ( array( $start, $end ) !== array( $row->start_at, $row->end_at ) ) {
				$set += array(
					'start_at' => $start,
					'end_at'   => $end,
					'edited'   => 1,
				);
			}
		}
	}
	if ( $set ) {
		$wpdb->update( ad_events_table(), $set, array( 'id' => $row->id ) );
		clean_post_cache( $row->event_id );
		do_action( 'ad_event_changed', (int) $row->event_id );
	}
	return ad_events_rest_item( (int) $row->event_id );
}

/* ---------- Categorie ---------- */

function ad_events_rest_cats() {
	$terms = get_terms(
		array(
			'taxonomy'   => 'ad_event_cat',
			'hide_empty' => false,
		)
	);
	return array_map(
		function ( $term ) {
			return array(
				'id'    => $term->term_id,
				'name'  => ad_events_plain( $term->name ),
				'color' => ad_event_cat_color( $term->term_id ),
				'count' => $term->count,
			);
		},
		is_array( $terms ) ? $terms : array()
	);
}

function ad_events_rest_save_cat( $request ) {
	$name  = is_string( $request['name'] ) ? sanitize_text_field( $request['name'] ) : '';
	$color = is_string( $request['color'] ) && preg_match( '/^#[0-9a-f]{6}$/i', $request['color'] ) ? strtoupper( $request['color'] ) : '';
	$id    = (int) $request['id'];
	if ( $id ) {
		if ( ! term_exists( $id, 'ad_event_cat' ) ) {
			return new WP_Error( 'ad_event', __( 'Categoria non trovata.', 'ad-bricks-addons' ), array( 'status' => 404 ) );
		}
		$done = '' !== $name ? wp_update_term( $id, 'ad_event_cat', wp_slash( array( 'name' => $name ) ) ) : true;
	} else {
		$done = wp_insert_term( wp_slash( $name ), 'ad_event_cat' );
		$id   = is_wp_error( $done ) ? 0 : $done['term_id'];
	}
	if ( is_wp_error( $done ) ) {
		return $done;
	}
	if ( $color ) {
		update_term_meta( $id, 'ad_color', $color );
	}
	return array(
		'id'   => $id,
		'cats' => ad_events_rest_cats(),
	);
}

function ad_events_rest_delete_cat( $request ) {
	wp_delete_term( (int) $request['id'], 'ad_event_cat' );
	return array( 'cats' => ad_events_rest_cats() );
}

function ad_events_rest_fields( $request ) {
	$options                  = (array) get_option( 'ad_addons_options', array() );
	$options['events_custom'] = ad_events_sanitize_custom( $request['fields'] );
	update_option( 'ad_addons_options', $options );
	return array( 'fields' => ad_events_custom_fields() );
}

/* ---------- Indirizzo > coordinate ---------- */

/** Nominatim di OpenStreetMap: una ricerca alla volta, solo su richiesta, con memoria. */
function ad_events_rest_geocode( $request ) {
	$query = is_string( $request['q'] ) ? mb_substr( sanitize_text_field( $request['q'] ), 0, 200 ) : '';
	if ( mb_strlen( $query ) < 3 ) {
		return new WP_Error( 'ad_event', __( 'Scrivi un indirizzo più completo.', 'ad-bricks-addons' ), array( 'status' => 400 ) );
	}
	$key   = 'ad_ev_geo_' . md5( strtolower( $query ) );
	$found = get_transient( $key );
	if ( false === $found ) {
		if ( get_transient( 'ad_ev_geo_wait' ) ) {
			sleep( 1 );
		}
		set_transient( 'ad_ev_geo_wait', 1, 1 );
		$response = wp_remote_get(
			add_query_arg(
				array(
					'format'          => 'jsonv2',
					'limit'           => 1,
					'accept-language' => substr( get_locale(), 0, 2 ),
					'q'               => rawurlencode( $query ),
				),
				'https://nominatim.openstreetmap.org/search'
			),
			array(
				'timeout'    => 8,
				'user-agent' => 'AD-Bricks-Addons/' . AD_ADDONS_VERSION . ' (+https://github.com/madgroupantonio-oss/ad-bricks-addons)',
			)
		);
		if ( 200 !== wp_remote_retrieve_response_code( $response ) ) {
			return new WP_Error( 'ad_event', __( 'La ricerca di OpenStreetMap non risponde. Riprova tra poco o metti il segnaposto a mano.', 'ad-bricks-addons' ), array( 'status' => 502 ) );
		}
		$body  = json_decode( wp_remote_retrieve_body( $response ), true );
		$found = isset( $body[0]['lat'], $body[0]['lon'] ) ? array(
			'lat'   => round( (float) $body[0]['lat'], 6 ),
			'lng'   => round( (float) $body[0]['lon'], 6 ),
			'label' => sanitize_text_field( $body[0]['display_name'] ?? '' ),
		) : array();
		set_transient( $key, $found, MONTH_IN_SECONDS );
	}
	return $found ? $found : new WP_Error( 'ad_event', __( 'Indirizzo non trovato. Aggiungi città e provincia.', 'ad-bricks-addons' ), array( 'status' => 404 ) );
}

/* ---------- Prenotazioni ---------- */

function ad_events_booking_rows( $event_id ) {
	global $wpdb;
	$where = $event_id ? $wpdb->prepare( 'WHERE b.event_id = %d', $event_id ) : '';
	return $wpdb->get_results( 'SELECT b.*, d.start_at FROM ' . ad_events_table( 'bookings' ) . ' b LEFT JOIN ' . ad_events_table() . " d ON d.id = b.date_id $where ORDER BY d.start_at DESC, b.id DESC LIMIT 5000" );
}

function ad_events_rest_bookings( $request ) {
	return array_map(
		function ( $b ) {
			return array(
				'id'      => (int) $b->id,
				'event'   => ad_events_plain( get_the_title( $b->event_id ) ),
				'eventId' => (int) $b->event_id,
				'date'    => $b->start_at ? ad_events_format( $b->start_at, 'j M Y, H:i' ) : '',
				'name'    => $b->name,
				'email'   => $b->email,
				'phone'   => $b->phone,
				'seats'   => (int) $b->seats,
				'note'    => $b->note,
				'status'  => $b->status,
				'created' => ad_events_format( $b->created_at, 'j M Y, H:i' ),
			);
		},
		ad_events_booking_rows( (int) $request['event'] )
	);
}

function ad_events_rest_save_booking( $request ) {
	global $wpdb;
	$table   = ad_events_table( 'bookings' );
	$booking = ad_events_get_booking( (int) $request['id'] );
	if ( ! $booking ) {
		return new WP_Error( 'ad_event', __( 'Prenotazione non trovata.', 'ad-bricks-addons' ), array( 'status' => 404 ) );
	}
	if ( 'delete' === $request['action'] ) {
		$wpdb->delete( $table, array( 'id' => $booking->id ) );
	} elseif ( in_array( $request['action'], array( 'confirmed', 'cancelled' ), true ) ) {
		$wpdb->update( $table, array( 'status' => $request['action'] ), array( 'id' => $booking->id ) );
	}
	return array( 'done' => true );
}
