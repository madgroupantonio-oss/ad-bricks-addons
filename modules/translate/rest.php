<?php
/**
 * Traduzione di un contenuto a piccoli passi, revisione e salvataggio.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/text.php';
require_once __DIR__ . '/services.php';

function ad_tr_register_routes() {
	$editor = function () {
		return current_user_can( 'edit_others_posts' ) && ad_tr_ready();
	};
	$one    = function ( $request ) {
		return ad_tr_ready() && isset( ad_tr_targets()[ $request['lang'] ] ) && ad_tr_source( (int) $request['id'] ) && current_user_can( 'edit_others_posts' ) && current_user_can( 'edit_post', (int) $request['id'] );
	};
	$path   = '/translate/(?P<id>\d+)/(?P<lang>[a-z0-9_-]+)';
	foreach ( array(
		array( '/translate', 'GET', 'ad_tr_rest_list', $editor ),
		array( $path, 'GET', 'ad_tr_rest_review', $one ),
		array( $path, 'POST', 'ad_tr_rest_save', $one ),
		array( $path . '/run', 'POST', 'ad_tr_rest_run', $one ),
	) as $route ) {
		register_rest_route(
			'ad-addons/v1',
			$route[0],
			array(
				'methods'             => $route[1],
				'callback'            => $route[2],
				'permission_callback' => $route[3],
			)
		);
	}
}

/** Il contenuto originale, solo se è nella lingua principale. */
function ad_tr_source( $id ) {
	$post = get_post( $id );
	return $post && isset( ad_tr_post_types()[ $post->post_type ] ) && pll_default_language() === pll_get_post_language( $id ) ? $post : null;
}

function ad_tr_copy( $id, $lang ) {
	$copy = pll_get_post( $id, $lang );
	$post = $copy && (int) $copy !== (int) $id ? get_post( $copy ) : null;
	return $post && 'trash' !== $post->post_status ? $post : null;
}

/** Cosa sappiamo dell'ultima traduzione: impronte dei testi originali e testi in attesa. */
function ad_tr_state( $copy ) {
	$state = $copy ? get_post_meta( $copy->ID, '_ad_tr', true ) : '';
	return is_array( $state ) ? $state : array();
}

function ad_tr_rest_list() {
	$types   = ad_tr_post_types();
	$targets = ad_tr_targets();
	$posts   = $types ? get_posts(
		array(
			'post_type'      => array_keys( $types ),
			'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
			'posts_per_page' => 1000,
			'orderby'        => 'type title',
			'order'          => 'ASC',
			'no_found_rows'  => true,
			'lang'           => pll_default_language(),
		)
	) : array();
	$service = ad_tr_service();
	$names   = array();
	foreach ( $types as $type ) {
		$names[ $type->name ] = $type->labels->name;
	}
	$lost = 0;
	foreach ( $types as $type ) {
		$lost += count(
			get_posts(
				array(
					'post_type'      => $type->name,
					'post_status'    => array( 'publish', 'draft' ),
					'posts_per_page' => 100,
					'fields'         => 'ids',
					'no_found_rows'  => true,
					'lang'           => '',
					'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery
						array(
							'taxonomy' => 'language',
							'operator' => 'NOT EXISTS',
						),
					),
				)
			)
		);
	}
	return array(
		'langs'   => $targets,
		'types'   => $names,
		'service' => array(
			'name'  => $service['name'],
			'ready' => $service['ready'],
		),
		'used'    => ad_tr_usage(),
		'limit'   => (int) ad_addons_get( 'translate_limit' ),
		'lost'    => $lost,
		'items'   => array_map( 'ad_tr_item', $posts ),
	);
}

function ad_tr_item( $post ) {
	$texts  = ad_tr_read( $post );
	$hashes = ad_tr_hashes( $texts );
	$langs  = array();
	foreach ( array_keys( ad_tr_targets() ) as $lang ) {
		$copy  = ad_tr_copy( $post->ID, $lang );
		$state = ad_tr_state( $copy );
		$todo  = $copy && $state ? array_diff_assoc( $hashes, $state['hashes'] ) : $texts;
		$langs[ $lang ] = array(
			'state' => ! $copy ? 'none' : ( ! $state ? 'manual' : ( ! empty( $state['new'] ) ? 'pending' : ( ad_tr_changed( $hashes, $state ) ? 'old' : ( 'publish' === $copy->post_status ? 'done' : 'draft' ) ) ) ),
			'chars' => array_sum(
				array_map(
					function ( $path ) use ( $texts ) {
						return mb_strlen( $texts[ $path ][0] );
					},
					array_keys( $todo )
				)
			),
			'url'   => $copy ? ( 'publish' === $copy->post_status ? get_permalink( $copy ) : get_preview_post_link( $copy ) ) : '',
			'edit'  => $copy ? get_edit_post_link( $copy, 'raw' ) : '',
		);
	}
	return array(
		'id'     => $post->ID,
		'name'   => html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ),
		'type'   => $post->post_type,
		'status' => $post->post_status,
		'langs'  => $langs,
	);
}

