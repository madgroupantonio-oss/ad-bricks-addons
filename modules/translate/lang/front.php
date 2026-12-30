<?php
/**
 * Lato sito: testi, menu, selettore della lingua, segnali per i motori di ricerca.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- Testi del sito ---------- */

/** Vero quando i testi vanno mostrati nella lingua della visita. */
function ad_lang_texts_on() {
	return empty( $GLOBALS['ad_lang_raw'] ) && ( ad_lang_front() || ! empty( $GLOBALS['ad_lang_text'] ) );
}

foreach ( array( 'blogname', 'blogdescription', 'date_format', 'time_format' ) as $key ) {
	add_filter(
		'option_' . $key,
		function ( $value ) {
			return ad_lang_texts_on() ? ad_lang_t( $value ) : $value;
		}
	);
}

/** Testi scritti nelle impostazioni dei nostri moduli: email degli eventi e pagina di manutenzione. */
const AD_LANG_FIELDS = array( 'events_mail_subject', 'events_mail_text', 'events_reminder_subject', 'events_reminder_text', 'maintenance_title', 'maintenance_text' );

add_filter(
	'ad_addons_get',
	function ( $value, $key ) {
		return in_array( $key, AD_LANG_FIELDS, true ) && ad_lang_texts_on() ? ad_lang_t( $value ) : $value;
	},
	10,
	2
);

add_filter(
	'widget_title',
	function ( $text ) {
		return ad_lang_texts_on() ? ad_lang_t( $text ) : $text;
	},
	1
);

/** Widget: i testi si traducono, e ognuno può comparire in una lingua sola. */
add_filter(
	'widget_display_callback',
	function ( $instance, $widget ) {
		if ( ! is_array( $instance ) || ! ad_lang_front() ) {
			return $instance;
		}
		if ( ! empty( $instance['pll_lang'] ) && isset( ad_lang_list()[ $instance['pll_lang'] ] ) && ad_lang_current() !== $instance['pll_lang'] ) {
			return false;
		}
		foreach ( array( 'text', 'content' ) as $key ) {
			if ( isset( $instance[ $key ] ) ) {
				$instance[ $key ] = 'block' === $widget->id_base ? ad_lang_widget_block( $instance[ $key ] ) : ad_lang_t( $instance[ $key ] );
			}
		}
		return $instance;
	},
	10,
	2
);

/** Widget a blocchi: si traduce frase per frase, il codice dei blocchi non si tocca. */
function ad_lang_widget_block( $html ) {
	require_once dirname( __DIR__ ) . '/text.php';
	$lang = ad_lang_current();
	return ad_lang_default() === $lang ? $html : ad_tr_html( $html, 'w', fn( $path, $text, $kind ) => 'url' === $kind ? ad_lang_local_url( $text, $lang ) : ad_lang_t( $text ) );
}

/** Biografia dell'autore nella lingua della visita, negli stessi campi di Polylang. */
add_filter(
	'get_the_author_description',
	function ( $text, $user_id ) {
		$lang = ad_lang_front() ? ad_lang_current() : '';
		$own  = $lang && ad_lang_default() !== $lang ? (string) get_user_meta( $user_id, 'description_' . $lang, true ) : '';
		return '' !== $own ? $own : $text;
	},
	10,
	2
);

/** Testi delle scene a livelli. */
add_filter(
	'ad_scene_data',
	function ( $data ) {
		return ad_lang_texts_on() && ad_lang_default() !== ad_lang_current() ? ad_lang_scene( $data, 'ad_lang_t' ) : $data;
	}
);

/** Passa a $put ogni testo leggibile di una scena. */
function ad_lang_scene( $data, $put ) {
	foreach ( $data as $key => $value ) {
		if ( is_array( $value ) ) {
			$data[ $key ] = ad_lang_scene( $value, $put );
		} elseif ( is_string( $value ) && in_array( $key, array( 'text', 'alt', 'label', 'title' ), true ) && preg_match( '/\p{L}/u', $value ) ) {
			$data[ $key ] = $put( $value );
		}
	}
	return $data;
}

/* ---------- Menu ---------- */

