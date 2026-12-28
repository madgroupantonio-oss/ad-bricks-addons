<?php
/**
 * Lingue e collegamenti tra traduzioni.
 *
 * I dati stanno nelle tassonomie di WordPress con gli stessi nomi e lo stesso formato di Polylang
 * (language, term_language, post_translations, term_translations): così si passa dall'uno all'altro
 * senza convertire nulla. Se Polylang è attivo comanda lui e le funzioni ad_lang_* leggono da lui.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const AD_LANG_TAXONOMIES = array( 'language', 'term_language', 'post_translations', 'term_translations' );

/** Chi gestisce le lingue: own (noi), polylang, wpml. */
function ad_lang_engine() {
	static $engine = null;
	if ( null === $engine ) {
		$engine = defined( 'POLYLANG_VERSION' ) ? 'polylang' : ( defined( 'ICL_SITEPRESS_VERSION' ) ? 'wpml' : 'own' );
	}
	return $engine;
}

/** Vero se il sito usa le nostre lingue e ce n'è almeno una. */
function ad_lang_on() {
	return 'own' === ad_lang_engine() && ad_lang_list();
}

function ad_lang_defaults() {
	return array(
		'default'      => '',
		'hide_default' => true,
		'mode'         => 'dir',
		'base'         => '',
		'domains'      => array(),
		'browser'      => false,
		'types'        => array(),
		'taxonomies'   => array(),
		'sync'         => array(),
		'sync_meta'    => array(),
		'menus'        => array(),
		'list'         => array(),
	);
}

/** Impostazioni delle lingue; "list" è la copia delle lingue già pronta, per non leggerle a ogni visita. */
function ad_lang_options() {
	$saved = get_option( 'ad_lang' );
	return array_merge( ad_lang_defaults(), is_array( $saved ) ? $saved : array() );
}

function ad_lang_option( $key ) {
	return ad_lang_options()[ $key ];
}

function ad_lang_save_options( $changes ) {
	update_option( 'ad_lang', array_merge( ad_lang_options(), $changes ), true );
	ad_lang_to_polylang();
}

/** Lingue in ordine: codice => array( slug, name, locale, flag, rtl, term, tt, tt_term ). */
function ad_lang_list() {
	if ( 'polylang' === ad_lang_engine() ) {
		$out = array();
		foreach ( function_exists( 'pll_languages_list' ) ? pll_languages_list( array( 'fields' => '' ) ) : array() as $lang ) {
			$out[ $lang->slug ] = array(
				'slug'   => $lang->slug,
				'name'   => $lang->name,
				'locale' => $lang->locale,
				'flag'   => $lang->flag_code,
				'rtl'    => (bool) $lang->is_rtl,
			);
		}
		return $out;
	}
	return 'own' === ad_lang_engine() ? ad_lang_option( 'list' ) : array();
}

/** Rilegge le lingue dal database. Non usa le funzioni delle tassonomie: serve anche prima di init. */
function ad_lang_refresh() {
	global $wpdb;
	$rows = $wpdb->get_results( "SELECT t.term_id, t.name, t.slug, t.term_group, x.taxonomy, x.description, x.term_taxonomy_id FROM {$wpdb->terms} t INNER JOIN {$wpdb->term_taxonomy} x ON x.term_id = t.term_id WHERE x.taxonomy IN ('language', 'term_language') ORDER BY t.term_group, t.term_id" );
	$list = array();
	foreach ( $rows as $row ) {
		if ( 'language' === $row->taxonomy ) {
			$data               = maybe_unserialize( $row->description );
			$list[ $row->slug ] = array(
				'slug'    => $row->slug,
				'name'    => $row->name,
				'locale'  => (string) ( $data['locale'] ?? $row->slug ),
				'flag'    => (string) ( $data['flag_code'] ?? '' ),
				'rtl'     => ! empty( $data['rtl'] ),
				'term'    => (int) $row->term_id,
				'tt'      => (int) $row->term_taxonomy_id,
				'tt_term' => 0,
			);
		}
	}
	foreach ( $rows as $row ) {
		$slug = preg_replace( '/^pll_/', '', $row->slug );
		if ( 'term_language' === $row->taxonomy && isset( $list[ $slug ] ) ) {
			$list[ $slug ]['tt_term'] = (int) $row->term_taxonomy_id;
		}
	}
	$options            = ad_lang_options();
	$options['list']    = $list;
	$options['default'] = isset( $list[ $options['default'] ] ) ? $options['default'] : (string) key( $list );
	update_option( 'ad_lang', $options, true );
	return $list;
}

function ad_lang_default() {
	return 'polylang' === ad_lang_engine() ? (string) pll_default_language() : ad_lang_option( 'default' );
}

/** Lingua della visita. Vuota in amministrazione e dove non si può sapere. */
function ad_lang_current() {
	if ( 'polylang' === ad_lang_engine() ) {
		return function_exists( 'pll_current_language' ) ? (string) pll_current_language() : '';
	}
	$list = ad_lang_list();
	$now  = $GLOBALS['ad_lang_now'] ?? '';
	return isset( $list[ $now ] ) ? $now : '';
}

