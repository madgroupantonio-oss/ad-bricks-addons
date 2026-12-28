<?php
/**
 * Pannello "Traduzioni" sotto "SupermegaYeah toolkit".
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'ad-addons', __( 'Traduzioni', 'ad-bricks-addons' ), __( 'Traduzioni', 'ad-bricks-addons' ), 'edit_others_posts', 'ad-translate', 'ad_tr_render_page' );
	},
	21
);

function ad_tr_render_page() {
	echo '<div class="wrap ad-panel ad-panel-wide"><h1>' . esc_html__( 'Traduzioni', 'ad-bricks-addons' ) . ' ' . ad_addons_guide_link( 'translate' ) . '</h1><hr class="wp-header-end">';
	if ( ad_tr_ready() ) {
		echo '<div id="ad-translate-app"></div>';
	} else {
		ad_tr_render_setup();
	}
	echo '</div>';
}

/** Cosa manca prima di poter tradurre. */
function ad_tr_render_setup() {
	$on = function_exists( 'pll_languages_list' );
	echo '<section class="ad-card"><h2>' . esc_html__( 'Prima servono le lingue', 'ad-bricks-addons' ) . '</h2>';
	if ( ! $on ) {
		echo '<p>' . esc_html__( 'Delle lingue si occupa Polylang, un plugin gratuito: indirizzi come /en/, menu e selettore. Installalo e attivalo, poi torna qui.', 'ad-bricks-addons' ) . '</p>';
		if ( current_user_can( 'install_plugins' ) ) {
			echo '<p><a class="ad-btn ad-btn-primary" href="' . esc_url( admin_url( 'plugin-install.php?s=polylang&tab=search&type=term' ) ) . '">' . esc_html__( 'Cerca Polylang', 'ad-bricks-addons' ) . '</a></p>';
		}
	} else {
		echo '<p>' . esc_html__( 'In Polylang aggiungi la lingua del sito e almeno un\'altra. Quando te lo chiede, assegna la lingua principale ai contenuti che hai già.', 'ad-bricks-addons' ) . '</p>';
		echo '<p><a class="ad-btn ad-btn-primary" href="' . esc_url( admin_url( 'admin.php?page=mlang' ) ) . '">' . esc_html__( 'Apri le lingue', 'ad-bricks-addons' ) . '</a></p>';
	}
	echo '</section>';
}

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( '_page_ad-translate' !== substr( $hook, -18 ) ) {
			return;
		}
		$url = AD_ADDONS_URL . 'modules/translate/';
		wp_enqueue_style( 'ad-addons-admin', AD_ADDONS_URL . 'assets/admin.css', array(), AD_ADDONS_VERSION );
		wp_enqueue_style( 'ad-translate', $url . 'admin.css', array( 'ad-addons-admin' ), AD_ADDONS_VERSION );
		if ( ! ad_tr_ready() ) {
			return;
		}
		wp_enqueue_script( 'ad-translate', $url . 'build/translate.js', array( 'wp-element', 'wp-api-fetch', 'wp-dom-ready' ), AD_ADDONS_VERSION, true );
		wp_add_inline_script(
			'ad-translate',
			'window.AD_TRANSLATE=' . wp_json_encode(
				array(
					'settings' => current_user_can( 'manage_options' ) ? ad_addons_page_url( 'translate' ) : '',
					'polylang' => current_user_can( 'manage_options' ) ? admin_url( 'admin.php?page=mlang' ) : '',
				),
				JSON_HEX_TAG | JSON_HEX_AMP
			) . ';',
			'before'
		);
	}
);