add_filter(
	'wp_get_nav_menu_items',
	function ( $items, $menu ) {
		if ( ! ad_lang_front() || is_customize_preview() || ! empty( $GLOBALS['ad_lang_menu'] ) || doing_action( 'customize_register' ) ) {
			return $items;
		}
		$lang = ad_lang_current();
		$own  = (int) ( ad_lang_option( 'menus' )[ $menu->term_id ][ $lang ] ?? 0 );
		if ( $own && $own !== (int) $menu->term_id && is_nav_menu( $own ) ) {
			$GLOBALS['ad_lang_menu'] = true;
			$items                   = wp_get_nav_menu_items( $own );
			$GLOBALS['ad_lang_menu'] = false;
			$items                   = $items ? $items : array();
		}
		return ad_lang_menu_switcher( ad_lang_menu_items( $items, $lang ), $lang );
	},
	20,
	2
);

/** Legge in poche richieste le traduzioni di molti contenuti, invece di cercarle una per una. */
function ad_lang_prime( $ids, $lang ) {
	$ids = array_filter( array_map( 'absint', $ids ) );
	if ( count( $ids ) < 2 ) {
		return;
	}
	_prime_post_caches( $ids, true, false );
	$to = array();
	foreach ( $ids as $id ) {
		$to[] = ad_lang_get( $id, $lang );
	}
	_prime_post_caches( array_filter( $to ), true, false );
}

/** Voci portate nella lingua: link e titolo della traduzione. Senza traduzione online la voce non compare. */
function ad_lang_menu_items( $items, $lang ) {
	$out  = array();
	$gone = array();
	ad_lang_prime( wp_list_pluck( wp_list_filter( (array) $items, array( 'type' => 'post_type' ) ), 'object_id' ), $lang );
	foreach ( (array) $items as $item ) {
		if ( in_array( (int) $item->menu_item_parent, $gone, true ) ) {
			$gone[] = (int) $item->db_id;
			continue;
		}
		$kind = array(
			'post_type' => 'post',
			'taxonomy'  => 'term',
		)[ $item->type ] ?? '';
		$known = $kind && ( 'post' === $kind ? ad_lang_is_type( $item->object ) : ad_lang_is_tax( $item->object ) );
		$own   = $known ? ad_lang_of( $item->object_id, $kind ) : '';
		if ( $own && $own !== $lang ) {
			$to  = ad_lang_get( $item->object_id, $lang, $kind );
			$new = $to ? ( 'post' === $kind ? ad_lang_live( $item->object_id, $lang ) : get_term( $to, $item->object ) ) : null;
			if ( ! $new || is_wp_error( $new ) ) {
				$gone[] = (int) $item->db_id;
				continue;
			}
			$item            = clone $item;
			$label           = trim( (string) $item->post_title );
			$item->object_id = (string) $to;
			$item->url       = 'post' === $kind ? get_permalink( $new ) : get_term_link( $new );
			$item->title     = '' === $label ? ( 'post' === $kind ? get_the_title( $new ) : $new->name ) : ad_lang_t( $item->title, $lang );
		} elseif ( ! $known && ad_lang_default() !== $lang ) {
			$item        = clone $item;
			$item->title = ad_lang_t( $item->title, $lang );
			if ( 'post_type_archive' === $item->type ) {
				$item->url = ad_lang_url( $item->url, $lang );
			} elseif ( '#pll_switcher' !== $item->url ) {
				$item->url = ad_lang_local_url( $item->url, $lang );
			}
		}
		if ( ad_lang_default() !== $lang && ! empty( $item->attr_title ) ) {
			$item->attr_title = ad_lang_t( $item->attr_title, $lang );
		}
		$out[] = $item;
	}
	return $out;
}