/** Esegue una funzione come se la visita fosse in un'altra lingua: email, promemoria, anteprime. */
function ad_lang_in( $lang, $callback ) {
	if ( ! ad_lang_on() || ! isset( ad_lang_list()[ $lang ] ) ) {
		return $callback();
	}
	$before                  = $GLOBALS['ad_lang_now'] ?? '';
	$GLOBALS['ad_lang_now']  = $lang;
	$text                    = $GLOBALS['ad_lang_text'] ?? false;
	$GLOBALS['ad_lang_text'] = true;
	$switched                = switch_to_locale( ad_lang_list()[ $lang ]['locale'] );
	try {
		return $callback();
	} finally {
		if ( $switched ) {
			restore_previous_locale();
		}
		$GLOBALS['ad_lang_now']  = $before;
		$GLOBALS['ad_lang_text'] = $text;
	}
}

/* ---------- Cosa si traduce ---------- */

/** Tipi di contenuto sempre tradotti: articoli, pagine, blocchi riutilizzabili, eventi e modelli di Bricks. */
function ad_lang_types() {
	$always = array( 'post', 'page', 'wp_block', 'ad_event', 'bricks_template' );
	return (array) apply_filters( 'ad_lang_types', array_values( array_unique( array_merge( $always, ad_lang_option( 'types' ) ) ) ) );
}

function ad_lang_taxonomies() {
	$always = array( 'category', 'post_tag', 'ad_event_cat', 'ad_event_tag' );
	return (array) apply_filters( 'ad_lang_taxonomies', array_values( array_unique( array_merge( $always, ad_lang_option( 'taxonomies' ) ) ) ) );
}

function ad_lang_is_type( $type ) {
	return 'polylang' === ad_lang_engine() ? pll_is_translated_post_type( $type ) : in_array( $type, ad_lang_types(), true );
}

function ad_lang_is_tax( $tax ) {
	return 'polylang' === ad_lang_engine() ? pll_is_translated_taxonomy( $tax ) : in_array( $tax, ad_lang_taxonomies(), true );
}

/* ---------- Tassonomie ---------- */

if ( 'own' === ad_lang_engine() ) {
	add_action(
		'init',
		function () {
			$hidden = array(
				'public'                => false,
				'show_ui'               => false,
				'show_in_nav_menus'     => false,
				'show_in_rest'          => false,
				'query_var'             => false,
				'rewrite'               => false,
				'update_count_callback' => '_update_generic_term_count',
			);
			$types  = ad_lang_types();
			register_taxonomy( 'language', $types, $hidden + array( 'labels' => array( 'name' => __( 'Lingue', 'ad-bricks-addons' ) ) ) );
			register_taxonomy( 'post_translations', $types, $hidden );
			register_taxonomy( 'term_language', 'term', $hidden );
			register_taxonomy( 'term_translations', 'term', $hidden );
		},
		0
	);
}

/* ---------- Lettura e scrittura ---------- */

/** Termini di una delle nostre tassonomie collegati a un contenuto o a una categoria. */
function ad_lang_rel( $id, $tax ) {
	$id = (int) $id;
	if ( ! $id || ! taxonomy_exists( $tax ) ) {
		return null;
	}
	$terms = get_object_term_cache( $id, $tax );
	if ( false === $terms ) {
		$terms = wp_get_object_terms( $id, $tax );
		if ( is_wp_error( $terms ) ) {
			return null;
		}
		wp_cache_set( $id, wp_list_pluck( $terms, 'term_id' ), $tax . '_relationships' );
	}
	return is_array( $terms ) && $terms ? reset( $terms ) : null;
}

/** Lingua di un contenuto o di una categoria, vuota se non è stata assegnata. */
function ad_lang_of( $id, $kind = 'post' ) {
	if ( 'polylang' === ad_lang_engine() ) {
		return (string) ( 'post' === $kind ? pll_get_post_language( $id ) : pll_get_term_language( $id ) );
	}
	$term = ad_lang_rel( $id, 'post' === $kind ? 'language' : 'term_language' );
	$slug = $term ? preg_replace( '/^pll_/', '', $term->slug ) : '';
	return isset( ad_lang_list()[ $slug ] ) ? $slug : '';
}

