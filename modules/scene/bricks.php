<?php
/**
 * Scene dentro Bricks: elementi "SupermegaYeah Scena" e "SupermegaYeah Scene in sequenza", e il gruppo
 * "SupermegaYeah Livello" sugli elementi che si mettono dentro una scena.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'init',
	function () {
		if ( ! class_exists( '\Bricks\Elements' ) ) {
			return;
		}
		\Bricks\Elements::register_element( __DIR__ . '/elements/scene.php', 'ad-scene', 'AD_Scene_Element' );
		\Bricks\Elements::register_element( __DIR__ . '/elements/scenes.php', 'ad-scenes', 'AD_Scenes_Element' );
	},
	11
);

/** Trasforma le opzioni di options.php in controlli di Bricks. */
function ad_scene_bricks_controls( $options, $prefix, $group = '' ) {
	$controls = array();
	foreach ( $options as $key => $option ) {
		$name    = $prefix . ucfirst( $key );
		$control = array(
			'label' => esc_html( $option[1] ),
			'type'  => 'path' === $option[0] ? 'textarea' : $option[0],
		);
		if ( $group ) {
			$control['tab']   = 'content';
			$control['group'] = $group;
			if ( isset( $option['head'] ) ) {
				$controls[ $name . 'Head' ] = array(
					'tab'   => 'content',
					'group' => $group,
					'type'  => 'separator',
					'label' => esc_html( $option['head'] ),
				);
			}
		}
		if ( ! empty( $option[2] ) ) {
			$control['required'] = array( $prefix . ucfirst( $option[2][0] ), $option[2][1], $option[2][2] );
		}
		if ( ! empty( $option[3] ) ) {
			$control['placeholder'] = $option[3];
		}
		if ( 'select' === $option[0] ) {
			$control['options']   = array_map( 'esc_html', $option[4] );
			$control['clearable'] = true;
		} elseif ( isset( $option[4] ) ) {
			$control += $option[4];
		}
		if ( 'path' === $option[0] ) {
			$control['hasDynamicData'] = false;
		}
		if ( isset( $option['desc'] ) ) {
			$control['description'] = esc_html( $option['desc'] );
		}
		$controls[ $name ] = $control;
	}
	return $controls;
}

function ad_scene_layer_controls() {
	static $controls = null;
	if ( null !== $controls ) {
		return $controls;
	}
	$place    = function ( $label, $property, $extra = array() ) {
		return $extra + array(
			'tab'   => 'content',
			'group' => 'adLy',
			'label' => $label,
			'type'  => 'number',
			'units' => true,
			'css'   => array( array( 'property' => $property ) ),
		);
	};
	$controls = array(
		'adLyNote'  => array(
			'tab'     => 'content',
			'group'   => 'adLy',
			'type'    => 'info',
			'content' => esc_html__( 'Vale solo se l\'elemento sta direttamente dentro una "SupermegaYeah Scena".', 'ad-bricks-addons' ),
		),
		'adLyPosX'  => $place( esc_html__( 'Da sinistra', 'ad-bricks-addons' ), '--ad-x', array( 'placeholder' => '0' ) ),
		'adLyPosY'  => $place( esc_html__( 'Dall\'alto', 'ad-bricks-addons' ), '--ad-y', array( 'placeholder' => '0' ) ),
		'adLyWidth' => $place( esc_html__( 'Larghezza', 'ad-bricks-addons' ), '--ad-lw', array( 'placeholder' => 'auto' ) ),
		'adLyZ'     => $place( esc_html__( 'Livello (z-index)', 'ad-bricks-addons' ), 'z-index', array( 'units' => false ) ),
	) + ad_scene_bricks_controls( ad_scene_layer_options(), 'adLy', 'adLy' );
	return $controls;
}

ad_addons_add_controls(
	array( 'section', 'container', 'block', 'div', 'heading', 'text-basic', 'text', 'text-link', 'button', 'icon', 'image', 'video', 'svg', 'icon-box', 'list', 'divider', 'logo', 'form', 'counter', 'countdown', 'animated-typing', 'code', 'html', 'shortcode', 'template', 'social-icons', 'rating' ),
	'adLy',
	function () {
		return esc_html__( 'SupermegaYeah Livello', 'ad-bricks-addons' );
	},
	'ad_scene_layer_controls'
);

/** Scrive data-ad-layer sull'elemento, come se fosse nel gruppo Attributi. */
add_filter(
	'bricks/element/settings',
	function ( $settings ) {
		if ( ! is_array( $settings ) || is_admin() || ad_addons_is_builder() ) {
			return $settings;
		}
		$config = ad_scene_clean( $settings, ad_scene_layer_options(), 'adLy' );
		if ( ! array_intersect_key( $config, array_flip( array( 'in', 'out', 'loop', 'depth', 'morph' ) ) ) ) {
			return $settings;
		}
		$own   = isset( $settings['_attributes'] ) && is_array( $settings['_attributes'] ) ? $settings['_attributes'] : array();
		$own[] = array(
			'id'    => 'adlayr',
			'name'  => 'data-ad-layer',
			'value' => wp_json_encode( $config ),
		);
		$settings['_attributes'] = $own;
		return $settings;
	},
	20
);

/** Nell'editor di Bricks: solo lo stile e il pulsante "Anteprima". */
add_action(
	'wp_enqueue_scripts',
	function () {
		if ( class_exists( '\Bricks\Elements' ) && ad_addons_is_builder() ) {
			$url = AD_ADDONS_URL . 'modules/scene/';
			wp_enqueue_style( 'ad-scene', $url . 'scene.css', array(), AD_ADDONS_VERSION );
			wp_enqueue_script( 'ad-scene-builder', $url . 'builder.js', array(), AD_ADDONS_VERSION, true );
			wp_add_inline_script( 'ad-scene-builder', 'window.AD_SCENE_ENGINE=' . wp_json_encode( $url . 'scene.js?ver=' . AD_ADDONS_VERSION ) . ';window.AD_SCENE_OPEN=' . wp_json_encode( __( 'Apri la pagina per vederla', 'ad-bricks-addons' ) ) . ';', 'before' );
		}
	}
);

/** Pulsante disegnato dentro la scena, solo nell'editor. */
function ad_scene_builder_button() {
	return '<button type="button" class="ad-scene-play" style="position:absolute;z-index:99;top:8px;right:8px;padding:8px 14px;border:0;border-radius:6px;background:#12171A;color:#fff;font:600 13px/1.2 sans-serif;cursor:pointer">' . esc_html__( 'Anteprima', 'ad-bricks-addons' ) . '</button>';
}

/** Primo livello di una scena appena inserita. */
function ad_scene_first_layer() {
	return array(
		array(
			'name'     => 'heading',
			'label'    => esc_html__( 'Livello', 'ad-bricks-addons' ),
			'settings' => array(
				'text'     => esc_html__( 'Titolo', 'ad-bricks-addons' ),
				'adLyPosX' => '80px',
				'adLyPosY' => '80px',
				'adLyIn'   => 'up',
			),
		),
	);
}
