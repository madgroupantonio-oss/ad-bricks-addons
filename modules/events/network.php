<?php
/**
 * Eventi di rete: in un multisito gli eventi stanno tutti nel sito principale e ogni sito
 * li mostra con il suo aspetto e i suoi indirizzi. Non ci sono copie da tenere allineate.
 *
 * Negli altri siti un evento dell'archivio ha un numero "di rete": il suo più AD_NET.
 * Così non si confonde con le pagine del sito, e WordPress, il tema e Bricks lo leggono
 * come un contenuto qualunque: articolo, campi, categorie e immagini arrivano dai filtri
 * di questo file. Per scrivere si passa sempre da ad_net_write(), che lavora nel sito
 * principale con i numeri veri.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL -- nomi di tabella da $wpdb, numeri convertiti.

const AD_NET = 1000000000;

/** Gli eventi di rete sono accesi: lo decide il sito principale. */
function ad_net_on() {
	static $on = null;
	if ( null === $on ) {
		$options = is_multisite() ? (array) get_blog_option( get_main_site_id(), 'ad_addons_options', array() ) : array();
		$on      = ! empty( $options['network_enabled'] ) && ! empty( $options['events_enabled'] );
	}
	return $on;
}

/** Siamo in un sito che legge l'archivio di un altro. */
function ad_net_away() {
	return ad_net_on() && ! is_main_site();
}

/** Dal numero vero a quello di rete, solo dove serve. */
function ad_net_id( $id ) {
	$id = (int) $id;
	return $id > 0 && $id < AD_NET && ad_net_away() ? $id + AD_NET : $id;
}

/** Il numero nell'archivio. */
function ad_net_real( $id ) {
	$id = (int) $id;
	return $id > AD_NET ? $id - AD_NET : $id;
}

/** Vero se è un contenuto dell'archivio visto da un altro sito. */
function ad_net_is( $id ) {
	return is_numeric( $id ) && $id > AD_NET && ad_net_away();
}

/** Esegue una funzione nel sito principale. */
function ad_net_main( $callback ) {
	if ( ! ad_net_away() ) {
		return $callback();
	}
	switch_to_blog( get_main_site_id() );
	try {
		return $callback();
	} finally {
		restore_current_blog();
	}
}

/** Inizio dei nomi delle tabelle dell'archivio. */
function ad_net_prefix() {
	global $wpdb;
	return ad_net_away() ? $wpdb->get_blog_prefix( get_main_site_id() ) : $wpdb->prefix;
}

/* ---------- Dove si vede un evento ---------- */

/** Siti della rete con il modulo Eventi acceso: id => nome. */
function ad_net_sites() {
	static $sites = null;
	if ( null === $sites ) {
		$sites = array();
		foreach ( get_sites(
			array(
				'number'     => 0,
				'network_id' => get_current_network_id(),
				'deleted'    => 0,
				'archived'   => 0,
				'spam'       => 0,
			)
		) as $site ) {
			$id      = (int) $site->blog_id;
			$options = (array) get_blog_option( $id, 'ad_addons_options', array() );
			if ( ! empty( $options['events_enabled'] ) ) {
				$sites[ $id ] = html_entity_decode( (string) get_blog_option( $id, 'blogname' ), ENT_QUOTES, 'UTF-8' );
			}
		}
	}
	return $sites;
}

/** Il sito che ha creato l'evento: solo lì, e nel principale, si modifica. */
function ad_net_owner( $event_id ) {
	$site = (int) get_post_meta( $event_id, 'ad_event_site', true );
	return $site ? $site : get_main_site_id();
}

/** Condizione SQL: gli eventi che un sito mostra, oppure solo quelli che ha creato. */
function ad_net_sql( $site, $own = false ) {
	global $wpdb;
	$meta  = ad_net_prefix() . 'postmeta';
	$owner = $wpdb->prepare( "COALESCE((SELECT no.meta_value FROM $meta no WHERE no.post_id = p.ID AND no.meta_key = 'ad_event_site' LIMIT 1), %d) = %d", get_main_site_id(), $site );
	return $own ? $owner : "($owner OR " . $wpdb->prepare( "EXISTS (SELECT 1 FROM $meta ns WHERE ns.post_id = p.ID AND ns.meta_key = 'ad_event_sites' AND (ns.meta_value = 'all' OR ns.meta_value LIKE %s)))", '%' . $wpdb->esc_like( ",$site," ) . '%' );
}

