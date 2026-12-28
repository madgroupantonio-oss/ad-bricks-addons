<?php
/**
 * Modulo "Scala progressiva".
 * Stampa nel <head> lo script che applica lo zoom alla pagina in base alla larghezza della finestra.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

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
		// 0 = la scala segue la larghezza della finestra.
		'screen'      => 'screen' === ad_addons_get( 'scale_when' ) ? max( 105, (float) ad_addons_get( 'scale_screen' ) ) / 100 : 0,
		'screenZoom'  => min( 1, max( 0.3, (float) ad_addons_get( 'scale_screen_zoom' ) ) ),
		'keepSel'     => ad_addons_get( 'keep_text' ) ? (string) ad_addons_get( 'keep_text_selector' ) : '',
		'fitSel'      => ad_addons_get( 'fit_titles' ) ? (string) ad_addons_get( 'fit_selector' ) : '',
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
