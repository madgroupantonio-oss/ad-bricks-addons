<?php
/**
 * Chi può lavorare sugli eventi. Il ruolo "Gestore eventi" vede solo gli eventi e il suo profilo;
 * chi oggi può modificare gli articoli degli altri continua a poter fare tutto.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const AD_EVENTS_CAP  = 'ad_manage_events';
const AD_EVENTS_ROLE = 'ad_events_manager';

add_action(
	'init',
	function () {
		if ( ! get_role( AD_EVENTS_ROLE ) ) {
			add_role(
				AD_EVENTS_ROLE,
				__( 'Gestore eventi', 'ad-bricks-addons' ),
				array(
					'read'         => true,
					'upload_files' => true,
					AD_EVENTS_CAP  => true,
				)
			);
		}
	}
);

/** I permessi degli eventi seguono quelli degli articoli, più il nuovo ruolo. */
add_filter(
	'user_has_cap',
	function ( $all, $caps ) {
		foreach ( $caps as $cap ) {
			if ( AD_EVENTS_CAP === $cap ) {
				$all[ $cap ] = ! empty( $all[ $cap ] ) || ! empty( $all['edit_others_posts'] );
			} elseif ( '_ad_events' === substr( $cap, -10 ) ) {
				$all[ $cap ] = ! empty( $all[ AD_EVENTS_CAP ] ) || ! empty( $all[ substr( $cap, 0, -9 ) . 'posts' ] );
			}
		}
		return $all;
	},
	10,
	2
);

/** Vero per chi può lavorare solo sugli eventi. */
function ad_events_only( $user = null ) {
	$user = $user ? $user : wp_get_current_user();
	return $user->exists() && user_can( $user, AD_EVENTS_CAP ) && ! user_can( $user, 'edit_posts' );
}

/** Le immagini che ha caricato può descriverle, senza toccare quelle degli altri. */
add_filter(
	'map_meta_cap',
	function ( $caps, $cap, $user_id, $args ) {
		if ( 'edit_post' !== $cap || empty( $args[0] ) || in_array( 'do_not_allow', $caps, true ) ) {
			return $caps;
		}
		$post = get_post( $args[0] );
		return $post && 'attachment' === $post->post_type && (int) $post->post_author === (int) $user_id && user_can( $user_id, AD_EVENTS_CAP ) ? array( 'upload_files' ) : $caps;
	},
	10,
	4
);

add_filter(
	'login_redirect',
	function ( $to, $requested, $user ) {
		if ( $user instanceof WP_User && ad_events_only( $user ) && in_array( $requested, array( '', admin_url(), admin_url( 'profile.php' ) ), true ) ) {
			return admin_url( 'admin.php?page=ad-events' );
		}
		return $to;
	},
	20,
	3
);

add_action(
	'load-index.php',
	function () {
		if ( ad_events_only() ) {
			wp_safe_redirect( admin_url( 'admin.php?page=ad-events' ) );
			exit;
		}
	}
);

add_action(
	'admin_menu',
	function () {
		if ( ad_events_only() ) {
			$GLOBALS['menu'] = array_filter( (array) $GLOBALS['menu'], fn( $item ) => in_array( $item[2], array( 'ad-events', 'profile.php' ), true ) ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		}
	},
	PHP_INT_MAX
);

add_action(
	'admin_bar_menu',
	function ( $bar ) {
		if ( ad_events_only() ) {
			$bar->remove_node( 'new-content' );
		}
	},
	PHP_INT_MAX
);