/** L'evento si vede in questo sito? */
function ad_net_shown( $event_id, $site = 0 ) {
	$site  = $site ? $site : get_current_blog_id();
	$sites = (string) get_post_meta( $event_id, 'ad_event_sites', true );
	return ad_net_owner( $event_id ) === $site || 'all' === $sites || false !== strpos( $sites, ",$site," );
}

/** "Mostra su" come lo legge il pannello: tutti, anche quelli futuri, o un elenco di siti. */
function ad_net_choice( $event_id ) {
	$sites = (string) get_post_meta( $event_id, 'ad_event_sites', true );
	return 'all' === $sites ? 'all' : array_values( array_unique( array_merge( array( ad_net_owner( $event_id ) ), array_map( 'intval', array_filter( explode( ',', $sites ) ) ) ) ) );
}

function ad_net_save_choice( $event_id, $sites ) {
	if ( 'all' !== $sites ) {
		$sites = array_unique( array_filter( array_map( 'absint', (array) $sites ) ) );
		$sites = $sites ? ',' . implode( ',', $sites ) . ',' : ',';
	}
	update_post_meta( $event_id, 'ad_event_sites', $sites );
}

/**
 * Indirizzo dell'evento nel sito che lo ha creato: è quello che vale per i motori di ricerca.
 * Vuoto se siamo già lì, o se quel sito non mostra più eventi.
 */
function ad_net_home_url( $event_id ) {
	$owner = ad_net_on() ? ad_net_owner( $event_id ) : 0;
	$post  = get_post( $event_id );
	if ( ! $post || ! $owner || get_current_blog_id() === $owner || 'publish' !== $post->post_status || ! isset( ad_net_sites()[ $owner ] ) ) {
		return '';
	}
	static $bases = array();
	if ( ! isset( $bases[ $owner ] ) ) {
		switch_to_blog( $owner );
		$slug            = explode( '|', (string) get_option( 'ad_events_slug' ) )[0];
		$permalinks      = (string) get_option( 'permalink_structure' );
		$bases[ $owner ] = $slug && $permalinks ? array( home_url( "/$slug/" ), '/' === substr( $permalinks, -1 ) ? '/' : '' ) : array( home_url( '/?ad_event=' ), '' );
		restore_current_blog();
	}
	return $bases[ $owner ][0] . $post->post_name . $bases[ $owner ][1];
}

add_filter(
	'get_canonical_url',
	function ( $url, $post ) {
		$home = 'ad_event' === $post->post_type ? ad_net_home_url( $post->ID ) : '';
		return $home ? $home : $url;
	},
	10,
	2
);

// Nella sitemap di ogni sito solo gli eventi creati lì.
add_filter(
	'wp_sitemaps_posts_query_args',
	function ( $args, $type ) {
		return 'ad_event' === $type && ad_net_on() ? array( 'ad_net_own' => 1 ) + $args : $args;
	},
	10,
	2
);

// Il sito principale ha gli eventi di tutti, ma mostra solo quelli che lo riguardano.
add_filter(
	'posts_where',
	function ( $where, $query ) {
		if ( ! ad_net_on() || ad_net_away() ) {
			return $where;
		}
		$site  = (int) $query->get( 'ad_net_site' );
		$types = (array) $query->get( 'post_type' );
		if ( ! $site ) {
			if ( is_admin() || ! ( array_intersect( array( 'ad_event', 'any' ), $types ) || $query->is_search() || $query->is_tax( array( 'ad_event_cat', 'ad_event_tag' ) ) ) ) {
				return $where;
			}
			if ( $query->is_preview() && current_user_can( AD_EVENTS_CAP ) ) {
				return $where;
			}
		}
		global $wpdb;
		$sql = str_replace( 'p.ID', $wpdb->posts . '.ID', ad_net_sql( $site ? $site : get_current_blog_id(), (bool) $query->get( 'ad_net_own' ) ) );
		return $where . " AND ({$wpdb->posts}.post_type <> 'ad_event' OR $sql)";
	},
	10,
	2
);

