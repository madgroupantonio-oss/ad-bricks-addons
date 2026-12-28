<?php
/**
 * Funzioni di Polylang usate da temi e altri plugin, riportate sulle nostre lingue.
 * Solo nelle pagine del sito: in amministrazione Polylang deve potersi attivare senza conflitti.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ad_lang_pll_field( $slug, $field ) {
	$lang = ad_lang_list()[ $slug ] ?? null;
	if ( ! $lang ) {
		return false;
	}
	$map = array(
		'slug'             => $slug,
		'name'             => $lang['name'],
		'locale'           => $lang['locale'],
		'w3c'              => str_replace( '_', '-', $lang['locale'] ),
		'flag_code'        => $lang['flag'],
		'is_rtl'           => (int) $lang['rtl'],
		'term_id'          => $lang['term'],
		'term_taxonomy_id' => $lang['tt'],
		'home_url'         => ad_lang_home( $slug ),
	);
	return OBJECT === $field ? (object) $map : ( $map[ $field ] ?? false );
}

function pll_current_language( $field = 'slug' ) {
	return ad_lang_pll_field( ad_lang_current(), $field );
}

function pll_default_language( $field = 'slug' ) {
	return ad_lang_pll_field( ad_lang_default(), $field );
}

function pll_languages_list( $args = array() ) {
	$field = $args['fields'] ?? 'slug';
	return array_map( fn( $slug ) => ad_lang_pll_field( $slug, $field ? $field : OBJECT ), array_keys( ad_lang_list() ) );
}

function pll_home_url( $lang = '' ) {
	return ad_lang_home( $lang ? $lang : ad_lang_current() );
}

function pll_get_post( $id, $lang = '' ) {
	return ad_lang_get( $id, $lang ? $lang : ad_lang_current() );
}

function pll_get_term( $id, $lang = '' ) {
	return ad_lang_get( $id, $lang ? $lang : ad_lang_current(), 'term' );
}

function pll_get_post_language( $id, $field = 'slug' ) {
	return ad_lang_pll_field( ad_lang_of( $id ), $field );
}

function pll_get_term_language( $id, $field = 'slug' ) {
	return ad_lang_pll_field( ad_lang_of( $id, 'term' ), $field );
}

function pll_get_post_translations( $id ) {
	return ad_lang_links( $id );
}

function pll_get_term_translations( $id ) {
	return ad_lang_links( $id, 'term' );
}

function pll_is_translated_post_type( $type ) {
	return ad_lang_is_type( $type );
}

function pll_is_translated_taxonomy( $tax ) {
	return ad_lang_is_tax( $tax );
}

function pll__( $text ) {
	return ad_lang_t( $text );
}

function pll_e( $text ) {
	echo ad_lang_t( $text ); // phpcs:ignore WordPress.Security.EscapeOutput -- come in Polylang, chi chiama decide.
}

function pll_translate_string( $text, $lang ) {
	return ad_lang_t( $text, $lang );
}

/** Un testo registrato da un tema compare nel pannello, da tradurre. */
function pll_register_string( $name, $text, $group = 'Polylang', $multiline = false ) {
	ad_lang_seen( (string) $text, (string) $group );
}

function pll_the_languages( $args = array() ) {
	$args = wp_parse_args( $args );
	$out  = array();
	foreach ( ad_lang_choices( ! empty( $args['hide_if_no_translation'] ) ) as $slug => $lang ) {
		if ( ! empty( $args['hide_current'] ) && $lang['here'] ) {
			continue;
		}
		$out[ $slug ] = array(
			'id'             => ad_lang_list()[ $slug ]['term'],
			'order'          => count( $out ),
			'slug'           => $slug,
			'locale'         => $lang['tag'],
			'name'           => 'slug' === ( $args['display_names_as'] ?? '' ) ? $slug : $lang['name'],
			'url'            => $lang['url'],
			'flag'           => $lang['flag'] ? AD_ADDONS_URL . 'assets/flags/' . $lang['flag'] . '.svg' : '',
			'current_lang'   => $lang['here'],
			'no_translation' => ! isset( ad_lang_page_urls()[ $slug ] ),
			'classes'        => array_filter( array( 'lang-item', 'lang-item-' . $slug, $lang['here'] ? 'current-lang' : '' ) ),
		);
	}
	if ( ! empty( $args['raw'] ) ) {
		return $out;
	}
	$html = '';
	foreach ( $out as $lang ) {
		$html .= '<li class="' . esc_attr( implode( ' ', $lang['classes'] ) ) . '"><a href="' . esc_url( $lang['url'] ) . '" lang="' . esc_attr( $lang['locale'] ) . '" hreflang="' . esc_attr( $lang['locale'] ) . '">' . esc_html( $lang['name'] ) . '</a></li>';
	}
	if ( ! isset( $args['echo'] ) || $args['echo'] ) {
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- già pulito.
	}
	return $html;
}
