<?php
/**
 * Prenotazioni: modulo, conferma, annullamento, promemoria, dati personali.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL -- tabelle nostre.

/** Chiave reCAPTCHA (site o secret): quella scritta qui, altrimenti quella di Bricks. */
function ad_events_recaptcha_key( $name ) {
	$own = (string) ad_addons_get( 'events_recaptcha_' . $name );
	if ( $own || ! class_exists( '\Bricks\Database' ) || ! method_exists( '\Bricks\Database', 'get_setting' ) ) {
		return $own;
	}
	return (string) \Bricks\Database::get_setting( 'site' === $name ? 'apiKeyGoogleRecaptcha' : 'apiSecretKeyGoogleRecaptcha' );
}

function ad_event_render_booking( $o ) {
	if ( ! $o['booking'] || $o['expired'] ) {
		return '';
	}
	// Tutte le date ancora prenotabili, per scegliere senza cambiare pagina.
	$next  = ad_events_query(
		array(
			'event_id' => $o['event_id'],
			'per_page' => 60,
		)
	);
	$dates = array_filter( ad_events_data_list( $next['items'] ), 'ad_event_is_bookable' );
	$html  = '<div class="ad-event-booking" id="prenota"><h3>' . esc_html__( 'Prenota', 'ad-bricks-addons' ) . '</h3>';
	if ( ! $dates ) {
		$text = $o['sold_out'] ? __( 'I posti sono esauriti.', 'ad-bricks-addons' ) : __( 'Le prenotazioni sono chiuse.', 'ad-bricks-addons' );
		return $html . '<p>' . esc_html( $text ) . '</p></div>';
	}
	$uid   = 'ad-ev-' . $o['event_id'] . '-' . wp_rand( 100, 999 );
	$max   = (int) ad_addons_get( 'events_max_seats' );
	$html .= '<form class="ad-event-book" novalidate data-ev-book><div class="ad-event-fields">';
	if ( count( $dates ) > 1 ) {
		$html .= '<label>' . esc_html__( 'Data', 'ad-bricks-addons' ) . '<select name="date">';
		foreach ( $dates as $date ) {
			$html .= '<option value="' . $date['id'] . '"' . selected( $date['id'], $o['id'], false ) . '>' . esc_html( ad_events_format( $date['start'], 'l j F' ) . ( $date['has_time'] ? ', ' . $date['time'] : '' ) ) . '</option>';
		}
		$html .= '</select></label>';
	} else {
		$html .= '<input type="hidden" name="date" value="' . reset( $dates )['id'] . '">';
	}
	$html .= '<label>' . esc_html__( 'Nome e cognome', 'ad-bricks-addons' ) . '<input type="text" name="name" autocomplete="name" required maxlength="150"></label>';
	$html .= '<label>' . esc_html__( 'Email', 'ad-bricks-addons' ) . '<input type="email" name="email" autocomplete="email" required maxlength="190"></label>';
	if ( ad_addons_get( 'events_phone' ) ) {
		$html .= '<label>' . esc_html__( 'Telefono (facoltativo)', 'ad-bricks-addons' ) . '<input type="tel" name="phone" autocomplete="tel" maxlength="40"></label>';
	}
	if ( $max > 1 ) {
		$html .= '<label>' . esc_html__( 'Posti', 'ad-bricks-addons' ) . '<input type="number" name="seats" value="1" min="1" max="' . $max . '" required></label>';
	}
	$html   .= '</div><label>' . esc_html__( 'Note (facoltative)', 'ad-bricks-addons' ) . '<textarea name="note" rows="3" maxlength="1000"></textarea></label>';
	$html   .= '<label class="ad-event-hp" aria-hidden="true">' . esc_html__( 'Sito', 'ad-bricks-addons' ) . '<input type="text" name="website" tabindex="-1" autocomplete="off"></label>';
	$privacy = get_privacy_policy_url();
	$html   .= '<label class="ad-event-check"><input type="checkbox" name="privacy" value="1" required><span>' . ( $privacy
		/* translators: %s: indirizzo della pagina privacy */
		? wp_kses( sprintf( __( 'Ho letto l\'<a href="%s" target="_blank">informativa sulla privacy</a>.', 'ad-bricks-addons' ), esc_url( $privacy ) ), array( 'a' => array( 'href' => array(), 'target' => array() ) ) ) // phpcs:ignore WordPress.Arrays
		: esc_html__( 'Accetto che i miei dati siano usati per gestire la prenotazione.', 'ad-bricks-addons' ) ) . '</span></label>';
	$html   .= '<div class="ad-event-note" role="status" id="' . esc_attr( $uid ) . '"></div>';
	$html   .= '<button type="submit">' . esc_html__( 'Prenota', 'ad-bricks-addons' ) . '</button><noscript>' . esc_html__( 'Per prenotare attiva JavaScript nel browser.', 'ad-bricks-addons' ) . '</noscript></form></div>';
	return $html;
}