/** Vero se l'originale è cambiato: testi nuovi, diversi o tolti. */
function ad_tr_changed( $hashes, $state ) {
	$saved = $state['hashes'] ?? array();
	ksort( $hashes );
	ksort( $saved );
	return $hashes !== $saved;
}

/** Percorso senza il numero della frase: "content#3" fa parte di "content". */
function ad_tr_group( $path ) {
	return strtok( $path, '#' );
}

/**
 * Traduzioni già fatte, comprese le tue correzioni: impronta dell'originale => testo tradotto.
 * Se in un campo il numero di frasi non torna, la struttura è stata cambiata a mano e non si indovina.
 */
function ad_tr_memory( $copy, $state, $lang ) {
	if ( ! $copy || ! $state ) {
		return array();
	}
	$now   = ad_tr_read( $copy, $lang );
	$count = function ( $paths ) {
		return array_count_values( array_map( 'ad_tr_group', $paths ) );
	};
	$before = $count( array_keys( $state['hashes'] ) );
	$after  = $count( array_keys( $now ) );
	$out    = array();
	foreach ( $state['hashes'] as $path => $hash ) {
		$group = ad_tr_group( $path );
		if ( isset( $now[ $path ] ) && $before[ $group ] === ( $after[ $group ] ?? 0 ) ) {
			$out[ $hash ] = $now[ $path ][0];
		}
	}
	return $out;
}

/** Traduce un gruppo di testi; il pannello richiama finché non sono finiti. */
function ad_tr_rest_run( $request ) {
	$id    = (int) $request['id'];
	$lang  = $request['lang'];
	$post  = ad_tr_source( $id );
	$copy  = ad_tr_copy( $id, $lang );
	$state = ad_tr_state( $copy );
	if ( $copy && ! $state ) {
		return ad_tr_error( __( 'Questa traduzione è stata scritta a mano: non la tocco.', 'ad-bricks-addons' ), 409 );
	}
	$texts = ad_tr_read( $post );
	$store = "ad_tr_{$id}_{$lang}";
	$done  = get_transient( $store );
	$done  = is_array( $done ) ? $done : array();
	$known = $done + ad_tr_memory( $copy, $state, $lang );
	$todo  = array();
	foreach ( $texts as $text ) {
		$hash = md5( $text[0] );
		if ( ! isset( $known[ $hash ] ) ) {
			$todo[ $hash ] = $text;
		}
	}
	$service = ad_tr_service();
	$batch   = array();
	$size    = 0;
	foreach ( $todo as $hash => $text ) {
		$size += mb_strlen( $text[0] );
		if ( $batch && ( $size > $service['chars'] || count( $batch ) >= $service['items'] ) ) {
			break;
		}
		$batch[ $hash ] = $text;
	}
	if ( $batch ) {
		$back = ad_tr_translate( $batch, $lang );
		if ( is_wp_error( $back ) ) {
			return $back;
		}
		$done  += $back;
		$known += $back;
		if ( count( $batch ) < count( $todo ) ) {
			set_transient( $store, $done, DAY_IN_SECONDS );
			return array(
				'left' => count( $todo ) - count( $batch ),
				'used' => ad_tr_usage(),
			);
		}
	}
	$new = array();
	foreach ( $texts as $path => $text ) {
		$new[ $path ] = $known[ md5( $text[0] ) ];
	}
	// Una pagina già online non cambia finché non l'hai riletta.
	if ( $copy && 'publish' === $copy->post_status ) {
		$state['new'] = array(
			'texts'  => $new,
			'hashes' => ad_tr_hashes( $texts ),
		);
		update_post_meta( $copy->ID, '_ad_tr', wp_slash( $state ) );
	} else {
		$saved = ad_tr_write( $post, $copy, $lang, $new, 'draft' );
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}
	}
	delete_transient( $store );
	return array(
		'left' => 0,
		'used' => ad_tr_usage(),
		'item' => ad_tr_item( $post ),
	);
}

