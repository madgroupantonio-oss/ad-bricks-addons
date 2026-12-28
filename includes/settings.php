<?php
/**
 * Pannello del plugin: voce "AD Addons" nel menu principale di WordPress,
 * indipendente dal pannello di SNN e dal menu Impostazioni.
 * I moduli aggiungono i propri campi con il filtro `ad_addons_fields`.
 * Gli interruttori dei moduli (<nome>_enabled) sono sempre presenti.
 *
 * Ogni campo: key, label, type (checkbox|number|select|text), default, section,
 * e opzionali: desc, min, max, step, options (per select).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ad_addons_fields() {
	return apply_filters( 'ad_addons_fields', array() );
}

function ad_addons_get( $key ) {
	$opts = get_option( 'ad_addons_options', array() );
	if ( is_array( $opts ) && array_key_exists( $key, $opts ) ) {
		return $opts[ $key ];
	}
	foreach ( ad_addons_fields() as $field ) {
		if ( $field['key'] === $key ) {
			return $field['default'];
		}
	}
	return null;
}

add_action(
	'admin_menu',
	function () {
		add_menu_page( 'AD Addons', 'AD Addons', 'manage_options', 'ad-addons', 'ad_addons_render_page', 'dashicons-screenoptions', 81 );
	}
);

add_action(
	'admin_init',
	function () {
		register_setting(
			'ad_addons',
			'ad_addons_options',
			array(
				'type'              => 'array',
				'sanitize_callback' => 'ad_addons_sanitize',
			)
		);
	}
);

function ad_addons_sanitize( $input ) {
	$input = is_array( $input ) ? $input : array();

	// Si parte dai valori salvati: un modulo spento non registra i suoi campi,
	// ma le sue impostazioni devono restare per quando viene riacceso.
	$out = get_option( 'ad_addons_options', array() );
	$out = is_array( $out ) ? $out : array();

	foreach ( ad_addons_modules() as $module ) {
		$key = $module . '_enabled';
		if ( array_key_exists( $key, $input ) ) {
			$out[ $key ] = empty( $input[ $key ] ) ? 0 : 1;
		}
	}

	// Nota: options.php ha già tolto gli slash, quindi niente wp_unslash qui
	// (altrimenti si perdono i backslash delle espressioni regolari).
	foreach ( ad_addons_fields() as $field ) {
		$key = $field['key'];
		if ( ! array_key_exists( $key, $input ) ) {
			continue; // Campo non presente nel modulo inviato: resta com'era.
		}
		$raw = $input[ $key ];

		switch ( $field['type'] ) {
			case 'checkbox':
				$out[ $key ] = empty( $raw ) ? 0 : 1;
				break;
			case 'number':
				if ( is_numeric( $raw ) ) {
					$n = (float) $raw;
					if ( isset( $field['min'] ) ) {
						$n = max( (float) $field['min'], $n );
					}
					if ( isset( $field['max'] ) ) {
						$n = min( (float) $field['max'], $n );
					}
					$out[ $key ] = $n;
				} else {
					$out[ $key ] = $field['default'];
				}
				break;
			case 'select':
				$out[ $key ] = ( is_scalar( $raw ) && isset( $field['options'][ $raw ] ) ) ? $raw : $field['default'];
				break;
			default:
				$out[ $key ] = is_scalar( $raw ) ? sanitize_text_field( $raw ) : $field['default'];
		}
	}
	return $out;
}

/** Il campo nascosto invia 0 quando la casella è vuota. */
function ad_addons_render_checkbox( $key, $val ) {
	printf(
		'<input type="hidden" name="ad_addons_options[%1$s]" value="0"><input type="checkbox" id="%1$s" name="ad_addons_options[%1$s]" value="1" %2$s>',
		esc_attr( $key ),
		checked( 1, (int) $val, false )
	);
}

function ad_addons_render_modules() {
	$info = ad_addons_module_info();

	echo '<h2>' . esc_html__( 'Moduli', 'ad-bricks-addons' ) . '</h2>';
	echo '<p>' . esc_html__( 'Accendi un modulo e salva: le sue impostazioni compaiono qui sotto. Se lo spegni, i valori restano salvati.', 'ad-bricks-addons' ) . '</p>';
	echo '<table class="form-table" role="presentation">';
	foreach ( ad_addons_modules() as $module ) {
		$key = $module . '_enabled';
		echo '<tr><th scope="row"><label for="' . esc_attr( $key ) . '">' . esc_html( $info[ $module ]['label'] ) . '</label></th><td>';
		ad_addons_render_checkbox( $key, ad_addons_module_active( $module ) );
		echo '<p class="description">' . esc_html( $info[ $module ]['desc'] ) . '</p></td></tr>';
	}
	echo '</table>';
}

function ad_addons_render_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$sections = array();
	foreach ( ad_addons_fields() as $field ) {
		$sections[ $field['section'] ][] = $field;
	}

	echo '<div class="wrap"><h1>AD Addons</h1>';
	settings_errors(); // Fuori dal menu Impostazioni WordPress non mostra da solo la conferma di salvataggio.
	echo '<form method="post" action="options.php">';
	settings_fields( 'ad_addons' );
	ad_addons_render_modules();

	foreach ( $sections as $title => $fields ) {
		echo '<h2>' . esc_html( $title ) . '</h2><table class="form-table" role="presentation">';
		foreach ( $fields as $field ) {
			$key  = $field['key'];
			$val  = ad_addons_get( $key );
			$name = 'ad_addons_options[' . $key . ']';

			echo '<tr><th scope="row"><label for="' . esc_attr( $key ) . '">' . esc_html( $field['label'] ) . '</label></th><td>';

			switch ( $field['type'] ) {
				case 'checkbox':
					ad_addons_render_checkbox( $key, $val );
					break;
				case 'number':
					printf(
						'<input type="number" class="small-text" id="%1$s" name="%2$s" value="%3$s"%4$s%5$s step="%6$s">',
						esc_attr( $key ),
						esc_attr( $name ),
						esc_attr( $val ),
						isset( $field['min'] ) ? ' min="' . esc_attr( $field['min'] ) . '"' : '',
						isset( $field['max'] ) ? ' max="' . esc_attr( $field['max'] ) . '"' : '',
						esc_attr( isset( $field['step'] ) ? $field['step'] : 'any' )
					);
					break;
				case 'select':
					printf( '<select id="%1$s" name="%2$s">', esc_attr( $key ), esc_attr( $name ) );
					foreach ( $field['options'] as $opt_value => $opt_label ) {
						printf(
							'<option value="%1$s" %2$s>%3$s</option>',
							esc_attr( $opt_value ),
							selected( $val, $opt_value, false ),
							esc_html( $opt_label )
						);
					}
					echo '</select>';
					break;
				default:
					printf(
						'<input type="text" class="large-text code" id="%1$s" name="%2$s" value="%3$s">',
						esc_attr( $key ),
						esc_attr( $name ),
						esc_attr( $val )
					);
			}

			if ( ! empty( $field['desc'] ) ) {
				echo '<p class="description">' . esc_html( $field['desc'] ) . '</p>';
			}
			echo '</td></tr>';
		}
		echo '</table>';
	}

	submit_button();
	echo '</form></div>';
}