function ad_lang_set( $id, $lang, $kind = 'post' ) {
	if ( 'polylang' === ad_lang_engine() ) {
		return 'post' === $kind ? pll_set_post_language( $id, $lang ) : pll_set_term_language( $id, $lang );
	}
	$list = ad_lang_list();
	$old  = ad_lang_of( $id, $kind );
	if ( ! isset( $list[ $lang ] ) || $old === $lang ) {
		return;
	}
	if ( $old ) {
		// Cambiando lingua esce dal gruppo: lì il suo posto è di un'altra lingua.
		$group = ad_lang_links( $id, $kind );
		if ( count( $group ) > 1 ) {
			unset( $group[ $old ] );
			ad_lang_leave( $id, $kind );
			if ( ! isset( $group[ $lang ] ) ) {
				$group[ $lang ] = (int) $id;
			}
		} else {
			ad_lang_leave( $id, $kind );
			$group = array();
		}
	}
	if ( 'post' === $kind ) {
		wp_set_object_terms( $id, array( $list[ $lang ]['term'] ), 'language' );
	} else {
		wp_set_object_terms( $id, array( 'pll_' . $lang ), 'term_language' );
	}
	if ( ! empty( $group ) && ( $group[ $lang ] ?? 0 ) === (int) $id ) {
		ad_lang_link( $group, $kind );
	}
	if ( 'post' === $kind ) {
		clean_post_cache( $id );
	}
}

/** Traduzioni collegate, compreso il contenuto stesso: codice => id. */
function ad_lang_links( $id, $kind = 'post' ) {
	if ( 'polylang' === ad_lang_engine() ) {
		return 'post' === $kind ? pll_get_post_translations( $id ) : pll_get_term_translations( $id );
	}
	$term = ad_lang_rel( $id, $kind . '_translations' );
	$map  = $term ? maybe_unserialize( $term->description ) : array();
	$map  = is_array( $map ) ? array_intersect_key( array_map( 'intval', array_filter( $map, 'is_numeric' ) ), ad_lang_list() ) : array();
	if ( ! in_array( (int) $id, $map, true ) ) {
		$map = array();
	}
	$own = ad_lang_of( $id, $kind );
	return $own ? array( $own => (int) $id ) + $map : $map;
}

/** Traduzione in una lingua, 0 se manca. */
function ad_lang_get( $id, $lang, $kind = 'post' ) {
	return (int) ( ad_lang_links( $id, $kind )[ $lang ] ?? 0 );
}

/** Toglie un contenuto dal suo gruppo di traduzioni. */
function ad_lang_leave( $id, $kind = 'post' ) {
	$tax  = $kind . '_translations';
	$term = ad_lang_rel( $id, $tax );
	if ( ! $term ) {
		return;
	}
	$map = maybe_unserialize( $term->description );
	$map = array_diff( is_array( $map ) ? array_map( 'intval', $map ) : array(), array( (int) $id ) );
	wp_delete_object_term_relationships( $id, $tax );
	if ( count( $map ) < 2 ) {
		foreach ( $map as $other ) {
			wp_delete_object_term_relationships( $other, $tax );
		}
		wp_delete_term( $term->term_id, $tax );
	} else {
		wp_update_term( $term->term_id, $tax, array( 'description' => maybe_serialize( $map ) ) );
	}
}

/** Collega le traduzioni: $map è codice => id. Chi non c'è più esce dal gruppo. */
function ad_lang_link( $map, $kind = 'post' ) {
	if ( 'polylang' === ad_lang_engine() ) {
		return 'post' === $kind ? pll_save_post_translations( $map ) : pll_save_term_translations( $map );
	}
	$tax   = $kind . '_translations';
	$clean = array();
	foreach ( array_map( 'intval', $map ) as $lang => $id ) {
		if ( $id && ad_lang_of( $id, $kind ) === $lang ) {
			$clean[ $lang ] = $id;
		}
	}
	if ( ! $clean ) {
		return;
	}
	$groups = array();
	foreach ( $clean as $id ) {
		$term = ad_lang_rel( $id, $tax );
		if ( $term ) {
			$groups[ $term->term_id ] = $term;
		}
	}
	$keep = $groups ? reset( $groups ) : null;
	foreach ( $groups as $term ) {
		$old = maybe_unserialize( $term->description );
		foreach ( array_diff( is_array( $old ) ? array_map( 'intval', $old ) : array(), $clean ) as $gone ) {
			if ( $keep === $term || count( $clean ) < 2 ) {
				wp_delete_object_term_relationships( $gone, $tax );
			}
		}
		if ( $keep !== $term ) {
			// Contenuti presi da un altro gruppo: il resto di quel gruppo rimane unito.
			foreach ( array_intersect( array_map( 'intval', (array) $old ), $clean ) as $moved ) {
				ad_lang_leave( $moved, $kind );
			}
		}
	}
	if ( count( $clean ) < 2 ) {
		foreach ( $clean as $id ) {
			ad_lang_leave( $id, $kind );
		}
		return;
	}
	$data = array( 'description' => maybe_serialize( $clean ) );
	if ( $keep && get_term( $keep->term_id, $tax ) instanceof WP_Term ) {
		wp_update_term( $keep->term_id, $tax, $data );
		$term_id = $keep->term_id;
	} else {
		$name = uniqid( 'pll_' );
		$new  = wp_insert_term( $name, $tax, $data );
		if ( is_wp_error( $new ) ) {
			return;
		}
		$term_id = $new['term_id'];
	}
	foreach ( $clean as $id ) {
		wp_set_object_terms( $id, array( (int) $term_id ), $tax );
	}
}

