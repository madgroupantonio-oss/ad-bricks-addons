<?php
/**
 * Eventi di rete: dove si apre un evento condiviso, e quale indirizzo vedono i motori di ricerca.
 *
 * L'indirizzo d'origine esce da ad_net_home_url(), che è vuoto nel sito d'origine:
 * lì non si rimanda mai a nessuno, quindi un giro tra due siti non può nascere.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Vero se gli eventi condivisi si aprono sul sito che li ha creati. Lo decide il sito principale. */
function ad_net_open_origin() {
	static $origin = null;
	if ( null === $origin ) {
		$options = ad_net_on() ? (array) get_blog_option( get_main_site_id(), 'ad_addons_options', array() ) : array();
		$origin  = 'origin' === ( $options['network_open'] ?? '' );
	}
	return $origin;
}

// Tutto quello che chiede l'indirizzo di un evento passa da qui: elenchi, calendario, tag e cicli di Bricks, email.
add_filter(
	'post_type_link',
	function ( $url, $post, $leavename = false, $sample = false ) {
		if ( 'ad_event' !== $post->post_type || $leavename || $sample || ! ad_net_open_origin() ) {
			return $url;
		}
		$home = ad_net_home_url( $post->ID );
		return $home ? $home : $url;
	},
	10,
	4
);

/** Indirizzo a cui rimandare la pagina aperta, vuoto se deve restare qui. */
function ad_net_redirect_url() {
	// phpcs:disable WordPress.Security.NonceVerification -- solo lettura.
	$method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_key( $_SERVER['REQUEST_METHOD'] ) : 'get';
	if ( ! ad_net_open_origin() || ! in_array( $method, array( 'get', 'head' ), true ) || ! is_singular( 'ad_event' ) || is_preview() || is_customize_preview() || is_feed() || is_embed() || ad_addons_is_builder() ) {
		return '';
	}
	$home = ad_net_home_url( get_queried_object_id() );
	if ( ! $home ) {
		return '';
	}
	// La data scelta e i parametri delle campagne restano; quelli con cui WordPress trova la pagina no.
	$args = array();
	foreach ( array_diff_key( wp_unslash( $_GET ), array_flip( array( 'ad_event', 'post_type', 'p', 'name', 'page' ) ) ) as $key => $value ) {
		if ( is_string( $value ) ) {
			$args[ rawurlencode( $key ) ] = rawurlencode( $value );
		}
	}
	// phpcs:enable
	return $args ? add_query_arg( $args, $home ) : $home;
}

// Prima di redirect_canonical(), così il passaggio è uno solo.
add_action(
	'template_redirect',
	function () {
		$url = ad_net_redirect_url();
		if ( $url ) {
			// Senza scadenza i browser ricorderebbero il rinvio anche dopo un cambio di impostazione.
			header( 'Cache-Control: max-age=3600' );
			wp_redirect( $url, 301, 'SupermegaYeah toolkit' ); // phpcs:ignore WordPress.Security.SafeRedirect -- un sito della stessa rete, anche con un altro dominio.
			exit;
		}
	},
	1
);

// Un evento che questo sito non mostra deve dare 404: WordPress lo troverebbe cercando un nome simile.
add_filter(
	'pre_redirect_guess_404_permalink',
	function ( $found ) {
		return null === $found && ad_net_on() && get_query_var( 'ad_event' ) ? false : $found;
	}
);

/* ---------- Cache ---------- */

/** Svuota la cache di tutti i siti a fine richiesta: le pagine salvate hanno gli indirizzi di prima. */
function ad_net_purge_later() {
	if ( ! has_action( 'shutdown', 'ad_net_purge' ) ) {
		add_action( 'shutdown', 'ad_net_purge' );
	}
}

add_action(
	'update_option_ad_addons_options',
	function ( $old, $new ) {
		foreach ( array( 'network_open', 'network_enabled', 'events_enabled' ) as $key ) {
			if ( is_multisite() && ( $old[ $key ] ?? '' ) !== ( $new[ $key ] ?? '' ) ) {
				ad_net_purge_later();
				return;
			}
		}
	},
	10,
	2
);
foreach ( array( 'ad_events_slug', 'permalink_structure' ) as $ad_net_option ) {
	add_action(
		"update_option_$ad_net_option",
		function () {
			if ( ad_net_on() ) {
				ad_net_purge_later();
			}
		}
	);
}
unset( $ad_net_option );

/* ---------- Yoast ---------- */

/**
 * Indirizzo di un evento per i motori di ricerca. Vuoto se la pagina aperta non è un evento
 * di rete o se qualcuno ha scritto un canonico a mano nel riquadro di Yoast.
 */
