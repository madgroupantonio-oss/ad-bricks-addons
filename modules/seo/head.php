<?php
/**
 * Titolo, meta description, canonical, robots, Open Graph.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp', 'ad_seo_setup_head', 1 );

// La SEO di SNN decide già a init se scrivere meta, sitemap, robots.txt e llms.txt.
add_action(
	'init',
	function () {
		if ( ! is_admin() && ! ad_seo_conflict() ) {
			add_filter( 'option_snn_seo_enabled', '__return_false' );
		}
	},
	-10
);

function ad_seo_setup_head() {
	if ( is_admin() || is_feed() || ad_seo_conflict() || ad_addons_is_builder() ) {
		return;
	}
	// Bricks ha i suoi meta: accesi insieme sarebbero doppi.
	add_filter( 'bricks/frontend/disable_seo', '__return_true' );
	add_filter( 'bricks/frontend/disable_opengraph', '__return_true' );

	remove_action( 'wp_head', 'rel_canonical' );
	add_filter( 'pre_get_document_title', 'ad_seo_document_title', 110 );
	add_filter( 'wp_robots', 'ad_seo_robots' );
	add_action( 'wp_head', 'ad_seo_print_head', 2 );
}

/** Contenuto della pagina attuale, compresa la pagina usata come home o blog. */
function ad_seo_current_post() {
	if ( is_singular() ) {
		return get_queried_object_id();
	}
	if ( is_home() && ! is_front_page() ) {
		return (int) get_option( 'page_for_posts' );
	}
	return 0;
}

function ad_seo_apply_template( $title ) {
	$text = strtr(
		(string) ad_addons_get( 'seo_title_template' ),
		array(
			'%titolo%' => $title,
			'%sep%'    => (string) ad_addons_get( 'seo_separator' ),
			'%sito%'   => get_bloginfo( 'name', 'display' ),
		)
	);
	return trim( preg_replace( '/\s+/', ' ', $text ) );
}

/** Titolo SEO di un contenuto: quello scritto, quello di Bricks o il modello. */
function ad_seo_post_title( $post_id ) {
	$title = ad_seo_meta( $post_id, 'title' );
	return '' !== $title ? $title : ad_seo_auto_title( $post_id );
}

/** Titolo usato quando il campo SEO è vuoto. Lo mostra anche l'anteprima nel pannello. */
function ad_seo_auto_title( $post_id ) {
	$title = ad_seo_bricks_setting( $post_id, 'documentTitle' );
	if ( '' !== $title ) {
		return $title;
	}
	if ( (int) get_option( 'page_on_front' ) === (int) $post_id && 'page' === get_option( 'show_on_front' ) ) {
		$tagline = get_bloginfo( 'description', 'display' );
		return get_bloginfo( 'name', 'display' ) . ( $tagline ? ' ' . ad_addons_get( 'seo_separator' ) . ' ' . $tagline : '' );
	}
	return ad_seo_apply_template( wp_strip_all_tags( get_the_title( $post_id ) ) );
}

function ad_seo_post_description( $post_id ) {
	$desc = ad_seo_meta( $post_id, 'desc' );
	return '' !== $desc ? $desc : ad_seo_auto_description( $post_id );
}

/** Descrizione usata quando il campo SEO è vuoto: quella di Bricks o il riassunto. */
function ad_seo_auto_description( $post_id ) {
	$desc = ad_seo_bricks_setting( $post_id, 'metaDescription' );
	if ( '' === $desc && has_excerpt( $post_id ) ) {
		$desc = wp_strip_all_tags( get_post_field( 'post_excerpt', $post_id ) );
	}
	return trim( preg_replace( '/\s+/', ' ', $desc ) );
}

/** Titolo e descrizione già scritti nelle impostazioni pagina di Bricks. */
function ad_seo_bricks_setting( $post_id, $key ) {
	$settings = get_post_meta( $post_id, '_bricks_page_settings', true );
	$value    = is_array( $settings ) && isset( $settings[ $key ] ) && is_string( $settings[ $key ] ) ? $settings[ $key ] : '';
	if ( '' !== $value && function_exists( 'bricks_render_dynamic_data' ) ) {
		$value = bricks_render_dynamic_data( $value, $post_id );
	}
	return trim( wp_strip_all_tags( $value ) );
}

function ad_seo_document_title( $title ) {
	$post_id = ad_seo_current_post();
	if ( $post_id ) {
		$text = ad_seo_post_title( $post_id );
	} elseif ( is_front_page() ) {
		$tagline = get_bloginfo( 'description', 'display' );
		$text    = get_bloginfo( 'name', 'display' ) . ( $tagline ? ' ' . ad_addons_get( 'seo_separator' ) . ' ' . $tagline : '' );
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$text = ad_seo_apply_template( single_term_title( '', false ) );
	} elseif ( is_post_type_archive() ) {
		$text = ad_seo_apply_template( post_type_archive_title( '', false ) );
	} else {
		return $title; // Ricerca, 404, date e autori: va bene quello di WordPress.
	}
	if ( is_paged() ) {
		/* translators: %d: numero di pagina */
		$text .= ' ' . ad_addons_get( 'seo_separator' ) . ' ' . sprintf( __( 'Pagina %d', 'ad-bricks-addons' ), (int) get_query_var( 'paged' ) );
	}
	return esc_html( $text );
}

