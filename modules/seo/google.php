<?php
/**
 * Dati di Search Console, letti con un account di servizio di Google.
 * La chiave sta in un'opzione a parte: non torna mai al browser e non entra nelle esportazioni.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const AD_SEO_GOOGLE_KEY  = 'ad_seo_google_key';
const AD_SEO_GOOGLE_DATA = 'ad_seo_google_data';

function ad_seo_google_error( $text, $status = 400 ) {
	return new WP_Error( 'ad_google', $text, array( 'status' => $status ) );
}

function ad_seo_base64url( $data ) {
	return rtrim( strtr( base64_encode( $data ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- formato dei token JWT.
}

/** Token di accesso, valido un'ora. */
function ad_seo_google_token( $key ) {
	$cached = get_transient( 'ad_seo_google_token' );
	if ( is_array( $cached ) && ( $cached['for'] ?? '' ) === md5( $key['private_key'] ) ) {
		return $cached['token'];
	}
	$head  = ad_seo_base64url( '{"alg":"RS256","typ":"JWT"}' );
	$claim = ad_seo_base64url(
		wp_json_encode(
			array(
				'iss'   => $key['client_email'],
				'scope' => 'https://www.googleapis.com/auth/webmasters.readonly',
				'aud'   => 'https://oauth2.googleapis.com/token',
				'iat'   => time(),
				'exp'   => time() + 3600,
			)
		)
	);
	if ( ! function_exists( 'openssl_sign' ) || ! openssl_sign( "$head.$claim", $signature, $key['private_key'], OPENSSL_ALGO_SHA256 ) ) {
		return ad_seo_google_error( __( 'La chiave privata del file non è valida.', 'ad-bricks-addons' ) );
	}
	$response = wp_remote_post(
		'https://oauth2.googleapis.com/token',
		array(
			'timeout' => 15,
			'body'    => array(
				'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
				'assertion'  => "$head.$claim." . ad_seo_base64url( $signature ),
			),
		)
	);
	$data     = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( empty( $data['access_token'] ) ) {
		return ad_seo_google_error( is_wp_error( $response ) ? __( 'Google non risponde. Riprova tra poco.', 'ad-bricks-addons' ) : __( 'Google non accetta questa chiave. Controlla che non sia stata eliminata e che l\'API Search Console sia attiva nel progetto.', 'ad-bricks-addons' ), 502 );
	}
	set_transient(
		'ad_seo_google_token',
		array(
			'for'   => md5( $key['private_key'] ),
			'token' => $data['access_token'],
		),
		50 * MINUTE_IN_SECONDS
	);
	return $data['access_token'];
}

function ad_seo_google_call( $key, $path, $body = null ) {
	$token = ad_seo_google_token( $key );
	if ( is_wp_error( $token ) ) {
		return $token;
	}
	$args     = array(
		'timeout' => 25,
		'headers' => array(
			'Authorization' => 'Bearer ' . $token,
			'Content-Type'  => 'application/json',
		),
	);
	$response = $body ? wp_remote_post( 'https://www.googleapis.com/webmasters/v3/' . $path, $args + array( 'body' => wp_json_encode( $body ) ) ) : wp_remote_get( 'https://www.googleapis.com/webmasters/v3/' . $path, $args );
	$data     = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( 200 !== wp_remote_retrieve_response_code( $response ) || ! is_array( $data ) ) {
		$detail = is_array( $data ) && isset( $data['error']['message'] ) ? sanitize_text_field( $data['error']['message'] ) : '';
		/* translators: %s: messaggio di Google */
		return ad_seo_google_error( $detail ? sprintf( __( 'Google ha risposto: %s', 'ad-bricks-addons' ), $detail ) : __( 'Google non risponde. Riprova tra poco.', 'ad-bricks-addons' ), 502 );
	}
	return $data;
}

/** Proprietà di Search Console che contiene questo sito: prima l'indirizzo esatto, poi il dominio. */
function ad_seo_google_property( $sites, $home ) {
	$host = strtolower( (string) wp_parse_url( $home, PHP_URL_HOST ) );
	$best = '';
	$size = 0;
	foreach ( $sites as $site ) {
		$url = (string) ( $site['siteUrl'] ?? '' );
		if ( 'siteUnverifiedUser' === ( $site['permissionLevel'] ?? '' ) ) {
			continue;
		}
		if ( 0 === strpos( $url, 'sc-domain:' ) ) {
			$domain = substr( $url, 10 );
			$score  = $host === $domain || '.' . $domain === substr( $host, -strlen( $domain ) - 1 ) ? strlen( $domain ) : 0;
		} else {
			$score = 0 === strpos( trailingslashit( $home ), $url ) ? 1000 + strlen( $url ) : 0;
		}
		if ( $score > $size ) {
			$best = $url;
			$size = $score;
		}
	}
	return $best;
}