function ad_event_is_bookable( $o ) {
	return $o['can_book'];
}

/** Risponde nella lingua dell'evento. */
function ad_events_rest_book( $request ) {
	if ( ad_net_on() ) {
		return new WP_Error( 'ad_event_booking', __( 'Le prenotazioni sono chiuse.', 'ad-bricks-addons' ), array( 'status' => 403 ) );
	}
	$row = ad_events_get_date( absint( is_scalar( $request['date'] ) ? $request['date'] : 0 ) );
	return ad_events_in_language( $row ? $row->event_id : 0, fn() => ad_events_book( $request ) );
}

/** Riceve il modulo. Pubblico e senza nonce: con la cache di pagina il nonce sarebbe scaduto. */
function ad_events_book( $request ) {
	global $wpdb;
	$get = function ( $key ) use ( $request ) {
		$value = $request->get_param( $key );
		return is_scalar( $value ) ? trim( (string) $value ) : '';
	};
	$no  = function ( $message, $status = 400 ) {
		return new WP_Error( 'ad_event_booking', $message, array( 'status' => $status ) );
	};
	if ( '' !== $get( 'website' ) ) {
		return $no( __( 'Prenotazione non riuscita.', 'ad-bricks-addons' ) );
	}
	$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$limit = 'ad_ev_ip_' . substr( wp_hash( $ip ), 0, 20 );
	$tries = (int) get_transient( $limit );
	if ( $tries >= 20 ) {
		return $no( __( 'Troppi tentativi. Riprova tra un\'ora.', 'ad-bricks-addons' ), 429 );
	}
	set_transient( $limit, $tries + 1, HOUR_IN_SECONDS );

	$name  = mb_substr( sanitize_text_field( $get( 'name' ) ), 0, 150 );
	$email = sanitize_email( $get( 'email' ) );
	$seats = max( 1, (int) $get( 'seats' ) );
	if ( '' === $name ) {
		return $no( __( 'Scrivi il tuo nome.', 'ad-bricks-addons' ) );
	}
	if ( ! is_email( $email ) || strlen( $email ) > 190 ) {
		return $no( __( 'Controlla l\'indirizzo email.', 'ad-bricks-addons' ) );
	}
	if ( ! $get( 'privacy' ) ) {
		return $no( __( 'Per prenotare serve il consenso sulla privacy.', 'ad-bricks-addons' ) );
	}
	$max = (int) ad_addons_get( 'events_max_seats' );
	if ( $seats > $max ) {
		/* translators: %d: numero di posti */
		return $no( sprintf( __( 'Puoi prenotare al massimo %d posti.', 'ad-bricks-addons' ), $max ) );
	}
	$row = ad_events_get_date( absint( $get( 'date' ) ) );
	if ( ! $row || AD_EVENTS_REMOVED === $row->status || 'publish' !== get_post_status( $row->event_id ) ) {
		return $no( __( 'Questa data non è più disponibile.', 'ad-bricks-addons' ), 404 );
	}
	if ( ! ad_events_recaptcha_ok( $get( 'token' ) ) ) {
		return $no( __( 'Il controllo antispam non è riuscito. Riprova.', 'ad-bricks-addons' ), 403 );
	}

	// Una prenotazione alla volta per data, così due persone non prendono lo stesso posto.
	$lock  = 'ad_event_' . $wpdb->prefix . min( ad_events_same_date( $row->id ) );
	$mysql = ! defined( 'DB_ENGINE' ) || 'sqlite' !== DB_ENGINE;
	if ( $mysql ) {
		$wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 5)', $lock ) );
	}
	$result = ad_events_insert_booking( $row, $name, $email, $seats, mb_substr( sanitize_text_field( $get( 'phone' ) ), 0, 40 ), mb_substr( sanitize_textarea_field( $get( 'note' ) ), 0, 1000 ) );
	if ( $mysql ) {
		$wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
	}
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	$sent = ad_events_mail_booking( $result, 'mail' );
	ad_events_mail_owner( $result, false );
	return array(
		'message' => $sent
			/* translators: %s: indirizzo email */
			? sprintf( __( 'Prenotazione confermata. Abbiamo scritto a %s.', 'ad-bricks-addons' ), $email )
			: __( 'Prenotazione confermata. Non siamo riusciti a inviare l\'email: segnati data e orario.', 'ad-bricks-addons' ),
	);
}

