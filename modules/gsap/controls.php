<?php
/**
 * Controlli "SupermegaYeah Animazione" negli elementi di Bricks.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Elementi di serie di Bricks. Quelli in più arrivano dal filtro bricks/builder/elements. */
function ad_gsap_elements() {
	return array( 'section', 'container', 'block', 'div', 'heading', 'text-basic', 'text', 'text-link', 'button', 'icon', 'image', 'video', 'svg', 'icon-box', 'list', 'divider', 'accordion', 'accordion-nested', 'tabs', 'tabs-nested', 'slider', 'slider-nested', 'carousel', 'image-gallery', 'posts', 'nav-menu', 'nav-nested', 'logo', 'form', 'map', 'map-leaflet', 'counter', 'testimonials', 'team-members', 'pricing-tables', 'progress-bar', 'pie-chart', 'countdown', 'alert', 'animated-typing', 'code', 'html', 'shortcode', 'template', 'social-icons', 'toggle', 'dropdown', 'offcanvas', 'rating', 'breadcrumbs', 'pagination', 'post-title', 'post-content', 'post-excerpt', 'post-meta', 'post-taxonomy', 'post-author', 'related-posts', 'audio' );
}

function ad_gsap_register_controls( $elements ) {
	ad_addons_add_controls(
		$elements,
		'adFx',
		function () {
			return esc_html__( 'SupermegaYeah Animazione', 'ad-bricks-addons' );
		},
		'ad_gsap_controls'
	);
}
ad_gsap_register_controls( ad_gsap_elements() );

add_filter(
	'bricks/builder/elements',
	function ( $elements ) {
		ad_gsap_register_controls( (array) $elements );
		return $elements;
	},
	999
);

function ad_addons_eases() {
	return array(
		'none'          => __( 'Lineare', 'ad-bricks-addons' ),
		'power1.out'    => __( 'Morbida', 'ad-bricks-addons' ),
		'power2.out'    => __( 'Media', 'ad-bricks-addons' ),
		'power3.out'    => __( 'Decisa', 'ad-bricks-addons' ),
		'power4.out'    => __( 'Molto decisa', 'ad-bricks-addons' ),
		'expo.out'      => __( 'Esponenziale', 'ad-bricks-addons' ),
		'sine.inOut'    => __( 'Morbida ai due lati', 'ad-bricks-addons' ),
		'power2.inOut'  => __( 'Media ai due lati', 'ad-bricks-addons' ),
		'power4.inOut'  => __( 'Decisa ai due lati', 'ad-bricks-addons' ),
		'power2.in'     => __( 'Parte lenta', 'ad-bricks-addons' ),
		'back.out(1.7)' => __( 'Con rimbalzo leggero', 'ad-bricks-addons' ),
		'elastic.out'   => __( 'Elastica', 'ad-bricks-addons' ),
		'bounce.out'    => __( 'Rimbalzo', 'ad-bricks-addons' ),
	);
}

