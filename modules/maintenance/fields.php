<?php
/**
 * Campi del modulo "Modalità manutenzione".
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$s = __( 'Pagina di manutenzione', 'ad-bricks-addons' );

return array(
	array(
		'key'     => 'maintenance_title',
		'label'   => __( 'Titolo', 'ad-bricks-addons' ),
		'type'    => 'text',
		'default' => __( 'Torniamo presto', 'ad-bricks-addons' ),
		'section' => $s,
	),
	array(
		'key'     => 'maintenance_text',
		'label'   => __( 'Testo', 'ad-bricks-addons' ),
		'type'    => 'textarea',
		'default' => __( 'Stiamo aggiornando il sito.', 'ad-bricks-addons' ),
		'section' => $s,
	),
	array(
		'key'     => 'maintenance_logo',
		'label'   => __( 'Logo', 'ad-bricks-addons' ),
		'type'    => 'image',
		'default' => '',
		'section' => $s,
		'desc'    => __( 'Facoltativo.', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'maintenance_hours',
		'label'   => __( 'Durata prevista (ore)', 'ad-bricks-addons' ),
		'type'    => 'number',
		'default' => 1,
		'min'     => 0.25,
		'max'     => 168,
		'step'    => 0.25,
		'section' => $s,
		'desc'    => __( 'Dice ai motori di ricerca quando ripassare. I visitatori non la vedono.', 'ad-bricks-addons' ),
	),
);
