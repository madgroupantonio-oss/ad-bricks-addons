<?php
/**
 * Pulizia dei dati e HTML delle scene create dal pannello.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ad_scene_number( $value, $min = -10000, $max = 10000 ) {
	return is_numeric( $value ) ? round( max( $min, min( $max, (float) $value ) ), 3 ) : '';
}

/** Colore CSS: esadecimale, rgb(), hsl(), nome o variabile. Mai url() o punti e virgola. */
function ad_scene_color( $value ) {
	$value = is_string( $value ) ? trim( $value ) : '';
	return preg_match( '/^(#[0-9a-f]{3,8}|[a-z]+|(rgb|hsl)a?\([\d\s.,%\/deg]+\)|var\(--[\w-]+\))$/i', $value ) ? $value : '';
}

function ad_scene_svg( $code ) {
	$code  = preg_replace( '#<(script|style|foreignObject|title|desc|metadata)\b.*?</\1\s*>#is', '', (string) $code );
	$paint = array_fill_keys( array( 'id', 'class', 'fill', 'fill-rule', 'clip-rule', 'fill-opacity', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'stroke-miterlimit', 'stroke-dasharray', 'stroke-opacity', 'opacity', 'transform', 'clip-path', 'mask', 'vector-effect' ), true );
	$with  = function ( $names ) use ( $paint ) {
		return $paint + array_fill_keys( $names, true );
	};
	$tags  = array(
		'svg'            => $with( array( 'xmlns', 'viewbox', 'width', 'height', 'preserveaspectratio', 'aria-hidden', 'role' ) ),
		'g'              => $paint,
		'defs'           => array(),
		'path'           => $with( array( 'd' ) ),
		'circle'         => $with( array( 'cx', 'cy', 'r' ) ),
		'ellipse'        => $with( array( 'cx', 'cy', 'rx', 'ry' ) ),
		'rect'           => $with( array( 'x', 'y', 'width', 'height', 'rx', 'ry' ) ),
		'line'           => $with( array( 'x1', 'y1', 'x2', 'y2' ) ),
		'polyline'       => $with( array( 'points' ) ),
		'polygon'        => $with( array( 'points' ) ),
		'clippath'       => $with( array( 'clippathunits' ) ),
		'mask'           => $with( array( 'x', 'y', 'width', 'height', 'maskunits' ) ),
		'lineargradient' => $with( array( 'x1', 'y1', 'x2', 'y2', 'gradientunits', 'gradienttransform' ) ),
		'radialgradient' => $with( array( 'cx', 'cy', 'r', 'fx', 'fy', 'gradientunits', 'gradienttransform' ) ),
		'stop'           => $with( array( 'offset', 'stop-color', 'stop-opacity' ) ),
	);
	$code  = trim( wp_kses( $code, $tags ) );
	return preg_match( '#<svg\b.*</svg>#is', $code, $match ) ? $match[0] : '';
}

