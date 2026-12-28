<?php
/**
 * Elenchi nella lingua della visita: articoli, categorie, commenti, archivi, query di Bricks.
 *
 * Si tolgono i contenuti delle altre lingue invece di chiedere quelli della lingua giusta:
 * così un contenuto rimasto senza lingua non sparisce, e i tipi non tradotti restano visibili.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Numeri delle altre lingue, da escludere. */
function ad_lang_others( $langs, $key = 'tt' ) {
	return array_values( array_filter( wp_list_pluck( array_diff_key( ad_lang_list(), array_flip( (array) $langs ) ), $key ) ) );
}

/** Lingue chieste con 'lang' => 'en', 'en,it' o una lista. Null se non è stato chiesto nulla, false per tutte. */
function ad_lang_asked( $value ) {
	if ( null === $value ) {
		return null;
	}
	$langs = array_intersect( array_map( 'trim', is_array( $value ) ? $value : explode( ',', (string) $value ) ), array_keys( ad_lang_list() ) );
	return $langs ? array_values( $langs ) : false;
}

/**
 * Lingua scelta per gli elenchi di chi amministra: vuota vuol dire tutte. La scelta resta da una schermata
 * all'altra finché non si cambia. "none" sono i contenuti senza lingua, e vale solo per quella pagina.
 */
function ad_lang_admin_filter() {
	$list = ad_lang_list();
	$lang = isset( $_GET['ad_lang'] ) && is_string( $_GET['ad_lang'] ) ? sanitize_key( $_GET['ad_lang'] ) : null; // phpcs:ignore WordPress.Security
	if ( null !== $lang && ( 'none' === $lang || 'all' === $lang || isset( $list[ $lang ] ) ) ) {
		return 'all' === $lang ? '' : $lang;
	}
	$lang = is_user_logged_in() ? (string) get_user_option( 'ad_lang_filter' ) : '';
	return isset( $list[ $lang ] ) ? $lang : '';
}

/** Condizione SQL per gli elenchi: solo i contenuti della lingua, o solo quelli senza. */
function ad_lang_only( $column, $lang, $tt = 'tt' ) {
	global $wpdb;
	$ids = 'none' === $lang ? wp_list_pluck( ad_lang_list(), $tt ) : array( ad_lang_list()[ $lang ][ $tt ] ?? 0 );
	return " AND $column " . ( 'none' === $lang ? 'NOT IN' : 'IN' ) . " (SELECT object_id FROM {$wpdb->term_relationships} WHERE term_taxonomy_id IN (" . implode( ',', array_map( 'intval', $ids ) ) . '))';
}

/** Elenchi di WordPress: qui la scelta è stretta, e i contenuti senza lingua si vedono solo a parte. */
add_filter(
	'posts_where',
	function ( $where, $query ) {
		global $pagenow, $wpdb;
		if ( ! is_admin() || 'edit.php' !== $pagenow || ! $query->is_main_query() || ! ad_lang_on() || ! ad_lang_is_type( (string) $query->get( 'post_type' ) ) ) {
			return $where;
		}
		$lang = ad_lang_admin_filter();
		return $lang ? $where . ad_lang_only( "{$wpdb->posts}.ID", $lang ) : $where;
	},
	10,
	2
);

add_action(
	'pre_get_posts',
	function ( $query ) {
		if ( ! ad_lang_on() ) {
			return;
		}
		$vars  = &$query->query_vars;
		$asked = ad_lang_asked( $vars['lang'] ?? null );
		if ( false === $asked ) {
			return;
		}
		if ( null === $asked ) {
			if ( ad_lang_front() && ! get_query_var( 'sitemap' ) ) {
				$asked = array( ad_lang_current() );
			} else {
				return;
			}
			// Chi chiede un contenuto preciso lo riceve, in qualunque lingua sia.
			foreach ( array( 'p', 'page_id', 'name', 'pagename', 'attachment', 'attachment_id', 'post__in', 'post_name__in', 'title' ) as $key ) {
				if ( ! empty( $vars[ $key ] ) ) {
					return;
				}
			}
			if ( $query->is_singular() && ! $query->is_posts_page ) {
				return;
			}
		}
		$types = (array) ( $vars['post_type'] ?? '' );
		$types = array_filter( $types );
		if ( $types && ! in_array( 'any', $types, true ) && ! array_filter( $types, 'ad_lang_is_type' ) ) {
			return;
		}
		// I modelli di Bricks si scelgono tutti e poi si passa a quello tradotto.
		if ( array( 'bricks_template' ) === array_values( $types ) && ! is_admin() ) {
			return;
		}
		if ( 1 === count( $asked ) && ! $query->is_main_query() && ad_lang_front() ) {
			ad_lang_map_terms( $vars, $asked[0] );
		}
		$others = ad_lang_others( $asked );
		if ( ! $others ) {
			return;
		}
		$clause = array(
			'taxonomy'         => 'language',
			'field'            => 'term_taxonomy_id',
			'terms'            => $others,
			'operator'         => 'NOT IN',
			'include_children' => false,
		);
		$old    = $vars['tax_query'] ?? array();
		$old    = is_array( $old ) ? $old : array();
		if ( $old && 'OR' === strtoupper( (string) ( $old['relation'] ?? '' ) ) ) {
			$vars['tax_query'] = array( $old, $clause ); // phpcs:ignore WordPress.DB.SlowDBQuery
		} else {
			$old[]             = $clause;
			$vars['tax_query'] = $old; // phpcs:ignore WordPress.DB.SlowDBQuery
		}
	},
	99
);

