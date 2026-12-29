<?php
/**
 * Modulo "Immagini WebP e video WebM".
 *
 * L'originale non si tocca: accanto a foto.jpg nasce foto.jpg.webp, accanto a video.mp4
 * nasce video.mp4.webm. Le pagine usano la copia solo se il file esiste, quindi database,
 * Bricks, gallerie e CSS restano com'erano e spegnendo il modulo torna tutto come prima.
 *
 * Dati di ogni file nella libreria:
 * _ad_media_state  done | none (la copia peserebbe di più) | error | try1, try2 (in corso)
 * _ad_media_files  nomi delle copie create da noi, le sole che possiamo eliminare
 * _ad_media_before, _ad_media_after  peso in byte dei file che hanno una copia, prima e dopo
 * _ad_media_off    1 = non convertire
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const AD_MEDIA_IMAGES = array( 'image/jpeg', 'image/png' );
const AD_MEDIA_VIDEOS = array( 'video/mp4', 'video/quicktime', 'video/x-m4v' );

require_once __DIR__ . '/files.php';
require_once __DIR__ . '/front.php';
if ( is_admin() ) {
	require_once __DIR__ . '/admin.php';
}
add_action(
	'rest_api_init',
	function () {
		require_once __DIR__ . '/rest.php';
		ad_media_register_routes();
	}
);
