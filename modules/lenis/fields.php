<?php
/**
 * Campi del modulo "Smooth scroll".
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$s = __( 'Scorrimento', 'ad-bricks-addons' );
$e = __( 'Eccezioni', 'ad-bricks-addons' );

return array(
	array(
		'key'     => 'lenis_lerp',
		'label'   => __( 'Morbidezza', 'ad-bricks-addons' ),
		'type'    => 'number',
		'default' => 0.1,
		'min'     => 0.02,
		'max'     => 1,
		'step'    => 0.01,
		'section' => $s,
		'desc'    => __( 'Più è basso, più lo scorrimento è morbido. Valori comodi: da 0.07 a 0.15.', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'lenis_wheel',
		'label'   => __( 'Velocità della rotella', 'ad-bricks-addons' ),
		'type'    => 'number',
		'default' => 1,
		'min'     => 0.2,
		'max'     => 4,
		'step'    => 0.1,
		'section' => $s,
	),
	array(
		'key'     => 'lenis_touch',
		'label'   => __( 'Anche su schermi touch', 'ad-bricks-addons' ),
		'type'    => 'checkbox',
		'default' => 0,
		'section' => $s,
		'desc'    => __( 'Meglio spento: su telefono e tablet lo scorrimento è già fluido.', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'lenis_touch_lerp',
		'label'   => __( 'Morbidezza su touch', 'ad-bricks-addons' ),
		'type'    => 'number',
		'default' => 0.08,
		'min'     => 0.02,
		'max'     => 1,
		'step'    => 0.01,
		'section' => $s,
	),
	array(
		'key'     => 'lenis_anchors',
		'label'   => __( 'Scorri fino alle ancore', 'ad-bricks-addons' ),
		'type'    => 'checkbox',
		'default' => 1,
		'section' => $s,
		'desc'    => __( 'I link come #contatti scorrono invece di saltare.', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'lenis_offset',
		'label'   => __( 'Spazio sopra le ancore (px)', 'ad-bricks-addons' ),
		'type'    => 'number',
		'default' => 0,
		'min'     => 0,
		'max'     => 400,
		'step'    => 1,
		'section' => $s,
		'desc'    => __( 'Usa l\'altezza del menu, se resta fisso in alto.', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'lenis_prevent',
		'label'   => __( 'Selettori con scorrimento normale', 'ad-bricks-addons' ),
		'type'    => 'text',
		'default' => '.brx-popup, .brx-offcanvas, .pswp',
		'section' => $e,
		'desc'    => __( 'Selettori CSS separati da virgola, per esempio elenchi o chat con una barra propria.', 'ad-bricks-addons' ),
	),
);
