<?php
/**
 * Lettura dei dati di Events Manager (versioni 5, 6 e 7), solo dalle sue tabelle.
 * Funziona anche con Events Manager disattivato e non scrive mai nei suoi dati.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL, WordPress.DB.PreparedSQLPlaceholders -- tabelle di un altro plugin, nomi controllati qui.

/** Nome di una tabella di Events Manager, vuoto se non c'è. */
function ad_em_table( $name ) {
	global $wpdb;
	static $found = array();
	if ( ! isset( $found[ $name ] ) ) {
		$found[ $name ] = '';
		foreach ( array_unique( array( $wpdb->prefix, $wpdb->base_prefix ) ) as $prefix ) {
			$table = $prefix . 'em_' . $name;
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) === $table ) {
				$found[ $name ] = $table;
				break;
			}
		}
	}
	return $found[ $name ];
}

/** Ci sono eventi di Events Manager in questo sito? */
function ad_em_found() {
	global $wpdb;
	$table = ad_em_table( 'events' );
	return $table && $wpdb->get_var( "SELECT event_id FROM $table LIMIT 1" );
}

/** Impostazione di Events Manager. */
function ad_em_option( $name, $empty = '' ) {
	$value = get_option( 'dbem_' . $name, null );
	return null === $value ? $empty : $value;
}

/** Prime parti degli indirizzi usati da Events Manager. */
function ad_em_slugs() {
	return array(
		trim( (string) ad_em_option( 'cp_events_slug', 'events' ), '/' ),
		trim( (string) ad_em_option( 'taxonomy_category_slug', 'events/categories' ), '/' ),
		trim( (string) ad_em_option( 'taxonomy_tag_slug', 'events/tags' ), '/' ),
	);
}

/**
 * Tutte le righe degli eventi, senza testi, con il loro contenuto di WordPress.
 *
 * @return array event_id => oggetto.
 */
function ad_em_rows() {
	global $wpdb;
	static $rows = null;
	if ( null !== $rows ) {
		return $rows;
	}
	$rows    = array();
	$table   = ad_em_table( 'events' );
	$columns = $table ? $wpdb->get_col( "SHOW COLUMNS FROM $table" ) : array();
	$wanted  = array( 'event_id', 'post_id', 'event_type', 'event_archetype', 'event_name', 'event_slug', 'event_status', 'event_active_status', 'event_start_date', 'event_end_date', 'event_start_time', 'event_end_time', 'event_all_day', 'event_timezone', 'event_rsvp', 'event_rsvp_date', 'event_rsvp_time', 'event_spaces', 'event_rsvp_spaces', 'location_id', 'event_location_type', 'recurrence', 'recurrence_id', 'recurrence_set_id', 'recurrence_rsvp_days' );
	$fields  = array_intersect( $wanted, $columns );
	if ( ! $fields ) {
		return $rows;
	}
	$where = in_array( 'blog_id', $columns, true ) ? $wpdb->prepare( 'WHERE blog_id IS NULL OR blog_id = 0 OR blog_id = %d', get_current_blog_id() ) : '';
	$posts = array();
	foreach ( $wpdb->get_results( "SELECT ID, post_type, post_status, post_title, post_name, MD5(post_content) AS hash FROM {$wpdb->posts} WHERE ID IN (SELECT post_id FROM $table) AND post_status <> 'auto-draft'" ) as $post ) {
		$posts[ (int) $post->ID ] = $post;
	}
	foreach ( $wpdb->get_results( 'SELECT ' . implode( ',', $fields ) . " FROM $table $where ORDER BY event_start_date, event_start_time, event_id" ) as $row ) {
		foreach ( $wanted as $field ) {
			$row->$field = $row->$field ?? null;
		}
		$row->event_id = (int) $row->event_id;
		$row->post     = $posts[ (int) $row->post_id ] ?? null;
		if ( ! $row->event_type || 'single' === $row->event_type ) {
			// Prima della versione 7 il tipo si capiva dalle altre colonne.
			$row->event_type = (int) $row->recurrence ? 'repeating' : ( (int) $row->recurrence_id ? 'recurrence' : 'single' );
		}
		$rows[ $row->event_id ] = $row;
	}
	return $rows;
}

