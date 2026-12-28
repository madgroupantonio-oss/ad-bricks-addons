<?php
/**
 * Modelli di Bricks fatti per Events Manager: se ne crea una copia per i nostri eventi.
 * L'originale resta com'è, così si può tornare indietro.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const AD_EM_BRICKS = array( '_bricks_page_header_2', '_bricks_page_content_2', '_bricks_page_footer_2' );

/**
 * Le condizioni che riguardano gli eventi, riscritte per i nostri. Le altre si lasciano all'originale.
 *
 * @param array|null $maps posts e terms, vecchio => nuovo. Vuoto: serve solo a capire se ce ne sono.
 */
function ad_em_conditions( $rules, $maps ) {
	$out = array();
	foreach ( is_array( $rules ) ? $rules : array() as $rule ) {
		$main = $rule['main'] ?? '';
		$new  = null;
		if ( ! empty( $rule['exclude'] ) ) {
			continue;
		}
		if ( 'postType' === $main && in_array( 'event', (array) ( $rule['postType'] ?? array() ), true ) ) {
			$new = array( 'postType' => array( 'ad_event' ) ) + $rule;
		} elseif ( 'ids' === $main ) {
			$ids = array();
			foreach ( (array) ( $rule['ids'] ?? array() ) as $id ) {
				if ( in_array( get_post_type( (int) $id ), array( 'event', 'event-recurring' ), true ) ) {
					$ids[] = $maps ? $maps['posts'][ (int) $id ] ?? 0 : 1;
				}
			}
			$ids = array_values( array_unique( array_filter( $ids ) ) );
			$new = $ids ? array( 'ids' => $ids ) + $rule : null;
		} else {
			foreach ( array( 'terms', 'archiveTerms' ) as $field ) {
				$terms = array();
				foreach ( (array) ( $rule[ $field ] ?? array() ) as $term ) {
					if ( ! is_string( $term ) || ! preg_match( '/^event-(categories|tags)::(\w+)$/', $term, $m ) ) {
						continue;
					}
					$to = 'all' === $m[2] || ! $maps ? $m[2] : ( $maps['terms'][ (int) $m[2] ] ?? 0 );
					if ( $to ) {
						$terms[] = ( 'tags' === $m[1] ? 'ad_event_tag' : 'ad_event_cat' ) . '::' . $to;
					}
				}
				if ( $terms ) {
					$new = array( $field => $terms ) + ( $new ? $new : $rule );
				}
			}
		}
		if ( $new ) {
			$out[] = $new;
		}
	}
	return $out;
}

/** Crea le copie che mancano. Ritorna originale => copia. */
function ad_em_import_templates( $done ) {
	$maps = array(
		'posts' => ad_em_post_map(),
		'terms' => ad_em_term_map(),
	);
	foreach ( ad_em_templates() as $post ) {
		if ( isset( $done[ $post->ID ] ) && get_post_status( $done[ $post->ID ] ) && 'trash' !== get_post_status( $done[ $post->ID ] ) ) {
			continue;
		}
		$settings = get_post_meta( $post->ID, '_bricks_template_settings', true );
		$rules    = ad_em_conditions( $settings['templateConditions'], $maps );
		if ( ! $rules ) {
			continue;
		}
		$id = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => 'bricks_template',
					'post_status'  => $post->post_status,
					'post_title'   => $post->post_title . ' – SupermegaYeah',
					'post_content' => $post->post_content,
				)
			)
		);
		if ( ! $id ) {
			continue;
		}
		foreach ( get_post_meta( $post->ID ) as $key => $values ) {
			if ( preg_match( '/^_(edit_|wp_|ad_em)/', $key ) ) {
				continue;
			}
			delete_post_meta( $id, $key );
			foreach ( $values as $value ) {
				$value = maybe_unserialize( $value );
				if ( in_array( $key, AD_EM_BRICKS, true ) && is_array( $value ) ) {
					$value = ad_em_elements( $value, $maps );
				} elseif ( '_bricks_template_settings' === $key ) {
					$value['templateConditions'] = $rules;
				}
				add_post_meta( $id, $key, wp_slash( $value ) );
			}
		}
		foreach ( get_object_taxonomies( 'bricks_template' ) as $tax ) {
			if ( 0 === strpos( $tax, 'template_' ) ) {
				wp_set_object_terms( $id, wp_get_object_terms( $post->ID, $tax, array( 'fields' => 'ids' ) ), $tax );
			}
		}
		if ( function_exists( 'ad_lang_of' ) && ad_lang_default() ) {
			ad_lang_set( $id, ad_lang_of( $post->ID ) ? ad_lang_of( $post->ID ) : ad_lang_default() );
		}
		update_post_meta( $id, '_ad_em_template', $post->ID );
		$done[ $post->ID ] = $id;
	}
	return $done;
}

