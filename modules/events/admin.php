<?php
/**
 * Pannello "Eventi": elenco, modifica e prenotazioni in un'unica pagina.
 * Prende il posto delle schermate standard di WordPress per questo contenuto.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ad_events_admin_url( $args = array() ) {
	return add_query_arg( array( 'page' => 'ad-events' ) + $args, admin_url( 'admin.php' ) );
}

add_action(
	'admin_menu',
	function () {
		add_menu_page( __( 'Eventi', 'ad-bricks-addons' ), __( 'Eventi', 'ad-bricks-addons' ), AD_EVENTS_CAP, 'ad-events', 'ad_events_render_page', 'dashicons-calendar-alt', 26 );
	}
);

/** La scheda del passaggio serve solo dove c'è, o c'era, Events Manager. */
function ad_events_em_tab() {
	require_once __DIR__ . '/em/read.php';
	return (bool) ad_em_found();
}

function ad_events_render_page() {
	echo '<div class="ad-panel ad-events-admin"><hr class="wp-header-end">';
	if ( ! isset( $_GET['evento'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		do_action( 'ad_admin_list_top' );
	}
	echo '<div id="ad-events-app"></div>' . ( current_user_can( 'edit_others_posts' ) ? '<p>' . ad_addons_guide_link( 'events' ) . '</p>' : '' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- già pulito.
}

// Le schermate standard portano alla nostra, da qualunque link ci si arrivi.
add_filter(
	'get_edit_post_link',
	function ( $link, $post_id ) {
		return $link && 'ad_event' === get_post_type( $post_id ) ? ad_events_admin_url( array( 'evento' => $post_id ) ) : $link;
	},
	10,
	2
);

add_action(
	'current_screen',
	function ( $screen ) {
		if ( 'ad_event' !== $screen->post_type || ! current_user_can( AD_EVENTS_CAP ) || 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification
		if ( 'post' === $screen->base && ( ! isset( $_GET['action'] ) || 'edit' === $_GET['action'] ) ) {
			$id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
			wp_safe_redirect( ad_events_admin_url( array( 'evento' => $id ? $id : 'nuovo' ) ) );
			exit;
		}
		if ( 'edit' === $screen->base && ! isset( $_GET['post_status'] ) && ! isset( $_GET['action'] ) ) {
			wp_safe_redirect( ad_events_admin_url() );
			exit;
		}
		// phpcs:enable
	}
);

add_action( 'admin_enqueue_scripts', 'ad_events_enqueue_admin' );

function ad_events_enqueue_admin( $hook ) {
	if ( 'toplevel_page_ad-events' !== $hook ) {
		return;
	}
	require_once __DIR__ . '/rest.php';
	$url  = AD_ADDONS_URL . 'modules/events/';
	$away = ad_net_away();
	wp_enqueue_media();
	wp_enqueue_editor();
	wp_enqueue_style( 'ad-addons-admin', AD_ADDONS_URL . 'assets/admin.css', array(), AD_ADDONS_VERSION );
	wp_enqueue_style( 'ad-leaflet', $url . 'vendor/leaflet.css', array(), '1.9.4' );
	wp_enqueue_style( 'ad-events-admin', $url . 'admin.css', array( 'ad-addons-admin' ), AD_ADDONS_VERSION );
	wp_enqueue_script( 'ad-leaflet', $url . 'vendor/leaflet.js', array(), '1.9.4', true );
	wp_enqueue_script( 'ad-events-admin', ad_addons_panel_url( 'events' ), array( 'wp-element', 'wp-api-fetch', 'wp-dom-ready', 'ad-leaflet' ), AD_ADDONS_VERSION, true );
	$statuses = array();
	foreach ( ad_events_statuses() as $value => $label ) {
		$statuses[] = array( $value, $label );
	}
	if ( $away ) {
		// Le immagini si scelgono e si caricano nella libreria del sito principale.
		wp_add_inline_script( 'ad-events-admin', 'jQuery.ajaxPrefilter(function(o){if(/admin-ajax\.php/.test(o.url)&&"string"===typeof o.data)o.data+="&ad_net=1"});if(window._wpPluploadSettings)_wpPluploadSettings.defaults.multipart_params.ad_net=1;', 'before' );
	}
	wp_add_inline_script(
		'ad-events-admin',
		'window.AD_EVENTS_ADMIN=' . wp_json_encode(
			array(
				'url'      => ad_events_admin_url(),
				'images'   => $url . 'vendor/images/',
				'statuses' => $statuses,
				'fields'   => ad_events_custom_fields(),
				'manage'   => current_user_can( 'manage_options' ) && ! $away,
				'cats'     => ad_events_edit_cats(),
				'bookings' => ad_events_see_bookings(),
				'trash'    => $away || ! current_user_can( 'edit_posts' ) ? '' : admin_url( 'edit.php?post_type=ad_event&post_status=trash' ),
				'net'      => ad_net_on() ? array(
					'site'  => get_current_blog_id(),
					'main'  => get_main_site_id(),
					'sites' => array_map( null, array_keys( ad_net_sites() ), array_values( ad_net_sites() ) ),
					'cat'   => ad_net_category(),
				) : null,
				'settings' => current_user_can( 'manage_options' ) ? ad_addons_page_url( 'events' ) : '',
				'today'    => current_time( 'Y-m-d' ),
				'csv'      => wp_nonce_url( admin_url( 'admin-post.php?action=ad_events_csv' ), 'ad_events_csv' ),
				'em'       => current_user_can( 'manage_options' ) && ! $away && ad_events_em_tab(),
				'cron'     => defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON,
			),
			JSON_HEX_TAG | JSON_HEX_AMP
		) . ';',
		'before'
	);
}

add_action(
	'ad_addons_before_fields',
	function ( $module ) {
		if ( 'network' === $module && ad_net_on() ) {
			ad_net_render_status();
		}
		if ( 'events' === $module && ad_net_on() ) {
			if ( ad_net_away() ) {
				echo '<section class="ad-card"><h2>' . esc_html__( 'Eventi di rete', 'ad-bricks-addons' ) . '</h2><p>' . esc_html__( 'Questo sito mostra gli eventi della rete. Categorie, campi in più e siti che partecipano si gestiscono dal sito principale. Le prenotazioni sono spente.', 'ad-bricks-addons' ) . '</p></section>';
			} else {
				echo '<section class="ad-card"><h2>' . esc_html__( 'Eventi di rete', 'ad-bricks-addons' ) . '</h2><p>' . esc_html__( 'Gli eventi di questo sito si possono mostrare anche negli altri. Siti che partecipano e indirizzi:', 'ad-bricks-addons' ) . ' <a href="' . esc_url( ad_addons_page_url( 'network' ) ) . '">' . esc_html__( 'Impostazioni di Eventi di rete', 'ad-bricks-addons' ) . '</a></p></section>';
			}
		} elseif ( 'events' === $module ) {
			echo '<section class="ad-card"><h2>' . esc_html__( 'Perché le email arrivino', 'ad-bricks-addons' ) . '</h2><p>' . esc_html__( 'Il sito deve spedire con un SMTP, altrimenti conferme e promemoria finiscono spesso nello spam.', 'ad-bricks-addons' ) . '</p><p>' . esc_html__( 'I promemoria partono quando qualcuno visita il sito. Su SiteGround imposta un cron reale ogni ora in Site Tools > Devs > Cron Jobs, così partono anche senza visite.', 'ad-bricks-addons' ) . '</p></section>';
		}
		if ( 'events' === $module ) {
			$codes = array(
				'[ad_events layout="grid"]'      => __( 'Gli eventi in programma. Layout: calendar, list, grid, cover, color, slider.', 'ad-bricks-addons' ),
				'[ad_events layout="list" per_page="6" cats="musica" filters="cat,when,search" paging="more"]' => __( 'Con filtri e pagine. paging: more, infinite, numbers, month, none. Altre opzioni: featured="1", unique="1", scope="past".', 'ad-bricks-addons' ),
				'[ad_events scope="past" cats="musica" paging="numbers"]' => __( 'Gli eventi passati di una categoria, dal più recente. Puoi mettere più elenchi nella stessa pagina.', 'ad-bricks-addons' ),
				'[ad_event id="123" parts="info,booking,map"]' => __( 'Le parti di un evento: info, links, dates, booking, gallery, map.', 'ad-bricks-addons' ),
			);
			echo '<section class="ad-card"><h2>' . esc_html__( 'Mostrare gli eventi', 'ad-bricks-addons' ) . '</h2><p>' . esc_html__( 'In Bricks usa gli elementi "SupermegaYeah Eventi" e "SupermegaYeah Scheda evento". Con ogni altro tema o costruttore incolla uno di questi codici in una pagina.', 'ad-bricks-addons' ) . '</p>';
			foreach ( $codes as $code => $text ) {
				echo '<p><code>' . esc_html( $code ) . '</code><br>' . esc_html( $text ) . '</p>';
			}
			echo '</section>';
		}
	}
);

/* ---------- Prenotazioni in un file per Excel ---------- */

add_action(
	'admin_post_ad_events_csv',
	function () {
		require_once __DIR__ . '/rest.php';
		if ( ! ad_events_see_bookings() ) {
			wp_die( esc_html__( 'Non hai i permessi per questa operazione.', 'ad-bricks-addons' ), 403 );
		}
		check_admin_referer( 'ad_events_csv' );
		$event = isset( $_GET['event'] ) ? absint( $_GET['event'] ) : 0;
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="prenotazioni-' . gmdate( 'Y-m-d' ) . '.csv"' );
		$out = fopen( 'php://output', 'w' );
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- Excel riconosce così gli accenti.
		$put = function ( $row ) use ( $out ) {
			$row = array_map(
				function ( $value ) {
					$value = (string) $value;
					// Un testo che inizia così verrebbe eseguito come formula.
					return preg_match( '/^[=+\-@\t\r]/', $value ) ? "'" . $value : $value;
				},
				$row
			);
			fputcsv( $out, $row, ';', '"', '' );
		};
		$put( array( 'Evento', 'Data', 'Nome', 'Email', 'Telefono', 'Posti', 'Note', 'Stato', 'Inviata' ) );
		foreach ( ad_events_booking_rows( $event ) as $b ) {
			$put( array( ad_events_plain( get_the_title( $b->event_id ) ), $b->start_at, $b->name, $b->email, $b->phone, $b->seats, $b->note, 'confirmed' === $b->status ? 'Confermata' : 'Annullata', $b->created_at ) );
		}
		exit;
	}
);