function ad_events_insert_booking( $row, $name, $email, $seats, $phone, $note ) {
	global $wpdb;
	$table = ad_events_table( 'bookings' );
	$o     = ad_event_data( $row );
	$no    = function ( $message ) {
		return new WP_Error( 'ad_event_booking', $message, array( 'status' => 409 ) );
	};
	if ( ! $o['can_book'] ) {
		return $no( $o['sold_out'] ? __( 'I posti sono esauriti.', 'ad-bricks-addons' ) : __( 'Le prenotazioni per questa data sono chiuse.', 'ad-bricks-addons' ) );
	}
	if ( null !== $o['seats_left'] && $seats > $o['seats_left'] ) {
		/* translators: %d: posti rimasti */
		return $no( sprintf( _n( 'È rimasto %d posto.', 'Sono rimasti %d posti.', $o['seats_left'], 'ad-bricks-addons' ), $o['seats_left'] ) );
	}
	if ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $table WHERE date_id = %d AND email = %s AND status = 'confirmed' LIMIT 1", $row->id, $email ) ) ) {
		return $no( __( 'Con questa email c\'è già una prenotazione per questa data. Per cambiarla, annullala dal link nell\'email di conferma e rifalla.', 'ad-bricks-addons' ) );
	}
	$hours = (int) ad_event_meta( $row->event_id, 'reminder' );
	$start = ( new DateTime( $row->start_at, wp_timezone() ) )->getTimestamp();
	$data  = array(
		'date_id'    => $row->id,
		'event_id'   => $row->event_id,
		'name'       => $name,
		'email'      => $email,
		'phone'      => $phone,
		'seats'      => $seats,
		'note'       => $note,
		'token'      => wp_generate_password( 40, false ),
		// Chi prenota quando il promemoria sarebbe già partito riceve solo la conferma.
		'reminded'   => $start - $hours * HOUR_IN_SECONDS <= time() ? 1 : 0,
		'created_at' => current_time( 'mysql' ),
	);
	if ( ! $wpdb->insert( $table, $data ) ) {
		return new WP_Error( 'ad_event_booking', __( 'Prenotazione non riuscita. Riprova.', 'ad-bricks-addons' ), array( 'status' => 500 ) );
	}
	return ad_events_get_booking( $wpdb->insert_id );
}

function ad_events_get_booking( $id ) {
	global $wpdb;
	return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . ad_events_table( 'bookings' ) . ' WHERE id = %d', $id ) );
}

function ad_events_recaptcha_ok( $token ) {
	if ( ! ad_addons_get( 'events_recaptcha' ) || ! ad_events_recaptcha_key( 'site' ) ) {
		return true;
	}
	$response = wp_remote_post(
		'https://www.google.com/recaptcha/api/siteverify',
		array(
			'timeout' => 8,
			'body'    => array(
				'secret'   => ad_events_recaptcha_key( 'secret' ),
				'response' => $token,
			),
		)
	);
	$body     = json_decode( wp_remote_retrieve_body( $response ), true );
	return ! empty( $body['success'] ) && ( $body['score'] ?? 0 ) >= 0.5;
}

