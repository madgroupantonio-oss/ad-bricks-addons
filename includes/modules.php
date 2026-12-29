<?php
/**
 * Elenco dei moduli e caricamento di quelli accesi.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Nomi dei moduli, nell'ordine in cui compaiono nel pannello.
 * Per aggiungerne uno: crea modules/<nome>/<nome>.php, se serve
 * modules/<nome>/fields.php con le impostazioni, e la descrizione qui sotto.
 */
function ad_addons_modules() {
	// Gli eventi di rete si accendono dal sito principale di un multisito, per tutti.
	return array_merge( array( 'scale', 'gsap', 'text', 'lenis', 'seo', 'media', 'events' ), is_multisite() && is_main_site() ? array( 'network' ) : array(), array( 'scene', 'translate', 'maintenance' ) );
}

/**
 * Titolo e descrizione dei moduli, per il pannello.
 * Separati dall'elenco perché le traduzioni non vanno usate prima di `init`.
 */
function ad_addons_module_info() {
	return array(
		'scale'       => array(
			'label' => __( 'Scala progressiva', 'ad-bricks-addons' ),
			'desc'  => __( 'Mantiene le proporzioni del layout su schermi più grandi e più piccoli.', 'ad-bricks-addons' ),
			'off'   => 'ad-scale',
		),
		'gsap'        => array(
			'label' => __( 'Animazioni GSAP', 'ad-bricks-addons' ),
			'desc'  => __( 'Aggiunge il gruppo "SupermegaYeah Animazione" agli elementi di Bricks: scegli modello e valori dai menu, senza scrivere data-animate a mano.', 'ad-bricks-addons' ),
			'off'   => 'ad-gsap',
		),
		'text'        => array(
			'label' => __( 'Testi animati', 'ad-bricks-addons' ),
			'desc'  => __( 'Aggiunge l\'elemento "SupermegaYeah Testo animato" e lo stesso gruppo su titoli e testi: lettere, parole, righe, macchina da scrivere, evidenziatore, scritta scorrevole.', 'ad-bricks-addons' ),
			'off'   => 'ad-text',
		),
		'lenis'       => array(
			'label' => __( 'Smooth scroll', 'ad-bricks-addons' ),
			'desc'  => __( 'Scorrimento fluido con Lenis. Quando è acceso sostituisce quello di SNN.', 'ad-bricks-addons' ),
			'off'   => 'ad-lenis',
		),
		'seo'         => array(
			'label' => __( 'SEO', 'ad-bricks-addons' ),
			'desc'  => __( 'Titoli, descrizioni, condivisione, dati strutturali, sitemap e analisi dei testi. Prende il posto di Yoast e della SEO di SNN.', 'ad-bricks-addons' ),
		),
		'media'       => array(
			'label' => __( 'Immagini WebP e video WebM', 'ad-bricks-addons' ),
			'desc'  => __( 'Crea da solo una copia più leggera di JPG, PNG e video, e la usa nelle pagine. Gli originali restano nella libreria: spegnendo il modulo il sito torna a usarli.', 'ad-bricks-addons' ),
			'off'   => 'ad-media',
		),
		'events'      => array(
			'label' => __( 'Eventi', 'ad-bricks-addons' ),
			'desc'  => __( 'Eventi singoli e ricorrenti, prenotazioni con email, mappa e sei layout. Funziona con ogni tema; in Bricks aggiunge elementi, query e tag dinamici.', 'ad-bricks-addons' ),
		),
		'network'     => array(
			'label' => __( 'Eventi di rete', 'ad-bricks-addons' ),
			'desc'  => __( 'Un evento pubblicato in un sito della rete compare anche negli altri. Vale per tutti i siti con il modulo Eventi acceso e toglie le prenotazioni.', 'ad-bricks-addons' ),
			'why'   => __( 'Accendi prima il modulo Eventi in questo sito.', 'ad-bricks-addons' ),
		),
		'scene'       => array(
			'label' => __( 'Scene a livelli', 'ad-bricks-addons' ),
			'desc'  => __( 'Composizioni animate con immagini, testi, SVG e forme su una linea del tempo. Le crei nel menu Scene con ogni tema; in Bricks c\'è anche l\'elemento "SupermegaYeah Scena".', 'ad-bricks-addons' ),
			'off'   => 'ad-scene',
		),
		'translate'   => array(
			'label' => __( 'Traduzioni', 'ad-bricks-addons' ),
			'desc'  => __( 'Sito in più lingue: indirizzi come /en/, menu, selettore e segnali per Google. Traduce pagine, eventi, SEO e testi di Bricks e li mette in bozza da rivedere. Non serve Polylang.', 'ad-bricks-addons' ),
		),
		'maintenance' => array(
			'label' => __( 'Modalità manutenzione', 'ad-bricks-addons' ),
			'desc'  => __( 'Mostra ai visitatori una pagina di cortesia. Gli amministratori vedono il sito normale.', 'ad-bricks-addons' ),
		),
	);
}

/** Un modulo è acceso se l'opzione <nome>_enabled vale 1. Di default è spento. */
function ad_addons_module_active( $module ) {
	$opts = get_option( 'ad_addons_options', array() );
	return is_array( $opts ) && ! empty( $opts[ $module . '_enabled' ] );
}

/**
 * Alcuni moduli lavorano dentro gli elementi di Bricks e usano il GSAP di SNN Child:
 * senza tutti e due i temi restano spenti, e il valore salvato non si tocca.
 */
