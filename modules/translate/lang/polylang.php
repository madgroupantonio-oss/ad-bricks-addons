<?php
/**
 * Passaggio da Polylang a noi e ritorno. Lingue, traduzioni e testi sono già in comune:
 * qui si riportano solo le impostazioni e i menu.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( 'own' === ad_lang_engine() ) {
	ad_lang_from_polylang();
}

/** Impronta delle impostazioni di Polylang: se cambia, l'ha usato qualcuno dopo di noi. */
function ad_lang_polylang_mark( $options ) {
	unset( $options['version'], $options['previous_version'], $options['first_activation'] );
	ksort( $options );
	return md5( wp_json_encode( $options ) );
}

/** Legge le impostazioni di Polylang la prima volta, o se nel frattempo Polylang è stato usato di nuovo. */
function ad_lang_from_polylang() {
	$theirs = get_option( 'polylang' );
	if ( ! is_array( $theirs ) || empty( $theirs['default_lang'] ) ) {
		return;
	}
	$mark = ad_lang_polylang_mark( $theirs );
	$ours = ad_lang_options();
	if ( ( $ours['mark'] ?? '' ) === $mark ) {
		return;
	}
	$pick = function ( $key ) use ( $theirs ) {
		return array_values( array_filter( (array) ( $theirs[ $key ] ?? array() ), 'is_string' ) );
	};
	$sync = $pick( 'sync' );
	$menus = $ours['menus'];
	foreach ( (array) ( $theirs['nav_menus'] ?? array() ) as $theme => $places ) {
		$used = 'x' === $theme ? array() : (array) get_option( 'theme_mods_' . $theme );
		foreach ( (array) $places as $place => $map ) {
			$main = (int) ( $map[ $theirs['default_lang'] ] ?? 0 );
			$main = $main ? $main : (int) ( $used['nav_menu_locations'][ $place ] ?? 0 );
			foreach ( $main ? (array) $map : array() as $lang => $menu ) {
				if ( $menu && $lang !== $theirs['default_lang'] && (int) $menu !== $main ) {
					$menus[ $main ][ $lang ] = (int) $menu;
				}
			}
		}
	}
	update_option(
		'ad_lang',
		array_merge(
			$ours,
			array(
				'mark'         => $mark,
				'default'      => $theirs['default_lang'],
				'hide_default' => ! empty( $theirs['hide_default'] ),
				'mode'         => in_array( (int) ( $theirs['force_lang'] ?? 1 ), array( 2, 3 ), true ) ? 'domain' : 'dir',
				'base'         => isset( $theirs['rewrite'] ) && ! $theirs['rewrite'] ? 'language/' : '',
				'domains'      => ad_lang_polylang_domains( $theirs ),
				'browser'      => ! empty( $theirs['browser'] ),
				'types'        => $pick( 'post_types' ),
				'taxonomies'   => $pick( 'taxonomies' ),
				'sync'         => array_values( array_diff( $sync, array( 'post_meta' ) ) ),
				'menus'        => $menus,
			)
		),
		true
	);
	ad_lang_refresh();
}

/** Con i sottodomini Polylang usa il codice della lingua davanti al dominio del sito. */
function ad_lang_polylang_domains( $theirs ) {
	$out = array();
	if ( 3 === (int) ( $theirs['force_lang'] ?? 1 ) ) {
		foreach ( (array) ( $theirs['domains'] ?? array() ) as $lang => $url ) {
			$out[ $lang ] = untrailingslashit( esc_url_raw( $url ) );
		}
	} elseif ( 2 === (int) ( $theirs['force_lang'] ?? 1 ) ) {
		foreach ( array_keys( ad_lang_refresh() ) as $lang ) {
			if ( $lang !== $theirs['default_lang'] ) {
				$out[ $lang ] = untrailingslashit( preg_replace( '#://(www\.)?#', '://' . $lang . '.', (string) get_option( 'home' ), 1 ) );
			}
		}
	}
	return $out;
}