/** Categorie nella lingua giusta; quelle non tradotte restano fuori e si possono aggiungere in Polylang. */
function ad_tr_terms( $post, $copy_id, $lang ) {
	foreach ( get_object_taxonomies( $post->post_type ) as $tax ) {
		if ( in_array( $tax, array( 'language', 'post_translations' ), true ) ) {
			continue;
		}
		$ids = wp_get_object_terms( $post->ID, $tax, array( 'fields' => 'ids' ) );
		if ( is_wp_error( $ids ) || ! $ids ) {
			continue;
		}
		if ( pll_is_translated_taxonomy( $tax ) ) {
			$ids = array_filter(
				array_map(
					function ( $term_id ) use ( $tax, $lang ) {
						return ad_tr_term( $term_id, $tax, $lang );
					},
					$ids
				)
			);
		}
		wp_set_object_terms( $copy_id, array_map( 'intval', $ids ), $tax );
	}
}

/** Categoria tradotta: se manca la crea, con nome e descrizione tradotti. */
function ad_tr_term( $term_id, $tax, $lang ) {
	$found = pll_get_term( $term_id, $lang );
	if ( $found ) {
		return $found;
	}
	$term = get_term( $term_id, $tax );
	if ( ! $term || is_wp_error( $term ) ) {
		return 0;
	}
	$texts = array( array( html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ), 'text' ) );
	if ( ad_tr_has_text( $term->description ) ) {
		$texts[] = array( $term->description, 'text' );
	}
	$back = ad_tr_translate( $texts, $lang );
	if ( is_wp_error( $back ) ) {
		return 0;
	}
	$new = pll_insert_term(
		wp_slash( $back[0] ),
		$tax,
		$lang,
		array(
			'description'  => wp_slash( $back[1] ?? '' ),
			'parent'       => $term->parent ? ad_tr_term( $term->parent, $tax, $lang ) : 0,
			'translations' => pll_get_term_translations( $term_id ),
		)
	);
	if ( is_wp_error( $new ) ) {
		return 0;
	}
	if ( 'ad_event_cat' === $tax && get_term_meta( $term_id, 'ad_color', true ) ) {
		update_term_meta( $new['term_id'], 'ad_color', get_term_meta( $term_id, 'ad_color', true ) );
	}
	return (int) $new['term_id'];
}

/** Un link interno porta alla pagina tradotta, se esiste ed è online. */
function ad_tr_link( $url, $lang ) {
	$home = home_url( '/' );
	if ( '' === $url || '#' === $url[0] || ( '/' !== $url[0] && 0 !== strpos( $url, $home ) ) || 0 === strpos( $url, '//' ) ) {
		return $url;
	}
	$full  = '/' === $url[0] ? untrailingslashit( $home ) . $url : $url;
	$parts = preg_split( '/(?=[?#])/', $full, 2 );
	$id    = untrailingslashit( $parts[0] ) === untrailingslashit( $home ) ? (int) get_option( 'page_on_front' ) : url_to_postid( $parts[0] );
	$copy  = $id ? ad_tr_copy( $id, $lang ) : null;
	return $copy && 'publish' === $copy->post_status ? get_permalink( $copy ) . ( $parts[1] ?? '' ) : $url;
}

