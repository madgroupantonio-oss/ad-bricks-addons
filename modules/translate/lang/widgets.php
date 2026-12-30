<?php
/**
 * Selettore della lingua come widget, blocco, voce di menu ed elemento di Bricks,
 * e scelta della lingua in cui compare un widget.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AD_Lang_Widget extends WP_Widget {
	public function __construct() {
		parent::__construct( 'ad_lingue', __( 'SupermegaYeah Selettore lingua', 'ad-bricks-addons' ), array( 'description' => __( 'I link alle altre lingue della pagina.', 'ad-bricks-addons' ) ) );
	}

	public function widget( $args, $instance ) {
		$html = ad_lang_render_switcher( $instance );
		if ( $html ) {
			$title = apply_filters( 'widget_title', $instance['title'] ?? '', $instance, $this->id_base );
			echo $args['before_widget'] . ( $title ? $args['before_title'] . esc_html( $title ) . $args['after_title'] : '' ) . $html . $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}

	public function form( $instance ) {
		echo '<p><label>' . esc_html__( 'Titolo', 'ad-bricks-addons' ) . ' <input class="widefat" name="' . esc_attr( $this->get_field_name( 'title' ) ) . '" value="' . esc_attr( $instance['title'] ?? '' ) . '"></label></p>';
		foreach ( ad_lang_switcher_options() as $key => $option ) {
			echo '<p><input type="hidden" name="' . esc_attr( $this->get_field_name( $key ) ) . '" value="0"><label><input type="checkbox" name="' . esc_attr( $this->get_field_name( $key ) ) . '" value="1"' . checked( $instance[ $key ] ?? $option[1], true, false ) . '> ' . esc_html( $option[0] ) . '</label></p>';
		}
	}

	public function update( $new, $old ) {
		$out = array( 'title' => sanitize_text_field( $new['title'] ?? '' ) );
		foreach ( array_keys( ad_lang_switcher_options() ) as $key ) {
			$out[ $key ] = empty( $new[ $key ] ) ? 0 : 1;
		}
		return $out;
	}
}

add_action(
	'widgets_init',
	function () {
		register_widget( 'AD_Lang_Widget' );
	}
);

/* ---------- Un widget in una lingua sola ---------- */

add_action(
	'in_widget_form',
	function ( $widget, $return, $instance ) {
		echo '<p><label>' . esc_html__( 'Mostra in', 'ad-bricks-addons' ) . ' <select name="' . esc_attr( $widget->get_field_name( 'pll_lang' ) ) . '"><option value="">' . esc_html__( 'Tutte le lingue', 'ad-bricks-addons' ) . '</option>';
		foreach ( ad_lang_list() as $slug => $lang ) {
			echo '<option value="' . esc_attr( $slug ) . '"' . selected( $instance['pll_lang'] ?? '', $slug, false ) . '>' . esc_html( $lang['name'] ) . '</option>';
		}
		echo '</select></label></p>';
	},
	10,
	3
);
add_filter(
	'widget_update_callback',
	function ( $instance, $new ) {
		if ( is_array( $instance ) && isset( $new['pll_lang'] ) ) {
			$lang = sanitize_key( $new['pll_lang'] );
			unset( $instance['pll_lang'] );
			if ( isset( ad_lang_list()[ $lang ] ) ) {
				$instance['pll_lang'] = $lang;
			}
		}
		return $instance;
	},
	10,
	2
);

/* ---------- Blocco ---------- */

add_action(
	'init',
	function () {
		$attrs = array();
		foreach ( ad_lang_switcher_options() as $key => $option ) {
			$attrs[ $key ] = array(
				'type'    => 'boolean',
				'default' => $option[1],
			);
		}
		wp_register_script( 'ad-lingue-block', AD_ADDONS_URL . 'modules/translate/lang/block.js', array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render' ), AD_ADDONS_VERSION, true );
		wp_add_inline_script( 'ad-lingue-block', 'window.AD_LINGUE=' . wp_json_encode( array_map( fn( $option ) => $option[0], ad_lang_switcher_options() ), JSON_HEX_TAG | JSON_HEX_AMP ) . ';window.AD_LINGUE_TITLE=' . wp_json_encode( __( 'Lingue', 'ad-bricks-addons' ) ) . ';', 'before' );
		register_block_type(
			'ad-addons/lingue',
			array(
				'api_version'     => 3,
				'title'           => __( 'SupermegaYeah Selettore lingua', 'ad-bricks-addons' ),
				'category'        => 'widgets',
				'icon'            => 'translation',
				'attributes'      => $attrs,
				'supports'        => array(
					'align'      => true,
					'typography' => array( 'fontSize' => true ),
					'color'      => array( 'background' => false ),
				),
				'editor_script'   => 'ad-lingue-block',
				'render_callback' => function ( $attrs ) {
					if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
						$html = ad_lang_in( ad_lang_default(), fn() => ad_lang_switcher( $attrs ) );
					} else {
						$html = ad_lang_render_switcher( $attrs );
					}
					return $html ? '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>' : '';
				},
			)
		);
	}
);

/* ---------- Elemento di Bricks ---------- */

add_action(
	'init',
	function () {
		if ( class_exists( '\Bricks\Elements' ) ) {
			\Bricks\Elements::register_element( __DIR__ . '/element.php', 'ad-lingue', 'AD_Lang_Element' );
		}
	},
	11
);

/* ---------- Voce di menu ---------- */

add_action(
	'admin_head-nav-menus.php',
	function () {
		add_meta_box( 'ad-lingue-menu', __( 'SupermegaYeah Selettore lingua', 'ad-bricks-addons' ), 'ad_lang_menu_box', 'nav-menus', 'side', 'low' );
	}
);