/** Una categoria tradotta al posto di quella scritta nella query, se esiste. */
function ad_lang_map_term( $term, $tax, $lang, $field = 'term_id' ) {
	if ( 'term_id' !== $field && 'id' !== $field ) {
		$found = get_term_by( $field, $term, $tax );
		$to    = $found ? ad_lang_get( $found->term_id, $lang, 'term' ) : 0;
		$new   = $to ? get_term( $to, $tax ) : null;
		return $new instanceof WP_Term ? $new->{ 'term_taxonomy_id' === $field ? 'term_taxonomy_id' : $field } : $term;
	}
	$sign = is_numeric( $term ) && $term < 0 ? -1 : 1;
	$to   = is_numeric( $term ) ? ad_lang_get( abs( (int) $term ), $lang, 'term' ) : 0;
	return $to ? $sign * $to : $term;
}

function ad_lang_map_terms( &$vars, $lang ) {
	foreach ( array(
		'cat'              => 'category',
		'category__in'     => 'category',
		'category__and'    => 'category',
		'category__not_in' => 'category',
		'tag_id'           => 'post_tag',
		'tag__in'          => 'post_tag',
		'tag__and'         => 'post_tag',
		'tag__not_in'      => 'post_tag',
	) as $key => $tax ) {
		if ( empty( $vars[ $key ] ) ) {
			continue;
		}
		$list         = is_array( $vars[ $key ] ) ? $vars[ $key ] : explode( ',', (string) $vars[ $key ] );
		$list         = array_map( fn( $id ) => ad_lang_map_term( $id, $tax, $lang ), $list );
		$vars[ $key ] = is_array( $vars[ $key ] ) ? $list : implode( ',', $list );
	}
	foreach ( array(
		'category_name' => 'category',
		'tag'           => 'post_tag',
	) as $key => $tax ) {
		if ( ! empty( $vars[ $key ] ) && is_string( $vars[ $key ] ) && preg_match( '/^[^,+\/]+$/', $vars[ $key ] ) ) {
			$vars[ $key ] = ad_lang_map_term( $vars[ $key ], $tax, $lang, 'slug' );
		}
	}
	if ( ! empty( $vars['tax_query'] ) && is_array( $vars['tax_query'] ) ) {
		$vars['tax_query'] = ad_lang_map_tax_query( $vars['tax_query'], $lang ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}
}

function ad_lang_map_tax_query( $query, $lang ) {
	foreach ( $query as $i => $clause ) {
		if ( ! is_array( $clause ) ) {
			continue;
		}
		if ( ! isset( $clause['taxonomy'] ) ) {
			$query[ $i ] = ad_lang_map_tax_query( $clause, $lang );
		} elseif ( is_string( $clause['taxonomy'] ) && ad_lang_is_tax( $clause['taxonomy'] ) && ! empty( $clause['terms'] ) ) {
			$query[ $i ]['terms'] = array_map( fn( $term ) => ad_lang_map_term( $term, $clause['taxonomy'], $lang, $clause['field'] ?? 'term_id' ), (array) $clause['terms'] );
		}
	}
	return $query;
}

/* ---------- Categorie ---------- */

add_filter(
	'terms_clauses',
	function ( $clauses, $taxonomies, $args ) {
		global $wpdb, $pagenow;
		if ( ! ad_lang_on() || ! $taxonomies || ! array_filter( (array) $taxonomies, 'ad_lang_is_tax' ) ) {
			return $clauses;
		}
		$asked = ad_lang_asked( $args['lang'] ?? null );
		if ( null === $asked ) {
			foreach ( array( 'include', 'object_ids', 'slug', 'name', 'term_taxonomy_id' ) as $key ) {
				if ( ! empty( $args[ $key ] ) ) {
					return $clauses;
				}
			}
			if ( ad_lang_front() ) {
				$lang = get_query_var( 'sitemap' ) ? '' : ad_lang_current();
			} else {
				if ( is_admin() && 'edit-tags.php' === $pagenow && ! wp_doing_ajax() ) {
					$lang              = ad_lang_admin_filter();
					$clauses['where'] .= $lang ? ad_lang_only( 't.term_id', $lang, 'tt_term' ) : '';
					return $clauses;
				}
				$lang = ad_lang_editing();
			}
			$asked = $lang ? array( $lang ) : false;
		}
		$others = $asked ? ad_lang_others( $asked, 'tt_term' ) : array();
		if ( $others ) {
			$clauses['where'] .= " AND t.term_id NOT IN (SELECT object_id FROM {$wpdb->term_relationships} WHERE term_taxonomy_id IN (" . implode( ',', array_map( 'intval', $others ) ) . '))';
		}
		return $clauses;
	},
	10,
	3
);

/* ---------- Articolo prima e dopo, archivi per mese, commenti ---------- */

function ad_lang_not_in( $column ) {
	global $wpdb;
	$others = ad_lang_front() ? ad_lang_others( ad_lang_current() ) : array();
	return $others ? " AND $column NOT IN (SELECT object_id FROM {$wpdb->term_relationships} WHERE term_taxonomy_id IN (" . implode( ',', array_map( 'intval', $others ) ) . '))' : '';
}

foreach ( array( 'get_previous_post_where', 'get_next_post_where' ) as $hook ) {
	add_filter(
		$hook,
		function ( $where ) {
			return $where . ad_lang_not_in( 'p.ID' );
		}
	);
}
add_filter(
	'getarchives_where',
	function ( $where ) {
		global $wpdb;
		return $where . ad_lang_not_in( "{$wpdb->posts}.ID" );
	}
);
add_filter(
	'comments_clauses',
	function ( $clauses, $query ) {
		global $wpdb;
		$vars = $query->query_vars;
		if ( empty( $vars['post_id'] ) && empty( $vars['post__in'] ) && empty( $vars['comment__in'] ) && empty( $vars['parent'] ) && empty( $vars['parent__in'] ) ) {
			$clauses['where'] .= ad_lang_not_in( "{$wpdb->comments}.comment_post_ID" );
		}
		return $clauses;
	},
	10,
	2
);

/* ---------- Editor: genitori e ricerca nella lingua della pagina ---------- */

add_filter(
	'rest_page_query',
	function ( $args, $request ) {
		$lang = ad_lang_on() && empty( $args['post__in'] ) && 'edit' === $request['context'] ? ad_lang_editing() : '';
		return $lang ? $args + array( 'lang' => $lang ) : $args;
	},
	10,
	2
);
add_filter(
	'get_pages_query_args',
	function ( $args ) {
		$lang = ad_lang_on() && is_admin() && ! isset( $args['lang'] ) ? ad_lang_editing() : '';
		return $lang ? $args + array( 'lang' => $lang ) : $args;
	}
);

/* ---------- Bricks ---------- */

/** Contenuti e categorie scelti a mano in una query: si passa a quelli tradotti. */
add_filter(
	'bricks/posts/query_vars',
	function ( $vars ) {
		$lang = ad_lang_front() ? ad_lang_current() : '';
		if ( ! $lang || ! is_array( $vars ) ) {
			return $vars;
		}
		foreach ( array( 'post__in', 'post__not_in', 'post_parent__in' ) as $key ) {
			if ( ! empty( $vars[ $key ] ) && is_array( $vars[ $key ] ) ) {
				$vars[ $key ] = array_map( fn( $id ) => ad_lang_swap( $id, $lang ), $vars[ $key ] );
			}
		}
		if ( ! empty( $vars['post_parent'] ) ) {
			$vars['post_parent'] = ad_lang_swap( $vars['post_parent'], $lang );
		}
		ad_lang_map_terms( $vars, $lang );
		return $vars;
	}
);

/** Id del contenuto tradotto e online, o quello di partenza. */
function ad_lang_swap( $id, $lang ) {
	$to = is_numeric( $id ) && ad_lang_of( $id ) !== $lang ? ad_lang_live( $id, $lang ) : null;
	return $to ? $to->ID : $id;
}

/** Testata, piè di pagina e altri modelli: se c'è la versione tradotta si usa quella. */
add_filter(
	'bricks/active_templates',
	function ( $active ) {
		$lang = ad_lang_front() ? ad_lang_current() : '';
		foreach ( $lang && is_array( $active ) ? $active : array() as $place => $id ) {
			if ( is_numeric( $id ) && 'bricks_template' === get_post_type( $id ) ) {
				$active[ $place ] = ad_lang_swap( $id, $lang );
			} elseif ( is_array( $id ) ) {
				$active[ $place ] = array_map( fn( $one ) => is_numeric( $one ) && 'bricks_template' === get_post_type( $one ) ? ad_lang_swap( $one, $lang ) : $one, $id );
			}
		}
		return $active;
	},
	20
);
add_filter(
	'bricks/element/settings',
	function ( $settings, $element ) {
		if ( 'template' === ( $element->name ?? '' ) && ! empty( $settings['template'] ) && ad_lang_front() && ! ad_addons_is_builder() ) {
			$settings['template'] = ad_lang_swap( $settings['template'], ad_lang_current() );
		}
		return $settings;
	},
	10,
	2
);
