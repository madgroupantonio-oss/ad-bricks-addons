<?php
/**
 * Lato sito: testo alternativo e didascalia delle immagini nella lingua della pagina, e selettore [ad_lingue].
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** La libreria media è unica: i testi tradotti stanno accanto a quelli originali. */
function ad_tr_media_text( $id, $key ) {
	if ( is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return '';
	}
	$lang = ad_lang_current();
	if ( ! $lang || ad_lang_default() === $lang ) {
		return '';
	}
	$saved = get_post_meta( $id, $key, true );
	return is_array( $saved ) ? (string) ( $saved[ $lang ] ?? '' ) : '';
}

add_filter(
	'get_post_metadata',
	function ( $value, $post_id, $key, $single ) {
		$text = '_wp_attachment_image_alt' === $key ? ad_tr_media_text( $post_id, '_ad_tr_alt' ) : '';
		return '' === $text ? $value : ( $single ? $text : array( $text ) );
	},
	10,
	4
);
add_filter(
	'wp_get_attachment_caption',
	function ( $caption, $post_id ) {
		$text = ad_tr_media_text( $post_id, '_ad_tr_caption' );
		return '' === $text ? $caption : $text;
	},
	10,
	2
);

add_shortcode(
	'ad_lingue',
	function ( $attrs ) {
		if ( 'own' === ad_lang_engine() ) {
			return ad_lang_on() ? ad_lang_render_switcher( $attrs ) : '';
		}
		if ( ! function_exists( 'pll_the_languages' ) ) {
			return '';
		}
		$out = '';
		foreach ( (array) pll_the_languages( array( 'raw' => 1 ) ) as $lang ) {
			$here = $lang['current_lang'] ? ' aria-current="true"' : '';
			$out .= '<li><a href="' . esc_url( $lang['url'] ) . '" lang="' . esc_attr( $lang['locale'] ) . '" hreflang="' . esc_attr( $lang['locale'] ) . '"' . $here . '>' . esc_html( $lang['name'] ) . '</a></li>';
		}
		return $out ? '<nav class="ad-lingue" aria-label="' . esc_attr__( 'Lingua', 'ad-bricks-addons' ) . '"><ul>' . $out . '</ul></nav>' : '';
	}
);