/** Un link interno porta alla pagina tradotta, se esiste ed è online. */
function ad_lang_local_url( $url, $lang ) {
	if ( ! is_string( $url ) || '' === $url || '#' === $url[0] || 0 === strpos( $url, '//' ) ) {
		return $url;
	}
	$full  = '/' === $url[0] ? preg_replace( '#^(https?://[^/]+).*#', '$1', ad_lang_root() ) . $url : $url;
	$parts = preg_match( '#^https?://#i', $full ) ? ad_lang_split( $full ) : null;
	if ( ! $parts || $parts[0] === $lang ) {
		return $url;
	}
	list( $path, $end ) = array_pad( preg_split( '/(?=[?#])/', $parts[1], 2 ), 2, '' );
	if ( '' === trim( $path, '/' ) ) {
		$front = 'page' === get_option( 'show_on_front' ) ? (int) ad_lang_raw_option( 'page_on_front' ) : 0;
		return ! $front || ad_lang_live( $front, $lang ) ? ad_lang_url( $full, $lang ) : $url;
	}
	if ( preg_match( '#\.[a-z0-9]{2,5}$#i', $path ) ) {
		return $url;
	}
	$id = url_to_postid( $full );
	$to = $id ? ad_lang_live( $id, $lang ) : null;
	return $to ? get_permalink( $to ) . $end : $url;
}

/** Voce "Selettore della lingua" del menu: diventa una voce per lingua, o un sottomenu. */
function ad_lang_menu_switcher( $items, $lang ) {
	$out   = array();
	$order = 0;
	foreach ( $items as $item ) {
		$item->menu_order = ++$order;
		$set              = '#pll_switcher' === $item->url ? get_post_meta( $item->db_id, '_pll_menu_item', true ) : null;
		if ( null === $set ) {
			$out[] = $item;
			continue;
		}
		$set   = is_array( $set ) ? $set : array();
		$drop  = ! empty( $set['dropdown'] ) || 'dropdown' === ( $set['layout'] ?? '' );
		$langs = ad_lang_choices( ! empty( $set['hide_if_no_translation'] ) );
		if ( count( $langs ) < 2 ) {
			// Ai visitatori niente; a chi gestisce il sito si dice perché manca e dove rimediare.
			foreach ( current_user_can( 'edit_theme_options' ) ? ad_lang_hidden() : array() as $slug => $one ) {
				$new             = clone $item;
				$new->ID         = $item->ID . '-' . $slug;
				/* translators: %s: nome della lingua */
				$new->title      = esc_html( sprintf( __( '%s: home non online', 'ad-bricks-addons' ), $one['name'] ) );
				$new->attr_title = $one['text'] . ' ' . __( 'Questo avviso lo vedi solo tu.', 'ad-bricks-addons' );
				$new->url        = $one['url'];
				$new->menu_order = ++$order;
				$out[]           = $new;
			}
			continue;
		}
		$label = function ( $one ) use ( $set ) {
			$how  = $set['show_labels'] ?? ( ! isset( $set['show_names'] ) || $set['show_names'] ? 'names' : '' );
			$name = 'names' === $how || ( ! $how && empty( $set['show_flags'] ) ) ? '<span lang="' . esc_attr( $one['tag'] ) . '">' . esc_html( $one['name'] ) . '</span>' : ( 'codes' === $how ? '<abbr title="' . esc_attr( $one['name'] ) . '">' . esc_html( strtoupper( $one['slug'] ) ) . '</abbr>' : '<span class="screen-reader-text">' . esc_html( $one['name'] ) . '</span>' );
			return ( ! empty( $set['show_flags'] ) ? ad_lang_flag( $one['flag'] ) . ' ' : '' ) . $name;
		};
		if ( $drop ) {
			$item->title   = $label( $langs[ $lang ] );
			$item->url     = $langs[ $lang ]['url'];
			$item->classes = array_merge( (array) $item->classes, array( 'ad-lang-parent', 'menu-item-has-children' ) );
			$out[]         = $item;
		}
		foreach ( $langs as $slug => $one ) {
			if ( $slug === $lang && ( $drop || ! empty( $set['hide_current'] ) ) ) {
				continue;
			}
			$new             = clone $item;
			$new->ID         = $item->ID . '-' . $slug;
			$new->title      = $label( $one );
			$new->url        = $one['url'];
			$new->ad_lang    = $one['tag'];
			$new->classes    = array( 'ad-lang-item', 'lang-item-' . $slug );
			$new->menu_order = ++$order;
			if ( $slug === $lang ) {
				$new->classes[] = 'current-lang';
			}
			if ( $drop ) {
				$new->menu_item_parent = $item->db_id;
				$new->db_id            = 0;
			}
			$out[] = $new;
		}
	}
	return $out;
}

