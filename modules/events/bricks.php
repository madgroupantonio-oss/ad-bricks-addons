<?php
/**
 * Eventi dentro Bricks: tipo di query "Query eventi", tag dinamici {ad_event_...}, elementi.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const AD_EVENTS_QUERY = 'adEvents';

add_action(
	'init',
	function () {
		if ( ! class_exists( '\Bricks\Elements' ) ) {
			return;
		}
		foreach ( array(
			'list'    => 'AD_Events_Element_List',
			'details' => 'AD_Events_Element_Details',
		) as $file => $class ) {
			\Bricks\Elements::register_element( __DIR__ . "/elements/$file.php", 'list' === $file ? 'ad-events' : 'ad-event-details', $class );
		}
	},
	11
);

/* ---------- Query ---------- */

add_filter(
	'bricks/setup/control_options',
	function ( $options ) {
		$options['queryTypes'][ AD_EVENTS_QUERY ] = __( 'Query eventi', 'ad-bricks-addons' );
		return $options;
	}
);

/** Opzioni della ricerca, uguali nell'elemento e nella query. */
function ad_events_query_controls( $required = array() ) {
	$cats = array();
	foreach ( ad_events_all_cats() as $term ) {
		$cats[ $term->term_id ] = $term->name;
	}
	$controls = array(
		'adEvScope'    => array(
			'label'       => __( 'Quali eventi', 'ad-bricks-addons' ),
			'type'        => 'select',
			'options'     => array(
				'future' => __( 'In programma', 'ad-bricks-addons' ),
				'past'   => __( 'Passati', 'ad-bricks-addons' ),
				'all'    => __( 'Tutti', 'ad-bricks-addons' ),
				'month'  => __( 'Un mese', 'ad-bricks-addons' ),
			),
			'placeholder' => __( 'In programma', 'ad-bricks-addons' ),
			'inline'      => true,
		),
		'adEvMonth'    => array(
			'label'       => __( 'Mese (anno-mese)', 'ad-bricks-addons' ),
			'type'        => 'text',
			'placeholder' => current_time( 'Y-m' ),
			'inline'      => true,
			'description' => __( 'Vuoto = mese in corso.', 'ad-bricks-addons' ),
			'required'    => array( 'adEvScope', '=', 'month' ),
		),
		'adEvCatAuto'  => array(
			'label'       => __( 'Categoria automatica', 'ad-bricks-addons' ),
			'type'        => 'select',
			'options'     => array(
				'page'   => __( 'La stessa della pagina', 'ad-bricks-addons' ),
				'latest' => __( 'Quella dell\'ultimo contenuto', 'ad-bricks-addons' ),
			),
			'placeholder' => __( 'No, scelgo io', 'ad-bricks-addons' ),
			'description' => __( 'Cerca la categoria con lo stesso nome del titolo. Se non c\'è, l\'elenco resta vuoto.', 'ad-bricks-addons' ),
		),
		'adEvCatType'  => array(
			'label'    => __( 'Tipo di contenuto', 'ad-bricks-addons' ),
			'type'     => 'select',
			'options'  => ad_events_auto_types(),
			'required' => array( 'adEvCatAuto', '=', 'latest' ),
		),
		'adEvCatOrder' => array(
			'label'       => __( 'Il più recente secondo', 'ad-bricks-addons' ),
			'type'        => 'select',
			'options'     => array(
				'date' => __( 'Data di pubblicazione', 'ad-bricks-addons' ),
				'slug' => __( 'Slug, dal più alto', 'ad-bricks-addons' ),
			),
			'placeholder' => __( 'Data di pubblicazione', 'ad-bricks-addons' ),
			'required'    => array( 'adEvCatAuto', '=', 'latest' ),
		),
		'adEvCats'     => array(
			'label'    => __( 'Categorie', 'ad-bricks-addons' ),
			'type'     => 'select',
			'multiple' => true,
			'options'  => $cats,
			// Con la scelta automatica quello già salvato resta, ma non conta.
			'required' => array( 'adEvCatAuto', '!=', array( 'page', 'latest' ) ),
		),
		'adEvStatus'   => array(
			'label'    => __( 'Stato', 'ad-bricks-addons' ),
			'type'     => 'select',
			'multiple' => true,
			'options'  => ad_events_statuses(),
		),
		'adEvPlace'    => array(
			'label' => __( 'Luogo contiene', 'ad-bricks-addons' ),
			'type'  => 'text',
		),
		'adEvFeatured' => array(
			'label' => __( 'Solo in evidenza', 'ad-bricks-addons' ),
			'type'  => 'checkbox',
		),
		'adEvUnique'   => array(
			'label' => __( 'Una sola data per evento', 'ad-bricks-addons' ),
			'type'  => 'checkbox',
		),
		'adEvExclude'  => array(
			'label' => __( 'Escludi l\'evento della pagina', 'ad-bricks-addons' ),
			'type'  => 'checkbox',
		),
		'adEvOrder'    => array(
			'label'       => __( 'Ordine', 'ad-bricks-addons' ),
			'type'        => 'select',
			'options'     => array(
				'ASC'  => __( 'Dalla data più vecchia', 'ad-bricks-addons' ),
				'DESC' => __( 'Dalla data più recente', 'ad-bricks-addons' ),
			),
			'placeholder' => __( 'Automatico', 'ad-bricks-addons' ),
			'description' => __( 'Automatico: in programma dal più vicino, passati dal più recente.', 'ad-bricks-addons' ),
			'inline'      => true,
		),
		'adEvPerPage'  => array(
			'label'       => __( 'Quanti eventi', 'ad-bricks-addons' ),
			'type'        => 'number',
			'min'         => 1,
			'max'         => 100,
			'placeholder' => 9,
		),
	);
	if ( $required ) {
		foreach ( $controls as $key => $control ) {
			$own                          = isset( $control['required'] ) ? array( $control['required'] ) : array();
			$controls[ $key ]['required'] = array_merge( $required, $own );
		}
	}
	return $controls;
}

