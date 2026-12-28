<?php
/**
 * Pannello delle conversioni sopra le impostazioni, riquadro per i video appena caricati
 * e dati della copia nella scheda di ogni file.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'ad_addons_before_fields',
	function ( $module ) {
		if ( 'media' === $module ) {
			echo '<div id="ad-media-app"></div>';
		}
	}
);

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		$is_panel = 'toplevel_page_ad-addons' === $hook && 'media' === ( $_GET['tab'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification
		$is_media = current_user_can( 'upload_files' ) && ad_addons_get( 'media_videos' ) && ( in_array( $hook, array( 'upload.php', 'media-new.php', 'post.php', 'post-new.php', 'site-editor.php' ), true ) || did_action( 'wp_enqueue_media' ) );
		if ( ! $is_panel && ! $is_media ) {
			return;
		}
		wp_enqueue_style( 'ad-media', AD_ADDONS_URL . 'modules/media/media.css', array(), AD_ADDONS_VERSION );
		wp_enqueue_script( 'ad-media', AD_ADDONS_URL . 'modules/media/build/media.js', array( 'wp-element', 'wp-api-fetch', 'wp-dom-ready' ), AD_ADDONS_VERSION, true );
		wp_add_inline_script(
			'ad-media',
			'window.AD_MEDIA=' . wp_json_encode(
				array(
					'converter' => AD_ADDONS_URL . 'modules/media/build/video.js?ver=' . AD_ADDONS_VERSION,
					'canWebp'   => ad_media_can_webp(),
					'auto'      => (bool) ad_addons_get( 'media_videos' ),
					'quality'   => ad_addons_get( 'media_video_quality' ),
					'height'    => (int) ad_addons_get( 'media_video_height' ),
					'chunk'     => (int) max( 65536, min( 2 * MB_IN_BYTES, wp_max_upload_size() * 0.8 ) ),
				),
				JSON_HEX_TAG | JSON_HEX_AMP
			) . ';',
			'before'
		);
	}
);

/** Scheda del file nella libreria: peso prima e dopo, e la scelta di non convertirlo. */
add_filter(
	'attachment_fields_to_edit',
	function ( $fields, $post ) {
		$is_image = in_array( $post->post_mime_type, AD_MEDIA_IMAGES, true );
		if ( ! $is_image && ! in_array( $post->post_mime_type, AD_MEDIA_VIDEOS, true ) ) {
			return $fields;
		}
		$name   = $is_image ? 'WebP' : 'WebM';
		$state  = get_post_meta( $post->ID, '_ad_media_state', true );
		$before = (int) get_post_meta( $post->ID, '_ad_media_before', true );
		$after  = (int) get_post_meta( $post->ID, '_ad_media_after', true );
		$off    = (bool) get_post_meta( $post->ID, '_ad_media_off', true );
		if ( $off ) {
			$text = __( 'Sul sito va l\'originale.', 'ad-bricks-addons' );
		} elseif ( 'done' === $state && $before ) {
			/* translators: 1: peso prima, 2: peso dopo, 3: percentuale */
			$text = $is_image ? __( 'Da %1$s a %2$s (−%3$d%%), contando tutte le dimensioni.', 'ad-bricks-addons' ) : __( 'Da %1$s a %2$s (−%3$d%%).', 'ad-bricks-addons' );
			$text = sprintf( $text, size_format( $before, 1 ), size_format( $after, 1 ), round( 100 - 100 * $after / $before ) );
		} elseif ( 'none' === $state ) {
			$text = __( 'Va bene l\'originale: la copia peserebbe di più o cambierebbe i colori.', 'ad-bricks-addons' );
		} elseif ( in_array( $state, array( 'error', 'try2' ), true ) ) {
			$text = __( 'Conversione non riuscita: sul sito va l\'originale.', 'ad-bricks-addons' );
		} else {
			$text = __( 'Da convertire.', 'ad-bricks-addons' );
		}
		$key                = 'attachments[' . $post->ID . '][ad_media_off]';
		$fields['ad_media'] = array(
			'label' => $name,
			'input' => 'html',
			'html'  => '<input type="hidden" name="' . esc_attr( $key ) . '" value="0"><label><input type="checkbox" name="' . esc_attr( $key ) . '" value="1"' . checked( $off, true, false ) . '> ' . esc_html__( 'Non convertire', 'ad-bricks-addons' ) . '</label>',
			'helps' => esc_html( $text ),
		);
		return $fields;
	},
	10,
	2
);

add_filter(
	'attachment_fields_to_save',
	function ( $post, $data ) {
		if ( ! isset( $data['ad_media_off'] ) || ! current_user_can( 'edit_post', $post['ID'] ) ) {
			return $post;
		}
		$id  = (int) $post['ID'];
		$off = ! empty( $data['ad_media_off'] );
		if ( $off === (bool) get_post_meta( $id, '_ad_media_off', true ) ) {
			return $post;
		}
		if ( $off ) {
			ad_media_remove( $id );
			update_post_meta( $id, '_ad_media_off', '1' );
			ad_media_purge();
		} else {
			delete_post_meta( $id, '_ad_media_off' );
			if ( in_array( get_post_mime_type( $id ), AD_MEDIA_IMAGES, true ) ) {
				ad_media_later( $id );
			}
		}
		return $post;
	},
	10,
	2
);
