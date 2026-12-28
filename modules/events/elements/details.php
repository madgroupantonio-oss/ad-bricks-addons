<?php
/**
 * Elemento "SupermegaYeah Scheda evento": le parti della pagina di un evento.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AD_Events_Element_Details extends \Bricks\Element {
	public $category = 'ad-addons';
	public $name     = 'ad-event-details';
	public $icon     = 'ti-id-badge';

	public function get_label() {
		return __( 'SupermegaYeah Scheda evento', 'ad-bricks-addons' );
	}

	public function get_keywords() {
		return array( 'AD', 'SupermegaYeah', 'evento', 'prenotazione', 'mappa', 'booking', 'map' );
	}

	public function enqueue_scripts() {
		ad_events_enqueue();
	}

	public function set_controls() {
		$parts = array(
			'info'    => __( 'Quando, dove, prezzo', 'ad-bricks-addons' ),
			'links'   => __( 'Calendario e condivisione', 'ad-bricks-addons' ),
			'dates'   => __( 'Altre date', 'ad-bricks-addons' ),
			'booking' => __( 'Prenotazione', 'ad-bricks-addons' ),
			'gallery' => __( 'Galleria', 'ad-bricks-addons' ),
			'map'     => __( 'Mappa', 'ad-bricks-addons' ),
		);
		$this->controls['adEvParts'] = array(
			'label'       => __( 'Cosa mostrare', 'ad-bricks-addons' ),
			'type'        => 'select',
			'multiple'    => true,
			'options'     => $parts,
			'placeholder' => __( 'Tutto', 'ad-bricks-addons' ),
			'description' => __( 'Ripeti l\'elemento per mettere le parti in punti diversi della pagina.', 'ad-bricks-addons' ),
		);
		foreach ( array(
			'adEvButtonBg'    => array( __( 'Sfondo del pulsante', 'ad-bricks-addons' ), '--ad-ev-button' ),
			'adEvButtonColor' => array( __( 'Testo del pulsante', 'ad-bricks-addons' ), '--ad-ev-button-text' ),
		) as $key => $control ) {
			$this->controls[ $key ] = array(
				'label' => $control[0],
				'type'  => 'color',
				'css'   => array(
					array(
						'property' => $control[1],
						'selector' => '.ad-event',
					),
				),
			);
		}
	}

	public function render() {
		$parts = array_filter( (array) ( $this->settings['adEvParts'] ?? array() ) );
		$o     = ad_events_for_visitor( fn() => ad_event_current( $this->post_id ) );
		$html  = ad_events_for_visitor( fn() => $parts ? ad_event_render( $o, $parts ) : ad_event_render( $o ) );
		if ( ! $html ) {
			if ( ad_addons_is_builder() ) {
				echo "<div {$this->render_attributes( '_root' )}>" . esc_html__( 'Qui compare la scheda dell\'evento. Scegli un evento come contenuto di anteprima del modello.', 'ad-bricks-addons' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			return;
		}
		echo "<div {$this->render_attributes( '_root' )}>" . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- pulito in single.php.
	}
}
