<?php
/**
 * Dati strutturali JSON-LD: attività, sito, pagina, percorso, articolo.
 * I dati dell'attività arrivano solo dalle impostazioni; quelli vuoti non si pubblicano.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ad_seo_schema( $post_id, $title, $desc, $canonical, $image ) {
	$home  = home_url( '/' );
	$graph = array(
		ad_seo_schema_business( $home ),
		array(
			'@type'      => 'WebSite',
			'@id'        => $home . '#website',
			'url'        => $home,
			'name'       => get_bloginfo( 'name', 'raw' ),
			'inLanguage' => get_bloginfo( 'language' ),
			'publisher'  => array( '@id' => $home . '#business' ),
		),
	);
	if ( $canonical ) {
		$page = array(
			'@type'       => is_singular() || is_front_page() ? 'WebPage' : 'CollectionPage',
			'@id'         => $canonical . '#webpage',
			'url'         => $canonical,
			'name'        => $title,
			'description' => $desc,
			'isPartOf'    => array( '@id' => $home . '#website' ),
			'inLanguage'  => get_bloginfo( 'language' ),
		);
		if ( ! empty( $image['url'] ) ) {
			$page['primaryImageOfPage'] = array(
				'@type' => 'ImageObject',
				'url'   => $image['url'],
			);
		}
		if ( $post_id ) {
			$page['datePublished'] = get_the_date( DATE_W3C, $post_id );
			$page['dateModified']  = get_the_modified_date( DATE_W3C, $post_id );
		}
		if ( ! is_front_page() ) {
			$page['breadcrumb'] = array( '@id' => $canonical . '#breadcrumb' );
			$graph[]            = ad_seo_schema_breadcrumb( $post_id, $canonical, $home );
		}
		$graph[] = array_filter( $page );

		if ( is_singular( 'post' ) ) {
			$graph[] = array_filter(
				array(
					'@type'            => 'Article',
					'@id'              => $canonical . '#article',
					'headline'         => html_entity_decode( get_the_title( $post_id ), ENT_QUOTES, 'UTF-8' ),
					'description'      => $desc,
					'datePublished'    => get_the_date( DATE_W3C, $post_id ),
					'dateModified'     => get_the_modified_date( DATE_W3C, $post_id ),
					'author'           => array(
						'@type' => 'Person',
						'name'  => get_the_author_meta( 'display_name', (int) get_post_field( 'post_author', $post_id ) ),
					),
					'publisher'        => array( '@id' => $home . '#business' ),
					'mainEntityOfPage' => array( '@id' => $canonical . '#webpage' ),
					'image'            => $image['url'] ?? '',
				)
			);
		}
	}
	return array(
		'@context' => 'https://schema.org',
		'@graph'   => apply_filters( 'ad_seo_schema_graph', $graph, $post_id ),
	);
}

function ad_seo_schema_business( $home ) {
	$get  = function ( $key ) {
		return trim( (string) ad_addons_get( 'seo_business_' . $key ) );
	};
	$type = $get( 'type' );
	$data = array(
		'@type' => $type,
		'@id'   => $home . '#business',
		'name'  => $get( 'name' ) ? $get( 'name' ) : get_bloginfo( 'name', 'raw' ),
		'url'   => $home,
	);
	if ( $get( 'logo' ) ) {
		if ( 'Person' !== $type ) {
			$data['logo'] = $get( 'logo' );
		}
		$data['image'] = $get( 'logo' );
	}
	$address = array_filter(
		array(
			'streetAddress'   => $get( 'street' ),
			'postalCode'      => $get( 'zip' ),
			'addressLocality' => $get( 'city' ),
			'addressRegion'   => $get( 'region' ),
		)
	);
	if ( $address ) {
		$data['address'] = array( '@type' => 'PostalAddress' ) + $address + array_filter( array( 'addressCountry' => $get( 'country' ) ) );
	}
	$data += array_filter(
		array(
			'telephone' => $get( 'phone' ),
			'email'     => $get( 'email' ),
			'vatID'     => $get( 'vat' ),
		)
	);
	$social = array_values( array_filter( array_map( 'esc_url_raw', array_map( 'trim', explode( "\n", $get( 'social' ) ) ) ) ) );
	if ( $social ) {
		$data['sameAs'] = $social;
	}
	if ( ! in_array( $type, array( 'Person', 'Organization' ), true ) ) {
		$hours = ad_seo_hours( $get( 'hours' ) );
		if ( $hours ) {
			$data['openingHoursSpecification'] = $hours;
		}
	}
	return $data;
}

/** Legge righe come "lun-ven 09:00-13:00" o "sab, dom 10-12". Le righe non valide si saltano. */
function ad_seo_hours( $text ) {
	$names = array( 'lun', 'mar', 'mer', 'gio', 'ven', 'sab', 'dom' );
	$codes = array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday' );
	$out   = array();
	foreach ( preg_split( '/\R/', strtolower( remove_accents( $text ) ) ) as $line ) {
		if ( ! preg_match( '/^\s*([a-z][a-z\s,\-–]*?)\s+(\d{1,2})(?::(\d{2}))?\s*[-–]\s*(\d{1,2})(?::(\d{2}))?\s*$/u', $line, $m, PREG_UNMATCHED_AS_NULL ) ) {
			continue;
		}
		$days = array();
		foreach ( preg_split( '/\s*,\s*/', $m[1] ) as $part ) {
			$range = array_map(
				function ( $day ) use ( $names ) {
					return array_search( substr( trim( $day ), 0, 3 ), $names, true );
				},
				preg_split( '/\s*[-–]\s*/u', $part )
			);
			if ( in_array( false, $range, true ) || count( $range ) > 2 ) {
				continue 2;
			}
			$day = $range[0];
			$end = end( $range );
			while ( true ) {
				$days[] = $codes[ $day ];
				if ( $day === $end ) {
					break;
				}
				$day = ( $day + 1 ) % 7;
			}
		}
		if ( (int) $m[2] > 24 || (int) $m[4] > 24 || (int) $m[3] > 59 || (int) $m[5] > 59 ) {
			continue;
		}
		$out[] = array(
			'@type'     => 'OpeningHoursSpecification',
			'dayOfWeek' => array_values( array_unique( $days ) ),
			'opens'     => sprintf( '%02d:%02d', $m[2], (int) $m[3] ),
			'closes'    => sprintf( '%02d:%02d', $m[4], (int) $m[5] ),
		);
	}
	return $out;
}