add_filter(
	'nav_menu_link_attributes',
	function ( $attrs, $item ) {
		if ( isset( $item->ad_lang ) ) {
			$attrs['hreflang'] = $item->ad_lang;
			unset( $attrs['aria-current'] );
			if ( in_array( 'current-lang', (array) $item->classes, true ) ) {
				$attrs['aria-current'] = 'true';
			}
		}
		return $attrs;
	},
	10,
	2
);

/** Blocco Navigazione: una voce portata nella lingua, con le sue sottovoci. Null se la pagina non è tradotta. */
function ad_lang_nav_block( $block ) {
	if ( in_array( $block['blockName'] ?? '', array( 'core/navigation-link', 'core/navigation-submenu' ), true ) ) {
		$lang  = ad_lang_current();
		$attrs = $block['attrs'];
		$kind  = 'taxonomy' === ( $attrs['kind'] ?? '' ) ? 'term' : 'post';
		$own   = empty( $attrs['id'] ) ? '' : ad_lang_of( $attrs['id'], $kind );
		if ( $own && $own !== $lang ) {
			$to  = ad_lang_get( $attrs['id'], $lang, $kind );
			$new = $to ? ( 'post' === $kind ? ad_lang_live( $attrs['id'], $lang ) : get_term( $to ) ) : null;
			if ( ! $new || is_wp_error( $new ) ) {
				return null;
			}
			$old            = 'post' === $kind ? get_the_title( $attrs['id'] ) : get_term( $attrs['id'] )->name;
			$label          = (string) ( $attrs['label'] ?? '' );
			$attrs['label'] = '' === $label || wp_strip_all_tags( $label ) === wp_strip_all_tags( $old ) ? ( 'post' === $kind ? get_the_title( $new ) : $new->name ) : ad_lang_t( $label );
			$attrs['id']    = $to;
			$attrs['url']   = 'post' === $kind ? get_permalink( $new ) : get_term_link( $new );
		} elseif ( ! $own && ad_lang_default() !== $lang ) {
			$attrs['label'] = ad_lang_t( (string) ( $attrs['label'] ?? '' ) );
			$attrs['url']   = ad_lang_local_url( (string) ( $attrs['url'] ?? '' ), $lang );
		}
		$block['attrs'] = $attrs;
	}
	if ( ! empty( $block['innerBlocks'] ) ) {
		$inner = array();
		$parts = array();
		$n     = 0;
		foreach ( $block['innerContent'] as $part ) {
			if ( null === $part ) {
				$one = ad_lang_nav_block( $block['innerBlocks'][ $n++ ] );
				if ( ! $one ) {
					continue;
				}
				$inner[] = $one;
			}
			$parts[] = $part;
		}
		$block['innerBlocks']  = $inner;
		$block['innerContent'] = $parts;
	}
	return $block;
}

add_filter(
	'block_core_navigation_render_inner_blocks',
	function ( $blocks ) {
		if ( ! ad_lang_front() || ! $blocks instanceof WP_Block_List ) {
			return $blocks;
		}
		$parsed  = array();
		$context = array();
		foreach ( $blocks as $block ) {
			$parsed[] = ad_lang_nav_block( $block->parsed_block );
			$context += $block->context;
		}
		return new WP_Block_List( array_values( array_filter( $parsed ) ), $context );
	}
);

/* ---------- Selettore ---------- */

