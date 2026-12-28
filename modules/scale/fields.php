<?php
/**
 * Campi del modulo "Scala progressiva".
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$s = __( 'Scala progressiva', 'ad-bricks-addons' );

$t = __( 'Dimensione dei testi', 'ad-bricks-addons' );

return array(
	array(
		'key'     => 'scale_when',
		'label'   => __( 'Quando si applica', 'ad-bricks-addons' ),
		'type'    => 'select',
		'default' => 'width',
		'options' => array(
			'width'  => __( 'Sempre: la scala segue la larghezza della finestra', 'ad-bricks-addons' ),
			'screen' => __( 'Solo con un certo ingrandimento dello schermo, per esempio 125%', 'ad-bricks-addons' ),
		),
		'section' => $s,
		'desc'    => __( 'Molti portatili Windows ingrandiscono tutto al 125%. Con la seconda scelta la pagina si riduce solo lì, e con ogni altro schermo resta com\'è.', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'scale_screen',
		'label'   => __( 'Ingrandimento dello schermo (%)', 'ad-bricks-addons' ),
		'type'    => 'number',
		'default' => 125,
		'min'     => 105,
		'max'     => 400,
		'step'    => 1,
		'section' => $s,
		'desc'    => __( 'Solo per la seconda scelta. Vale con 5 punti di tolleranza: 125 prende da 120 a 130. Conta anche lo zoom del browser.', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'scale_screen_zoom',
		'label'   => __( 'Scala con quell\'ingrandimento', 'ad-bricks-addons' ),
		'type'    => 'number',
		'default' => 0.75,
		'min'     => 0.3,
		'max'     => 1,
		'step'    => 0.01,
		'section' => $s,
		'desc'    => __( 'Solo per la seconda scelta: 0.75 riduce la pagina al 75%. Larghezza di riferimento, scala minima e massima qui non contano.', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'scale_ref_width',
		'label'   => __( 'Larghezza di riferimento (px)', 'ad-bricks-addons' ),
		'type'    => 'number',
		'default' => 1920,
		'min'     => 320,
		'max'     => 7680,
		'step'    => 1,
		'section' => $s,
		'desc'    => __( 'La larghezza della finestra su cui progetti. A questa larghezza la pagina è al 100%; più stretta si riduce, più larga si ingrandisce.', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'scale_min_viewport',
		'label'   => __( 'Applica solo da questa larghezza (px)', 'ad-bricks-addons' ),
		'type'    => 'number',
		'default' => 992,
		'min'     => 0,
		'max'     => 7680,
		'step'    => 1,
		'section' => $s,
		'desc'    => __( 'Sotto questa larghezza (tablet e mobile) la scala non viene applicata.', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'scale_z_min',
		'label'   => __( 'Scala minima', 'ad-bricks-addons' ),
		'type'    => 'number',
		'default' => 0.7,
		'min'     => 0.3,
		'max'     => 1,
		'step'    => 0.01,
		'section' => $s,
		'desc'    => __( 'Quanto può ridursi al massimo la pagina (0.75 = 75%).', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'scale_z_max',
		'label'   => __( 'Scala massima', 'ad-bricks-addons' ),
		'type'    => 'number',
		'default' => 1.3,
		'min'     => 1,
		'max'     => 3,
		'step'    => 0.01,
		'section' => $s,
		'desc'    => __( 'Quanto può ingrandirsi al massimo la pagina (1.3 = 130%). Metti 1 per non ingrandire mai.', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'scale_desktop_only',
		'label'   => __( 'Solo dispositivi con mouse', 'ad-bricks-addons' ),
		'type'    => 'checkbox',
		'default' => 1,
		'section' => $s,
		'desc'    => __( 'Come nello snippet originale: esclude gli schermi touch.', 'ad-bricks-addons' ),
	),

	array(
		'key'     => 'keep_text',
		'label'   => __( 'I testi restano della loro dimensione', 'ad-bricks-addons' ),
		'type'    => 'checkbox',
		'default' => 0,
		'section' => $t,
		'desc'    => __( 'Quando la pagina si riduce, si riducono spazi e immagini ma non i testi. Con questa opzione l\'aumento dei font qui sotto di solito non serve.', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'keep_text_selector',
		'label'   => __( 'Quali testi', 'ad-bricks-addons' ),
		'type'    => 'text',
		'default' => '.brxe-heading,.brxe-text,.brxe-text-basic,.brxe-text-link,.brxe-button,.brx-submenu-toggle',
		'section' => $t,
		'desc'    => __( 'Selettori CSS separati da virgola. Quelli già scritti sono i testi di Bricks.', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'fit_titles',
		'label'   => __( 'Titoli sulle stesse righe', 'ad-bricks-addons' ),
		'type'    => 'checkbox',
		'default' => 0,
		'section' => $t,
		'desc'    => __( 'Se un titolo ingrandito va a capo più volte di come l\'hai progettato, si riduce quanto basta per tornare alle stesse righe.', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'fit_selector',
		'label'   => __( 'Quali titoli', 'ad-bricks-addons' ),
		'type'    => 'text',
		'default' => 'h1,h2,h3,h4,h5,h6,.brxe-heading',
		'section' => $t,
	),

	array(
		'key'     => 'font_boost',
		'label'   => __( 'Aumento dei font (%)', 'ad-bricks-addons' ),
		'type'    => 'number',
		'default' => 0,
		'min'     => 0,
		'max'     => 100,
		'step'    => 1,
		'section' => __( 'Correzione dei font', 'ad-bricks-addons' ),
		'desc'    => __( 'Con la pagina ridotta anche i testi diventano più piccoli. Qui scegli di quanto ingrandirli in più (10 = +10%). 0 = nessuna correzione.', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'font_mode',
		'label'   => __( 'Come si applica l\'aumento', 'ad-bricks-addons' ),
		'type'    => 'select',
		'default' => 'progressive',
		'options' => array(
			'progressive' => __( 'Progressivo: cresce man mano che la pagina si riduce (valore pieno alla scala minima)', 'ad-bricks-addons' ),
			'fixed'       => __( 'Fisso: sempre il valore indicato, appena la pagina è ridotta', 'ad-bricks-addons' ),
		),
		'section' => __( 'Correzione dei font', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'font_vars',
		'label'   => __( 'Variabili CSS dei font (espressione regolare)', 'ad-bricks-addons' ),
		'type'    => 'text',
		'default' => '^--(text|font|fs|heading|h[1-6])',
		'section' => __( 'Correzione dei font', 'ad-bricks-addons' ),
		'desc'    => __( 'Oltre a font-size, vengono corrette anche le variabili CSS che hanno un nome corrispondente (utile con framework a variabili). Lascia vuoto per usare solo font-size.', 'ad-bricks-addons' ),
	),

	array(
		'key'     => 'fix_vh',
		'label'   => __( 'Correggi le altezze in vh/dvh', 'ad-bricks-addons' ),
		'type'    => 'checkbox',
		'default' => 1,
		'section' => __( 'Correzioni (dallo snippet zoom)', 'ad-bricks-addons' ),
		'desc'    => __( 'Con lo zoom le altezze in vh si ridurrebbero anch\'esse: vengono divise per la scala.', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'vh_exclude',
		'label'   => __( 'Selettori esclusi dalla correzione vh (regex)', 'ad-bricks-addons' ),
		'type'    => 'text',
		'default' => 'brx-popup|offcanvas|mobile-menu|em-modal|capability|pswp',
		'section' => __( 'Correzioni (dallo snippet zoom)', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'fix_splide',
		'label'   => __( 'Correggi i caroselli Splide', 'ad-bricks-addons' ),
		'type'    => 'checkbox',
		'default' => 1,
		'section' => __( 'Correzioni (dallo snippet zoom)', 'ad-bricks-addons' ),
		'desc'    => __( 'Evita che Splide applichi due volte le misure ridotte dallo zoom.', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'splide_selector',
		'label'   => __( 'Selettori Splide', 'ad-bricks-addons' ),
		'type'    => 'text',
		'default' => '.splide,.splide__track,.splide__list,.splide__slide',
		'section' => __( 'Correzioni (dallo snippet zoom)', 'ad-bricks-addons' ),
	),
	array(
		'key'     => 'counter_selector',
		'label'   => __( 'Elementi che restano a scala piena', 'ad-bricks-addons' ),
		'type'    => 'text',
		'default' => '.pswp',
		'section' => __( 'Correzioni (dallo snippet zoom)', 'ad-bricks-addons' ),
		'desc'    => __( 'Selettori CSS (separati da virgola), per esempio la lightbox. Lascia vuoto per nessuno.', 'ad-bricks-addons' ),
	),
);
