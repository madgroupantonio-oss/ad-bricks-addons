<?php
/**
 * Sito: mette gli indirizzi delle copie nella pagina già pronta, qualunque tema l'abbia scritta.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'template_redirect', 'ad_media_start', -1000 );

function ad_media_start() {
	if ( is_feed() || is_robots() || is_embed() || ad_addons_is_builder() || ad_addons_switched_off( 'media' ) || ! get_option( 'ad_media_stamp' ) ) {
		return;
	}
	ob_start( 'ad_media_page' );
}

function ad_media_page( $html ) {
	// Solo pagine HTML: le sitemap e i file prodotti da altri plugin restano com'erano.
	if ( ! preg_match( '/^\s*(<!--.*?-->\s*)*<(!doctype html|html)/is', substr( $html, 0, 2000 ) ) ) {
		return $html;
	}
	$steps = array( 'ad_media_css_links', 'ad_media_webp', 'ad_media_webm' );
	foreach ( $steps as $step ) {
		$new = $step( $html );
		// Con pagine enormi le espressioni regolari possono fallire: meglio la pagina originale.
		$html = is_string( $new ) && '' !== $new ? $new : $html;
	}
	return $html;
}

/** Espressione per gli indirizzi dei file caricati, anche dentro JSON (con \/). Gruppi: 1 dominio, 2 percorso, 3 estensione. */
function ad_media_pattern( $ext ) {
	static $path = null;
	if ( null === $path ) {
		$path = str_replace( '/', '\\\\?/', preg_quote( (string) wp_parse_url( wp_get_upload_dir()['baseurl'], PHP_URL_PATH ), '~' ) );
	}
	return '(?:((?:https?:)?\\\\?/\\\\?/[^/\\\\"\'\s<>()]+)|(?<![\w.-]))' . $path . '(\\\\?/[^"\'<>\s()?#,&]+?\.(' . $ext . '))(?=[\\\\"\'\s)?#,&<]|$)';
}

/** Percorso sul server di un indirizzo trovato nella pagina, o stringa vuota se non è un file di questo sito. */
function ad_media_file( $host, $path ) {
	static $hosts = null;
	if ( null === $hosts ) {
		$hosts = array_filter(
			array(
				wp_parse_url( home_url(), PHP_URL_HOST ),
				wp_parse_url( wp_get_upload_dir()['baseurl'], PHP_URL_HOST ),
			)
		);
		// Per i siti che servono i file da un altro dominio (CDN).
		$hosts = (array) apply_filters( 'ad_media_hosts', $hosts );
	}
	if ( $host && ! in_array( preg_replace( '~^.*/|:\d+$~', '', $host ), $hosts, true ) ) {
		return '';
	}
	$path = rawurldecode( str_replace( '\\', '', $path ) );
	return false === strpos( $path, '..' ) ? wp_get_upload_dir()['basedir'] . $path : '';
}

function ad_media_has( $file ) {
	static $known = array();
	if ( ! isset( $known[ $file ] ) ) {
		$known[ $file ] = is_file( $file );
	}
	return $known[ $file ];
}

/** Aggiunge .webp agli indirizzi di JPG e PNG che hanno la copia. */
function ad_media_webp( $html ) {
	// Restano gli originali per i social, i dati per Google, le icone del sito e i file da scaricare.
	$skip = '<meta\b[^>]*>|<script\b[^>]*ld\+json[^>]*>.*?</script>|<link\b[^>]*\brel=["\'][^"\']*icon[^>]*>|<a\b[^>]*\sdownload\b[^>]*>|<textarea\b.*?</textarea>';
	return preg_replace_callback(
		'~' . $skip . '|' . ad_media_pattern( 'jpe?g|png' ) . '~is',
		function ( $m ) {
			$file = isset( $m[2] ) ? ad_media_file( $m[1], $m[2] ) : '';
			return $file && ad_media_has( $file . '.webp' ) ? $m[0] . '.webp' : $m[0];
		},
		$html
	);
}

/* ---------- Fogli di stile ---------- */

/**
 * Gli sfondi di Bricks possono stare in file CSS a parte (uploads/bricks/css): se ne prepara una
 * versione con gli indirizzi delle copie. Il nome non cambia mai, così le pagine in cache la trovano.
 */
function ad_media_css_links( $html ) {
	return preg_replace_callback(
		'~<link\b[^>]*>~i',
		function ( $tag ) {
			if ( ! preg_match( '~\bstylesheet\b~i', $tag[0] ) || preg_match( '~\bintegrity=~i', $tag[0] ) ) {
				return $tag[0];
			}
			return preg_replace_callback(
				'~' . ad_media_pattern( 'css' ) . '(\?[^"\'\s>]*)?~i',
				function ( $m ) {
					$url = ad_media_css( ad_media_file( $m[1], $m[2] ), $m[2] );
					return $url ? $url : $m[0];
				},
				$tag[0]
			);
		},
		$html
	);
}