/** Dati puliti, nella forma in cui vengono salvati e ridati all'editor. */
function ad_scene_sanitize( $data ) {
	$data = is_array( $data ) ? $data : array();
	$set  = isset( $data['set'] ) && is_array( $data['set'] ) ? $data['set'] : array();
	$size = function ( $source, $keys ) {
		$out = array();
		foreach ( $keys as $key ) {
			$value = ad_scene_number( $source[ $key ] ?? '' );
			if ( '' !== $value ) {
				$out[ $key ] = $value;
			}
		}
		return $out;
	};

	$clean = array(
		'w'     => max( 50, (float) ad_scene_number( $set['w'] ?? 1200 ) ),
		'h'     => max( 20, (float) ad_scene_number( $set['h'] ?? 600 ) ),
		'cover' => empty( $set['cover'] ) ? 0 : 1,
		'show'  => empty( $set['show'] ) ? 0 : 1,
		'bg'    => ad_scene_color( $set['bg'] ?? '' ),
		'image' => absint( $set['image'] ?? 0 ),
		'label' => sanitize_text_field( $set['label'] ?? '' ),
		'c'     => ad_scene_clean( (array) ( $set['c'] ?? array() ), ad_scene_options() ),
	);
	foreach ( array( '', 't', 'm' ) as $device ) {
		$height = trim( (string) ( $set[ 'height' . $device ] ?? '' ) );
		if ( preg_match( '/^\d+(\.\d+)?(px|vh|svh|dvh|rem)$/', $height ) ) {
			$clean[ 'height' . $device ] = $height;
		}
	}
	foreach ( array( 't', 'm' ) as $device ) {
		if ( ! empty( $set[ $device ] ) && is_array( $set[ $device ] ) ) {
			$own = $size( $set[ $device ], array( 'w', 'h' ) );
			if ( ! empty( $own['w'] ) && ! empty( $own['h'] ) && $own['w'] > 0 && $own['h'] > 0 ) {
				$clean[ $device ] = $own;
			}
		}
	}

	$layers = array();
	foreach ( array_slice( array_values( array_filter( (array) ( $data['layers'] ?? array() ), 'is_array' ) ), 0, 100 ) as $raw ) {
		$type  = in_array( $raw['type'] ?? '', array( 'text', 'image', 'svg', 'shape' ), true ) ? $raw['type'] : 'text';
		$layer = array(
			'id'     => preg_replace( '/[^a-z0-9]/', '', (string) ( $raw['id'] ?? '' ) ),
			'type'   => $type,
			'name'   => sanitize_text_field( $raw['name'] ?? '' ),
			'link'   => esc_url_raw( (string) ( $raw['link'] ?? '' ) ),
			'blank'  => empty( $raw['blank'] ) ? 0 : 1,
			'alpha'  => ad_scene_number( $raw['alpha'] ?? '', 0, 1 ),
			'color'  => ad_scene_color( $raw['color'] ?? '' ),
			'fill'   => ad_scene_color( $raw['fill'] ?? '' ),
			'radius' => ad_scene_number( $raw['radius'] ?? '', 0 ),
			'c'      => ad_scene_clean( (array) ( $raw['c'] ?? array() ), ad_scene_layer_options() ),
		) + $size( $raw, array( 'x', 'y', 'w', 'h', 's', 'r' ) );
		foreach ( array( 't', 'm' ) as $device ) {
			$own = isset( $raw[ $device ] ) && is_array( $raw[ $device ] ) ? $size( $raw[ $device ], array( 'x', 'y', 'w', 'h', 's' ) ) : array();
			if ( ! empty( $raw[ $device ]['hide'] ) ) {
				$own['hide'] = 1;
			}
			if ( $own ) {
				$layer[ $device ] = $own;
			}
		}
		$layer['hide'] = empty( $raw['hide'] ) ? 0 : 1;
		if ( 'text' === $type ) {
			$layer['text']   = wp_kses(
				(string) ( $raw['text'] ?? '' ),
				array(
					'strong' => array(),
					'b'      => array(),
					'em'     => array(),
					'i'      => array(),
					'br'     => array(),
					'sup'    => array(),
					'sub'    => array(),
				)
			);
			$layer['tag']    = in_array( $raw['tag'] ?? '', array( 'h1', 'h2', 'h3', 'h4', 'p' ), true ) ? $raw['tag'] : 'p';
			$layer['weight'] = in_array( (int) ( $raw['weight'] ?? 0 ), array( 300, 400, 500, 600, 700, 800, 900 ), true ) ? (int) $raw['weight'] : '';
			$layer['align']  = in_array( $raw['align'] ?? '', array( 'center', 'right' ), true ) ? $raw['align'] : '';
			$layer['font']   = trim( preg_replace( '/[^\p{L}\p{N} \-]/u', '', (string) ( $raw['font'] ?? '' ) ) );
			$layer['lead']   = ad_scene_number( $raw['lead'] ?? '', 0.5, 4 );
			$layer['pad']    = ad_scene_number( $raw['pad'] ?? '', 0 );
		} elseif ( 'image' === $type ) {
			$layer['image'] = absint( $raw['image'] ?? 0 );
			$layer['alt']   = sanitize_text_field( $raw['alt'] ?? '' );
			$layer['fit']   = 'contain' === ( $raw['fit'] ?? '' ) ? 'contain' : 'cover';
		} elseif ( 'svg' === $type ) {
			$layer['svg'] = ad_scene_svg( $raw['svg'] ?? '' );
		} else {
			$layer['shape'] = 'ellipse' === ( $raw['shape'] ?? '' ) ? 'ellipse' : 'rect';
		}
		$layers[] = $layer;
	}
	return array(
		'set'    => $clean,
		'layers' => $layers,
	);
}

function ad_scene_style( $vars ) {
	$css = '';
	foreach ( $vars as $name => $value ) {
		if ( '' !== $value && null !== $value ) {
			$css .= $name . ':' . $value . ';';
		}
	}
	return $css ? ' style="' . esc_attr( $css ) . '"' : '';
}

