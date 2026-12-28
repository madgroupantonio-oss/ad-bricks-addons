<?php
/**
 * Dati per i pannelli SEO: elenco dei contenuti, salvataggio, importazione.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/google.php';
require_once __DIR__ . '/rival.php';

function ad_seo_register_routes() {
	$editor = function () {
		return current_user_can( 'edit_others_posts' );
	};
	register_rest_route(
		'ad-addons/v1',
		'/seo',
		array(
			'methods'             => 'GET',
			'callback'            => 'ad_seo_rest_list',
			'permission_callback' => $editor,
		)
	);
	register_rest_route(
		'ad-addons/v1',
		'/seo/(?P<id>\d+)',
		array(
			'methods'             => 'POST',
			'callback'            => 'ad_seo_rest_save',
			'permission_callback' => function ( $request ) {
				return current_user_can( 'edit_post', (int) $request['id'] );
			},
		)
	);
	register_rest_route(
		'ad-addons/v1',
		'/seo/import',
		array(
			'methods'             => 'POST',
			'callback'            => 'ad_seo_rest_import',
			'permission_callback' => function () {
				return current_user_can( 'manage_options' );
			},
		)
	);
	$admin = function () {
		return current_user_can( 'manage_options' );
	};
	$one   = function ( $request ) {
		$post = get_post( (int) $request['id'] );
		return $post && isset( ad_seo_post_types()[ $post->post_type ] ) && current_user_can( 'edit_post', $post->ID );
	};
	foreach ( array(
		array(
			'/seo/(?P<id>\d+)',
			'GET',
			function ( $request ) {
				return ad_seo_rest_item( get_post( (int) $request['id'] ) );
			},
			$one,
		),
		array( '/seo/(?P<id>\d+)/scan', 'POST', 'ad_seo_rest_scan_save', $one ),
		array( '/seo/links', 'GET', 'ad_seo_rest_links', $editor ),
		array( '/seo/links', 'POST', 'ad_seo_rest_links_check', $editor ),
		array( '/seo/images', 'GET', 'ad_seo_rest_images', $editor ),
		array( '/seo/images', 'POST', 'ad_seo_rest_images_save', $editor ),
		array( '/seo/redirects', 'GET', 'ad_seo_rest_redirects', $admin ),
		array( '/seo/redirects', 'POST', 'ad_seo_rest_redirect_save', $admin ),
		array( '/seo/redirects/(?P<id>\d+)', 'POST', 'ad_seo_rest_redirect_save', $admin ),
		array( '/seo/google', 'GET', 'ad_seo_google_state', $editor ),
		array( '/seo/google', 'POST', 'ad_seo_rest_google_connect', $admin ),
		array( '/seo/google', 'DELETE', 'ad_seo_rest_google_disconnect', $admin ),
		array( '/seo/google/refresh', 'POST', 'ad_seo_rest_google_refresh', $editor ),
		array( '/seo/rivals', 'GET', 'ad_seo_rest_rivals', $editor ),
		array( '/seo/rivals', 'POST', 'ad_seo_rest_rival_save', $editor ),
		array( '/seo/rivals/start', 'POST', 'ad_seo_rest_rival_start', $editor ),
		array( '/seo/rivals/page', 'POST', 'ad_seo_rest_rival_page', $editor ),
		array( '/seo/rivals/(?P<domain>[a-z0-9.\-]+)', 'DELETE', 'ad_seo_rest_rival_delete', $admin ),
		array( '/seo/(?P<list>redirects|missing)/(?P<id>\d+)', 'DELETE', 'ad_seo_rest_redirect_delete', $admin ),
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

function ad_seo_rest_item( $post ) {
	$item = array(
		'id'       => $post->ID,
		'name'     => html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ),
		'type'     => $post->post_type,
		'status'   => $post->post_status,
		'url'      => 'publish' === $post->post_status ? get_permalink( $post ) : get_preview_post_link( $post ),
		'edit'     => get_edit_post_link( $post, 'raw' ),
		'light'    => ad_seo_light( $post ),
		'front'    => 'page' === get_option( 'show_on_front' ) && (int) get_option( 'page_on_front' ) === $post->ID,
		'lang'     => function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( $post->ID ) : '',
		'canEdit'  => current_user_can( 'edit_post', $post->ID ),
		'autoTitle' => html_entity_decode( ad_seo_auto_title( $post->ID ), ENT_QUOTES, 'UTF-8' ),
		'autoDesc'  => html_entity_decode( ad_seo_auto_description( $post->ID ), ENT_QUOTES, 'UTF-8' ),
	);
	foreach ( array_keys( ad_seo_meta_fields() ) as $field ) {
		$item[ $field ] = ad_seo_meta( $post->ID, $field );
	}
	return $item;
}

/** Tutti i contenuti in una volta: il pannello filtra e confronta le frasi chiave da solo. */
function ad_seo_rest_list() {
	$posts = get_posts(
		array(
			'post_type'      => array_keys( ad_seo_post_types() ),
			'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
			'posts_per_page' => 2000,
			'orderby'        => 'type title',
			'order'          => 'ASC',
			'no_found_rows'  => true,
		)
	);
	return array_map( 'ad_seo_rest_item', $posts );
}

