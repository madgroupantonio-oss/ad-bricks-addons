<?php
/**
 * Elemento "SupermegaYeah Testo animato": un testo con le stesse opzioni del gruppo su titoli e testi.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AD_Text_Element extends \Bricks\Element {
	public $category = 'ad-addons';
	public $name     = 'ad-text';
	public $icon     = 'ti-text';

	public function get_label() {
		return __( 'SupermegaYeah Testo animato', 'ad-bricks-addons' );
	}

	public function get_keywords() {
		return array( 'AD', 'SupermegaYeah', 'testo', 'titolo', 'animazione', 'text', 'heading', 'typewriter', 'marquee' );
	}

	public function set_controls() {
		$this->controls['text'] = array(
			'label'   => esc_html__( 'Testo', 'ad-bricks-addons' ),
			'type'    => 'textarea',
			'default' => esc_html__( 'Scrivi qui il tuo testo', 'ad-bricks-addons' ),
		);
		$this->controls['tag']  = array(
			'label'       => esc_html__( 'Tag HTML', 'ad-bricks-addons' ),
			'type'        => 'select',
			'options'     => array_combine( self::tags(), self::tags() ),
			'inline'      => true,
			'placeholder' => 'h2',
		);
		$this->controls['link'] = array(
			'label' => esc_html__( 'Link', 'ad-bricks-addons' ),
			'type'  => 'link',
		);
		foreach ( ad_text_controls() as $key => $control ) {
			unset( $control['group'] );
			if ( 'adTextFx' === $key ) {
				$control['default'] = 'words';
			}
			$this->controls[ $key ] = $control;
		}
	}

	private static function tags() {
		return array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div' );
	}

	public function render() {
		$text = $this->settings['text'] ?? '';
		$text = is_string( $text ) ? $this->render_dynamic_data( $text ) : '';
		if ( '' === trim( (string) $text ) ) {
			return $this->render_element_placeholder( array( 'title' => esc_html__( 'Scrivi il testo da animare.', 'ad-bricks-addons' ) ) );
		}
		$tag  = in_array( $this->settings['tag'] ?? '', self::tags(), true ) ? $this->settings['tag'] : 'h2';
		$html = nl2br( wp_kses_post( $text ) );
		if ( ! empty( $this->settings['link'] ) ) {
			$this->set_link_attributes( 'a', $this->settings['link'] );
			$html = '<a ' . $this->render_attributes( 'a' ) . '>' . $html . '</a>';
		}
		echo "<$tag {$this->render_attributes( '_root' )}>" . $html . "</$tag>"; // phpcs:ignore WordPress.Security.EscapeOutput -- tag da un elenco, testo pulito sopra.
	}
}
