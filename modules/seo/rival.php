<?php
/**
 * Lettura delle pagine pubbliche di un competitor, una alla volta e solo quando si preme il pulsante.
 * Rispetta robots.txt. Si salvano titoli e frasi ricavate, mai i testi.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const AD_SEO_RIVALS    = 'ad_seo_rivals';
const AD_SEO_RIVAL_BOT = 'WordPress-SEO-Compare';

function ad_seo_rival_error( $text ) {
	return new WP_Error( 'ad_rival', $text, array( 'status' => 400 ) );
}

function ad_seo_rival_get( $url, $size = 1500000 ) {
	return wp_safe_remote_get(
		$url,
		array(
			'timeout'             => 12,
			'redirection'         => 4,
			'limit_response_size' => $size,
			'user-agent'          => 'Mozilla/5.0 (compatible; ' . AD_SEO_RIVAL_BOT . '/1.0)',
			'headers'             => array( 'Accept-Language' => 'it,en;q=0.5' ),
		)
	);
}

/** Dominio senza www, per confrontare gli indirizzi. */
function ad_seo_rival_host( $url ) {
	return preg_replace( '/^www\./', '', strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) ) );
}

/**
 * Regole di robots.txt valide per noi: quelle del nostro nome, altrimenti quelle per tutti.
 *
 * @return array rules (lista di [permesso, percorso]), delay, sitemaps.
 */
function ad_seo_robots_parse( $text ) {
	$groups   = array();
	$sitemaps = array();
	$agents   = array();
	$fresh    = true;
	foreach ( preg_split( '/\R/', (string) $text ) as $line ) {
		$line = trim( preg_replace( '/#.*/', '', $line ) );
		if ( ! preg_match( '/^([a-z-]+)\s*:\s*(.*)$/i', $line, $m ) ) {
			continue;
		}
		$name  = strtolower( $m[1] );
		$value = trim( $m[2] );
		if ( 'sitemap' === $name ) {
			$sitemaps[] = $value;
		} elseif ( 'user-agent' === $name ) {
			if ( ! $fresh ) {
				$agents = array();
				$fresh  = true;
			}
			$agents[] = strtolower( $value );
		} elseif ( in_array( $name, array( 'allow', 'disallow', 'crawl-delay' ), true ) ) {
			$fresh = false;
			foreach ( $agents as $agent ) {
				$groups[ $agent ] = $groups[ $agent ] ?? array( 'rules' => array(), 'delay' => 0 );
				if ( 'crawl-delay' === $name ) {
					$groups[ $agent ]['delay'] = (float) $value;
				} elseif ( '' !== $value ) {
					$groups[ $agent ]['rules'][] = array( 'allow' === $name, $value );
				}
			}
		}
	}
	$own = $groups[ strtolower( AD_SEO_RIVAL_BOT ) ] ?? $groups['*'] ?? array( 'rules' => array(), 'delay' => 0 );
	return $own + array( 'sitemaps' => $sitemaps );
}

/** Vince la regola più lunga; a parità, quella che permette. */
function ad_seo_robots_allowed( $rules, $url ) {
	$path  = (string) wp_parse_url( $url, PHP_URL_PATH );
	$query = (string) wp_parse_url( $url, PHP_URL_QUERY );
	$path  = ( $path ? $path : '/' ) . ( $query ? '?' . $query : '' );
	$best  = array( true, -1 );
	foreach ( $rules as $rule ) {
		$pattern = '#^' . str_replace( array( '\*', '\$' ), array( '.*', '$' ), preg_quote( $rule[1], '#' ) ) . '#';
		$length  = strlen( $rule[1] );
		if ( preg_match( $pattern, $path ) && ( $length > $best[1] || ( $length === $best[1] && $rule[0] ) ) ) {
			$best = array( (bool) $rule[0], $length );
		}
	}
	return $best[0];
}