/** Serie di ricorrenza: id della serie => id dell'evento. */
function ad_em_sets() {
	global $wpdb;
	$table = ad_em_table( 'event_recurrences' );
	return $table ? array_map( 'intval', array_column( $wpdb->get_results( "SELECT recurrence_set_id, event_id FROM $table", ARRAY_A ), 'event_id', 'recurrence_set_id' ) ) : array();
}

/**
 * Cosa diventerà ogni evento.
 *
 * Una serie diventa un evento solo con tante date. Le date che avevano un testo,
 * un titolo o un luogo diverso restano eventi a sé, così non si perde nulla.
 *
 * @return array units (key, main, dates), skipped (motivo => numero).
 */
function ad_em_units() {
	$rows    = ad_em_rows();
	$sets    = ad_em_sets();
	$units   = array();
	$dates   = array();
	$skipped = array(
		'trash'  => 0,
		'orphan' => 0,
	);
	$out     = function ( $row ) use ( &$skipped ) {
		if ( $row->post && 'trash' !== $row->post->post_status ) {
			return false;
		}
		++$skipped[ $row->post ? 'trash' : 'orphan' ];
		return true;
	};
	foreach ( $rows as $row ) {
		if ( 'recurrence' === $row->event_type ) {
			$main = (int) $row->recurrence_id ? (int) $row->recurrence_id : ( $sets[ (int) $row->recurrence_set_id ] ?? 0 );
			$main = $rows[ $main ] ?? null;
			if ( $main && $main->post && 'trash' !== $main->post->post_status ) {
				$dates[ $main->event_id ][] = $row;
				continue;
			}
		}
		if ( 'timeslot' === $row->event_type || $out( $row ) ) {
			continue;
		}
		$units[ $row->event_id ] = array(
			'main'   => $row,
			'dates'  => array( $row ),
			'series' => in_array( $row->event_type, array( 'repeating', 'recurring' ), true ),
		);
	}
	foreach ( $units as $id => $unit ) {
		if ( ! $unit['series'] ) {
			continue;
		}
		$main  = $unit['main'];
		$keep  = array();
		$again = array();
		foreach ( $dates[ $id ] ?? array() as $row ) {
			if ( $row->post_id && ( ! $row->post || 'trash' === $row->post->post_status ) ) {
				++$skipped[ $row->post ? 'trash' : 'orphan' ];
				continue;
			}
			$own = $row->post && ( $row->post->post_title !== $main->post->post_title || $row->post->hash !== $main->post->hash || (int) $row->location_id !== (int) $main->location_id );
			if ( $own ) {
				$units[ $row->event_id ] = array(
					'main'   => $row,
					'dates'  => array( $row ),
					'series' => false,
				);
			} elseif ( isset( $keep[ $row->event_start_date ] ) ) {
				// Due volte nello stesso giorno: il secondo orario diventa un evento gemello.
				$again[ $row->event_start_time ][ $row->event_start_date ] = $row;
			} else {
				$keep[ $row->event_start_date ] = $row;
			}
		}
		$units[ $id ]['dates'] = array_values( $keep );
		foreach ( $again as $time => $list ) {
			$units[ $id . '@' . substr( (string) $time, 0, 5 ) ] = array(
				'main'   => $main,
				'dates'  => array_values( $list ),
				'series' => true,
			);
		}
	}
	return compact( 'units', 'skipped' );
}

/** Riga di un luogo. Events Manager salva i testi con la barra davanti agli apostrofi: qui si toglie. */
function ad_em_place_row( $id, $raw = false ) {
	global $wpdb;
	static $cache = array();
	$id    = (int) $id;
	$table = ad_em_table( 'locations' );
	if ( ! $id || ! $table ) {
		return null;
	}
	if ( ! array_key_exists( $id, $cache ) ) {
		$cache[ $id ] = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE location_id = %d", $id ) );
	}
	return $cache[ $id ] && ! $raw ? (object) wp_unslash( (array) $cache[ $id ] ) : $cache[ $id ];
}

/** Nome del paese, vuoto se non c'è. */
function ad_em_country( $row, $locale = '' ) {
	$code = (string) $row->location_country;
	return $code && class_exists( 'Locale' ) ? (string) Locale::getDisplayRegion( '-' . $code, $locale ? $locale : get_locale() ) : $code;
}

