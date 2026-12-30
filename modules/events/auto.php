<?php
/**
 * Categoria automatica: un elenco di eventi prende la categoria dalla pagina aperta
 * o dall'ultimo contenuto pubblicato, senza sceglierla a mano.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- La pagina aperta ---------- */

/**
 * Contenuto della pagina aperta, non dell'elemento del ciclo.
 *
 * @return array Tipo ("post", "term" o vuoto) e numero.
 */
function ad_events_page() {
	$object = get_queried_object();
	if ( $object instanceof WP_Term ) {
		return array( 'term', (int) $object->term_id );
	}
	if ( $object instanceof WP_Post ) {
		return ad_events_page_preview( (int) $object->ID );
	}
	if ( ! wp_doing_ajax() && ! defined( 'REST_REQUEST' ) ) {
		return array( '', 0 );
	}
	// In sottofondo la richiesta non ha una pagina: la dicono l'indirizzo di partenza e il numero che manda Bricks.
	$from = (string) wp_get_raw_referer();
	$term = ad_events_page_term( $from );
	if ( $term ) {
		return array( 'term', $term );
	}
	$id = ad_events_page_asked();
	$id = $id ? $id : ( $from ? url_to_postid( $from ) : 0 );
	$post = $id ? get_post( $id ) : null;
	// Il numero lo scrive il browser: di una bozza non si dice nulla a chi non può vederla.
	if ( ! $post || ! ( is_post_publicly_viewable( $post ) || current_user_can( 'read_post', $post->ID ) ) ) {
		return array( '', 0 );
	}
	return ad_events_page_preview( $id );
}

/** Numero della pagina nelle richieste in sottofondo di Bricks. */
function ad_events_page_asked( $set = null ) {
	static $id = 0;
	if ( null !== $set ) {
		$id = absint( $set );
	}
	// phpcs:ignore WordPress.Security.NonceVerification -- solo lettura, i permessi si controllano dopo.
	return $id ? $id : ( isset( $_POST['postId'] ) && is_scalar( $_POST['postId'] ) ? absint( $_POST['postId'] ) : 0 );
}

add_filter(
	'rest_request_before_callbacks',
	function ( $response, $handler, $request ) {
		if ( 0 === strpos( $request->get_route(), '/bricks/v1/' ) ) {
			$id = $request->get_param( 'postId' );
			ad_events_page_asked( is_numeric( $id ) ? $id : 0 );
		}
		return $response;
	},
	10,
	3
);

/** La categoria di eventi il cui archivio sta a questo indirizzo, 0 se non è un archivio. */
function ad_events_page_term( $url ) {
	static $found = array();
	if ( ! $url || isset( $found[ $url ] ) ) {
		return $found[ $url ] ?? 0;
	}
	parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $query );
	$path  = trailingslashit( (string) wp_parse_url( $url, PHP_URL_PATH ) );
	$plain = isset( $query['ad_event_cat'] ) && is_string( $query['ad_event_cat'] ) ? $query['ad_event_cat'] : '';
	$best  = 0;
	$long  = 0;
	foreach ( ad_events_all_cats( true ) as $term ) {
		if ( $plain ) {
			$best = $term->slug === $plain ? (int) $term->term_id : $best;
			continue;
		}
		$link = get_term_link( $term );
		$link = is_string( $link ) && ! wp_parse_url( $link, PHP_URL_QUERY ) ? trailingslashit( (string) wp_parse_url( $link, PHP_URL_PATH ) ) : '';
		// Dopo può esserci il numero di pagina. Tra madre e figlia vince l'indirizzo più lungo.
		if ( $link && 0 === strpos( $path, $link ) && strlen( $link ) > $long ) {
			$best = (int) $term->term_id;
			$long = strlen( $link );
		}
	}
	$found[ $url ] = $best;
	return $best;
}

/** Un modello di Bricks non è una pagina: vale il contenuto scelto per la sua anteprima. */
function ad_events_page_preview( $id ) {
	if ( 'bricks_template' !== get_post_type( $id ) ) {
		return array( 'post', $id );
	}
	$set  = get_post_meta( $id, '_bricks_template_settings', true );
	$set  = is_array( $set ) ? $set : array();
	$type = (string) ( $set['templatePreviewType'] ?? '' );
	if ( 'archive-term' === $type ) {
		// Bricks la scrive come "ad_event_cat::12".
		$term = explode( '::', (string) ( $set['templatePreviewTerm'] ?? '' ) );
		return 2 === count( $term ) && is_numeric( $term[1] ) ? array( 'term', (int) $term[1] ) : array( '', 0 );
	}
	$post = (int) ( $set['templatePreviewPostId'] ?? 0 );
	return $post && in_array( $type, array( '', 'single' ), true ) ? array( 'post', $post ) : array( '', 0 );
}