/* ---------- Leggere l'archivio da un altro sito ---------- */

/** Quello che si è già letto in questa visita: campi degli eventi e delle categorie. */
function &ad_net_store() {
	static $store = array(
		'post' => array(),
		'term' => array(),
	);
	return $store;
}

/** Legge insieme eventi, campi, categorie e immagini, così una pagina passa poche volte dal sito principale. */
function ad_net_prime( $ids ) {
	$store = &ad_net_store();
	$ids   = array_diff( array_unique( array_filter( array_map( 'ad_net_real', $ids ) ) ), array_keys( $store['post'] ) );
	if ( ! $ids || ! ad_net_away() ) {
		return;
	}
	$found = ad_net_main(
		function () use ( $ids ) {
			$read   = function ( $ids ) {
				_prime_post_caches( $ids );
				$out = array();
				foreach ( $ids as $id ) {
					$post = get_post( $id );
					if ( $post && in_array( $post->post_type, array( 'ad_event', 'attachment' ), true ) ) {
						$out[ $id ] = array( $post, (array) get_post_meta( $id ), array() );
					}
				}
				return $out;
			};
			$out    = $read( $ids );
			$images = array();
			foreach ( $out as $id => $item ) {
				if ( 'ad_event' === $item[0]->post_type ) {
					$images = array_merge( $images, $item[1]['_thumbnail_id'] ?? array(), explode( ',', $item[1]['ad_event_gallery'][0] ?? '' ) );
					foreach ( array( 'ad_event_cat', 'ad_event_tag' ) as $tax ) {
						$terms             = get_the_terms( $id, $tax );
						$out[ $id ][2][ $tax ] = is_array( $terms ) ? $terms : array();
					}
				}
			}
			return $out + $read( array_diff( array_unique( array_filter( array_map( 'intval', $images ) ) ), $ids ) );
		}
	);
	foreach ( $found as $id => list( $post, $meta, $terms ) ) {
		$store['post'][ $id ] = $meta;
		$copy                 = (object) get_object_vars( $post );
		$copy->ID          = $id + AD_NET;
		$copy->post_parent = 0;
		$copy->filter      = 'raw';
		wp_cache_set( $copy->ID, $copy, 'posts' );
		foreach ( $terms as $tax => $list ) {
			wp_cache_set( $copy->ID, wp_list_pluck( array_map( 'ad_net_term', $list ), 'term_id' ), $tax . '_relationships' );
		}
	}
}

/** Categoria o tag dell'archivio con il numero di rete. */
function ad_net_term( $term ) {
	$copy                   = (object) $term->to_array();
	$copy->term_id          = (int) $term->term_id + AD_NET;
	$copy->term_taxonomy_id = (int) $term->term_taxonomy_id + AD_NET;
	$copy->parent           = $term->parent ? (int) $term->parent + AD_NET : 0;
	$copy->filter           = 'raw';
	if ( isset( $term->object_id ) ) {
		$copy->object_id = (int) $term->object_id + AD_NET;
	}
	wp_cache_set( $copy->term_id, $copy, 'terms' );
	return new WP_Term( $copy );
}

/** Righe delle date, con il numero di rete dell'evento. */
function ad_net_rows( $rows ) {
	$rows = (array) $rows;
	if ( ad_net_away() ) {
		ad_net_prime( wp_list_pluck( $rows, 'event_id' ) );
		foreach ( $rows as $row ) {
			$row->event_id = (int) $row->event_id + AD_NET;
		}
	}
	return $rows;
}

