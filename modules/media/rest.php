<?php
/**
 * Rotte del pannello: conversione a piccoli passi, elenco dei video, arrivo dei WebM, eliminazione.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ad_media_register_routes() {
	$manage = function () {
		return current_user_can( 'manage_options' );
	};
	$edit   = function ( $request ) {
		return current_user_can( 'upload_files' ) && current_user_can( 'edit_post', (int) $request['id'] );
	};
	$routes = array(
		'/media/stats'                => array( 'GET', 'ad_media_stats', $manage ),
		'/media/images'               => array( 'POST', 'ad_media_rest_images', $manage ),
		'/media/remove'               => array( 'POST', 'ad_media_rest_remove', $manage ),
		'/media/videos'               => array(
			'GET',
			'ad_media_rest_videos',
			function () {
				return current_user_can( 'upload_files' );
			},
		),
		'/media/videos/(?P<id>\d+)'   => array( 'POST', 'ad_media_rest_video', $edit ),
	);
	foreach ( $routes as $path => $route ) {
		register_rest_route(
			'ad-addons/v1',
			$path,
			array(
				'methods'             => $route[0],
				'callback'            => $route[1],
				'permission_callback' => $route[2],
			)
		);
	}
}

/** Converte immagini per qualche secondo; il pannello richiama finché ce ne sono. */
function ad_media_rest_images() {
	if ( ! ad_media_can_webp() ) {
		return new WP_Error( 'ad_media_webp', __( 'Questo server non sa creare file WebP.', 'ad-bricks-addons' ), array( 'status' => 501 ) );
	}
	$start = microtime( true );
	foreach ( ad_media_ids( 'images', 50 ) as $id ) {
		ad_media_convert_image( $id );
		if ( microtime( true ) - $start > 6 ) {
			break;
		}
	}
	$stats = ad_media_stats();
	if ( ! $stats['images']['todo'] ) {
		ad_media_purge();
	}
	return $stats;
}

function ad_media_rest_remove() {
	$start = microtime( true );
	foreach ( ad_media_ids( 'made', 500 ) as $id ) {
		ad_media_remove( $id );
		if ( microtime( true ) - $start > 6 ) {
			break;
		}
	}
	$left = (int) ad_media_query( 'made', 1 )->found_posts;
	if ( ! $left ) {
		// Senza copie il sito torna subito agli originali, anche nelle pagine in cache.
		delete_option( 'ad_media_stamp' );
		ad_media_purge();
	}
	return array( 'left' => $left ) + ad_media_stats();
}

/** Video da convertire. Con `recent`, solo quelli caricati da chi chiede nell'ultima ora. */
function ad_media_rest_videos( $request ) {
	$items = array();
	foreach ( ad_media_ids( 'videos', 50 ) as $id ) {
		$file = (string) get_attached_file( $id );
		if ( ! current_user_can( 'edit_post', $id ) || ! is_file( $file ) ) {
			continue;
		}
		if ( $request['recent'] && ( (int) get_post_field( 'post_author', $id ) !== get_current_user_id() || time() - filemtime( $file ) > HOUR_IN_SECONDS ) ) {
			continue;
		}
		$items[] = array(
			'id'   => $id,
			'name' => wp_basename( $file ),
			'url'  => wp_get_attachment_url( $id ),
			'size' => filesize( $file ),
		);
	}
	return $items;
}

/**
 * Riceve il WebM a pezzi, perché molti server limitano il peso di un singolo invio.
 * Parametri: offset (byte già inviati), last (1 = ultimo pezzo), oppure state = none se la copia non conviene.
 */
function ad_media_rest_video( $request ) {
	$id     = (int) $request['id'];
	$source = (string) get_attached_file( $id );
	$fail   = function ( $text ) {
		return new WP_Error( 'ad_media_video', $text, array( 'status' => 400 ) );
	};
	if ( ! in_array( get_post_mime_type( $id ), AD_MEDIA_VIDEOS, true ) || ! preg_match( '/\.(mp4|m4v|mov)$/i', $source ) || ! is_file( $source ) ) {
		return $fail( __( 'Questo file non è un video da convertire.', 'ad-bricks-addons' ) );
	}
	if ( 'none' === $request['state'] ) {
		update_post_meta( $id, '_ad_media_state', 'none' );
		return array( 'state' => 'none' );
	}

	$dir = wp_get_upload_dir()['basedir'] . '/ad-media/tmp';
	if ( ! wp_mkdir_p( $dir ) ) {
		return $fail( __( 'La cartella dei file caricati non è scrivibile.', 'ad-bricks-addons' ) );
	}
	$temp   = $dir . '/' . $id . '-' . get_current_user_id() . '.part';
	$offset = (int) $request['offset'];
	$data   = $request->get_body();
	if ( 0 === $offset ) {
		// Un file WebM comincia sempre con questi quattro byte.
		if ( "\x1A\x45\xDF\xA3" !== substr( $data, 0, 4 ) ) {
			return $fail( __( 'Il file ricevuto non è un WebM.', 'ad-bricks-addons' ) );
		}
		file_put_contents( $temp, '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
	clearstatcache();
	if ( '' === $data || ! is_file( $temp ) || filesize( $temp ) !== $offset || $offset + strlen( $data ) >= filesize( $source ) ) {
		return $fail( __( 'Invio interrotto: riprova.', 'ad-bricks-addons' ) );
	}
	if ( strlen( $data ) !== file_put_contents( $temp, $data, FILE_APPEND ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
		unlink( $temp ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		return $fail( __( 'Spazio finito sul server.', 'ad-bricks-addons' ) );
	}
	if ( ! $request['last'] ) {
		return array( 'state' => 'part' );
	}

	$type = function_exists( 'mime_content_type' ) ? mime_content_type( $temp ) : 'video/webm';
	$name = wp_basename( $source ) . '.webm';
	$copy = dirname( $source ) . '/' . $name;
	$ours = in_array( $name, (array) get_post_meta( $id, '_ad_media_files', true ), true );
	if ( ! in_array( $type, array( 'video/webm', 'video/x-matroska', 'application/octet-stream' ), true ) || ( is_file( $copy ) && ! $ours ) ) {
		unlink( $temp ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		return $fail( __( 'Il file ricevuto non è un WebM, oppure ne esiste già uno con lo stesso nome.', 'ad-bricks-addons' ) );
	}
	rename( $temp, $copy ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	chmod( $copy, 0666 & fileperms( $source ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	clearstatcache();
	ad_media_store( $id, array( $name ), array( filesize( $source ), filesize( $copy ) ) );
	ad_media_purge();
	return array(
		'state'  => 'done',
		'before' => filesize( $source ),
		'after'  => filesize( $copy ),
	);
}
