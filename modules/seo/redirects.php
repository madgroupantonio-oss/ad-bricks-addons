<?php
/**
 * Redirect e registro delle pagine non trovate.
 * Il registro tiene solo indirizzo, conteggio e pagina di provenienza del sito: niente IP né altri dati dei visitatori.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Le tabelle sono nostre e i nomi vengono da $wpdb->prefix.
// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL

const AD_SEO_DB       = '1';
const AD_SEO_404_MAX  = 500;
const AD_SEO_404_DAYS = 60;

function ad_seo_table( $name ) {
	global $wpdb;
	return $wpdb->prefix . 'ad_seo_' . $name;
}

function ad_seo_install() {
	if ( get_option( 'ad_seo_db' ) === AD_SEO_DB ) {
		return;
	}
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$charset   = $wpdb->get_charset_collate();
	$redirects = ad_seo_table( 'redirects' );
	$missing   = ad_seo_table( 'missing' );
	dbDelta(
		"CREATE TABLE $redirects (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  hash char(32) NOT NULL,
  source text NOT NULL,
  target text NOT NULL,
  code smallint(6) NOT NULL DEFAULT 301,
  wild tinyint(1) NOT NULL DEFAULT 0,
  auto tinyint(1) NOT NULL DEFAULT 0,
  hits bigint(20) unsigned NOT NULL DEFAULT 0,
  last_at datetime DEFAULT NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY hash (hash),
  KEY wild (wild)
) $charset;
CREATE TABLE $missing (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  hash char(32) NOT NULL,
  path text NOT NULL,
  referrer text NOT NULL,
  hits bigint(20) unsigned NOT NULL DEFAULT 1,
  first_at datetime NOT NULL,
  last_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY hash (hash),
  KEY last_at (last_at)
) $charset;"
	);
	update_option( 'ad_seo_db', AD_SEO_DB );
}
add_action( 'init', 'ad_seo_install' );

/** Percorso dentro il sito, minuscolo e senza barra finale. "/" per la home. */
function ad_seo_path( $url ) {
	$url  = trim( (string) $url );
	$path = (string) wp_parse_url( preg_match( '#^https?://#i', $url ) ? $url : home_url( '/' . ltrim( $url, '/' ) ), PHP_URL_PATH );
	$path = rawurldecode( $path );
	// Un sito in sottocartella: il percorso si conta da lì.
	$base = rtrim( (string) wp_parse_url( ad_addons_home(), PHP_URL_PATH ), '/' );
	if ( $base && preg_match( '#^https?://#i', $url ) && 0 === strpos( $path . '/', $base . '/' ) ) {
		$path = substr( $path, strlen( $base ) );
	} elseif ( $base && 0 === strpos( $path, $base . '/' ) ) {
		$path = substr( $path, strlen( $base ) );
	}
	$path = '/' . trim( wp_check_invalid_utf8( $path ), '/' );
	return function_exists( 'mb_strtolower' ) ? mb_strtolower( $path, 'UTF-8' ) : strtolower( $path );
}

function ad_seo_find_redirect( $path ) {
	global $wpdb;
	$table = ad_seo_table( 'redirects' );
	$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE hash = %s", md5( $path ) ) );
	if ( $row ) {
		return $row;
	}
	$best = null;
	foreach ( $wpdb->get_results( "SELECT * FROM $table WHERE wild = 1" ) as $row ) {
		$start = substr( $row->source, 0, -1 );
		if ( 0 === strpos( $path . '/', $start ) && ( ! $best || strlen( $row->source ) > strlen( $best->source ) ) ) {
			$best = $row;
		}
	}
	if ( $best ) {
		$rest         = ltrim( substr( $path, strlen( $best->source ) - 1 ), '/' );
		$best->target = str_replace( '*', implode( '/', array_map( 'rawurlencode', explode( '/', $rest ) ) ), $best->target );
	}
	return $best;
}

add_action( 'template_redirect', 'ad_seo_redirect', 0 );

