<?php
/**
 * Dati e azioni delle schede Lingue, Menu e Testi del sito.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ad_lang_register_routes() {
	$admin = function () {
		return current_user_can( 'manage_options' ) && 'own' === ad_lang_engine();
	};
	$ready = function () use ( $admin ) {
		return $admin() && ad_lang_on();
	};
	foreach ( array(
		array( '', 'GET', 'ad_lang_state', $admin ),
		array( '/setup', 'POST', 'ad_lang_rest_setup', $admin ),
		array( '/language', 'POST', 'ad_lang_rest_language', $ready ),
		array( '/remove', 'POST', 'ad_lang_rest_remove', $ready ),
		array( '/options', 'POST', 'ad_lang_rest_options', $ready ),
		array( '/assign', 'POST', 'ad_lang_rest_assign', $ready ),
		array( '/strings', 'GET', 'ad_lang_rest_strings', $ready ),
		array( '/strings', 'POST', 'ad_lang_rest_save_strings', $ready ),
		array( '/strings/run', 'POST', 'ad_lang_rest_run_strings', $ready ),
		array( '/polylang', 'POST', 'ad_lang_rest_polylang', $ready ),
	) as $route ) {
		register_rest_route(
			'ad-addons/v1',
			'/lang' . $route[0],
			array(
				'methods'             => $route[1],
				'callback'            => $route[2],
				'permission_callback' => $route[3],
			)
		);
	}
}

/** Tutto quello che serve al pannello. */
function ad_lang_state() {
	global $wpdb;
	$catalog = array();
	foreach ( require __DIR__ . '/catalog.php' as $locale => $row ) {
		$catalog[] = array(
			'locale' => $locale,
			'slug'   => $row[0],
			'name'   => $row[1],
			'flag'   => $row[2],
			'rtl'    => ! empty( $row[3] ),
		);
	}
	$options = ad_lang_options();
	$langs   = array();
	$hidden  = ad_lang_hidden();
	foreach ( ad_lang_list() as $slug => $lang ) {
		$langs[] = array(
			'slug'   => $slug,
			'name'   => $lang['name'],
			'locale' => $lang['locale'],
			'flag'   => $lang['flag'],
			'rtl'    => $lang['rtl'],
			'hidden' => $hidden[ $slug ] ?? null,
			'home'   => function_exists( 'ad_lang_home' ) ? ad_lang_home( $slug ) : '',
			'posts'  => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->term_relationships} r INNER JOIN {$wpdb->posts} p ON p.ID = r.object_id WHERE r.term_taxonomy_id = %d AND p.post_status NOT IN ('auto-draft', 'trash', 'inherit')", $lang['tt'] ) ),
			'pack'   => 'en_US' === $lang['locale'] || in_array( $lang['locale'], get_available_languages(), true ),
		);
	}
	$types = array();
	foreach ( get_post_types( array( 'show_ui' => true ), 'objects' ) as $type ) {
		if ( ! in_array( $type->name, array( 'post', 'page', 'attachment', 'ad_event', 'ad_scene', 'bricks_template', 'bricks_fonts' ), true ) && 0 !== strpos( $type->name, 'wp_' ) && 0 !== strpos( $type->name, 'acf-' ) ) {
			$types[ $type->name ] = $type->labels->name;
		}
	}
	$taxonomies = array();
	foreach ( get_taxonomies( array( 'show_ui' => true ), 'objects' ) as $tax ) {
		if ( ! in_array( $tax->name, array( 'category', 'post_tag', 'ad_event_cat', 'ad_event_tag', 'link_category', 'template_tag', 'template_bundle' ), true ) && 0 !== strpos( $tax->name, 'wp_' ) ) {
			$taxonomies[ $tax->name ] = $tax->labels->name;
		}
	}
	$menus = array();
	foreach ( wp_get_nav_menus() as $menu ) {
		$menus[] = array(
			'id'   => $menu->term_id,
			'name' => $menu->name,
			'to'   => (object) ( $options['menus'][ $menu->term_id ] ?? array() ),
		);
	}
	$plugins = array_filter( array_keys( get_option( 'active_plugins', array() ) ? array_flip( get_option( 'active_plugins' ) ) : array() ), fn( $file ) => false !== strpos( $file, 'polylang' ) );
	return array(
		'langs'      => $langs,
		'default'    => $options['default'],
		'locale'     => ad_lang_site_locale(),
		'catalog'    => $catalog,
		'flags'      => AD_ADDONS_URL . 'assets/flags/',
		'home'       => untrailingslashit( get_option( 'home' ) ),
		'pretty'     => (bool) get_option( 'permalink_structure' ),
		'permalinks' => admin_url( 'options-permalink.php' ),
		'options'    => array(
			'hide_default' => (bool) $options['hide_default'],
			'mode'         => $options['mode'],
			'domains'      => (object) $options['domains'],
			'browser'      => (bool) $options['browser'],
			'types'        => $options['types'],
			'taxonomies'   => $options['taxonomies'],
			'sync'         => $options['sync'],
			'sync_meta'    => implode( "\n", $options['sync_meta'] ),
		),
		'types'      => (object) $types,
		'taxonomies' => (object) $taxonomies,
		'sync'       => ad_lang_sync_fields(),
		'menus'      => $menus,
		'templates'  => ad_lang_templates(),
		'lost'       => ad_lang_orphans(),
		'polylang'   => (bool) $plugins,
	);
}

