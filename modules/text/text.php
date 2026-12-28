<?php
/**
 * Modulo "Testi animati": gruppo "SupermegaYeah Testo animato" su titoli e testi.
 * C'è anche come elemento a sé, già pronto da trascinare.
 * Il divisore di testo è nostro: la copia di GSAP di SNN non include SplitText.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

ad_addons_add_controls(
	array( 'heading', 'text-basic', 'text', 'text-link', 'post-title' ),
	'adText',
	function () {
		return esc_html__( 'SupermegaYeah Testo animato', 'ad-bricks-addons' );
	},
	'ad_text_controls'
);

add_action(
	'init',
	function () {
		if ( class_exists( '\Bricks\Elements' ) ) {
			\Bricks\Elements::register_element( __DIR__ . '/element.php', 'ad-text', 'AD_Text_Element' );
		}
	},
	11
);

function ad_text_effects() {
	return array(
		'letters'   => __( 'Comparsa per lettere', 'ad-bricks-addons' ),
		'words'     => __( 'Comparsa per parole', 'ad-bricks-addons' ),
		'lines'     => __( 'Comparsa per righe', 'ad-bricks-addons' ),
		'type'      => __( 'Macchina da scrivere', 'ad-bricks-addons' ),
		'highlight' => __( 'Evidenziatore', 'ad-bricks-addons' ),
		'fill'      => __( 'Colore parola per parola con lo scroll', 'ad-bricks-addons' ),
		'scramble'  => __( 'Caratteri mescolati', 'ad-bricks-addons' ),
		'rotate'    => __( 'Parole che ruotano nella frase', 'ad-bricks-addons' ),
		'marquee'   => __( 'Scritta scorrevole infinita', 'ad-bricks-addons' ),
	);
}

function ad_text_controls() {
	static $controls = null;
	if ( null !== $controls ) {
		return $controls;
	}
	$controls = array();
	$fx       = function ( $values ) {
		return array( 'adTextFx', '=', $values );
	};
	$reveal   = array( 'letters', 'words', 'lines' );
	$rows     = array(
		'Fx'          => array( 'select', __( 'Effetto', 'ad-bricks-addons' ), null, array( 'options' => array_map( 'esc_html', ad_text_effects() ), 'clearable' => true, 'placeholder' => esc_html__( 'Nessuno', 'ad-bricks-addons' ), 'description' => esc_html__( 'L\'effetto si vede sulla pagina, non nell\'editor.', 'ad-bricks-addons' ) ) ),
		'Mask'        => array( 'checkbox', __( 'Con maschera (il testo sale da dietro un bordo)', 'ad-bricks-addons' ), $reveal ),
		'Scrub'       => array( 'checkbox', __( 'Segue lo scroll', 'ad-bricks-addons' ), $reveal ),
		'Duration'    => array( 'number', __( 'Durata (secondi)', 'ad-bricks-addons' ), array( 'letters', 'words', 'lines', 'highlight', 'scramble' ), array( 'step' => 0.1, 'placeholder' => '0.8' ) ),
		'Stagger'     => array( 'number', __( 'Distanza tra un pezzo e l\'altro (secondi)', 'ad-bricks-addons' ), $reveal, array( 'step' => 0.01 ) ),
		'Delay'       => array( 'number', __( 'Ritardo (secondi)', 'ad-bricks-addons' ), array( 'letters', 'words', 'lines', 'highlight', 'scramble', 'type' ), array( 'step' => 0.1, 'placeholder' => '0' ) ),
		'Ease'        => array( 'select', __( 'Curva (ease)', 'ad-bricks-addons' ), $reveal, array( 'options' => array( 'power2.out' => esc_html__( 'Media', 'ad-bricks-addons' ), 'power4.out' => esc_html__( 'Molto decisa', 'ad-bricks-addons' ), 'expo.out' => esc_html__( 'Esponenziale', 'ad-bricks-addons' ), 'back.out(1.7)' => esc_html__( 'Con rimbalzo leggero', 'ad-bricks-addons' ) ), 'placeholder' => 'power3.out', 'clearable' => true ) ),
		'Phrases'     => array( 'textarea', __( 'Altre frasi, una per riga', 'ad-bricks-addons' ), array( 'type' ), array( 'description' => esc_html__( 'Dopo il testo dell\'elemento vengono scritte e cancellate anche queste.', 'ad-bricks-addons' ) ) ),
		'Speed'       => array( 'number', __( 'Caratteri al secondo', 'ad-bricks-addons' ), array( 'type' ), array( 'placeholder' => '14' ) ),
		'Loop'        => array( 'checkbox', __( 'Ricomincia da capo', 'ad-bricks-addons' ), array( 'type' ) ),
		'Cursor'      => array( 'text', __( 'Cursore', 'ad-bricks-addons' ), array( 'type' ), array( 'placeholder' => '|', 'inline' => true, 'hasDynamicData' => false ) ),
		'Words'       => array( 'textarea', __( 'Parole, una per riga', 'ad-bricks-addons' ), array( 'rotate' ), array( 'description' => esc_html__( 'Nel testo scrivi [parole] dove devono comparire. Senza, vanno in fondo.', 'ad-bricks-addons' ) ) ),
		'Pause'       => array( 'number', __( 'Pausa (secondi)', 'ad-bricks-addons' ), array( 'type', 'rotate' ), array( 'step' => 0.1, 'placeholder' => '1.8' ) ),
		'Color'       => array( 'color', __( 'Colore dell\'evidenziatore', 'ad-bricks-addons' ), array( 'highlight' ) ),
		'Height'      => array( 'number', __( 'Altezza dell\'evidenziatore (%)', 'ad-bricks-addons' ), array( 'highlight' ), array( 'placeholder' => '40', 'min' => 5, 'max' => 100 ) ),
		'Dim'         => array( 'number', __( 'Opacità di partenza (da 0 a 1)', 'ad-bricks-addons' ), array( 'fill' ), array( 'step' => 0.05, 'placeholder' => '0.2' ) ),
		'Px'          => array( 'number', __( 'Velocità (pixel al secondo)', 'ad-bricks-addons' ), array( 'marquee' ), array( 'placeholder' => '80' ) ),
		'Gap'         => array( 'number', __( 'Spazio tra le ripetizioni (px)', 'ad-bricks-addons' ), array( 'marquee' ), array( 'placeholder' => '60' ) ),
		'Reverse'     => array( 'checkbox', __( 'Verso destra', 'ad-bricks-addons' ), array( 'marquee' ) ),
		'Hover'       => array( 'checkbox', __( 'In pausa al passaggio del mouse', 'ad-bricks-addons' ), array( 'marquee' ) ),
		'Replay'      => array( 'checkbox', __( 'Ripeti ogni volta che torna visibile', 'ad-bricks-addons' ), array( 'letters', 'words', 'lines', 'highlight', 'scramble' ) ),
		'TabletSep'   => array( 'separator', __( 'Solo su tablet', 'ad-bricks-addons' ), array_keys( ad_text_effects() ) ),
		'TabletOff'   => array( 'checkbox', __( 'Spegni', 'ad-bricks-addons' ), array_keys( ad_text_effects() ) ),
		'TabletDuration' => array( 'number', __( 'Durata (secondi)', 'ad-bricks-addons' ), array( 'letters', 'words', 'lines', 'highlight', 'scramble' ), array( 'step' => 0.1 ) ),
		'TabletPx'    => array( 'number', __( 'Velocità (pixel al secondo)', 'ad-bricks-addons' ), array( 'marquee' ) ),
		'MobileSep'   => array( 'separator', __( 'Solo su telefono', 'ad-bricks-addons' ), array_keys( ad_text_effects() ) ),
		'MobileOff'   => array( 'checkbox', __( 'Spegni', 'ad-bricks-addons' ), array_keys( ad_text_effects() ) ),
		'MobileDuration' => array( 'number', __( 'Durata (secondi)', 'ad-bricks-addons' ), array( 'letters', 'words', 'lines', 'highlight', 'scramble' ), array( 'step' => 0.1 ) ),
		'MobilePx'    => array( 'number', __( 'Velocità (pixel al secondo)', 'ad-bricks-addons' ), array( 'marquee' ) ),
	);
	foreach ( $rows as $key => $row ) {
		$control = array(
			'tab'   => 'content',
			'group' => 'adText',
			'type'  => $row[0],
			'label' => esc_html( $row[1] ),
		) + ( isset( $row[3] ) ? $row[3] : array() );
		if ( $row[2] ) {
			$control['required'] = $fx( $row[2] );
		}
		if ( 'number' === $row[0] ) {
			$control['inline'] = true;
		}
		$controls[ 'adText' . $key ] = $control;
	}
	return $controls;
}

/** Il selettore colore di Bricks restituisce un array. */
function ad_text_color( $color ) {
	foreach ( array( 'raw', 'rgb', 'hex' ) as $key ) {
		if ( ! empty( $color[ $key ] ) && preg_match( '/^[\w#(),.%\s\-]+$/', $color[ $key ] ) ) {
			return $color[ $key ];
		}
	}
	return '';
}

