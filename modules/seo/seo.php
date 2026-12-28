<?php
/**
 * Modulo "SEO": campi per pagina, meta, dati strutturali, sitemap, robots.txt e llms.txt.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/head.php';
require_once __DIR__ . '/schema.php';
require_once __DIR__ . '/files.php';
require_once __DIR__ . '/scan.php';
require_once __DIR__ . '/redirects.php';
require_once __DIR__ . '/images.php';
if ( is_admin() ) {
	require_once __DIR__ . '/admin.php';
}
add_action(
	'rest_api_init',
	function () {
		require_once __DIR__ . '/rest.php';
		ad_seo_register_routes();
	}
);

/** Campi salvati per ogni contenuto: nome => funzione di pulizia. */
function ad_seo_meta_fields() {
	return array(
		'title'     => 'sanitize_text_field',
		'desc'      => 'sanitize_text_field',
		'keyword'   => 'sanitize_text_field',
		'related'   => 'sanitize_textarea_field',
		'canonical' => 'esc_url_raw',
		'noindex'   => 'ad_seo_sanitize_bool',
		'og_title'  => 'sanitize_text_field',
		'og_desc'   => 'sanitize_text_field',
		'og_image'  => 'esc_url_raw',
		'schema'    => 'ad_seo_sanitize_schema',
	);
}

function ad_seo_sanitize_bool( $value ) {
	return empty( $value ) || 'false' === $value ? '' : '1';
}

/** Dati strutturali scritti a mano per una pagina: JSON con solo i campi previsti e non vuoti. */
function ad_seo_sanitize_schema( $value ) {
	$data   = json_decode( $value, true );
	$fields = array(
		'Service' => array( 'name', 'area', 'price' ),
		'Product' => array( 'name', 'brand', 'sku', 'price', 'stock', 'rating', 'reviews' ),
		'FAQPage' => array(),
	);
	if ( ! is_array( $data ) || ! is_string( $data['type'] ?? null ) || ! isset( $fields[ $data['type'] ] ) ) {
		return '';
	}
	$clean = array( 'type' => $data['type'] );
	foreach ( $fields[ $data['type'] ] as $field ) {
		$text = is_scalar( $data[ $field ] ?? null ) ? sanitize_text_field( (string) $data[ $field ] ) : '';
		if ( '' !== $text ) {
			$clean[ $field ] = $text;
		}
	}
	if ( 'FAQPage' === $data['type'] ) {
		$clean['faq'] = array();
		foreach ( array_slice( is_array( $data['faq'] ?? null ) ? $data['faq'] : array(), 0, 50 ) as $pair ) {
			$question = sanitize_text_field( is_string( $pair[0] ?? null ) ? $pair[0] : '' );
			$answer   = sanitize_textarea_field( is_string( $pair[1] ?? null ) ? $pair[1] : '' );
			if ( $question || $answer ) {
				$clean['faq'][] = array( $question, $answer );
			}
		}
	}
	return wp_json_encode( $clean, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
}

function ad_seo_meta( $post_id, $field ) {
	return (string) get_post_meta( $post_id, '_ad_seo_' . $field, true );
}

function ad_seo_save_meta( $post_id, $values ) {
	$changed = false;
	foreach ( ad_seo_meta_fields() as $field => $sanitize ) {
		if ( ! array_key_exists( $field, $values ) || ! is_scalar( $values[ $field ] ) ) {
			continue;
		}
		$value = $sanitize( (string) $values[ $field ] );
		if ( ad_seo_meta( $post_id, $field ) === $value ) {
			continue;
		}
		$changed = true;
		if ( '' === $value ) {
			delete_post_meta( $post_id, '_ad_seo_' . $field );
		} else {
			// update_post_meta toglie uno strato di barre inverse.
			update_post_meta( $post_id, '_ad_seo_' . $field, wp_slash( $value ) );
		}
	}
	if ( $changed ) {
		ad_seo_scan_outdated( $post_id );
	}
}

/** Tipi di contenuto pubblici, senza allegati e modelli di Bricks. */
function ad_seo_post_types() {
	$types = get_post_types( array( 'public' => true ), 'objects' );
	unset( $types['attachment'], $types['bricks_template'] );
	return array_filter( $types, 'is_post_type_viewable' );
}

/** Un altro plugin SEO acceso: in quel caso non stampiamo nulla, per non avere tutto doppio. */
function ad_seo_conflict() {
	if ( defined( 'WPSEO_VERSION' ) ) {
		return 'Yoast SEO';
	}
	if ( defined( 'RANK_MATH_VERSION' ) ) {
		return 'Rank Math';
	}
	if ( defined( 'SEOPRESS_VERSION' ) ) {
		return 'SEOPress';
	}
	if ( defined( 'AIOSEO_VERSION' ) ) {
		return 'All in One SEO';
	}
	return '';
}

/** Minuscole, senza accenti né punteggiatura: per confrontare le frasi chiave. */
function ad_seo_normalize( $text ) {
	$text = strtolower( remove_accents( wp_strip_all_tags( (string) $text ) ) );
	return trim( preg_replace( '/[^a-z0-9]+/', ' ', $text ) );
}

/** Tutte le frasi chiave di un contenuto: la principale e le correlate. */
function ad_seo_keywords( $post_id ) {
	$list = array_merge( array( ad_seo_meta( $post_id, 'keyword' ) ), preg_split( '/[\n,]+/', ad_seo_meta( $post_id, 'related' ) ) );
	return array_values( array_filter( array_map( 'trim', $list ), 'strlen' ) );
}