/** Perché una lingua non si vedrà nel selettore. */
function ad_lang_hidden_note() {
	foreach ( ad_lang_hidden() as $one ) {
		echo '<p class="description-wide" style="margin:10px 0;padding:8px 10px;background:#fdf1dc;color:#5c3a00">' . esc_html( $one['text'] ) . ( $one['url'] ? ' <a href="' . esc_url( $one['url'] ) . '">' . esc_html( $one['action'] ) . '</a>' : '' ) . '</p>';
	}
}

function ad_lang_menu_box() {
	ad_lang_hidden_note();
	echo '<div id="posttype-ad-lingue" class="posttypediv"><div class="tabs-panel tabs-panel-active"><ul class="categorychecklist form-no-clear"><li><label class="menu-item-title"><input type="checkbox" class="menu-item-checkbox" name="menu-item[-1][menu-item-object-id]" value="-1"> ' . esc_html__( 'Lingue', 'ad-bricks-addons' ) . '</label>';
	echo '<input type="hidden" class="menu-item-type" name="menu-item[-1][menu-item-type]" value="custom"><input type="hidden" class="menu-item-title" name="menu-item[-1][menu-item-title]" value="' . esc_attr__( 'Lingue', 'ad-bricks-addons' ) . '"><input type="hidden" class="menu-item-url" name="menu-item[-1][menu-item-url]" value="#pll_switcher"></li></ul></div>';
	echo '<p class="button-controls"><span class="add-to-menu"><input type="submit" class="button submit-add-to-menu right" value="' . esc_attr__( 'Aggiungi al menu', 'ad-bricks-addons' ) . '" name="add-post-type-menu-item" id="submit-posttype-ad-lingue"><span class="spinner"></span></span></p></div>';
}

/** Come mostrarla. I nomi delle opzioni sono quelli di Polylang, così la voce vale anche lì. */
add_action(
	'wp_nav_menu_item_custom_fields',
	function ( $id, $item ) {
		if ( '#pll_switcher' !== $item->url ) {
			return;
		}
		ad_lang_hidden_note();
		$set   = get_post_meta( $id, '_pll_menu_item', true );
		$set   = is_array( $set ) ? $set : array();
		$name  = 'ad-lingue[' . (int) $id . ']';
		$names = $set['show_labels'] ?? ( ! isset( $set['show_names'] ) || $set['show_names'] ? 'names' : '' );
		$drop  = ! empty( $set['dropdown'] ) || 'dropdown' === ( $set['layout'] ?? '' );
		echo '<input type="hidden" name="' . esc_attr( $name ) . '[on]" value="1"><p class="description-wide"><label>' . esc_html__( 'Lingue', 'ad-bricks-addons' ) . '<br><select class="widefat" name="' . esc_attr( $name ) . '[show_labels]">';
		foreach ( array(
			'names' => __( 'Nomi', 'ad-bricks-addons' ),
			'codes' => __( 'Codici (IT, EN)', 'ad-bricks-addons' ),
			''      => __( 'Solo bandiere', 'ad-bricks-addons' ),
		) as $key => $label ) {
			echo '<option value="' . esc_attr( $key ) . '"' . selected( $names, $key, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></label></p>';
		foreach ( array(
			'dropdown'               => array( __( 'In un sottomenu', 'ad-bricks-addons' ), $drop ),
			'show_flags'             => array( __( 'Mostra le bandiere', 'ad-bricks-addons' ), ! empty( $set['show_flags'] ) ),
			'hide_current'           => array( __( 'Nascondi la lingua della pagina', 'ad-bricks-addons' ), ! empty( $set['hide_current'] ) ),
			'hide_if_no_translation' => array( __( 'Nascondi le lingue senza traduzione', 'ad-bricks-addons' ), ! empty( $set['hide_if_no_translation'] ) ),
		) as $key => $box ) {
			echo '<p class="description-wide"><label><input type="checkbox" name="' . esc_attr( $name . '[' . $key . ']' ) . '" value="1"' . checked( $box[1], true, false ) . '> ' . esc_html( $box[0] ) . '</label></p>';
		}
	},
	10,
	2
);

add_action(
	'wp_update_nav_menu_item',
	function ( $menu_id, $id, $args ) {
		if ( '#pll_switcher' !== ( $args['menu-item-url'] ?? '' ) || ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}
		$sent = isset( $_POST['ad-lingue'][ $id ] ) ? (array) wp_unslash( $_POST['ad-lingue'][ $id ] ) : array(); // phpcs:ignore WordPress.Security -- nonce controllato da WordPress, valori limitati sotto.
		if ( empty( $sent['on'] ) ) {
			if ( ! get_post_meta( $id, '_pll_menu_item', true ) ) {
				update_post_meta( $id, '_pll_menu_item', array( 'show_labels' => 'names' ) );
			}
			return;
		}
		$names = in_array( $sent['show_labels'] ?? '', array( 'names', 'codes' ), true ) ? $sent['show_labels'] : '';
		$set   = array(
			'layout'      => empty( $sent['dropdown'] ) ? 'horizontal' : 'dropdown',
			'show_labels' => $names,
			'show_flags'  => empty( $sent['show_flags'] ) && $names ? 0 : 1,
		);
		foreach ( array( 'hide_current', 'hide_if_no_translation' ) as $key ) {
			$set[ $key ] = empty( $sent[ $key ] ) ? 0 : 1;
		}
		update_post_meta( $id, '_pll_menu_item', $set );
	},
	10,
	3
);