function ad_seo_redirect() {
	if ( is_admin() || is_customize_preview() || is_preview() || ad_addons_is_builder() ) {
		return;
	}
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- solo confronto.
	$request = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/';
	$host    = preg_replace( '#^(https?://[^/]+).*#', '$1', untrailingslashit( ad_addons_home() ) );
	$path    = ad_seo_path( $host . '/' . ltrim( $request, '/' ) );
	$row     = ad_seo_find_redirect( $path );
	if ( ! $row ) {
		return;
	}
	global $wpdb;
	$wpdb->query( $wpdb->prepare( 'UPDATE ' . ad_seo_table( 'redirects' ) . ' SET hits = hits + 1, last_at = %s WHERE id = %d', current_time( 'mysql' ), $row->id ) );
	if ( 410 === (int) $row->code ) {
		global $wp_query;
		$wp_query->set_404();
		remove_action( 'template_redirect', 'redirect_canonical' );
		status_header( 410 );
		nocache_headers();
		// Resta la pagina 404 del tema, con il codice che dice "tolta per sempre".
		add_filter(
			'status_header',
			function ( $header, $code ) {
				return 404 === $code ? str_replace( '404 Not Found', '410 Gone', $header ) : $header;
			},
			10,
			2
		);
		return;
	}
	$target = preg_match( '#^https?://#i', $row->target ) ? $row->target : home_url( $row->target );
	if ( ad_seo_path( $target ) === $path && 0 === strpos( $target, untrailingslashit( ad_addons_home() ) ) ) {
		return; // Porterebbe a sé stesso.
	}
	$query = (string) wp_parse_url( $request, PHP_URL_QUERY );
	if ( $query && false === strpos( $target, '?' ) ) {
		$parts  = explode( '#', $target, 2 );
		$target = $parts[0] . '?' . $query . ( isset( $parts[1] ) ? '#' . $parts[1] : '' );
	}
	wp_redirect( $target, 302 === (int) $row->code ? 302 : 301, 'SupermegaYeah toolkit' ); // phpcs:ignore WordPress.Security.SafeRedirect -- le destinazioni le scrive un amministratore.
	exit;
}

/* ---------- Pagine non trovate ---------- */

add_action( 'template_redirect', 'ad_seo_log_missing', 99 );

