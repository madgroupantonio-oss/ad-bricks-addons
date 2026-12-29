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
			$sticky = ad_lang_wants_sticky( $vars['post__in'] ?? array() );
			if ( $sticky ) {
				// Gli articoli in evidenza seguono la lingua dell'elenco che li mostra in cima.
				$asked = $GLOBALS['ad_lang_sticky'] ?? $asked;
				if ( ! $asked ) {
					return;
				}
			}
			// Chi chiede un contenuto preciso lo riceve, in qualunque lingua sia.
			foreach ( $sticky ? array() : array( 'p', 'page_id', 'name', 'pagename', 'attachment', 'attachment_id', 'post__in', 'post_name__in', 'title' ) as $key ) {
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

/** Vero se si chiedono proprio gli articoli in evidenza: tutti, o quelli che WordPress aggiunge in cima a un elenco. */
function ad_lang_wants_sticky( $ids ) {
	$sticky = $ids && is_array( $ids ) ? array_map( 'intval', (array) get_option( 'sticky_posts' ) ) : array();
	$ids    = $sticky ? array_unique( array_map( 'intval', $ids ) ) : array();
	return $ids && ! array_diff( $ids, $sticky ) && ( isset( $GLOBALS['ad_lang_sticky'] ) || ! array_diff( $sticky, $ids ) );
}

/*
 * WordPress mette gli articoli in evidenza in cima agli elenchi con una seconda ricerca, che parte tra questi
 * due filtri e non sa nulla della prima: qui le si passa la lingua dell'elenco. False vuol dire tutte.
 */
add_filter(
	'posts_results',
	function ( $posts, $query ) {
		unset( $GLOBALS['ad_lang_sticky'] );
		if ( $query->is_home && empty( $query->query_vars['ignore_sticky_posts'] ) && ad_lang_on() ) {
			$asked = ad_lang_asked( $query->query_vars['lang'] ?? null );
			if ( null !== $asked || ad_lang_front() ) {
				$GLOBALS['ad_lang_sticky'] = $asked ?? array( ad_lang_current() );
			}
		}
		return $posts;
	},
	10,
	2
);
add_filter(
	'the_posts',
	function ( $posts ) {
		unset( $GLOBALS['ad_lang_sticky'] );
		return $posts;
	}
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

/**
 * Lingua di un ciclo: quella scritta nel Query editor, poi quella del controllo "Lingua", poi quella della pagina.
 *
 * @return string Codici separati da virgole, "all" per tutte, vuoto se non si sa.
 */
function ad_lang_loop_lang( $vars, $settings ) {
	if ( isset( $vars['lang'] ) ) {
		return $vars['lang'];
	}
	$pick = is_array( $settings ) ? ( $settings['adLang'] ?? '' ) : '';
	// Una lingua tolta dal sito vale come "Lingua della pagina".
	return 'all' === $pick || isset( ad_lang_list()[ $pick ] ) ? $pick : ad_lang_current();
}

/**
 * Query di Bricks: la lingua entra negli argomenti, e i contenuti e le categorie scelti a mano passano a quelli tradotti.
 *
 * Scriverla negli argomenti serve anche alla cache dei cicli: Bricks la distingue da quelli, e senza lingua
 * la pagina inglese riceverebbe l'elenco salvato da quella italiana.
 */
function ad_lang_loop_vars( $vars, $settings = array() ) {
	if ( ! is_array( $vars ) || ! ad_lang_on() ) {
		return $vars;
	}
	$want = ad_lang_loop_lang( $vars, $settings );
	if ( $want ) {
		$vars['lang'] = $want;
	}
	$asked = ad_lang_asked( $want );
	$lang  = $asked && 1 === count( $asked ) ? $asked[0] : '';
	if ( ! $lang ) {
		return $vars;
	}
	foreach ( array( 'post__in', 'post__not_in', 'post_parent__in' ) as $key ) {
		if ( ! empty( $vars[ $key ] ) && is_array( $vars[ $key ] ) ) {
			$vars[ $key ] = array_values( array_unique( array_map( fn( $id ) => ad_lang_swap( $id, $lang ), $vars[ $key ] ) ) );
		}
	}
	if ( ! empty( $vars['post_parent'] ) ) {
		$vars['post_parent'] = ad_lang_swap( $vars['post_parent'], $lang );
	}
	ad_lang_map_terms( $vars, $lang );
	return $vars;
}
add_filter( 'bricks/posts/query_vars', 'ad_lang_loop_vars', 10, 2 );
add_filter( 'bricks/related_posts/query_vars', 'ad_lang_loop_vars', 10, 2 );

/** Controllo "Lingua" subito sotto la query. Con Polylang o WPML questo file non si carica. */
function ad_lang_loop_control( $controls ) {
	if ( ! is_array( $controls ) || ! isset( $controls['query'] ) || ! ad_lang_on() ) {
		return $controls;
	}
	$control = array_intersect_key( (array) $controls['query'], array_flip( array( 'tab', 'group' ) ) ) + array(
		'label'       => __( 'Lingua', 'ad-bricks-addons' ),
		'type'        => 'select',
		'options'     => array(
			'page' => __( 'Lingua della pagina', 'ad-bricks-addons' ),
			'all'  => __( 'Tutte le lingue', 'ad-bricks-addons' ),
		) + wp_list_pluck( ad_lang_list(), 'name' ),
		'placeholder' => __( 'Lingua della pagina', 'ad-bricks-addons' ),
		'inline'      => true,
		'description' => __( 'Vale per articoli, pagine e altri contenuti tradotti.', 'ad-bricks-addons' ),
		'required'    => array(
			array( 'query.objectType', '!=', 'term' ),
			array( 'query.objectType', '!=', 'user' ),
			array( 'query.objectType', '!=', 'adEvents' ),
		),
	);
	if ( isset( $controls['hasLoop'] ) ) {
		$control['required'][] = array( 'hasLoop', '!=', false );
	}
	$at = array_search( 'query', array_keys( $controls ), true ) + 1;
	return array_slice( $controls, 0, $at, true ) + array( 'adLang' => $control ) + array_slice( $controls, $at, null, true );
}
foreach ( array( 'section', 'container', 'block', 'div', 'accordion', 'slider', 'accordion-nested', 'slider-nested', 'tabs-nested', 'posts', 'carousel' ) as $ad_lang_name ) {
	add_filter( "bricks/elements/{$ad_lang_name}/controls", 'ad_lang_loop_control' );
}
unset( $ad_lang_name );

/**
 * Filtri e paginazione in sottofondo: di solito la lingua si legge dalla pagina di partenza. Se il sito
 * nasconde quell'indirizzo al server, resta il contenuto che Bricks dichiara nella richiesta.
 */
add_filter(
	'rest_request_before_callbacks',
	function ( $response, $handler, $request ) {
		if ( 0 !== strpos( $request->get_route(), '/bricks/v1/' ) || ! ad_lang_on() || isset( $_REQUEST['lang'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return $response;
		}
		$from = (string) wp_get_raw_referer();
		if ( '' !== trim( (string) wp_parse_url( $from, PHP_URL_PATH ), '/' ) || wp_parse_url( $from, PHP_URL_QUERY ) ) {
			return $response;
		}
		$id   = $request->get_param( 'postId' );
		$lang = is_numeric( $id ) ? ad_lang_of( $id ) : '';
		if ( $lang ) {
			$GLOBALS['ad_lang_now'] = $lang;
		}
		return $response;
	},
	10,
	3
);

/** Id del contenuto tradotto e online, o quello di partenza. */
function ad_lang_swap( $id, $lang ) {
	$to = is_numeric( $id ) && ad_lang_of( $id ) !== $lang ? ad_lang_live( $id, $lang ) : null;
	return $to ? $to->ID : $id;
}

/** Si stanno scegliendo i modelli per una visita: né in amministrazione né mentre si modifica. */
function ad_lang_templates_lang() {
	return ad_lang_front() && ! ad_addons_is_builder() ? ad_lang_current() : '';
}

/**
 * Modelli che in questa lingua non devono comparire.
 *
 * Restano fuori quelli di un'altra lingua, tranne gli originali senza traduzione online, che valgono per tutti.
 * Resta anche l'originale di una traduzione senza condizioni: Bricks sceglie lui, e poi si passa alla traduzione.
 */
function ad_lang_templates_out( $lang ) {
	static $done = array();
	if ( isset( $done[ $lang ] ) ) {
		return $done[ $lang ];
	}
	$out   = array();
	$found = get_posts(
		array(
			'post_type'      => 'bricks_template',
			'post_status'    => array( 'publish', 'private' ),
			'posts_per_page' => -1,
			'no_found_rows'  => true,
		)
	);
	foreach ( $found as $post ) {
		$own = ad_lang_of( $post->ID );
		if ( ! $own || $own === $lang ) {
			continue;
		}
		$to = ad_lang_default() === $own ? ad_lang_live( $post->ID, $lang ) : null;
		if ( ad_lang_default() !== $own || ( $to && ad_lang_template_conditions( $to->ID ) ) ) {
			$out[] = $post->ID;
		}
	}
	$done[ $lang ] = $out;
	return $out;
}

function ad_lang_template_conditions( $id ) {
	$settings = get_post_meta( $id, '_bricks_template_settings', true );
	return is_array( $settings ) && ! empty( $settings['templateConditions'] ) && is_array( $settings['templateConditions'] ) ? $settings['templateConditions'] : array();
}

add_filter(
	'bricks/database/bricks_get_all_templates_by_type_args',
	function ( $args ) {
		$lang = ad_lang_templates_lang();
		if ( $lang && is_array( $args ) ) {
			$args['post__not_in'] = array_merge( (array) ( $args['post__not_in'] ?? array() ), ad_lang_templates_out( $lang ) );
		}
		return $args;
	}
);
add_filter(
	'bricks/database/get_all_templates_cache_key',
	function ( $key ) {
		$lang = ad_lang_templates_lang();
		// Gli elenchi cambiano anche quando si collegano le traduzioni, e Bricks non lo sa.
		return $lang ? $key . '_' . $lang . '_' . substr( md5( implode( ',', ad_lang_templates_out( $lang ) ) ), 0, 8 ) : $key;
	}
);

/** Le condizioni che indicano pagine o categorie valgono anche per le loro traduzioni. */
add_filter(
	'get_post_metadata',
	function ( $value, $id, $key ) {
		static $busy = false;
		if ( '_bricks_template_settings' !== $key || $busy || null !== $value ) {
			return $value;
		}
		$lang = ad_lang_templates_lang();
		if ( ! $lang || ad_lang_default() === $lang ) {
			return $value;
		}
		$busy     = true;
		$settings = get_post_meta( $id, $key, true );
		$busy     = false;
		if ( ! is_array( $settings ) || empty( $settings['templateConditions'] ) || ! is_array( $settings['templateConditions'] ) ) {
			return $value;
		}
		foreach ( $settings['templateConditions'] as $i => $rule ) {
			foreach ( array( 'ids', 'terms', 'archiveTerms' ) as $field ) {
				if ( empty( $rule[ $field ] ) || ! is_array( $rule[ $field ] ) ) {
					continue;
				}
				$all = $rule[ $field ];
				foreach ( $rule[ $field ] as $one ) {
					if ( 'ids' === $field ) {
						$to = is_numeric( $one ) ? ad_lang_get( (int) $one, $lang ) : 0;
					} else {
						// Bricks scrive le categorie come "category::12".
						$part = is_string( $one ) ? explode( '::', $one ) : array();
						$to   = 2 === count( $part ) && is_numeric( $part[1] ) ? ad_lang_get( (int) $part[1], $lang, 'term' ) : 0;
						$to   = $to ? $part[0] . '::' . $to : 0;
					}
					if ( $to ) {
						$all[] = $to;
					}
				}
				$settings['templateConditions'][ $i ][ $field ] = array_values( array_unique( $all ) );
			}
		}
		return array( $settings );
	},
	10,
	3
);

/** Testata, piè di pagina e altri modelli: se c'è la versione tradotta si usa quella. */
add_filter(
	'bricks/active_templates',
	function ( $active ) {
		$lang = ad_lang_front() ? ad_lang_current() : '';
		foreach ( $lang && is_array( $active ) ? $active : array() as $place => $id ) {
			if ( is_numeric( $id ) && 'bricks_template' === get_post_type( $id ) ) {
				$active[ $place ] = ad_lang_swap( $id, $lang );
			} elseif ( is_array( $id ) ) {
				$active[ $place ] = array_values( array_unique( array_map( fn( $one ) => is_numeric( $one ) && 'bricks_template' === get_post_type( $one ) ? ad_lang_swap( $one, $lang ) : $one, $id ), SORT_REGULAR ) );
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