function ad_media_css( $file, $path ) {
	if ( ! $file || ! is_file( $file ) || filesize( $file ) > 3 * MB_IN_BYTES ) {
		return '';
	}
	$uploads = wp_get_upload_dir();
	$name    = '/ad-media/css/' . sanitize_file_name( wp_basename( $file, '.css' ) ) . '-' . substr( md5( $path ), 0, 8 ) . '.css';
	$copy    = $uploads['basedir'] . $name;
	$since   = max( filemtime( $file ), (int) get_option( 'ad_media_stamp', 0 ) );
	if ( ! is_file( $copy ) || filemtime( $copy ) <= $since ) {
		$css = (string) file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		// La copia sta in un'altra cartella: gli indirizzi relativi diventano completi.
		$dir  = $uploads['baseurl'] . str_replace( '\\', '', dirname( $path ) ) . '/';
		$full = preg_replace_callback(
			'~(url\(\s*["\']?|@import\s+["\'])(?!url\(|["\'/#\s]|[a-z][a-z0-9+.-]*:)((?:\.\.?/)*)~i',
			function ( $m ) use ( $dir ) {
				for ( $up = substr_count( $m[2], '../' ); $up > 0; $up-- ) {
					$dir = trailingslashit( dirname( $dir ) );
				}
				return $m[1] . $dir;
			},
			$css
		);
		$new  = is_string( $full ) ? ad_media_webp( $full ) : null;
		// Un file vuoto vuol dire "niente da cambiare": al prossimo giro non si rilegge.
		$new = is_string( $new ) && $new !== $full ? $new : '';
		if ( ! wp_mkdir_p( dirname( $copy ) ) || ! wp_is_writable( dirname( $copy ) ) ) {
			return '';
		}
		$temp = $copy . '.' . wp_rand() . '.tmp';
		file_put_contents( $temp, $new ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		rename( $temp, $copy ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		clearstatcache( true, $copy );
	}
	return filesize( $copy ) ? $uploads['baseurl'] . $name . '?ver=' . filemtime( $copy ) : '';
}

/* ---------- Video ---------- */

/**
 * Nei tag video il WebM va per primo e l'originale resta come riserva per chi non lo legge.
 * Gli indirizzi scritti altrove (sfondi video di Bricks, slider) li cambia uno script, solo
 * nei browser che leggono il WebM.
 */
function ad_media_webm( $html ) {
	$pattern = ad_media_pattern( 'mp4|m4v|mov' );
	if ( ! preg_match_all( '~' . $pattern . '~i', $html, $all, PREG_SET_ORDER ) ) {
		return $html;
	}
	$found = array();
	foreach ( $all as $m ) {
		$file = ad_media_file( $m[1], $m[2] );
		if ( $file && ad_media_has( $file . '.webm' ) ) {
			$found[ str_replace( '\\', '', $m[0] ) ] = true;
		}
	}
	if ( ! $found ) {
		return $html;
	}

	$src  = '~\ssrc=(["\'])(' . $pattern . ')([^"\']*)\1~i';
	$html = preg_replace_callback(
		'~<video\b[^>]*>.*?</video>~is',
		function ( $video ) use ( $src, $found ) {
			$block = preg_replace_callback(
				'~<source\b[^>]*>~i',
				function ( $tag ) use ( $src, $found ) {
					if ( ! preg_match( $src, $tag[0], $m ) || ! isset( $found[ $m[2] ] ) ) {
						return $tag[0];
					}
					$webm = preg_replace( '~\stype=(["\'])[^"\']*\1~i', '', $tag[0] );
					return str_replace( $m[0], ' src="' . $m[2] . '.webm' . $m[6] . '" type="video/webm"', $webm ) . $tag[0];
				},
				$video[0]
			);
			// <video src="..."> non ammette riserve: l'indirizzo passa in due <source>.
			return preg_replace_callback(
				'~^<video\b[^>]*>~i',
				function ( $tag ) use ( $src, $found ) {
					if ( ! preg_match( $src, $tag[0], $m ) || ! isset( $found[ $m[2] ] ) ) {
						return $tag[0];
					}
					return str_replace( $m[0], '', $tag[0] ) . '<source src="' . $m[2] . '.webm' . $m[6] . '" type="video/webm"><source src="' . $m[2] . $m[6] . '">';
				},
				$block
			);
		},
		$html
	);
	if ( ! is_string( $html ) ) {
		return null;
	}

	$code   = <<<'JS'
(function(u){
if(!document.createElement('video').canPlayType('video/webm; codecs="vp9,opus"'))return;
var r=new RegExp('('+u.map(function(x){return x.replace(/[.*+?^${}()|[\]\\]/g,'\\$&').replace(/\//g,'\\\\?/')}).join('|')+')(?!\\.webm)','g');
document.querySelectorAll('body *').forEach(function(e){Array.prototype.forEach.call(e.attributes,function(a){
if(a.name.indexOf('data-')===0&&/\.(mp4|m4v|mov)/i.test(a.value))a.value=a.value.replace(r,'$1.webm')})})})
JS;
	$script = '<script>' . $code . '(' . wp_json_encode( array_keys( $found ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES ) . ');</script>';
	$end    = strripos( $html, '</body>' );
	return false === $end ? $html : substr( $html, 0, $end ) . $script . substr( $html, $end );
}