function ad_seo_log_missing() {
	if ( ! is_404() || is_admin() || ! ad_addons_get( 'seo_log_404' ) || 410 === http_response_code() ) {
		return;
	}
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$request = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
	$host    = preg_replace( '#^(https?://[^/]+).*#', '$1', untrailingslashit( ad_addons_home() ) );
	$path    = ad_seo_path( $host . '/' . ltrim( $request, '/' ) );
	// I programmi che cercano punti deboli riempirebbero l'elenco di indirizzi inutili.
	if ( '/' === $path || strlen( $path ) > 500 || preg_match( '#\.(php\d?|phtml|aspx?|jsp|cgi|env|git|sql|bak|zip|gz|rar|ya?ml|ini|log|map)\b|/\.|wp-(admin|login|content/plugins|includes|json)|xmlrpc|[<>"\'\\\\{}]#i', $path ) ) {
		return;
	}
	$referrer = isset( $_SERVER['HTTP_REFERER'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : '';
	$from     = $referrer ? wp_parse_url( $referrer ) : array();
	$referrer = '';
	if ( ! empty( $from['host'] ) ) {
		// Dagli altri siti solo il nome: il resto dell'indirizzo può contenere dati di chi visita.
		if ( false !== strpos( $from['path'] ?? '', '/wp-admin/' ) ) {
			return; // È il controllo dei link del pannello.
		}
		$referrer = wp_parse_url( untrailingslashit( ad_addons_home() ), PHP_URL_HOST ) === $from['host'] ? ( $from['path'] ?? '/' ) : $from['host'];
	}
	global $wpdb;
	$table = ad_seo_table( 'missing' );
	$now   = current_time( 'mysql' );
	$set   = $referrer ? $wpdb->prepare( ', referrer = %s', substr( $referrer, 0, 300 ) ) : '';
	if ( ! $wpdb->query( $wpdb->prepare( "UPDATE $table SET hits = hits + 1, last_at = %s", $now ) . $set . $wpdb->prepare( ' WHERE hash = %s', md5( $path ) ) ) ) {
		$quiet = $wpdb->suppress_errors();
		$wpdb->insert(
			$table,
			array(
				'hash'     => md5( $path ),
				'path'     => $path,
				'referrer' => substr( $referrer, 0, 300 ),
				'first_at' => $now,
				'last_at'  => $now,
			)
		);
		$wpdb->suppress_errors( $quiet );
		// Ogni tanto si fa pulizia: via le voci vecchie e quelle oltre il limite.
		if ( 0 === $wpdb->insert_id % 20 ) {
			$wpdb->query( $wpdb->prepare( "DELETE FROM $table WHERE last_at < %s", wp_date( 'Y-m-d H:i:s', time() - AD_SEO_404_DAYS * DAY_IN_SECONDS ) ) );
			$limit = $wpdb->get_var( $wpdb->prepare( "SELECT last_at FROM $table ORDER BY last_at DESC LIMIT 1 OFFSET %d", AD_SEO_404_MAX ) );
			if ( $limit ) {
				$wpdb->query( $wpdb->prepare( "DELETE FROM $table WHERE last_at <= %s", $limit ) );
			}
		}
	}
}

/* ---------- Scrittura ---------- */

/** Crea o cambia un redirect. Restituisce l'id o un WP_Error con la spiegazione. */
function ad_seo_save_redirect( $source, $target, $code = 301, $auto = 0, $id = 0 ) {
	global $wpdb;
	$table  = ad_seo_table( 'redirects' );
	$fail   = function ( $text ) {
		return new WP_Error( 'ad_redirect', $text, array( 'status' => 400 ) );
	};
	$source = trim( (string) $source );
	$home   = wp_parse_url( untrailingslashit( ad_addons_home() ), PHP_URL_HOST );
	if ( '' === $source ) {
		return $fail( __( 'Scrivi il vecchio indirizzo.', 'ad-bricks-addons' ) );
	}
	if ( preg_match( '#^https?://#i', $source ) && wp_parse_url( $source, PHP_URL_HOST ) !== $home ) {
		return $fail( __( 'Il vecchio indirizzo deve essere di questo sito.', 'ad-bricks-addons' ) );
	}
	$wild = '*' === substr( $source, -1 );
	$path = ad_seo_path( $wild ? substr( $source, 0, -1 ) : $source );
	if ( '/' === $path ) {
		return $fail( __( 'La home non si può spostare: renderebbe il sito irraggiungibile.', 'ad-bricks-addons' ) );
	}
	if ( false !== strpos( $path, '*' ) ) {
		return $fail( __( 'L\'asterisco può stare solo alla fine del vecchio indirizzo.', 'ad-bricks-addons' ) );
	}
	$path .= $wild ? '/*' : '';
	$code  = in_array( (int) $code, array( 301, 302, 410 ), true ) ? (int) $code : 301;

	$target = trim( (string) $target );
	if ( 410 === $code ) {
		$target = '';
	} else {
		if ( preg_match( '#^https?://#i', $target ) ) {
			$target = esc_url_raw( $target );
		} elseif ( preg_match( '#^[\w.-]+\.[a-z]{2,}(/|$)#i', $target ) ) {
			return $fail( __( 'Per un altro sito scrivi il nuovo indirizzo completo, con https://.', 'ad-bricks-addons' ) );
		} elseif ( '' !== $target ) {
			$target = '/' . ltrim( esc_url_raw( '/' . ltrim( $target, '/' ) ), '/' );
		}
		if ( '' === $target ) {
			return $fail( __( 'Scrivi il nuovo indirizzo.', 'ad-bricks-addons' ) );
		}
		// Segue i passaggi per scoprire i giri a vuoto prima che li scopra un visitatore.
		$step = $target;
		for ( $i = 0; $i < 6; $i++ ) {
			if ( preg_match( '#^https?://#i', $step ) && wp_parse_url( $step, PHP_URL_HOST ) !== $home ) {
				break;
			}
			$at = ad_seo_path( $step );
			if ( $at === $path || ( $wild && 0 === strpos( $at . '/', substr( $path, 0, -1 ) ) ) ) {
				return $fail( __( 'Così il redirect gira su sé stesso: scegli un altro indirizzo di arrivo.', 'ad-bricks-addons' ) );
			}
			$next = ad_seo_find_redirect( $at );
			if ( ! $next || (int) $next->id === (int) $id || 410 === (int) $next->code ) {
				break;
			}
			$step = $next->target;
		}
	}

	$row  = array(
		'hash'   => md5( $path ),
		'source' => $path,
		'target' => $target,
		'code'   => $code,
		'wild'   => $wild ? 1 : 0,
		'auto'   => $auto ? 1 : 0,
	);
	$same = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $table WHERE hash = %s", $row['hash'] ) );
	if ( $same && $same !== (int) $id ) {
		if ( ! $auto ) {
			return $fail( __( 'C\'è già un redirect da questo indirizzo.', 'ad-bricks-addons' ) );
		}
		$id = $same;
	}
	if ( $id ) {
		$done = $wpdb->update( $table, $row, array( 'id' => (int) $id ) );
	} else {
		$done = $wpdb->insert( $table, $row + array( 'created_at' => current_time( 'mysql' ) ) );
		$id   = $wpdb->insert_id;
	}
	if ( false === $done ) {
		return $fail( __( 'Il redirect non è stato salvato.', 'ad-bricks-addons' ) );
	}
	$wpdb->delete( ad_seo_table( 'missing' ), array( 'hash' => $row['hash'] ) );
	return (int) $id;
}

/* ---------- Quando cambia l'indirizzo di una pagina ---------- */

add_action( 'post_updated', 'ad_seo_follow_slug', 10, 3 );

function ad_seo_follow_slug( $post_id, $after, $before ) {
	if ( 'publish' !== $before->post_status || 'publish' !== $after->post_status || ! ad_addons_get( 'seo_auto_redirect' ) || ! isset( ad_seo_post_types()[ $after->post_type ] ) ) {
		return;
	}
	if ( $before->post_name === $after->post_name && $before->post_parent === $after->post_parent ) {
		return;
	}
	$old = get_permalink( $before );
	$new = get_permalink( $after );
	if ( ! $old || ! $new || false !== strpos( $old, '?' ) || false !== strpos( $new, '?' ) ) {
		return;
	}
	ad_seo_move_url( $old, $new );
	// Cambiano anche gli indirizzi delle pagine figlie.
	if ( is_post_type_hierarchical( $after->post_type ) ) {
		foreach ( get_pages(
			array(
				'child_of'  => $post_id,
				'post_type' => $after->post_type,
			)
		) as $child ) {
			$now = get_permalink( $child );
			if ( 0 === strpos( $now, $new ) ) {
				ad_seo_move_url( $old . substr( $now, strlen( $new ) ), $now );
			}
		}
	}
}

function ad_seo_move_url( $old, $new ) {
	global $wpdb;
	$table = ad_seo_table( 'redirects' );
	$from  = ad_seo_path( $old );
	$to    = ad_seo_path( $new );
	if ( $from === $to || '/' === $from ) {
		return;
	}
	// La pagina adesso vive qui: un vecchio redirect da questo indirizzo la nasconderebbe.
	$wpdb->delete( $table, array( 'hash' => md5( $to ) ) );
	// Chi puntava al vecchio indirizzo va dritto a quello nuovo, senza passaggi in mezzo.
	$target = (string) wp_make_link_relative( $new );
	$base   = rtrim( (string) wp_parse_url( ad_addons_home(), PHP_URL_PATH ), '/' );
	$target = $base ? substr( $target, strlen( $base ) ) : $target;
	foreach ( $wpdb->get_results( "SELECT id, target FROM $table WHERE code <> 410 AND wild = 0" ) as $row ) {
		if ( ( '/' === $row->target[0] || 0 === strpos( $row->target, ad_addons_home() ) ) && ad_seo_path( $row->target ) === $from ) {
			$wpdb->update( $table, array( 'target' => $target ), array( 'id' => $row->id ) );
		}
	}
	ad_seo_save_redirect( $from, $target, 301, 1 );
}

/* ---------- Dati per il pannello ---------- */

function ad_seo_rest_redirects() {
	global $wpdb;
	$when = function ( $rows, $fields ) {
		foreach ( $rows as $row ) {
			foreach ( $fields as $field ) {
				$row->$field = $row->$field ? mysql2date( 'j M Y', $row->$field ) : '';
			}
			foreach ( array( 'id', 'hits', 'code', 'auto' ) as $field ) {
				if ( isset( $row->$field ) ) {
					$row->$field = (int) $row->$field;
				}
			}
			unset( $row->hash );
		}
		return $rows;
	};
	return array(
		'redirects' => $when( $wpdb->get_results( 'SELECT * FROM ' . ad_seo_table( 'redirects' ) . ' ORDER BY id DESC LIMIT 2000' ), array( 'last_at', 'created_at' ) ),
		'missing'   => $when( $wpdb->get_results( 'SELECT * FROM ' . ad_seo_table( 'missing' ) . ' ORDER BY hits DESC, last_at DESC LIMIT 500' ), array( 'first_at', 'last_at' ) ),
	);
}

function ad_seo_rest_redirect_save( $request ) {
	$body  = (array) $request->get_json_params();
	$text  = function ( $key ) use ( $body ) {
		return isset( $body[ $key ] ) && is_scalar( $body[ $key ] ) ? (string) $body[ $key ] : '';
	};
	$saved = ad_seo_save_redirect( $text( 'source' ), $text( 'target' ), (int) $text( 'code' ), 0, (int) $request['id'] );
	return is_wp_error( $saved ) ? $saved : ad_seo_rest_redirects();
}

function ad_seo_rest_redirect_delete( $request ) {
	global $wpdb;
	$wpdb->delete( ad_seo_table( 'missing' === $request['list'] ? 'missing' : 'redirects' ), array( 'id' => (int) $request['id'] ) );
	return ad_seo_rest_redirects();
}
