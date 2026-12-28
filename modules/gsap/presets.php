<?php
/**
 * Modelli di animazione. Ognuno funziona con tutti i modi di avvio
 * (scroll, ingresso, caricamento, passaggio del mouse, clic).
 *
 * from / to: proprietà GSAP. Senza virgole nei valori: la virgola separa le coppie di data-animate.
 * opts: opzioni di partenza, che i controlli possono cambiare.
 * mode: avvio consigliato, usato quando il controllo è vuoto.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$fade = array( 'opacity' => 0 );
$full = array( 'opacity' => 1 );

return array(
	// Entrate.
	'fade'        => array( __( 'Entrata: dissolvenza', 'ad-bricks-addons' ), $fade, $full ),
	'up'          => array( __( 'Entrata: dal basso', 'ad-bricks-addons' ), $fade + array( 'y' => 60 ), $full + array( 'y' => 0 ) ),
	'down'        => array( __( 'Entrata: dall\'alto', 'ad-bricks-addons' ), $fade + array( 'y' => -60 ), $full + array( 'y' => 0 ) ),
	'left'        => array( __( 'Entrata: da sinistra', 'ad-bricks-addons' ), $fade + array( 'x' => -80 ), $full + array( 'x' => 0 ) ),
	'right'       => array( __( 'Entrata: da destra', 'ad-bricks-addons' ), $fade + array( 'x' => 80 ), $full + array( 'x' => 0 ) ),
	'zoom'        => array( __( 'Entrata: ingrandimento', 'ad-bricks-addons' ), $fade + array( 'scale' => 0.85 ), $full + array( 'scale' => 1 ) ),
	'shrink'      => array( __( 'Entrata: riduzione', 'ad-bricks-addons' ), $fade + array( 'scale' => 1.15 ), $full + array( 'scale' => 1 ) ),
	'rotate'      => array( __( 'Entrata: con rotazione', 'ad-bricks-addons' ), $fade + array( 'rotation' => -8, 'y' => 60 ), $full + array( 'rotation' => 0, 'y' => 0 ) ),
	'flip'        => array( __( 'Entrata: ribaltamento 3D', 'ad-bricks-addons' ), $fade + array( 'rotationX' => -70, 'transformPerspective' => 900 ), $full + array( 'rotationX' => 0, 'transformPerspective' => 900 ) ),
	'blur'        => array( __( 'Entrata: messa a fuoco', 'ad-bricks-addons' ), $fade + array( 'filter' => 'blur(14px)' ), $full + array( 'filter' => 'blur(0px)' ) ),
	'mask-up'     => array( __( 'Entrata: tendina dal basso', 'ad-bricks-addons' ), array( 'clipPath' => 'inset(100% 0% 0% 0%)' ), array( 'clipPath' => 'inset(0% 0% 0% 0%)' ) ),
	'mask-left'   => array( __( 'Entrata: tendina da sinistra', 'ad-bricks-addons' ), array( 'clipPath' => 'inset(0% 100% 0% 0%)' ), array( 'clipPath' => 'inset(0% 0% 0% 0%)' ) ),

	// Scroll.
	'parallax'    => array( __( 'Scroll: parallasse', 'ad-bricks-addons' ), array( 'y' => 80 ), array( 'y' => -80 ), array( 'ease' => 'none', 'start' => 'top bottom', 'end' => 'bottom top' ), 'scroll' ),
	'parallax-x'  => array( __( 'Scroll: scorrimento laterale', 'ad-bricks-addons' ), array( 'x' => 120 ), array( 'x' => -120 ), array( 'ease' => 'none', 'start' => 'top bottom', 'end' => 'bottom top' ), 'scroll' ),
	'scroll-zoom' => array( __( 'Scroll: ingrandimento', 'ad-bricks-addons' ), array( 'scale' => 0.8 ), array( 'scale' => 1 ), array( 'ease' => 'none' ), 'scroll' ),
	'scroll-spin' => array( __( 'Scroll: rotazione', 'ad-bricks-addons' ), array( 'rotation' => 0 ), array( 'rotation' => 180 ), array( 'ease' => 'none', 'start' => 'top bottom', 'end' => 'bottom top' ), 'scroll' ),
	'scroll-out'  => array( __( 'Scroll: uscita in dissolvenza', 'ad-bricks-addons' ), array( 'opacity' => 1, 'y' => 0 ), array( 'opacity' => 0, 'y' => -60 ), array( 'ease' => 'none', 'start' => 'top 20%', 'end' => 'bottom top' ), 'scroll' ),

	// Movimento continuo.
	'float'       => array( __( 'Continuo: fluttuazione', 'ad-bricks-addons' ), array( 'y' => 0 ), array( 'y' => -14 ), array( 'ease' => 'sine.inOut', 'duration' => 2.8 ), 'loop' ),
	'swing'       => array( __( 'Continuo: oscillazione', 'ad-bricks-addons' ), array( 'rotation' => -4 ), array( 'rotation' => 4 ), array( 'ease' => 'sine.inOut', 'duration' => 2.4 ), 'loop' ),
	'pulse'       => array( __( 'Continuo: pulsazione', 'ad-bricks-addons' ), array( 'scale' => 1 ), array( 'scale' => 1.06 ), array( 'ease' => 'sine.inOut', 'duration' => 1.4 ), 'loop' ),
	'spin'        => array( __( 'Continuo: rotazione completa', 'ad-bricks-addons' ), array( 'rotation' => 0 ), array( 'rotation' => 360 ), array( 'ease' => 'none', 'duration' => 12, 'yoyo' => 'false' ), 'loop' ),

	// SVG.
	'draw'        => array( __( 'SVG: disegno del tracciato', 'ad-bricks-addons' ), array(), array(), array( 'fx' => 'draw', 'ease' => 'power1.inOut', 'duration' => 2 ) ),

	// Interazione.
	'lift'        => array( __( 'Interazione: sollevamento', 'ad-bricks-addons' ), array( 'y' => 0 ), array( 'y' => -8 ), array( 'duration' => 0.3 ), 'hover' ),
	'grow'        => array( __( 'Interazione: ingrandimento', 'ad-bricks-addons' ), array( 'scale' => 1 ), array( 'scale' => 1.05 ), array( 'duration' => 0.4 ), 'hover' ),
	'magnet'      => array( __( 'Interazione: calamita verso il mouse', 'ad-bricks-addons' ), array(), array(), array( 'fx' => 'magnet', 'duration' => 0.6 ), 'hover' ),
	'tilt'        => array( __( 'Interazione: inclinazione 3D', 'ad-bricks-addons' ), array(), array(), array( 'fx' => 'tilt', 'duration' => 0.6 ), 'hover' ),

	// Cambio di layout (tecnica Flip).
	'layout'      => array( __( 'Layout: cambio con movimento', 'ad-bricks-addons' ), array(), array(), array( 'fx' => 'layout', 'ease' => 'power2.inOut', 'duration' => 0.7 ), 'click' ),

	'custom'      => array( __( 'Personalizzata (usa Partenza e Arrivo)', 'ad-bricks-addons' ), array(), array() ),
);
