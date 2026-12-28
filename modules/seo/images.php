<?php
/**
 * Testi alternativi: elenco delle immagini senza descrizione e uso nelle pagine già scritte.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * L'editor di WordPress copia il testo alternativo dentro la pagina quando inserisci l'immagine:
 * se allora era vuoto, resta vuoto. Qui si usa quello scritto dopo nella libreria.
 */
add_filter(
	'wp_content_img_tag',
	function ( $html, $context, $id ) {
		if ( ! $id || preg_match( '/\salt=(["\'])\s*[^"\'\s]/', $html ) ) {
			return $html;
		}
		$alt = trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
		if ( '' === $alt ) {
			return $html;
		}
		$html = preg_replace( '/\salt(=(["\'])\s*\2)?(?=[\s>\/])/', '', $html );
		return preg_replace_callback(
			'/^<img\b/',
			function () use ( $alt ) {
				return '<img alt="' . esc_attr( $alt ) . '"';
			},
			$html
		);
	},
	10,
	3
);

function ad_seo_images_query( $view, $page = 1, $search = '' ) {
	$empty = array(
		'relation' => 'AND',
		array(
			'relation' => 'OR',
			array(
				'key'     => '_wp_attachment_image_alt',
				'compare' => 'NOT EXISTS',
			),
			array(
				'key'   => '_wp_attachment_image_alt',
				'value' => '',
			),
		),
		array(
			'key'     => '_ad_seo_decorative',
			'compare' => 'NOT EXISTS',
		),
	);
	return new WP_Query(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'post_mime_type' => 'image',
			'posts_per_page' => 24,
			'paged'          => max( 1, (int) $page ),
			's'              => $search,
			'orderby'        => 'date ID',
			'order'          => 'DESC',
			'meta_query'     => 'all' === $view ? array() : $empty, // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
}

function ad_seo_rest_images( $request ) {
	$query = ad_seo_images_query( (string) $request['view'], (int) $request['page'], sanitize_text_field( (string) $request['search'] ) );
	$items = array();
	foreach ( $query->posts as $post ) {
		$parent  = $post->post_parent ? get_post( $post->post_parent ) : null;
		$items[] = array(
			'id'         => $post->ID,
			'thumb'      => (string) wp_get_attachment_image_url( $post->ID, 'medium' ),
			'full'       => (string) wp_get_attachment_url( $post->ID ),
			'file'       => wp_basename( (string) get_attached_file( $post->ID ) ),
			'alt'        => (string) get_post_meta( $post->ID, '_wp_attachment_image_alt', true ),
			'decorative' => (bool) get_post_meta( $post->ID, '_ad_seo_decorative', true ),
			'page'       => $parent ? html_entity_decode( get_the_title( $parent ), ENT_QUOTES, 'UTF-8' ) : '',
			'canEdit'    => current_user_can( 'edit_post', $post->ID ),
		);
	}
	return array(
		'items' => $items,
		'total' => (int) $query->found_posts,
		'pages' => (int) $query->max_num_pages,
	);
}

function ad_seo_rest_images_save( $request ) {
	$body  = (array) $request->get_json_params();
	$count = 0;
	foreach ( array_slice( is_array( $body['items'] ?? null ) ? $body['items'] : array(), 0, 100 ) as $item ) {
		$id = absint( $item['id'] ?? 0 );
		if ( ! wp_attachment_is_image( $id ) || ! current_user_can( 'edit_post', $id ) ) {
			continue;
		}
		update_post_meta( $id, '_wp_attachment_image_alt', wp_slash( sanitize_text_field( is_scalar( $item['alt'] ?? '' ) ? (string) $item['alt'] : '' ) ) );
		if ( empty( $item['decorative'] ) ) {
			delete_post_meta( $id, '_ad_seo_decorative' );
		} else {
			update_post_meta( $id, '_ad_seo_decorative', '1' );
		}
		++$count;
	}
	return array( 'count' => $count );
}