// Un evento chiesto per numero prima che la pagina lo abbia letto, per esempio da Bricks in sottofondo.
add_filter(
	'query',
	function ( $sql ) {
		if ( false === strpos( $sql, ' = 1' ) || ! preg_match( '/ WHERE (ID|t\.term_id) = (1\d{9})(?: LIMIT 1)?$/', $sql, $m ) || ! ad_net_is( $m[2] ) ) {
			return $sql;
		}
		$id   = (int) $m[2];
		$real = ad_net_real( $id );
		$pre  = ad_net_prefix();
		if ( 'ID' === $m[1] ) {
			return 0 === strpos( $sql, 'SELECT * FROM' ) ? "SELECT p.*, $id AS ID, 0 AS post_parent FROM {$pre}posts p WHERE p.ID = $real AND p.post_type IN ('ad_event', 'attachment') LIMIT 1" : $sql;
		}
		return "SELECT t.*, tt.*, $id AS term_id, tt.term_taxonomy_id + " . AD_NET . ' AS term_taxonomy_id, IF(tt.parent, tt.parent + ' . AD_NET . ", 0) AS parent FROM {$pre}terms t INNER JOIN {$pre}term_taxonomy tt ON tt.term_id = t.term_id WHERE t.term_id = $real AND tt.taxonomy IN ('ad_event_cat', 'ad_event_tag')";
	}
);

add_filter(
	'get_post_metadata',
	function ( $value, $id, $key, $single ) {
		if ( ! ad_net_is( $id ) ) {
			return $value;
		}
		$real = ad_net_real( $id );
		ad_net_prime( array( $real ) );
		$all = ad_net_store()['post'][ $real ] ?? array();
		// Il disegno fatto con Bricks e il modello di pagina sono di ogni sito.
		$all = array_filter( $all, fn( $name ) => ! preg_match( '/^_(bricks|wp_page_template|edit_|ad_em)/', (string) $name ), ARRAY_FILTER_USE_KEY );
		foreach ( array( '_thumbnail_id', 'ad_event_gallery' ) as $name ) {
			if ( isset( $all[ $name ] ) ) {
				$all[ $name ] = array_map( fn( $list ) => implode( ',', array_map( 'ad_net_id', array_filter( explode( ',', (string) $list ) ) ) ), $all[ $name ] );
			}
		}
		if ( ! $key ) {
			return $all;
		}
		$found = array_map( 'maybe_unserialize', $all[ $key ] ?? array() );
		return $single && ! $found ? '' : $found;
	},
	10,
	4
);

add_filter(
	'get_term_metadata',
	function ( $value, $id, $key, $single ) {
		if ( ! ad_net_is( $id ) ) {
			return $value;
		}
		$store = &ad_net_store();
		$real  = ad_net_real( $id );
		if ( ! isset( $store['term'][ $real ] ) ) {
			$store['term'][ $real ] = ad_net_main( fn() => (array) get_term_meta( $real ) );
		}
		if ( ! $key ) {
			return $store['term'][ $real ];
		}
		$found = array_map( 'maybe_unserialize', $store['term'][ $real ][ $key ] ?? array() );
		return $single && ! $found ? '' : $found;
	},
	10,
	4
);

// Un contatore di visite o un altro plugin non deve scrivere campi per un numero che qui non esiste.
foreach ( array( 'add', 'update', 'delete' ) as $ad_net_verb ) {
	add_filter( "{$ad_net_verb}_post_metadata", fn( $check, $id ) => ad_net_is( $id ) ? false : $check, 10, 2 );
	add_filter( "{$ad_net_verb}_term_metadata", fn( $check, $id ) => ad_net_is( $id ) ? false : $check, 10, 2 );
}
unset( $ad_net_verb );
add_filter( 'pre_trash_post', fn( $check, $post ) => ad_net_is( $post->ID ) ? false : $check, 10, 2 );
add_filter( 'pre_delete_post', fn( $check, $post ) => ad_net_is( $post->ID ) ? false : $check, 10, 2 );