/** Indirizzo su una riga. */
function ad_em_address( $row, $country = '' ) {
	$town = trim( $row->location_postcode . ' ' . $row->location_town );
	if ( $row->location_state && $row->location_state !== $row->location_town ) {
		$town .= strlen( $row->location_state ) <= 3 ? ' (' . $row->location_state . ')' : ', ' . $row->location_state;
	}
	return implode( ', ', array_filter( array_map( 'trim', array( (string) $row->location_address, $town, $country ) ) ) );
}

/** Il paese si scrive solo se è all'estero e se non si è scelto di lasciarlo fuori. */
function ad_em_place_country( $row ) {
	return in_array( $row->location_country, array( '', null, 'IT', ad_em_option( 'location_default_country' ) ), true ) ? '' : ad_em_country( $row );
}

/** Luogo di Events Manager, già unito in nome, indirizzo e coordinate. */
function ad_em_place( $id ) {
	$row = ad_em_place_row( $id );
	if ( ! $row ) {
		return array();
	}
	$point = (float) $row->location_latitude || (float) $row->location_longitude;
	return array(
		'post'    => (int) $row->post_id,
		'place'   => (string) $row->location_name,
		'parts'   => ad_em_place_parts( $row ),
		'address' => ad_em_address( $row, empty( ad_em_state()['nocountry'] ) ? ad_em_place_country( $row ) : '' ),
		// Zero e zero vuol dire "mai cercato sulla mappa".
		'lat'     => $point ? (string) (float) $row->location_latitude : '',
		'lng'     => $point ? (string) (float) $row->location_longitude : '',
	);
}

function ad_em_place_parts( $row ) {
	return array(
		'ADDRESS'  => (string) $row->location_address,
		'TOWN'     => (string) $row->location_town,
		'POSTCODE' => (string) $row->location_postcode,
		'STATE'    => (string) $row->location_state,
		'REGION'   => (string) $row->location_region,
		'COUNTRY'  => ad_em_country( $row ),
	);
}

/** Biglietti di un evento: posti totali, prezzo scritto e quanti sono. */
function ad_em_tickets( $event_ids ) {
	global $wpdb;
	$table = ad_em_table( 'tickets' );
	foreach ( $table ? $event_ids : array() as $id ) {
		$list = $wpdb->get_results( $wpdb->prepare( "SELECT ticket_price, ticket_spaces FROM $table WHERE event_id = %d", $id ) );
		if ( ! $list ) {
			continue;
		}
		$prices = array_map( 'floatval', wp_list_pluck( $list, 'ticket_price' ) );
		$spaces = array_map( 'intval', wp_list_pluck( $list, 'ticket_spaces' ) );
		$signs  = array(
			'EUR' => '€',
			'USD' => '$',
			'GBP' => '£',
		);
		$code   = (string) ad_em_option( 'bookings_currency', 'EUR' );
		$write  = fn( $n ) => number_format_i18n( $n, floor( $n ) === $n ? 0 : 2 ) . ' ' . ( $signs[ $code ] ?? $code );
		return array(
			'count' => count( $list ),
			'seats' => array_sum( $spaces ),
			'price' => max( $prices ) > 0 ? ( min( $prices ) < max( $prices ) ? $write( min( $prices ) ) . ' – ' . $write( max( $prices ) ) : $write( max( $prices ) ) ) : '',
		);
	}
	return array(
		'count' => 0,
		'seats' => 0,
		'price' => '',
	);
}

/** Categorie o tag assegnati a un contenuto: si leggono anche con la tassonomia spenta. */
function ad_em_terms( $taxonomy, $post_id = 0 ) {
	global $wpdb;
	$join = $post_id ? $wpdb->prepare( "INNER JOIN {$wpdb->term_relationships} r ON r.term_taxonomy_id = x.term_taxonomy_id AND r.object_id = %d", $post_id ) : '';
	return $wpdb->get_results( $wpdb->prepare( "SELECT t.term_id, t.name, t.slug, x.description, x.parent FROM {$wpdb->terms} t INNER JOIN {$wpdb->term_taxonomy} x ON x.term_id = t.term_id $join WHERE x.taxonomy = %s ORDER BY t.term_id", $taxonomy ) );
}