/** Contenuto tradotto online, o null. */
function ad_lang_live( $id, $lang ) {
	$to   = ad_lang_get( $id, $lang );
	$post = $to ? get_post( $to ) : null;
	return $post && 'publish' === $post->post_status ? $post : null;
}

/**
 * Lingue che il selettore nasconde perché la loro home non è online: il link non porterebbe da nessuna parte.
 *
 * @return array codice => name, text (il perché), url e action (come rimediare; vuoti se chi guarda non può).
 */
function ad_lang_hidden() {
	$front = 'own' === ad_lang_engine() && 'page' === get_option( 'show_on_front' ) ? (int) ad_lang_raw_option( 'page_on_front' ) : 0;
	$out   = array();
	foreach ( $front ? ad_lang_list() : array() as $slug => $lang ) {
		if ( ad_lang_default() === $slug || ad_lang_live( $front, $slug ) ) {
			continue;
		}
		$to   = ad_lang_get( $front, $slug );
		$post = $to ? get_post( $to ) : null;
		$post = $post && 'trash' !== $post->post_status ? $post : null;
		$can  = current_user_can( 'edit_post', $post ? $post->ID : $front );
		if ( $post ) {
			/* translators: %s: nome della lingua */
			$text   = sprintf( __( '%s non compare nel selettore: la sua home non è ancora pubblicata.', 'ad-bricks-addons' ), $lang['name'] );
			$url    = admin_url( 'post.php?action=edit&post=' . $post->ID );
			$action = __( 'Apri la home da pubblicare', 'ad-bricks-addons' );
		} else {
			/* translators: %s: nome della lingua */
			$text   = sprintf( __( '%s non compare nel selettore: la home non è ancora tradotta.', 'ad-bricks-addons' ), $lang['name'] );
			$url    = admin_url( 'post.php?action=edit&post=' . $front );
			$action = __( 'Apri la home da tradurre', 'ad-bricks-addons' );
		}
		$out[ $slug ] = array(
			'name'   => $lang['name'],
			'text'   => $text,
			'url'    => $can ? $url : '',
			'action' => $can ? $action : '',
		);
	}
	return $out;
}

/* ---------- Creare e cambiare lingue ---------- */

/** Aggiunge o modifica una lingua. $old è il codice di quella da modificare. */
function ad_lang_put( $data, $old = '' ) {
	$list   = ad_lang_list();
	$slug   = sanitize_key( $data['slug'] ?? '' );
	$name   = trim( sanitize_text_field( $data['name'] ?? '' ) );
	$locale = preg_replace( '/[^A-Za-z0-9_]/', '', (string) ( $data['locale'] ?? '' ) );
	if ( ! preg_match( '/^[a-z][a-z0-9_-]{1,19}$/', $slug ) || '' === $name || '' === $locale ) {
		return new WP_Error( 'ad_lang', __( 'Servono nome, codice e locale della lingua. Il codice ha almeno due lettere, per esempio "en".', 'ad-bricks-addons' ), array( 'status' => 400 ) );
	}
	if ( isset( $list[ $slug ] ) && $slug !== $old ) {
		/* translators: %s: codice della lingua */
		return new WP_Error( 'ad_lang', sprintf( __( 'Il codice "%s" è già di un\'altra lingua.', 'ad-bricks-addons' ), $slug ), array( 'status' => 400 ) );
	}
	if ( $slug !== $old && get_page_by_path( $slug ) ) {
		/* translators: %s: codice della lingua */
		return new WP_Error( 'ad_lang', sprintf( __( 'C\'è già una pagina con l\'indirizzo /%s/: cambiale indirizzo o usa un altro codice.', 'ad-bricks-addons' ), $slug ), array( 'status' => 400 ) );
	}
	$text = maybe_serialize(
		array(
			'locale'    => $locale,
			'rtl'       => ! empty( $data['rtl'] ),
			'flag_code' => sanitize_key( $data['flag'] ?? '' ),
		)
	);
	$args = array(
		'slug'        => $slug,
		'description' => $text,
	);
	if ( $old && isset( $list[ $old ] ) ) {
		$done = wp_update_term( $list[ $old ]['term'], 'language', $args + array( 'name' => $name ) );
		if ( is_wp_error( $done ) ) {
			return $done;
		}
		$twin = get_term_by( 'slug', 'pll_' . $old, 'term_language' );
		if ( $twin ) {
			wp_update_term(
				$twin->term_id,
				'term_language',
				array(
					'name' => $name,
					'slug' => 'pll_' . $slug,
				)
			);
		}
		if ( $old !== $slug ) {
			ad_lang_rename( $old, $slug );
		}
	} else {
		$done = wp_insert_term( $name, 'language', $args );
		if ( is_wp_error( $done ) ) {
			return $done;
		}
		wp_insert_term( $name, 'term_language', array( 'slug' => 'pll_' . $slug ) );
		ad_lang_order( $done['term_id'], count( $list ) );
	}
	ad_lang_refresh();
	ad_lang_to_polylang();
	return true;
}