/** Dalle impostazioni di Bricks agli argomenti di ad_events_query. */
function ad_events_bricks_args( $settings ) {
	$page = ad_events_page();
	$auto = ad_events_auto_cats( $settings );
	return array(
		'scope'    => $settings['adEvScope'] ?? 'future',
		'month'    => ! empty( $settings['adEvMonth'] ) ? $settings['adEvMonth'] : ( 'month' === ( $settings['adEvScope'] ?? '' ) ? current_time( 'Y-m' ) : '' ),
		'cats'     => null === $auto ? array_filter( (array) ( $settings['adEvCats'] ?? array() ) ) : $auto,
		'none'     => array() === $auto,
		'status'   => array_filter( (array) ( $settings['adEvStatus'] ?? array() ) ),
		'place'    => (string) ( $settings['adEvPlace'] ?? '' ),
		'featured' => ! empty( $settings['adEvFeatured'] ),
		'unique'   => ! empty( $settings['adEvUnique'] ),
		'exclude'  => ! empty( $settings['adEvExclude'] ) && 'post' === $page[0] && 'ad_event' === get_post_type( $page[1] ) ? $page[1] : 0,
		'order'    => $settings['adEvOrder'] ?? '',
		'per_page' => (int) ( $settings['adEvPerPage'] ?? 9 ),
	);
}

foreach ( array( 'section', 'container', 'block', 'div', 'accordion', 'slider', 'accordion-nested', 'slider-nested', 'tabs-nested' ) as $ad_events_name ) {
	add_filter(
		"bricks/elements/{$ad_events_name}/controls",
		function ( $controls ) {
			$new = ad_events_query_controls( array( array( 'query.objectType', '=', AD_EVENTS_QUERY ), array( 'hasLoop', '!=', false ) ) );
			// Subito dopo la query, dove uno li cerca.
			$at = array_search( 'query', array_keys( (array) $controls ), true );
			$at = false === $at ? count( (array) $controls ) : $at + 1;
			return array_slice( (array) $controls, 0, $at, true ) + $new + array_slice( (array) $controls, $at, null, true );
		}
	);
}
unset( $ad_events_name );

/** Gli elementi di Bricks della pagina, area per area. */
function ad_events_bricks_sources() {
	$sources = array();
	if ( class_exists( '\Bricks\Frontend' ) && isset( \Bricks\Frontend::$elements ) ) {
		$sources[] = (array) \Bricks\Frontend::$elements;
	}
	if ( class_exists( '\Bricks\Database' ) && isset( \Bricks\Database::$page_data ) ) {
		foreach ( (array) \Bricks\Database::$page_data as $area ) {
			$sources[] = is_array( $area ) ? $area : array();
		}
	}
	return $sources;
}

/**
 * Il numero nell'indirizzo (/page/2/) riguarda solo i cicli con una paginazione:
 * con due cicli nella stessa pagina, l'altro resta fermo. Nelle chiamate in
 * sottofondo Bricks chiede la pagina di un ciclo preciso.
 */