function ad_seo_google_refresh( $key ) {
	$sites = ad_seo_google_call( $key, 'sites' );
	if ( is_wp_error( $sites ) ) {
		return $sites;
	}
	$home     = home_url( '/' );
	$property = ad_seo_google_property( $sites['siteEntry'] ?? array(), $home );
	if ( ! $property ) {
		/* translators: %s: email dell'account di servizio */
		return ad_seo_google_error( sprintf( __( 'La chiave funziona, ma non vede questo sito. In Search Console apri Impostazioni > Utenti e autorizzazioni e aggiungi %s con autorizzazione limitata.', 'ad-bricks-addons' ), $key['client_email'] ) );
	}
	// I dati degli ultimi due o tre giorni non sono ancora completi.
	$range = array(
		'startDate' => gmdate( 'Y-m-d', time() - 30 * DAY_IN_SECONDS ),
		'endDate'   => gmdate( 'Y-m-d', time() - 3 * DAY_IN_SECONDS ),
	);
	// Una proprietà "dominio" contiene anche gli altri sottodomini: si tengono solo le pagine di questo sito.
	$filter = array(
		'dimensionFilterGroups' => array(
			array(
				'filters' => array(
					array(
						'dimension'  => 'page',
						'operator'   => 'contains',
						'expression' => $home,
					),
				),
			),
		),
	);
	$path   = 'sites/' . rawurlencode( $property ) . '/searchAnalytics/query';
	$pages  = array();
	$totals = ad_seo_google_call( $key, $path, $range + $filter + array( 'dimensions' => array( 'page' ), 'rowLimit' => 2000 ) );
	if ( is_wp_error( $totals ) ) {
		return $totals;
	}
	foreach ( $totals['rows'] ?? array() as $row ) {
		$pages[ $row['keys'][0] ] = array( (int) $row['clicks'], (int) $row['impressions'], round( $row['position'], 1 ), array() );
	}
	$queries = ad_seo_google_call( $key, $path, $range + $filter + array( 'dimensions' => array( 'page', 'query' ), 'rowLimit' => 10000 ) );
	if ( is_wp_error( $queries ) ) {
		return $queries;
	}
	foreach ( $queries['rows'] ?? array() as $row ) {
		list( $url, $query ) = $row['keys'];
		if ( isset( $pages[ $url ] ) && count( $pages[ $url ][3] ) < 25 ) {
			$pages[ $url ][3][] = array( sanitize_text_field( $query ), (int) $row['clicks'], (int) $row['impressions'], round( $row['position'], 1 ) );
		}
	}
	$data = array(
		'time'     => time(),
		'property' => $property,
		'from'     => $range['startDate'],
		'to'       => $range['endDate'],
		'pages'    => $pages,
	);
	update_option( AD_SEO_GOOGLE_DATA, $data, false );
	return $data;
}

function ad_seo_google_state() {
	$key  = get_option( AD_SEO_GOOGLE_KEY );
	$data = get_option( AD_SEO_GOOGLE_DATA );
	$data = is_array( $data ) ? $data : array();
	return array(
		'connected' => is_array( $key ),
		'email'     => is_array( $key ) && current_user_can( 'manage_options' ) ? $key['client_email'] : '',
		'property'  => $data['property'] ?? '',
		'from'      => isset( $data['from'] ) ? mysql2date( 'j M', $data['from'] ) : '',
		'to'        => isset( $data['to'] ) ? mysql2date( 'j M Y', $data['to'] ) : '',
		'old'       => ( $data['time'] ?? 0 ) < time() - DAY_IN_SECONDS,
		'pages'     => (object) ( $data['pages'] ?? array() ),
	);
}

function ad_seo_rest_google_refresh() {
	$key = get_option( AD_SEO_GOOGLE_KEY );
	if ( ! is_array( $key ) ) {
		return ad_seo_google_error( __( 'Search Console non è collegata.', 'ad-bricks-addons' ) );
	}
	$done = ad_seo_google_refresh( $key );
	return is_wp_error( $done ) ? $done : ad_seo_google_state();
}

/** Salva la chiave solo se Google la accetta e il sito è visibile. */
function ad_seo_rest_google_connect( $request ) {
	$body = (array) $request->get_json_params();
	$file = json_decode( is_string( $body['key'] ?? null ) ? $body['key'] : '', true );
	if ( ! is_array( $file ) || empty( $file['client_email'] ) || empty( $file['private_key'] ) || ! is_email( $file['client_email'] ) || false === strpos( (string) $file['private_key'], 'PRIVATE KEY' ) ) {
		return ad_seo_google_error( __( 'Non è il file giusto: serve la chiave JSON di un account di servizio.', 'ad-bricks-addons' ) );
	}
	$key  = array(
		'client_email' => sanitize_email( $file['client_email'] ),
		'private_key'  => (string) $file['private_key'],
	);
	$done = ad_seo_google_refresh( $key );
	if ( is_wp_error( $done ) ) {
		return $done;
	}
	update_option( AD_SEO_GOOGLE_KEY, $key, false );
	return ad_seo_google_state();
}

function ad_seo_rest_google_disconnect() {
	delete_option( AD_SEO_GOOGLE_KEY );
	delete_option( AD_SEO_GOOGLE_DATA );
	delete_transient( 'ad_seo_google_token' );
	return ad_seo_google_state();
}