function ad_text_config( $settings ) {
	$fx = isset( $settings['adTextFx'] ) ? $settings['adTextFx'] : '';
	if ( ! is_string( $fx ) || ! isset( ad_text_effects()[ $fx ] ) ) {
		return null;
	}
	$out  = array( 'fx' => $fx );
	$nums = array( 'Duration', 'Stagger', 'Delay', 'Speed', 'Pause', 'Height', 'Dim', 'Px', 'Gap', 'TabletDuration', 'TabletPx', 'MobileDuration', 'MobilePx' );
	foreach ( $nums as $key ) {
		if ( isset( $settings[ 'adText' . $key ] ) && is_numeric( $settings[ 'adText' . $key ] ) ) {
			$out[ lcfirst( $key ) ] = (float) $settings[ 'adText' . $key ];
		}
	}
	foreach ( array( 'Mask', 'Scrub', 'Loop', 'Reverse', 'Hover', 'Replay', 'TabletOff', 'MobileOff' ) as $key ) {
		if ( ! empty( $settings[ 'adText' . $key ] ) ) {
			$out[ lcfirst( $key ) ] = true;
		}
	}
	foreach ( array( 'Phrases', 'Words' ) as $key ) {
		if ( ! empty( $settings[ 'adText' . $key ] ) && is_string( $settings[ 'adText' . $key ] ) ) {
			$text = function_exists( 'bricks_render_dynamic_data' ) ? bricks_render_dynamic_data( $settings[ 'adText' . $key ] ) : $settings[ 'adText' . $key ];
			$out[ lcfirst( $key ) ] = array_values( array_filter( array_map( 'trim', explode( "\n", wp_strip_all_tags( $text ) ) ), 'strlen' ) );
		}
	}
	if ( isset( $settings['adTextCursor'] ) && is_string( $settings['adTextCursor'] ) ) {
		$out['cursor'] = mb_substr( $settings['adTextCursor'], 0, 3 );
	}
	if ( ! empty( $settings['adTextEase'] ) && preg_match( '/^[\w.()]+$/', $settings['adTextEase'] ) ) {
		$out['ease'] = $settings['adTextEase'];
	}
	if ( ! empty( $settings['adTextColor'] ) && is_array( $settings['adTextColor'] ) ) {
		$out['color'] = ad_text_color( $settings['adTextColor'] );
	}
	return $out;
}

