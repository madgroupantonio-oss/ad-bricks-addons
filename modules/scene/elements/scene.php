<?php
/**
 * Elemento "SupermegaYeah Scena": annidabile, ogni figlio diretto è un livello.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AD_Scene_Element extends \Bricks\Element {
	public $category = 'ad-addons';
	public $name     = 'ad-scene';
	public $icon     = 'ti-layers-alt';
	public $nestable = true;

	public function get_label() {
		return __( 'SupermegaYeah Scena', 'ad-bricks-addons' );
	}

	public function get_keywords() {
		return array( 'AD', 'SupermegaYeah', 'scena', 'livelli', 'slider', 'animazione', 'timeline', 'layers' );
	}

	public function enqueue_scripts() {
		ad_scene_enqueue();
	}

	public function set_control_groups() {
		$this->control_groups['adScTime'] = array(
			'title' => esc_html__( 'Tempo e movimento', 'ad-bricks-addons' ),
			'tab'   => 'content',
		);
	}

	public function set_controls() {
		$css = function ( $property ) {
			return array( array( 'property' => $property ) );
		};
		$this->controls['adScNote']   = array(
			'type'    => 'info',
			'content' => esc_html__( 'Metti gli elementi qui dentro: ognuno è un livello, con posizione e tempi nel gruppo "SupermegaYeah Livello". Tutto si ingrandisce e si rimpicciolisce insieme alla scena.', 'ad-bricks-addons' ),
		);
		$this->controls['adScW']      = array(
			'label'       => esc_html__( 'Larghezza di riferimento (px)', 'ad-bricks-addons' ),
			'type'        => 'number',
			'min'         => 50,
			'css'         => $css( '--ad-w' ),
			'placeholder' => '1200',
			'description' => esc_html__( 'La misura su cui posizioni i livelli. Puoi darne una diversa per tablet e telefono.', 'ad-bricks-addons' ),
		);
		$this->controls['adScH']      = array(
			'label'       => esc_html__( 'Altezza di riferimento (px)', 'ad-bricks-addons' ),
			'type'        => 'number',
			'min'         => 20,
			'css'         => $css( '--ad-h' ),
			'placeholder' => '600',
		);
		$this->controls['adScHeight'] = array(
			'label'       => esc_html__( 'Altezza sulla pagina', 'ad-bricks-addons' ),
			'type'        => 'number',
			'units'       => true,
			'css'         => $css( 'height' ),
			'placeholder' => esc_html__( 'In proporzione', 'ad-bricks-addons' ),
			'description' => esc_html__( 'Ad esempio 100vh per lo schermo intero.', 'ad-bricks-addons' ),
		);
		$this->controls['adScFit']    = array(
			'label'       => esc_html__( 'Se le proporzioni sono diverse', 'ad-bricks-addons' ),
			'type'        => 'select',
			'options'     => array(
				'0' => esc_html__( 'Mostra tutta la scena', 'ad-bricks-addons' ),
				'1' => esc_html__( 'Riempi, tagliando i bordi', 'ad-bricks-addons' ),
			),
			'css'         => $css( '--ad-cover' ),
			'placeholder' => esc_html__( 'Mostra tutta la scena', 'ad-bricks-addons' ),
		);
		$this->controls              += ad_scene_bricks_controls( ad_scene_options(), 'adSc', 'adScTime' );
	}

	public function get_nestable_children() {
		return ad_scene_first_layer();
	}

	public function render() {
		$config = ad_scene_clean( $this->settings, ad_scene_options(), 'adSc' );
		if ( ! empty( $config['pauseBtn'] ) ) {
			$config['labels'] = ad_scene_labels();
		}
		$this->set_attribute( '_root', 'class', 'ad-scene' );
		$this->set_attribute( '_root', 'data-ad-scene', wp_json_encode( (object) $config ) );
		// phpcs:disable WordPress.Security.EscapeOutput -- attributi puliti da Bricks.
		echo ad_scene_flag() . "<div {$this->render_attributes( '_root' )}><div class=\"ad-stage\">";
		echo \Bricks\Frontend::render_children( $this );
		echo '</div></div>';
		// phpcs:enable
	}

	public static function render_builder() {
		?>
		<script type="text/x-template" id="tmpl-bricks-element-ad-scene">
			<component is="div" class="ad-scene">
				<div class="ad-stage"><bricks-element-children :element="element"/></div>
				<?php echo ad_scene_builder_button(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</component>
		</script>
		<?php
	}
}
