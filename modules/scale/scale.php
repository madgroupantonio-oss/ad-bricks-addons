<?php
/**
 * Modulo "Scala progressiva".
 * Stampa nel <head> lo script che applica lo zoom alla pagina in base alla larghezza della finestra.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter(
	'ad_addons_fields',
	function ( $fields ) {
		$s = __( 'Scala progressiva', 'ad-bricks-addons' );

		return array_merge(
			$fields,
			array(
				array(
					'key'     => 'scale_ref_width',
					'label'   => __( 'Larghezza di riferimento (px)', 'ad-bricks-addons' ),
					'type'    => 'number',
					'default' => 1920,
					'min'     => 320,
					'max'     => 7680,
					'step'    => 1,
					'section' => $s,
					'desc'    => __( 'La larghezza della finestra su cui progetti. A questa larghezza la pagina è al 100%; più stretta si riduce, più larga si ingrandisce. Per riprodurre lo zoom 0.75 dello snippet a 1536px, usa 2048.', 'ad-bricks-addons' ),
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
			)
		);
	}
);

add_action( 'wp_head', 'ad_scale_print_script', 1 );

function ad_scale_print_script() {
	if ( is_feed() || is_customize_preview() || ad_addons_is_builder() ) {
		return;
	}

	$z_min = (float) ad_addons_get( 'scale_z_min' );
	$z_max = (float) ad_addons_get( 'scale_z_max' );
	if ( $z_min > $z_max ) {
		list( $z_min, $z_max ) = array( $z_max, $z_min );
	}

	$config = array(
		'refWidth'    => max( 320, (float) ad_addons_get( 'scale_ref_width' ) ),
		'minViewport' => (int) ad_addons_get( 'scale_min_viewport' ),
		'zMin'        => $z_min,
		'zMax'        => $z_max,
		'desktopOnly' => (bool) ad_addons_get( 'scale_desktop_only' ),
		'fontBoost'   => (float) ad_addons_get( 'font_boost' ),
		'fontMode'    => (string) ad_addons_get( 'font_mode' ),
		'fontVars'    => (string) ad_addons_get( 'font_vars' ),
		'fixVh'       => (bool) ad_addons_get( 'fix_vh' ),
		'vhExclude'   => (string) ad_addons_get( 'vh_exclude' ),
		'fixSplide'   => (bool) ad_addons_get( 'fix_splide' ),
		'splideSel'   => (string) ad_addons_get( 'splide_selector' ),
		'counterSel'  => (string) ad_addons_get( 'counter_selector' ),
	);

	$js = file_get_contents( AD_ADDONS_DIR . 'modules/scale/scale.js' );
	if ( false === $js ) {
		return;
	}

	echo '<script id="ad-scale-js">window.AD_SCALE=' . wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP ) . ';' . $js . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput
}
