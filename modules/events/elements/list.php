<?php
/**
 * Elemento "SupermegaYeah Eventi": sei layout con filtri e pagine.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AD_Events_Element_List extends \Bricks\Element {
	public $category = 'ad-addons';
	public $name     = 'ad-events';
	public $icon     = 'ti-calendar';

	public function get_label() {
		return __( 'SupermegaYeah Eventi', 'ad-bricks-addons' );
	}

	public function get_keywords() {
		return array( 'AD', 'SupermegaYeah', 'eventi', 'calendario', 'events', 'slider' );
	}

	public function enqueue_scripts() {
		ad_events_enqueue();
	}

	public function set_control_groups() {
		$this->control_groups['adEvents'] = array(
			'title' => __( 'Eventi da mostrare', 'ad-bricks-addons' ),
			'tab'   => 'content',
		);
		$this->control_groups['adStyle']  = array(
			'title' => __( 'Aspetto delle schede', 'ad-bricks-addons' ),
			'tab'   => 'content',
		);
	}

	public function set_controls() {
		$this->controls['adEvLayout'] = array(
			'label'       => __( 'Layout', 'ad-bricks-addons' ),
			'type'        => 'select',
			'options'     => ad_events_layouts(),
			'placeholder' => ad_events_layouts()['grid'],
			'clearable'   => false,
		);
		$this->controls['adEvFilters'] = array(
			'label'    => __( 'Filtri per i visitatori', 'ad-bricks-addons' ),
			'type'     => 'select',
			'multiple' => true,
			'options'  => array(
				'cat'    => __( 'Categorie', 'ad-bricks-addons' ),
				'when'   => __( 'In programma / Passati', 'ad-bricks-addons' ),
				'search' => __( 'Ricerca', 'ad-bricks-addons' ),
			),
		);
		$this->controls['adEvPaging'] = array(
			'label'       => __( 'Altri eventi', 'ad-bricks-addons' ),
			'type'        => 'select',
			'options'     => array(
				'more'     => __( 'Pulsante "Carica altri"', 'ad-bricks-addons' ),
				'infinite' => __( 'Scroll infinito', 'ad-bricks-addons' ),
				'numbers'  => __( 'Pagine numerate', 'ad-bricks-addons' ),
				'month'    => __( 'Mese precedente e successivo', 'ad-bricks-addons' ),
				'none'     => __( 'Nessuno', 'ad-bricks-addons' ),
			),
			'placeholder' => __( 'Pulsante "Carica altri"', 'ad-bricks-addons' ),
			'required'    => array( 'adEvLayout', '!=', array( 'calendar', 'slider' ) ),
		);
		$this->controls['adEvButton'] = array(
			'label'       => __( 'Testo del pulsante', 'ad-bricks-addons' ),
			'type'        => 'text',
			'placeholder' => __( 'Prenota o Dettaglio', 'ad-bricks-addons' ),
		);
		$this->controls['adEvEmpty'] = array(
			'label'       => __( 'Testo senza eventi', 'ad-bricks-addons' ),
			'type'        => 'text',
			'placeholder' => __( 'Non ci sono eventi in programma.', 'ad-bricks-addons' ),
		);

		foreach ( ad_events_query_controls() as $key => $control ) {
			$this->controls[ $key ] = $control + array( 'group' => 'adEvents' );
		}

		// Un valore per ogni dispositivo: ci pensa Bricks, sono proprietà CSS.
		$var  = function ( $name, $selector = '.ad-events' ) {
			return array(
				array(
					'property' => $name,
					'selector' => $selector,
				),
			);
		};
		$grid = array( 'adEvLayout', '!=', array( 'calendar', 'list', 'slider' ) );
		$css  = array(
			'adEvCols'        => array(
				'label'       => __( 'Colonne', 'ad-bricks-addons' ),
				'type'        => 'number',
				'min'         => 1,
				'max'         => 6,
				'placeholder' => 3,
				'css'         => $var( '--ad-ev-cols' ),
				'required'    => $grid,
			),
			'adEvMin'         => array(
				'label'       => __( 'Larghezza minima della scheda', 'ad-bricks-addons' ),
				'type'        => 'number',
				'units'       => true,
				'placeholder' => '240px',
				'css'         => $var( '--ad-ev-min' ),
				'required'    => $grid,
				'description' => __( 'Se le colonne scelte non ci stanno, le schede vanno a capo da sole.', 'ad-bricks-addons' ),
			),
			'adEvGap'         => array(
				'label'       => __( 'Spazio tra le schede', 'ad-bricks-addons' ),
				'type'        => 'number',
				'units'       => true,
				'placeholder' => '24px',
				'css'         => $var( '--ad-ev-gap' ),
				'required'    => $grid,
			),
			'adEvRadius'      => array(
				'label'       => __( 'Angoli arrotondati', 'ad-bricks-addons' ),
				'type'        => 'number',
				'units'       => true,
				'placeholder' => '12px',
				'css'         => $var( '--ad-ev-radius' ),
			),
			'adEvHeight'      => array(
				'label'    => __( 'Altezza minima', 'ad-bricks-addons' ),
				'type'     => 'number',
				'units'    => true,
				'css'      => $var( '--ad-ev-height' ),
				'required' => array( 'adEvLayout', '=', array( 'color', 'slider' ) ),
			),
			'adEvRatio'       => array(
				'label'       => __( 'Proporzioni dell\'immagine', 'ad-bricks-addons' ),
				'type'        => 'text',
				'placeholder' => '3/2',
				'css'         => $var( '--ad-ev-ratio' ),
				'required'    => array( 'adEvLayout', '!=', array( 'calendar', 'list', 'slider', 'color' ) ),
			),
			'adEvBg'          => array(
				'label' => __( 'Sfondo della scheda', 'ad-bricks-addons' ),
				'type'  => 'color',
				'css'   => $var( '--ad-ev-bg' ),
			),
			'adEvColor'       => array(
				'label' => __( 'Colore del testo', 'ad-bricks-addons' ),
				'type'  => 'color',
				'css'   => $var( '--ad-ev-color' ),
			),
			'adEvButtonBg'    => array(
				'label' => __( 'Sfondo del pulsante', 'ad-bricks-addons' ),
				'type'  => 'color',
				'css'   => $var( '--ad-ev-button' ),
			),
			'adEvButtonColor' => array(
				'label' => __( 'Testo del pulsante', 'ad-bricks-addons' ),
				'type'  => 'color',
				'css'   => $var( '--ad-ev-button-text' ),
			),
			'adEvTitleFont'   => array(
				'label' => __( 'Titolo', 'ad-bricks-addons' ),
				'type'  => 'typography',
				'css'   => array(
					array(
						'property' => 'font',
						'selector' => '.ad-ev-title',
					),
				),
			),
			'adEvMetaFont'    => array(
				'label' => __( 'Data e luogo', 'ad-bricks-addons' ),
				'type'  => 'typography',
				'css'   => array(
					array(
						'property' => 'font',
						'selector' => '.ad-ev-meta',
					),
				),
			),
		);
		foreach ( $css as $key => $control ) {
			$this->controls[ $key ] = $control + array( 'group' => 'adStyle' );
		}
	}

	public function render() {
		$s    = $this->settings;
		$view = ad_events_bricks_args( $s ) + array(
			'id'      => $this->id,
			'layout'  => $s['adEvLayout'] ?? 'grid',
			'paging'  => $s['adEvPaging'] ?? 'more',
			'filters' => (array) ( $s['adEvFilters'] ?? array() ),
			'button'  => $s['adEvButton'] ?? '',
		);
		if ( ! empty( $s['adEvEmpty'] ) ) {
			$view['empty'] = $s['adEvEmpty'];
		}
		// Un mese fisso scelto nell'elemento: si vede quello, con le frecce per cambiarlo.
		if ( 'month' === $view['scope'] ) {
			$view['paging'] = 'month';
		}
		echo "<div {$this->render_attributes( '_root' )}>" . ad_events_render( $view ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- pulito in view.php.
	}
}
