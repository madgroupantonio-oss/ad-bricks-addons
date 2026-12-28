<?php
/**
 * Campi del modulo "Immagini WebP e video WebM".
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$s = __( 'Immagini', 'ad-bricks-addons' );
$v = __( 'Video', 'ad-bricks-addons' );

return array(
	array(
		'key'     => 'media_images',
		'label'   => __( 'Converti le immagini appena caricate', 'ad-bricks-addons' ),
		'type'    => 'checkbox',
		'default' => 1,
		'section' => $s,
		'desc'    => __( 'Vale per JPG e PNG, in tutte le dimensioni create da WordPress.', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'media_quality',
		'label'   => __( 'Qualità WebP', 'ad-bricks-addons' ),
		'type'    => 'number',
		'default' => 82,
		'min'     => 40,
		'max'     => 100,
		'step'    => 1,
		'section' => $s,
		'desc'    => __( 'Da 40 a 100. Con 82 la differenza di solito non si vede. Vale per le prossime conversioni: per rifare quelle già fatte, elimina le copie e converti di nuovo.', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'media_videos',
		'label'   => __( 'Converti i video appena caricati', 'ad-bricks-addons' ),
		'type'    => 'checkbox',
		'default' => 1,
		'section' => $v,
		'desc'    => __( 'Vale per MP4, M4V e MOV. La conversione avviene nel browser di chi carica il video: la pagina deve restare aperta fino alla fine.', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'media_video_quality',
		'label'   => __( 'Qualità dei video', 'ad-bricks-addons' ),
		'type'    => 'select',
		'default' => 'medium',
		'options' => array(
			'low'    => __( 'Leggera: file più piccoli, qualche dettaglio in meno', 'ad-bricks-addons' ),
			'medium' => __( 'Media', 'ad-bricks-addons' ),
			'high'   => __( 'Alta: file più pesanti', 'ad-bricks-addons' ),
		),
		'section' => $v,
	),
	array(
		'key'     => 'media_video_height',
		'label'   => __( 'Risoluzione massima dei video', 'ad-bricks-addons' ),
		'type'    => 'select',
		'default' => '1080',
		'options' => array(
			'720'  => __( '720p', 'ad-bricks-addons' ),
			'1080' => __( '1080p', 'ad-bricks-addons' ),
			'0'    => __( 'Come l\'originale', 'ad-bricks-addons' ),
		),
		'section' => $v,
		'desc'    => __( 'Conta il lato più corto. Un video più piccolo non viene mai ingrandito.', 'ad-bricks-addons' ),
	),
);
