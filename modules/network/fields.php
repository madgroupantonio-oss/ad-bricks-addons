<?php
/**
 * Campi degli "Eventi di rete": valgono per tutti i siti e si leggono dal sito principale.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	array(
		'key'     => 'network_open',
		'label'   => __( 'Gli eventi condivisi si aprono', 'ad-bricks-addons' ),
		'type'    => 'select',
		'default' => 'here',
		'options' => array(
			'origin' => __( 'sul sito che li ha creati', 'ad-bricks-addons' ),
			'here'   => __( 'sul sito in cui ti trovi', 'ad-bricks-addons' ),
		),
		'section' => __( 'Indirizzi', 'ad-bricks-addons' ),
		'desc'    => __( 'Con "sul sito che li ha creati" elenchi, calendario e condivisione portano lì, e le pagine degli altri siti ci rimandano da sole. Con "sul sito in cui ti trovi" ogni sito apre la sua pagina, e ai motori di ricerca indica quella del sito che ha creato l\'evento.', 'ad-bricks-addons' ),
	),
);