/** Header, footer e altri modelli di Bricks, con lo stato in ogni lingua. Null se Bricks non c'è. */
function ad_lang_templates() {
	if ( ! post_type_exists( 'bricks_template' ) ) {
		return null;
	}
	$kinds = array(
		'header'  => __( 'Header', 'ad-bricks-addons' ),
		'footer'  => __( 'Footer', 'ad-bricks-addons' ),
		'content' => __( 'Contenuto singolo', 'ad-bricks-addons' ),
		'archive' => __( 'Archivio', 'ad-bricks-addons' ),
		'search'  => __( 'Risultati di ricerca', 'ad-bricks-addons' ),
		'error'   => __( 'Pagina 404', 'ad-bricks-addons' ),
		'popup'   => __( 'Popup', 'ad-bricks-addons' ),
		'section' => __( 'Sezione', 'ad-bricks-addons' ),
	);
	$order = array_flip( array_keys( $kinds ) );
	$seen  = array();
	$out   = array();
	$found = get_posts(
		array(
			'post_type'      => 'bricks_template',
			'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
			'posts_per_page' => 300,
			'orderby'        => 'title',
			'order'          => 'ASC',
			'lang'           => '',
		)
	);
	foreach ( $found as $post ) {
		$links = ad_lang_links( $post->ID );
		$main  = $links[ ad_lang_default() ] ?? ( $links ? reset( $links ) : $post->ID );
		$main  = get_post( $main ) && 'trash' !== get_post_status( $main ) ? $main : $post->ID;
		if ( isset( $seen[ $main ] ) ) {
			continue;
		}
		$seen[ $main ] = true;
		$langs         = array();
		foreach ( $links ? array_keys( ad_lang_list() ) : array() as $slug ) {
			$copy = isset( $links[ $slug ] ) ? get_post( $links[ $slug ] ) : null;
			$copy = $copy && 'trash' !== $copy->post_status ? $copy : null;
			$langs[ $slug ] = array(
				'state' => $copy ? ( 'publish' === $copy->post_status ? 'done' : 'draft' ) : 'none',
				'url'   => $copy ? (string) get_edit_post_link( $copy, 'raw' ) : html_entity_decode( ad_lang_new_url( $main, $slug ) ),
			);
		}
		$kind  = (string) get_post_meta( $main, '_bricks_template_type', true );
		$out[] = array(
			'id'    => $main,
			'name'  => get_post( $main )->post_title,
			'kind'  => $kinds[ $kind ] ?? __( 'Altro modello', 'ad-bricks-addons' ),
			'order' => $order[ $kind ] ?? 99,
			'edit'  => (string) get_edit_post_link( $main, 'raw' ),
			'langs' => (object) $langs,
		);
	}
	usort( $out, fn( $a, $b ) => array( $a['order'], $a['name'] ) <=> array( $b['order'], $b['name'] ) );
	return $out;
}

