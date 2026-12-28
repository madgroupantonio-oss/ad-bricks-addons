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

	private function parts() {
		return array(
			'info'    => __( 'Quando, dove, prezzo', 'ad-bricks-addons' ),
			'links'   => __( 'Calendario e condivisione', 'ad-bricks-addons' ),
			'dates'   => __( 'Altre date', 'ad-bricks-addons' ),
			'booking' => __( 'Prenotazione', 'ad-bricks-addons' ),
			'gallery' => __( 'Galleria', 'ad-bricks-addons' ),
			'map'     => __( 'Mappa', 'ad-bricks-addons' ),
		);
	}

	public function set_controls() {
		$this->controls['adEvParts'] = array(
			'label'       => __( 'Cosa mostrare', 'ad-bricks-addons' ),
			'type'        => 'select',
			'multiple'    => true,
			'options'     => $this->parts(),
			'placeholder' => __( 'Tutto', 'ad-bricks-addons' ),
			'description' => __( 'Ripeti l\'elemento per mettere le parti in punti diversi della pagina.', 'ad-bricks-addons' ),
		);
		$this->controls['adEvGallery'] = array(
			'label'       => __( 'Galleria', 'ad-bricks-addons' ),
			'type'        => 'select',
			'options'     => array(
				'grid'   => __( 'Griglia', 'ad-bricks-addons' ),
				'slider' => __( 'Scorrimento con le frecce', 'ad-bricks-addons' ),
			),
			'placeholder' => __( 'Griglia', 'ad-bricks-addons' ),
			'inline'      => true,
		);
		$this->controls['adEvSeconds'] = array(
			'label'       => __( 'Scorre da sola ogni (secondi)', 'ad-bricks-addons' ),
			'type'        => 'number',
			'min'         => 0,
			'max'         => 60,
			'placeholder' => 0,
			'required'    => array( 'adEvGallery', '=', 'slider' ),
			'description' => __( 'Con 0 resta ferma. Si ferma quando ci passi sopra, e chi ha ridotto i movimenti nel suo dispositivo la vede ferma.', 'ad-bricks-addons' ),
		);
		foreach ( array(
			'adEvSlides'   => array( __( 'Immagini affiancate', 'ad-bricks-addons' ), '--ad-ev-slides', 'number', 2, array( 'adEvGallery', '=', 'slider' ) ),
			'adEvRatio'    => array( __( 'Proporzioni delle immagini', 'ad-bricks-addons' ), '--ad-ev-ratio', 'text', '4/3', array() ),
			'adEvMapHigh'  => array( __( 'Altezza della mappa', 'ad-bricks-addons' ), '--ad-ev-map', 'number', '320px', array() ),
		) as $key => $control ) {
			$this->controls[ $key ] = array(
				'label'       => $control[0],
				'type'        => $control[2],
				'placeholder' => $control[3],
				'css'         => array(
					array(
						'property' => $control[1],
						'selector' => '.ad-event',
					),
				),
			) + ( 'adEvMapHigh' === $key ? array( 'units' => true ) : array() ) + ( $control[4] ? array( 'required' => $control[4] ) : array() );
		}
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
		$look  = array(
			'gallery' => $this->settings['adEvGallery'] ?? 'grid',
			'seconds' => $this->settings['adEvSeconds'] ?? 0,
		);
		$o     = ad_events_for_visitor( fn() => ad_event_current( $this->post_id ) );
		$html  = ad_events_for_visitor( fn() => $parts ? ad_event_render( $o, $parts, $look ) : ad_event_render( $o, array_keys( $this->parts() ), $look ) );
		if ( ! $html ) {
			if ( ad_addons_is_builder() ) {
				echo "<div {$this->render_attributes( '_root' )}>" . esc_html__( 'Qui compare la scheda dell\'evento. Scegli un evento come contenuto di anteprima del modello.', 'ad-bricks-addons' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			return;
		}
		echo "<div {$this->render_attributes( '_root' )}>" . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- pulito in single.php.
	}
}
