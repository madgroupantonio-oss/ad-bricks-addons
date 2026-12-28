<?php
/**
 * Elemento "SupermegaYeah Selettore lingua" di Bricks: selettore della lingua.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AD_Lang_Element extends \Bricks\Element {
	public $category = 'ad-addons';
	public $name     = 'ad-lingue';
	public $icon     = 'ti-world';

	public function get_label() {
		return __( 'SupermegaYeah Selettore lingua', 'ad-bricks-addons' );
	}

	public function get_keywords() {
		return array( 'AD', 'SupermegaYeah', 'lingua', 'lingue', 'language', 'switcher', 'traduzioni' );
	}

	public function enqueue_scripts() {
		wp_enqueue_style( 'ad-lingue' );
		wp_enqueue_script( 'ad-lingue' );
	}

	public function set_controls() {
		foreach ( ad_lang_switcher_options() as $key => $option ) {
			$this->controls[ 'adLn_' . $key ] = array(
				'label'   => esc_html( $option[0] ),
				'type'    => 'checkbox',
				'default' => $option[1],
			);
		}
		$this->controls['adLnText'] = array(
			'label' => esc_html__( 'Testo', 'ad-bricks-addons' ),
			'type'  => 'typography',
			'css'   => array(
				array(
					'property' => 'font',
					'selector' => ':is(a, summary)',
				),
			),
		);
		$this->controls['adLnGap'] = array(
			'label' => esc_html__( 'Spazio tra le lingue', 'ad-bricks-addons' ),
			'type'  => 'number',
			'units' => true,
			'css'   => array(
				array(
					'property' => 'gap',
					'selector' => 'ul',
				),
			),
		);
	}

	public function render() {
		$set = array();
		foreach ( array_keys( ad_lang_switcher_options() ) as $key ) {
			$set[ $key ] = ! empty( $this->settings[ 'adLn_' . $key ] );
		}
		$html = ad_lang_switcher( $set );
		if ( ! $html ) {
			return $this->render_element_placeholder( array( 'title' => esc_html__( 'Non ci sono altre lingue da mostrare.', 'ad-bricks-addons' ) ) );
		}
		echo '<div ' . $this->render_attributes( '_root' ) . '>' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- già pulito.
	}
}
