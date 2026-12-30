<?php
/**
 * Modulo "Eventi": contenuto, ricorrenze, prenotazioni, mappa e layout.
 *
 * Un evento è un contenuto di WordPress; ogni sua data è una riga della tabella
 * ad_event_dates, così una sola data si può spostare o annullare.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/role.php';
require_once __DIR__ . '/network.php';
require_once __DIR__ . '/network-urls.php';
require_once __DIR__ . '/dates.php';
require_once __DIR__ . '/data.php';
require_once __DIR__ . '/auto.php';
require_once __DIR__ . '/view.php';
require_once __DIR__ . '/single.php';
require_once __DIR__ . '/lang.php';
require_once __DIR__ . '/booking.php';
require_once __DIR__ . '/bricks.php';
require_once __DIR__ . '/em/compat.php';
if ( is_admin() ) {
	require_once __DIR__ . '/admin.php';
}
add_action(
	'rest_api_init',
	function () {
		require_once __DIR__ . '/rest.php';
		ad_events_register_routes();
	}
);

add_action( 'init', 'ad_events_register_content', 5 );

/** Prima parte degli indirizzi: eventi, categorie, tag. */
function ad_events_slugs() {
	$slug = sanitize_title( ad_addons_get( 'events_slug' ) );
	$slug = $slug ? $slug : 'eventi';
	return apply_filters( 'ad_events_slugs', array( $slug, $slug . '-categoria', $slug . '-tag' ) );
}

function ad_events_register_content() {
	list( $slug, $cat_slug, $tag_slug ) = ad_events_slugs();
	// Prima le categorie: il loro indirizzo può stare dentro quello degli eventi.
	register_taxonomy(
		'ad_event_cat',
		'ad_event',
		array(
			'labels'            => array(
				'name'          => __( 'Categorie degli eventi', 'ad-bricks-addons' ),
				'singular_name' => __( 'Categoria evento', 'ad-bricks-addons' ),
			),
			'hierarchical'      => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'rewrite'           => array(
				'slug'         => $cat_slug,
				'with_front'   => false,
				// Come faceva Events Manager: /categorie/madre/figlia/.
				'hierarchical' => ad_em_moved(),
			),
		)
	);
	register_taxonomy(
		'ad_event_tag',
		'ad_event',
		array(
			'labels'            => array(
				'name'          => __( 'Tag degli eventi', 'ad-bricks-addons' ),
				'singular_name' => __( 'Tag evento', 'ad-bricks-addons' ),
			),
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'rewrite'           => array(
				'slug'       => $tag_slug,
				'with_front' => false,
			),
		)
	);
	register_post_type(
		'ad_event',
		array(
			'labels'       => array(
				'name'          => __( 'Eventi', 'ad-bricks-addons' ),
				'singular_name' => __( 'Evento', 'ad-bricks-addons' ),
				'add_new_item'  => __( 'Nuovo evento', 'ad-bricks-addons' ),
				'edit_item'     => __( 'Modifica evento', 'ad-bricks-addons' ),
			),
			'public'       => true,
			// Permessi propri, che seguono quelli degli articoli: vedi role.php.
			'capability_type' => array( 'ad_event', 'ad_events' ),
			'map_meta_cap' => true,
			// Senza archivio: su /eventi/ di solito c'è già una pagina vera.
			'has_archive'  => false,
			'show_in_menu' => false,
			// Fuori dal sito principale si scrive solo dal nostro pannello.
			'show_in_rest' => ! ad_net_away(),
			'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'custom-fields', 'revisions' ),
			'rewrite'      => array(
				'slug'       => $slug,
				'with_front' => false,
			),
		)
	);
	ad_events_install();
	$slugs = $slug . '|' . $cat_slug . '|' . $tag_slug;
	if ( get_option( 'ad_events_slug' ) !== $slugs ) {
		update_option( 'ad_events_slug', $slugs );
		add_action( 'wp_loaded', 'flush_rewrite_rules' );
	}
	if ( ! wp_next_scheduled( 'ad_events_hourly' ) ) {
		wp_schedule_event( time() + 300, 'hourly', 'ad_events_hourly' );
	}
}

register_deactivation_hook(
	AD_ADDONS_DIR . 'ad-bricks-addons.php',
	function () {
		wp_clear_scheduled_hook( 'ad_events_hourly' );
		delete_option( 'ad_events_slug' );
	}
);

/** Campi dell'evento, salvati come normali campi personalizzati: chiave => tipo. */
function ad_events_meta_fields() {
	$fields = array(
		'ad_event_start_date' => 'date',
		'ad_event_start_time' => 'time',
		'ad_event_end_date'   => 'date',
		'ad_event_end_time'   => 'time',
		'ad_event_all_day'    => 'bool',
		'ad_event_freq'       => array( 'none', 'day', 'week', 'month', 'list' ),
		'ad_event_list'       => 'dates',
		'ad_event_days'       => 'days',
		'ad_event_month_mode' => array( 'date', 'weekday' ),
		'ad_event_ends'       => array( 'count', 'until' ),
		'ad_event_count'      => 'int',
		'ad_event_until'      => 'date',
		'ad_event_mode'       => array( 'person', 'online', 'both' ),
		'ad_event_place'      => 'text',
		'ad_event_address'    => 'text',
		'ad_event_lat'        => 'coord',
		'ad_event_lng'        => 'coord',
		'ad_event_link'       => 'url',
		'ad_event_status'     => array_keys( ad_events_statuses() ),
		'ad_event_featured'   => 'bool',
		'ad_event_gallery'    => 'ids',
		'ad_event_price'      => 'text',
		'ad_event_booking'    => 'bool',
		'ad_event_seats'      => 'int',
		'ad_event_reminder'   => 'int',
		'ad_event_close'      => 'int',
	);
	foreach ( ad_events_custom_fields() as $custom ) {
		$fields[ 'ad_event_x_' . $custom['key'] ] = $custom['type'];
	}
	return $fields;
}