/** Ricerche di eventi fatte da WordPress, dal tema, dalla sitemap o da Bricks. */
add_filter(
	'posts_pre_query',
	function ( $posts, $query ) {
		if ( null !== $posts || ! ad_net_away() ) {
			return $posts;
		}
		$types = array_values( array_filter( (array) $query->get( 'post_type' ) ) );
		if ( array( 'ad_event' ) !== $types && ( $types || ! $query->is_tax( array( 'ad_event_cat', 'ad_event_tag' ) ) ) ) {
			return $posts;
		}
		$vars = $query->query_vars;
		foreach ( array( 'p', 'post__in', 'post__not_in' ) as $key ) {
			if ( ! empty( $vars[ $key ] ) ) {
				$vars[ $key ] = is_array( $vars[ $key ] ) ? array_map( 'ad_net_real', $vars[ $key ] ) : ad_net_real( $vars[ $key ] );
			}
		}
		if ( ! empty( $vars['tax_query'] ) && is_array( $vars['tax_query'] ) ) {
			array_walk_recursive(
				$vars['tax_query'],
				function ( &$value ) {
					$value = is_numeric( $value ) ? ad_net_real( $value ) : $value;
				}
			);
		}
		if ( $query->is_singular() ) {
			// Se è una bozza decide WordPress, subito dopo, se chi guarda può vederla.
			$vars['post_status'] = array( 'publish', 'draft', 'pending', 'future', 'private' );
		} elseif ( empty( $vars['post_status'] ) ) {
			$vars['post_status'] = 'publish';
		}
		$fields = $vars['fields'] ?? '';
		$vars   = array(
			'post_type'        => 'ad_event',
			'ad_net_site'      => get_current_blog_id(),
			'fields'           => 'ids',
			'suppress_filters' => false,
			'lang'             => '',
		) + $vars;
		// Con un evento solo la ricerca non deve seguire le regole della pagina.
		unset( $vars['preview'] );
		$found = ad_net_main( fn() => new WP_Query( $vars ) );
		$ids   = array_map( 'intval', $found->posts );
		ad_net_prime( $ids );
		$ids                  = array_map( 'ad_net_id', $ids );
		$query->found_posts   = $found->found_posts;
		$query->set( 'ad_net_found', $found->found_posts );
		$query->max_num_pages = $found->max_num_pages;
		if ( 'ids' === $fields ) {
			return $ids;
		}
		if ( 'id=>parent' === $fields ) {
			return array_map(
				fn( $id ) => (object) array(
					'ID'          => $id,
					'post_parent' => 0,
				),
				$ids
			);
		}
		return array_values( array_filter( array_map( 'get_post', $ids ) ) );
	},
	10,
	2
);

// Con "solo i numeri" WordPress riconta da sé: il conto giusto è quello appena fatto.
add_filter( 'found_posts_query', fn( $sql, $query ) => is_int( $query->get( 'ad_net_found' ) ) ? 'SELECT ' . $query->get( 'ad_net_found' ) : $sql, 10, 2 );

add_filter(
	'terms_pre_query',
	function ( $terms, $query ) {
		$vars = $query->query_vars;
		$tax  = array_filter( (array) $vars['taxonomy'] );
		if ( null !== $terms || ! $tax || array_diff( $tax, array( 'ad_event_cat', 'ad_event_tag' ) ) || ! ad_net_away() ) {
			return $terms;
		}
		foreach ( array( 'include', 'exclude', 'exclude_tree', 'object_ids', 'term_taxonomy_id', 'child_of', 'parent' ) as $key ) {
			if ( ! empty( $vars[ $key ] ) ) {
				$vars[ $key ] = is_scalar( $vars[ $key ] ) && in_array( $key, array( 'child_of', 'parent' ), true ) ? ad_net_real( $vars[ $key ] ) : array_map( 'ad_net_real', wp_parse_id_list( $vars[ $key ] ) );
			}
		}
		$found = ad_net_main( fn() => get_terms( $vars ) );
		if ( ! is_array( $found ) ) {
			return 'count' === $vars['fields'] ? $found : array();
		}
		switch ( $vars['fields'] ) {
			case 'ids':
			case 'tt_ids':
				return array_map( fn( $id ) => (int) $id + AD_NET, $found );
			case 'id=>parent':
			case 'id=>name':
			case 'id=>slug':
				$out = array();
				foreach ( $found as $id => $value ) {
					$out[ $id + AD_NET ] = 'id=>parent' === $vars['fields'] && $value ? $value + AD_NET : $value;
				}
				return $out;
			case 'names':
			case 'slugs':
				return $found;
		}
		return array_map( 'ad_net_term', $found );
	},
	10,
	2
);