/** Traduzioni della pagina che si sta guardando: codice => indirizzo. Solo quelle online. */
function ad_lang_page_urls() {
	static $found = null;
	if ( null !== $found ) {
		return $found;
	}
	if ( ! did_action( 'wp' ) ) {
		return array();
	}
	$found = array();
	$langs = array_keys( ad_lang_list() );
	$here  = ad_lang_current();
	if ( is_404() || is_search() ) {
		return $found;
	}
	if ( is_front_page() && ! is_singular() && ! is_home() ) {
		return $found;
	}
	if ( is_front_page() && is_home() ) {
		foreach ( $langs as $lang ) {
			$found[ $lang ] = ad_lang_home( $lang );
		}
	} elseif ( is_singular() || is_home() ) {
		$id = get_queried_object_id();
		if ( $id && ad_lang_is_type( (string) get_post_type( $id ) ) ) {
			foreach ( $langs as $lang ) {
				$post = $lang === $here && ad_lang_of( $id ) === $here ? get_post( $id ) : ad_lang_live( $id, $lang );
				if ( $post ) {
					$found[ $lang ] = get_permalink( $post );
				}
			}
		}
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$term = get_queried_object();
		if ( $term instanceof WP_Term && ad_lang_is_tax( $term->taxonomy ) ) {
			foreach ( ad_lang_links( $term->term_id, 'term' ) as $lang => $id ) {
				$to = get_term( $id );
				if ( $to instanceof WP_Term && ( $to->count || $lang === $here ) ) {
					$found[ $lang ] = get_term_link( $to );
				}
			}
		}
	} elseif ( is_post_type_archive() || is_date() || is_author() ) {
		$bare = is_paged() ? preg_replace( '#/page/\d+/?#', '/', ad_lang_here() ) : ad_lang_here();
		if ( ! is_post_type_archive() || ad_lang_is_type( (string) current( (array) get_query_var( 'post_type' ) ) ) ) {
			foreach ( $langs as $lang ) {
				$found[ $lang ] = strtok( ad_lang_url( $bare, $lang ), '?' );
			}
		}
	}
	return $found;
}

/**
 * Lingue da mostrare nel selettore. Dove manca la traduzione si va alla home di quella lingua;
 * se non è online nemmeno la home, la lingua non è ancora pronta e non compare.
 */
function ad_lang_choices( $only_translated = false ) {
	$urls  = ad_lang_page_urls();
	$front = 'page' === get_option( 'show_on_front' ) ? (int) ad_lang_raw_option( 'page_on_front' ) : 0;
	$out   = array();
	// Mentre si costruisce la pagina si vedono tutte, anche quelle con la home ancora in bozza.
	$all = ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ad_addons_is_builder();
	foreach ( ad_lang_list() as $slug => $lang ) {
		if ( ! $all && ad_lang_current() !== $slug && ! isset( $urls[ $slug ] ) && ( $only_translated || ( $front && ad_lang_default() !== $slug && ! ad_lang_live( $front, $slug ) ) ) ) {
			continue;
		}
		$out[ $slug ] = array(
			'slug' => $slug,
			'name' => $lang['name'],
			'flag' => $lang['flag'],
			'tag'  => str_replace( '_', '-', $lang['locale'] ),
			'url'  => $urls[ $slug ] ?? ad_lang_home( $slug ),
			'here' => ad_lang_current() === $slug,
		);
	}
	return $out;
}

function ad_lang_flag( $code ) {
	$code = sanitize_key( $code );
	return $code && is_readable( AD_ADDONS_DIR . "assets/flags/$code.svg" ) ? '<img class="ad-flag" src="' . esc_url( AD_ADDONS_URL . "assets/flags/$code.svg" ) . '" alt="" width="18" height="12" style="display:inline-block;width:18px;height:12px;vertical-align:baseline">' : '';
}

/** Opzioni del selettore, uguali per codice, blocco, widget ed elemento di Bricks. */
function ad_lang_switcher_options() {
	return array(
		'menu'          => array( __( 'Menu a tendina', 'ad-bricks-addons' ), false ),
		'bandiere'      => array( __( 'Mostra le bandiere', 'ad-bricks-addons' ), false ),
		'nomi'          => array( __( 'Mostra i nomi', 'ad-bricks-addons' ), true ),
		'codici'        => array( __( 'Codici al posto dei nomi (IT, EN)', 'ad-bricks-addons' ), false ),
		'senza_attuale' => array( __( 'Nascondi la lingua della pagina', 'ad-bricks-addons' ), false ),
		'solo_tradotte' => array( __( 'Nascondi le lingue senza traduzione', 'ad-bricks-addons' ), false ),
	);
}

