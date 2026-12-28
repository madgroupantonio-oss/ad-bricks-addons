<?php
/**
 * Pannello SEO sotto "SupermegaYeah toolkit" e riquadro nella modifica di ogni contenuto.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'ad-addons', 'SEO', 'SEO', 'edit_others_posts', 'ad-seo', 'ad_seo_render_page' );
	},
	20
);

function ad_seo_render_page() {
	echo '<div class="wrap ad-panel ad-panel-wide"><h1>SEO ' . ad_addons_guide_link( 'seo' ) . '</h1><hr class="wp-header-end">';
	ad_seo_conflict_notice();
	do_action( 'ad_admin_list_top' );
	echo '<div id="ad-seo-app"></div></div>';
}

function ad_seo_conflict_notice() {
	$other = ad_seo_conflict();
	if ( $other ) {
		/* translators: %s: nome di un altro plugin SEO */
		echo '<div class="notice notice-warning"><p>' . esc_html( sprintf( __( '%s è acceso: finché resta attivo, SupermegaYeah toolkit non scrive nulla nelle pagine, per non avere i meta doppi. Copia i dati, poi disattivalo.', 'ad-bricks-addons' ), $other ) ) . '</p></div>';
	}
}

add_action(
	'ad_addons_before_fields',
	function ( $module ) {
		if ( 'seo' === $module ) {
			ad_seo_conflict_notice();
		}
	}
);

add_action( 'admin_enqueue_scripts', 'ad_seo_enqueue_admin' );

function ad_seo_enqueue_admin( $hook ) {
	$screen  = get_current_screen();
	// WordPress mette all'inizio del nome il titolo del menu, che può cambiare: conta solo la fine.
	$is_page = '_page_ad-seo' === substr( $hook, -12 );
	$is_edit = in_array( $hook, array( 'post.php', 'post-new.php' ), true ) && $screen && isset( ad_seo_post_types()[ $screen->post_type ] );
	if ( ! $is_page && ! $is_edit ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_style( 'ad-addons-admin', AD_ADDONS_URL . 'assets/admin.css', array(), AD_ADDONS_VERSION );
	wp_enqueue_style( 'ad-seo-light', AD_ADDONS_URL . 'modules/seo/light.css', array(), AD_ADDONS_VERSION );
	wp_enqueue_style( 'ad-seo', AD_ADDONS_URL . 'modules/seo/seo.css', array( 'ad-addons-admin' ), AD_ADDONS_VERSION );
	wp_enqueue_script( 'ad-seo', AD_ADDONS_URL . 'modules/seo/build/seo.js', array( 'wp-element', 'wp-api-fetch', 'wp-dom-ready' ), AD_ADDONS_VERSION, true );

	$types = array();
	foreach ( ad_seo_post_types() as $type ) {
		$types[ $type->name ] = $type->labels->name;
	}
	wp_add_inline_script(
		'ad-seo',
		'window.AD_SEO=' . wp_json_encode(
			array(
				'home'      => home_url( '/' ),
				'site'      => html_entity_decode( get_bloginfo( 'name', 'raw' ), ENT_QUOTES, 'UTF-8' ),
				'types'     => $types,
				'lang'      => $is_page ? apply_filters( 'ad_admin_list_lang', '' ) : '',
				'canImport' => current_user_can( 'manage_options' ),
				'settings'  => current_user_can( 'manage_options' ) ? ad_addons_page_url( 'seo' ) : '',
			),
			JSON_HEX_TAG | JSON_HEX_AMP
		) . ';',
		'before'
	);
}

add_action(
	'add_meta_boxes',
	function ( $post_type ) {
		if ( isset( ad_seo_post_types()[ $post_type ] ) ) {
			// Due riquadri SEO nella stessa pagina confondono: resta solo il nostro.
			remove_action( 'add_meta_boxes', 'snn_seo_add_meta_box', 100 );
			add_meta_box( 'ad-seo', 'SEO', 'ad_seo_render_metabox', $post_type, 'normal', 'high' );
		}
	}
);

function ad_seo_render_metabox( $post ) {
	require_once __DIR__ . '/rest.php';
	wp_nonce_field( 'ad_seo_save', 'ad_seo_nonce' );
	echo '<div class="ad-panel ad-panel-box" id="ad-seo-box" data-item="' . esc_attr( wp_json_encode( ad_seo_rest_item( $post ) ) ) . '"></div>';
}

add_action( 'save_post', 'ad_seo_save_metabox' );

function ad_seo_save_metabox( $post_id ) {
	if ( ! isset( $_POST['ad_seo_nonce'], $_POST['ad_seo'] ) || ! wp_verify_nonce( sanitize_key( $_POST['ad_seo_nonce'] ), 'ad_seo_save' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	// save_post scatta anche per altri contenuti salvati nella stessa richiesta.
	if ( ! isset( $_POST['post_ID'] ) || (int) $_POST['post_ID'] !== (int) $post_id ) {
		return;
	}
	ad_seo_save_meta( $post_id, (array) wp_unslash( $_POST['ad_seo'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- pulito in ad_seo_save_meta.
}
