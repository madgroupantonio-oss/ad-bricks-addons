<?php
/**
 * Modulo "Animazioni GSAP": menu a tendina al posto di data-animate scritto a mano.
 *
 * Dove SNN Child sa già animare (scroll, ingresso, movimento continuo) il risultato è
 * il normale attributo data-animate, letto dallo script di SNN. Il resto (caricamento,
 * mouse, clic, SVG, layout) usa la stessa sintassi in data-ad-fx, letta da fx.js.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/controls.php';

function ad_gsap_presets() {
	static $presets = null;
	if ( null === $presets ) {
		$presets = include __DIR__ . '/presets.php';
	}
	return $presets;
}

/** Toglie i caratteri che romperebbero la sintassi chiave:valore. */
function ad_gsap_clean( $value ) {
	return is_scalar( $value ) ? trim( preg_replace( '/[^\w.%()#+=\-\s]/u', '', (string) $value ) ) : '';
}

/**
 * Trasforma le impostazioni di un elemento in attributi HTML.
 *
 * @param array $settings Impostazioni dell'elemento Bricks.
 * @return array Nome => valore; vuoto se non c'è animazione.
 */
function ad_gsap_attributes( $settings ) {
	$presets = ad_gsap_presets();
	$preset  = isset( $settings['adFxPreset'] ) ? $settings['adFxPreset'] : '';
	if ( ! is_string( $preset ) || ! isset( $presets[ $preset ] ) ) {
		return array();
	}

	$base = ad_gsap_string( $settings, $presets[ $preset ] );
	if ( ! $base ) {
		return array();
	}
	$attrs = array(
		$base['attr']  => $base['value'],
		'data-ad-anim' => '1',
	);
	foreach ( array( 'Tablet', 'Mobile' ) as $device ) {
		$own = array();
		foreach ( $settings as $key => $value ) {
			if ( 0 === strpos( $key, 'adFx' . $device ) && '' !== $value ) {
				$own[ 'adFx' . substr( $key, 4 + strlen( $device ) ) ] = $value;
			}
		}
		if ( $own ) {
			$variant = ad_gsap_string( array_merge( $settings, $own ), $presets[ $preset ] );
			if ( $variant['value'] !== $base['value'] ) {
				$attrs[ 'data-ad-anim-' . strtolower( $device ) ] = $variant['value'];
			}
		}
	}
	return $attrs;
}