function ad_events_bricks_is_paged( $element_id ) {
	if ( defined( 'REST_REQUEST' ) || wp_doing_ajax() ) {
		return true;
	}
	$sources = ad_events_bricks_sources();
	$paged = array();
	foreach ( $sources as $elements ) {
		foreach ( $elements as $element ) {
			if ( ! is_array( $element ) ) {
				continue;
			}
			if ( 'pagination' === ( $element['name'] ?? '' ) ) {
				$paged[] = (string) ( $element['settings']['queryId'] ?? '' );
			}
			// Con lo scroll infinito il ciclo si pagina da solo.
			if ( ( $element['id'] ?? '' ) === $element_id && ! empty( $element['settings']['query']['infinite_scroll'] ) ) {
				return true;
			}
		}
	}
	// Una paginazione senza ciclo scelto, o nessuna trovata: non si può distinguere.
	return ! $paged || in_array( '', $paged, true ) || in_array( 'main', $paged, true ) || in_array( $element_id, $paged, true );
}

/** Pagina chiesta da Bricks in sottofondo, 0 se non è una di quelle chiamate. */
function ad_events_bricks_ajax_page() {
	return is_callable( array( '\Bricks\Helpers', 'get_ajax_current_page' ) ) ? (int) \Bricks\Helpers::get_ajax_current_page() : 0;
}

