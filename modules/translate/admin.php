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

/** Il pannello serve sempre a chi amministra; a chi scrive solo quando le lingue sono pronte. */
function ad_tr_has_panel() {
	return ad_tr_ready() || ( 'own' === ad_lang_engine() && current_user_can( 'manage_options' ) );
}

function ad_tr_render_page() {
	echo '<div class="wrap ad-panel ad-panel-wide"><h1>' . esc_html__( 'Traduzioni', 'ad-bricks-addons' ) . ' ' . ad_addons_guide_link( 'translate' ) . '</h1><hr class="wp-header-end">';
	if ( 'polylang' === ad_lang_engine() && current_user_can( 'activate_plugins' ) ) {
		$plugin = plugin_basename( POLYLANG_FILE );
		$off    = wp_nonce_url( admin_url( 'plugins.php?action=deactivate&plugin=' . rawurlencode( $plugin ) ), 'deactivate-plugin_' . $plugin );
		echo '<p class="ad-warn">' . esc_html__( 'Le lingue le sta gestendo Polylang. Ora può farlo questo plugin da solo: disattiva Polylang e ritrovi qui lingue, traduzioni e menu.', 'ad-bricks-addons' ) . ' <a href="' . esc_url( $off ) . '">' . esc_html__( 'Disattiva Polylang', 'ad-bricks-addons' ) . '</a></p>';
	}
	if ( ad_tr_has_panel() ) {
		echo '<div id="ad-translate-app"></div>';
	} else {
		ad_tr_render_setup();
	}
	echo '</div>';
}

/** Cosa manca prima di poter tradurre. */
function ad_tr_render_setup() {
	echo '<section class="ad-card"><h2>' . esc_html__( 'Prima servono le lingue', 'ad-bricks-addons' ) . '</h2>';
	if ( 'polylang' === ad_lang_engine() ) {
		echo '<p>' . esc_html__( 'In Polylang aggiungi la lingua del sito e almeno un\'altra, oppure disattivalo e scegli le lingue qui.', 'ad-bricks-addons' ) . '</p>';
	} elseif ( 'wpml' === ad_lang_engine() ) {
		echo '<p>' . esc_html__( 'Su questo sito le lingue le gestisce WPML. Questo modulo funziona da solo o con Polylang, non insieme a WPML.', 'ad-bricks-addons' ) . '</p>';
	} else {
		echo '<p>' . esc_html__( 'Le sceglie un amministratore da questa pagina.', 'ad-bricks-addons' ) . '</p>';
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
		if ( ! ad_tr_has_panel() ) {
			return;
		}
		wp_enqueue_script( 'ad-translate', ad_addons_panel_url( 'translate' ), array( 'wp-element', 'wp-api-fetch', 'wp-dom-ready' ), AD_ADDONS_VERSION, true );
		wp_add_inline_script(
			'ad-translate',
			'window.AD_TRANSLATE=' . wp_json_encode(
				array(
					'settings' => current_user_can( 'manage_options' ) ? ad_addons_page_url( 'translate' ) : '',
					'polylang' => 'polylang' === ad_lang_engine() && current_user_can( 'manage_options' ) ? admin_url( 'admin.php?page=mlang' ) : '',
					'own'      => 'own' === ad_lang_engine() && current_user_can( 'manage_options' ),
					'service'  => true,
					'lang'     => (string) apply_filters( 'ad_admin_list_lang', '' ),
				),
				JSON_HEX_TAG | JSON_HEX_AMP
			) . ';',
			'before'
		);
	}
);
