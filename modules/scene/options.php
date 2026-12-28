<?php
/**
 * Opzioni di scena e livello: un solo elenco per i controlli di Bricks, l'editor
 * di WordPress, la pulizia dei dati e scene.js, che legge gli stessi nomi.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ad_scene_presets() {
	return array(
		'fade'    => __( 'Dissolvenza', 'ad-bricks-addons' ),
		'up'      => __( 'Dal basso', 'ad-bricks-addons' ),
		'down'    => __( 'Dall\'alto', 'ad-bricks-addons' ),
		'left'    => __( 'Da sinistra', 'ad-bricks-addons' ),
		'right'   => __( 'Da destra', 'ad-bricks-addons' ),
		'zoomin'  => __( 'Zoom da piccolo', 'ad-bricks-addons' ),
		'zoomout' => __( 'Zoom da grande', 'ad-bricks-addons' ),
		'grow'    => __( 'Cresce dal centro', 'ad-bricks-addons' ),
		'turn'    => __( 'Rotazione', 'ad-bricks-addons' ),
		'blur'    => __( 'Sfocatura', 'ad-bricks-addons' ),
		'wipe'    => __( 'Tendina da sinistra', 'ad-bricks-addons' ),
		'wipeup'  => __( 'Tendina dal basso', 'ad-bricks-addons' ),
		'draw'    => __( 'Disegno del tracciato (SVG)', 'ad-bricks-addons' ),
		'custom'  => __( 'Solo i valori scritti sotto', 'ad-bricks-addons' ),
	);
}

/** Stessi effetti, detti dalla parte di chi esce. */
function ad_scene_exits() {
	return array(
		'fade'    => __( 'Dissolvenza', 'ad-bricks-addons' ),
		'up'      => __( 'Verso il basso', 'ad-bricks-addons' ),
		'down'    => __( 'Verso l\'alto', 'ad-bricks-addons' ),
		'left'    => __( 'Verso sinistra', 'ad-bricks-addons' ),
		'right'   => __( 'Verso destra', 'ad-bricks-addons' ),
		'zoomin'  => __( 'Rimpicciolisce', 'ad-bricks-addons' ),
		'zoomout' => __( 'Ingrandisce', 'ad-bricks-addons' ),
		'grow'    => __( 'Si chiude al centro', 'ad-bricks-addons' ),
		'turn'    => __( 'Rotazione', 'ad-bricks-addons' ),
		'blur'    => __( 'Sfocatura', 'ad-bricks-addons' ),
		'wipe'    => __( 'Tendina verso sinistra', 'ad-bricks-addons' ),
		'wipeup'  => __( 'Tendina verso il basso', 'ad-bricks-addons' ),
		'custom'  => __( 'Solo i valori scritti sotto', 'ad-bricks-addons' ),
	);
}