function ad_gsap_string( $settings, $preset ) {
	$get = function ( $key ) use ( $settings ) {
		return isset( $settings[ 'adFx' . $key ] ) ? ad_gsap_clean( $settings[ 'adFx' . $key ] ) : '';
	};

	$from = $preset[1];
	$to   = $preset[2];
	$opts = isset( $preset[3] ) ? $preset[3] : array();
	$mode = $get( 'Mode' );
	$mode = '' !== $mode ? $mode : ( isset( $preset[4] ) ? $preset[4] : 'enter' );
	$rest = array(
		'x'        => 0,
		'y'        => 0,
		'scale'    => 1,
		'rotation' => 0,
		'opacity'  => 1,
	);
	foreach ( $rest as $prop => $neutral ) {
		foreach ( array( 'From', 'To' ) as $side ) {
			$value = $get( $side . ucfirst( $prop ) );
			if ( '' === $value ) {
				continue;
			}
			if ( 'From' === $side ) {
				$from[ $prop ] = $value;
				$to           += array( $prop => $neutral );
			} else {
				$to[ $prop ] = $value;
				$from       += array( $prop => $neutral );
			}
		}
	}

	$special = isset( $opts['fx'] );
	if ( ! $from && ! $special ) {
		return array();
	}

	foreach ( array( 'Duration', 'Delay', 'Ease', 'Stagger' ) as $key ) {
		if ( '' !== $get( $key ) ) {
			$opts[ lcfirst( $key ) ] = $get( $key );
		}
	}
	$opts += array( 'ease' => 'power2.out' );

	$scrolling = in_array( $mode, array( 'scroll', 'toggle' ), true );
	if ( $scrolling ) {
		$opts['start'] = '' !== $get( 'Start' ) ? $get( 'Start' ) : ( isset( $opts['start'] ) ? $opts['start'] : 'top 90%' );
		$opts['end']   = '' !== $get( 'End' ) ? $get( 'End' ) : ( isset( $opts['end'] ) ? $opts['end'] : 'top 45%' );
		if ( $get( 'Pin' ) ) {
			$opts['pin'] = 'true';
		}
		if ( $get( 'Markers' ) && current_user_can( 'edit_posts' ) ) {
			$opts['markers'] = 'true';
		}
	} else {
		unset( $opts['start'], $opts['end'] );
	}
	if ( 'scroll' === $mode ) {
		$opts['scrub'] = '' !== $get( 'Scrub' ) ? $get( 'Scrub' ) : '1';
	}
	foreach ( array( 'Desktop', 'Tablet', 'Mobile' ) as $device ) {
		if ( ! empty( $settings[ 'adFxOff' . $device ] ) ) {
			$opts[ strtolower( $device ) ] = 'false';
		}
	}

	// SNN sa fare solo scroll, ingresso e ciclo avanti e indietro.
	$by_snn = ! $special && ( in_array( $mode, array( 'scroll', 'enter' ), true ) || ( 'loop' === $mode && ! isset( $opts['yoyo'] ) ) );
	if ( $by_snn ) {
		if ( 'scroll' !== $mode ) {
			$opts = array( 'scroll' => 'false' ) + ( 'loop' === $mode ? array( 'loop' => 'true' ) : array() ) + $opts;
		}
	} else {
		$opts = array( 'on' => $mode ) + $opts;
		if ( 'toggle' === $mode ) {
			$opts['actions'] = '' !== $get( 'Actions' ) ? $get( 'Actions' ) : 'play none none reverse';
		}
		if ( in_array( $mode, array( 'hover', 'click' ), true ) && '' !== $get( 'By' ) ) {
			$opts['by'] = $get( 'By' );
		}
		if ( isset( $opts['fx'] ) && 'layout' === $opts['fx'] ) {
			$opts['class'] = '' !== $get( 'Class' ) ? $get( 'Class' ) : 'is-active';
		}
		if ( isset( $opts['fx'] ) && in_array( $opts['fx'], array( 'magnet', 'tilt' ), true ) ) {
			$opts['strength'] = '' !== $get( 'Strength' ) ? $get( 'Strength' ) : ( 'tilt' === $opts['fx'] ? '10' : '0.3' );
		}
	}

	$parts = array();
	foreach ( $from as $prop => $value ) {
		$parts[] = "style_start-{$prop}:{$value}";
		$parts[] = "style_end-{$prop}:" . $to[ $prop ];
	}
	foreach ( $opts as $key => $value ) {
		$parts[] = "{$key}:{$value}";
	}
	return array(
		'attr'  => $by_snn ? 'data-animate' : 'data-ad-fx',
		'value' => implode( ', ', $parts ),
	);
}

/**
 * Prima che Bricks disegni l'elemento, aggiunge gli attributi come se fossero stati
 * scritti nel gruppo Attributi: così valgono per ogni elemento, immagini comprese.
 */
add_filter( 'bricks/element/settings', 'ad_gsap_element_settings', 20 );

function ad_gsap_element_settings( $settings ) {
	if ( ! is_array( $settings ) || empty( $settings['adFxPreset'] ) || is_admin() || ad_addons_is_builder() || ad_addons_switched_off( 'gsap' ) ) {
		return $settings;
	}

	$own = isset( $settings['_attributes'] ) && is_array( $settings['_attributes'] ) ? $settings['_attributes'] : array();
	foreach ( $own as $row ) {
		if ( isset( $row['name'] ) && in_array( $row['name'], array( 'data-animate', 'data-ad-anim' ), true ) ) {
			return $settings; // Un data-animate scritto a mano vince sempre.
		}
	}

	$attrs = ad_gsap_attributes( $settings );
	if ( ! $attrs ) {
		return $settings;
	}
	foreach ( $attrs as $name => $value ) {
		$own[] = array(
			'id'    => 'ad' . substr( md5( $name ), 0, 4 ),
			'name'  => $name,
			'value' => $value,
		);
	}
	$settings['_attributes'] = $own;

	if ( ad_addons_enqueue_gsap( true ) ) {
		wp_enqueue_script( 'ad-fx', AD_ADDONS_URL . 'modules/gsap/fx.js', array( 'gsap-st-js' ), AD_ADDONS_VERSION, true );
	}
	return $settings;
}

add_action( 'admin_notices', 'ad_gsap_notice' );

function ad_gsap_notice() {
	$screen = get_current_screen();
	if ( $screen && 'toplevel_page_ad-addons' === $screen->id && ! defined( 'SNN_URL_ASSETS' ) ) {
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'Animazioni GSAP, Testi animati e Scena usano la copia di GSAP inclusa in SNN Child: con un altro tema non si muovono.', 'ad-bricks-addons' ) . '</p></div>';
	}
}