/** Attributi in più dichiarati nelle impostazioni di Events Manager: #_ATT{Nome}. */
function ad_em_attributes() {
	$text = '';
	foreach ( array( 'placeholders_custom', 'single_event_format', 'event_list_item_format', 'event_page_title_format' ) as $name ) {
		$text .= (string) ad_em_option( $name );
	}
	preg_match_all( '/#_ATT\{([^}]+)\}/', $text, $m );
	return array_values( array_unique( $m[1] ) );
}

/**
 * Campi personalizzati visibili usati dagli eventi: nome => valori d'esempio.
 * Quelli di ACF e le gallerie si trattano a parte.
 */
function ad_em_custom_keys() {
	global $wpdb;
	$rows = $wpdb->get_results( "SELECT m.meta_key AS k, m.meta_value AS v FROM {$wpdb->postmeta} m INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE p.post_type IN ('event', 'event-recurring') AND p.post_status NOT IN ('trash', 'auto-draft') AND m.meta_value <> '' AND m.meta_key NOT LIKE '\\_%'" );
	$out  = array_fill_keys( ad_em_attributes(), array() );
	foreach ( $rows as $row ) {
		if ( is_serialized( $row->v ) || ad_em_is_gallery( $row->k, $row->v ) ) {
			$out[ $row->k ] = null;
		} elseif ( ! array_key_exists( $row->k, $out ) || null !== $out[ $row->k ] ) {
			$out[ $row->k ][] = $row->v;
		}
	}
	return array_slice( array_filter( $out, 'is_array' ), 0, 30, true );
}

/** Un campo con dentro solo immagini della libreria: elenco di id, o di righe con un id. */
function ad_em_gallery( $value ) {
	$value = maybe_unserialize( $value );
	$value = is_string( $value ) && preg_match( '/^[\[{]/', $value ) ? json_decode( $value, true ) : $value;
	$value = is_string( $value ) ? preg_split( '/[\s,|]+/', trim( $value ) ) : $value;
	$ids   = array();
	foreach ( is_array( $value ) ? $value : array() as $one ) {
		$one   = is_array( $one ) ? $one['id'] ?? $one['ID'] ?? $one['url'] ?? 0 : $one;
		$one   = is_string( $one ) && preg_match( '#^https?://#', $one ) ? attachment_url_to_postid( $one ) : $one;
		$ids[] = is_numeric( $one ) ? (int) $one : 0;
	}
	// Un'immagine cancellata non fa perdere le altre: ad_em_notes dice in quali eventi manca.
	$images               = array_values( array_filter( $ids, fn( $id ) => $id && wp_attachment_is_image( $id ) ) );
	$GLOBALS['ad_em_gap'] = count( $ids ) - count( $images );
	return $images;
}

/** Immagini della galleria di un contenuto che non esistono più. */
function ad_em_gallery_gap( $post_id ) {
	$gap = 0;
	foreach ( get_post_meta( $post_id ) as $key => $values ) {
		if ( '_' !== $key[0] && ad_em_is_gallery( $key, $values[0] ) ) {
			$gap += $GLOBALS['ad_em_gap'];
		}
	}
	return $gap;
}

function ad_em_is_gallery( $key, $value ) {
	return preg_match( '/galler|galer|immagini|images|photos?$|foto/i', $key ) && ad_em_gallery( $value );
}

/** Prenotazioni di un evento con nome, email e telefono di chi ha prenotato. */
function ad_em_bookings( $event_id ) {
	global $wpdb;
	$table = ad_em_table( 'bookings' );
	$metas = ad_em_table( 'bookings_meta' );
	$out   = array();
	foreach ( $table ? $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $table WHERE event_id = %d ORDER BY booking_id", $event_id ) ) : array() as $row ) {
		$old  = isset( $row->booking_meta ) ? maybe_unserialize( $row->booking_meta ) : array();
		$who  = is_array( $old ) && isset( $old['registration'] ) && is_array( $old['registration'] ) ? $old['registration'] : array();
		$rows = $metas ? $wpdb->get_results( $wpdb->prepare( "SELECT meta_key, meta_value FROM $metas WHERE booking_id = %d", $row->booking_id ) ) : array();
		foreach ( $rows as $meta ) {
			if ( 0 === strpos( $meta->meta_key, '_registration|' ) ) {
				$who[ substr( $meta->meta_key, 14 ) ] = $meta->meta_value;
			} elseif ( 'registration' === $meta->meta_key ) {
				$who += (array) maybe_unserialize( $meta->meta_value );
			}
		}
		$user = (int) $row->person_id ? get_userdata( (int) $row->person_id ) : null;
		$name = isset( $who['user_name'] ) && is_string( $who['user_name'] ) ? trim( $who['user_name'] ) : '';
		$name = '' !== $name ? $name : trim( ( $who['first_name'] ?? '' ) . ' ' . ( $who['last_name'] ?? '' ) );

		$out[] = (object) array(
			'id'     => (int) $row->booking_id,
			'name'   => '' !== $name ? $name : ( $user ? $user->display_name : '' ),
			'email'  => ! empty( $who['user_email'] ) ? (string) $who['user_email'] : ( $user ? $user->user_email : '' ),
			'phone'  => ! empty( $who['dbem_phone'] ) ? (string) $who['dbem_phone'] : ( $user ? (string) get_user_meta( $user->ID, 'dbem_phone', true ) : '' ),
			'seats'  => max( 1, (int) $row->booking_spaces ),
			'note'   => (string) $row->booking_comment,
			'status' => (int) $row->booking_status,
			'date'   => (string) $row->booking_date,
			'paid'   => (float) ( $row->booking_price ?? 0 ) > 0,
		);
	}
	return $out;
}