/** Scrive la traduzione: struttura dall'originale, testi da $texts. */
function ad_tr_write( $post, $copy, $lang, $texts, $status ) {
	$source = ad_tr_load( $post );
	$data   = ad_tr_walk(
		$post,
		$source,
		function ( $path, $text, $kind ) use ( $texts, $lang ) {
			if ( 'url' === $kind ) {
				return ad_tr_link( $text, $lang );
			}
			if ( 'post' === $kind ) {
				$to = ad_tr_copy( (int) $text, $lang );
				return $to ? $to->ID : $text;
			}
			return $texts[ $path ] ?? $text;
		}
	);
	$fields = array(
		'post_title'   => $data['title'],
		'post_excerpt' => $data['excerpt'],
		'post_content' => $data['content'],
		'post_status'  => $status,
	);
	if ( $copy ) {
		$fields['ID'] = $copy->ID;
		if ( ! $copy->post_name ) {
			$fields['post_name'] = sanitize_title( $data['title'] );
		}
		$id = wp_update_post( wp_slash( $fields ), true );
	} else {
		$parent  = $post->post_parent ? ad_tr_copy( $post->post_parent, $lang ) : null;
		$fields += array(
			'post_type'      => $post->post_type,
			'post_name'      => sanitize_title( $data['title'] ),
			'post_author'    => $post->post_author,
			'post_parent'    => $parent ? $parent->ID : 0,
			'menu_order'     => $post->menu_order,
			'comment_status' => $post->comment_status,
			'ping_status'    => $post->ping_status,
			'post_password'  => $post->post_password,
			'translations'   => pll_get_post_translations( $post->ID ),
		);
		$id = pll_insert_post( wp_slash( $fields ), $lang );
	}
	if ( is_wp_error( $id ) || ! $id ) {
		return is_wp_error( $id ) ? $id : ad_tr_error( __( 'Non riesco a salvare la traduzione.', 'ad-bricks-addons' ), 500 );
	}

	$skip = '/^(_edit_|_ad_tr$|_ad_seo_scan$|_ad_seo_canonical$|_wp_old_|_wp_trash_|_encloseme|_pingme)/';
	foreach ( $data['meta'] as $key => $values ) {
		// In una traduzione che esiste già si aggiornano solo i campi con testi e la struttura di Bricks.
		$changed = $values !== $source['meta'][ $key ] || 0 === strpos( $key, '_bricks_page_' );
		if ( preg_match( $skip, $key ) || ( $copy && ! $changed && metadata_exists( 'post', $id, $key ) ) ) {
			continue;
		}
		delete_post_meta( $id, $key );
		foreach ( $values as $value ) {
			add_post_meta( $id, $key, wp_slash( $value ) );
		}
	}
	foreach ( $data['alts'] as $image => $alt ) {
		if ( '' !== $alt ) {
			$saved          = get_post_meta( $image, '_ad_tr_alt', true );
			$saved          = is_array( $saved ) ? $saved : array();
			$saved[ $lang ] = $alt;
			update_post_meta( $image, '_ad_tr_alt', wp_slash( $saved ) );
		}
	}
	if ( ! $copy ) {
		ad_tr_terms( $post, $id, $lang );
	}
	update_post_meta(
		$id,
		'_ad_tr',
		wp_slash(
			array(
				'time'   => time(),
				'hashes' => ad_tr_hashes( ad_tr_read( $post ) ),
			)
		)
	);
	if ( 'ad_event' === $post->post_type && function_exists( 'ad_events_sync_dates' ) ) {
		ad_tr_sync_event( $post->ID );
	}
	ad_tr_bricks_css( $id );
	clean_post_cache( $id );
	return $id;
}

/** Se Bricks tiene il CSS in file separati, la pagina nuova deve avere il suo. */
function ad_tr_bricks_css( $id ) {
	$class = '\Bricks\Assets_Files';
	$data  = get_post_meta( $id, '_bricks_page_content_2', true );
	if ( is_array( $data ) && class_exists( $class ) && is_callable( array( $class, 'generate_post_css_file' ) ) && class_exists( '\Bricks\Database' ) && 'file' === \Bricks\Database::get_setting( 'cssLoading' ) ) {
		$class::generate_post_css_file( $id, 'content', $data );
	}
}

/* ---------- Revisione ---------- */

/** Testo da mostrare in un campo: senza entità, con i segni <1> al posto dei tag. */
function ad_tr_show( $text ) {
	return 'html' === $text[1] ? html_entity_decode( $text[0], ENT_QUOTES, 'UTF-8' ) : $text[0];
}

function ad_tr_label( $path ) {
	$names = array(
		'title'   => __( 'Titolo', 'ad-bricks-addons' ),
		'excerpt' => __( 'Riassunto', 'ad-bricks-addons' ),
		'content' => __( 'Testo', 'ad-bricks-addons' ),
		'bricks'  => __( 'Pagina di Bricks', 'ad-bricks-addons' ),
		'page'    => __( 'SEO', 'ad-bricks-addons' ),
		'schema'  => __( 'Dati strutturali', 'ad-bricks-addons' ),
		'alt'     => __( 'Testo alternativo delle immagini', 'ad-bricks-addons' ),
	);
	$first = strtok( $path, ':#' );
	if ( 'meta' === $first ) {
		return 0 === strpos( $path, 'meta:_ad_seo_' ) ? __( 'SEO', 'ad-bricks-addons' ) : __( 'Campi', 'ad-bricks-addons' );
	}
	return $names[ $first ] ?? $first;
}

