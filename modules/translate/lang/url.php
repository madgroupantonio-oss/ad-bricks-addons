<?php
/**
 * Lingua nell'indirizzo: cartella (/en/), dominio diverso, oppure ?lang=en senza permalink.
 *
 * La cartella si toglie prima che WordPress legga l'indirizzo e si rimette nei link: così non servono
 * regole di riscrittura, e a modulo spento non resta nulla da pulire.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Indirizzo del sito senza lingua, senza barra finale. */
function ad_lang_root() {
	static $root = null;
	if ( null === $root ) {
		$busy                     = $GLOBALS['ad_lang_raw'] ?? false;
		$GLOBALS['ad_lang_raw'] = true;
		$root                     = untrailingslashit( set_url_scheme( (string) get_option( 'home' ), is_ssl() ? 'https' : null ) );
		$GLOBALS['ad_lang_raw'] = $busy;
	}
	return $root;
}

function ad_lang_mode() {
	$mode = ad_lang_option( 'mode' );
	return 'dir' === $mode && ! get_option( 'permalink_structure' ) ? 'plain' : $mode;
}

/** Vero se la lingua compare nell'indirizzo. */
function ad_lang_marked( $lang ) {
	return ad_lang_default() !== $lang || ! ad_lang_option( 'hide_default' );
}

/** Cartella di una lingua, per esempio "en", o vuoto. */
function ad_lang_dir( $lang ) {
	return 'dir' === ad_lang_mode() && ad_lang_marked( $lang ) ? ad_lang_option( 'base' ) . $lang : '';
}

/** Radice del sito in una lingua, senza barra finale. */
function ad_lang_site( $lang ) {
	$domains = ad_lang_option( 'domains' );
	return 'domain' === ad_lang_mode() && ad_lang_default() !== $lang && ! empty( $domains[ $lang ] ) ? untrailingslashit( $domains[ $lang ] ) : ad_lang_root();
}

function ad_lang_home( $lang ) {
	if ( 'polylang' === ad_lang_engine() ) {
		return pll_home_url( $lang );
	}
	$dir = ad_lang_dir( $lang );
	$url = ad_lang_site( $lang ) . '/' . ( $dir ? user_trailingslashit( $dir ) : '' );
	return 'plain' === ad_lang_mode() && ad_lang_marked( $lang ) ? add_query_arg( 'lang', $lang, $url ) : $url;
}

/** Divide un indirizzo del sito in lingua e percorso. Null se non è del sito. */
function ad_lang_split( $url ) {
	$roots = array( ad_lang_default() => ad_lang_root() );
	if ( 'domain' === ad_lang_mode() ) {
		foreach ( array_keys( ad_lang_list() ) as $lang ) {
			$roots[ $lang ] = ad_lang_site( $lang );
		}
	}
	$bare = preg_replace( '#^(https?:)?//#i', '', $url );
	foreach ( $roots as $lang => $root ) {
		$root = preg_replace( '#^https?://#i', '', $root );
		if ( 0 === strcasecmp( substr( $bare, 0, strlen( $root ) ), $root ) && preg_match( '#^([/?\#]|$)#', substr( $bare, strlen( $root ) ) ) ) {
			$path = substr( $bare, strlen( $root ) );
			if ( 'dir' === ad_lang_mode() && preg_match( '#^/(?:index\.php/)?' . preg_quote( ad_lang_option( 'base' ), '#' ) . '([a-z][a-z0-9_-]+)(?=[/?\#]|$)#', $path, $m ) && isset( ad_lang_list()[ $m[1] ] ) ) {
				$rest = substr( $path, strlen( $m[0] ) );
				return array( $m[1], '' === $rest || '/' !== $rest[0] ? '/' . $rest : $rest, true );
			}
			if ( 'plain' === ad_lang_mode() && preg_match( '/[?&]lang=([a-z0-9_-]+)/', $path, $m ) && isset( ad_lang_list()[ $m[1] ] ) ) {
				return array( $m[1], remove_query_arg( 'lang', $path ), true );
			}
			return array( $lang, $path, false );
		}
	}
	return null;
}