function ad_addons_module_available( $module ) {
	if ( 'network' === $module ) {
		return ad_addons_module_active( 'events' );
	}
	if ( ! in_array( $module, array( 'gsap', 'text' ), true ) ) {
		return true;
	}
	static $found = null;
	if ( null === $found ) {
		// Il tema non è ancora caricato: si riconosce dai file, così vale anche se la cartella ha un altro nome.
		$found = 'bricks' === strtolower( get_template() ) && is_readable( get_stylesheet_directory() . '/assets/js/gsap-data-animate.js' );
	}
	return $found;
}

/** Carica solo i moduli accesi: uno spento non carica PHP, CSS o JavaScript. */
function ad_addons_load_modules() {
	foreach ( ad_addons_modules() as $module ) {
		$file = AD_ADDONS_DIR . "modules/{$module}/{$module}.php";
		if ( ad_addons_module_active( $module ) && ad_addons_module_available( $module ) && is_readable( $file ) ) {
			require_once $file;
		}
	}
}

/** Home del sito senza lingua, uguale in tutte le pagine. */
function ad_addons_home() {
	return trailingslashit( get_option( 'home' ) );
}

/** Vero dentro l'editor di Bricks. Da usare da `wp` in poi. */
function ad_addons_is_builder() {
	foreach ( array( 'bricks_is_builder', 'bricks_is_builder_main', 'bricks_is_builder_iframe', 'bricks_is_builder_call' ) as $fn ) {
		if ( function_exists( $fn ) && call_user_func( $fn ) ) {
			return true;
		}
	}
	return isset( $_GET['bricks'] ); // phpcs:ignore WordPress.Security.NonceVerification
}

/** Interruttore di emergenza: ?ad-gsap=off spegne il modulo solo per quella visita. */
function ad_addons_switched_off( $module ) {
	return isset( $_GET[ 'ad-' . $module ] ) && 'off' === $_GET[ 'ad-' . $module ]; // phpcs:ignore WordPress.Security.NonceVerification
}

/**
 * Carica GSAP e ScrollTrigger usando la copia di SNN Child, con gli stessi nomi,
 * così sulla pagina ce n'è sempre una sola. Falso se SNN non c'è.
 */
function ad_addons_enqueue_gsap( $data_animate = false ) {
	if ( ! defined( 'SNN_URL_ASSETS' ) && ! wp_script_is( 'gsap-js', 'registered' ) ) {
		return false;
	}
	$scripts = array(
		'gsap-js'    => array( 'js/gsap.min.js', array() ),
		'gsap-st-js' => array( 'js/ScrollTrigger.min.js', array( 'gsap-js' ) ),
	);
	if ( $data_animate ) {
		$scripts['gsap-data-js'] = array( 'js/gsap-data-animate.js', array( 'gsap-st-js' ) );
	}
	foreach ( $scripts as $handle => $script ) {
		if ( ! wp_script_is( $handle, 'registered' ) ) {
			wp_register_script( $handle, SNN_URL_ASSETS . $script[0], $script[1], null, true ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters
		}
		wp_enqueue_script( $handle );
	}
	return true;
}

/**
 * Aggiunge controlli agli elementi di Bricks.
 *
 * @param string[] $elements  Nomi degli elementi.
 * @param string   $group_key Chiave del gruppo.
 * @param callable $title     Restituisce il titolo del gruppo.
 * @param callable $controls  Restituisce i controlli. Come il titolo, è chiamata solo
 *                            quando Bricks li chiede: prima di `init` non si può tradurre.
 */
function ad_addons_add_controls( $elements, $group_key, $title, $controls ) {
	static $done = array();
	foreach ( $elements as $name ) {
		if ( ! is_string( $name ) || isset( $done[ $group_key ][ $name ] ) ) {
			continue;
		}
		$done[ $group_key ][ $name ] = true;
		add_filter(
			"bricks/elements/{$name}/control_groups",
			function ( $groups ) use ( $group_key, $title ) {
				$groups               = (array) $groups;
				$groups[ $group_key ] = array(
					'tab'   => 'content',
					'title' => $title(),
				);
				return $groups;
			}
		);
		add_filter(
			"bricks/elements/{$name}/controls",
			function ( $existing ) use ( $controls ) {
				return array_merge( (array) $existing, $controls() );
			}
		);
	}
}

/** Nome del raccoglitore dei nostri elementi in Bricks, uguale per tutti i moduli. */
add_filter(
	'bricks/builder/i18n',
	function ( $i18n ) {
		$i18n['ad-addons'] = 'SupermegaYeah';
		return $i18n;
	}
);

/** Con la manutenzione va svuotata la cache di SiteGround, altrimenti si vedrebbero le pagine vecchie. */
add_action(
	'update_option_ad_addons_options',
	function ( $old, $new ) {
		if ( ! empty( $old['maintenance_enabled'] ) !== ! empty( $new['maintenance_enabled'] ) && function_exists( 'sg_cachepress_purge_cache' ) ) {
			sg_cachepress_purge_cache();
		}
		// Gli indirizzi degli eventi esistono solo a modulo acceso: WordPress li ricalcola alla prossima visita.
		if ( ! empty( $old['events_enabled'] ) !== ! empty( $new['events_enabled'] ) ) {
			delete_option( 'rewrite_rules' );
		}
	},
	10,
	2
);