function ad_seo_schema_breadcrumb( $post_id, $canonical, $home ) {
	$items = array( array( __( 'Home', 'ad-bricks-addons' ), $home ) );
	if ( $post_id ) {
		foreach ( array_reverse( get_post_ancestors( $post_id ) ) as $parent ) {
			$items[] = array( get_the_title( $parent ), get_permalink( $parent ) );
		}
		$type = get_post_type( $post_id );
		if ( 'post' === $type && get_option( 'page_for_posts' ) ) {
			$items[] = array( get_the_title( get_option( 'page_for_posts' ) ), get_permalink( get_option( 'page_for_posts' ) ) );
		} elseif ( 'page' !== $type && get_post_type_archive_link( $type ) && 'post' !== $type ) {
			$items[] = array( get_post_type_object( $type )->labels->name, get_post_type_archive_link( $type ) );
		}
		$items[] = array( get_the_title( $post_id ), $canonical );
	} else {
		$items[] = array( wp_strip_all_tags( get_the_archive_title() ), $canonical );
	}
	$list = array();
	foreach ( $items as $i => $item ) {
		$list[] = array(
			'@type'    => 'ListItem',
			'position' => $i + 1,
			'name'     => html_entity_decode( wp_strip_all_tags( $item[0] ), ENT_QUOTES, 'UTF-8' ),
			'item'     => $item[1],
		);
	}
	return array(
		'@type'           => 'BreadcrumbList',
		'@id'             => $canonical . '#breadcrumb',
		'itemListElement' => $list,
	);
}
