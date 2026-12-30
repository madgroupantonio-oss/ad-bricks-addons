<?php
/**
 * Pannello del plugin: voce "SupermegaYeah toolkit" nel menu principale di WordPress,
 * indipendente dal pannello di SNN e dal menu Impostazioni.
 *
 * Ogni modulo dichiara i suoi campi in modules/<nome>/fields.php oppure con il
 * filtro `ad_addons_fields`. Campo: key, label, type (checkbox|number|select|
 * text|textarea|image|secret), default, section, module, e opzionali: desc, min,
 * max, step, options. I campi `secret` non vengono mai esportati.
 * I campi `hidden` non compaiono nel pannello: li scrive il modulo, che indica in
 * `sanitize` la funzione di pulizia.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Campi dichiarati nel file di un modulo, anche se il modulo è spento. */
function ad_addons_module_fields( $module ) {
	static $cache = array();
	// Le email degli eventi possono avere una lingua diversa dal resto: un elenco per ognuna.
	$lang = function_exists( 'ad_events_lang' ) ? ad_events_lang() : '';
	$lang = $lang ? $lang : ( ad_addons_english_on() ? 'en' : 'it' );
	if ( ! isset( $cache[ $lang ][ $module ] ) ) {
		$file                      = AD_ADDONS_DIR . "modules/{$module}/fields.php";
		$fields                    = is_readable( $file ) ? include $file : array();
		$cache[ $lang ][ $module ] = array_map(
			function ( $field ) use ( $module ) {
				return $field + array( 'module' => $module );
			},
			$fields
		);
	}
	return $cache[ $lang ][ $module ];
}

/** Campi dei moduli accesi, o di tutti i moduli (serve per importare). */
function ad_addons_fields( $all = false ) {
	$fields = array();
	foreach ( ad_addons_modules() as $module ) {
		if ( $all || ad_addons_module_active( $module ) ) {
			$fields = array_merge( $fields, ad_addons_module_fields( $module ) );
		}
	}
	return apply_filters( 'ad_addons_fields', $fields );
}

function ad_addons_get( $key ) {
	$opts = get_option( 'ad_addons_options', array() );
	if ( is_array( $opts ) && array_key_exists( $key, $opts ) ) {
		return apply_filters( 'ad_addons_get', $opts[ $key ], $key );
	}
	foreach ( ad_addons_fields() as $field ) {
		if ( $field['key'] === $key ) {
			return apply_filters( 'ad_addons_get', $field['default'], $key );
		}
	}
	return null;
}

add_action(
	'admin_menu',
	function () {
		add_menu_page( 'SupermegaYeah toolkit', 'SupermegaYeah toolkit', 'manage_options', 'ad-addons', 'ad_addons_render_page', AD_ADDONS_URL . 'assets/menu.png', 81 );
		add_submenu_page( 'ad-addons', 'SupermegaYeah toolkit', __( 'Pannello', 'ad-bricks-addons' ), 'manage_options', 'ad-addons' );
	}
);

add_action(
	'admin_head',
	function () {
		// WordPress mostra le immagini del menu a grandezza naturale e un po' trasparenti.
		echo '<style>#toplevel_page_ad-addons .wp-menu-image img{width:22px;height:22px;padding:6px 0 0;opacity:1}</style>';
	}
);

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( 'toplevel_page_ad-addons' !== $hook ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'ad-addons-admin', AD_ADDONS_URL . 'assets/admin.css', array(), AD_ADDONS_VERSION );
		wp_enqueue_script( 'ad-addons-admin', AD_ADDONS_URL . 'assets/admin.js', array(), AD_ADDONS_VERSION, true );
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

	// Si parte dai valori salvati: ogni scheda invia solo i suoi campi, e un
	// modulo spento deve conservare le impostazioni per quando viene riacceso.
	$out = get_option( 'ad_addons_options', array() );
	$out = is_array( $out ) ? $out : array();

	foreach ( ad_addons_modules() as $module ) {
		$key = $module . '_enabled';
		if ( array_key_exists( $key, $input ) ) {
			$out[ $key ] = empty( $input[ $key ] ) ? 0 : 1;
		}
	}

	foreach ( ad_addons_fields( true ) as $field ) {
		if ( array_key_exists( $field['key'], $input ) ) {
			$out[ $field['key'] ] = ad_addons_sanitize_field( $field, $input[ $field['key'] ] );
		}
	}
	return $out;
}

/**
 * Pulisce un valore in base al tipo di campo.
 * Nota: options.php ha già tolto gli slash, quindi niente wp_unslash qui
 * (altrimenti si perdono i backslash delle espressioni regolari).
 */