function ad_lang_switcher( $set = array() ) {
	$on = array();
	foreach ( ad_lang_switcher_options() as $key => $option ) {
		$on[ $key ] = isset( $set[ $key ] ) ? filter_var( $set[ $key ], FILTER_VALIDATE_BOOLEAN ) : $option[1];
	}
	$langs = ad_lang_on() ? ad_lang_choices( $on['solo_tradotte'] ) : array();
	if ( count( $langs ) < 2 ) {
		$why = '';
		foreach ( ad_lang_on() && current_user_can( 'edit_theme_options' ) ? ad_lang_hidden() : array() as $one ) {
			$why .= '<p>' . esc_html( $one['text'] ) . ' <a href="' . esc_url( $one['url'] ) . '">' . esc_html( $one['action'] ) . '</a></p>';
		}
		return $why ? '<div class="ad-lingue-why" style="padding:8px 12px;border:1px dashed currentColor;font-size:13px;line-height:1.5">' . $why . '<p>' . esc_html__( 'Questo avviso lo vedi solo tu.', 'ad-bricks-addons' ) . '</p></div>' : '';
	}
	$here  = $langs[ ad_lang_current() ] ?? reset( $langs );
	$label = function ( $slug, $one ) use ( $on ) {
		$flag = $on['bandiere'] ? ad_lang_flag( $one['flag'] ) : '';
		if ( $on['codici'] ) {
			$name = '<abbr title="' . esc_attr( $one['name'] ) . '" style="text-decoration:none">' . esc_html( strtoupper( $slug ) ) . '</abbr>';
		} else {
			$name = $on['nomi'] || ! $flag ? '<span>' . esc_html( $one['name'] ) . '</span>' : '<span class="screen-reader-text" style="position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)">' . esc_html( $one['name'] ) . '</span>';
		}
		return trim( $flag . ' ' . $name );
	};
	$out = '';
	foreach ( $langs as $slug => $one ) {
		if ( $one['here'] && ( $on['senza_attuale'] || $on['menu'] ) ) {
			continue;
		}
		$out .= '<li><a href="' . esc_url( $one['url'] ) . '" lang="' . esc_attr( $one['tag'] ) . '" hreflang="' . esc_attr( $one['tag'] ) . '"' . ( $one['here'] ? ' aria-current="true"' : '' ) . '>' . $label( $slug, $one ) . '</a></li>';
	}
	$out = '<ul>' . $out . '</ul>';
	if ( $on['menu'] ) {
		$slug = (string) array_search( $here, $langs, true );
		$out  = '<details><summary>' . $label( $slug, $here ) . '</summary>' . $out . '</details>';
	}
	return '<nav class="ad-lingue' . ( $on['menu'] ? ' is-menu' : '' ) . '" aria-label="' . esc_attr__( 'Lingua', 'ad-bricks-addons' ) . '">' . $out . '</nav>';
}

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_register_style( 'ad-lingue', AD_ADDONS_URL . 'modules/translate/lang/switcher.css', array(), AD_ADDONS_VERSION );
		wp_register_script( 'ad-lingue', AD_ADDONS_URL . 'modules/translate/lang/switcher.js', array(), AD_ADDONS_VERSION, array( 'strategy' => 'defer' ) );
	},
	5
);

/** Selettore con il suo stile, caricato solo dove serve. */
function ad_lang_render_switcher( $set ) {
	$html = ad_lang_switcher( (array) $set );
	if ( $html ) {
		wp_enqueue_style( 'ad-lingue' );
		wp_enqueue_script( 'ad-lingue' );
	}
	return $html;
}

/* ---------- Motori di ricerca ---------- */

/** Codici per hreflang: "it"; con due inglesi "en-US" e "en-GB". */
function ad_lang_codes() {
	$out   = array();
	$count = array_count_values( array_map( fn( $lang ) => strtok( strtolower( $lang['locale'] ), '_' ), ad_lang_list() ) );
	foreach ( ad_lang_list() as $slug => $lang ) {
		$parts        = explode( '_', $lang['locale'] );
		$short        = strtolower( $parts[0] );
		$out[ $slug ] = $count[ $short ] > 1 && isset( $parts[1] ) ? $short . '-' . strtoupper( $parts[1] ) : $short;
		// Il cinese si distingue per scrittura.
		if ( 'zh' === $short && $count[ $short ] > 1 ) {
			$out[ $slug ] = in_array( $parts[1] ?? '', array( 'TW', 'HK' ), true ) ? 'zh-Hant' : 'zh-Hans';
		}
	}
	return $out;
}

