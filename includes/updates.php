<?php
/**
 * Aggiornamenti da GitHub.
 *
 * WordPress controlla gli aggiornamenti due volte al giorno. Per i plugin con
 * "Update URI" su github.com chiede la versione al filtro qui sotto.
 * Ogni versione pubblicata contiene update.json e ad-bricks-addons.zip,
 * creati da .github/workflows/release.yml.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Legge update.json dell'ultima versione pubblicata. Restituisce null se non è raggiungibile. */
function ad_addons_remote_release( $repo_url ) {
	$response = wp_remote_get( $repo_url . '/releases/latest/download/update.json', array( 'timeout' => 10 ) );
	if ( 200 !== wp_remote_retrieve_response_code( $response ) ) {
		return null;
	}
	$data = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( ! is_array( $data ) || ! isset( $data['version'] ) || ! preg_match( '/^\d+\.\d+\.\d+$/', (string) $data['version'] ) ) {
		return null;
	}
	return $data;
}

add_filter( 'update_plugins_github.com', 'ad_addons_check_update', 10, 3 );

function ad_addons_check_update( $update, $plugin_data, $plugin_file ) {
	if ( plugin_basename( AD_ADDONS_DIR . 'ad-bricks-addons.php' ) !== $plugin_file ) {
		return $update;
	}

	$repo_url = untrailingslashit( $plugin_data['UpdateURI'] );
	$release  = ad_addons_remote_release( $repo_url );
	if ( ! $release ) {
		return $update;
	}

	return array(
		'slug'    => 'ad-bricks-addons',
		'version' => $release['version'],
		'url'     => $repo_url,
		'icons'   => array( 'default' => AD_ADDONS_URL . 'assets/icon.png' ),
		'package' => $repo_url . '/releases/download/' . $release['version'] . '/ad-bricks-addons.zip',
	);
}

add_filter( 'plugins_api', 'ad_addons_update_details', 10, 3 );

/** Contenuto della finestra "Visualizza i dettagli della versione". */
function ad_addons_update_details( $result, $action, $args ) {
	if ( 'plugin_information' !== $action || ! isset( $args->slug ) || 'ad-bricks-addons' !== $args->slug ) {
		return $result;
	}

	$plugin   = get_plugin_data( AD_ADDONS_DIR . 'ad-bricks-addons.php' );
	$repo_url = untrailingslashit( $plugin['UpdateURI'] );
	$release  = ad_addons_remote_release( $repo_url );
	if ( ! $release ) {
		return new WP_Error( 'ad_addons_update', __( 'Impossibile leggere la versione da GitHub. Riprova più tardi.', 'ad-bricks-addons' ) );
	}

	$notes = isset( $release['changelog'] ) ? (string) $release['changelog'] : '';

	return (object) array(
		'name'          => $plugin['Name'],
		'slug'          => 'ad-bricks-addons',
		'version'       => $release['version'],
		'author'        => esc_html( $plugin['AuthorName'] ),
		'homepage'      => $repo_url,
		'icons'         => array( 'default' => AD_ADDONS_URL . 'assets/icon.png' ),
		'download_link' => $repo_url . '/releases/download/' . $release['version'] . '/ad-bricks-addons.zip',
		'sections'      => array( 'changelog' => wpautop( esc_html( $notes ) ) ),
	);
}