function ad_scene_layer_options() {
	$enter  = array( 'in', '!=', '' );
	$leave  = array( 'out', '!=', '' );
	$loop   = array( 'loop', '!=', '' );
	$morph  = array( 'morph', '!=', '' );
	$none   = __( 'Nessuno', 'ad-bricks-addons' );
	$values = function ( $prefix, $when, $hint ) {
		return array(
			$prefix . 'X' => array( 'number', __( 'Spostamento orizzontale (px)', 'ad-bricks-addons' ), $when, $hint ),
			$prefix . 'Y' => array( 'number', __( 'Spostamento verticale (px)', 'ad-bricks-addons' ), $when, $hint ),
			$prefix . 'S' => array( 'number', __( 'Scala (1 = normale)', 'ad-bricks-addons' ), $when, $hint, array( 'step' => 0.05 ) ),
			$prefix . 'R' => array( 'number', __( 'Rotazione (gradi)', 'ad-bricks-addons' ), $when, $hint ),
			$prefix . 'O' => array( 'number', __( 'Opacità (da 0 a 1)', 'ad-bricks-addons' ), $when, $hint, array( 'step' => 0.05, 'min' => 0, 'max' => 1 ) ),
			$prefix . 'B' => array( 'number', __( 'Sfocatura (px)', 'ad-bricks-addons' ), $when, $hint, array( 'min' => 0 ) ),
		);
	};
	$auto   = __( 'Dal modello', 'ad-bricks-addons' );
	return array(
		'in'         => array( 'select', __( 'Ingresso', 'ad-bricks-addons' ), null, $none, ad_scene_presets(), 'head' => __( 'Ingresso', 'ad-bricks-addons' ) ),
		'start'      => array( 'number', __( 'Inizio (secondi)', 'ad-bricks-addons' ), $enter, '0', array( 'step' => 0.1, 'min' => 0 ) ),
		'dur'        => array( 'number', __( 'Durata (secondi)', 'ad-bricks-addons' ), $enter, '0.8', array( 'step' => 0.1, 'min' => 0 ) ),
		'ease'       => array(
			'select',
			__( 'Curva', 'ad-bricks-addons' ),
			$enter,
			__( 'Morbida', 'ad-bricks-addons' ),
			array(
				'linear'  => __( 'Lineare', 'ad-bricks-addons' ),
				'soft'    => __( 'Morbida', 'ad-bricks-addons' ),
				'strong'  => __( 'Decisa', 'ad-bricks-addons' ),
				'inout'   => __( 'Morbida ai due lati', 'ad-bricks-addons' ),
				'slow'    => __( 'Parte lenta', 'ad-bricks-addons' ),
				'back'    => __( 'Con rimbalzo leggero', 'ad-bricks-addons' ),
				'elastic' => __( 'Elastica', 'ad-bricks-addons' ),
				'bounce'  => __( 'Rimbalzo', 'ad-bricks-addons' ),
			),
		),
	) + $values( 'f', $enter, $auto ) + array(
		'out'        => array( 'select', __( 'Uscita', 'ad-bricks-addons' ), null, $none, ad_scene_exits(), 'head' => __( 'Uscita', 'ad-bricks-addons' ) ),
		'end'        => array( 'number', __( 'Inizio dell\'uscita (secondi)', 'ad-bricks-addons' ), $leave, '3', array( 'step' => 0.1, 'min' => 0 ) ),
		'outDur'     => array( 'number', __( 'Durata dell\'uscita (secondi)', 'ad-bricks-addons' ), $leave, '0.6', array( 'step' => 0.1, 'min' => 0 ) ),
	) + $values( 't', $leave, $auto ) + array(
		'loop'       => array(
			'select',
			__( 'Movimento continuo', 'ad-bricks-addons' ),
			null,
			$none,
			array(
				'float'  => __( 'Fluttua su e giù', 'ad-bricks-addons' ),
				'sway'   => __( 'Fluttua di lato', 'ad-bricks-addons' ),
				'pulse'  => __( 'Pulsa', 'ad-bricks-addons' ),
				'swing'  => __( 'Dondola', 'ad-bricks-addons' ),
				'rotate' => __( 'Gira su sé stesso', 'ad-bricks-addons' ),
			),
			'head' => __( 'Movimento continuo', 'ad-bricks-addons' ),
		),
		'loopAmt'    => array( 'number', __( 'Ampiezza', 'ad-bricks-addons' ), $loop, '', 'desc' => __( 'Pixel se fluttua, percentuale se pulsa, gradi se dondola. Se gira, un numero negativo cambia il verso.', 'ad-bricks-addons' ) ),
		'loopDur'    => array( 'number', __( 'Durata di un giro (secondi)', 'ad-bricks-addons' ), $loop, '3', array( 'step' => 0.5, 'min' => 0 ) ),
		'depth'      => array( 'number', __( 'Profondità (da -10 a 10)', 'ad-bricks-addons' ), null, '0', array( 'min' => -10, 'max' => 10 ), 'head' => __( 'Profondità', 'ad-bricks-addons' ), 'desc' => __( 'Quanto si sposta con il mouse o con lo scorrimento, se la scena lo prevede.', 'ad-bricks-addons' ) ),
		'morph'      => array( 'path', __( 'Il tracciato diventa', 'ad-bricks-addons' ), null, 'M0 0 …', 'head' => __( 'Trasformazione (SVG)', 'ad-bricks-addons' ), 'desc' => __( 'Incolla il valore d="…" del tracciato finale. Vale per il primo tracciato del livello, con lo stesso viewBox.', 'ad-bricks-addons' ) ),
		'morphStart' => array( 'number', __( 'Inizio (secondi)', 'ad-bricks-addons' ), $morph, '0', array( 'step' => 0.1, 'min' => 0 ) ),
		'morphDur'   => array( 'number', __( 'Durata (secondi)', 'ad-bricks-addons' ), $morph, '1.5', array( 'step' => 0.1, 'min' => 0 ) ),
		'morphLoop'  => array( 'checkbox', __( 'Avanti e indietro senza fine', 'ad-bricks-addons' ), $morph ),
	);
}