function ad_addons_sanitize_field( $field, $raw ) {
	if ( ! is_scalar( $raw ) ) {
		return $field['default'];
	}
	switch ( $field['type'] ) {
		case 'checkbox':
			return empty( $raw ) ? 0 : 1;
		case 'number':
			if ( ! is_numeric( $raw ) ) {
				return $field['default'];
			}
			$n = (float) $raw;
			if ( isset( $field['min'] ) ) {
				$n = max( (float) $field['min'], $n );
			}
			if ( isset( $field['max'] ) ) {
				$n = min( (float) $field['max'], $n );
			}
			return $n;
		case 'select':
			return isset( $field['options'][ $raw ] ) ? $raw : $field['default'];
		case 'textarea':
			$text = sanitize_textarea_field( $raw );
			return str_replace( "\r", '', $text ) === $field['default'] ? ad_addons_italian( $field['default'] ) : $text;
		case 'image':
			return esc_url_raw( $raw );
		case 'hidden':
			return call_user_func( $field['sanitize'], $raw );
		default:
			$text = sanitize_text_field( $raw );
			return $text === $field['default'] ? ad_addons_italian( $text ) : $text;
	}
}

/* ---------- Pannello ---------- */

function ad_addons_page_url( $tab = '' ) {
	return add_query_arg( array_filter( array( 'page' => 'ad-addons', 'tab' => $tab ) ), admin_url( 'admin.php' ) );
}

/** Schede: Moduli, una per ogni modulo acceso con impostazioni, Strumenti. */
function ad_addons_tabs() {
	$info = ad_addons_module_info();
	$tabs = array( '' => __( 'Moduli', 'ad-bricks-addons' ) );
	foreach ( ad_addons_fields() as $field ) {
		$module = isset( $field['module'] ) ? $field['module'] : '';
		if ( isset( $info[ $module ] ) ) {
			$tabs[ $module ] = $info[ $module ]['label'];
		}
	}
	$tabs['strumenti'] = __( 'Esporta e importa', 'ad-bricks-addons' );
	return $tabs;
}

function ad_addons_render_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$tabs = ad_addons_tabs();
	$tab  = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$tab  = isset( $tabs[ $tab ] ) ? $tab : '';

	echo '<div class="wrap ad-panel"><h1><img src="' . esc_url( AD_ADDONS_URL . 'assets/icon.png' ) . '" alt="">SupermegaYeah toolkit <span class="ad-version">' . esc_html( AD_ADDONS_VERSION ) . '</span></h1>';
	echo '<hr class="wp-header-end">';
	settings_errors(); // Fuori dal menu Impostazioni WordPress non mostra da solo la conferma di salvataggio.

	echo '<nav class="ad-tabs" aria-label="' . esc_attr__( 'Sezioni', 'ad-bricks-addons' ) . '">';
	foreach ( $tabs as $slug => $label ) {
		printf( '<a href="%s"%s>%s</a>', esc_url( ad_addons_page_url( $slug ) ), $slug === $tab ? ' aria-current="page"' : '', esc_html( $label ) );
	}
	echo '</nav>';

	if ( 'strumenti' === $tab ) {
		ad_addons_render_tools();
	} else {
		ad_addons_render_import_pending();
		echo '<form method="post" action="options.php">';
		settings_fields( 'ad_addons' );
		if ( '' === $tab ) {
			ad_addons_render_modules();
		} else {
			echo '<p class="ad-intro">' . ad_addons_guide_link( $tab ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput -- già pulito.
			ad_addons_render_fields( $tab );
		}
		echo '<div class="ad-savebar"><button type="submit" id="submit" class="ad-btn ad-btn-primary">' . esc_html__( 'Salva', 'ad-bricks-addons' ) . '</button></div></form>';
	}
	echo '</div>';
}

/** Il campo nascosto invia 0 quando l'interruttore è spento. */
function ad_addons_render_checkbox( $key, $val, $describedby = '' ) {
	printf(
		'<input type="hidden" name="ad_addons_options[%1$s]" value="0"><input type="checkbox" role="switch" class="ad-switch" id="%1$s" name="ad_addons_options[%1$s]" value="1" %2$s%3$s>',
		esc_attr( $key ),
		checked( 1, (int) $val, false ),
		$describedby ? ' aria-describedby="' . esc_attr( $describedby ) . '"' : ''
	);
}

