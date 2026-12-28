<?php
/**
 * Sitemap (quella di WordPress, senza le pagine nascoste), robots.txt e llms.txt.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter(
	'wp_sitemaps_enabled',
	function ( $enabled ) {
		return ad_seo_conflict() ? $enabled : $enabled && ad_addons_get( 'seo_sitemap' );
	}
);

add_filter(
	'wp_sitemaps_add_provider',
	function ( $provider, $name ) {
		return 'users' === $name && ad_addons_get( 'seo_noindex_authors' ) ? false : $provider;
	},
	10,
	2
);

add_filter(
	'wp_sitemaps_post_types',
	function ( $types ) {
		return array_intersect_key( $types, ad_seo_post_types() );
	}
);

add_filter(
	'wp_sitemaps_taxonomies',
	function ( $taxonomies ) {
		if ( ad_addons_get( 'seo_noindex_tags' ) ) {
			unset( $taxonomies['post_tag'] );
		}
		unset( $taxonomies['template_tag'], $taxonomies['template_bundle'] );
		return $taxonomies;
	}
);

/** Condizione "non nascosto ai motori di ricerca". */
function ad_seo_visible_query() {
	return array(
		'relation' => 'OR',
		array(
			'key'     => '_ad_seo_noindex',
			'compare' => 'NOT EXISTS',
		),
		array(
			'key'     => '_ad_seo_noindex',
			'value'   => '1',
			'compare' => '!=',
		),
	);
}

add_filter(
	'wp_sitemaps_posts_query_args',
	function ( $args ) {
		$args['meta_query'] = isset( $args['meta_query'] ) ? array( $args['meta_query'], ad_seo_visible_query() ) : ad_seo_visible_query(); // phpcs:ignore WordPress.DB.SlowDBQuery
		return $args;
	}
);

add_filter(
	'robots_txt',
	function ( $output, $is_public ) {
		$extra = trim( (string) ad_addons_get( 'seo_robots' ) );
		return $extra && $is_public ? rtrim( $output ) . "\n\n" . $extra . "\n" : $output;
	},
	20,
	2
);

add_action( 'parse_request', 'ad_seo_serve_llms', 0 );

function ad_seo_serve_llms( $wp ) {
	if ( 'llms.txt' !== $wp->request || ! ad_addons_get( 'seo_llms' ) || ! get_option( 'blog_public' ) || ad_seo_conflict() ) {
		return;
	}
	status_header( 200 );
	header( 'Content-Type: text/plain; charset=utf-8' );
	header( 'X-Robots-Tag: noindex' );
	echo ad_seo_llms_text(); // phpcs:ignore WordPress.Security.EscapeOutput -- testo semplice.
	exit;
}

function ad_seo_llms_text() {
	$clean = function ( $text ) {
		return trim( preg_replace( '/\s+/', ' ', html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES, 'UTF-8' ) ) );
	};
	$intro = trim( (string) ad_addons_get( 'seo_llms_intro' ) );
	$intro = $intro ? $intro : get_bloginfo( 'description', 'raw' );
	$out   = '# ' . $clean( get_bloginfo( 'name', 'raw' ) ) . "\n";
	if ( $intro ) {
		$out .= "\n> " . $clean( $intro ) . "\n";
	}
	foreach ( ad_seo_post_types() as $type ) {
		$posts = get_posts(
			array(
				'post_type'      => $type->name,
				'post_status'    => 'publish',
				'has_password'   => false,
				'posts_per_page' => 200,
				'orderby'        => 'page' === $type->name ? 'menu_order title' : 'date',
				'order'          => 'page' === $type->name ? 'ASC' : 'DESC',
				'meta_query'     => ad_seo_visible_query(), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		if ( ! $posts ) {
			continue;
		}
		$out .= "\n## " . $clean( $type->labels->name ) . "\n\n";
		foreach ( $posts as $post ) {
			$desc = $clean( ad_seo_post_description( $post->ID ) );
			$out .= '- [' . str_replace( array( '[', ']' ), '', $clean( get_the_title( $post ) ) ) . '](' . get_permalink( $post ) . ')' . ( $desc ? ': ' . $desc : '' ) . "\n";
		}
	}
	return $out;
}