function ad_seo_description() {
	$post_id = ad_seo_current_post();
	if ( $post_id ) {
		return ad_seo_post_description( $post_id );
	}
	if ( is_front_page() ) {
		return get_bloginfo( 'description', 'display' );
	}
	if ( is_category() || is_tag() || is_tax() ) {
		return trim( wp_strip_all_tags( term_description() ) );
	}
	return '';
}

function ad_seo_is_noindex() {
	if ( is_search() || is_404() ) {
		return true;
	}
	if ( is_author() ) {
		return (bool) ad_addons_get( 'seo_noindex_authors' );
	}
	if ( is_date() ) {
		return (bool) ad_addons_get( 'seo_noindex_dates' );
	}
	if ( is_tag() ) {
		return (bool) ad_addons_get( 'seo_noindex_tags' );
	}
	$post_id = ad_seo_current_post();
	return $post_id && ad_seo_meta( $post_id, 'noindex' );
}

function ad_seo_robots( $robots ) {
	if ( ad_seo_is_noindex() ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
		unset( $robots['max-image-preview'] );
	}
	return $robots;
}

function ad_seo_canonical() {
	$post_id = ad_seo_current_post();
	if ( $post_id ) {
		$custom = ad_seo_meta( $post_id, 'canonical' );
		if ( '' !== $custom ) {
			return $custom;
		}
		$url = is_singular() ? wp_get_canonical_url( $post_id ) : get_permalink( $post_id );
	} elseif ( is_front_page() ) {
		$url = home_url( '/' );
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$url = get_term_link( get_queried_object() );
	} elseif ( is_post_type_archive() ) {
		$url = get_post_type_archive_link( get_query_var( 'post_type' ) );
	} else {
		return '';
	}
	if ( ! $url || is_wp_error( $url ) ) {
		return '';
	}
	return is_paged() && ! is_singular() ? get_pagenum_link( (int) get_query_var( 'paged' ), false ) : $url;
}

/** Immagine di condivisione: scelta a mano, in evidenza, oppure quella di riserva. */
function ad_seo_image( $post_id ) {
	$url = $post_id ? ad_seo_meta( $post_id, 'og_image' ) : '';
	if ( $url ) {
		return array( 'url' => $url );
	}
	if ( $post_id && has_post_thumbnail( $post_id ) ) {
		$id  = get_post_thumbnail_id( $post_id );
		$src = wp_get_attachment_image_src( $id, 'full' );
		if ( $src ) {
			return array(
				'url'    => $src[0],
				'width'  => $src[1],
				'height' => $src[2],
				'alt'    => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
			);
		}
	}
	$url = (string) ad_addons_get( 'seo_og_image' );
	return $url ? array( 'url' => $url ) : array();
}

function ad_seo_print_head() {
	$post_id   = ad_seo_current_post();
	$title     = html_entity_decode( wp_get_document_title(), ENT_QUOTES, 'UTF-8' );
	$desc      = ad_seo_description();
	$canonical = ad_seo_canonical();
	$image     = ad_seo_image( $post_id );
	$tags      = array();

	if ( $desc ) {
		$tags[] = array( 'name', 'description', $desc );
	}
	$is_article = is_singular() && ! is_page() && ! is_front_page();
	$og         = array(
		'og:locale'       => get_locale(),
		'og:type'         => $is_article ? 'article' : 'website',
		'og:site_name'    => get_bloginfo( 'name', 'display' ),
		'og:title'        => $post_id && ad_seo_meta( $post_id, 'og_title' ) ? ad_seo_meta( $post_id, 'og_title' ) : $title,
		'og:description'  => $post_id && ad_seo_meta( $post_id, 'og_desc' ) ? ad_seo_meta( $post_id, 'og_desc' ) : $desc,
		'og:url'          => $canonical,
		'og:image'        => $image['url'] ?? '',
		'og:image:width'  => $image['width'] ?? '',
		'og:image:height' => $image['height'] ?? '',
		'og:image:alt'    => $image['alt'] ?? '',
	);
	if ( $is_article ) {
		$og['article:published_time'] = get_the_date( DATE_W3C, $post_id );
		$og['article:modified_time']  = get_the_modified_date( DATE_W3C, $post_id );
	}
	foreach ( $og as $property => $value ) {
		if ( '' !== (string) $value ) {
			$tags[] = array( 'property', $property, html_entity_decode( (string) $value, ENT_QUOTES, 'UTF-8' ) );
		}
	}
	$tags[]  = array( 'name', 'twitter:card', $image ? 'summary_large_image' : 'summary' );
	$twitter = (string) ad_addons_get( 'seo_twitter' );
	if ( $twitter ) {
		$tags[] = array( 'name', 'twitter:site', '@' . ltrim( $twitter, '@' ) );
	}

	echo "\n<!-- SupermegaYeah toolkit SEO -->\n";
	if ( $canonical && ! ad_seo_is_noindex() ) {
		echo '<link rel="canonical" href="' . esc_url( $canonical ) . "\">\n";
	}
	foreach ( $tags as $tag ) {
		printf( "<meta %s=\"%s\" content=\"%s\">\n", $tag[0], esc_attr( $tag[1] ), esc_attr( $tag[2] ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- $tag[0] è fisso.
	}
	$schema = ad_seo_schema( $post_id, $title, $desc, $canonical, $image );
	echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . "</script>\n<!-- / SupermegaYeah toolkit SEO -->\n";
}