// WordPress tiene da parte l'albero delle categorie: qui vale quello del sito principale.
add_filter(
	'pre_option_ad_event_cat_children',
	function ( $value ) {
		if ( ! ad_net_away() ) {
			return $value;
		}
		$out = array();
		foreach ( ad_net_main( fn() => (array) _get_term_hierarchy( 'ad_event_cat' ) ) as $parent => $children ) {
			$out[ $parent + AD_NET ] = array_map( fn( $id ) => $id + AD_NET, $children );
		}
		return $out;
	}
);

/* ---------- Immagini della libreria comune ---------- */

/** Indirizzo di un file della libreria comune: WordPress ci lascia davanti il nome del sito che si sta visitando. */
function ad_net_file_url( $url ) {
	$here = set_url_scheme( get_site_url() ) . '/';
	$url  = set_url_scheme( (string) $url );
	return 0 === strpos( $url, $here ) ? set_url_scheme( get_site_url( get_main_site_id() ) ) . '/' . substr( $url, strlen( $here ) ) : $url;
}

add_filter( 'wp_get_attachment_url', fn( $url, $id ) => ad_net_is( $id ) ? ad_net_file_url( ad_net_main( fn() => wp_get_attachment_url( ad_net_real( $id ) ) ) ) : $url, 10, 2 );
add_filter( 'get_attached_file', fn( $file, $id ) => ad_net_is( $id ) ? ad_net_main( fn() => get_attached_file( ad_net_real( $id ) ) ) : $file, 10, 2 );
add_filter(
	'wp_calculate_image_srcset',
	function ( $sources, $size, $src, $meta, $id ) {
		if ( ! ad_net_is( $id ) || ! is_array( $sources ) ) {
			return $sources;
		}
		$own  = set_url_scheme( wp_get_upload_dir()['baseurl'] );
		$main = ad_net_file_url( ad_net_main( fn() => wp_get_upload_dir()['baseurl'] ) );
		foreach ( $sources as $key => $source ) {
			$sources[ $key ]['url'] = str_replace( $own, $main, set_url_scheme( $source['url'] ) );
		}
		return $sources;
	},
	10,
	5
);

/** Dalla schermata degli eventi si sceglie e si carica nella libreria del sito principale. */
add_action(
	'admin_init',
	function () {
		// phpcs:disable WordPress.Security.NonceVerification -- il nonce lo controlla WordPress nell'azione che segue.
		$action = isset( $_REQUEST['action'] ) && is_string( $_REQUEST['action'] ) ? sanitize_key( $_REQUEST['action'] ) : '';
		if ( empty( $_REQUEST['ad_net'] ) || ! wp_doing_ajax() || ! in_array( $action, array( 'query-attachments', 'get-attachment', 'upload-attachment', 'save-attachment' ), true ) ) {
			return;
		}
		// phpcs:enable
		if ( ! ad_net_away() || ! current_user_can( AD_EVENTS_CAP ) || ! current_user_can( 'upload_files' ) ) {
			return;
		}
		// Nel sito principale può non avere nessun ruolo: per questa richiesta può guardare, caricare e descrivere le sue immagini.
		$user = get_current_user_id();
		add_filter(
			'user_has_cap',
			function ( $all, $caps, $args, $who ) use ( $user ) {
				if ( (int) $who->ID === $user && is_main_site() ) {
					$all['read']          = true;
					$all['upload_files']  = true;
					$all[ AD_EVENTS_CAP ] = true;
				}
				return $all;
			},
			5,
			4
		);
		switch_to_blog( get_main_site_id() );
	},
	1
);

/* ---------- Scrivere nell'archivio ---------- */