/* ---------- Dove il sito usa Events Manager ---------- */

/** Pagine e modelli che contengono qualcosa di Events Manager. */
function ad_em_usage() {
	global $wpdb;
	$out   = array();
	$found = function ( $id, $what ) use ( &$out ) {
		$out[ $id ] = array_values( array_unique( array_merge( $out[ $id ] ?? array(), $what ) ) );
	};
	$tags  = implode( '|', ad_em_shortcodes() );
	$look  = function ( $text ) use ( $tags ) {
		$what = array();
		preg_match_all( '/\[(' . $tags . ')\b/', $text, $m );
		foreach ( array_unique( $m[1] ) as $tag ) {
			$what[] = '[' . $tag . ']';
		}
		preg_match_all( '/"events-manager-([a-z-]+)"|wp:events-manager\/([a-z-]+)/', $text, $m );
		foreach ( array_unique( array_filter( array_merge( $m[1], $m[2] ) ) ) as $name ) {
			$what[] = 'element:' . $name;
		}
		if ( preg_match( '/"post_type";(?:a:\d+:\{[^}]*|)s:\d+:"(event|location)"/', $text ) ) {
			$what[] = 'loop';
		}
		if ( preg_match( '/event-(categories|tags)/', $text ) ) {
			$what[] = 'terms';
		}
		// Funzioni scritte apposta per il sito: possono leggere i dati di Events Manager.
		preg_match_all( '/\{echo:([\w\\\\]+)/', $text, $m );
		foreach ( array_unique( $m[1] ) as $name ) {
			$what[] = 'echo:' . $name;
		}
		return $what;
	};
	$like = array();
	foreach ( array( '%[event%', '%[location%', '%[categories\_list%', '%[tags\_list%', '%[my\_bookings%', '%events-manager%', '%event-categories%', '%event-tags%', '%s:5:"event"%', '%s:8:"location"%', '%{echo:%' ) as $one ) {
		$like[] = $one;
	}
	$where = fn( $field ) => '(' . implode( ' OR ', array_fill( 0, count( $like ), "$field LIKE %s" ) ) . ')';
	foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_content AS text FROM {$wpdb->posts} WHERE post_status IN ('publish', 'draft', 'private', 'pending', 'future') AND post_type NOT IN ('event', 'event-recurring', 'location', 'ad_event', 'revision') AND " . $where( 'post_content' ), $like ) ) as $row ) {
		$found( (int) $row->ID, $look( $row->text ) );
	}
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT m.post_id AS ID, m.meta_value AS text FROM {$wpdb->postmeta} m INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key IN ('_bricks_page_content_2', '_bricks_page_header_2', '_bricks_page_footer_2') AND p.post_status NOT IN ('trash', 'inherit', 'auto-draft') AND p.post_type NOT IN ('event', 'event-recurring', 'location', 'ad_event') AND " . $where( 'm.meta_value' ), $like ) );
	foreach ( $rows as $row ) {
		$found( (int) $row->ID, $look( $row->text ) );
	}
	// Una funzione da sola non dice nulla: conta solo dove si parla già di eventi, o nei modelli degli eventi.
	$events = wp_list_pluck( ad_em_templates(), 'ID' );
	return array_filter( $out, fn( $what, $id ) => in_array( $id, $events, true ) || array_filter( $what, fn( $one ) => 0 !== strpos( $one, 'echo:' ) ) || preg_match( '/event/i', implode( ' ', $what ) ), ARRAY_FILTER_USE_BOTH );
}