/** Costruisce i controlli una sola volta: servono identici a ogni elemento. */
function ad_gsap_controls() {
	static $controls = null;
	if ( null !== $controls ) {
		return $controls;
	}

	$presets = array();
	foreach ( ad_gsap_presets() as $key => $preset ) {
		$presets[ $key ] = $preset[0];
	}
	$on  = array( 'adFxPreset', '!=', '' );
	$add = function ( $key, $args ) use ( &$controls, $on ) {
		$required = isset( $args['when'] ) ? array( $on, $args['when'] ) : $on;
		unset( $args['when'] );
		$controls[ 'adFx' . $key ] = $args + array(
			'tab'      => 'content',
			'group'    => 'adFx',
			'required' => 'Preset' === $key ? false : $required,
		);
	};
	$title = function ( $key, $label, $when = null, $desc = '' ) use ( $add ) {
		$add( $key, array( 'type' => 'separator', 'label' => $label, 'description' => $desc ) + ( $when ? array( 'when' => $when ) : array() ) );
	};
	$number = function ( $key, $label, $step = 1, $placeholder = '', $when = null ) use ( $add ) {
		$add( $key, array( 'type' => 'number', 'label' => $label, 'step' => $step, 'placeholder' => $placeholder, 'inline' => true ) + ( $when ? array( 'when' => $when ) : array() ) );
	};
	$length = function ( $key, $label, $placeholder = '' ) use ( $add ) {
		$add( $key, array( 'type' => 'number', 'units' => true, 'label' => $label, 'placeholder' => $placeholder, 'inline' => true ) );
	};
	$scroll = array( 'adFxMode', '=', array( 'scroll', 'toggle' ) );

	$add(
		'Preset',
		array(
			'type'        => 'select',
			'label'       => esc_html__( 'Modello', 'ad-bricks-addons' ),
			'options'     => $presets,
			'searchable'  => true,
			'clearable'   => true,
			'placeholder' => esc_html__( 'Nessuno', 'ad-bricks-addons' ),
			'description' => esc_html__( 'L\'animazione si vede sulla pagina, non nell\'editor.', 'ad-bricks-addons' ),
		)
	);
	$add(
		'Mode',
		array(
			'type'        => 'select',
			'label'       => esc_html__( 'Quando parte', 'ad-bricks-addons' ),
			'placeholder' => esc_html__( 'Consigliato dal modello', 'ad-bricks-addons' ),
			'clearable'   => true,
			'options'     => array(
				'scroll' => esc_html__( 'Segue lo scroll', 'ad-bricks-addons' ),
				'enter'  => esc_html__( 'Quando entra nello schermo', 'ad-bricks-addons' ),
				'toggle' => esc_html__( 'Entra ed esce (toggleActions)', 'ad-bricks-addons' ),
				'load'   => esc_html__( 'Al caricamento della pagina', 'ad-bricks-addons' ),
				'hover'  => esc_html__( 'Al passaggio del mouse', 'ad-bricks-addons' ),
				'click'  => esc_html__( 'Al clic', 'ad-bricks-addons' ),
				'loop'   => esc_html__( 'Sempre, in ciclo', 'ad-bricks-addons' ),
			),
		)
	);
	$number( 'Duration', esc_html__( 'Durata (secondi)', 'ad-bricks-addons' ), 0.1, '1' );
	$number( 'Delay', esc_html__( 'Ritardo (secondi)', 'ad-bricks-addons' ), 0.1, '0' );
	$add(
		'Ease',
		array(
			'type'        => 'select',
			'label'       => esc_html__( 'Curva (ease)', 'ad-bricks-addons' ),
			'options'     => array_map( 'esc_html', ad_addons_eases() ),
			'placeholder' => esc_html__( 'Dal modello', 'ad-bricks-addons' ),
			'clearable'   => true,
		)
	);
	$number( 'Stagger', esc_html__( 'Figli in sequenza (stagger)', 'ad-bricks-addons' ), 0.05, '0' );

	$title( 'ScrollSep', esc_html__( 'Scroll', 'ad-bricks-addons' ), $scroll, esc_html__( 'Prima parola: punto dell\'elemento. Seconda: altezza dello schermo.', 'ad-bricks-addons' ) );
	$add( 'Start', array( 'type' => 'text', 'label' => esc_html__( 'Inizio', 'ad-bricks-addons' ), 'placeholder' => 'top 90%', 'inline' => true, 'hasDynamicData' => false, 'when' => $scroll ) );
	$add( 'End', array( 'type' => 'text', 'label' => esc_html__( 'Fine', 'ad-bricks-addons' ), 'placeholder' => 'top 45%', 'inline' => true, 'hasDynamicData' => false, 'when' => $scroll ) );
	$number( 'Scrub', esc_html__( 'Inerzia (scrub, secondi)', 'ad-bricks-addons' ), 0.1, '1', array( 'adFxMode', '=', 'scroll' ) );
	$add(
		'Actions',
		array(
			'type'        => 'select',
			'label'       => 'toggleActions',
			'placeholder' => esc_html__( 'Avanti e indietro', 'ad-bricks-addons' ),
			'clearable'   => true,
			'options'     => array(
				'play none none reverse'     => esc_html__( 'Torna indietro risalendo', 'ad-bricks-addons' ),
				'play reverse play reverse'  => esc_html__( 'Torna indietro anche uscendo dall\'alto', 'ad-bricks-addons' ),
				'restart none restart none'  => esc_html__( 'Riparte ogni volta', 'ad-bricks-addons' ),
				'play pause resume pause'    => esc_html__( 'In pausa fuori dallo schermo', 'ad-bricks-addons' ),
				'play none none none'        => esc_html__( 'Una volta sola', 'ad-bricks-addons' ),
			),
			'when'        => array( 'adFxMode', '=', 'toggle' ),
		)
	);
	$add( 'Pin', array( 'type' => 'checkbox', 'label' => esc_html__( 'Blocca l\'elemento durante lo scroll (pin)', 'ad-bricks-addons' ), 'when' => $scroll ) );
	$add( 'Markers', array( 'type' => 'checkbox', 'label' => esc_html__( 'Mostra i segnalini (solo a chi modifica il sito)', 'ad-bricks-addons' ), 'when' => $scroll ) );

	$add(
		'By',
		array(
			'type'           => 'text',
			'label'          => esc_html__( 'Chi la fa partire', 'ad-bricks-addons' ),
			'placeholder'    => esc_html__( 'L\'elemento stesso', 'ad-bricks-addons' ),
			'description'    => esc_html__( 'Scrivi parent per l\'elemento che lo contiene, oppure un selettore come #pulsante.', 'ad-bricks-addons' ),
			'hasDynamicData' => false,
		)
	);
	$add( 'Class', array( 'type' => 'text', 'label' => esc_html__( 'Classe da aggiungere e togliere', 'ad-bricks-addons' ), 'placeholder' => 'is-active', 'hasDynamicData' => false, 'description' => esc_html__( 'Nel CSS la classe cambia il layout dell\'elemento; i figli si spostano con un movimento fluido.', 'ad-bricks-addons' ), 'when' => array( 'adFxPreset', '=', 'layout' ) ) );
	$number( 'Strength', esc_html__( 'Intensità', 'ad-bricks-addons' ), 0.1, '', array( 'adFxPreset', '=', array( 'magnet', 'tilt' ) ) );

	foreach ( array( 'From' => esc_html__( 'Partenza', 'ad-bricks-addons' ), 'To' => esc_html__( 'Arrivo', 'ad-bricks-addons' ) ) as $side => $label ) {
		$title( $side . 'Sep', $label, null, esc_html__( 'Vuoto = valore del modello.', 'ad-bricks-addons' ) );
		$length( $side . 'X', esc_html__( 'Orizzontale (x)', 'ad-bricks-addons' ) );
		$length( $side . 'Y', esc_html__( 'Verticale (y)', 'ad-bricks-addons' ) );
		$number( $side . 'Scale', esc_html__( 'Scala', 'ad-bricks-addons' ), 0.05 );
		$number( $side . 'Rotation', esc_html__( 'Rotazione (gradi)', 'ad-bricks-addons' ) );
		$number( $side . 'Opacity', esc_html__( 'Opacità (da 0 a 1)', 'ad-bricks-addons' ), 0.1 );
	}

	foreach ( array( 'Tablet' => esc_html__( 'Solo su tablet', 'ad-bricks-addons' ), 'Mobile' => esc_html__( 'Solo su telefono', 'ad-bricks-addons' ) ) as $device => $label ) {
		$title( $device . 'Sep', $label, null, esc_html__( 'Vuoto = come su desktop.', 'ad-bricks-addons' ) );
		$length( $device . 'FromX', esc_html__( 'Partenza x', 'ad-bricks-addons' ) );
		$length( $device . 'FromY', esc_html__( 'Partenza y', 'ad-bricks-addons' ) );
		$length( $device . 'ToX', esc_html__( 'Arrivo x', 'ad-bricks-addons' ) );
		$length( $device . 'ToY', esc_html__( 'Arrivo y', 'ad-bricks-addons' ) );
		$number( $device . 'Duration', esc_html__( 'Durata (secondi)', 'ad-bricks-addons' ), 0.1 );
		$add( $device . 'Start', array( 'type' => 'text', 'label' => esc_html__( 'Inizio', 'ad-bricks-addons' ), 'inline' => true, 'hasDynamicData' => false, 'when' => $scroll ) );
		$add( $device . 'End', array( 'type' => 'text', 'label' => esc_html__( 'Fine', 'ad-bricks-addons' ), 'inline' => true, 'hasDynamicData' => false, 'when' => $scroll ) );
	}

	$title( 'OffSep', esc_html__( 'Spegni su', 'ad-bricks-addons' ) );
	$add( 'OffDesktop', array( 'type' => 'checkbox', 'label' => esc_html__( 'Desktop', 'ad-bricks-addons' ) ) );
	$add( 'OffTablet', array( 'type' => 'checkbox', 'label' => esc_html__( 'Tablet', 'ad-bricks-addons' ) ) );
	$add( 'OffMobile', array( 'type' => 'checkbox', 'label' => esc_html__( 'Telefono', 'ad-bricks-addons' ) ) );

	return $controls;
}
