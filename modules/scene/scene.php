<?php
/**
 * Modulo "Scena": composizioni a livelli con una linea del tempo.
 *
 * Con ogni tema: si creano nel pannello "Scene" e si inseriscono con [ad_scene id="1"].
 * In Bricks: elemento annidabile "SupermegaYeah Scena", dove ogni figlio è un livello.
 * L'animazione è in scene.js e non usa GSAP.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/options.php';
require_once __DIR__ . '/render.php';
require_once __DIR__ . '/rest.php';
require_once __DIR__ . '/bricks.php';
if ( is_admin() ) {
	require_once __DIR__ . '/admin.php';
}

const AD_SCENE_CAP = 'edit_others_posts';

add_action(
	'init',
	function () {
		register_post_type(
			'ad_scene',
			array(
				'label'           => __( 'Scene', 'ad-bricks-addons' ),
				'public'          => false,
				'show_ui'         => false,
				'capability_type' => 'post',
				'map_meta_cap'    => true,
				'supports'        => array( 'title' ),
				'can_export'      => true,
			)
		);
		add_shortcode( 'ad_scene', 'ad_scene_shortcode' );
	}
);

add_action( 'rest_api_init', 'ad_scene_register_routes' );

function ad_scene_enqueue() {
	$url = AD_ADDONS_URL . 'modules/scene/';
	wp_enqueue_style( 'ad-scene', $url . 'scene.css', array(), AD_ADDONS_VERSION );
	if ( ! ad_addons_is_builder() && ! ad_addons_switched_off( 'scene' ) ) {
		wp_enqueue_script( 'ad-scene', $url . 'scene.js', array(), AD_ADDONS_VERSION, array( 'in_footer' => true ) );
	}
}

/** Nasconde i livelli finché lo script non è pronto, così non lampeggiano. Senza JavaScript restano visibili. */
function ad_scene_flag() {
	static $done = false;
	if ( $done || ad_addons_is_builder() || ad_addons_switched_off( 'scene' ) ) {
		return '';
	}
	$done = true;
	return "<script>document.documentElement.classList.add('ad-js')</script>";
}

function ad_scene_json( $data ) {
	return esc_attr( wp_json_encode( (object) $data, JSON_UNESCAPED_UNICODE ) );
}

/** Testi dei comandi, solo se servono. */
function ad_scene_labels() {
	return array(
		'prev'  => __( 'Precedente', 'ad-bricks-addons' ),
		'next'  => __( 'Successiva', 'ad-bricks-addons' ),
		'pause' => __( 'Ferma', 'ad-bricks-addons' ),
		'play'  => __( 'Riprendi', 'ad-bricks-addons' ),
		/* translators: %d: numero della scena */
		'go'    => __( 'Scena %d', 'ad-bricks-addons' ),
	);
}

/** [ad_scene id="12"] oppure [ad_scene id="12,15,18" hold="4" fx="slide"] per alternarle. */
function ad_scene_shortcode( $atts ) {
	$atts = array_change_key_case( (array) $atts );
	$html = array();
	foreach ( array_slice( wp_parse_id_list( $atts['id'] ?? '' ), 0, 20 ) as $id ) {
		$data = ad_scene_data( $id );
		if ( $data ) {
			$data = apply_filters( 'ad_scene_data', $data, $id );
			$html[] = ad_scene_html( $data );
		}
	}
	if ( ! $html ) {
		return '';
	}
	ad_scene_enqueue();
	if ( 1 === count( $html ) ) {
		return ad_scene_flag() . $html[0];
	}
	$options = ad_scenes_options();
	$raw     = array();
	foreach ( $options as $key => $option ) {
		$raw[ $key ] = $atts[ strtolower( $key ) ] ?? '';
	}
	$config = ad_scene_clean( $raw, $options ) + array( 'labels' => ad_scene_labels() );
	return ad_scene_flag() . '<div class="ad-scenes" role="group" data-ad-scenes="' . ad_scene_json( $config ) . '"><div class="ad-scenes-track">' . implode( '', $html ) . '</div></div>';
}

/** Dati di una scena salvata, o null se non c'è o è nel cestino. */
function ad_scene_data( $id ) {
	if ( 'ad_scene' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
		return null;
	}
	$data = json_decode( (string) get_post_meta( $id, '_ad_scene', true ), true );
	return is_array( $data ) ? $data : null;
}

/* ---------- Pagina vuota col tema del sito, usata dall'editor per l'anteprima ---------- */

add_action(
	'template_redirect',
	function () {
		if ( ! isset( $_GET['ad_scene_preview'] ) || ! current_user_can( AD_SCENE_CAP ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- sola lettura.
			return;
		}
		nocache_headers();
		show_admin_bar( false );
		add_filter( 'wp_robots', 'wp_robots_no_robots' );
		ad_scene_enqueue();
		echo '<!doctype html><html data-ad-scene-editor ' . get_language_attributes() . '><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'; // phpcs:ignore WordPress.Security.EscapeOutput
		wp_head();
		echo '<style>html,body{margin:0!important;padding:0!important;min-height:0!important;overflow:hidden!important}#ad-preview{user-select:none}#ad-preview .ad-l{cursor:move}#ad-preview .ad-l.is-picked{outline:2px solid #0A8FA8;outline-offset:2px}#ad-preview .ad-l:empty{min-width:20px;min-height:20px}</style></head><body><div id="ad-preview"></div>';
		wp_footer();
		echo '</body></html>';
		exit;
	},
	0
);
