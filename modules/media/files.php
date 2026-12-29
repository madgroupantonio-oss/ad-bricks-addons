<?php
/**
 * Copie WebP e WebM: creazione, stato, eliminazione.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Il server sa scrivere WebP con GD o Imagick? */
function ad_media_can_webp() {
	require_once ABSPATH . 'wp-admin/includes/image.php';
	return wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) );
}

/** Le pagine e i CSS già preparati con le copie vanno rifatti. */
function ad_media_changed() {
	update_option( 'ad_media_stamp', time() );
}

/** File di un'immagine usati nelle pagine: quello principale e le dimensioni di WordPress. */
function ad_media_image_files( $id, $meta = null ) {
	$main = get_attached_file( $id );
	$meta = null === $meta ? wp_get_attachment_metadata( $id ) : $meta;
	if ( ! $main ) {
		return array();
	}
	$files = array( $main );
	foreach ( is_array( $meta['sizes'] ?? null ) ? $meta['sizes'] : array() as $size ) {
		if ( ! empty( $size['file'] ) ) {
			$files[] = dirname( $main ) . '/' . wp_basename( $size['file'] );
		}
	}
	return array_values( array_filter( array_unique( $files ), 'ad_media_is_source' ) );
}

function ad_media_is_source( $file ) {
	return preg_match( '/\.(jpe?g|png)$/i', $file ) && is_file( $file );
}