/* ---------- Dalla pagina alla categoria ---------- */

/** Le categorie degli eventi: quelle della lingua in uso, o di tutte. */
function ad_events_all_cats( $all_langs = false ) {
	$terms = get_terms(
		array(
			'taxonomy'   => 'ad_event_cat',
			'hide_empty' => false,
		) + ( $all_langs ? array( 'lang' => '' ) : array() )
	);
	return array_values( array_filter( is_array( $terms ) ? $terms : array(), fn( $term ) => $term instanceof WP_Term ) );
}

/** Un nome da confrontare: senza entità HTML, spazi doppi e differenze di maiuscole. */
function ad_events_plain_name( $name ) {
	$name = html_entity_decode( wp_strip_all_tags( (string) $name ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	return mb_strtolower( trim( (string) preg_replace( '/[\s\x{00A0}\x{200B}]+/u', ' ', $name ) ), 'UTF-8' );
}

/** Categorie con lo stesso nome del titolo di un contenuto. Se il titolo è tradotto e la categoria no, vale l'originale. */
function ad_events_cats_named_as( $post_id ) {
	$find  = function ( $id, $all_langs ) {
		// Il titolo com'è scritto: get_the_title() cambia virgolette e trattini.
		$name = ad_events_plain_name( get_post_field( 'post_title', $id, 'raw' ) );
		$same = '' === $name ? array() : array_filter( ad_events_all_cats( $all_langs ), fn( $term ) => ad_events_plain_name( $term->name ) === $name );
		return array_map( 'intval', array_values( wp_list_pluck( $same, 'term_id' ) ) );
	};
	$found = $find( $post_id, false );
	if ( $found || ! function_exists( 'ad_lang_default' ) || ! ad_lang_default() ) {
		return $found;
	}
	$original = ad_lang_get( $post_id, ad_lang_default() );
	$found    = $original ? $find( $original, true ) : array();
	return $found ? $found : $find( $post_id, true );
}

/** Tipi di contenuto tra cui cercare l'ultimo: nome => etichetta. */
function ad_events_auto_types() {
	$types = get_post_types( array( 'public' => true ), 'objects' );
	unset( $types['attachment'], $types['ad_event'], $types['bricks_template'] );
	return array_map( fn( $type ) => $type->labels->singular_name ? $type->labels->singular_name : $type->name, $types );
}

/** L'ultimo contenuto pubblicato di un tipo, nella lingua della pagina. 0 se non c'è. */
function ad_events_latest( $type, $order ) {
	if ( ! isset( ad_events_auto_types()[ $type ] ) ) {
		return 0;
	}
	$found = new WP_Query(
		array(
			'post_type'           => $type,
			'post_status'         => 'publish',
			'has_password'        => false,
			'posts_per_page'      => 1,
			'orderby'             => 'slug' === $order ? array( 'name' => 'DESC' ) : array(
				'date' => 'DESC',
				'ID'   => 'DESC',
			),
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
			'fields'              => 'ids',
		)
	);
	return (int) ( $found->posts[0] ?? 0 );
}

/**
 * Categorie scelte da sole secondo le impostazioni dell'elenco.
 *
 * @return int[]|null Null se la scelta è a mano. Una lista vuota vuol dire "nessun evento", mai "tutti".
 */
function ad_events_auto_cats( $settings ) {
	static $done = array();
	$mode = $settings['adEvCatAuto'] ?? '';
	if ( ! in_array( $mode, array( 'page', 'latest' ), true ) ) {
		return null;
	}
	$type  = 'latest' === $mode && is_string( $settings['adEvCatType'] ?? null ) ? $settings['adEvCatType'] : '';
	$order = 'slug' === ( $settings['adEvCatOrder'] ?? '' ) ? 'slug' : 'date';
	$page  = 'page' === $mode ? ad_events_page() : array( '', 0 );
	$lang  = function_exists( 'ad_lang_current' ) ? ad_lang_current() : '';
	$key   = implode( '|', array( get_current_blog_id(), $lang, $mode, $type, $order, $page[0], $page[1] ) );
	if ( isset( $done[ $key ] ) ) {
		return $done[ $key ];
	}
	$cats = array();
	if ( 'latest' === $mode ) {
		ad_events_auto_used( $type );
		$post = ad_events_latest( $type, $order );
		$cats = $post ? ad_events_cats_named_as( $post ) : array();
	} else {
		ad_events_auto_used( '' );
		if ( 'term' === $page[0] ) {
			$cats = get_term( $page[1], 'ad_event_cat' ) instanceof WP_Term ? array( $page[1] ) : array();
		} elseif ( $page[1] && 'ad_event' === get_post_type( $page[1] ) ) {
			$terms = get_the_terms( $page[1], 'ad_event_cat' );
			$cats  = is_array( $terms ) ? wp_list_pluck( $terms, 'term_id' ) : array();
		} elseif ( $page[1] ) {
			$cats = ad_events_cats_named_as( $page[1] );
		}
	}
	// La traduzione della categoria, se c'è, così anche i filtri per i visitatori la riconoscono.
	if ( ! ad_net_away() ) {
		foreach ( $cats as $i => $id ) {
			$term       = apply_filters( 'ad_events_term', get_term( $id, 'ad_event_cat' ) );
			$cats[ $i ] = $term instanceof WP_Term ? $term->term_id : $id;
		}
	}
	/**
	 * Cambia le categorie scelte da sole. Una lista vuota non mostra nessun evento.
	 *
	 * @param int[] $cats     Numeri delle categorie.
	 * @param array $settings Impostazioni dell'elenco.
	 * @param array $page     Pagina aperta: tipo ("post", "term" o vuoto) e numero.
	 */
	$cats         = apply_filters( 'ad_events_auto_cats', $cats, $settings, $page );
	$done[ $key ] = array_values( array_unique( array_filter( array_map( 'absint', (array) $cats ) ) ) );
	return $done[ $key ];
}

/* ---------- Cache di pagina ---------- */

/** Ricorda che il sito usa la categoria automatica, e con quali tipi. Scrive solo la prima volta. */
function ad_events_auto_used( $type = null ) {
	$used = (array) get_option( 'ad_events_auto_used', array() );
	if ( null !== $type && ! in_array( $type, $used, true ) && ( '' === $type || isset( ad_events_auto_types()[ $type ] ) ) ) {
		$used[] = $type;
		update_option( 'ad_events_auto_used', $used, true );
	}
	return $used;
}

/** Svuota la cache di pagina del sito attuale, con i plugin di cache più usati. */
function ad_events_purge_pages() {
	if ( function_exists( 'wp_cache_clear_cache' ) ) {
		wp_cache_clear_cache( get_current_blog_id() );
	}
	if ( function_exists( 'sg_cachepress_purge_cache' ) ) {
		sg_cachepress_purge_cache();
	}
	if ( function_exists( 'rocket_clean_domain' ) ) {
		rocket_clean_domain();
	}
	if ( function_exists( 'w3tc_flush_all' ) ) {
		w3tc_flush_all();
	}
	do_action( 'litespeed_purge_all' );
}

/** Le pagine con l'elenco automatico vanno rifatte: una volta sola, alla fine della richiesta. */
function ad_events_auto_purge() {
	// Con gli eventi di rete una categoria del sito principale riguarda tutti.
	$purge = ad_net_on() ? 'ad_net_purge' : 'ad_events_purge_pages';
	if ( ! has_action( 'shutdown', $purge ) ) {
		add_action( 'shutdown', $purge );
	}
}

add_action(
	'transition_post_status',
	function ( $new, $old, $post ) {
		if ( ( 'publish' === $new || 'publish' === $old ) && in_array( $post->post_type, ad_events_auto_used(), true ) ) {
			ad_events_auto_purge();
		}
	},
	10,
	3
);
add_action(
	'deleted_post',
	function ( $id, $post ) {
		if ( 'publish' === $post->post_status && in_array( $post->post_type, ad_events_auto_used(), true ) ) {
			ad_events_auto_purge();
		}
	},
	10,
	2
);
foreach ( array( 'saved_ad_event_cat', 'delete_ad_event_cat' ) as $ad_events_hook ) {
	add_action(
		$ad_events_hook,
		function () {
			if ( ad_net_on() || ad_events_auto_used() ) {
				ad_events_auto_purge();
			}
		}
	);
}
unset( $ad_events_hook );
