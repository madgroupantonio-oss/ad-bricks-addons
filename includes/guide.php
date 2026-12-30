<?php
/**
 * Pagina "Guida": il testo sta in src/guide/ e diventa includes/guide.html con npm run build.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'ad-addons', __( 'Guida', 'ad-bricks-addons' ), __( 'Guida', 'ad-bricks-addons' ), 'edit_others_posts', 'ad-guide', 'ad_addons_render_guide' );
	},
	99
);

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( '_page_ad-guide' === substr( $hook, -14 ) ) {
			wp_enqueue_style( 'ad-addons-admin', AD_ADDONS_URL . 'assets/admin.css', array(), AD_ADDONS_VERSION );
			wp_enqueue_script( 'ad-addons-guide', AD_ADDONS_URL . 'assets/guide.js', array(), AD_ADDONS_VERSION, true );
		}
	}
);

function ad_addons_render_guide() {
	echo '<div class="wrap ad-panel ad-guide"><h1>' . esc_html__( 'Guida', 'ad-bricks-addons' ) . ' <span class="ad-version">' . esc_html( AD_ADDONS_VERSION ) . '</span></h1><hr class="wp-header-end"><div class="ad-guide-grid">';
	readfile( AD_ADDONS_DIR . 'includes/guide' . ( ad_addons_english_on() ? '-en' : '' ) . '.html' ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- file del plugin, senza dati esterni.
	echo '</div></div>';
}

/** Link alla sezione di un modulo. */
function ad_addons_guide_link( $module ) {
	return '<a class="ad-guide-link" href="' . esc_url( admin_url( 'admin.php?page=ad-guide#' . $module ) ) . '">' . esc_html__( 'Guida', 'ad-bricks-addons' ) . '</a>';
}