/** Lo stesso indirizzo in un'altra lingua. Cambia solo la lingua, non la pagina. */
function ad_lang_url( $url, $lang ) {
	if ( ! is_string( $url ) || ! isset( ad_lang_list()[ $lang ] ) ) {
		return $url;
	}
	$parts = ad_lang_split( $url );
	if ( ! $parts || preg_match( '#^/(wp-admin|wp-content|wp-includes|wp-json|wp-login\.php)(/|$|\?)#', $parts[1] ) ) {
		return $url;
	}
	$path = '' === $parts[1] ? '' : ( '/' === $parts[1][0] ? $parts[1] : '/' . $parts[1] );
	$dir  = ad_lang_dir( $lang );
	if ( $dir && preg_match( '#^/?($|[?\#])#', $path ) ) {
		// La home di una lingua segue la barra finale dei permalink.
		$path = substr( user_trailingslashit( '/' . $dir ), strlen( '/' . $dir ) ) . ltrim( $path, '/' );
	}
	$new = ad_lang_site( $lang ) . ( $dir ? '/' . $dir : '' ) . $path;
	return 'plain' === ad_lang_mode() && ad_lang_marked( $lang ) ? add_query_arg( 'lang', $lang, $new ) : $new;
}

/* ---------- Lingua della visita ---------- */