function ad_net_yoast_url() {
	$id = ad_net_on() && is_singular( 'ad_event' ) ? get_queried_object_id() : 0;
	if ( ! $id || get_post_meta( $id, '_yoast_wpseo_canonical', true ) ) {
		return '';
	}
	$home = ad_net_home_url( $id );
	return $home ? $home : get_permalink( $id );
}

// Senza canonico (pagina noindex) resta senza.
foreach ( array( 'wpseo_canonical', 'wpseo_opengraph_url' ) as $ad_net_filter ) {
	add_filter(
		$ad_net_filter,
		function ( $url ) {
			$home = $url ? ad_net_yoast_url() : '';
			return $home ? $home : $url;
		}
	);
}
unset( $ad_net_filter );

/** Nei dati strutturati cambia l'indirizzo della pagina, da solo o seguito da "#..." o "?...". */
function ad_net_swap_url( $value, $from, $to ) {
	if ( is_array( $value ) ) {
		foreach ( $value as $key => $item ) {
			$value[ $key ] = ad_net_swap_url( $item, $from, $to );
		}
		return $value;
	}
	if ( is_string( $value ) ) {
		foreach ( $from as $url ) {
			if ( $value === $url || 0 === strpos( $value, $url . '#' ) || 0 === strpos( $value, $url . '?' ) ) {
				return $to . substr( $value, strlen( $url ) );
			}
		}
	}
	return $value;
}

add_filter(
	'wpseo_schema_graph',
	function ( $graph, $context = null ) {
		$home = ad_net_yoast_url();
		if ( ! $home ) {
			return $graph;
		}
		$from = array( get_permalink( get_queried_object_id() ) );
		foreach ( array( 'canonical', 'permalink', 'main_schema_id' ) as $key ) {
			$from[] = is_object( $context ) ? $context->$key : '';
		}
		$from = array_diff( array_unique( array_filter( $from, 'is_string' ) ), array( '', $home, home_url( '/' ) ) );
		return $from ? ad_net_swap_url( $graph, $from, $home ) : $graph;
	},
	99,
	2
);

// Le schede di Yoast restano nel sito che le crea: di un evento dell'archivio non saprebbe le modifiche.
add_filter(
	'wpseo_should_save_indexable',
	function ( $save, $indexable ) {
		return $save && ! ( 'post' === $indexable->object_type && ad_net_is( $indexable->object_id ) );
	},
	10,
	2
);

/*
 * Yoast fa la sitemap leggendo la tabella degli articoli del sito: nel principale troverebbe
 * gli eventi di tutti, negli altri nessuno. La sua si esclude e al suo posto risponde la nostra,
 * allo stesso indirizzo.
 */
add_filter(
	'wpseo_sitemap_exclude_post_type',
	function ( $out, $type ) {
		if ( 'ad_event' !== $type || ! ad_net_on() ) {
			return $out;
		}
		ad_net_yoast_excluded( (bool) $out );
		return true;
	},
	999,
	2
);

/** Se qualcun altro ha tolto gli eventi dalle sitemap, restano tolti. */
function ad_net_yoast_excluded( $set = null ) {
	static $out = null;
	if ( null !== $set ) {
		$out = $set;
	} elseif ( null === $out ) {
		apply_filters( 'wpseo_sitemap_exclude_post_type', false, 'ad_event' );
	}
	return (bool) $out;
}

add_filter(
	'wpseo_build_sitemap_post_type',
	function ( $type ) {
		return 'ad_event' === $type && ad_net_on() ? 'ad_net_event' : $type;
	}
);

add_filter(
	'wpseo_sitemaps_providers',
	function ( $providers ) {
		if ( ad_net_on() ) {
			require_once __DIR__ . '/network-yoast.php';
			$providers[] = new AD_Net_Yoast_Sitemap();
		}
		return $providers;
	}
);

add_action(
	'ad_net_purge',
	function () {
		if ( class_exists( 'WPSEO_Sitemaps_Cache_Validator' ) ) {
			WPSEO_Sitemaps_Cache_Validator::invalidate_storage( 'ad_event' );
			WPSEO_Sitemaps_Cache_Validator::invalidate_storage( '1' );
			// Via le schede salvate prima della 0.15.9, con titoli e immagini di allora.
			global $wpdb;
			if ( ad_net_away() ) {
				$quiet = $wpdb->suppress_errors();
				$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}yoast_indexable WHERE object_type = 'post' AND object_sub_type = 'ad_event' AND object_id > %d", AD_NET ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->suppress_errors( $quiet );
			}
		}
	}
);
