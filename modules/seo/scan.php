<?php
/**
 * Risultati dell'analisi: due semafori per pagina, link trovati e loro stato.
 * L'analisi la fa il browser sulla pagina vera (src/seo/analysis.js); qui si conserva l'esito.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const AD_SEO_LINKS = 'ad_seo_link_results';

/** Semafori di un contenuto. `old` = il contenuto è cambiato dopo l'ultima analisi. */
function ad_seo_light( $post ) {
	$scan = json_decode( (string) get_post_meta( $post->ID, '_ad_seo_scan', true ), true );
	if ( ! is_array( $scan ) ) {
		return null;
	}
	return array(
		's'    => (string) ( $scan['s'] ?? '' ),
		'r'    => (string) ( $scan['r'] ?? '' ),
		'todo' => (int) ( $scan['todo'] ?? 0 ),
		'old'  => ! empty( $scan['old'] ) || (int) ( $scan['t'] ?? 0 ) < (int) get_post_modified_time( 'U', true, $post ),
	);
}

/** Dopo un cambio ai campi SEO il semaforo salvato non vale più. */
function ad_seo_scan_outdated( $post_id ) {
	$scan = json_decode( (string) get_post_meta( $post_id, '_ad_seo_scan', true ), true );
	if ( is_array( $scan ) && empty( $scan['old'] ) ) {
		$scan['old'] = 1;
		update_post_meta( $post_id, '_ad_seo_scan', wp_slash( wp_json_encode( $scan, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) ) );
	}
}

function ad_seo_rest_scan_save( $request ) {
	$body  = (array) $request->get_json_params();
	$state = function ( $value ) {
		return in_array( $value, array( 'ok', 'warn', 'bad' ), true ) ? $value : '';
	};
	$urls  = function ( $list ) {
		$out = array();
		foreach ( array_slice( is_array( $list ) ? $list : array(), 0, 400 ) as $url ) {
			$url = is_string( $url ) && strlen( $url ) < 1000 ? esc_url_raw( $url, array( 'http', 'https' ) ) : '';
			if ( $url ) {
				$out[] = $url;
			}
		}
		return array_values( array_unique( $out ) );
	};
	$scan  = array(
		's'        => $state( $body['s'] ?? '' ),
		'r'        => $state( $body['r'] ?? '' ),
		'todo'     => absint( $body['todo'] ?? 0 ),
		'internal' => $urls( $body['internal'] ?? array() ),
		'links'    => $urls( $body['links'] ?? array() ),
		't'        => time(),
	);
	update_post_meta( (int) $request['id'], '_ad_seo_scan', wp_slash( wp_json_encode( $scan, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) ) );
	return ad_seo_light( get_post( (int) $request['id'] ) );
}

/** Link di tutte le pagine e risposte già controllate. */
function ad_seo_rest_links() {
	global $wpdb;
	$scans = array();
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	foreach ( $wpdb->get_results( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_ad_seo_scan'" ) as $row ) {
		$scan = json_decode( $row->meta_value, true );
		if ( is_array( $scan ) ) {
			$scans[ $row->post_id ] = array(
				'internal' => $scan['internal'] ?? array(),
				'links'    => $scan['links'] ?? array(),
			);
		}
	}
	$results = get_option( AD_SEO_LINKS, array() );
	return array(
		'scans'   => (object) $scans,
		'results' => (object) ( is_array( $results ) ? array_map( 'current', $results ) : array() ),
	);
}

/**
 * Controlla fino a 5 indirizzi esterni. Quelli del sito li prova il browser e li manda in `known`:
 * molti server non riescono a chiamare sé stessi.
 */
function ad_seo_rest_links_check( $request ) {
	$body  = (array) $request->get_json_params();
	$codes = array();
	foreach ( array_slice( is_array( $body['known'] ?? null ) ? $body['known'] : array(), 0, 200, true ) as $url => $code ) {
		$url = esc_url_raw( (string) $url, array( 'http', 'https' ) );
		if ( $url && is_numeric( $code ) ) {
			$codes[ $url ] = (int) $code;
		}
	}
	foreach ( array_slice( is_array( $body['urls'] ?? null ) ? $body['urls'] : array(), 0, 5 ) as $url ) {
		$clean = is_string( $url ) ? esc_url_raw( $url, array( 'http', 'https' ) ) : '';
		if ( $clean ) {
			$codes[ $clean ] = ad_seo_link_code( $clean );
		}
	}
	$saved = get_option( AD_SEO_LINKS, array() );
	$saved = is_array( $saved ) ? $saved : array();
	foreach ( $codes as $url => $code ) {
		unset( $saved[ $url ] );
		$saved[ $url ] = array( $code, time() );
	}
	update_option( AD_SEO_LINKS, array_slice( $saved, -5000, null, true ), false );
	return (object) $codes;
}

/** Codice di risposta, 0 se il sito non risponde. Gli indirizzi di reti interne sono rifiutati da WordPress. */
function ad_seo_link_code( $url ) {
	$args = array(
		'timeout'     => 8,
		'redirection' => 5,
		'user-agent'  => 'Mozilla/5.0 (compatible; WordPress link check)',
	);
	$code = (int) wp_remote_retrieve_response_code( wp_safe_remote_head( $url, $args ) );
	if ( $code >= 200 && $code < 400 ) {
		return $code;
	}
	// Alcuni siti rispondono male alla richiesta breve: si riprova chiedendo la pagina.
	return (int) wp_remote_retrieve_response_code( wp_safe_remote_get( $url, $args + array( 'limit_response_size' => 20480 ) ) );
}

/* ---------- Colonna negli elenchi di WordPress ---------- */

add_action(
	'admin_init',
	function () {
		foreach ( ad_seo_post_types() as $type ) {
			add_filter(
				"manage_{$type->name}_posts_columns",
				function ( $columns ) {
					$columns['ad_seo'] = 'SEO';
					return $columns;
				}
			);
			add_action( "manage_{$type->name}_posts_custom_column", 'ad_seo_column', 10, 2 );
		}
	}
);

function ad_seo_column( $column, $post_id ) {
	if ( 'ad_seo' !== $column ) {
		return;
	}
	$light = ad_seo_light( get_post( $post_id ) );
	$texts = array(
		'ok'   => __( 'verde', 'ad-bricks-addons' ),
		'warn' => __( 'arancione', 'ad-bricks-addons' ),
		'bad'  => __( 'rosso', 'ad-bricks-addons' ),
		''     => __( 'da analizzare', 'ad-bricks-addons' ),
	);
	foreach ( array(
		's' => 'SEO',
		'r' => __( 'Lettura', 'ad-bricks-addons' ),
	) as $key => $label ) {
		$state = $light && ! $light['old'] ? $light[ $key ] : '';
		echo '<span class="ad-light is-' . esc_attr( $state ? $state : 'none' ) . '">' . esc_html( $label ) . '<small>' . esc_html( $texts[ $state ] ) . '</small></span>';
	}
}

add_action(
	'admin_print_styles-edit.php',
	function () {
		$screen = get_current_screen();
		if ( $screen && isset( ad_seo_post_types()[ $screen->post_type ] ) ) {
			wp_enqueue_style( 'ad-seo-light', AD_ADDONS_URL . 'modules/seo/light.css', array(), AD_ADDONS_VERSION );
		}
	}
);
