<?php
/**
 * Elenco dei moduli e caricamento di quelli accesi.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Nomi dei moduli. Per aggiungerne uno: crea modules/<nome>/<nome>.php,
 * aggiungi <nome> qui e la sua descrizione in ad_addons_module_info().
 */
function ad_addons_modules() {
	return array( 'scale' );
}

/**
 * Titolo e descrizione dei moduli, per la pagina impostazioni.
 * Separati dall'elenco perché le traduzioni non vanno usate prima di `init`.
 */
function ad_addons_module_info() {
	return array(
		'scale' => array(
			'label' => __( 'Scala progressiva', 'ad-bricks-addons' ),
			'desc'  => __( 'Mantiene le proporzioni del layout su schermi più grandi e più piccoli. Per provare una pagina senza scala aggiungi ?ad-scale=off all\'indirizzo.', 'ad-bricks-addons' ),
		),
	);
}

/** Un modulo è acceso se l'opzione <nome>_enabled vale 1. Di default è spento. */
function ad_addons_module_active( $module ) {
	$opts = get_option( 'ad_addons_options', array() );
	return is_array( $opts ) && ! empty( $opts[ $module . '_enabled' ] );
}

/** Carica solo i moduli accesi: uno spento non carica PHP, CSS o JavaScript. */
function ad_addons_load_modules() {
	foreach ( ad_addons_modules() as $module ) {
		$file = AD_ADDONS_DIR . "modules/{$module}/{$module}.php";
		if ( ad_addons_module_active( $module ) && is_readable( $file ) ) {
			require_once $file;
		}
	}
}

/** Vero dentro l'editor di Bricks. Da usare da `wp` in poi. */
function ad_addons_is_builder() {
	foreach ( array( 'bricks_is_builder', 'bricks_is_builder_main', 'bricks_is_builder_iframe' ) as $fn ) {
		if ( function_exists( $fn ) && call_user_func( $fn ) ) {
			return true;
		}
	}
	return isset( $_GET['bricks'] ); // phpcs:ignore WordPress.Security.NonceVerification
}