function ad_scene_options() {
	$cycle = array( 'trigger', '!=', array( 'scroll', 'hover' ) );
	return array(
		'trigger'    => array(
			'select',
			__( 'Quando parte', 'ad-bricks-addons' ),
			null,
			__( 'Quando entra nello schermo', 'ad-bricks-addons' ),
			array(
				'view'   => __( 'Quando entra nello schermo', 'ad-bricks-addons' ),
				'load'   => __( 'Al caricamento della pagina', 'ad-bricks-addons' ),
				'hover'  => __( 'Al passaggio del mouse', 'ad-bricks-addons' ),
				'click'  => __( 'Al clic', 'ad-bricks-addons' ),
				'scroll' => __( 'Segue lo scorrimento', 'ad-bricks-addons' ),
			),
		),
		'delay'      => array( 'number', __( 'Attesa prima di partire (secondi)', 'ad-bricks-addons' ), array( 'trigger', '!=', array( 'scroll', 'hover', 'click' ) ), '0', array( 'step' => 0.1, 'min' => 0 ) ),
		'total'      => array( 'number', __( 'Durata totale (secondi)', 'ad-bricks-addons' ), null, __( 'Automatica', 'ad-bricks-addons' ), array( 'step' => 0.1, 'min' => 0 ), 'desc' => __( 'Vuota = fino alla fine dell\'ultimo livello.', 'ad-bricks-addons' ) ),
		'repeat'     => array( 'number', __( 'Ripetizioni', 'ad-bricks-addons' ), $cycle, '0', array( 'min' => -1 ), 'desc' => __( '0 = una volta sola, -1 = senza fine.', 'ad-bricks-addons' ) ),
		'gap'        => array( 'number', __( 'Pausa tra un giro e l\'altro (secondi)', 'ad-bricks-addons' ), $cycle, '0', array( 'step' => 0.1, 'min' => 0 ) ),
		'yoyo'       => array( 'checkbox', __( 'Un giro avanti e uno indietro', 'ad-bricks-addons' ), $cycle ),
		'hoverPause' => array( 'checkbox', __( 'Pausa quando il mouse è sopra', 'ad-bricks-addons' ), $cycle ),
		'pauseBtn'   => array( 'checkbox', __( 'Mostra un pulsante per fermarla', 'ad-bricks-addons' ), null, 'desc' => __( 'Consigliato se si muove senza fine: è richiesto dalle regole di accessibilità.', 'ad-bricks-addons' ) ),
		'mouse'      => array( 'checkbox', __( 'Profondità con il mouse', 'ad-bricks-addons' ), null ),
		'parallax'   => array( 'checkbox', __( 'Profondità con lo scorrimento', 'ad-bricks-addons' ), null ),
		'off'        => array(
			'select',
			__( 'Ferma su', 'ad-bricks-addons' ),
			null,
			__( 'Nessun dispositivo', 'ad-bricks-addons' ),
			array(
				'mobile' => __( 'Telefono', 'ad-bricks-addons' ),
				'tablet' => __( 'Tablet e telefono', 'ad-bricks-addons' ),
			),
			'desc' => __( 'Mostra la scena completa, senza movimento.', 'ad-bricks-addons' ),
		),
	);
}

/** Opzioni di una sequenza di scene. */
function ad_scenes_options() {
	return array(
		'fx'         => array(
			'select',
			__( 'Passaggio', 'ad-bricks-addons' ),
			null,
			__( 'Dissolvenza', 'ad-bricks-addons' ),
			array(
				'fade'  => __( 'Dissolvenza', 'ad-bricks-addons' ),
				'slide' => __( 'Scorrimento', 'ad-bricks-addons' ),
				'none'  => __( 'Nessuno', 'ad-bricks-addons' ),
			),
		),
		'speed'      => array( 'number', __( 'Durata del passaggio (secondi)', 'ad-bricks-addons' ), null, '0.7', array( 'step' => 0.1, 'min' => 0 ) ),
		'hold'       => array( 'number', __( 'Quanto resta ferma ogni scena alla fine (secondi)', 'ad-bricks-addons' ), null, '3', array( 'step' => 0.5, 'min' => 0 ) ),
		'manual'     => array( 'checkbox', __( 'Cambia solo con i comandi', 'ad-bricks-addons' ), null ),
		'once'       => array( 'checkbox', __( 'Fermati all\'ultima scena', 'ad-bricks-addons' ), null ),
		'hoverPause' => array( 'checkbox', __( 'Pausa quando il mouse è sopra', 'ad-bricks-addons' ), null ),
		'noArrows'   => array( 'checkbox', __( 'Nascondi le frecce', 'ad-bricks-addons' ), null ),
		'noDots'     => array( 'checkbox', __( 'Nascondi i punti', 'ad-bricks-addons' ), null ),
	);
}

/**
 * Tiene solo le opzioni previste, con valori validi.
 *
 * @param array  $raw     Valori ricevuti.
 * @param array  $options Elenco di riferimento.
 * @param string $prefix  Prefisso delle chiavi (in Bricks "adLy" e l'iniziale maiuscola).
 */
function ad_scene_clean( $raw, $options, $prefix = '' ) {
	$out = array();
	foreach ( $options as $key => $option ) {
		$value = $raw[ $prefix ? $prefix . ucfirst( $key ) : $key ] ?? '';
		if ( ! is_scalar( $value ) || '' === $value || false === $value ) {
			continue;
		}
		if ( 'number' === $option[0] ) {
			$value = str_replace( ',', '.', (string) $value );
			if ( is_numeric( $value ) ) {
				$out[ $key ] = (float) $value;
			}
		} elseif ( 'select' === $option[0] ) {
			if ( isset( $option[4][ $value ] ) ) {
				$out[ $key ] = (string) $value;
			}
		} elseif ( 'checkbox' === $option[0] ) {
			if ( $value ) {
				$out[ $key ] = 1;
			}
		} elseif ( preg_match( '/^[\sMmLlHhVvCcSsQqTtAaZz0-9.,eE+\-]+$/', $value ) ) {
			$out[ $key ] = trim( $value );
		}
	}
	return $out;
}