/** Fuori dal sito principale si modificano solo gli eventi creati qui. */
add_filter(
	'map_meta_cap',
	function ( $caps, $cap, $user_id, $args ) {
		if ( ! in_array( $cap, array( 'edit_post', 'delete_post', 'publish_post' ), true ) || empty( $args[0] ) ) {
			return $caps;
		}
		$id = $args[0] instanceof WP_Post ? $args[0]->ID : $args[0];
		return ad_net_is( $id ) && ad_net_owner( $id ) !== get_current_blog_id() ? array( 'do_not_allow' ) : $caps;
	},
	20,
	4
);

/** Può pubblicare? Si decide nel sito dove la persona lavora, prima di passare al principale. */
function ad_events_can_publish( $set = null ) {
	static $can = null;
	if ( null !== $set ) {
		$can = $set;
	}
	return null === $can ? current_user_can( 'publish_ad_events' ) : $can;
}

/** Prepara un'azione del pannello: fuori dal sito principale la esegue là, con i numeri veri. */
function ad_net_write( $callback ) {
	return function ( $request ) use ( $callback ) {
		if ( ! ad_net_away() ) {
			$result = $callback( $request );
			ad_net_forget( is_array( $result ) ? (int) ( $result['id'] ?? $request['id'] ) : 0 );
			if ( ad_net_on() && is_array( $result ) && ! $request['id'] && ! empty( $result['cats'] ) ) {
				update_option( 'ad_events_last_cat', (int) $result['cats'][0], false );
			}
			return $result;
		}
		$site = get_current_blog_id();
		$real = new WP_REST_Request( $request->get_method(), $request->get_route() );
		$data = (array) $request->get_json_params();
		foreach ( array( 'cats', 'cover' ) as $key ) {
			if ( isset( $data[ $key ] ) && is_array( $data[ $key ] ) ) {
				$data[ $key ] = array_map( fn( $id ) => is_numeric( $id ) ? ad_net_real( $id ) : $id, $data[ $key ] );
			}
		}
		if ( isset( $data['cover'] ) && is_numeric( $data['cover'] ) ) {
			$data['cover'] = ad_net_real( $data['cover'] );
		}
		if ( isset( $data['meta']['ad_event_gallery'] ) && is_string( $data['meta']['ad_event_gallery'] ) ) {
			$data['meta']['ad_event_gallery'] = implode( ',', array_map( 'ad_net_real', array_filter( explode( ',', $data['meta']['ad_event_gallery'] ) ) ) );
		}
		$real->set_header( 'Content-Type', 'application/json' );
		$real->set_body( (string) wp_json_encode( $data ) );
		$url = $request->get_url_params();
		if ( isset( $url['id'] ) ) {
			$url['id'] = ad_net_real( $url['id'] );
		}
		$real->set_url_params( $url );

		ad_events_can_publish( current_user_can( 'publish_ad_events' ) );
		ad_net_working_site( $site );
		// Le lingue del sito dove si lavora non riguardano l'archivio.
		remove_action( 'ad_event_changed', 'ad_tr_sync_event' );
		$result = ad_net_main( fn() => $callback( $real ) );
		if ( is_wp_error( $result ) || ! is_array( $result ) ) {
			return $result;
		}
		$id            = (int) ( $result['id'] ?? $url['id'] ?? 0 );
		$store         = &ad_net_store();
		$store['post'] = array();
		ad_net_forget( $id );
		if ( isset( $result['meta'] ) ) {
			if ( ! isset( $url['id'] ) && ! empty( $result['cats'] ) ) {
				update_option( 'ad_events_last_cat', (int) $result['cats'][0], false );
			}
			ad_net_prime( array( $id ) );
			return ad_events_rest_item( ad_net_id( $id ) );
		}
		return $result;
	};
}

/** Il sito da cui si sta scrivendo. */
function ad_net_working_site( $set = 0 ) {
	static $site = 0;
	if ( $set ) {
		$site = $set;
	}
	return $site ? $site : get_current_blog_id();
}