/** HTML di una scena. I dati devono venire da ad_scene_sanitize(). */
function ad_scene_html( $data ) {
	$set  = $data['set'];
	$vars = array(
		'--w'        => $set['w'],
		'--h'        => $set['h'],
		'--wt'       => $set['t']['w'] ?? '',
		'--ht'       => $set['t']['h'] ?? '',
		'--wm'       => $set['m']['w'] ?? '',
		'--hm'       => $set['m']['h'] ?? '',
		'--hh'       => $set['height'] ?? '',
		'--hht'      => $set['heightt'] ?? '',
		'--hhm'      => $set['heightm'] ?? '',
		'--ad-cover' => $set['cover'] ? 1 : '',
		'overflow'   => $set['show'] ? 'visible' : '',
	);
	$image = $set['image'] ? wp_get_attachment_image_url( $set['image'], 'full' ) : '';
	if ( $image ) {
		$vars['--bg'] = 'url("' . esc_url( $image ) . '")';
	}
	if ( $set['bg'] ) {
		$vars['background-color'] = $set['bg'];
	}
	$config = $set['c'];
	if ( ! empty( $config['pauseBtn'] ) ) {
		$config['labels'] = ad_scene_labels();
	}
	$html = '<div class="ad-scene is-saved"' . ( $set['label'] ? ' role="group" aria-label="' . esc_attr( $set['label'] ) . '"' : '' ) . ad_scene_style( $vars ) . ' data-ad-scene="' . ad_scene_json( $config ) . '"><div class="ad-stage">';
	foreach ( $data['layers'] as $layer ) {
		$html .= ad_scene_layer_html( $layer );
	}
	return $html . '</div></div>';
}

function ad_scene_layer_html( $l ) {
	$vars = array();
	foreach ( array(
		''  => $l,
		't' => $l['t'] ?? array(),
		'm' => $l['m'] ?? array(),
	) as $device => $own ) {
		foreach ( array(
			'x' => '--x',
			'y' => '--y',
			'w' => '--lw',
			'h' => '--lh',
			's' => '--fs',
		) as $key => $name ) {
			if ( isset( $own[ $key ] ) ) {
				$vars[ $name . $device ] = $own[ $key ] . 'px';
			}
		}
	}
	$vars += array(
		'--r'              => empty( $l['r'] ) ? '' : $l['r'] . 'deg',
		'opacity'          => $l['alpha'],
		'color'            => $l['color'],
		'background-color' => $l['fill'],
		'border-radius'    => '' === $l['radius'] ? '' : $l['radius'] . 'px',
	);
	$class = 'ad-l ad-l-' . $l['type'];
	foreach ( array(
		'no-d' => $l['hide'],
		'no-t' => ! empty( $l['t']['hide'] ),
		'no-m' => ! empty( $l['m']['hide'] ),
	) as $name => $on ) {
		$class .= $on ? ' ' . $name : '';
	}

	$tag   = 'div';
	$inner = '';
	if ( 'text' === $l['type'] ) {
		$tag   = $l['tag'];
		$inner = nl2br( $l['text'] );
		$vars += array(
			'font-weight' => $l['weight'],
			'font-family' => $l['font'] ? "'" . $l['font'] . "'" : '',
			'text-align'  => $l['align'],
			'line-height' => $l['lead'],
			'padding'     => '' === $l['pad'] ? '' : $l['pad'] . 'px ' . round( $l['pad'] * 1.8, 1 ) . 'px',
		);
	} elseif ( 'image' === $l['type'] ) {
		$vars['--of'] = $l['fit'];
		$inner        = $l['image'] ? wp_get_attachment_image( $l['image'], 'full', false, '' !== $l['alt'] ? array( 'alt' => $l['alt'] ) : array() ) : '';
	} elseif ( 'svg' === $l['type'] ) {
		$inner = $l['svg'];
	} elseif ( 'ellipse' === $l['shape'] ) {
		$vars['border-radius'] = '50%';
	}
	if ( $l['link'] ) {
		$link = '<a href="' . esc_url( $l['link'] ) . '"' . ( $l['blank'] ? ' target="_blank" rel="noopener"' : '' );
		if ( 'text' === $l['type'] ) {
			$inner = $link . ' style="color:inherit;text-decoration:none">' . $inner . '</a>';
		} else {
			$inner = $link . ' style="display:block;width:100%;height:100%"' . ( $l['name'] ? ' aria-label="' . esc_attr( $l['name'] ) . '"' : '' ) . '>' . $inner . '</a>';
		}
	}
	return "<$tag class=\"$class\"" . ad_scene_style( $vars ) . ' data-id="' . esc_attr( $l['id'] ) . '" data-ad-layer="' . ad_scene_json( $l['c'] ) . "\">$inner</$tag>";
}