/** Versioni della pagina da dichiarare ai motori: solo online e non nascoste. */
function ad_lang_alternates() {
	if ( is_paged() || is_404() || is_search() || ( function_exists( 'ad_seo_is_noindex' ) && ad_seo_is_noindex() ) ) {
		return array();
	}
	$urls = ad_lang_page_urls();
	if ( is_singular() || ( is_home() && ! is_front_page() ) ) {
		foreach ( ad_lang_links( get_queried_object_id() ) as $lang => $id ) {
			if ( get_post_meta( $id, '_ad_seo_noindex', true ) ) {
				unset( $urls[ $lang ] );
			}
		}
	}
	return count( $urls ) > 1 && isset( $urls[ ad_lang_current() ] ) ? $urls : array();
}

add_action(
	'wp_head',
	function () {
		$urls = ad_lang_front() ? ad_lang_alternates() : array();
		foreach ( array_intersect_key( ad_lang_codes(), $urls ) as $lang => $code ) {
			echo '<link rel="alternate" hreflang="' . esc_attr( $code ) . '" href="' . esc_url( $urls[ $lang ] ) . '">' . "\n";
		}
		if ( isset( $urls[ ad_lang_default() ] ) ) {
			echo '<link rel="alternate" hreflang="x-default" href="' . esc_url( $urls[ ad_lang_default() ] ) . '">' . "\n";
		}
	},
	1
);

/** Sitemap: tutte le lingue insieme. Senza una home statica si aggiungono le home delle altre lingue. */
add_action(
	'wp_sitemaps_init',
	function () {
		if ( 'posts' === get_option( 'show_on_front' ) && class_exists( 'WP_Sitemaps_Provider' ) ) {
			require_once __DIR__ . '/sitemap.php';
			wp_register_sitemap_provider( 'lingue', new AD_Lang_Sitemap() );
		}
	}
);

add_filter(
	'ad_home_url',
	function ( $url, $post_id ) {
		$lang = ad_lang_of( $post_id );
		return $lang ? ad_lang_home( $lang ) : $url;
	},
	10,
	2
);

/* ---------- Scritte dei nostri moduli ---------- */

/** Testi visti sulle pagine tradotte e ancora senza traduzione: finiscono nel pannello, sotto "Testi del sito". */
function ad_lang_seen( $text, $group ) {
	static $new = array();
	static $old = null;
	if ( null === $old ) {
		$old = (array) get_option( 'ad_lang_seen', array() );
		add_action(
			'shutdown',
			function () use ( &$new, &$old ) {
				if ( $new && count( $old ) < 400 ) {
					update_option( 'ad_lang_seen', array_slice( $old + $new, 0, 400, true ), false );
				}
			}
		);
	}
	if ( '' !== $text && strlen( $text ) < 2000 && ! isset( $old[ $text ] ) ) {
		$new[ $text ] = $group;
	}
}

/** Il plugin è scritto in italiano: bottoni e avvisi si traducono come gli altri testi del sito. */
function ad_lang_gettext( $translated, $text ) {
	if ( $translated !== $text || ! ad_lang_texts_on() || ad_lang_default() === ad_lang_current() || ! did_action( 'wp_loaded' ) || 0 === strpos( ad_lang_list()[ ad_lang_current() ]['locale'], 'it' ) ) {
		return $translated;
	}
	$to = ad_lang_t( $text );
	// L'inglese è già nel plugin: arriva dopo, e qui non serve chiederlo.
	if ( $to === $text && 0 === strpos( ad_lang_list()[ ad_lang_current() ]['locale'], 'en' ) && isset( ad_addons_english_words()[ $text ] ) ) {
		return ad_addons_english_words()[ $text ];
	}
	if ( $to === $text && ( did_action( 'wp' ) || defined( 'REST_REQUEST' ) ) && preg_match( '/\p{L}{2}/u', $text ) ) {
		ad_lang_seen( $text, 'Scritte del plugin' );
	}
	return $to;
}
add_filter( 'gettext_ad-bricks-addons', 'ad_lang_gettext', 10, 2 );
add_filter(
	'ngettext_ad-bricks-addons',
	function ( $translated, $single, $plural, $number ) {
		return ad_lang_gettext( $translated, 1 === (int) $number ? $single : $plural );
	},
	10,
	4
);
