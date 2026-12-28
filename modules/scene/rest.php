<?php
/**
 * Dati per l'editor delle scene.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ad_scene_register_routes() {
	$staff = function () {
		return current_user_can( AD_SCENE_CAP );
	};
	$post  = function ( $request ) {
		$id = (int) $request['id'];
		return 'ad_scene' === get_post_type( $id ) && current_user_can( 'edit_post', $id );
	};
	foreach ( array(
		array( '/scenes', 'GET', 'ad_scene_rest_list', $staff ),
		array( '/scenes', 'POST', 'ad_scene_rest_save', $staff ),
		array( '/scenes/(?P<id>\d+)', 'GET', 'ad_scene_rest_get', $post ),
		array( '/scenes/(?P<id>\d+)', 'POST', 'ad_scene_rest_save', $post ),
		array( '/scenes/(?P<id>\d+)', 'DELETE', 'ad_scene_rest_trash', $post ),
		array( '/scenes/(?P<id>\d+)/restore', 'POST', 'ad_scene_rest_restore', $post ),
		array( '/scenes/(?P<id>\d+)/duplicate', 'POST', 'ad_scene_rest_duplicate', $post ),
		array( '/scene-preview', 'POST', 'ad_scene_rest_preview', $staff ),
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

function ad_scene_rest_list( $request ) {
	$rows = array();
	foreach ( get_posts(
		array(
			'post_type'   => 'ad_scene',
			'post_status' => 'trash' === $request['view'] ? 'trash' : 'publish',
			'numberposts' => 200,
			'orderby'     => 'modified',
		)
	) as $post ) {
		$data   = json_decode( (string) get_post_meta( $post->ID, '_ad_scene', true ), true );
		$rows[] = array(
			'id'     => $post->ID,
			'title'  => $post->post_title,
			'layers' => count( $data['layers'] ?? array() ),
			'date'   => wp_date( 'j M Y, H:i', get_post_modified_time( 'U', true, $post ) ),
		);
	}
	return $rows;
}

/** Aggiunge gli indirizzi delle immagini, che l'editor mostra ma non salva. */
function ad_scene_rest_item( $id ) {
	$data = json_decode( (string) get_post_meta( $id, '_ad_scene', true ), true );
	$data = is_array( $data ) ? $data : ad_scene_sanitize( array() );
	$urls = array();
	foreach ( array_filter( array_merge( array( $data['set']['image'] ), array_column( $data['layers'], 'image' ) ) ) as $image ) {
		$urls[ $image ] = (string) wp_get_attachment_image_url( $image, 'thumbnail' );
	}
	return array(
		'id'     => $id,
		'title'  => get_post_field( 'post_title', $id, 'raw' ),
		'data'   => $data,
		'images' => (object) $urls,
	);
}

function ad_scene_rest_get( $request ) {
	return ad_scene_rest_item( (int) $request['id'] );
}

function ad_scene_store( $id, $title, $data ) {
	$post = array(
		'post_type'   => 'ad_scene',
		'post_status' => 'publish',
		'post_title'  => sanitize_text_field( $title ),
	);
	if ( $id ) {
		$post['ID'] = $id;
	}
	$saved = $id ? wp_update_post( wp_slash( $post ), true ) : wp_insert_post( wp_slash( $post ), true );
	if ( is_wp_error( $saved ) ) {
		return $saved;
	}
	update_post_meta( $saved, '_ad_scene', wp_slash( wp_json_encode( ad_scene_sanitize( $data ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ) );
	// La scena può stare in qualunque pagina: la cache di SiteGround va svuotata tutta.
	if ( function_exists( 'sg_cachepress_purge_cache' ) ) {
		sg_cachepress_purge_cache();
	}
	return ad_scene_rest_item( $saved );
}

function ad_scene_rest_save( $request ) {
	$body  = (array) $request->get_json_params();
	$title = isset( $body['title'] ) && is_string( $body['title'] ) ? trim( $body['title'] ) : '';
	if ( '' === $title ) {
		return new WP_Error( 'ad_scene', __( 'Scrivi il nome della scena prima di salvare.', 'ad-bricks-addons' ), array( 'status' => 400 ) );
	}
	if ( ! isset( $body['data'] ) || ! is_array( $body['data'] ) ) {
		return new WP_Error( 'ad_scene', __( 'Dati della scena mancanti.', 'ad-bricks-addons' ), array( 'status' => 400 ) );
	}
	return ad_scene_store( (int) $request['id'], $title, $body['data'] );
}

function ad_scene_rest_trash( $request ) {
	return array( 'done' => (bool) wp_trash_post( (int) $request['id'] ) );
}

function ad_scene_rest_restore( $request ) {
	$id = (int) $request['id'];
	wp_untrash_post( $id );
	return array(
		'done' => (bool) wp_update_post(
			array(
				'ID'          => $id,
				'post_status' => 'publish',
			)
		),
	);
}

function ad_scene_rest_duplicate( $request ) {
	$item = ad_scene_rest_item( (int) $request['id'] );
	/* translators: %s: nome della scena */
	return ad_scene_store( 0, sprintf( __( '%s (copia)', 'ad-bricks-addons' ), $item['title'] ), $item['data'] );
}

function ad_scene_rest_preview( $request ) {
	$body = (array) $request->get_json_params();
	return array( 'html' => ad_scene_html( ad_scene_sanitize( $body['data'] ?? array() ) ) );
}