/** Tiene pronte le impostazioni di Polylang: se lo installi, trova tutto al suo posto. */
function ad_lang_to_polylang() {
	$ours = ad_lang_options();
	if ( 'own' !== ad_lang_engine() || ! $ours['list'] ) {
		return;
	}
	$theirs = get_option( 'polylang' );
	$theirs = is_array( $theirs ) ? $theirs : array();
	$places = (array) get_theme_mod( 'nav_menu_locations', array() );
	$nav    = array();
	foreach ( $places as $place => $menu ) {
		if ( $menu ) {
			$nav[ $place ] = array_filter( array( $ours['default'] => (int) $menu ) + (array) ( $ours['menus'][ $menu ] ?? array() ) );
		}
	}
	$all                       = (array) ( $theirs['nav_menus'] ?? array() );
	$all[ get_stylesheet() ]   = $nav;
	$domains                   = $ours['domains'];
	$domains[ $ours['default'] ] = (string) get_option( 'home' );
	$new                       = array_merge(
		$theirs,
		array(
			'default_lang'  => $ours['default'],
			'hide_default'  => (bool) $ours['hide_default'],
			'force_lang'    => 'domain' === $ours['mode'] ? 3 : 1,
			'domains'       => 'domain' === $ours['mode'] ? $domains : array(),
			'rewrite'       => ! $ours['base'],
			'redirect_lang' => true,
			'browser'       => (bool) $ours['browser'],
			'media_support' => false,
			'post_types'    => array_values( array_diff( array_unique( array_merge( $ours['types'], array_filter( array( 'ad_event', 'bricks_template' ), 'post_type_exists' ) ) ), array( 'post', 'page', 'wp_block' ) ) ),
			'taxonomies'    => array_values( array_diff( array_unique( array_merge( $ours['taxonomies'], array_filter( array( 'ad_event_cat', 'ad_event_tag' ), 'taxonomy_exists' ) ) ), array( 'category', 'post_tag' ) ) ),
			'sync'          => array_values( $ours['sync'] ),
			'nav_menus'     => $all,
		)
	);
	delete_transient( 'pll_languages_list' );
	if ( $new !== $theirs ) {
		update_option( 'polylang', $new );
	}
	$ours['mark'] = ad_lang_polylang_mark( $new );
	update_option( 'ad_lang', $ours, true );
}

/**
 * Prepara il ritorno a Polylang: ogni contenuto con la sua lingua e un menu vero per ogni lingua,
 * perché Polylang non traduce i menu da solo.
 *
 * @return array Cosa è stato fatto: contenuti rimasti senza lingua e menu creati.
 */
function ad_lang_prepare_polylang() {
	do {
		$left = ad_lang_orphans( true );
		$same = isset( $before ) && $before === $left;
		$before = $left;
	} while ( $left && ! $same );
	$options = ad_lang_options();
	$made    = array();
	foreach ( array_unique( array_filter( (array) get_theme_mod( 'nav_menu_locations', array() ) ) ) as $menu_id ) {
		$menu = wp_get_nav_menu_object( $menu_id );
		foreach ( $menu ? array_keys( ad_lang_list() ) : array() as $lang ) {
			if ( ad_lang_default() === $lang || ! empty( $options['menus'][ $menu_id ][ $lang ] ) ) {
				continue;
			}
			// Le voci come sono nel menu, senza passare dal filtro che apre il selettore.
			$GLOBALS['ad_lang_menu'] = true;
			$items                   = ad_lang_in( $lang, fn() => ad_lang_menu_items( wp_get_nav_menu_items( $menu_id ), $lang ) );
			$GLOBALS['ad_lang_menu'] = false;
			if ( ! $items ) {
				continue;
			}
			$new = wp_create_nav_menu( $menu->name . ' (' . strtoupper( $lang ) . ')' );
			if ( is_wp_error( $new ) ) {
				continue;
			}
			$ids = array();
			foreach ( $items as $item ) {
				$id = wp_update_nav_menu_item(
					$new,
					0,
					wp_slash(
						array(
							'menu-item-object-id'   => $item->object_id,
							'menu-item-object'      => $item->object,
							'menu-item-parent-id'   => $ids[ $item->menu_item_parent ] ?? 0,
							'menu-item-type'        => $item->type,
							'menu-item-title'       => $item->title,
							'menu-item-url'         => $item->url,
							'menu-item-description' => $item->description,
							'menu-item-attr-title'  => $item->attr_title,
							'menu-item-target'      => $item->target,
							'menu-item-classes'     => implode( ' ', (array) $item->classes ),
							'menu-item-xfn'         => $item->xfn,
							'menu-item-status'      => 'publish',
						)
					)
				);
				if ( ! is_wp_error( $id ) ) {
					$ids[ $item->db_id ] = $id;
					$switcher            = get_post_meta( $item->db_id, '_pll_menu_item', true );
					if ( $switcher ) {
						update_post_meta( $id, '_pll_menu_item', $switcher );
					}
				}
			}
			$options['menus'][ $menu_id ][ $lang ] = (int) $new;
			$made[]                                = $menu->name . ' (' . strtoupper( $lang ) . ')';
		}
	}
	ad_lang_save_options( array( 'menus' => $options['menus'] ) );
	return array(
		'left'  => $left,
		'menus' => $made,
	);
}