/** Immagini che in WebP cambierebbero aspetto: animate, in quadricromia o con colori che GD non conserva. */
function ad_media_risky( $file, $editor ) {
	$head = (string) file_get_contents( $file, false, null, 0, 262144 ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	$info = wp_getimagesize( $file );
	if ( false !== strpos( $head, 'acTL' ) && 'image/png' === ( $info['mime'] ?? '' ) ) {
		return true;
	}
	if ( 4 === (int) ( $info['channels'] ?? 3 ) ) {
		return true;
	}
	$icc = strpos( $head, 'ICC_PROFILE' );
	return $editor instanceof WP_Image_Editor_GD && false !== $icc && false === stripos( str_replace( "\0", '', substr( $head, $icc, 4096 ) ), 'sRGB' );
}

/** PNG a 256 colori: GD non li scrive in WebP se prima non diventano a colori pieni. */
function ad_media_is_palette( $file ) {
	return "\x89PNG" === file_get_contents( $file, false, null, 0, 4 ) && "\x03" === file_get_contents( $file, false, null, 25, 1 ); // phpcs:ignore WordPress.WP.AlternativeFunctions
}

function ad_media_palette_webp( $file, $temp ) {
	$image = imagecreatefrompng( $file );
	if ( ! $image ) {
		return new WP_Error( 'ad_media_png', __( 'Immagine PNG non leggibile.', 'ad-bricks-addons' ) );
	}
	imagepalettetotruecolor( $image );
	imagealphablending( $image, false );
	imagesavealpha( $image, true );
	if ( ! imagewebp( $image, $temp, (int) ad_addons_get( 'media_quality' ) ) ) {
		return new WP_Error( 'ad_media_png', __( 'Immagine PNG non convertita.', 'ad-bricks-addons' ) );
	}
	return array(
		'path'      => $temp,
		'mime-type' => 'image/webp',
	);
}

/**
 * Crea la copia WebP di un file.
 *
 * @return string|WP_Error made | none (la copia non conviene) | kept (c'è già, di un altro plugin).
 */
function ad_media_make_webp( $file, $ours ) {
	$copy = $file . '.webp';
	if ( is_file( $copy ) ) {
		if ( ! $ours ) {
			return 'kept';
		}
		if ( filemtime( $copy ) >= filemtime( $file ) ) {
			return 'made';
		}
	}
	$editor = wp_get_image_editor( $file );
	if ( is_wp_error( $editor ) ) {
		return $editor;
	}
	if ( ad_media_risky( $file, $editor ) ) {
		return 'none';
	}
	$editor->set_quality( (int) ad_addons_get( 'media_quality' ) );
	// Prima un file provvisorio: la pagina non deve mai trovare una copia a metà.
	$temp  = $file . '.' . wp_generate_password( 6, false ) . '.tmp.webp';
	$saved = $editor instanceof WP_Image_Editor_GD && ad_media_is_palette( $file ) ? ad_media_palette_webp( $file, $temp ) : $editor->save( $temp, 'image/webp' );
	if ( is_wp_error( $saved ) ) {
		return $saved;
	}
	clearstatcache();
	if ( 'image/webp' !== $saved['mime-type'] || ! filesize( $saved['path'] ) || filesize( $saved['path'] ) >= filesize( $file ) ) {
		unlink( $saved['path'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( is_file( $copy ) ) {
			unlink( $copy ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- copia vecchia, di un file poi cambiato.
		}
		return 'none';
	}
	rename( $saved['path'], $copy ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	return 'made';
}

/** Converte tutte le dimensioni di un'immagine. Restituisce lo stato salvato. */
function ad_media_convert_image( $id ) {
	if ( get_post_meta( $id, '_ad_media_off', true ) || ! in_array( get_post_mime_type( $id ), AD_MEDIA_IMAGES, true ) ) {
		return '';
	}
	// Una conversione per volta: WordPress può mandare le dimensioni di una foto in più richieste insieme.
	$lock = fopen( get_temp_dir() . 'ad-media-' . md5( ABSPATH . get_current_blog_id() ) . '.lock', 'c' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( $lock ) {
		flock( $lock, LOCK_EX );
		wp_cache_delete( $id, 'post_meta' );
	}

	// Se il server si ferma a metà (memoria finita) si riprova una volta sola, poi si passa oltre.
	$state = get_post_meta( $id, '_ad_media_state', true );
	update_post_meta( $id, '_ad_media_state', 'try1' === $state ? 'try2' : 'try1' );
	wp_raise_memory_limit( 'image' );

	$ours  = (array) get_post_meta( $id, '_ad_media_files', true );
	$made  = array();
	$sizes = array( 0, 0 );
	$error = '';
	foreach ( ad_media_image_files( $id ) as $file ) {
		$name   = wp_basename( $file ) . '.webp';
		$result = ad_media_make_webp( $file, in_array( $name, $ours, true ) );
		if ( is_wp_error( $result ) ) {
			$error = $result->get_error_message();
		} elseif ( 'none' !== $result ) {
			if ( 'made' === $result ) {
				$made[] = $name;
			}
			$sizes[0] += filesize( $file );
			$sizes[1] += filesize( $file . '.webp' );
		}
	}
	// Dopo una modifica le vecchie dimensioni restano sul server e nelle pagine: tengono la loro copia
	// finché esiste il file, e l'elenco le ricorda per poterle eliminare.
	$dir = dirname( (string) get_attached_file( $id ) );
	foreach ( array_diff( array_filter( $ours ), $made ) as $name ) {
		if ( ! is_file( $dir . '/' . substr( $name, 0, -5 ) ) ) {
			ad_media_unlink( $dir . '/' . $name );
		} elseif ( is_file( $dir . '/' . $name ) ) {
			$made[] = $name;
		}
	}
	$state = ad_media_store( $id, $made, $sizes, $error );
	if ( $lock ) {
		fclose( $lock ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
	return $state;
}

function ad_media_store( $id, $made, $sizes, $error = '' ) {
	$state = $sizes[0] ? 'done' : ( $error ? 'error' : 'none' );
	update_post_meta( $id, '_ad_media_files', $made );
	update_post_meta( $id, '_ad_media_before', $sizes[0] );
	update_post_meta( $id, '_ad_media_after', $sizes[1] );
	update_post_meta( $id, '_ad_media_state', $state );
	ad_media_changed();
	return $state;
}

/** Elimina una copia, mai un originale. */
function ad_media_unlink( $copy ) {
	if ( preg_match( '/\.(jpe?g|png)\.webp$|\.(mp4|m4v|mov)\.webm$/i', $copy ) && is_file( $copy ) ) {
		unlink( $copy ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
}

/** Elimina le copie create da noi per un file della libreria. */
function ad_media_remove( $id ) {
	$dir = dirname( (string) get_attached_file( $id ) );
	foreach ( array_filter( (array) get_post_meta( $id, '_ad_media_files', true ) ) as $name ) {
		ad_media_unlink( $dir . '/' . wp_basename( $name ) );
	}
	foreach ( array( 'state', 'files', 'before', 'after' ) as $key ) {
		delete_post_meta( $id, '_ad_media_' . $key );
	}
	ad_media_changed();
}

add_action( 'delete_attachment', 'ad_media_remove' );

/* ---------- Conversione delle immagini appena caricate ---------- */

/**
 * WordPress salva i dati dell'immagine più volte mentre crea le dimensioni, e dalla 7.1 le può
 * ricevere già pronte dal browser: si raccoglie l'elenco e si converte una volta, a fine richiesta.
 */
add_filter(
	'wp_update_attachment_metadata',
	function ( $data, $id ) {
		if ( ad_addons_get( 'media_images' ) && in_array( get_post_mime_type( $id ), AD_MEDIA_IMAGES, true ) ) {
			ad_media_later( $id );
		}
		return $data;
	},
	10,
	2
);

function ad_media_later( $id = 0 ) {
	static $ids = array();
	if ( $id ) {
		if ( ! $ids ) {
			add_action( 'shutdown', 'ad_media_run_later' );
		}
		$ids[ $id ] = $id;
	}
	return $ids;
}

function ad_media_run_later() {
	if ( ! ad_media_can_webp() ) {
		return;
	}
	// Dove si può, la risposta parte subito e la conversione continua dopo.
	foreach ( array( 'fastcgi_finish_request', 'litespeed_finish_request' ) as $finish ) {
		if ( function_exists( $finish ) ) {
			$finish();
			break;
		}
	}
	$start = microtime( true );
	foreach ( ad_media_later() as $id ) {
		if ( microtime( true ) - $start > 20 ) {
			// Le altre restano "da convertire" e le prende il prossimo giro di WP-Cron.
			update_post_meta( $id, '_ad_media_state', 'queue' );
			if ( ! wp_next_scheduled( 'ad_media_cron' ) ) {
				wp_schedule_single_event( time() + 60, 'ad_media_cron' );
			}
			continue;
		}
		delete_post_meta( $id, '_ad_media_state' );
		ad_media_convert_image( $id );
	}
}

add_action(
	'ad_media_cron',
	function () {
		$start = microtime( true );
		foreach ( ad_media_ids( 'queue', 50 ) as $id ) {
			if ( microtime( true ) - $start > 20 ) {
				wp_schedule_single_event( time() + 60, 'ad_media_cron' );
				break;
			}
			ad_media_convert_image( $id );
		}
	}
);

/* ---------- Elenchi ---------- */

/**
 * File della libreria per situazione.
 *
 * @param string $view images | videos (ancora da convertire), queue (in coda), made (con dati nostri).
 */
function ad_media_query( $view, $limit, $page = 1 ) {
	$todo = array(
		'relation' => 'AND',
		array(
			'key'     => '_ad_media_off',
			'compare' => 'NOT EXISTS',
		),
		array(
			'relation' => 'OR',
			array(
				'key'     => '_ad_media_state',
				'compare' => 'NOT EXISTS',
			),
			array(
				'key'     => '_ad_media_state',
				'value'   => array( 'try1', 'queue' ),
				'compare' => 'IN',
			),
		),
	);
	$meta = array(
		'queue' => array(
			array(
				'key'   => '_ad_media_state',
				'value' => 'queue',
			),
		),
		'made'  => array(
			array(
				'key'     => '_ad_media_state',
				'compare' => 'EXISTS',
			),
		),
	);
	$mime = array(
		'videos' => AD_MEDIA_VIDEOS,
		'made'   => array_merge( AD_MEDIA_IMAGES, AD_MEDIA_VIDEOS ),
	);
	return new WP_Query(
		array(
			'post_type'        => 'attachment',
			'post_status'      => 'any',
			'post_mime_type'   => $mime[ $view ] ?? AD_MEDIA_IMAGES,
			'posts_per_page'   => $limit,
			'paged'            => $page,
			'fields'           => 'ids',
			'orderby'          => 'ID',
			'order'            => 'DESC',
			'suppress_filters' => true,
			'meta_query'       => $meta[ $view ] ?? $todo, // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
}

function ad_media_ids( $view, $limit ) {
	return array_map( 'intval', ad_media_query( $view, $limit )->posts );
}

/** Numeri per il pannello. */
function ad_media_stats() {
	global $wpdb;
	$out = array();
	foreach ( array(
		'images' => 'image/%',
		'videos' => 'video/%',
	) as $view => $like ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$row          = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT COUNT(*) AS n, SUM(b.meta_value + 0) AS b, SUM(a.meta_value + 0) AS a FROM {$wpdb->posts} p
				JOIN {$wpdb->postmeta} s ON s.post_id = p.ID AND s.meta_key = '_ad_media_state' AND s.meta_value = 'done'
				JOIN {$wpdb->postmeta} b ON b.post_id = p.ID AND b.meta_key = '_ad_media_before'
				JOIN {$wpdb->postmeta} a ON a.post_id = p.ID AND a.meta_key = '_ad_media_after'
				WHERE p.post_type = 'attachment' AND p.post_mime_type LIKE %s",
				$like
			)
		);
		$out[ $view ] = array(
			'todo'   => (int) ad_media_query( $view, 1 )->found_posts,
			'done'   => (int) $row->n,
			'before' => (int) $row->b,
			'after'  => (int) $row->a,
		);
	}
	return $out;
}

/** Svuota le cache di pagina più comuni, che conservano gli indirizzi delle copie. */
function ad_media_purge() {
	if ( function_exists( 'sg_cachepress_purge_cache' ) ) {
		sg_cachepress_purge_cache();
	}
	if ( function_exists( 'rocket_clean_domain' ) ) {
		rocket_clean_domain();
	}
	if ( function_exists( 'w3tc_flush_all' ) ) {
		w3tc_flush_all();
	}
	do_action( 'litespeed_purge_all' );
}