/** Il codice compare anche nei gruppi di traduzioni, nei menu e nelle impostazioni. */
function ad_lang_rename( $old, $new ) {
	$swap = function ( $map ) use ( $old, $new ) {
		if ( is_array( $map ) && isset( $map[ $old ] ) ) {
			$map[ $new ] = $map[ $old ];
			unset( $map[ $old ] );
		}
		return $map;
	};
	foreach ( array( 'post_translations', 'term_translations' ) as $tax ) {
		foreach ( get_terms(
			array(
				'taxonomy'   => $tax,
				'hide_empty' => false,
			)
		) as $term ) {
			wp_update_term( $term->term_id, $tax, array( 'description' => maybe_serialize( $swap( maybe_unserialize( $term->description ) ) ) ) );
		}
	}
	$options            = ad_lang_options();
	$options['default'] = $options['default'] === $old ? $new : $options['default'];
	$options['domains'] = $swap( $options['domains'] );
	$options['menus']   = array_map( $swap, $options['menus'] );
	update_option( 'ad_lang', $options, true );
	foreach ( get_posts(
		array(
			'post_type'   => 'attachment',
			'numberposts' => -1,
			'fields'      => 'ids',
			'meta_key'    => '_ad_tr_alt', // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	) as $id ) {
		foreach ( array( '_ad_tr_alt', '_ad_tr_caption' ) as $key ) {
			$saved = get_post_meta( $id, $key, true );
			if ( is_array( $saved ) ) {
				update_post_meta( $id, $key, wp_slash( $swap( $saved ) ) );
			}
		}
	}
}

function ad_lang_order( $term_id, $order ) {
	global $wpdb;
	$wpdb->update( $wpdb->terms, array( 'term_group' => (int) $order ), array( 'term_id' => (int) $term_id ) );
	clean_term_cache( $term_id, 'language' );
}

/** Toglie una lingua. I contenuti restano, senza lingua e senza collegamenti. */
function ad_lang_remove( $slug ) {
	$list = ad_lang_list();
	if ( ! isset( $list[ $slug ] ) || ad_lang_default() === $slug ) {
		return new WP_Error( 'ad_lang', __( 'La lingua principale non si può togliere: prima scegline un\'altra.', 'ad-bricks-addons' ), array( 'status' => 400 ) );
	}
	foreach ( array(
		'post' => 'language',
		'term' => 'term_language',
	) as $kind => $tax ) {
		$term = get_term_by( 'slug', 'term' === $kind ? 'pll_' . $slug : $slug, $tax );
		if ( ! $term ) {
			continue;
		}
		foreach ( (array) get_objects_in_term( $term->term_id, $tax ) as $id ) {
			ad_lang_leave( $id, $kind );
		}
		wp_delete_term( $term->term_id, $tax );
	}
	$options = ad_lang_options();
	unset( $options['domains'][ $slug ] );
	foreach ( $options['menus'] as $menu => $map ) {
		unset( $options['menus'][ $menu ][ $slug ] );
	}
	update_option( 'ad_lang', $options, true );
	ad_lang_refresh();
	ad_lang_to_polylang();
	return true;
}

/** Contenuti e categorie ancora senza lingua. Con $assign li mette nella lingua principale, a gruppi. */
function ad_lang_orphans( $assign = false, $limit = 500 ) {
	global $wpdb;
	$list = ad_lang_list();
	if ( ! $list ) {
		return 0;
	}
	$quote = function ( $values ) {
		return "'" . implode( "','", array_map( 'esc_sql', $values ) ) . "'";
	};
	$tts   = implode( ',', wp_list_pluck( $list, 'tt' ) );
	$terms = implode( ',', wp_list_pluck( $list, 'tt_term' ) );
	$posts = "FROM {$wpdb->posts} p WHERE p.post_type IN (" . $quote( ad_lang_types() ) . ") AND p.post_status NOT IN ('auto-draft', 'inherit', 'trash') AND NOT EXISTS (SELECT 1 FROM {$wpdb->term_relationships} r WHERE r.object_id = p.ID AND r.term_taxonomy_id IN ($tts))";
	$cats  = "FROM {$wpdb->term_taxonomy} p WHERE p.taxonomy IN (" . $quote( ad_lang_taxonomies() ) . ") AND NOT EXISTS (SELECT 1 FROM {$wpdb->term_relationships} r WHERE r.object_id = p.term_id AND r.term_taxonomy_id IN ($terms))";
	if ( $assign ) {
		$lang = $list[ ad_lang_default() ];
		foreach ( array(
			array( 'p.ID', $posts, 'language', $lang['tt'], 'post' ),
			array( 'p.term_id', $cats, 'term_language', $lang['tt_term'], 'term' ),
		) as $job ) {
			$ids = $wpdb->get_col( "SELECT DISTINCT {$job[0]} {$job[1]} LIMIT " . (int) $limit );
			if ( $ids ) {
				$wpdb->query( "INSERT IGNORE INTO {$wpdb->term_relationships} (object_id, term_taxonomy_id, term_order) VALUES " . implode( ',', array_map( fn( $id ) => '(' . (int) $id . ',' . (int) $job[3] . ',0)', $ids ) ) );
				wp_update_term_count_now( array( $job[3] ), $job[2] );
				wp_cache_delete_multiple( array_map( 'intval', $ids ), $job[2] . '_relationships' );
			}
		}
		wp_cache_set_posts_last_changed();
		wp_cache_set_terms_last_changed();
	}
	return (int) $wpdb->get_var( "SELECT COUNT(*) $posts" ) + (int) $wpdb->get_var( "SELECT COUNT(DISTINCT p.term_id) $cats" );
}

/* ---------- Contenuti nuovi, copie e cestino ---------- */

/** Lingua del contenuto che si sta modificando: le richieste dell'editor arrivano dalla sua pagina. */
function ad_lang_editing() {
	static $busy = false;
	if ( $busy ) {
		return '';
	}
	$busy  = true;
	$list  = ad_lang_list();
	$query = $_GET; // phpcs:ignore WordPress.Security.NonceVerification
	$from  = is_admin() && ! wp_doing_ajax() ? '' : (string) wp_get_raw_referer();
	if ( $from && false !== strpos( $from, '/wp-admin/' ) ) {
		$query = array();
		wp_parse_str( (string) wp_parse_url( $from, PHP_URL_QUERY ), $query );
	}
	$lang = isset( $query['lang'] ) && is_string( $query['lang'] ) && isset( $list[ $query['lang'] ] ) ? $query['lang'] : '';
	$post = absint( $query['post'] ?? ( $_POST['post_ID'] ?? 0 ) ); // phpcs:ignore WordPress.Security
	if ( $post && ! is_array( $query['post'] ?? '' ) && ad_lang_is_type( (string) get_post_type( $post ) ) ) {
		$own  = ad_lang_of( $post );
		$lang = $own ? $own : $lang;
	}
	$busy = false;
	return $lang;
}

if ( 'own' === ad_lang_engine() ) {
	add_action(
		'save_post',
		function ( $id, $post ) {
			if ( ! ad_lang_on() || 'revision' === $post->post_type || ! ad_lang_is_type( $post->post_type ) || ad_lang_of( $id ) ) {
				return;
			}
			$lang = $GLOBALS['ad_lang_new'] ?? '';
			$lang = $lang ? $lang : ( $post->post_parent ? ad_lang_of( $post->post_parent ) : '' );
			$lang = $lang ? $lang : ad_lang_editing();
			// Chi sta lavorando solo sull'inglese crea pagine in inglese.
			$lang = $lang || 'post-new.php' !== ( $GLOBALS['pagenow'] ?? '' ) ? $lang : ad_lang_admin_filter();
			ad_lang_set( $id, isset( ad_lang_list()[ $lang ] ) ? $lang : ad_lang_default() );
		},
		1,
		2
	);
	add_action(
		'created_term',
		function ( $id, $tt, $tax ) {
			if ( ! ad_lang_on() || ! ad_lang_is_tax( $tax ) || ad_lang_of( $id, 'term' ) ) {
				return;
			}
			$lang = $GLOBALS['ad_lang_new'] ?? '';
			$sent = isset( $_POST['ad_lang'] ) ? sanitize_key( wp_unslash( $_POST['ad_lang'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
			$lang = $lang ? $lang : ( isset( ad_lang_list()[ $sent ] ) ? $sent : ad_lang_editing() );
			ad_lang_set( $id, $lang ? $lang : ad_lang_default(), 'term' );
		},
		1,
		3
	);
	add_action(
		'before_delete_post',
		function ( $id ) {
			ad_lang_leave( $id );
		}
	);
	add_action(
		'pre_delete_term',
		function ( $id, $tax ) {
			if ( ! in_array( $tax, AD_LANG_TAXONOMIES, true ) && ad_lang_is_tax( $tax ) ) {
				ad_lang_leave( $id, 'term' );
				wp_delete_object_term_relationships( $id, 'term_language' );
			}
		},
		10,
		2
	);
	add_action( 'wp_after_insert_post', 'ad_lang_after_save', 5, 2 );
}

/** Dopo il salvataggio: categorie nella lingua del contenuto e campi tenuti uguali. */
function ad_lang_after_save( $id, $post ) {
	static $busy = false;
	if ( $busy || ! ad_lang_on() || in_array( $post->post_status, array( 'auto-draft', 'trash' ), true ) || ! ad_lang_is_type( $post->post_type ) ) {
		return;
	}
	$busy = true;
	ad_lang_fix_terms( $post );
	ad_lang_sync( $post );
	$busy = false;
}

/** Categorie di un'altra lingua: si passa a quella tradotta, o si tolgono se non c'è. */
function ad_lang_fix_terms( $post ) {
	$lang = ad_lang_of( $post->ID );
	foreach ( array_filter( get_object_taxonomies( $post->post_type ), 'ad_lang_is_tax' ) as $tax ) {
		$ids = wp_get_object_terms( $post->ID, $tax, array( 'fields' => 'ids' ) );
		$new = array();
		foreach ( is_wp_error( $ids ) ? array() : $ids as $term ) {
			$own   = ad_lang_of( $term, 'term' );
			$new[] = ! $own || $own === $lang ? $term : ad_lang_get( $term, $lang, 'term' );
		}
		$new = array_values( array_unique( array_filter( $new ) ) );
		if ( ! is_wp_error( $ids ) && $new !== $ids ) {
			wp_set_object_terms( $post->ID, $new, $tax );
		}
	}
}

/** Campi che si possono tenere uguali in tutte le lingue. */
function ad_lang_sync_fields() {
	return array(
		'taxonomies'        => __( 'Categorie e tag', 'ad-bricks-addons' ),
		'_thumbnail_id'     => __( 'Immagine in evidenza', 'ad-bricks-addons' ),
		'_wp_page_template' => __( 'Modello di pagina', 'ad-bricks-addons' ),
		'post_parent'       => __( 'Pagina genitore', 'ad-bricks-addons' ),
		'menu_order'        => __( 'Ordine delle pagine', 'ad-bricks-addons' ),
		'post_date'         => __( 'Data di pubblicazione', 'ad-bricks-addons' ),
		'comment_status'    => __( 'Commenti aperti o chiusi', 'ad-bricks-addons' ),
		'ping_status'       => __( 'Pingback', 'ad-bricks-addons' ),
		'sticky_posts'      => __( 'Articolo in evidenza', 'ad-bricks-addons' ),
		'post_format'       => __( 'Formato dell\'articolo', 'ad-bricks-addons' ),
	);
}

function ad_lang_sync( $post ) {
	$what  = ad_lang_option( 'sync' );
	$metas = ad_lang_option( 'sync_meta' );
	$group = array_diff( ad_lang_links( $post->ID ), array( $post->ID ) );
	if ( ( ! $what && ! $metas ) || ! $group ) {
		return;
	}
	$on    = array_fill_keys( $what, true );
	$metas = array_merge( $metas, array_intersect( array( '_thumbnail_id', '_wp_page_template' ), $what ) );
	foreach ( $group as $lang => $id ) {
		$copy = get_post( $id );
		if ( ! $copy || ! current_user_can( 'edit_post', $id ) ) {
			continue;
		}
		$fields = array();
		foreach ( array( 'menu_order', 'comment_status', 'ping_status' ) as $key ) {
			if ( isset( $on[ $key ] ) && $copy->$key !== $post->$key ) {
				$fields[ $key ] = $post->$key;
			}
		}
		if ( isset( $on['post_date'] ) && $copy->post_date !== $post->post_date && 'publish' === $copy->post_status && 'publish' === $post->post_status ) {
			$fields += array(
				'post_date'     => $post->post_date,
				'post_date_gmt' => $post->post_date_gmt,
			);
		}
		if ( isset( $on['post_parent'] ) ) {
			$parent = $post->post_parent ? ( ad_lang_of( $post->post_parent ) ? ad_lang_get( $post->post_parent, $lang ) : $post->post_parent ) : 0;
			if ( (int) $copy->post_parent !== (int) $parent && ( $parent || ! $post->post_parent ) ) {
				$fields['post_parent'] = $parent;
			}
		}
		if ( $fields ) {
			wp_update_post( wp_slash( $fields + array( 'ID' => $id ) ) );
		}
		foreach ( $metas as $key ) {
			$new = get_post_meta( $post->ID, $key );
			if ( get_post_meta( $id, $key ) !== $new ) {
				delete_post_meta( $id, $key );
				foreach ( $new as $value ) {
					add_post_meta( $id, $key, wp_slash( $value ) );
				}
			}
		}
		if ( isset( $on['sticky_posts'] ) && 'post' === $post->post_type && is_sticky( $post->ID ) !== is_sticky( $id ) ) {
			is_sticky( $post->ID ) ? stick_post( $id ) : unstick_post( $id );
		}
		if ( isset( $on['post_format'] ) && post_type_supports( $post->post_type, 'post-formats' ) ) {
			set_post_format( $id, get_post_format( $post->ID ) );
		}
		if ( isset( $on['taxonomies'] ) ) {
			foreach ( array_diff( get_object_taxonomies( $post->post_type ), AD_LANG_TAXONOMIES, array( 'post_format' ) ) as $tax ) {
				$ids  = wp_get_object_terms( $post->ID, $tax, array( 'fields' => 'ids' ) );
				$mine = wp_get_object_terms( $id, $tax, array( 'fields' => 'ids' ) );
				if ( is_wp_error( $ids ) || is_wp_error( $mine ) ) {
					continue;
				}
				if ( ad_lang_is_tax( $tax ) ) {
					// Le categorie che esistono solo nell'altra lingua restano dove sono.
					$source = ad_lang_of( $post->ID );
					$only   = array_filter( $mine, fn( $term ) => ! ad_lang_get( $term, $source, 'term' ) );
					$ids    = array_merge( array_filter( array_map( fn( $term ) => ad_lang_get( $term, $lang, 'term' ), $ids ) ), $only );
				}
				wp_set_object_terms( $id, array_map( 'intval', array_values( $ids ) ), $tax );
			}
		}
	}
}

/** Un indirizzo che inizia con il codice di una lingua non può essere di una pagina. */
function ad_lang_bad_slug( $bad, $slug, $type = '', $parent = 0 ) {
	return $bad || ( ! $parent && ad_lang_on() && isset( ad_lang_list()[ $slug ] ) );
}
add_filter( 'wp_unique_post_slug_is_bad_hierarchical_slug', 'ad_lang_bad_slug', 10, 4 );
add_filter( 'wp_unique_post_slug_is_bad_flat_slug', 'ad_lang_bad_slug', 10, 2 );

/* ---------- Testi del sito ---------- */

/** Coppie testo => traduzione di una lingua, nello stesso posto in cui le tiene Polylang. */
function ad_lang_strings( $lang, $fresh = false ) {
	static $cache = array();
	if ( $fresh || ! isset( $cache[ $lang ] ) ) {
		$out  = array();
		$term = ad_lang_list()[ $lang ]['term'] ?? 0;
		foreach ( $term ? (array) get_term_meta( $term, '_pll_strings_translations', true ) : array() as $pair ) {
			if ( is_array( $pair ) && isset( $pair[0], $pair[1] ) && '' !== $pair[1] ) {
				$out[ $pair[0] ] = $pair[1];
			}
		}
		$cache[ $lang ] = $out;
	}
	return $cache[ $lang ];
}

function ad_lang_save_strings( $lang, $changes ) {
	$all = ad_lang_strings( $lang, true );
	foreach ( $changes as $from => $to ) {
		if ( '' === $to ) {
			unset( $all[ $from ] );
		} else {
			$all[ $from ] = $to;
		}
	}
	$pairs = array();
	foreach ( $all as $from => $to ) {
		$pairs[] = array( (string) $from, (string) $to );
	}
	update_term_meta( ad_lang_list()[ $lang ]['term'], '_pll_strings_translations', wp_slash( $pairs ) );
	ad_lang_strings( $lang, true );
}

/** Un testo del sito nella lingua della visita, o com'era se non è tradotto. */
function ad_lang_t( $text, $lang = '' ) {
	if ( ! is_string( $text ) || '' === $text ) {
		return $text;
	}
	if ( 'polylang' === ad_lang_engine() ) {
		return function_exists( 'pll__' ) ? pll__( $text ) : $text;
	}
	$lang = $lang ? $lang : ad_lang_current();
	return $lang && ad_lang_default() !== $lang ? ( ad_lang_strings( $lang )[ $text ] ?? $text ) : $text;
}

/** Crea un contenuto in una lingua e lo collega: $links è codice => id delle altre versioni. */
function ad_lang_insert_post( $fields, $lang, $links ) {
	if ( 'polylang' === ad_lang_engine() ) {
		return pll_insert_post( $fields + array( 'translations' => $links ), $lang );
	}
	$GLOBALS['ad_lang_new'] = $lang;
	$id                     = wp_insert_post( $fields, true );
	unset( $GLOBALS['ad_lang_new'] );
	if ( $id && ! is_wp_error( $id ) ) {
		ad_lang_link( array( $lang => $id ) + $links );
	}
	return $id;
}

function ad_lang_insert_term( $name, $tax, $lang, $args, $links ) {
	if ( 'polylang' === ad_lang_engine() ) {
		return pll_insert_term( $name, $tax, $lang, $args + array( 'translations' => $links ) );
	}
	// Due categorie con lo stesso nome: WordPress le accetta solo con indirizzi diversi.
	if ( empty( $args['slug'] ) ) {
		$slug         = sanitize_title( wp_unslash( $name ) );
		$args['slug'] = get_term_by( 'slug', $slug, $tax ) ? $slug . '-' . $lang : $slug;
	}
	$GLOBALS['ad_lang_new'] = $lang;
	$new                    = wp_insert_term( $name, $tax, $args );
	unset( $GLOBALS['ad_lang_new'] );
	if ( ! is_wp_error( $new ) ) {
		ad_lang_link( array( $lang => $new['term_id'] ) + $links, 'term' );
	}
	return $new;
}

/** Risposta alla verifica di un dominio: dice solo che qui c'è questo sito. */
add_action(
	'init',
	function () {
		$sent = isset( $_GET['ad_lang_ping'] ) && is_string( $_GET['ad_lang_ping'] ) ? sanitize_text_field( wp_unslash( $_GET['ad_lang_ping'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( $sent && hash_equals( (string) get_transient( 'ad_lang_ping' ), $sent ) ) {
			nocache_headers();
			header( 'Content-Type: text/plain' );
			echo 'ok ' . esc_html( $sent );
			exit;
		}
	}
);