add_filter( 'bricks/element/settings', 'ad_text_element_settings', 21 );

function ad_text_element_settings( $settings ) {
	if ( ! is_array( $settings ) || empty( $settings['adTextFx'] ) || is_admin() || ad_addons_is_builder() || ad_addons_switched_off( 'text' ) ) {
		return $settings;
	}
	$config = ad_text_config( $settings );
	if ( ! $config ) {
		return $settings;
	}
	$rows = isset( $settings['_attributes'] ) && is_array( $settings['_attributes'] ) ? $settings['_attributes'] : array();
	if ( in_array( 'data-ad-text', array_column( $rows, 'name' ), true ) ) {
		return $settings;
	}
	$rows[] = array(
		'id'    => 'adtext',
		'name'  => 'data-ad-text',
		// Base64: Bricks legge {…} come dati dinamici e romperebbe il JSON.
		'value' => base64_encode( wp_json_encode( $config ) ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
	);
	$settings['_attributes'] = $rows;

	if ( ad_addons_enqueue_gsap() ) {
		wp_enqueue_script( 'ad-text', AD_ADDONS_URL . 'modules/text/text.js', array( 'gsap-st-js' ), AD_ADDONS_VERSION, true );
		wp_enqueue_style( 'ad-text', AD_ADDONS_URL . 'modules/text/text.css', array(), AD_ADDONS_VERSION );
	}
	return $settings;
}