/* ---------- Email ---------- */

function ad_events_owner_email() {
	$email = sanitize_email( ad_addons_get( 'events_notify' ) );
	return $email ? $email : get_option( 'admin_email' );
}

/** Le email a chi prenota sono nella lingua dell'evento, quelle a te nella lingua principale. */
function ad_events_in_language( $event_id, $callback ) {
	if ( ! function_exists( 'ad_lang_in' ) || ! ad_lang_default() ) {
		return ad_events_for_visitor( $callback );
	}
	$lang = $event_id ? ad_lang_of( $event_id ) : '';
	return ad_lang_in( $lang ? $lang : ad_lang_default(), fn() => ad_events_for_visitor( $callback ) );
}

/** Invia conferma (mail) o promemoria (reminder) a chi ha prenotato. */
function ad_events_mail_booking( $booking, $type ) {
	return ad_events_in_language( $booking->event_id, fn() => ad_events_mail_guest( $booking, $type ) );
}

function ad_events_mail_guest( $booking, $type ) {
	$row = ad_events_get_date( $booking->date_id );
	if ( ! $row ) {
		return false;
	}
	$o     = ad_event_data( $row );
	$plain = function ( $text ) {
		return html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES, 'UTF-8' );
	};
	$words = array(
		'{nome}'        => $booking->name,
		'{evento}'      => $plain( $o['title'] ),
		'{data}'        => $o['weekday'] . ' ' . $o['range'] . ', ' . $o['time'],
		'{luogo}'       => implode( ', ', array_filter( array( $o['place'], $o['address'] ) ) ),
		'{posti}'       => $booking->seats,
		'{link_online}' => $o['link'],
		'{calendario}'  => ad_event_ical_url( $o['id'] ),
		'{annulla}'     => add_query_arg( 'ad_booking', $booking->token, apply_filters( 'ad_home_url', home_url( '/' ), $booking->event_id ) ),
		'{sito}'        => $plain( get_bloginfo( 'name', 'raw' ) ),
	);
	$body  = array();
	foreach ( explode( "\n", ad_events_mail_template( "events_{$type}_text" ) ) as $line ) {
		$text = strtr( $line, $words );
		// Una riga fatta solo di un segnaposto vuoto non lascia un buco.
		if ( '' !== trim( $text ) || '' === trim( $line ) ) {
			$body[] = $text;
		}
	}
	$subject = str_replace( array( "\r", "\n" ), ' ', strtr( ad_events_mail_template( "events_{$type}_subject" ), $words ) );
	return wp_mail( $booking->email, $subject, implode( "\n", $body ), array( 'Reply-To: ' . ad_events_owner_email() ) );
}

function ad_events_mail_owner( $booking, $cancelled ) {
	ad_events_in_language( 0, fn() => ad_events_mail_to_owner( $booking, $cancelled ) );
}

function ad_events_mail_to_owner( $booking, $cancelled ) {
	$row = ad_events_get_date( $booking->date_id );
	$o   = $row ? ad_event_data( $row ) : null;
	if ( ! $o ) {
		return;
	}
	$title = html_entity_decode( wp_strip_all_tags( $o['title'] ), ENT_QUOTES, 'UTF-8' );
	$lines = array( $title, $o['range'] . ', ' . $o['time'], '', $booking->name, $booking->email, $booking->phone, __( 'Posti:', 'ad-bricks-addons' ) . ' ' . $booking->seats, $booking->note );
	if ( null !== $o['seats_left'] ) {
		$lines[] = __( 'Posti rimasti:', 'ad-bricks-addons' ) . ' ' . $o['seats_left'];
	}
	$subject = $cancelled ? __( 'Prenotazione annullata:', 'ad-bricks-addons' ) : __( 'Nuova prenotazione:', 'ad-bricks-addons' );
	wp_mail( ad_events_owner_email(), $subject . ' ' . $title, implode( "\n", $lines ), array( 'Reply-To: ' . $booking->email ) );
}