/** Elementi del modello: cicli, categorie e quello che Events Manager aggiungeva da solo. */
function ad_em_elements( $elements, $maps ) {
	$out   = array();
	$after = array();
	foreach ( $elements as $element ) {
		$name     = $element['name'] ?? '';
		$settings = ad_em_settings( $element['settings'] ?? array(), $maps );
		if ( in_array( $name, array( 'events-manager-events', 'events-manager-calendar' ), true ) ) {
			$element['name'] = 'ad-events';
			$settings        = array_filter( (array) $settings, fn( $key ) => 0 === strpos( $key, '_' ), ARRAY_FILTER_USE_KEY ) + array( 'adEvLayout' => 'events-manager-calendar' === $name ? 'calendar' : 'grid' );
		}
		$element['settings'] = $settings;
		$out[]               = $element;
		// Nel contenuto Events Manager infilava data, luogo, mappa e prenotazione secondo i suoi formati.
		if ( 'post-content' === $name && ad_em_option( 'cp_events_formats', 1 ) ) {
			$new   = array(
				'id'       => ad_em_element_id( $element['id'] ?? '' ),
				'name'     => 'ad-event-details',
				'parent'   => $element['parent'] ?? 0,
				'children' => array(),
				'settings' => array(),
				'label'    => __( 'Data, luogo e prenotazione', 'ad-bricks-addons' ),
			);
			$out[]                          = $new;
			$after[ $element['id'] ?? '' ] = $new['id'];
		}
	}
	foreach ( $after as $before => $id ) {
		foreach ( $out as $i => $box ) {
			$at = array_search( $before, $box['children'] ?? array(), true );
			if ( false !== $at ) {
				array_splice( $out[ $i ]['children'], $at + 1, 0, array( $id ) );
			}
		}
	}
	return $out;
}

/** Bricks usa sei lettere minuscole. */
function ad_em_element_id( $seed ) {
	return strtr( substr( md5( 'ad-em' . $seed ), 0, 6 ), '0123456789', 'ghijklmnop' );
}

function ad_em_settings( $value, $maps, $key = '' ) {
	if ( is_array( $value ) ) {
		foreach ( $value as $name => $one ) {
			$value[ $name ] = ad_em_settings( $one, $maps, is_int( $name ) ? $key : (string) $name );
		}
		return $value;
	}
	if ( ! is_string( $value ) ) {
		return $value;
	}
	if ( 'post_type' === $key && 'event' === $value ) {
		return 'ad_event';
	}
	if ( preg_match( '/^event-(categories|tags)::(\d+)$/', $value, $m ) ) {
		return ( 'tags' === $m[1] ? 'ad_event_tag' : 'ad_event_cat' ) . '::' . ( $maps['terms'][ (int) $m[2] ] ?? 0 );
	}
	if ( 'event-categories' === $value || 'event-tags' === $value ) {
		return 'event-tags' === $value ? 'ad_event_tag' : 'ad_event_cat';
	}
	return preg_replace( array( '/(\{[a-z_]*?)event-categories\b/', '/(\{[a-z_]*?)event-tags\b/' ), array( '$1ad_event_cat', '$1ad_event_tag' ), $value );
}