/** Indirizzi dalla sitemap, seguendo al massimo 8 file. */
function ad_seo_rival_sitemap( $queue, $host, $limit ) {
	$found = array();
	$seen  = 0;
	while ( $queue && $seen < 8 && count( $found ) < $limit * 3 ) {
		$url = array_shift( $queue );
		if ( ad_seo_rival_host( $url ) !== $host ) {
			continue;
		}
		++$seen;
		$response = ad_seo_rival_get( $url, 3000000 );
		if ( 200 !== wp_remote_retrieve_response_code( $response ) ) {
			continue;
		}
		$xml = wp_remote_retrieve_body( $response );
		if ( "\x1f\x8b" === substr( $xml, 0, 2 ) ) {
			$xml = (string) @gzdecode( $xml, 10000000 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- un file rotto vale come vuoto.
		}
		// Lettura per testo: niente parser XML su file di altri.
		preg_match_all( '#<loc>\s*(?:<!\[CDATA\[)?\s*(.*?)\s*(?:\]\]>)?\s*</loc>#is', $xml, $m );
		$list = array_map(
			function ( $loc ) {
				return html_entity_decode( $loc, ENT_QUOTES, 'UTF-8' );
			},
			$m[1]
		);
		if ( false !== stripos( $xml, '<sitemapindex' ) ) {
			// Prima pagine e articoli; tag, autori e immagini non servono al confronto.
			$list = array_filter(
				$list,
				function ( $loc ) {
					return ! preg_match( '/(author|users|tag|image|video|attachment|template)/i', wp_basename( $loc ) );
				}
			);
			usort(
				$list,
				function ( $a, $b ) {
					return (int) preg_match( '/page/i', wp_basename( $b ) ) - (int) preg_match( '/page/i', wp_basename( $a ) );
				}
			);
			$queue = array_merge( $list, $queue );
		} else {
			$found = array_merge( $found, $list );
		}
	}
	return $found;
}

/** Primo passo: robots.txt, sitemap e lista delle pagine da leggere. */
function ad_seo_rest_rival_start( $request ) {
	$body  = (array) $request->get_json_params();
	$input = trim( is_string( $body['domain'] ?? null ) ? $body['domain'] : '' );
	$url   = esc_url_raw( preg_match( '#^https?://#i', $input ) ? $input : 'https://' . $input, array( 'http', 'https' ) );
	$host  = ad_seo_rival_host( $url );
	if ( ! $host || false === strpos( $host, '.' ) ) {
		return ad_seo_rival_error( __( 'Scrivi il dominio del competitor, per esempio nomesito.it.', 'ad-bricks-addons' ) );
	}
	if ( ad_seo_rival_host( home_url() ) === $host ) {
		return ad_seo_rival_error( __( 'Questo è il tuo sito: scrivi il dominio di un competitor.', 'ad-bricks-addons' ) );
	}
	$limit = max( 10, min( 200, (int) ( $body['limit'] ?? 60 ) ) );
	$home  = ad_seo_rival_get( wp_parse_url( $url, PHP_URL_SCHEME ) . '://' . wp_parse_url( $url, PHP_URL_HOST ) . '/' );
	if ( is_wp_error( $home ) || wp_remote_retrieve_response_code( $home ) >= 400 ) {
		return ad_seo_rival_error( __( 'Il sito non risponde, oppure rifiuta le letture automatiche.', 'ad-bricks-addons' ) );
	}
	// L'indirizzo vero, dopo i redirect (con o senza www).
	$final = isset( $home['http_response'] ) ? $home['http_response']->get_response_object()->url : $url;
	if ( ad_seo_rival_host( $final ) !== $host ) {
		/* translators: %s: dominio */
		return ad_seo_rival_error( sprintf( __( 'Questo dominio porta a %s: usa quello.', 'ad-bricks-addons' ), ad_seo_rival_host( $final ) ) );
	}
	$root   = wp_parse_url( $final, PHP_URL_SCHEME ) . '://' . wp_parse_url( $final, PHP_URL_HOST );
	$robots = ad_seo_rival_get( $root . '/robots.txt', 200000 );
	$rules  = ad_seo_robots_parse( 200 === wp_remote_retrieve_response_code( $robots ) ? wp_remote_retrieve_body( $robots ) : '' );
	if ( ! ad_seo_robots_allowed( $rules['rules'], $root . '/' ) ) {
		return ad_seo_rival_error( __( 'Il file robots.txt di questo sito vieta le letture automatiche, quindi mi fermo.', 'ad-bricks-addons' ) );
	}
	$urls = ad_seo_rival_sitemap( $rules['sitemaps'] ? $rules['sitemaps'] : array( $root . '/sitemap.xml', $root . '/sitemap_index.xml', $root . '/wp-sitemap.xml' ), $host, $limit );
	$from = $urls ? 'sitemap' : 'home';
	if ( ! $urls && preg_match_all( '/<a\s[^>]*href=(["\'])(.*?)\1/is', wp_remote_retrieve_body( $home ), $m ) ) {
		foreach ( $m[2] as $href ) {
			$urls[] = WP_Http::make_absolute_url( html_entity_decode( $href, ENT_QUOTES, 'UTF-8' ), $root . '/' );
		}
	}
	array_unshift( $urls, $root . '/' );
	$list = array();
	foreach ( $urls as $link ) {
		$link = strtok( esc_url_raw( (string) $link, array( 'http', 'https' ) ), '#' );
		if ( ! $link || ad_seo_rival_host( $link ) !== $host || preg_match( '#\.(jpe?g|png|gif|webp|svg|pdf|zip|mp4|xml|css|js)$|/(tag|author|feed|cart|checkout|carrello|cassa|login|wp-[a-z]+)(/|$)#i', (string) wp_parse_url( $link, PHP_URL_PATH ) ) || ! ad_seo_robots_allowed( $rules['rules'], $link ) ) {
			continue;
		}
		// Con e senza www, http o barra finale è la stessa pagina.
		$key          = preg_replace( '#^https?://(www\.)?#i', '', untrailingslashit( $link ) );
		$list[ $key ] = $list[ $key ] ?? $link;
	}
	// Le pagine vicine alla home prima: di solito sono servizi e categorie.
	uasort(
		$list,
		function ( $a, $b ) {
			return substr_count( untrailingslashit( $a ), '/' ) - substr_count( untrailingslashit( $b ), '/' );
		}
	);
	$total = count( $list );
	$list  = array_values( array_slice( $list, 0, $limit ) );
	set_transient( 'ad_seo_rival_' . get_current_user_id(), $list, HOUR_IN_SECONDS );
	return array(
		'domain' => $host,
		'urls'   => $list,
		'total'  => $total,
		'from'   => $from,
		'delay'  => max( 1, min( 30, $rules['delay'] ) ),
	);
}

/** Legge una pagina della lista e ne restituisce le parti utili. */
function ad_seo_rest_rival_page( $request ) {
	$body = (array) $request->get_json_params();
	$url  = is_string( $body['url'] ?? null ) ? $body['url'] : '';
	if ( ! in_array( $url, (array) get_transient( 'ad_seo_rival_' . get_current_user_id() ), true ) ) {
		return ad_seo_rival_error( __( 'La lettura è scaduta: ricomincia il confronto.', 'ad-bricks-addons' ) );
	}
	$response = ad_seo_rival_get( $url );
	$code     = (int) wp_remote_retrieve_response_code( $response );
	if ( 200 !== $code || false === stripos( (string) wp_remote_retrieve_header( $response, 'content-type' ), 'html' ) ) {
		return array(
			'url'  => $url,
			'skip' => $code ? $code : 1,
		);
	}
	// L'HTML va al browser, che lo legge senza eseguirlo e ne tiene solo titoli e frasi.
	return array(
		'url'  => $url,
		'html' => wp_check_invalid_utf8( wp_remote_retrieve_body( $response ), true ),
	);
}

function ad_seo_rivals() {
	$saved = get_option( AD_SEO_RIVALS, array() );
	return is_array( $saved ) ? $saved : array();
}

function ad_seo_rest_rivals() {
	return (object) array_map(
		function ( $rival ) {
			return array( 'date' => wp_date( 'j M Y', $rival['time'] ) ) + $rival;
		},
		ad_seo_rivals()
	);
}

/** Pagine ridotte a titolo, frasi brevi e pesi delle parole; solo quelle del dominio indicato. */
function ad_seo_rival_pages( $list, $host ) {
	$pages = array();
	foreach ( array_slice( is_array( $list ) ? $list : array(), 0, 200 ) as $page ) {
		$url = is_string( $page['url'] ?? null ) ? esc_url_raw( $page['url'], array( 'http', 'https' ) ) : '';
		if ( ! $url || ad_seo_rival_host( $url ) !== $host ) {
			continue;
		}
		$terms = array();
		foreach ( array_slice( is_array( $page['terms'] ?? null ) ? $page['terms'] : array(), 0, 40, true ) as $term => $weight ) {
			$terms[ mb_substr( sanitize_text_field( (string) $term ), 0, 40 ) ] = round( is_numeric( $weight ) ? (float) $weight : 0, 2 );
		}
		$phrases = array_filter( is_array( $page['phrases'] ?? null ) ? $page['phrases'] : array(), 'is_string' );
		$pages[] = array(
			'url'     => $url,
			'title'   => mb_substr( sanitize_text_field( is_string( $page['title'] ?? null ) ? $page['title'] : '' ), 0, 200 ),
			'phrases' => array_map(
				function ( $phrase ) {
					return mb_substr( sanitize_text_field( $phrase ), 0, 80 );
				},
				array_slice( array_values( $phrases ), 0, 4 )
			),
			'terms'   => (object) $terms,
		);
	}
	return $pages;
}

/** Salva il risultato, al massimo per 3 competitor. */
function ad_seo_rest_rival_save( $request ) {
	$body  = (array) $request->get_json_params();
	$host  = preg_replace( '/[^a-z0-9.\-]/', '', strtolower( is_string( $body['domain'] ?? null ) ? $body['domain'] : '' ) );
	$pages = ad_seo_rival_pages( $body['pages'] ?? null, $host );
	if ( ! $host || ! $pages ) {
		return ad_seo_rival_error( __( 'Non ho trovato pagine da confrontare.', 'ad-bricks-addons' ) );
	}
	$saved = ad_seo_rivals();
	unset( $saved[ $host ] );
	$saved[ $host ] = array(
		'time'  => time(),
		'total' => absint( $body['total'] ?? 0 ),
		'pages' => $pages,
		'own'   => ad_seo_rival_pages( $body['own'] ?? null, ad_seo_rival_host( home_url() ) ),
	);
	update_option( AD_SEO_RIVALS, array_slice( $saved, -3, null, true ), false );
	return ad_seo_rest_rivals();
}

function ad_seo_rest_rival_delete( $request ) {
	$saved = ad_seo_rivals();
	unset( $saved[ (string) $request['domain'] ] );
	update_option( AD_SEO_RIVALS, $saved, false );
	return ad_seo_rest_rivals();
}