function ad_seo_rest_save( $request ) {
	$post = get_post( (int) $request['id'] );
	if ( ! $post || ! isset( ad_seo_post_types()[ $post->post_type ] ) ) {
		return new WP_Error( 'ad_seo_not_found', __( 'Contenuto non trovato.', 'ad-bricks-addons' ), array( 'status' => 404 ) );
	}
	ad_seo_save_meta( $post->ID, (array) $request->get_json_params() );
	return ad_seo_rest_item( $post );
}

/**
 * Copia titoli, descrizioni e frasi chiave da Yoast, Rank Math o SNN.
 * Riempie solo i campi vuoti e non tocca i dati originali.
 */
function ad_seo_rest_import() {
	$sources = array(
		'title'    => array( '_yoast_wpseo_title', 'rank_math_title', '_snn_seo_title' ),
		'desc'     => array( '_yoast_wpseo_metadesc', 'rank_math_description', '_snn_seo_description' ),
		'keyword'  => array( '_yoast_wpseo_focuskw', 'rank_math_focus_keyword' ),
		'og_title' => array( '_yoast_wpseo_opengraph-title', 'rank_math_facebook_title' ),
		'og_desc'  => array( '_yoast_wpseo_opengraph-description', 'rank_math_facebook_description' ),
		'og_image' => array( '_yoast_wpseo_opengraph-image', 'rank_math_facebook_image' ),
	);
	$count   = 0;
	foreach ( ad_seo_rest_list() as $item ) {
		$new = array();
		foreach ( $sources as $field => $keys ) {
			if ( '' !== $item[ $field ] ) {
				continue;
			}
			foreach ( $keys as $key ) {
				$value = ad_seo_import_value( get_post_meta( $item['id'], $key, true ) );
				if ( '' !== $value ) {
					$new[ $field ] = $value;
					break;
				}
			}
		}
		if ( '' === $item['noindex'] && ad_seo_other_noindex( $item['id'] ) ) {
			$new['noindex'] = '1';
		}
		if ( isset( $new['keyword'] ) && strpos( $new['keyword'], ',' ) !== false ) {
			$words          = array_map( 'trim', explode( ',', $new['keyword'] ) );
			$new['keyword'] = array_shift( $words );
			if ( '' === $item['related'] ) {
				$new['related'] = implode( "\n", $words );
			}
		}
		if ( $new ) {
			ad_seo_save_meta( $item['id'], $new );
			++$count;
		}
	}
	return array( 'count' => $count );
}

/**
 * Traduce i segnaposto più comuni di Yoast (%%sep%%) e Rank Math (%sep%).
 * Con segnaposto sconosciuti, o che ripetono il titolo della pagina, torna una stringa vuota:
 * in quel caso il modello di SupermegaYeah toolkit fa già lo stesso lavoro.
 */
function ad_seo_import_value( $value ) {
	if ( ! is_string( $value ) ) {
		return '';
	}
	$known = array(
		'sep'      => (string) ad_addons_get( 'seo_separator' ),
		'sitename' => get_bloginfo( 'name', 'display' ),
		'sitedesc' => get_bloginfo( 'description', 'display' ),
		'page'     => '',
	);
	foreach ( $known as $key => $text ) {
		$value = str_replace( array( "%%$key%%", "%$key%" ), $text, $value );
	}
	return preg_match( '/%\w+(\([^)]*\))?%|\{\w+[^}]*\}/', $value ) ? '' : trim( preg_replace( '/[ \t]+/', ' ', $value ) );
}

/** Vero se un altro strumento SEO teneva la pagina fuori dai motori di ricerca. */
function ad_seo_other_noindex( $post_id ) {
	return '1' === (string) get_post_meta( $post_id, '_yoast_wpseo_meta-robots-noindex', true )
		|| in_array( 'noindex', (array) get_post_meta( $post_id, 'rank_math_robots', true ), true )
		|| in_array( (string) get_post_meta( $post_id, '_snn_seo_noindex', true ), array( '1', 'yes', 'on' ), true );
}