/** Pagine e modelli da ricontrollare, con parole per chi non conosce i codici. */
function ad_em_site_notes() {
	$notes = array();
	$ready = array( 'event', 'events_list', 'events_list_grouped', 'events_calendar' );
	$done  = ad_em_state()['templates'] ?? array();
	$ours  = array_merge( array_values( $done ), wp_list_pluck( ad_em_templates(), 'ID' ) );
	$todo  = array();
	$fine  = array();
	$echo  = array();
	foreach ( ad_em_usage() as $id => $list ) {
		$hard  = array();
		$calls = array_filter( $list, fn( $what ) => 0 === strpos( $what, 'echo:' ) );
		$list  = array_diff( $list, $calls );
		if ( isset( $done[ $id ] ) ) {
			// Il modello ha già la sua copia: è lì che le funzioni vanno sostituite.
			$id   = (int) $done[ $id ];
			$list = array();
		}
		if ( $calls ) {
			$echo[ $id ] = array(
				'name' => ad_events_plain( get_the_title( $id ) ) . ' (' . implode( ', ', array_map( fn( $what ) => substr( $what, 5 ), $calls ) ) . ')',
				'url'  => (string) get_edit_post_link( $id, 'raw' ),
			);
		}
		if ( ! $list ) {
			continue;
		}
		foreach ( $list as $what ) {
			$tag = trim( $what, '[]' );
			if ( 'loop' === $what || in_array( $tag, $ready, true ) ) {
				continue;
			}
			if ( 'terms' === $what ) {
				if ( in_array( $id, $ours, true ) ) {
					continue;
				}
				$what = __( 'categorie o tag degli eventi', 'ad-bricks-addons' );
			}
			/* translators: %s: nome dell'elemento */
			$hard[] = 0 === strpos( $what, 'element:' ) ? sprintf( __( 'elemento "%s"', 'ad-bricks-addons' ), substr( $what, 8 ) ) : $what;
		}
		$link = array(
			'name' => ad_events_plain( get_the_title( $id ) ) . ( $hard ? ' (' . implode( ', ', $hard ) . ')' : '' ),
			'url'  => (string) get_edit_post_link( $id, 'raw' ),
		);
		if ( $hard ) {
			$todo[] = $link;
		} elseif ( ! in_array( $id, $ours, true ) ) {
			$fine[] = $link;
		}
	}
	if ( $todo ) {
		$notes[] = array(
			'text'  => __( 'Usano parti di Events Manager che qui non esistono. Dopo il passaggio quelle parti restano vuote: sostituiscile.', 'ad-bricks-addons' ),
			'links' => $todo,
		);
	}
	if ( $echo ) {
		$notes[] = array(
			'text'  => __( 'Mostrano dati con funzioni scritte apposta per questo sito ({echo:...}). Se leggono Events Manager, sostituiscile con i tag del gruppo "SupermegaYeah Eventi": orario, luogo, indirizzo, giorno e colore ci sono già.', 'ad-bricks-addons' ),
			'links' => array_values( $echo ),
		);
	}
	if ( $fine ) {
		$notes[] = array(
			'text'  => __( 'Usano elenchi, cicli o codici di Events Manager. Dovrebbero continuare a funzionare, ma l\'aspetto può cambiare: dai un\'occhiata.', 'ad-bricks-addons' ),
			'links' => $fine,
		);
	}
	$page = (int) ad_em_option( 'events_page' );
	if ( $page && 'page' === get_post_type( $page ) ) {
		$notes[] = array(
			'text'  => __( 'Questa pagina la riempiva Events Manager. Se è vuota, dopo il passaggio mostra gli eventi in programma; altrimenti aggiungi l\'elemento "SupermegaYeah Eventi".', 'ad-bricks-addons' ),
			'links' => array(
				array(
					'name' => ad_events_plain( get_the_title( $page ) ),
					'url'  => (string) get_edit_post_link( $page, 'raw' ),
				),
			),
		);
	}
	return $notes;
}