/** Dopo una modifica ogni sito deve rileggere l'evento e rifare le pagine che lo mostrano. */
function ad_net_forget( $event_id ) {
	static $done = false;
	if ( ! ad_net_on() || ! $event_id ) {
		return;
	}
	foreach ( array_keys( ad_net_sites() ) as $site ) {
		switch_to_blog( $site );
		wp_cache_delete( $event_id + AD_NET, 'posts' );
		wp_cache_delete( $event_id + AD_NET, 'ad_event_cat_relationships' );
		wp_cache_delete( $event_id + AD_NET, 'ad_event_tag_relationships' );
		restore_current_blog();
	}
	if ( ! $done ) {
		$done = true;
		add_action( 'shutdown', 'ad_net_purge' );
	}
}

/** Svuota la cache di pagina di ogni sito, con i plugin di cache più usati. */
function ad_net_purge() {
	foreach ( array_keys( ad_net_sites() ) as $site ) {
		switch_to_blog( $site );
		if ( function_exists( 'wp_cache_clear_cache' ) ) {
			wp_cache_clear_cache( $site );
		}
		if ( function_exists( 'sg_cachepress_purge_cache' ) ) {
			sg_cachepress_purge_cache();
		}
		if ( function_exists( 'rocket_clean_domain' ) ) {
			rocket_clean_domain();
		}
		do_action( 'litespeed_purge_all' );
		do_action( 'ad_net_purge', $site );
		restore_current_blog();
	}
}

/** Categoria proposta per un evento nuovo: quella con il nome del sito, altrimenti l'ultima usata qui. */
function ad_net_category() {
	$path = trim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' );
	foreach ( array_filter( array( basename( $path ), sanitize_title( get_option( 'blogname' ) ) ) ) as $slug ) {
		$term = get_term_by( 'slug', $slug, 'ad_event_cat' );
		if ( $term ) {
			return (int) $term->term_id;
		}
	}
	$last = (int) get_option( 'ad_events_last_cat' );
	return $last && term_exists( ad_net_id( $last ), 'ad_event_cat' ) ? ad_net_id( $last ) : 0;
}

/** Nel pannello del sito principale: quali siti partecipano e cosa sistemare. */
function ad_net_render_status() {
	global $wpdb;
	$active = ad_net_sites();
	$zone   = wp_timezone_string();
	echo '<section class="ad-card"><h2>' . esc_html__( 'Eventi di rete', 'ad-bricks-addons' ) . '</h2><p>' . esc_html__( 'Partecipano i siti con il modulo Eventi acceso. Gli eventi stanno tutti in questo sito: ognuno modifica quelli che crea, da qui si modificano tutti.', 'ad-bricks-addons' ) . '</p><ul>';
	foreach ( get_sites( array( 'number' => 0 ) ) as $site ) {
		$id    = (int) $site->blog_id;
		$notes = array( isset( $active[ $id ] ) ? __( 'partecipa', 'ad-bricks-addons' ) : __( 'non partecipa: accendi il modulo Eventi in quel sito', 'ad-bricks-addons' ) );
		if ( isset( $active[ $id ] ) && get_main_site_id() !== $id ) {
			switch_to_blog( $id );
			if ( wp_timezone_string() !== $zone ) {
				/* translators: 1: fuso orario del sito, 2: fuso orario del sito principale */
				$notes[] = sprintf( __( 'fuso orario diverso (%1$s, qui %2$s): gli orari si leggono sbagliati finché non sono uguali', 'ad-bricks-addons' ), wp_timezone_string(), $zone );
			}
			$old = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'ad_event' AND post_status NOT IN ('trash', 'auto-draft')" );
			restore_current_blog();
			if ( $old ) {
				/* translators: %d: numero di eventi */
				$notes[] = sprintf( _n( '%d evento creato prima non si vede: torna se spegni gli eventi di rete', '%d eventi creati prima non si vedono: tornano se spegni gli eventi di rete', $old, 'ad-bricks-addons' ), $old );
			}
		}
		echo '<li><strong>' . esc_html( html_entity_decode( (string) get_blog_option( $id, 'blogname' ), ENT_QUOTES, 'UTF-8' ) ) . '</strong>: ' . esc_html( implode( '; ', $notes ) ) . '</li>';
	}
	echo '</ul></section>';
}
