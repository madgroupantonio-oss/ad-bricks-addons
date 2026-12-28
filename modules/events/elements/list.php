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
				'arrows'   => __( 'Pagine numerate con le frecce', 'ad-bricks-addons' ),
				'month'    => __( 'Mese precedente e successivo', 'ad-bricks-addons' ),
				'none'     => __( 'Nessuno', 'ad-bricks-addons' ),
			),
			'placeholder' => __( 'Pulsante "Carica altri"', 'ad-bricks-addons' ),
			'required'    => array( 'adEvLayout', '!=', array( 'calendar', 'slider' ) ),
		);
		$this->controls['adEvCalendar'] = array(
			'label'    => __( 'Opzioni del calendario', 'ad-bricks-addons' ),
			'type'     => 'select',
			'multiple' => true,
			'options'  => array(
				'days'    => __( 'Si può scegliere ogni giorno, anche senza eventi', 'ad-bricks-addons' ),
				'popup'   => __( 'Un clic sul giorno apre una finestra', 'ad-bricks-addons' ),
				'images'  => __( 'Eventi del giorno con l\'immagine', 'ad-bricks-addons' ),
				'today'   => __( 'Pulsante Oggi', 'ad-bricks-addons' ),
				'picker'  => __( 'Scelta del mese da un menu', 'ad-bricks-addons' ),
				'outside' => __( 'Giorni dei mesi vicini', 'ad-bricks-addons' ),
				'letters' => __( 'Giorni della settimana con una lettera', 'ad-bricks-addons' ),
				'last'    => __( 'Senza eventi in programma apri l\'ultimo mese con eventi', 'ad-bricks-addons' ),
			),
			'required' => array( 'adEvLayout', '=', 'calendar' ),
		);
		$this->controls['adEvShow'] = array(
			'label'    => __( 'Opzioni delle schede', 'ad-bricks-addons' ),
			'type'     => 'select',
			'multiple' => true,
			'options'  => array(
				'address' => __( 'Indirizzo', 'ad-bricks-addons' ),
				'pin'     => __( 'Segnaposto accanto al luogo', 'ad-bricks-addons' ),
				'quiet'   => __( 'Niente "Scaduto" sugli eventi passati', 'ad-bricks-addons' ),
			),
		);
		$this->controls['adEvDate'] = array(
			'label'       => __( 'Formato della data', 'ad-bricks-addons' ),
			'type'        => 'text',
			'placeholder' => 'j F Y',
			'inline'      => true,
			'description' => __( 'Per esempio "j F" per 7 novembre, "d.m.Y" per 07.11.2027.', 'ad-bricks-addons' ),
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
		$font = function ( $selector ) {
			return array(
				array(
					'property' => 'font',
					'selector' => $selector,
				),
			);
		};
		$page = array( 'adEvPaging', '=', array( 'numbers', 'arrows' ) );
		$grid = array( 'adEvLayout', '!=', array( 'calendar', 'list', 'slider', 'rows', 'mini' ) );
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
				'required'    => array( 'adEvLayout', '!=', array( 'calendar', 'list', 'slider', 'color', 'rows', 'mini' ) ),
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
						'selector' => ':is(.ad-ev-meta,.ad-ev-address,.is-color .ad-ev-date,.is-color .ad-ev-place)',
					),
				),
			),
			'adEvWeekFont'    => array(
				'label'    => __( 'Giorno della settimana', 'ad-bricks-addons' ),
				'type'     => 'typography',
				'css'      => $font( '.ad-ev-weekday' ),
				'required' => array( 'adEvLayout', '=', 'color' ),
			),
			'adEvDayFont'     => array(
				'label'    => __( 'Numero del giorno', 'ad-bricks-addons' ),
				'type'     => 'typography',
				'css'      => $font( '.ad-ev-day b' ),
				'required' => array( 'adEvLayout', '!=', array( 'color', 'slider', 'mini' ) ),
			),
			'adEvPad'         => array(
				'label'       => __( 'Margine interno della scheda', 'ad-bricks-addons' ),
				'type'        => 'number',
				'units'       => true,
				'placeholder' => '28px',
				'css'         => $var( '--ad-ev-pad' ),
				'required'    => array( 'adEvLayout', '=', 'color' ),
			),
			'adEvSplit'       => array(
				'label'       => __( 'Larghezza del calendario', 'ad-bricks-addons' ),
				'type'        => 'number',
				'units'       => true,
				'placeholder' => '46%',
				'css'         => $var( '--ad-ev-split' ),
				'required'    => array( 'adEvLayout', '=', 'calendar' ),
				'description' => __( 'Gli eventi del giorno occupano il resto. Sul telefono vanno sotto.', 'ad-bricks-addons' ),
			),
			'adEvDayBg'       => array(
				'label'    => __( 'Sfondo del giorno scelto', 'ad-bricks-addons' ),
				'type'     => 'color',
				'css'      => $var( '--ad-ev-day-bg' ),
				'required' => array( 'adEvLayout', '=', 'calendar' ),
			),
			'adEvDayColor'    => array(
				'label'    => __( 'Numero del giorno scelto', 'ad-bricks-addons' ),
				'type'     => 'color',
				'css'      => $var( '--ad-ev-day-color' ),
				'required' => array( 'adEvLayout', '=', 'calendar' ),
			),
			'adEvWeekGap'     => array(
				'label'       => __( 'Spazio sotto il giorno della settimana', 'ad-bricks-addons' ),
				'type'        => 'number',
				'units'       => true,
				'placeholder' => 0,
				'css'         => $var( '--ad-ev-week-gap' ),
				'required'    => array( 'adEvLayout', '=', 'color' ),
			),
			'adEvButtonFont'  => array(
				'label' => __( 'Scritta del pulsante', 'ad-bricks-addons' ),
				'type'  => 'typography',
				'css'   => $font( '.ad-ev-button' ),
			),
			'adEvButtonLine'  => array(
				'label' => __( 'Bordo del pulsante', 'ad-bricks-addons' ),
				'type'  => 'border',
				'css'   => array(
					array(
						'property' => 'border',
						'selector' => '.ad-ev-button',
					),
				),
			),
			'adEvButtonShade' => array(
				'label' => __( 'Ombra del pulsante', 'ad-bricks-addons' ),
				'type'  => 'box-shadow',
				'css'   => array(
					array(
						'property' => 'box-shadow',
						'selector' => '.ad-ev-button',
					),
				),
			),
			'adEvPageFont'    => array(
				'label'    => __( 'Numeri di pagina', 'ad-bricks-addons' ),
				'type'     => 'typography',
				'css'      => $font( '.ad-events-pages a' ),
				'required' => $page,
			),
			'adEvPageSize'    => array(
				'label'       => __( 'Grandezza dei numeri di pagina', 'ad-bricks-addons' ),
				'type'        => 'number',
				'units'       => true,
				'placeholder' => '44px',
				'css'         => $var( '--ad-ev-page' ),
				'required'    => $page,
			),
			'adEvPageRadius'  => array(
				'label'       => __( 'Angoli dei numeri di pagina', 'ad-bricks-addons' ),
				'type'        => 'number',
				'units'       => true,
				'placeholder' => '8px',
				'css'         => $var( '--ad-ev-page-radius' ),
				'required'    => $page,
			),
			'adEvPageLine'    => array(
				'label'    => __( 'Bordo dei numeri di pagina', 'ad-bricks-addons' ),
				'type'     => 'color',
				'css'      => $var( '--ad-ev-page-line' ),
				'required' => $page,
			),
			'adEvPageBg'      => array(
				'label'    => __( 'Sfondo della pagina attuale', 'ad-bricks-addons' ),
				'type'     => 'color',
				'css'      => $var( '--ad-ev-page-bg' ),
				'required' => $page,
			),
			'adEvPageColor'   => array(
				'label'    => __( 'Numero della pagina attuale', 'ad-bricks-addons' ),
				'type'     => 'color',
				'css'      => $var( '--ad-ev-page-color' ),
				'required' => $page,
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
			'button'   => $s['adEvButton'] ?? '',
			'calendar' => array_filter( (array) ( $s['adEvCalendar'] ?? array() ) ),
			'show'     => array_filter( (array) ( $s['adEvShow'] ?? array() ) ),
			'date'     => (string) ( $s['adEvDate'] ?? '' ),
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
