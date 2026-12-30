<?php
/**
 * Sitemap di Yoast con gli eventi di rete: in ogni sito solo quelli creati lì.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL -- nomi di tabella da $wpdb, numeri convertiti.

class AD_Net_Yoast_Sitemap implements WPSEO_Sitemap_Provider {

	public function handles_type( $type ) {
		return 'ad_net_event' === $type;
	}

	/** Rispetta "Mostra gli eventi nei risultati di ricerca" di Yoast e chi li ha esclusi con un filtro. */
	private function wanted() {
		return ! ad_net_yoast_excluded() && WPSEO_Post_Type::is_post_type_accessible( 'ad_event' ) && WPSEO_Post_Type::is_post_type_indexable( 'ad_event' );
	}

	private function read( $select, $end = '' ) {
		return "SELECT $select FROM " . ad_net_prefix() . "posts p WHERE p.post_type = 'ad_event' AND p.post_status = 'publish' AND p.post_password = '' AND " . ad_net_sql( get_current_blog_id(), true ) . " $end";
	}

	public function get_index_links( $max_entries ) {
		global $wpdb;
		$links = array();
		if ( ! $this->wanted() ) {
			return $links;
		}
		$found = $wpdb->get_row( $this->read( 'COUNT(*) AS total, MAX(p.post_modified_gmt) AS last' ) );
		$pages = (int) ceil( $found->total / $max_entries );
		for ( $page = 1; $page <= $pages; $page++ ) {
			$links[] = array(
				'loc'     => WPSEO_Sitemaps_Router::get_base_url( 'ad_event-sitemap' . ( $page > 1 ? $page : '' ) . '.xml' ),
				'lastmod' => $found->last,
			);
		}
		return $links;
	}

	public function get_sitemap_links( $type, $max_entries, $current_page ) {
		global $wpdb;
		$page = max( 1, (int) $current_page );
		if ( ! $this->wanted() ) {
			throw new OutOfBoundsException( 'Invalid sitemap page requested' );
		}
		$ids = array_map( 'intval', $wpdb->get_col( $this->read( 'p.ID', $wpdb->prepare( 'ORDER BY p.post_modified, p.ID LIMIT %d OFFSET %d', $max_entries, ( $page - 1 ) * $max_entries ) ) ) );
		if ( ! $ids && $page > 1 ) {
			throw new OutOfBoundsException( 'Invalid sitemap page requested' );
		}
		if ( ad_net_away() ) {
			ad_net_prime( $ids );
		} else {
			_prime_post_caches( $ids, false );
		}
		$out    = array_map( 'intval', (array) apply_filters( 'wpseo_exclude_from_sitemap_by_post_ids', array() ) );
		$images = apply_filters( 'wpseo_xml_sitemap_include_images', true ) ? new WPSEO_Sitemap_Image_Parser() : null;
		$links  = array();
		foreach ( array_map( 'ad_net_id', $ids ) as $id ) {
			$post = get_post( $id );
			if ( ! $post || in_array( $id, $out, true ) || '1' === WPSEO_Meta::get_value( 'meta-robots-noindex', $id ) ) {
				continue;
			}
			$url       = get_permalink( $post );
			$canonical = WPSEO_Meta::get_value( 'canonical', $id );
			if ( '' !== $canonical && $canonical !== $url ) {
				continue;
			}
			$link = apply_filters(
				'wpseo_sitemap_entry',
				array(
					'loc'    => apply_filters( 'wpseo_xml_sitemap_post_url', $url, $post ),
					'mod'    => max( $post->post_modified_gmt, $post->post_date_gmt ),
					'images' => $images ? $images->get_images( $post ) : array(),
				),
				'post',
				$post
			);
			if ( $link ) {
				$links[] = $link;
			}
		}
		return $links;
	}
}
