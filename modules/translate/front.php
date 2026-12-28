<?php
/**
 * Lato sito: testi alternativi nella lingua della pagina e selettore [ad_lingue].
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** La libreria media è unica: il testo alternativo tradotto sta accanto a quello originale. */
add_filter(
	'get_post_metadata',
	function ( $value, $post_id, $key, $single ) {
		if ( '_wp_attachment_image_alt' !== $key || is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ! function_exists( 'pll_current_language' ) ) {
			return $value;
		}
		$lang = pll_current_language();
		if ( ! $lang || pll_default_language() === $lang ) {
			return $value;
		}
		$saved = get_post_meta( $post_id, '_ad_tr_alt', true );
		if ( ! is_array( $saved ) || empty( $saved[ $lang ] ) ) {
			return $value;
		}
		return $single ? $saved[ $lang ] : array( $saved[ $lang ] );
	},
	10,
	4
);

add_shortcode(
	'ad_lingue',
	function () {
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