function ad_lang_here() {
	$host = preg_replace( '/[^A-Za-z0-9.:\[\]-]/', '', wp_unslash( $_SERVER['HTTP_HOST'] ?? '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	return ( is_ssl() ? 'https://' : 'http://' ) . $host . wp_unslash( $_SERVER['REQUEST_URI'] ?? '/' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
}

function ad_lang_detect() {
	global $pagenow;
	if ( wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) || 'wp-login.php' === $pagenow || ( is_admin() && ! wp_doing_ajax() ) ) {
		return '';
	}
	$list = ad_lang_list();
	$sent = isset( $_REQUEST['lang'] ) && is_string( $_REQUEST['lang'] ) ? sanitize_key( $_REQUEST['lang'] ) : ''; // phpcs:ignore WordPress.Security
	$url  = ad_lang_here();
	$rest = isset( $_GET['rest_route'] ) || false !== strpos( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' . rest_get_url_prefix() . '/' ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( $rest || wp_doing_ajax() ) {
		// Filtri, "carica altri" e moduli: la lingua è quella della pagina da cui partono.
		$from = (string) wp_get_raw_referer();
		if ( isset( $list[ $sent ] ) && false === strpos( $from, '/wp-admin/' ) ) {
			return $sent;
		}
		$parts = $from && ! preg_match( '#/wp-(admin/|login\.php)#', $from ) ? ad_lang_split( $from ) : null;
		return $parts ? $parts[0] : '';
	}
	// Bozze e anteprime si aprono con ?p=12: la lingua è quella del contenuto.
	$id = absint( $_GET['p'] ?? $_GET['page_id'] ?? $_GET['preview_id'] ?? 0 ); // phpcs:ignore WordPress.Security
	if ( $id ) {
		$GLOBALS['ad_lang_ask'] = $id;
	}
	$parts = ad_lang_split( $url );
	return $parts ? $parts[0] : ad_lang_default();
}

$GLOBALS['ad_lang_now'] = ad_lang_detect();

add_action(
	'init',
	function () {
		// Le tassonomie esistono solo da qui.
		$id = $GLOBALS['ad_lang_ask'] ?? 0;
		$is = $id ? ad_lang_of( $id ) : '';
		if ( $is ) {
			$GLOBALS['ad_lang_now'] = $is;
		}
	},
	1
);

/** Vero nelle pagine del sito, non in amministrazione. */
function ad_lang_front() {
	return '' !== ad_lang_current() && ! is_admin();
}

add_filter(
	'locale',
	function ( $locale ) {
		return ad_lang_front() ? ad_lang_list()[ ad_lang_current() ]['locale'] : $locale;
	}
);

/* ---------- Dall'indirizzo a WordPress ---------- */

add_filter(
	'do_parse_request',
	function ( $go ) {
		$parts = 'dir' === ad_lang_mode() ? ad_lang_split( ad_lang_here() ) : null;
		if ( $go && $parts && $parts[2] ) {
			$GLOBALS['ad_lang_uri'] = array( $_SERVER['REQUEST_URI'], $_SERVER['PATH_INFO'] ?? null ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			$_SERVER['REQUEST_URI'] = wp_parse_url( ad_lang_root(), PHP_URL_PATH ) . $parts[1];
			// Alcuni server ripetono il percorso anche qui, e WordPress lo preferisce.
			if ( ! empty( $_SERVER['PATH_INFO'] ) ) {
				$_SERVER['PATH_INFO'] = strtok( $parts[1], '?' );
			}
		}
		return $go;
	},
	PHP_INT_MAX
);

add_action(
	'parse_request',
	function () {
		if ( isset( $GLOBALS['ad_lang_uri'] ) ) {
			$_SERVER['REQUEST_URI'] = $GLOBALS['ad_lang_uri'][0];
			if ( null !== $GLOBALS['ad_lang_uri'][1] ) {
				$_SERVER['PATH_INFO'] = $GLOBALS['ad_lang_uri'][1];
			}
			unset( $GLOBALS['ad_lang_uri'] );
		}
	},
	-1
);

add_filter(
	'url_to_postid',
	function ( $url ) {
		$parts = ad_lang_split( $url );
		// La home nella lingua giusta la risolve WordPress solo per la principale.
		if ( $parts && ad_lang_marked( $parts[0] ) && '' === trim( strtok( $parts[1] . '?', '?#' ), '/' ) && 'page' === get_option( 'show_on_front' ) ) {
			$id = ad_lang_get( ad_lang_raw_option( 'page_on_front' ), $parts[0] );
			return $id ? ad_lang_root() . '/?page_id=' . $id : $url;
		}
		return $parts ? untrailingslashit( home_url( '/' ) ) . $parts[1] : $url;
	}
);

/** In modalità dominio tutto il sito risponde dal dominio della lingua, file compresi. */
if ( 'domain' === ad_lang_option( 'mode' ) && ! is_admin() ) {
	add_filter(
		'option_home',
		function ( $home ) {
			return empty( $GLOBALS['ad_lang_raw'] ) && ad_lang_current() ? ad_lang_site( ad_lang_current() ) : $home;
		},
		20
	);
	foreach ( array( 'plugins_url', 'content_url', 'includes_url', 'theme_root_uri', 'stylesheet_uri', 'script_loader_src', 'style_loader_src' ) as $hook ) {
		add_filter( $hook, 'ad_lang_same_host' );
	}
	add_filter(
		'upload_dir',
		function ( $dir ) {
			$dir['url']     = ad_lang_same_host( $dir['url'] );
			$dir['baseurl'] = ad_lang_same_host( $dir['baseurl'] );
			return $dir;
		}
	);
}

function ad_lang_same_host( $url ) {
	$from = preg_replace( '#^(https?://[^/]+).*#', '$1', ad_lang_root() );
	$to   = ad_lang_current() ? preg_replace( '#^(https?://[^/]+).*#', '$1', ad_lang_site( ad_lang_current() ) ) : $from;
	return is_string( $url ) && 0 === strpos( $url, $from . '/' ) ? $to . substr( $url, strlen( $from ) ) : $url;
}

/* ---------- Link ---------- */

/** Valore di un'opzione senza passare dalla lingua. */
function ad_lang_raw_option( $key ) {
	$before                 = $GLOBALS['ad_lang_raw'] ?? false;
	$GLOBALS['ad_lang_raw'] = true;
	$value                  = get_option( $key );
	$GLOBALS['ad_lang_raw'] = $before;
	return $value;
}

function ad_lang_post_link( $link, $post ) {
	$post = get_post( $post );
	if ( ! $post || ! ad_lang_on() || ! ad_lang_is_type( $post->post_type ) ) {
		return $link;
	}
	$lang = ad_lang_of( $post->ID );
	$lang = $lang ? $lang : ad_lang_default();
	if ( 'page' === $post->post_type && 'page' === get_option( 'show_on_front' ) ) {
		$front = (int) ad_lang_raw_option( 'page_on_front' );
		if ( $front && in_array( $post->ID, ad_lang_links( $front ) + array( 'x' => $front ), true ) && 'publish' === $post->post_status ) {
			return ad_lang_home( $lang );
		}
		// La home della lingua della visita non è la home di tutte.
		if ( untrailingslashit( $link ) === untrailingslashit( home_url() ) && 'publish' === $post->post_status ) {
			return ad_lang_home( $lang );
		}
	}
	return ad_lang_url( $link, $lang );
}
add_filter( 'post_link', 'ad_lang_post_link', 20, 2 );
add_filter( 'page_link', 'ad_lang_post_link', 20, 2 );
add_filter( 'post_type_link', 'ad_lang_post_link', 20, 2 );

add_filter(
	'term_link',
	function ( $link, $term, $tax ) {
		if ( ! ad_lang_on() || ! ad_lang_is_tax( $tax ) ) {
			return $link;
		}
		$lang = ad_lang_of( $term->term_id, 'term' );
		return ad_lang_url( $link, $lang ? $lang : ad_lang_default() );
	},
	20,
	3
);

/** Archivi, ricerca e feed: restano nella lingua della visita. */
function ad_lang_here_link( $link ) {
	return ad_lang_front() ? ad_lang_url( $link, ad_lang_current() ) : $link;
}
foreach ( array( 'post_type_archive_link', 'post_type_archive_feed_link', 'year_link', 'month_link', 'day_link', 'author_link', 'author_feed_link', 'feed_link', 'search_link', 'search_feed_link' ) as $hook ) {
	add_filter( $hook, 'ad_lang_here_link', 20 );
}

/** Il link alla home del sito porta alla home della lingua, dal momento in cui si disegna la pagina. */
add_filter(
	'home_url',
	function ( $url, $path, $scheme ) {
		if ( ! ad_lang_front() || 'rest' === $scheme || 'relative' === $scheme || ! did_action( 'template_redirect' ) || ! empty( $GLOBALS['ad_lang_raw'] ) || ! preg_match( '#^/?(\?.*)?$#s', (string) $path ) ) {
			return $url;
		}
		$new = ad_lang_url( $url, ad_lang_current() );
		return '' === (string) $path ? untrailingslashit( $new ) : $new;
	},
	20,
	3
);

/** Home e pagina degli articoli della lingua. */
function ad_lang_front_page( $id ) {
	if ( ! $id || ! empty( $GLOBALS['ad_lang_raw'] ) || ! ad_lang_front() || ! taxonomy_exists( 'language' ) || ad_lang_default() === ad_lang_current() ) {
		return $id;
	}
	$to = ad_lang_live( $id, ad_lang_current() );
	return $to ? $to->ID : $id;
}
add_filter( 'option_page_on_front', 'ad_lang_front_page' );
add_filter( 'option_page_for_posts', 'ad_lang_front_page' );

/* ---------- Redirect ---------- */

/** Lingua del contenuto che si sta guardando, vuota se vale per tutte. */
function ad_lang_viewed() {
	if ( is_singular() || ( is_home() && ! is_front_page() ) ) {
		$id = get_queried_object_id();
		return $id && ad_lang_is_type( (string) get_post_type( $id ) ) ? ad_lang_of( $id ) : '';
	}
	$term = is_category() || is_tag() || is_tax() ? get_queried_object() : null;
	return $term instanceof WP_Term && ad_lang_is_tax( $term->taxonomy ) ? ad_lang_of( $term->term_id, 'term' ) : '';
}

add_action(
	'template_redirect',
	function () {
		if ( is_admin() || is_preview() || is_customize_preview() || is_robots() || is_trackback() || is_favicon() || get_query_var( 'sitemap' ) || get_query_var( 'sitemap-stylesheet' ) || isset( $_GET['p'] ) || isset( $_GET['page_id'] ) || ! in_array( $_SERVER['REQUEST_METHOD'] ?? 'GET', array( 'GET', 'HEAD' ), true ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$url   = ad_lang_here();
		$parts = ad_lang_split( $url );
		if ( ! $parts || preg_match( '#^/[^/?]+\.(txt|xml|xsl|php)$#', strtok( $parts[1], '?' ) ) ) {
			return;
		}
		ad_lang_browser( $parts );
		$want = ad_lang_viewed();
		$want = $want ? $want : ad_lang_current();
		// Il prefisso cambia solo se la lingua è diversa o se manca: le altre correzioni le fa WordPress.
		if ( $want === $parts[0] && ( 'domain' === ad_lang_mode() || $parts[2] === ad_lang_marked( $want ) ) ) {
			return;
		}
		if ( is_404() && $want === ad_lang_default() && ! $parts[2] ) {
			return;
		}
		$to = ad_lang_url( $url, $want );
		if ( $to !== $url ) {
			wp_safe_redirect( $to, 301, 'SupermegaYeah toolkit' );
			exit;
		}
	},
	4
);

add_filter(
	'allowed_redirect_hosts',
	function ( $hosts ) {
		foreach ( 'domain' === ad_lang_option( 'mode' ) ? ad_lang_option( 'domains' ) + array( '' => ad_lang_root() ) : array() as $url ) {
			$hosts[] = (string) wp_parse_url( $url, PHP_URL_HOST );
		}
		return $hosts;
	}
);

/** Prima visita alla home: si va nella lingua del browser, una volta sola. */
function ad_lang_browser( $parts ) {
	if ( ! ad_lang_option( 'browser' ) || headers_sent() ) {
		return;
	}
	$seen = isset( $_COOKIE['ad_lang'] );
	$home = '' === trim( strtok( $parts[1] . '?', '?' ), '/' );
	if ( $home ) {
		header( 'Vary: Accept-Language, Cookie', false );
	}
	$from = (string) wp_get_raw_referer();
	$best = $home && ! $parts[2] && ! $seen && ! ( $from && ad_lang_split( $from ) ) ? ad_lang_preferred( wp_unslash( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '' ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$lang = $best ? $best : $parts[0];
	if ( ! $seen || $_COOKIE['ad_lang'] !== $lang ) {
		setcookie(
			'ad_lang',
			$lang,
			array(
				'expires'  => time() + YEAR_IN_SECONDS,
				'path'     => COOKIEPATH ? COOKIEPATH : '/',
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);
	}
	if ( $best && $best !== $parts[0] ) {
		nocache_headers();
		wp_safe_redirect( ad_lang_url( ad_lang_here(), $best ), 302, 'SupermegaYeah toolkit' );
		exit;
	}
}

/** Prima lingua del sito tra quelle chieste dal browser. */
function ad_lang_preferred( $header ) {
	$wanted = array();
	foreach ( explode( ',', strtolower( $header ) ) as $i => $part ) {
		if ( preg_match( '/^\s*([a-z]{2,3}(?:-[a-z0-9]+)*)\s*(?:;\s*q=([0-9.]+))?/', $part, $m ) ) {
			$wanted[ $m[1] ] = ( isset( $m[2] ) ? (float) $m[2] : 1 ) - $i / 1000;
		}
	}
	arsort( $wanted );
	foreach ( array_keys( array_filter( $wanted, fn( $q ) => $q > 0 ) ) as $code ) {
		foreach ( array( true, false ) as $exact ) {
			foreach ( ad_lang_list() as $slug => $lang ) {
				$tag = strtolower( str_replace( '_', '-', $lang['locale'] ) );
				if ( $exact ? $tag === $code || $slug === $code : strtok( $tag, '-' ) === strtok( $code, '-' ) ) {
					return $slug;
				}
			}
		}
	}
	return '';
}
