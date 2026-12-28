<?php
/**
 * Modulo "Smooth scroll" con Lenis 1.3 (licenza MIT, in vendor/).
 *
 * Quello di SNN aggiunge a html e body `contain`, `will-change: transform` e
 * `content-visibility`: rompono elementi fissi e sticky e falsano le altezze che
 * servono a ScrollTrigger, con cui non è sincronizzato. Qui niente di tutto questo.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_enqueue_scripts', 'ad_lenis_enqueue', 5 );

function ad_lenis_enqueue() {
	// Due Lenis sulla stessa pagina si contendono lo scroll.
	remove_action( 'wp_enqueue_scripts', 'snn_enqueue_lenis_scripts' );

	if ( ad_addons_is_builder() || is_customize_preview() || ad_addons_switched_off( 'lenis' ) ) {
		return;
	}
	$config = array(
		'lerp'      => (float) ad_addons_get( 'lenis_lerp' ),
		'wheel'     => (float) ad_addons_get( 'lenis_wheel' ),
		'touch'     => (bool) ad_addons_get( 'lenis_touch' ),
		'touchLerp' => (float) ad_addons_get( 'lenis_touch_lerp' ),
		'anchors'   => (bool) ad_addons_get( 'lenis_anchors' ),
		'offset'    => (float) ad_addons_get( 'lenis_offset' ),
		'prevent'   => (string) ad_addons_get( 'lenis_prevent' ),
	);
	wp_enqueue_script( 'ad-lenis-lib', AD_ADDONS_URL . 'modules/lenis/vendor/lenis.min.js', array(), '1.3.32', true );
	wp_enqueue_script( 'ad-lenis', AD_ADDONS_URL . 'modules/lenis/scroll.js', array( 'ad-lenis-lib' ), AD_ADDONS_VERSION, true );
	wp_add_inline_script( 'ad-lenis', 'window.AD_LENIS=' . wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );

	wp_register_style( 'ad-lenis', false, array(), AD_ADDONS_VERSION );
	wp_enqueue_style( 'ad-lenis' );
	wp_add_inline_style( 'ad-lenis', 'html.lenis{height:auto}.lenis:not(.lenis-autoToggle).lenis-stopped{overflow:clip}.lenis.lenis-smooth{scroll-behavior:auto!important}.lenis.lenis-smooth [data-lenis-prevent]{overscroll-behavior:contain}' );
}