/* ---------- Annullamento dal link nell'email ---------- */

add_action(
	'template_redirect',
	function () {
		global $wpdb;
		if ( ! isset( $_GET['ad_booking'] ) || ! is_string( $_GET['ad_booking'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		nocache_headers();
		header( 'X-Robots-Tag: noindex' );
		header( 'Referrer-Policy: no-referrer' );
		$token   = preg_replace( '/[^A-Za-z0-9]/', '', wp_unslash( $_GET['ad_booking'] ) ); // phpcs:ignore WordPress.Security
		$booking = $token ? $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . ad_events_table( 'bookings' ) . ' WHERE token = %s', $token ) ) : null;
		$row     = $booking ? ad_events_get_date( $booking->date_id ) : null;
		$back    = array(
			'response'  => 200,
			'link_url'  => home_url( '/' ),
			'link_text' => __( 'Vai al sito', 'ad-bricks-addons' ),
		);
		$title   = __( 'La tua prenotazione', 'ad-bricks-addons' );
		if ( ! $row ) {
			wp_die( esc_html__( 'Questa prenotazione non c\'è più.', 'ad-bricks-addons' ), esc_html( $title ), array( 'response' => 404 ) + $back ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		$o    = ad_event_data( $row );
		$info = '<h1>' . esc_html( wp_strip_all_tags( $o['title'] ) ) . '</h1><p>' . esc_html( $o['range'] . ', ' . $o['time'] ) . '</p>';
		if ( 'confirmed' === $booking->status && ! $o['expired'] && 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			$done = $wpdb->update(
				ad_events_table( 'bookings' ),
				array( 'status' => 'cancelled' ),
				array(
					'id'     => $booking->id,
					'status' => 'confirmed',
				)
			);
			if ( $done ) {
				$booking->status = 'cancelled';
				ad_events_mail_owner( $booking, true );
			}
		}
		if ( 'confirmed' !== $booking->status ) {
			$info .= '<p>' . esc_html__( 'La prenotazione è annullata.', 'ad-bricks-addons' ) . '</p>';
		} elseif ( $o['expired'] ) {
			$info .= '<p>' . esc_html__( 'L\'evento è già finito.', 'ad-bricks-addons' ) . '</p>';
		} else {
			// Si annulla con un pulsante: alcuni programmi di posta aprono i link da soli.
			/* translators: %d: numero di posti */
			$info .= '<p>' . esc_html( sprintf( _n( '%d posto prenotato.', '%d posti prenotati.', $booking->seats, 'ad-bricks-addons' ), $booking->seats ) ) . '</p><form method="post"><button class="button button-large">' . esc_html__( 'Annulla la prenotazione', 'ad-bricks-addons' ) . '</button></form>';
		}
		wp_die( $info, esc_html( $title ), $back ); // phpcs:ignore WordPress.Security.EscapeOutput -- pulito sopra.
	},
	1
);

/* ---------- Promemoria e pulizia, ogni ora ---------- */

add_action(
	'ad_events_hourly',
	function () {
		// Le prenotazioni dell'archivio di rete le segue solo il sito principale.
		if ( ! ad_net_away() ) {
			ad_events_send_reminders();
			ad_events_purge_bookings();
		}
	}
);

function ad_events_send_reminders() {
	global $wpdb;
	$bookings = ad_events_table( 'bookings' );
	$dates    = ad_events_table();
	$now      = current_time( 'mysql' );
	// Il promemoria più lontano possibile è di 30 giorni.
	$far  = ( new DateTime( $now, wp_timezone() ) )->modify( '+30 days' )->format( 'Y-m-d H:i:s' );
	$list = $wpdb->get_results( $wpdb->prepare( "SELECT b.*, d.start_at FROM $bookings b INNER JOIN $dates d ON d.id = b.date_id WHERE b.status = 'confirmed' AND b.reminded = 0 AND d.start_at > %s AND d.start_at <= %s ORDER BY d.start_at LIMIT 1000", $now, $far ) );
	$sent = 0;
	foreach ( $list as $booking ) {
		$hours = (int) ad_event_meta( $booking->event_id, 'reminder' );
		$start = ( new DateTime( $booking->start_at, wp_timezone() ) )->getTimestamp();
		if ( ! $hours || $start - $hours * HOUR_IN_SECONDS > time() || 'publish' !== get_post_status( $booking->event_id ) ) {
			continue;
		}
		$o = ad_event_data( ad_events_get_date( $booking->date_id ) );
		if ( ! in_array( $o['status'], array( 'scheduled', 'online' ), true ) ) {
			continue;
		}
		// Prima si segna, poi si invia: due esecuzioni insieme non mandano due email.
		$mine = $wpdb->update(
			$bookings,
			array( 'reminded' => 1 ),
			array(
				'id'       => $booking->id,
				'reminded' => 0,
			)
		);
		if ( $mine && ! ad_events_mail_booking( $booking, 'reminder' ) ) {
			$wpdb->update( $bookings, array( 'reminded' => 0 ), array( 'id' => $booking->id ) );
		}
		// Il resto parte all'ora successiva, per non superare i limiti di invio.
		if ( ++$sent >= 100 ) {
			break;
		}
	}
}

function ad_events_purge_bookings() {
	global $wpdb;
	$days = (int) ad_addons_get( 'events_keep_days' );
	if ( $days < 1 ) {
		return;
	}
	$limit = ( new DateTime( 'now', wp_timezone() ) )->modify( "-$days days" )->format( 'Y-m-d H:i:s' );
	$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . ad_events_table( 'bookings' ) . ' WHERE date_id IN (SELECT id FROM ' . ad_events_table() . ' WHERE end_at < %s)', $limit ) );
}

/* ---------- Strumenti > Esporta / Cancella dati personali ---------- */

add_filter(
	'wp_privacy_personal_data_exporters',
	function ( $list ) {
		if ( ad_net_away() ) {
			return $list;
		}
		$list['ad-events'] = array(
			'exporter_friendly_name' => __( 'Prenotazioni degli eventi', 'ad-bricks-addons' ),
			'callback'               => 'ad_events_privacy_export',
		);
		return $list;
	}
);

add_filter(
	'wp_privacy_personal_data_erasers',
	function ( $list ) {
		if ( ad_net_away() ) {
			return $list;
		}
		$list['ad-events'] = array(
			'eraser_friendly_name' => __( 'Prenotazioni degli eventi', 'ad-bricks-addons' ),
			'callback'             => 'ad_events_privacy_erase',
		);
		return $list;
	}
);

function ad_events_privacy_export( $email ) {
	global $wpdb;
	$out = array();
	foreach ( $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . ad_events_table( 'bookings' ) . ' WHERE email = %s', $email ) ) as $b ) {
		$data = array();
		foreach ( array(
			__( 'Evento', 'ad-bricks-addons' )   => get_the_title( $b->event_id ),
			__( 'Nome', 'ad-bricks-addons' )     => $b->name,
			__( 'Email', 'ad-bricks-addons' )    => $b->email,
			__( 'Telefono', 'ad-bricks-addons' ) => $b->phone,
			__( 'Posti', 'ad-bricks-addons' )    => $b->seats,
			__( 'Note', 'ad-bricks-addons' )     => $b->note,
			__( 'Inviata', 'ad-bricks-addons' )  => $b->created_at,
		) as $name => $value ) {
			$data[] = compact( 'name', 'value' );
		}
		$out[] = array(
			'group_id'    => 'ad-events',
			'group_label' => __( 'Prenotazioni degli eventi', 'ad-bricks-addons' ),
			'item_id'     => 'ad-booking-' . $b->id,
			'data'        => $data,
		);
	}
	return array(
		'data' => $out,
		'done' => true,
	);
}

function ad_events_privacy_erase( $email ) {
	global $wpdb;
	return array(
		'items_removed'  => (int) $wpdb->delete( ad_events_table( 'bookings' ), array( 'email' => $email ) ),
		'items_retained' => false,
		'messages'       => array(),
		'done'           => true,
	);
}