/** Codice del sito che chiama Events Manager: senza di lui può dare un errore. */
function ad_em_code() {
	global $wpdb;
	$out   = array();
	$likes = array( '%em\_get\_%', '%EM\_Event%', '%EM\_Location%' );
	$test  = '/\bem_get_(event|location|category|option)|\bEM_(Events?|Locations?|Categor(y|ies)|DateTime)\b/';
	$files = array();
	foreach ( array_unique( array( get_stylesheet_directory(), WPMU_PLUGIN_DIR ) ) as $dir ) {
		$files = array_merge( $files, (array) glob( $dir . '/*.php' ), (array) glob( $dir . '/*/*.php' ) );
	}
	foreach ( array_filter( $files ) as $file ) {
		if ( filesize( $file ) < MB_IN_BYTES && preg_match( $test, (string) file_get_contents( $file ) ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
			$out[] = array( 'name' => str_replace( wp_normalize_path( WP_CONTENT_DIR ) . '/', '', wp_normalize_path( $file ) ) );
		}
	}
	foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name NOT LIKE %s AND option_name NOT LIKE %s AND option_name NOT LIKE %s AND (option_value LIKE %s OR option_value LIKE %s OR option_value LIKE %s)", 'dbem%', '%transient%', 'em\_%', ...$likes ) ) as $row ) {
		if ( preg_match( $test, $row->option_value ) ) {
			/* translators: %s: nome dell'impostazione */
			$out[] = array( 'name' => sprintf( __( 'impostazione "%s"', 'ad-bricks-addons' ), $row->option_name ) );
		}
	}
	foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_title, post_content FROM {$wpdb->posts} WHERE post_type NOT IN ('event', 'revision', 'ad_event') AND post_status <> 'trash' AND (post_content LIKE %s OR post_content LIKE %s OR post_content LIKE %s)", $likes ) ) as $row ) {
		if ( preg_match( $test, $row->post_content ) ) {
			$out[] = array(
				'name' => $row->post_title,
				'url'  => (string) get_edit_post_link( $row->ID, 'raw' ),
			);
		}
	}
	$table = $wpdb->prefix . 'snippets';
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) === $table ) {
		foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT id, name, code FROM $table WHERE code LIKE %s OR code LIKE %s OR code LIKE %s", $likes ) ) as $row ) {
			if ( preg_match( $test, $row->code ) ) {
				$out[] = array(
					'name' => $row->name,
					'url'  => admin_url( 'admin.php?page=edit-snippet&id=' . (int) $row->id ),
				);
			}
		}
	}
	return $out;
}

function ad_em_shortcodes() {
	return array( 'events_calendar', 'events_gcal', 'locations_map', 'locations-map', 'events_map', 'events_list_grouped', 'events_list', 'event', 'locations_list', 'location', 'categories_list', 'event_category', 'tags_list', 'event_tag', 'events_page', 'events_link', 'events_url', 'events_rss_link', 'events_rss_url', 'event_form', 'event_search_form', 'events_search', 'location_search_form', 'locations_search', 'my_bookings', 'em_withdrawal_form' );
}

/** Modelli di Bricks legati agli eventi, dalle loro condizioni o da quello che contengono. */
function ad_em_templates() {
	$out = array();
	if ( ! post_type_exists( 'bricks_template' ) ) {
		return $out;
	}
	$found = get_posts(
		array(
			'post_type'      => 'bricks_template',
			'post_status'    => array( 'publish', 'draft', 'private' ),
			'posts_per_page' => -1,
			'lang'           => '',
			'meta_key'       => '_bricks_template_settings', // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	foreach ( $found as $post ) {
		$settings = get_post_meta( $post->ID, '_bricks_template_settings', true );
		if ( ! get_post_meta( $post->ID, '_ad_em_template', true ) && ad_em_conditions( $settings['templateConditions'] ?? array(), array() ) ) {
			$out[] = $post;
		}
	}
	return $out;
}