function ad_tr_rest_review( $request ) {
	$id    = (int) $request['id'];
	$lang  = $request['lang'];
	$post  = ad_tr_source( $id );
	$copy  = ad_tr_copy( $id, $lang );
	$state = ad_tr_state( $copy );
	if ( ! $state ) {
		return ad_tr_error( __( 'Non c\'è una traduzione da rivedere.', 'ad-bricks-addons' ), 404 );
	}
	$texts  = ad_tr_read( $post );
	$hashes = ad_tr_hashes( $texts );
	if ( ad_tr_changed( $hashes, $state['new'] ?? $state ) ) {
		return ad_tr_error( __( 'L\'originale è cambiato: aggiorna prima la traduzione.', 'ad-bricks-addons' ), 409, 'ad_translate_old' );
	}
	$memory = ad_tr_memory( $copy, $state, $lang );
	$rows   = array();
	foreach ( $texts as $path => $text ) {
		$now    = $memory[ $hashes[ $path ] ] ?? null;
		$new    = $state['new']['texts'][ $path ] ?? $now;
		$rows[] = array(
			'path'  => $path,
			'group' => ad_tr_label( $path ),
			'from'  => ad_tr_show( $text ),
			'to'    => null === $new ? '' : ad_tr_show( array( $new, $text[1] ) ),
			'fresh' => isset( $state['new'] ) && $new !== $now,
			'marks' => 'html' === $text[1] && (bool) preg_match( AD_TR_MARK, $text[0] ),
		);
	}
	return array(
		'status' => $copy->post_status,
		'url'    => 'publish' === $copy->post_status ? get_permalink( $copy ) : get_preview_post_link( $copy ),
		'edit'   => get_edit_post_link( $copy, 'raw' ),
		'rows'   => $rows,
	);
}

/** Salva i testi riletti; con publish la traduzione va online. */
function ad_tr_rest_save( $request ) {
	$id    = (int) $request['id'];
	$lang  = $request['lang'];
	$post  = ad_tr_source( $id );
	$copy  = ad_tr_copy( $id, $lang );
	$state = ad_tr_state( $copy );
	$body  = (array) $request->get_json_params();
	$sent  = is_array( $body['texts'] ?? null ) ? $body['texts'] : array();
	$texts = ad_tr_read( $post );
	if ( ! $state || ad_tr_changed( ad_tr_hashes( $texts ), $state['new'] ?? $state ) ) {
		return ad_tr_error( __( 'L\'originale è cambiato: aggiorna prima la traduzione.', 'ad-bricks-addons' ), 409, 'ad_translate_old' );
	}
	$new = array();
	foreach ( $texts as $path => $text ) {
		$value = is_string( $sent[ $path ] ?? null ) ? trim( wp_check_invalid_utf8( $sent[ $path ] ) ) : '';
		if ( '' === $value ) {
			/* translators: %s: testo originale */
			return ad_tr_error( sprintf( __( 'Manca la traduzione di "%s".', 'ad-bricks-addons' ), wp_html_excerpt( ad_tr_show( $text ), 60, '…' ) ) );
		}
		if ( 'html' === $text[1] ) {
			$parts = preg_split( AD_TR_MARK, $value, -1, PREG_SPLIT_DELIM_CAPTURE );
			foreach ( $parts as $i => $part ) {
				$parts[ $i ] = $i % 2 ? $part : htmlspecialchars( $part, ENT_NOQUOTES );
			}
			$value = implode( '', $parts );
			if ( ! ad_tr_same_marks( $text[0], $value ) ) {
				/* translators: %s: testo originale */
				return ad_tr_error( sprintf( __( 'Nella frase "%s" mancano dei segni come <1>: servono a rimettere link e grassetti.', 'ad-bricks-addons' ), wp_html_excerpt( ad_tr_show( $text ), 60, '…' ) ) );
			}
		} else {
			$value = sanitize_textarea_field( $value );
		}
		$new[ $path ] = $value;
	}
	$can    = current_user_can( get_post_type_object( $post->post_type )->cap->publish_posts );
	$status = ! empty( $body['publish'] ) && $can ? 'publish' : $copy->post_status;
	$saved  = ad_tr_write( $post, $copy, $lang, $new, $status );
	return is_wp_error( $saved ) ? $saved : ad_tr_item( $post );
}