function ad_addons_render_modules() {
	$info = ad_addons_module_info();
	$tabs = ad_addons_tabs();

	echo '<p class="ad-intro">' . esc_html__( 'Accendi solo quello che usi: un modulo spento non carica nulla sul sito e conserva le sue impostazioni.', 'ad-bricks-addons' ) . '</p><div class="ad-card">';
	foreach ( ad_addons_modules() as $module ) {
		$key = $module . '_enabled';
		echo '<div class="ad-row"><div class="ad-row-text"><label for="' . esc_attr( $key ) . '">' . esc_html( $info[ $module ]['label'] ) . '</label>';
		echo '<p id="' . esc_attr( $key ) . '-desc">' . esc_html( $info[ $module ]['desc'] ) . '</p>';
		$available = ad_addons_module_available( $module );
		if ( ! $available ) {
			echo '<p id="' . esc_attr( $key ) . '-why" class="ad-why">' . esc_html( $info[ $module ]['why'] ?? __( 'Non disponibile: servono i temi Bricks e SNN Child attivi insieme.', 'ad-bricks-addons' ) ) . '</p>';
		} elseif ( ! empty( $info[ $module ]['off'] ) && ad_addons_module_active( $module ) ) {
			/* translators: %s: parametro da aggiungere all'indirizzo */
			echo '<p>' . wp_kses( sprintf( __( 'Emergenza: aggiungi %s all\'indirizzo di una pagina per vederla senza questo modulo.', 'ad-bricks-addons' ), '<code>?' . $info[ $module ]['off'] . '=off</code>' ), array( 'code' => array() ) ) . '</p>';
		}
		echo '</div><div class="ad-row-side">';
		echo ad_addons_guide_link( $module ); // phpcs:ignore WordPress.Security.EscapeOutput -- già pulito.
		if ( isset( $tabs[ $module ] ) ) {
			echo '<a href="' . esc_url( ad_addons_page_url( $module ) ) . '">' . esc_html__( 'Impostazioni', 'ad-bricks-addons' ) . '</a>';
		}
		if ( $available ) {
			ad_addons_render_checkbox( $key, ad_addons_module_active( $module ), $key . '-desc' );
		} else {
			// Disattivato non viene inviato: la scelta salvata resta per quando tornano i temi.
			echo '<input type="checkbox" role="switch" class="ad-switch" id="' . esc_attr( $key ) . '" disabled aria-describedby="' . esc_attr( $key ) . '-why">';
		}
		echo '</div></div>';
	}
	echo '</div>';
}

function ad_addons_render_fields( $module ) {
	$sections = array();
	foreach ( ad_addons_fields() as $field ) {
		if ( isset( $field['module'] ) && $field['module'] === $module && 'hidden' !== $field['type'] ) {
			$sections[ $field['section'] ][] = $field;
		}
	}
	do_action( 'ad_addons_before_fields', $module );
	foreach ( $sections as $title => $fields ) {
		echo '<section class="ad-card"><h2>' . esc_html( $title ) . '</h2>';
		foreach ( $fields as $field ) {
			ad_addons_render_field( $field );
		}
		echo '</section>';
	}
}

function ad_addons_render_field( $field ) {
	$key  = $field['key'];
	$val  = ad_addons_get( $key );
	$name = 'ad_addons_options[' . $key . ']';
	$desc = empty( $field['desc'] ) ? '' : $key . '-desc';
	$aria = $desc ? ' aria-describedby="' . esc_attr( $desc ) . '"' : '';

	echo '<div class="ad-field"><div class="ad-field-label"><label for="' . esc_attr( $key ) . '">' . esc_html( $field['label'] ) . '</label></div><div class="ad-field-input">';
	switch ( $field['type'] ) {
		case 'checkbox':
			ad_addons_render_checkbox( $key, $val, $desc );
			break;
		case 'number':
			printf(
				'<input type="number" id="%1$s" name="%2$s" value="%3$s"%4$s%5$s step="%6$s"%7$s>',
				esc_attr( $key ),
				esc_attr( $name ),
				esc_attr( $val ),
				isset( $field['min'] ) ? ' min="' . esc_attr( $field['min'] ) . '"' : '',
				isset( $field['max'] ) ? ' max="' . esc_attr( $field['max'] ) . '"' : '',
				esc_attr( isset( $field['step'] ) ? $field['step'] : 'any' ),
				$aria // phpcs:ignore WordPress.Security.EscapeOutput -- già pulito sopra.
			);
			break;
		case 'select':
			printf( '<select id="%1$s" name="%2$s"%3$s>', esc_attr( $key ), esc_attr( $name ), $aria ); // phpcs:ignore WordPress.Security.EscapeOutput
			foreach ( $field['options'] as $opt_value => $opt_label ) {
				printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $opt_value ), selected( $val, $opt_value, false ), esc_html( $opt_label ) );
			}
			echo '</select>';
			break;
		case 'textarea':
			printf( '<textarea id="%1$s" name="%2$s" rows="4"%3$s>%4$s</textarea>', esc_attr( $key ), esc_attr( $name ), $aria, esc_textarea( $val ) ); // phpcs:ignore WordPress.Security.EscapeOutput
			break;
		case 'image':
			printf(
				'<div class="ad-image"><input type="url" id="%1$s" name="%2$s" value="%3$s"%4$s><button type="button" class="ad-btn" data-ad-media="%1$s">%5$s</button></div>',
				esc_attr( $key ),
				esc_attr( $name ),
				esc_attr( $val ),
				$aria, // phpcs:ignore WordPress.Security.EscapeOutput
				esc_html__( 'Scegli immagine', 'ad-bricks-addons' )
			);
			break;
		default:
			printf(
				'<input type="%5$s" id="%1$s" name="%2$s" value="%3$s"%4$s autocomplete="off">',
				esc_attr( $key ),
				esc_attr( $name ),
				esc_attr( $val ),
				$aria, // phpcs:ignore WordPress.Security.EscapeOutput
				'secret' === $field['type'] ? 'password' : 'text'
			);
	}
	if ( $desc ) {
		echo '<p id="' . esc_attr( $desc ) . '">' . esc_html( $field['desc'] ) . '</p>';
	}
	echo '</div></div>';
}