function ad_events_statuses() {
	return array(
		'scheduled' => __( 'Programmato', 'ad-bricks-addons' ),
		'postponed' => __( 'Rinviato', 'ad-bricks-addons' ),
		'cancelled' => __( 'Annullato', 'ad-bricks-addons' ),
		'online'    => __( 'Spostato online', 'ad-bricks-addons' ),
	);
}

function ad_events_sanitize( $type, $value ) {
	if ( is_array( $type ) ) {
		return in_array( $value, $type, true ) ? $value : $type[0];
	}
	if ( 'dates' === $type ) {
		$list = array_unique( array_filter( array_map( 'trim', is_array( $value ) ? $value : explode( ',', (string) $value ) ), 'ad_events_valid_date' ) );
		sort( $list );
		return implode( ',', array_slice( $list, 0, AD_EVENTS_MAX ) );
	}
	if ( 'days' === $type || 'ids' === $type ) {
		$list = array_unique( array_filter( array_map( 'absint', is_array( $value ) ? $value : explode( ',', (string) $value ) ) ) );
		if ( 'days' === $type ) {
			$list = array_filter(
				$list,
				function ( $day ) {
					return $day <= 7;
				}
			);
			sort( $list );
		}
		return implode( ',', $list );
	}
	$value = is_scalar( $value ) ? trim( (string) $value ) : '';
	switch ( $type ) {
		case 'date':
			return ad_events_valid_date( $value ) ? $value : '';
		case 'time':
			return preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $value ) ? $value : '';
		case 'bool':
			return '' === $value || '0' === $value || 'false' === $value ? '' : '1';
		case 'int':
			return is_numeric( $value ) ? (string) max( 0, (int) $value ) : '';
		case 'coord':
			return is_numeric( $value ) && abs( (float) $value ) <= 180 ? (string) round( (float) $value, 6 ) : '';
		case 'url':
			return esc_url_raw( $value );
		case 'textarea':
			return sanitize_textarea_field( $value );
		default:
			return sanitize_text_field( $value );
	}
}

function ad_events_valid_date( $value ) {
	return is_string( $value ) && preg_match( '/^(\d{4})-(\d\d)-(\d\d)$/', $value, $m ) && checkdate( (int) $m[2], (int) $m[3], (int) $m[1] );
}

/** Campi aggiunti da chi gestisce il sito: chiave (stabile), etichetta, tipo. */
function ad_events_custom_fields() {
	// Con gli eventi di rete i campi in più sono quelli del sito principale.
	$options = ad_net_away() ? (array) get_blog_option( get_main_site_id(), 'ad_addons_options', array() ) : array();
	$list    = json_decode( (string) ( ad_net_away() ? $options['events_custom'] ?? '' : ad_addons_get( 'events_custom' ) ), true );
	return is_array( $list ) ? $list : array();
}

function ad_events_sanitize_custom( $json ) {
	$list = is_array( $json ) ? $json : json_decode( (string) $json, true );
	$out  = array();
	foreach ( is_array( $list ) ? $list : array() as $field ) {
		$label = isset( $field['label'] ) && is_string( $field['label'] ) ? sanitize_text_field( $field['label'] ) : '';
		// La chiave nasce dalla prima etichetta e poi non cambia più.
		$key = isset( $field['key'] ) && is_string( $field['key'] ) ? $field['key'] : '';
		$key = substr( str_replace( '-', '_', sanitize_title( $key ? $key : $label ) ), 0, 40 );
		if ( ! $label || ! $key ) {
			continue;
		}
		$base = $key;
		for ( $n = 2; isset( $out[ $key ] ); $n++ ) {
			$key = $base . '_' . $n;
		}
		$type        = isset( $field['type'] ) && in_array( $field['type'], array( 'text', 'textarea', 'url' ), true ) ? $field['type'] : 'text';
		$out[ $key ] = compact( 'key', 'label', 'type' );
	}
	return wp_json_encode( array_values( $out ), JSON_UNESCAPED_UNICODE );
}

function ad_event_meta( $post_id, $key ) {
	return (string) get_post_meta( $post_id, 'ad_event_' . $key, true );
}

/** Salva i campi passati e ricrea le date. */
function ad_events_save_meta( $post_id, $values ) {
	foreach ( ad_events_meta_fields() as $key => $type ) {
		if ( array_key_exists( $key, $values ) ) {
			update_post_meta( $post_id, $key, wp_slash( ad_events_sanitize( $type, $values[ $key ] ) ) );
		}
	}
	ad_events_sync_dates( $post_id );
}

/** Bianco o nero, quello che si legge meglio sul colore. */
function ad_events_text_on( $hex ) {
	$lum = 0;
	foreach ( array( 0.2126, 0.7152, 0.0722 ) as $i => $weight ) {
		$c    = hexdec( substr( $hex, 1 + 2 * $i, 2 ) ) / 255;
		$lum += $weight * ( $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 ) );
	}
	// Contrasto con il bianco contro contrasto con #12171A (luminanza 0,0083).
	return 1.05 / ( $lum + 0.05 ) >= ( $lum + 0.05 ) / 0.0583 ? '#FFFFFF' : '#12171A';
}

function ad_event_cat_color( $term_id ) {
	$color = (string) get_term_meta( $term_id, 'ad_color', true );
	return preg_match( '/^#[0-9a-f]{6}$/i', $color ) ? strtoupper( $color ) : '#1F2A30';
}