/** Lingua del sito com'è nelle impostazioni di WordPress. */
function ad_lang_site_locale() {
	$locale = (string) get_option( 'WPLANG' );
	return '' !== $locale ? $locale : 'en_US';
}

/** File di traduzione di WordPress per una lingua: date, mesi e scritte dei temi. */
function ad_lang_download( $locale ) {
	if ( 'en_US' === $locale || in_array( $locale, get_available_languages(), true ) ) {
		return true;
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/translation-install.php';
	return wp_can_install_language_pack() && wp_download_language_pack( $locale );
}

/** Prima volta: crea le lingue scelte e mette quella principale a tutto quello che c'è già. */
function ad_lang_rest_setup( $request ) {
	$body    = (array) $request->get_json_params();
	$catalog = require __DIR__ . '/catalog.php';
	$wanted  = array_values( array_unique( array_filter( array_merge( array( $body['main'] ?? '' ), (array) ( $body['others'] ?? array() ) ), fn( $locale ) => is_string( $locale ) && isset( $catalog[ $locale ] ) ) ) );
	if ( count( $wanted ) < 2 ) {
		return new WP_Error( 'ad_lang', __( 'Scegli la lingua principale e almeno un\'altra.', 'ad-bricks-addons' ), array( 'status' => 400 ) );
	}
	$missing = array();
	foreach ( $wanted as $i => $locale ) {
		$row = $catalog[ $locale ];
		if ( in_array( $locale, wp_list_pluck( ad_lang_list(), 'locale' ), true ) ) {
			continue;
		}
		// Due varianti della stessa lingua: la seconda ha il paese nel codice.
		$slug = isset( ad_lang_list()[ $row[0] ] ) ? strtolower( str_replace( '_', '-', $locale ) ) : $row[0];
		$done = ad_lang_put(
			array(
				'slug'   => $slug,
				'name'   => $row[1],
				'locale' => $locale,
				'flag'   => $row[2],
				'rtl'    => ! empty( $row[3] ),
			)
		);
		if ( is_wp_error( $done ) ) {
			return $done;
		}
		if ( 0 === $i ) {
			ad_lang_save_options( array( 'default' => $slug ) );
		}
		if ( ! ad_lang_download( $locale ) ) {
			$missing[] = $row[1];
		}
	}
	ad_lang_orphans( true );
	return ad_lang_state() + array( 'missing' => $missing );
}

function ad_lang_rest_language( $request ) {
	$body = (array) $request->get_json_params();
	$old  = sanitize_key( $body['old'] ?? '' );
	$done = ad_lang_put( $body, $old );
	if ( is_wp_error( $done ) ) {
		return $done;
	}
	$locale  = ad_lang_list()[ sanitize_key( $body['slug'] ) ]['locale'];
	$missing = ad_lang_download( $locale ) ? array() : array( sanitize_text_field( $body['name'] ) );
	return ad_lang_state() + array( 'missing' => $missing );
}

function ad_lang_rest_remove( $request ) {
	$done = ad_lang_remove( sanitize_key( $request->get_json_params()['slug'] ?? '' ) );
	return is_wp_error( $done ) ? $done : ad_lang_state();
}

function ad_lang_rest_assign() {
	return array( 'lost' => ad_lang_orphans( true ) );
}

function ad_lang_rest_options( $request ) {
	$body  = (array) $request->get_json_params();
	$list  = ad_lang_list();
	$new   = array();
	$names = function ( $values, $allowed ) {
		return array_values( array_intersect( array_filter( (array) $values, 'is_string' ), $allowed ) );
	};
	if ( isset( $body['default'] ) && isset( $list[ $body['default'] ] ) ) {
		$new['default'] = $body['default'];
	}
	foreach ( array( 'hide_default', 'browser' ) as $key ) {
		if ( isset( $body[ $key ] ) ) {
			$new[ $key ] = (bool) $body[ $key ];
		}
	}
	if ( isset( $body['types'] ) ) {
		$new['types'] = $names( $body['types'], get_post_types() );
	}
	if ( isset( $body['taxonomies'] ) ) {
		$new['taxonomies'] = $names( $body['taxonomies'], get_taxonomies() );
	}
	if ( isset( $body['sync'] ) ) {
		$new['sync'] = $names( $body['sync'], array_keys( ad_lang_sync_fields() ) );
	}
	if ( isset( $body['sync_meta'] ) && is_string( $body['sync_meta'] ) ) {
		$new['sync_meta'] = array_values( array_unique( array_filter( array_map( fn( $key ) => preg_replace( '/[^\w-]/', '', $key ), preg_split( '/[\s,]+/', $body['sync_meta'] ) ), fn( $key ) => '' !== $key && ! preg_match( '/^_(ad_|bricks_page_|edit_|wp_old_)/', $key ) ) ) );
	}
	if ( isset( $body['menus'] ) && is_array( $body['menus'] ) ) {
		$new['menus'] = array();
		foreach ( $body['menus'] as $id => $map ) {
			foreach ( (array) $map as $lang => $menu ) {
				if ( isset( $list[ $lang ] ) && is_nav_menu( (int) $id ) && $menu && is_nav_menu( (int) $menu ) && (int) $menu !== (int) $id ) {
					$new['menus'][ (int) $id ][ $lang ] = (int) $menu;
				}
			}
		}
	}
	if ( isset( $body['order'] ) ) {
		foreach ( array_values( (array) $body['order'] ) as $i => $slug ) {
			if ( isset( $list[ $slug ] ) ) {
				ad_lang_order( $list[ $slug ]['term'], $i );
			}
		}
		ad_lang_refresh();
	}
	if ( isset( $body['mode'] ) ) {
		$new['mode'] = 'domain' === $body['mode'] ? 'domain' : 'dir';
		if ( 'domain' === $new['mode'] ) {
			$new['domains'] = array();
			$hosts          = array( strtolower( (string) wp_parse_url( get_option( 'home' ), PHP_URL_HOST ) ) );
			foreach ( $list as $slug => $lang ) {
				if ( ( $new['default'] ?? ad_lang_default() ) === $slug ) {
					continue;
				}
				$url  = untrailingslashit( esc_url_raw( trim( (string) ( $body['domains'][ $slug ] ?? '' ) ), array( 'http', 'https' ) ) );
				$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
				if ( ! $host || in_array( $host . ':' . wp_parse_url( $url, PHP_URL_PORT ), $hosts, true ) || in_array( $host, $hosts, true ) ) {
					/* translators: %s: nome della lingua */
					return new WP_Error( 'ad_lang', sprintf( __( 'Scrivi un dominio diverso da tutti gli altri per %s, per esempio https://en.miosito.it', 'ad-bricks-addons' ), $lang['name'] ), array( 'status' => 400 ) );
				}
				$hosts[]                 = $host;
				$new['domains'][ $slug ] = $url;
			}
			$silent = ad_lang_unreachable( $new['domains'] );
			if ( $silent && empty( $body['force'] ) ) {
				/* translators: %s: elenco di domini */
				return new WP_Error( 'ad_lang_domain', sprintf( __( 'Questo sito non risponde da: %s. Prima fai puntare lì il dominio e il suo certificato, altrimenti quella lingua sparisce.', 'ad-bricks-addons' ), implode( ', ', $silent ) ), array( 'status' => 409 ) );
			}
		}
	}
	ad_lang_save_options( $new );
	return ad_lang_state();
}

/** Domini da cui non risponde questo WordPress. */
function ad_lang_unreachable( $domains ) {
	$out = array();
	$key = wp_generate_password( 20, false );
	set_transient( 'ad_lang_ping', $key, MINUTE_IN_SECONDS );
	foreach ( $domains as $url ) {
		$reply = wp_remote_get( add_query_arg( 'ad_lang_ping', $key, $url . '/' ), array( 'timeout' => 8 ) );
		if ( is_wp_error( $reply ) || 'ok ' . $key !== trim( wp_remote_retrieve_body( $reply ) ) ) {
			$out[] = $url;
		}
	}
	delete_transient( 'ad_lang_ping' );
	return $out;
}

/* ---------- Testi del sito ---------- */

/** Testi da tradurre fuori dai contenuti: testo => gruppo. */
function ad_lang_all_strings() {
	$out = array();
	$add = function ( $text, $group ) use ( &$out ) {
		if ( is_string( $text ) && '' !== trim( $text ) && ! isset( $out[ $text ] ) ) {
			$out[ $text ] = $group;
		}
	};
	$site = __( 'Sito', 'ad-bricks-addons' );
	foreach ( array( 'blogname', 'blogdescription', 'date_format', 'time_format' ) as $key ) {
		$add( get_option( $key ), $site );
	}
	foreach ( wp_get_nav_menus() as $menu ) {
		foreach ( (array) wp_get_nav_menu_items( $menu->term_id ) as $item ) {
			if ( '' !== trim( (string) $item->post_title ) && '#pll_switcher' !== $item->url ) {
				$add( $item->title, __( 'Menu', 'ad-bricks-addons' ) );
			}
			$add( $item->attr_title, __( 'Menu', 'ad-bricks-addons' ) );
		}
	}
	$links = function ( $blocks ) use ( &$links, $add ) {
		foreach ( $blocks as $block ) {
			$attrs = $block['attrs'];
			$label = in_array( $block['blockName'], array( 'core/navigation-link', 'core/navigation-submenu' ), true ) ? (string) ( $attrs['label'] ?? '' ) : '';
			$same  = empty( $attrs['id'] ) || 'taxonomy' === ( $attrs['kind'] ?? '' ) ? '' : get_the_title( $attrs['id'] );
			if ( wp_strip_all_tags( $label ) !== wp_strip_all_tags( $same ) ) {
				$add( $label, __( 'Menu', 'ad-bricks-addons' ) );
			}
			$links( $block['innerBlocks'] );
		}
	};
	foreach ( get_posts(
		array(
			'post_type'   => 'wp_navigation',
			'numberposts' => 50,
		)
	) as $nav ) {
		$links( parse_blocks( $nav->post_content ) );
	}
	foreach ( wp_get_sidebars_widgets() as $place => $ids ) {
		foreach ( 'wp_inactive_widgets' === $place ? array() : (array) $ids as $id ) {
			if ( preg_match( '/^(.+)-(\d+)$/', $id, $m ) ) {
				$one = get_option( 'widget_' . $m[1] )[ $m[2] ] ?? array();
				if ( 'block' === $m[1] ) {
					ad_tr_html(
						$one['content'] ?? '',
						'w',
						function ( $path, $text, $kind ) use ( $add ) {
							if ( 'url' !== $kind ) {
								$add( $text, __( 'Widget', 'ad-bricks-addons' ) );
							}
							return $text;
						}
					);
					continue;
				}
				foreach ( array( 'title', 'text', 'content' ) as $key ) {
					$add( $one[ $key ] ?? '', __( 'Widget', 'ad-bricks-addons' ) );
				}
			}
		}
	}
	foreach ( AD_LANG_FIELDS as $key ) {
		if ( ad_addons_module_active( strtok( $key, '_' ) ) ) {
			$add( ad_addons_italian( (string) ad_addons_get( $key ) ), 0 === strpos( $key, 'events' ) ? __( 'Email degli eventi', 'ad-bricks-addons' ) : __( 'Manutenzione', 'ad-bricks-addons' ) );
		}
	}
	if ( post_type_exists( 'ad_scene' ) ) {
		foreach ( get_posts(
			array(
				'post_type'   => 'ad_scene',
				'numberposts' => 200,
			)
		) as $scene ) {
			$data = json_decode( (string) get_post_meta( $scene->ID, '_ad_scene', true ), true );
			if ( is_array( $data ) ) {
				ad_lang_scene(
					$data,
					function ( $text ) use ( $add ) {
						$add( $text, __( 'Scene', 'ad-bricks-addons' ) );
						return $text;
					}
				);
			}
		}
	}
	foreach ( (array) get_option( 'ad_lang_seen', array() ) as $text => $group ) {
		$add( (string) $text, $group );
	}
	return (array) apply_filters( 'ad_lang_all_strings', $out );
}

/** I formati di data e ora si adattano a mano: tradurli li rovinerebbe. */
function ad_lang_is_format( $text ) {
	return in_array( $text, array( get_option( 'date_format' ), get_option( 'time_format' ) ), true );
}

function ad_lang_rest_strings( $request ) {
	$lang = sanitize_key( (string) $request['lang'] );
	if ( ! isset( ad_lang_list()[ $lang ] ) ) {
		return new WP_Error( 'ad_lang', __( 'Questa lingua non c\'è più.', 'ad-bricks-addons' ), array( 'status' => 404 ) );
	}
	$have = ad_lang_strings( $lang );
	$rows = array();
	foreach ( ad_lang_all_strings() as $text => $group ) {
		$rows[] = array(
			'from'   => (string) $text,
			'to'     => $have[ $text ] ?? '',
			'group'  => $group,
			'format' => ad_lang_is_format( (string) $text ),
		);
	}
	return array( 'rows' => $rows );
}

function ad_lang_rest_save_strings( $request ) {
	$body = (array) $request->get_json_params();
	$lang = sanitize_key( $body['lang'] ?? '' );
	if ( ! isset( ad_lang_list()[ $lang ] ) || ad_lang_default() === $lang ) {
		return new WP_Error( 'ad_lang', __( 'Questa lingua non c\'è più.', 'ad-bricks-addons' ), array( 'status' => 404 ) );
	}
	$new = array();
	foreach ( (array) ( $body['rows'] ?? array() ) as $row ) {
		if ( is_string( $row[0] ?? null ) && is_string( $row[1] ?? null ) ) {
			$to             = wp_check_invalid_utf8( $row[1] );
			$new[ $row[0] ] = current_user_can( 'unfiltered_html' ) ? $to : wp_kses_post( $to );
		}
	}
	ad_lang_save_strings( $lang, $new );
	return ad_lang_rest_strings( array( 'lang' => $lang ) );
}

/** Traduce con il servizio un gruppo di testi mancanti. Il pannello richiama finché non sono finiti. */
function ad_lang_rest_run_strings( $request ) {
	$lang = sanitize_key( $request->get_json_params()['lang'] ?? '' );
	if ( ! isset( ad_tr_targets()[ $lang ] ) ) {
		return new WP_Error( 'ad_lang', __( 'Questa lingua non c\'è più.', 'ad-bricks-addons' ), array( 'status' => 404 ) );
	}
	$have   = ad_lang_strings( $lang );
	$todo   = array_values( array_filter( array_map( 'strval', array_keys( ad_lang_all_strings() ) ), fn( $text ) => ! isset( $have[ $text ] ) && ! ad_lang_is_format( $text ) && ad_tr_has_text( $text ) ) );
	$batch  = array_slice( $todo, 0, 20 );
	$pieces = array();
	foreach ( $batch as $i => $text ) {
		ad_tr_value(
			$text,
			(string) $i,
			function ( $path, $piece, $kind ) use ( &$pieces ) {
				if ( $path ) {
					$pieces[ $path ] = array( $piece, $kind );
				} elseif ( '0' === $path ) {
					$pieces['0'] = array( $piece, $kind );
				}
				return $piece;
			}
		);
	}
	if ( $pieces ) {
		$back = ad_tr_translate( $pieces, $lang );
		if ( is_wp_error( $back ) ) {
			return $back;
		}
		$new = array();
		foreach ( $batch as $i => $text ) {
			$new[ $text ] = ad_tr_value( $text, (string) $i, fn( $path, $piece ) => $back[ $path ] ?? $piece );
		}
		ad_lang_save_strings( $lang, $new );
	}
	return array(
		'left' => count( $todo ) - count( $batch ),
		'done' => count( $batch ),
		'used' => ad_tr_usage(),
	);
}

function ad_lang_rest_polylang() {
	return ad_lang_prepare_polylang();
}
