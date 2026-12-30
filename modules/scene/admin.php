<?php
/**
 * Pannello "Scene": elenco ed editor, con anteprima dentro il tema del sito.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'admin_menu',
	function () {
		add_menu_page( __( 'Scene', 'ad-bricks-addons' ), __( 'Scene', 'ad-bricks-addons' ), AD_SCENE_CAP, 'ad-scenes', 'ad_scene_render_page', 'dashicons-images-alt2', 27 );
	}
);

function ad_scene_render_page() {
	echo '<div class="ad-panel ad-scenes-admin"><hr class="wp-header-end"><div id="ad-scenes-app"></div><p>' . ad_addons_guide_link( 'scene' ) . '</p></div>';
}

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( 'toplevel_page_ad-scenes' !== $hook ) {
			return;
		}
		$url = AD_ADDONS_URL . 'modules/scene/';
		wp_enqueue_media();
		wp_enqueue_style( 'ad-addons-admin', AD_ADDONS_URL . 'assets/admin.css', array(), AD_ADDONS_VERSION );
		wp_enqueue_style( 'ad-scene-admin', $url . 'admin.css', array( 'ad-addons-admin' ), AD_ADDONS_VERSION );
		wp_enqueue_script( 'ad-scene-admin', ad_addons_panel_url( 'scene' ), array( 'wp-element', 'wp-api-fetch', 'wp-dom-ready' ), AD_ADDONS_VERSION, true );
		wp_add_inline_script(
			'ad-scene-admin',
			'window.AD_SCENE_ADMIN=' . wp_json_encode(
				array(
					'url'     => admin_url( 'admin.php?page=ad-scenes' ),
					'preview' => add_query_arg( 'ad_scene_preview', '1', home_url( '/' ) ),
					'layer'   => ad_scene_layer_options(),
					'scene'   => ad_scene_options(),
				),
				JSON_HEX_TAG | JSON_HEX_AMP
			) . ';',
			'before'
		);
	}
);