/** Pagina attuale di una query, dal numero di pagina di Bricks o di WordPress. */
function ad_events_bricks_page( $query ) {
	if ( ! ad_events_bricks_is_paged( (string) $query->element_id ) ) {
		return 1;
	}
	$page = 0;
	if ( isset( $query->query_vars['paged'] ) ) {
		$page = (int) $query->query_vars['paged'];
	}
	return max( 1, $page, ad_events_bricks_ajax_page(), (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
}

/** Risultati già letti in questa pagina: elemento => pagine e totale. */
function ad_events_bricks_result( $element_id, $set = null ) {
	static $results = array();
	if ( $set ) {
		$results[ $element_id ] = $set;
	}
	return $results[ $element_id ] ?? null;
}

add_filter(
	'bricks/query/run',
	function ( $results, $query ) {
		if ( AD_EVENTS_QUERY !== $query->object_type ) {
			return $results;
		}
		$args         = ad_events_bricks_args( (array) $query->settings );
		$args['page'] = ad_events_bricks_page( $query );
		$found        = ad_events_query( $args );
		// Due cicli con la paginazione leggono lo stesso numero: chi ha meno pagine mostra la sua ultima.
		if ( ! $found['items'] && $found['pages'] && $args['page'] > $found['pages'] && ! defined( 'REST_REQUEST' ) && ! wp_doing_ajax() ) {
			$args['page'] = $found['pages'];
			$found        = ad_events_query( $args );
		}
		ad_events_bricks_result( $query->element_id, $found );
		return $found['items'];
	},
	10,
	2
);

// Con la cache dei query loop accesa, due pagine con categorie o lingue diverse non ricevono lo stesso elenco.
add_filter(
	'bricks/query/cache_key',
	function ( $key, $query = null ) {
		if ( ! is_object( $query ) || AD_EVENTS_QUERY !== ( $query->object_type ?? '' ) ) {
			return $key;
		}
		$lang = function_exists( 'ad_lang_current' ) ? ad_lang_current() : '';
		return $key . '_' . md5( $lang . wp_json_encode( ad_events_bricks_args( (array) $query->settings ) ) );
	},
	10,
	2
);

add_filter(
	'bricks/query/result_count',
	function ( $count, $query ) {
		$found = AD_EVENTS_QUERY === $query->object_type ? ad_events_bricks_result( $query->element_id ) : null;
		return $found ? $found['total'] : $count;
	},
	10,
	2
);

add_filter(
	'bricks/query/result_max_num_pages',
	function ( $pages, $query ) {
		$found = AD_EVENTS_QUERY === $query->object_type ? ad_events_bricks_result( $query->element_id ) : null;
		return $found ? $found['pages'] : $pages;
	},
	10,
	2
);

/* L'elemento Paginazione accetta le query di un plugin solo se il plugin dice le pagine (Bricks 2.2). */

/** Risultati del ciclo a cui punta una paginazione, null se non è un ciclo di eventi. */
function ad_events_bricks_paged( $settings, $element ) {
	$own    = (array) ( is_object( $element ) ? $element->settings ?? array() : ( $element['settings'] ?? array() ) );
	$target = (string) ( $own['queryId'] ?? '' );
	$found  = ad_events_bricks_result( $target );
	if ( $found ) {
		return $found;
	}
	// La paginazione può stare prima del ciclo, o essere disegnata da sola nell'editor.
	$settings = (array) $settings;
	foreach ( ad_events_bricks_sources() as $elements ) {
		foreach ( $elements as $one ) {
			if ( $target && is_array( $one ) && ( $one['id'] ?? '' ) === $target ) {
				$settings = (array) ( $one['settings'] ?? array() );
			}
		}
	}
	if ( AD_EVENTS_QUERY !== ( $settings['query']['objectType'] ?? $settings['objectType'] ?? '' ) ) {
		return null;
	}
	return ad_events_query( ad_events_bricks_args( $settings ) );
}

add_filter(
	'bricks/pagination/custom_logic',
	function ( $custom, $settings, $element = null ) {
		return ad_events_bricks_paged( $settings, $element ) ? true : $custom;
	},
	10,
	3
);

add_filter(
	'bricks/pagination/total_pages',
	function ( $total, $settings, $element = null ) {
		$found = ad_events_bricks_paged( $settings, $element );
		return $found ? max( 1, (int) $found['pages'] ) : $total;
	},
	10,
	3
);

add_filter(
	'bricks/pagination/current_page',
	function ( $page, $settings, $element = null ) {
		$found = ad_events_bricks_paged( $settings, $element );
		if ( ! $found ) {
			return $page;
		}
		$now = max( 1, ad_events_bricks_ajax_page(), (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
		return min( $now, max( 1, (int) $found['pages'] ) );
	},
	10,
	3
);

// Dentro il ciclo il contenuto è l'evento, così funzionano anche {post_title}, {featured_image}...
add_filter(
	'bricks/query/loop_object',
	function ( $object, $key, $query ) {
		if ( AD_EVENTS_QUERY === $query->object_type && isset( $object->event_id ) ) {
			global $post;
			ad_events_loop_row( $object );
			$post = get_post( $object->event_id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			setup_postdata( $post );
		}
		return $object;
	},
	10,
	3
);

add_filter(
	'bricks/query/loop_object_id',
	function ( $id, $object ) {
		return is_object( $object ) && isset( $object->event_id, $object->slot ) ? (int) $object->event_id : $id;
	},
	10,
	2
);

add_filter(
	'bricks/query/loop_object_type',
	function ( $type, $object ) {
		return is_object( $object ) && isset( $object->event_id, $object->slot ) ? 'post' : $type;
	},
	10,
	2
);

add_action(
	'bricks/query/after_loop',
	function ( $query ) {
		if ( AD_EVENTS_QUERY === $query->object_type ) {
			ad_events_loop_row( null );
			wp_reset_postdata();
		}
	}
);

/* ---------- Tag dinamici ---------- */

function ad_events_tags() {
	$tags = array(
		'start'          => __( 'Data di inizio', 'ad-bricks-addons' ),
		'end'            => __( 'Data di fine', 'ad-bricks-addons' ),
		'range'          => __( 'Date (7 – 9 febbraio)', 'ad-bricks-addons' ),
		'weekday'        => __( 'Giorno della settimana', 'ad-bricks-addons' ),
		'time'           => __( 'Orario', 'ad-bricks-addons' ),
		'month'          => __( 'Mese, solo quando cambia', 'ad-bricks-addons' ),
		'location'       => __( 'Luogo', 'ad-bricks-addons' ),
		'address'        => __( 'Indirizzo', 'ad-bricks-addons' ),
		'status'         => __( 'Stato', 'ad-bricks-addons' ),
		'badge'          => __( 'Stato, solo se diverso da programmato', 'ad-bricks-addons' ),
		'soldout'        => __( 'Esaurito', 'ad-bricks-addons' ),
		'category'       => __( 'Categoria', 'ad-bricks-addons' ),
		'category_color' => __( 'Colore della categoria', 'ad-bricks-addons' ),
		'category_text'  => __( 'Colore del testo sulla categoria', 'ad-bricks-addons' ),
		'gallery'        => __( 'Galleria', 'ad-bricks-addons' ),
		'price'          => __( 'Prezzo', 'ad-bricks-addons' ),
		'seats_left'     => __( 'Posti rimasti', 'ad-bricks-addons' ),
		'button'         => __( 'Testo del pulsante (Prenota o Dettaglio)', 'ad-bricks-addons' ),
		'url'            => __( 'Link alla data', 'ad-bricks-addons' ),
		'link'           => __( 'Link per partecipare online', 'ad-bricks-addons' ),
		'share_url'      => __( 'Link da condividere', 'ad-bricks-addons' ),
		'ical_url'       => __( 'File per il calendario', 'ad-bricks-addons' ),
	);
	foreach ( ad_events_custom_fields() as $field ) {
		$tags[ 'x_' . $field['key'] ] = $field['label'];
	}
	return $tags;
}

/**
 * Valore di un tag. Con {ad_event_start:j M Y} si sceglie il formato della data.
 *
 * @return string|int[] Per la galleria con contesto "image", gli id delle immagini.
 */
function ad_events_tag_value( $name, $format, $post_id, $context = 'text' ) {
	return ad_events_for_visitor( fn() => ad_events_tag_text( $name, $format, $post_id, $context ) );
}

function ad_events_tag_text( $name, $format, $post_id, $context ) {
	$o = ad_event_current( $post_id );
	if ( ! $o ) {
		return '';
	}
	if ( 0 === strpos( $name, 'x_' ) ) {
		return nl2br( esc_html( ad_event_meta( $o['event_id'], $name ) ) );
	}
	switch ( $name ) {
		case 'start':
		case 'end':
			return ad_events_format( $o[ $name ], $format ? $format : ( in_array( ad_events_lang(), array( 'it', 'fr' ), true ) ? 'j F Y' : get_option( 'date_format' ) ) );
		case 'range':
			return 'short' === $format ? $o['range_short'] : $o['range'];
		case 'month':
			return ad_events_month_change( $o, $format ? $format : 'F Y' );
		case 'location':
			return esc_html( $o['place'] );
		case 'address':
		case 'price':
		case 'category':
			return esc_html( $o[ $name ] );
		case 'status':
			return $o['status_label'];
		case 'soldout':
			return $o['sold_out'] ? __( 'Esaurito', 'ad-bricks-addons' ) : '';
		case 'category_color':
			return $o['color'];
		case 'category_text':
			return $o['text'];
		case 'gallery':
			return 'image' === $context ? $o['gallery'] : implode( ',', $o['gallery'] );
		case 'seats_left':
			return null === $o['seats_left'] ? '' : (string) $o['seats_left'];
		case 'link':
			return $o['booking'] ? '' : esc_url( $o['link'] );
		case 'url':
		case 'share_url':
			return esc_url( $o['url'] );
		case 'ical_url':
			return esc_url( ad_event_ical_url( $o['id'] ) );
		case 'weekday':
		case 'time':
		case 'badge':
		case 'button':
			return $o[ $name ];
	}
	return '';
}

/** Il nome del mese solo sul primo evento del mese: serve a raggruppare un ciclo. */
function ad_events_month_change( $o, $format ) {
	static $first = array();
	$month = substr( $o['start'], 0, 7 );
	$query = class_exists( '\Bricks\Query' ) && method_exists( '\Bricks\Query', 'is_any_looping' ) ? (string) \Bricks\Query::is_any_looping() : '';
	if ( ! isset( $first[ $query ][ $month ] ) ) {
		$first[ $query ][ $month ] = $o['id'];
	}
	// Lo stesso evento può chiedere il tag più volte (testo e condizioni).
	return $first[ $query ][ $month ] === $o['id'] ? ad_events_format( $o['start'], $format ) : '';
}

add_filter(
	'bricks/dynamic_tags_list',
	function ( $tags ) {
		foreach ( ad_events_tags() as $name => $label ) {
			$tags[] = array(
				'name'  => '{ad_event_' . $name . '}',
				'label' => $label,
				'group' => __( 'SupermegaYeah Eventi', 'ad-bricks-addons' ),
			);
		}
		return $tags;
	}
);

const AD_EVENTS_TAG = 'ad_event_([a-z0-9_]+)(?::([^{}]+))?';

add_filter(
	'bricks/dynamic_data/render_tag',
	function ( $tag, $post, $context = 'text' ) {
		if ( ! is_string( $tag ) || ! preg_match( '/^\{?' . AD_EVENTS_TAG . '\}?$/', $tag, $m ) || ! isset( ad_events_tags()[ $m[1] ] ) ) {
			return $tag;
		}
		return ad_events_tag_value( $m[1], $m[2] ?? '', $post instanceof WP_Post ? $post->ID : 0, $context );
	},
	20,
	3
);

function ad_events_render_tags( $content, $post = null ) {
	if ( ! is_string( $content ) || false === strpos( $content, '{ad_event_' ) ) {
		return $content;
	}
	$known = ad_events_tags();
	return preg_replace_callback(
		'/\{' . AD_EVENTS_TAG . '\}/',
		function ( $m ) use ( $post, $known ) {
			return isset( $known[ $m[1] ] ) ? ad_events_tag_value( $m[1], $m[2] ?? '', $post instanceof WP_Post ? $post->ID : 0 ) : $m[0];
		},
		$content
	);
}
add_filter( 'bricks/dynamic_data/render_content', 'ad_events_render_tags', 20, 2 );
add_filter( 'bricks/frontend/render_data', 'ad_events_render_tags', 20, 2 );
