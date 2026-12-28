<?php
/**
 * Elemento "SupermegaYeah Scene in sequenza": contiene più "SupermegaYeah Scena" e le alterna.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AD_Scenes_Element extends \Bricks\Element {
	public $category = 'ad-addons';
	public $name     = 'ad-scenes';
	public $icon     = 'ti-layout-slider';
	public $nestable = true;

	public function get_label() {
		return __( 'SupermegaYeah Scene in sequenza', 'ad-bricks-addons' );
	}

	public function get_keywords() {
		return array( 'AD', 'SupermegaYeah', 'scena', 'slider', 'slide', 'sequenza', 'carousel' );
	}

	public function enqueue_scripts() {
		ad_scene_enqueue();
	}

	public function set_controls() {
		$this->controls['adSqNote'] = array(
			'type'    => 'info',
			'content' => esc_html__( 'Metti qui dentro solo elementi "SupermegaYeah Scena". Ogni scena si anima, resta ferma il tempo scelto e lascia il posto alla prossima. Nell\'editor le vedi una sotto l\'altra.', 'ad-bricks-addons' ),
		);
		$this->controls            += ad_scene_bricks_controls( ad_scenes_options(), 'adSq' );
		foreach ( array(
			'adSqBarBg'    => array( __( 'Sfondo dei comandi', 'ad-bricks-addons' ), '--ad-scene-controls' ),
			'adSqBarColor' => array( __( 'Colore dei comandi', 'ad-bricks-addons' ), '--ad-scene-controls-text' ),
		) as $key => $control ) {
			$this->controls[ $key ] = array(
				'label' => esc_html( $control[0] ),
				'type'  => 'color',
				'css'   => array( array( 'property' => $control[1] ) ),
			);
		}
	}

	public function get_nestable_children() {
		$scene = array(
			'name'     => 'ad-scene',
			'label'    => esc_html__( 'Scena', 'ad-bricks-addons' ),
			'children' => ad_scene_first_layer(),
		);
		return array( $scene, $scene );
	}

	public function render() {
		$config = ad_scene_clean( $this->settings, ad_scenes_options(), 'adSq' ) + array( 'labels' => ad_scene_labels() );
		$this->set_attribute( '_root', 'class', 'ad-scenes' );
		$this->set_attribute( '_root', 'role', 'group' );
		$this->set_attribute( '_root', 'data-ad-scenes', wp_json_encode( $config ) );
		// phpcs:disable WordPress.Security.EscapeOutput -- attributi puliti da Bricks.
		echo ad_scene_flag() . "<div {$this->render_attributes( '_root' )}><div class=\"ad-scenes-track\">";
		echo \Bricks\Frontend::render_children( $this );
		echo '</div></div>';
		// phpcs:enable
	}

	public static function render_builder() {
		?>
		<script type="text/x-template" id="tmpl-bricks-element-ad-scenes">
			<component is="div" class="ad-scenes">
				<div style="display:grid;gap:16px"><bricks-element-children :element="element"/></div>
			</component>
		</script>
		<?php
	}
}
