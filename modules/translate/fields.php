<?php
/**
 * Campi del modulo "Traduzioni".
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$service = __( 'Servizio di traduzione', 'ad-bricks-addons' );
$words   = __( 'Parole e contenuti', 'ad-bricks-addons' );

return array(
	array(
		'key'     => 'translate_service',
		'label'   => __( 'Chi traduce', 'ad-bricks-addons' ),
		'type'    => 'select',
		'default' => 'google',
		'options' => array(
			'google' => __( 'Google Traduttore', 'ad-bricks-addons' ),
			'deepl'  => 'DeepL',
			'ai'     => __( 'AI collegata a WordPress', 'ad-bricks-addons' ),
		),
		'section' => $service,
		'desc'    => __( 'Google e DeepL vogliono la loro chiave qui sotto. L\'AI usa quella salvata in Impostazioni > Connettori.', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'translate_google_key',
		'label'   => __( 'Chiave di Google', 'ad-bricks-addons' ),
		'type'    => 'secret',
		'default' => '',
		'section' => $service,
		'desc'    => __( 'Una chiave API di Google Cloud con l\'API Cloud Translation attiva.', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'translate_deepl_key',
		'label'   => __( 'Chiave di DeepL', 'ad-bricks-addons' ),
		'type'    => 'secret',
		'default' => '',
		'section' => $service,
	),
	array(
		'key'     => 'translate_limit',
		'label'   => __( 'Massimo di caratteri al mese', 'ad-bricks-addons' ),
		'type'    => 'number',
		'default' => 480000,
		'min'     => 0,
		'max'     => 100000000,
		'step'    => 1000,
		'section' => $service,
		'desc'    => __( 'Arrivati qui le traduzioni si fermano, così non superi la quota gratuita di Google. Vale per questo sito: se usi la stessa chiave su più siti, dividi la quota. Con 0 non c\'è limite.', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'translate_glossary',
		'label'   => __( 'Glossario', 'ad-bricks-addons' ),
		'type'    => 'textarea',
		'default' => '',
		'section' => $words,
		'desc'    => __( 'Una voce per riga. "SupermegaYeah" da solo non viene mai tradotto; "en: preventivo = quote" usa sempre quella parola in inglese.', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'translate_tone',
		'label'   => __( 'Indicazioni per l\'AI', 'ad-bricks-addons' ),
		'type'    => 'textarea',
		'default' => '',
		'section' => $words,
		'desc'    => __( 'Per esempio il tono da usare. Google e DeepL non leggono questo campo.', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'translate_meta',
		'label'   => __( 'Campi personalizzati da tradurre', 'ad-bricks-addons' ),
		'type'    => 'textarea',
		'default' => '',
		'section' => $words,
		'desc'    => __( 'I nomi dei campi di testo, per esempio di ACF, uno per riga. Gli altri campi vengono copiati come sono.', 'ad-bricks-addons' ),
	),
);
